"""Ekstraksi teks dari berkas PDF, DOCX, dan TXT."""

from __future__ import annotations

import io
import os
import re
import unicodedata
import zipfile
from collections.abc import Callable
from dataclasses import dataclass
from pathlib import Path
from xml.etree import ElementTree as ET

from pypdf import PdfReader

SUPPORTED_EXTENSIONS = frozenset({"pdf", "docx", "txt", "md"})
MAX_FILE_BYTES = 20 * 1024 * 1024
MAX_PDF_PAGES = 80
MAX_OCR_PAGES = max(1, int(os.environ.get("AI_OCR_MAX_PAGES", "40")))
OCR_ENABLED = os.environ.get("AI_OCR_ENABLED", "1").strip().lower() not in {
    "0",
    "false",
    "no",
    "off",
}
WORD_NS = "{http://schemas.openxmlformats.org/wordprocessingml/2006/main}"
MATH_NS = "{http://schemas.openxmlformats.org/officeDocument/2006/math}"
MATH_EXPR_CHECK = re.compile(r"\d+\s*(?:[+\-×x*÷:/=]|\b(?:cm|mm|dm|m|km|kg|g|ons|liter|jam|menit)\b)\s*\d*", re.IGNORECASE)
CONTROL_CHARS = re.compile(r"[\x01-\x08\x0b\x0c\x0e-\x1f\x7f]")
GLYPH_TOKEN = re.compile(r"(?<![\w/])/\d+")


class DocumentExtractionError(ValueError):
    """Berkas tidak dapat dibaca atau tidak mengandung teks yang cukup."""


@dataclass(frozen=True, slots=True)
class ExtractedDocument:
    text: str
    extension: str
    page_count: int
    extraction: str = "text"
    ocr_pages: int = 0


def extract_document(
    data: bytes,
    filename: str,
    report: Callable[..., None] | None = None,
) -> ExtractedDocument:
    """Membaca berkas dan mengembalikan teks yang sudah dinormalisasi."""
    declared_extension = Path(filename).suffix.lower().lstrip(".")
    extension = _detect_extension(data, declared_extension)

    if extension not in SUPPORTED_EXTENSIONS:
        raise DocumentExtractionError(
            "Format berkas tidak didukung. Gunakan PDF, DOCX, atau TXT."
        )
    if not data:
        raise DocumentExtractionError("Berkas kosong.")
    if len(data) > MAX_FILE_BYTES:
        raise DocumentExtractionError(
            f"Ukuran berkas melebihi batas {MAX_FILE_BYTES // (1024 * 1024)} MB."
        )

    method = "text"
    ocr_pages = 0

    if extension in {"txt", "md"}:
        text, page_count = _extract_txt(data), 1
        if report is not None:
            report(
                "read",
                1.0,
                "Teks dokumen selesai dibaca",
                current=1,
                total=1,
                unit="halaman",
            )
    elif extension == "docx":
        text, page_count = _extract_docx(data), 1
        if report is not None:
            report(
                "read",
                1.0,
                "Dokumen DOCX selesai dibaca",
                current=1,
                total=1,
                unit="halaman",
            )
    else:
        text, page_count, method, ocr_pages = _extract_pdf(data, report=report)

    cleaned = normalize_text(text)
    if ocr_pages > 0:
        from .ocr import reflow_ocr_text

        cleaned = normalize_text(reflow_ocr_text(cleaned))

    has_math_expr = bool(MATH_EXPR_CHECK.search(cleaned))
    if len(cleaned) < 20 or (len(cleaned) < 40 and not has_math_expr):
        raise DocumentExtractionError(
            "Teks pada berkas terlalu sedikit untuk diringkas."
        )

    if not is_readable_text(cleaned):
        if extension == "pdf":
            raise DocumentExtractionError(
                "PDF ini valid, tetapi teksnya belum bisa dikenali otomatis. "
                "Pastikan dependensi OCR sudah terpasang (py -m pip install -r ai/requirements.txt), "
                "gunakan PDF dengan kualitas scan lebih baik, atau ubah ke DOCX/TXT."
            )
        raise DocumentExtractionError(
            "Teks pada berkas tidak dapat dibaca otomatis. "
            "Gunakan dokumen dengan teks yang dapat disalin, atau ubah ke DOCX/TXT."
        )

    return ExtractedDocument(
        text=cleaned,
        extension=extension,
        page_count=page_count,
        extraction=method,
        ocr_pages=ocr_pages,
    )


