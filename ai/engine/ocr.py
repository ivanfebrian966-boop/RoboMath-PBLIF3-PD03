"""OCR lokal untuk PDF hasil scan atau PDF dengan font tanpa pemetaan karakter.

Modul ini memakai PyMuPDF untuk merender halaman menjadi gambar dan RapidOCR
(model ONNX lokal) untuk mengenali teks. Tidak ada panggilan API/LLM.

Kualitas dijaga lewat beberapa lapis:
- Ambang keyakinan RapidOCR disamakan dengan filter modul agar kotak bernilai
  sedang (mis. simbol matematika) tidak hilang sebelum sempat dinilai.
- Hasil yang keyakinannya rendah diulang pada versi gambar yang dideskew,
  dinormalisasi kontrasnya, dan didenoise, lalu dipilih hasil terbaik.
- Kotak angka yang bertumpuk vertikal (pembilang/penyebut pecahan)
  direkonstruksi menjadi ``a/b`` sebelum baris disusun.
"""

from __future__ import annotations

import logging
import os
import re
import threading
from dataclasses import dataclass

LOGGER = logging.getLogger("algokids.ocr")

DEFAULT_ZOOM = float(os.environ.get("AI_OCR_ZOOM", "4.0"))
MIN_CONFIDENCE = float(os.environ.get("AI_OCR_MIN_CONFIDENCE", "0.30"))
ENHANCE_ENABLED = os.environ.get("AI_OCR_ENHANCE", "1").strip().lower() not in {
    "0",
    "false",
    "no",
    "off",
}
RETRY_CONFIDENCE = float(os.environ.get("AI_OCR_RETRY_CONFIDENCE", "0.86"))
MAX_SKEW_DEGREES = float(os.environ.get("AI_OCR_MAX_SKEW", "8.0"))
try:
    MAX_SIDE_LEN = max(1200, int(os.environ.get("AI_OCR_MAX_SIDE", "2000")))
except ValueError:
    MAX_SIDE_LEN = 2000
HEADING_PATTERN = re.compile(
    r"^(?:ayo|bab|aktivitas|uji|latihan|evaluasi|tujuan|pendahuluan|"
    r"rangkuman|asesmen|proyek|kegiatan|materi|kelas|petunjuk)\b",
    re.IGNORECASE,
)
CONTINUATION_WORDS = (
    "dan",
    "atau",
    "yang",
    "untuk",
    "dengan",
    "dari",
    "pada",
    "di",
    "ke",
    "sampai",
    "hingga",
    "sebagai",
    "adalah",
    "yaitu",
    "karena",
    "jika",
    "maka",
    "agar",
    "sehingga",
    "antara",
    "dalam",
    "tentang",
    "oleh",
    "menurut",
)
NUMERIC_FRACTION = re.compile(r"^\d{1,3}$")
OCR_TOKEN_PATTERN = re.compile(r"[A-Za-zÀ-ÿ]+|\d+")
CJK_CHARS_PATTERN = re.compile(
    r"[\u3040-\u30ff\u3400-\u4dbf\u4e00-\u9fff\uac00-\ud7af\uf900-\ufaff]+"
)


class OcrUnavailableError(RuntimeError):
    """Dependensi OCR tidak terpasang atau model gagal dimuat."""


@dataclass(slots=True)
class _OcrBox:
    x0: float
    y0: float
    x1: float
    y1: float
    text: str
    score: float

    @property
    def center_y(self) -> float:
        return (self.y0 + self.y1) / 2

    @property
    def height(self) -> float:
        return self.y1 - self.y0

    @property
    def width(self) -> float:
        return self.x1 - self.x0


_engine = None
_engine_lock = threading.Lock()
_inference_lock = threading.Lock()


def ocr_available() -> bool:
    """Cek apakah dependensi OCR tersedia tanpa memuat model."""
    try:
        import numpy  # noqa: F401
        import pymupdf  # noqa: F401
        import rapidocr  # noqa: F401
    except ImportError:
        return False
    return True


