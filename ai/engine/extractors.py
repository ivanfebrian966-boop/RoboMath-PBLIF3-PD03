"""Ekstraksi teks dari berkas PDF, DOCX, dan TXT."""

from __future__ import annotations

import io
import re
import unicodedata
import zipfile
from dataclasses import dataclass
from pathlib import Path
from xml.etree import ElementTree as ET

from pypdf import PdfReader

SUPPORTED_EXTENSIONS = frozenset({"pdf", "docx", "txt"})
MAX_FILE_BYTES = 10 * 1024 * 1024
MAX_PDF_PAGES = 80
WORD_NS = "{http://schemas.openxmlformats.org/wordprocessingml/2006/main}"


class DocumentExtractionError(ValueError):
    """Berkas tidak dapat dibaca atau tidak mengandung teks yang cukup."""


@dataclass(frozen=True, slots=True)
class ExtractedDocument:
    text: str
    extension: str
    page_count: int


def extract_document(data: bytes, filename: str) -> ExtractedDocument:
    """Membaca berkas dan mengembalikan teks yang sudah dinormalisasi."""
    extension = Path(filename).suffix.lower().lstrip(".")

    if extension not in SUPPORTED_EXTENSIONS:
        raise DocumentExtractionError(
            "Format berkas tidak didukung. Gunakan PDF, DOCX, atau TXT."
        )
    if not data:
        raise DocumentExtractionError("Berkas kosong.")
    if len(data) > MAX_FILE_BYTES:
        raise DocumentExtractionError("Ukuran berkas melebihi batas 10 MB.")

    if extension == "txt":
        text, page_count = _extract_txt(data), 1
    elif extension == "docx":
        text, page_count = _extract_docx(data), 1
    else:
        text, page_count = _extract_pdf(data)

    cleaned = normalize_text(text)
    if len(cleaned) < 40:
        raise DocumentExtractionError(
            "Teks pada berkas terlalu sedikit untuk diringkas."
        )

    if not is_readable_text(cleaned):
        raise DocumentExtractionError(
            "Teks pada PDF tidak dapat dibaca (kemungkinan hasil scan atau memakai font khusus tanpa pemetaan karakter). "
            "Gunakan PDF dengan teks yang dapat disalin, atau ubah ke DOCX/TXT."
        )

    return ExtractedDocument(text=cleaned, extension=extension, page_count=page_count)


def is_readable_text(text: str) -> bool:
    """Memastikan teks hasil ekstraksi bukan artefak glyph PDF (mis. /29/25/26) atau karakter rusak."""
    glyph_tokens = re.findall(r"/\d+", text)
    alpha_words = re.findall(r"[A-Za-zÀ-ÿ]{3,}", text)

    if len(alpha_words) < 5:
        return False

    if len(glyph_tokens) > len(alpha_words):
        return False

    non_space_chars = len(re.sub(r"\s+", "", text))
    if non_space_chars > 0:
        alpha_chars = len(re.findall(r"[A-Za-zÀ-ÿ]", text))
        if (alpha_chars / non_space_chars) < 0.20:
            return False

    return True


def normalize_text(text: str) -> str:
    """Merapikan karakter sebelum proses peringkasan."""
    text = unicodedata.normalize("NFKC", text)
    text = text.replace("\r\n", "\n").replace("\r", "\n")
    text = text.replace("\u00a0", " ").replace("\u200b", "").replace("\x00", "")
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
    except (zipfile.BadZipFile, KeyError) as error:
        raise DocumentExtractionError(
            "Berkas DOCX tidak valid atau bukan dokumen Word."
        ) from error

    try:
        root = ET.fromstring(xml_bytes)
    except ET.ParseError as error:
        raise DocumentExtractionError("Isi DOCX rusak.") from error

    paragraphs: list[str] = []
    for paragraph in root.iter(f"{WORD_NS}p"):
        pieces: list[str] = []
        for node in paragraph.iter():
            if node.tag == f"{WORD_NS}t" and node.text:
                pieces.append(node.text)
            elif node.tag in {f"{WORD_NS}tab", f"{WORD_NS}br", f"{WORD_NS}cr"}:
                pieces.append(" ")
        line = "".join(pieces).strip()
        if line:
            paragraphs.append(line)

    return "\n".join(paragraphs)


def _extract_pdf(data: bytes) -> tuple[str, int]:
    try:
        reader = PdfReader(io.BytesIO(data), strict=False)
        if reader.is_encrypted and not reader.decrypt(""):
            raise DocumentExtractionError("PDF dilindungi kata sandi.")

        total_pages = len(reader.pages)
        page_limit = min(total_pages, MAX_PDF_PAGES)
        pages = [
            reader.pages[index].extract_text() or ""
            for index in range(page_limit)
        ]
    except DocumentExtractionError:
        raise
    except Exception as error:
        raise DocumentExtractionError("Berkas PDF tidak dapat dibaca.") from error

    return "\n".join(pages), total_pages