def _detect_extension(data: bytes, declared: str) -> str:
    """Tebak jenis berkas dari isi, bukan hanya dari nama ekstensi."""
    head = data[:4096]

    if b"%PDF-" in head:
        return "pdf"

    if head[:2] == b"PK":
        try:
            with zipfile.ZipFile(io.BytesIO(data)) as archive:
                if "word/document.xml" in archive.namelist():
                    return "docx"
        except zipfile.BadZipFile:
            pass

    if declared == "markdown":
        return "md"
    if not declared:
        return "txt"
    return declared


def is_readable_text(text: str) -> bool:
    """Memastikan teks hasil ekstraksi bukan artefak glyph PDF (mis. /29/25/26) atau karakter rusak."""
    # Cocokkan token glyph-ID seperti /29/25/26, namun hindari pecahan (1/2, 3/4) atau tanggal (17/08/2025)
    glyph_tokens = GLYPH_TOKEN.findall(text)
    cid_tokens = re.findall(r"\(cid:\d+\)", text, re.IGNORECASE)
    alpha_words = re.findall(r"[A-Za-zÀ-ÿ]{3,}", text)
    math_exprs = re.findall(r"\d+\s*[+\-×x*÷:/=]\s*\d+", text)

    if len(alpha_words) < 3 and len(math_exprs) < 2:
        return False

    if len(glyph_tokens) >= 3 and len(alpha_words) < len(glyph_tokens) * 4:
        return False

    if len(glyph_tokens) > max(len(alpha_words), 5):
        return False

    if len(cid_tokens) > max(len(alpha_words), 5):
        return False

    non_space_chars = len(re.sub(r"\s+", "", text))
    if non_space_chars > 0:
        replacement_chars = text.count("\ufffd") + text.count("\u25a1")
        if (replacement_chars / non_space_chars) > 0.10:
            return False

        control_chars = len(CONTROL_CHARS.findall(text))
        if (control_chars / non_space_chars) > 0.02:
            return False

        alpha_chars = len(re.findall(r"[A-Za-zÀ-ÿ]", text))
        math_safe_chars = len(re.findall(r"[A-Za-zÀ-ÿ0-9+\-×÷=/:.,%()?!]", text))
        # Lembar latihan hitung boleh didominasi angka selama mayoritas karakternya wajar
        if (alpha_chars / non_space_chars) < 0.20:
            if len(math_exprs) < 2 or (math_safe_chars / non_space_chars) < 0.60:
                return False

    return True


def _text_score(text: str) -> float:
    """Skor kasar kualitas teks untuk memilih hasil ekstraksi terbaik per halaman."""
    if not text:
        return 0.0

    normalized = normalize_text(text)
    if not normalized:
        return 0.0

    alpha_words = len(re.findall(r"[A-Za-zÀ-ÿ]{2,}", normalized))
    math_exprs = len(re.findall(r"\d+\s*[+\-×x*÷:/=]\s*\d+", normalized))
    digits = len(re.findall(r"\d", normalized))
    control_chars = len(CONTROL_CHARS.findall(text))
    glyph_tokens = len(GLYPH_TOKEN.findall(text))
    boxes = text.count("\u25a1") + text.count("\ufffd")

    return (
        alpha_words * 3
        + math_exprs * 4
        + min(len(normalized), 2000) / 200
        + min(digits, 200) / 100
        - control_chars * 2
        - glyph_tokens * 10
        - boxes
    )