def _get_engine():
    global _engine

    if _engine is not None:
        return _engine

    with _engine_lock:
        if _engine is not None:
            return _engine

        try:
            import rapidocr
        except ImportError as error:  # pragma: no cover - environment dependent
            raise OcrUnavailableError(
                "OCR belum terpasang. Jalankan: py -m pip install -r ai/requirements.txt"
            ) from error

        logging.getLogger("RapidOCR").setLevel(logging.ERROR)
        logging.getLogger("rapidocr").setLevel(logging.ERROR)

        params = {
            "Global.log_level": "error",
            "Global.text_score": min(0.5, MIN_CONFIDENCE),
            "Global.max_side_len": MAX_SIDE_LEN,
        }
        try:
            _engine = rapidocr.RapidOCR(params=params)
        except TypeError:  # API versi lama tanpa parameter params
            _engine = rapidocr.RapidOCR()

        return _engine


def render_page_image(document, page_index: int, zoom: float = DEFAULT_ZOOM):
    """Render satu halaman PDF menjadi array RGB untuk OCR."""
    import numpy as np
    import pymupdf

    page = document[page_index]
    pixmap = page.get_pixmap(
        matrix=pymupdf.Matrix(zoom, zoom),
        colorspace=pymupdf.csRGB,
        alpha=False,
    )
    return np.frombuffer(pixmap.samples, dtype=np.uint8).reshape(
        pixmap.height, pixmap.width, pixmap.n
    )


def _recognize(image):
    with _inference_lock:
        return _get_engine()(image)


def ocr_page(document, page_index: int, zoom: float = DEFAULT_ZOOM) -> str:
    """OCR satu halaman PDF dan kembalikan teks yang sudah diurutkan."""
    image = render_page_image(document, page_index, zoom)
    best_result = _recognize(image)

    if ENHANCE_ENABLED and _needs_enhancement(best_result):
        enhanced = _enhance_image(image)
        if enhanced is not None:
            try:
                candidate = _recognize(enhanced)
            except Exception:
                candidate = None
            if candidate is not None and _result_quality(candidate) > _result_quality(
                best_result
            ):
                best_result = candidate

    return _ordered_text(best_result)


def _to_list(value) -> list:
    """Ubah hasil RapidOCR (list/tuple/ndarray) menjadi list tanpa ambiguity."""
    if value is None:
        return []
    if isinstance(value, (list, tuple)):
        return list(value)
    try:
        return list(value)
    except TypeError:
        return []


def _clean_ocr_text(value) -> str:
    """Buang karakter CJK yang kadang muncul sebagai halusinasi model OCR."""
    text = CJK_CHARS_PATTERN.sub("", str(value or ""))
    return re.sub(r"\s+", " ", text).strip()


def _collect_boxes(result) -> list[_OcrBox]:
    texts = _to_list(getattr(result, "txts", None))
    boxes = _to_list(getattr(result, "boxes", None))
    scores = _to_list(getattr(result, "scores", None))
    boxes_collected: list[_OcrBox] = []

    for index, raw_text in enumerate(texts):
        text = _clean_ocr_text(raw_text)
        if not text:
            continue

        score = float(scores[index]) if index < len(scores) else 1.0
        if score < MIN_CONFIDENCE and not any(char.isdigit() for char in text):
            continue

        box = boxes[index] if index < len(boxes) else None
        if box is None:
            continue

        try:
            points = [(float(point[0]), float(point[1])) for point in box]
        except (TypeError, ValueError, IndexError):
            points = []
        if not points:
            continue

        xs = [point[0] for point in points]
        ys = [point[1] for point in points]
        boxes_collected.append(
            _OcrBox(
                x0=min(xs),
                y0=min(ys),
                x1=max(xs),
                y1=max(ys),
                text=text,
                score=score,
            )
        )

    return boxes_collected


