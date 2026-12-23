"""Alur utama: berkas -> ringkasan -> spesifikasi dataset -> soal."""

from __future__ import annotations

from pathlib import Path

from .classifier import NonMathDocumentError, is_math_document
from .dataset import DatasetCatalog
from .extractors import ExtractedDocument, extract_document
from .history import (
    document_key,
    history_disabled,
    load_history,
    question_fingerprint,
    record_history,
)
from .mathfacts import extract_arithmetic_facts
from .question_generator import QuestionGenerator
from .summarizer import summarize

ENGINE_VERSION = "algokids-extractive-v1"


def analyze_document(
    data: bytes,
    filename: str,
    question_count: int = 5,
    dataset_path: Path | str | None = None,
    grade: str | None = None,
    custom_prompt: str | None = None,
    question_type: str | None = None,
    difficulty: str | None = None,
    seed: int | str | None = None,
    history_key: str | None = None,
    assume_math: bool = False,
    history_path: Path | str | None = None,
    use_history: bool = True,
) -> dict:
    """Menganalisis satu dokumen dan mengembalikan hasil terstruktur."""
    count = max(1, min(20, question_count))
    document: ExtractedDocument = extract_document(data, filename)

    if not assume_math:
        is_math, confidence = is_math_document(document.text)
        if not is_math:
            raise NonMathDocumentError(
                f"Dokumen ini terdeteksi bukan materi atau soal Matematika SD (keyakinan MTK: {confidence:.0%}). "
                "RoboMath hanya memproses dokumen Matematika."
            )

    summary = summarize(document.text, sentence_count=max(8, count + 3))
    facts = extract_arithmetic_facts(document.text)

    catalog = DatasetCatalog(dataset_path)
    detection = catalog.detect(document.text, summary.key_concepts, grade)

    history: set[str] = set()
    key = ""
    if use_history and not history_disabled():
        key = document_key(document.text, detection.grade, history_key)
        history = load_history(key, history_path)

    generator = QuestionGenerator(
        summary,
        facts,
        document.text,
        seed=seed,
        prompt=custom_prompt or "",
        question_type="pilihan_ganda",
        difficulty=difficulty,
        history=history,
    )
    questions = (
        generator.generate(
            detection.blueprints, count, detection.grade, detection.material
        )
        if detection.material_matched
        else generator.generate_source_drafts(
            count, detection.grade, detection.material
        )
    )

    if key and questions:
        record_history(
            key,
            [question_fingerprint(question.question) for question in questions],
            history_path,
        )

    warnings: list[str] = []
    if document.ocr_pages > 0:
        warnings.append(
            "Sebagian teks PDF dikenali dengan OCR lokal; periksa kembali ejaan dan angka pada soal."
        )
    if not detection.material_matched:
        warnings.append(
                "Materi belum tercakup dalam dataset kurikulum. "
                "Soal draf disusun dari istilah dan kalimat dokumen dan perlu ditinjau guru."
        )
        if len(questions) < count:
            warnings.append(
                f"Hanya {len(questions)} dari {count} soal yang dapat dibuat karena bukti pada dokumen terbatas."
            )
    if generator.exam.is_exam and questions:
        warnings.append(
            f"Dokumen berisi {len(generator.exam.items)} butir soal ujian; soal baru disusun mengikuti pola butir tersebut."
        )
    elif not facts and not generator.number_facts:
        warnings.append("Tidak ada persamaan angka yang diverifikasi pada dokumen.")
    if any(question.needs_review for question in questions):
        warnings.append("Beberapa soal berupa draf dan sebaiknya ditinjau guru.")
    if generator.history_exhausted:
        warnings.append(
            "Variasi soal untuk dokumen ini sudah banyak dipakai; sebagian soal mungkin mengulang materi yang sama."
        )

    return {
        "engine": ENGINE_VERSION,
        "document": {
            "filename": Path(filename).name,
            "extension": document.extension,
            "page_count": document.page_count,
            "extraction": document.extraction,
            "ocr_pages": document.ocr_pages,
        },
        "detected": {
            "grade": detection.grade,
            "material": detection.material,
            "material_matched": detection.material_matched,
        },
        "summary": {
            "sentences": summary.sentences,
            "key_concepts": summary.key_concepts,
            "statistics": summary.statistics,
        },
        "questions": [question.to_dict() for question in questions],
        "warnings": warnings,
    }