def _page_needs_ocr(text: str) -> bool:
    normalized = normalize_text(text)
    if len(normalized) < 30:
        return True
    return not is_readable_text(normalized)


def _line_signature(line: str) -> str:
    """Ciri baris tanpa simbol/nomor halaman, dipakai untuk mendeteksi header/footer berulang."""
    normalized = re.sub(r"[^\w\s]+", " ", line.strip().lower())
    normalized = re.sub(r"\s+", " ", normalized).strip()
    if len(normalized) < 10:
        return ""
    return re.sub(r"\d+", "#", normalized)


def _boilerplate_signatures(pages: list[str]) -> set[str]:
    """Baris yang muncul di sebagian besar halaman biasanya hanya header/footer."""
    if len(pages) < 3:
        return set()

    counts: dict[str, int] = {}
    for page in pages:
        signatures = {
            signature
            for signature in (
                _line_signature(line)
                for line in normalize_text(page).split("\n")
            )
            if signature
        }
        for signature in signatures:
            counts[signature] = counts.get(signature, 0) + 1

    threshold = max(3, int(len(pages) * 0.6 + 0.999))
    return {
        signature
        for signature, count in counts.items()
        if count >= threshold
    }


def _meaningful_text_length(text: str, boilerplate: set[str]) -> int:
    """Panjang teks halaman setelah membuang header/footer berulang."""
    total = 0
    for line in normalize_text(text).split("\n"):
        signature = _line_signature(line)
        if signature and signature in boilerplate:
            continue
        total += len(line.strip())
    return total


def _page_image_ratio(page) -> float:
    """Perkiraan luas gambar pada halaman (0.0 - 1.0)."""
    try:
        rect = page.rect
        page_area = max(1.0, float(rect.width) * float(rect.height))
        covered = 0.0
        for info in page.get_image_info():
            bbox = info.get("bbox")
            if not bbox:
                continue
            width = max(0.0, float(bbox[2]) - float(bbox[0]))
            height = max(0.0, float(bbox[3]) - float(bbox[1]))
            covered += width * height
        return min(1.0, covered / page_area)
    except Exception:
        return 0.0


def _needs_ocr_for_page(text: str, boilerplate: set[str], image_ratio: float) -> bool:
    """Halaman hasil scan sering hanya menyisakan header/footer di lapisan teks."""
    if _page_needs_ocr(text):
        return True

    return image_ratio >= 0.5 and _meaningful_text_length(text, boilerplate) < 120


def _strip_boilerplate(pages: list[str]) -> list[str]:
    """Buang header/footer yang berulang di banyak halaman."""
    boilerplate = _boilerplate_signatures(pages)
    if not boilerplate:
        return pages

    cleaned: list[str] = []
    for page in pages:
        kept: list[str] = []
        for line in page.split("\n"):
            signature = _line_signature(line)
            if signature and signature in boilerplate:
                continue
            kept.append(line)
        cleaned.append("\n".join(kept))
    return cleaned


def normalize_text(text: str) -> str:
    """Merapikan karakter sebelum proses peringkasan."""
    text = unicodedata.normalize("NFKC", text)
    text = text.replace("\r\n", "\n").replace("\r", "\n")
    text = text.replace("\u00a0", " ").replace("\u200b", "").replace("\x00", "")
    text = CONTROL_CHARS.sub("", text)
    text = text.replace("\u2212", "-").replace("\u2236", ":").replace("\u22c5", "×").replace("\u2219", "×")
    text = re.sub(r"(?<=\d)\s*[\u2013\u2014]\s*(?=\d)", "-", text)
    text = re.sub(r"[ \t]+", " ", text)
    text = re.sub(r" *\n *", "\n", text)
    text = re.sub(r"\n{3,}", "\n\n", text)
    return text.strip()


def _extract_txt(data: bytes) -> str:
    for encoding in ("utf-8-sig", "utf-8", "cp1252", "latin-1"):
        try:
            return data.decode(encoding)
        except UnicodeDecodeError:
            continue
    raise DocumentExtractionError("Pengkodean teks tidak dikenali.")