def _ordered_text(result) -> str:
    """Susun hasil OCR menjadi baris yang mengikuti urutan baca.

    RapidOCR mengembalikan kotak teks per potongan. Pecahan bertumpuk
    digabung lebih dulu, lalu potongan pada baris yang sama disatukan agar
    kalimat tidak terpecah, dan baris diurutkan dari atas ke bawah.
    """
    texts = _to_list(getattr(result, "txts", None))
    boxes = _to_list(getattr(result, "boxes", None))
    items = _merge_stacked_fractions(_collect_boxes(result))

    if not items:
        if not boxes:
            return "\n".join(
                text
                for text in (_clean_ocr_text(raw) for raw in texts)
                if text
            )
        return ""

    heights = sorted(item.height for item in items)
    tolerance = max(6.0, heights[len(heights) // 2] * 0.6)
    items.sort(key=lambda item: (item.center_y, item.x0))

    lines: list[str] = []
    current: list[_OcrBox] = []
    current_y: float | None = None

    for item in items:
        if current_y is None or abs(item.center_y - current_y) <= tolerance:
            current.append(item)
            current_y = (
                item.center_y
                if current_y is None
                else (current_y + item.center_y) / 2
            )
            continue

        lines.append(_join_line([box.text for box in sorted(current, key=lambda b: b.x0)]))
        current = [item]
        current_y = item.center_y

    if current:
        lines.append(_join_line([box.text for box in sorted(current, key=lambda b: b.x0)]))

    return "\n".join(line for line in lines if line)


def _merge_stacked_fractions(items: list[_OcrBox]) -> list[_OcrBox]:
    """Gabungkan kotak angka atas-bawah yang membentuk pecahan menjadi ``a/b``."""
    if len(items) < 2:
        return items

    pairs: list[tuple[float, int, int]] = []
    for top_index, top in enumerate(items):
        if not NUMERIC_FRACTION.match(top.text):
            continue
        for bottom_index, bottom in enumerate(items):
            if top_index == bottom_index or not NUMERIC_FRACTION.match(bottom.text):
                continue
            if top.y1 >= bottom.y1:
                continue

            average_height = (top.height + bottom.height) / 2
            if average_height <= 0:
                continue
            gap = bottom.y0 - top.y1
            if gap < -0.15 * average_height or gap > 0.35 * average_height:
                continue

            overlap = min(top.x1, bottom.x1) - max(top.x0, bottom.x0)
            narrower = min(top.width, bottom.width)
            if narrower <= 0:
                continue
            center_delta = abs((top.x0 + top.x1) / 2 - (bottom.x0 + bottom.x1) / 2)
            if overlap < 0.5 * narrower and center_delta > 0.25 * max(
                top.width, bottom.width
            ):
                continue

            pairs.append((max(0.0, gap), top_index, bottom_index))

    if not pairs:
        return items

    pairs.sort()
    used: set[int] = set()
    merged: list[_OcrBox] = []
    for _gap, top_index, bottom_index in pairs:
        if top_index in used or bottom_index in used:
            continue
        used.update((top_index, bottom_index))
        top = items[top_index]
        bottom = items[bottom_index]
        top_weight = max(1, len(top.text))
        bottom_weight = max(1, len(bottom.text))
        merged.append(
            _OcrBox(
                x0=min(top.x0, bottom.x0),
                y0=top.y0,
                x1=max(top.x1, bottom.x1),
                y1=bottom.y1,
                text=f"{top.text}/{bottom.text}",
                score=(top.score * top_weight + bottom.score * bottom_weight)
                / (top_weight + bottom_weight),
            )
        )

    merged.extend(
        item for index, item in enumerate(items) if index not in used
    )
    return merged


def _join_line(parts: list[str]) -> str:
    line = " ".join(parts)
    line = re.sub(r"\s+([,.;:!?%\)])", r"\1", line)
    line = re.sub(r"\(\s+", "(", line)
    line = re.sub(r"(?<=\d)\s+([.,])\s*(?=\d)", r"\1", line)
    return line.strip()


def _clean_texts(result) -> list[str]:
    return [
        text
        for text in (
            _clean_ocr_text(raw) for raw in _to_list(getattr(result, "txts", None))
        )
        if text
    ]


def _weighted_confidence(result) -> float:
    texts = _clean_texts(result)
    raw_texts = _to_list(getattr(result, "txts", None))
    scores = _to_list(getattr(result, "scores", None))
    if not texts:
        return 0.0
    weighted = 0.0
    total_chars = 0
    for index, raw_text in enumerate(raw_texts):
        text = _clean_ocr_text(raw_text)
        if not text:
            continue
        score = float(scores[index]) if index < len(scores) else 1.0
        weighted += len(text) * max(0.0, min(1.0, score))
        total_chars += len(text)
    if total_chars <= 0:
        return 0.0
    return weighted / total_chars


def _garble_ratio(text: str) -> float:
    tokens = OCR_TOKEN_PATTERN.findall(text.lower())
    if not tokens:
        return 0.0
    suspicious = 0
    for token in tokens:
        if token.isdigit():
            continue
        if len(token) <= 2:
            suspicious += 1
        elif not re.search(r"[aeiou]", token):
            suspicious += 1
        elif len(set(token)) <= 2:
            suspicious += 1
    return suspicious / len(tokens)


def _result_quality(result) -> float:
    """Skor gabungan keyakinan, keterbacaan, dan cakupan teks untuk memilih hasil."""
    texts = _clean_texts(result)
    if not texts:
        return 0.0
    joined = "\n".join(texts)
    total_chars = len(joined)
    confidence = _weighted_confidence(result)
    readable = 1.0 - _garble_ratio(joined)
    coverage = min(total_chars, 1500) / 1500
    return confidence * 0.55 + readable * 0.35 + coverage * 0.10


def _needs_enhancement(result) -> bool:
    texts = _clean_texts(result)
    if not texts:
        return True
    joined = "\n".join(texts)
    if len(joined.replace("\n", "")) < 40:
        return True
    confidence = _weighted_confidence(result)
    if confidence < RETRY_CONFIDENCE:
        return True
    garble = _garble_ratio(joined)
    if garble > 0.55:
        return True
    return confidence < 0.95 and garble > 0.30


def _estimate_skew(gray, max_degrees: float = MAX_SKEW_DEGREES) -> float:
    """Perkiraan sudut kemiringan halaman (derajat) dari profil proyeksi baris."""
    import cv2
    import numpy as np

    height, width = gray.shape[:2]
    scale = min(1.0, 1000.0 / max(1, max(height, width)))
    if scale < 1.0:
        small = cv2.resize(
            gray,
            (max(1, int(width * scale)), max(1, int(height * scale))),
            interpolation=cv2.INTER_AREA,
        )
    else:
        small = gray
    small_height, small_width = small.shape[:2]

    _threshold, binary = cv2.threshold(
        small, 0, 255, cv2.THRESH_BINARY_INV + cv2.THRESH_OTSU
    )
    if cv2.countNonZero(binary) < 50:
        return 0.0

    def profile_score(angle: float) -> float:
        matrix = cv2.getRotationMatrix2D(
            (small_width / 2, small_height / 2), angle, 1.0
        )
        rotated = cv2.warpAffine(
            binary,
            matrix,
            (small_width, small_height),
            flags=cv2.INTER_NEAREST,
            borderValue=0,
        )
        projection = rotated.sum(axis=1, dtype=np.float64)
        return float(np.var(projection))

    coarse_angles = np.arange(-max_degrees, max_degrees + 0.01, 1.0)
    best_angle = max(coarse_angles, key=lambda angle: profile_score(float(angle)))
    best_score = profile_score(float(best_angle))

    refine_angles = np.arange(best_angle - 0.75, best_angle + 0.76, 0.25)
    for angle in refine_angles:
        score = profile_score(float(angle))
        if score > best_score:
            best_score = score
            best_angle = float(angle)

    return round(float(best_angle), 2)


def _enhance_image(image):
    """Siapkan versi gambar yang lebih mudah dibaca OCR (deskew + kontras + denoise).

    Mengembalikan ``None`` bila OpenCV/NumPy tidak tersedia.
    """
    try:
        import cv2
        import numpy as np
    except ImportError:
        return None

    if image.ndim == 3:
        if image.shape[2] == 4:
            gray = cv2.cvtColor(image, cv2.COLOR_RGBA2GRAY)
        else:
            gray = cv2.cvtColor(image, cv2.COLOR_RGB2GRAY)
    else:
        gray = image

    angle = _estimate_skew(gray)
    if abs(angle) >= 0.3:
        height, width = gray.shape[:2]
        matrix = cv2.getRotationMatrix2D((width / 2, height / 2), angle, 1.0)
        processed = cv2.warpAffine(
            gray,
            matrix,
            (width, height),
            flags=cv2.INTER_CUBIC,
            borderMode=cv2.BORDER_CONSTANT,
            borderValue=255,
        )
    else:
        processed = gray

    low, high = np.percentile(processed, (1.5, 98.5))
    if high - low >= 20 and high - low < 235:
        processed = np.clip(
            (processed.astype(np.float32) - low) * 255.0 / (high - low),
            0,
            255,
        ).astype(np.uint8)

    median = cv2.medianBlur(processed, 3)
    residual = float(np.median(np.abs(processed.astype(np.float32) - median)))
    if residual > 4.0:
        processed = cv2.fastNlMeansDenoising(
            processed, None, h=10, templateWindowSize=7, searchWindowSize=21
        )

    return cv2.cvtColor(processed, cv2.COLOR_GRAY2RGB)


def reflow_ocr_text(text: str) -> str:
    """Gabungkan baris OCR yang terpotong menjadi paragraf/kalimat wajar."""
    lines = [line.strip() for line in text.splitlines() if line.strip()]
    if not lines:
        return ""

    paragraphs: list[str] = []
    buffer: list[str] = []

    def flush() -> None:
        if not buffer:
            return
        joined = " ".join(buffer)
        joined = re.sub(r"\s+", " ", joined).strip()
        if joined:
            paragraphs.append(joined)
        buffer.clear()

    for line in lines:
        if _is_heading(line):
            flush()
            paragraphs.append(line)
            continue

        if _is_equation_line(line):
            flush()
            paragraphs.append(line)
            continue

        if not buffer:
            buffer.append(line)
            continue

        previous = buffer[-1]
        if _should_join(previous, line):
            if previous.endswith("-"):
                buffer[-1] = previous[:-1]
                buffer.append(line)
            else:
                buffer.append(line)
        else:
            flush()
            buffer.append(line)

    flush()

    return "\n\n".join(paragraphs)


def _is_heading(line: str) -> bool:
    """Baris pendek yang memang judul bagian, bukan potongan kalimat."""
    stripped = line.strip()
    if not stripped or stripped[-1] in ".!?;:":
        return False

    if not HEADING_PATTERN.match(stripped):
        return False

    return len(stripped.split()) <= 6


def _is_equation_line(line: str) -> bool:
    stripped = line.strip()
    if not stripped:
        return False

    return bool(
        re.search(r"\d", stripped)
        and re.search(r"(?:=|\+|\-|×|÷|:)", stripped)
        and len(stripped.split()) <= 12
    )


def _should_join(previous: str, current: str) -> bool:
    if not previous:
        return False
    if previous[-1] in ".!?;:":
        return False
    if current[:1] in ",.;:)]}":
        return True
    if previous.count("(") > previous.count(")"):
        return True
    if previous.endswith((",", "=", "+", "-", "×", "÷", ":")):
        return True
    if previous.rstrip().lower().endswith(CONTINUATION_WORDS):
        return True
    if current[:1].islower():
        return True
    if current[:1].isdigit() and previous.rstrip().lower().endswith(
        ("sampai", "hingga", "dari", "ke", "nomor", "yaitu", "adalah")
    ):
        return True
    return False
