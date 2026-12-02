"""OCR lokal untuk PDF hasil scan atau PDF dengan font tanpa pemetaan karakter.

Modul ini memakai PyMuPDF untuk merender halaman menjadi gambar dan RapidOCR
(model ONNX lokal) untuk mengenali teks. Tidak ada panggilan API/LLM.
"""

from __future__ import annotations

import logging
import os
import re
import threading

LOGGER = logging.getLogger("algokids.ocr")

DEFAULT_ZOOM = float(os.environ.get("AI_OCR_ZOOM", "4.0"))
MIN_CONFIDENCE = float(os.environ.get("AI_OCR_MIN_CONFIDENCE", "0.30"))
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


class OcrUnavailableError(RuntimeError):
    """Dependensi OCR tidak terpasang atau model gagal dimuat."""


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

        try:
            _engine = rapidocr.RapidOCR(params={"Global.log_level": "error"})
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


def ocr_page(document, page_index: int, zoom: float = DEFAULT_ZOOM) -> str:
    """OCR satu halaman PDF dan kembalikan teks yang sudah diurutkan."""
    image = render_page_image(document, page_index, zoom)

    with _inference_lock:
        result = _get_engine()(image)

    return _ordered_text(result)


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


def _ordered_text(result) -> str:
    """Susun hasil OCR menjadi baris yang mengikuti urutan baca.

    RapidOCR mengembalikan kotak teks per potongan. Potongan pada baris yang sama
    digabung agar kalimat tidak terpecah, lalu baris diurutkan dari atas ke bawah.
    """
    texts = _to_list(getattr(result, "txts", None))
    boxes = _to_list(getattr(result, "boxes", None))
    scores = _to_list(getattr(result, "scores", None))

    if not texts:
        return ""

    items: list[tuple[float, float, float, str]] = []
    for index, raw_text in enumerate(texts):
        text = str(raw_text or "").strip()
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

        y_center = sum(point[1] for point in points) / len(points)
        x_left = min(point[0] for point in points)
        height = max(point[1] for point in points) - min(point[1] for point in points)
        items.append((y_center, x_left, height, text))

    if not items:
        return "\n".join(text for text in texts if text)

    heights = sorted(item[2] for item in items)
    tolerance = max(6.0, heights[len(heights) // 2] * 0.6)
    items.sort(key=lambda item: (item[0], item[1]))

    lines: list[str] = []
    current: list[tuple[float, str]] = []
    current_y: float | None = None

    for y_center, x_left, _height, text in items:
        if current_y is None or abs(y_center - current_y) <= tolerance:
            current.append((x_left, text))
            current_y = y_center if current_y is None else (current_y + y_center) / 2
            continue

        lines.append(_join_line([piece for _x, piece in sorted(current)]))
        current = [(x_left, text)]
        current_y = y_center

    if current:
        lines.append(_join_line([piece for _x, piece in sorted(current)]))

    return "\n".join(line for line in lines if line)


def _join_line(parts: list[str]) -> str:
    line = " ".join(parts)
    line = re.sub(r"\s+([,.;:!?%\)])", r"\1", line)
    line = re.sub(r"\(\s+", "(", line)
    line = re.sub(r"(?<=\d)\s+([.,])\s*(?=\d)", r"\1", line)
    return line.strip()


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