def _extract_docx(data: bytes) -> str:
    try:
        with zipfile.ZipFile(io.BytesIO(data)) as archive:
            xml_bytes = archive.read("word/document.xml")
            extra_xmls = [
                archive.read(name)
                for name in sorted(archive.namelist())
                if re.match(r"^word/(?:header|footer)\d*\.xml$", name)
            ]
    except (zipfile.BadZipFile, KeyError) as error:
        raise DocumentExtractionError(
            "Berkas DOCX tidak valid atau bukan dokumen Word."
        ) from error

    paragraphs = _extract_docx_xml_paragraphs(xml_bytes)
    if len("\n".join(paragraphs)) < 40 and extra_xmls:
        for extra in extra_xmls:
            paragraphs.extend(_extract_docx_xml_paragraphs(extra))

    return "\n".join(paragraphs)


def _extract_docx_xml_paragraphs(xml_bytes: bytes) -> list[str]:
    try:
        root = ET.fromstring(xml_bytes)
    except ET.ParseError as error:
        raise DocumentExtractionError("Isi DOCX rusak.") from error

    paragraphs: list[str] = []
    text_tags = {f"{WORD_NS}t", f"{MATH_NS}t"}
    break_tags = {f"{WORD_NS}tab", f"{WORD_NS}br", f"{WORD_NS}cr"}

    for paragraph in root.iter(f"{WORD_NS}p"):
        pieces: list[str] = []
        for node in paragraph.iter():
            if node.tag in text_tags and node.text:
                pieces.append(node.text)
            elif node.tag in break_tags:
                pieces.append(" ")
        line = "".join(pieces).strip()
        if line:
            paragraphs.append(line)
    return paragraphs


def _extract_pdf(
    data: bytes,
    report: Callable[..., None] | None = None,
) -> tuple[str, int, str, int]:
    """Ekstrak PDF dengan tiga lapis: pypdf -> PyMuPDF -> OCR lokal."""
    reader = None
    try:
        reader = PdfReader(io.BytesIO(data), strict=False)
        if reader.is_encrypted and not reader.decrypt(""):
            raise DocumentExtractionError("PDF dilindungi kata sandi.")
    except DocumentExtractionError:
        raise
    except Exception:
        reader = None

    fitz_document = None
    try:
        import pymupdf

        fitz_document = pymupdf.open(stream=data, filetype="pdf")
    except Exception:
        fitz_document = None

    if reader is None and fitz_document is None:
        raise DocumentExtractionError("Berkas PDF tidak dapat dibaca.")

    try:
        if reader is not None:
            try:
                total_pages = len(reader.pages)
            except Exception:
                total_pages = len(fitz_document) if fitz_document is not None else 0
        else:
            total_pages = len(fitz_document)

        if total_pages <= 0:
            raise DocumentExtractionError("PDF tidak memiliki halaman yang dapat dibaca.")

        page_limit = min(total_pages, MAX_PDF_PAGES)
        if report is not None:
            report(
                "read",
                0.0,
                f"Membuka PDF ({total_pages} halaman)...",
                current=0,
                total=page_limit,
                unit="halaman",
                pages_total=total_pages,
            )
        chosen: list[str] = []
        methods: list[str] = []

        for index in range(page_limit):
            candidates: list[tuple[str, str]] = []

            if reader is not None:
                try:
                    text = reader.pages[index].extract_text() or ""
                    if len(text.strip()) < 15:
                        try:
                            layout_text = reader.pages[index].extract_text(
                                extraction_mode="layout"
                            ) or ""
                            if len(layout_text.strip()) > len(text.strip()):
                                text = layout_text
                        except TypeError:
                            pass
                    candidates.append(("pypdf", text))
                except Exception:
                    candidates.append(("pypdf", ""))

            if fitz_document is not None:
                try:
                    candidates.append(("pymupdf", fitz_document[index].get_text("text") or ""))
                except Exception:
                    candidates.append(("pymupdf", ""))

            method, best_text = max(candidates, key=lambda item: _text_score(item[1]))
            chosen.append(best_text)
            methods.append(method)
            if report is not None:
                report(
                    "read",
                    (index + 1) / page_limit,
                    f"Membaca halaman {index + 1} dari {page_limit}",
                    current=index + 1,
                    total=page_limit,
                    unit="halaman",
                    page=index + 1,
                    pages_total=total_pages,
                )

        # Halaman scan biasanya tetap menghasilkan header/footer di lapisan teks,
        # sehingga skor teks terlihat wajar. Bandingkan dengan baris yang berulang
        # di banyak halaman agar halaman seperti itu tetap di-OCR.
        boilerplate = _boilerplate_signatures(chosen)
        ocr_candidates: list[int] = []
        for index, page_text in enumerate(chosen):
            image_ratio = (
                _page_image_ratio(fitz_document[index])
                if fitz_document is not None
                else 0.0
            )
            if _needs_ocr_for_page(page_text, boilerplate, image_ratio):
                ocr_candidates.append(index)

        ocr_pages = 0
        if OCR_ENABLED and ocr_candidates and fitz_document is not None:
            from .ocr import OcrUnavailableError, ocr_page

            candidates_to_scan = ocr_candidates[:MAX_OCR_PAGES]
            ocr_total = len(candidates_to_scan)
            ocr_done = 0
            if report is not None:
                report(
                    "ocr",
                    0.0,
                    f"Menyiapkan OCR untuk {ocr_total} halaman scan...",
                    current=0,
                    total=ocr_total,
                    unit="halaman",
                    pages_total=total_pages,
                )

            for index in candidates_to_scan:
                if report is not None:
                    report(
                        "ocr",
                        ocr_done / ocr_total,
                        f"Memindai halaman {index + 1} dengan OCR ({ocr_done + 1}/{ocr_total})",
                        current=ocr_done,
                        total=ocr_total,
                        unit="halaman",
                        page=index + 1,
                        pages_total=total_pages,
                    )
                try:
                    ocr_text = ocr_page(fitz_document, index)
                except OcrUnavailableError:
                    break
                except Exception:
                    ocr_done += 1
                    continue

                if not ocr_text.strip():
                    ocr_done += 1
                    continue

                if (
                    _text_score(ocr_text) > _text_score(chosen[index])
                    or not is_readable_text(normalize_text(chosen[index]))
                ):
                    chosen[index] = ocr_text
                    methods[index] = "ocr"
                    ocr_pages += 1

                ocr_done += 1
                if report is not None:
                    report(
                        "ocr",
                        ocr_done / ocr_total,
                        f"Halaman {index + 1} selesai dipindai dengan OCR ({ocr_done}/{ocr_total})",
                        current=ocr_done,
                        total=ocr_total,
                        unit="halaman",
                        page=index + 1,
                        pages_total=total_pages,
                    )

        chosen = _strip_boilerplate(chosen)

        ocr_methods = methods.count("ocr")
        if ocr_methods == 0:
            method = "pymupdf" if methods.count("pymupdf") > methods.count("pypdf") else "pypdf"
        elif ocr_methods >= max(1, page_limit // 2):
            method = "ocr"
        else:
            method = "mixed"

        # Jika sebagian halaman sudah terbaca, buang halaman yang tetap berupa
        # artefak glyph agar tidak mencemari ringkasan dan pembuatan soal.
        readable_pages = [
            page
            for page in chosen
            if page and is_readable_text(normalize_text(page))
        ]
        if readable_pages:
            chosen = [
                page if not page or is_readable_text(normalize_text(page)) else ""
                for page in chosen
            ]

        text = "\n\n".join(page for page in chosen if page)

        return text, total_pages, method, ocr_pages
    finally:
        if fitz_document is not None:
            try:
                fitz_document.close()
            except Exception:
                pass
