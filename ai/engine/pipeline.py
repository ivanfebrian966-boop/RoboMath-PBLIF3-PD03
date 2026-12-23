"""Alur utama: berkas -> ringkasan -> spesifikasi dataset -> soal."""

from __future__ import annotations

from collections.abc import Callable
from pathlib import Path
from typing import Any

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
from .progress import ProgressReporter
from .question_generator import QuestionGenerator
from .summarizer import summarize

ENGINE_VERSION = "algokids-extractive-v1"


def _looks_like_pdf(data: bytes, filename: str) -> bool:
    return Path(filename).suffix.lower() == ".pdf" or b"%PDF-" in data[:1024]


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
    progress: Callable[[dict[str, Any]], None] | None = None,
) -> dict:
    """Menganalisis satu dokumen dan mengembalikan hasil terstruktur."""
    count = max(1, min(20, question_count))
    reporter = ProgressReporter(progress, is_pdf=_looks_like_pdf(data, filename))
    report = reporter.emit if progress is not None else None

    reporter.begin("read", "Membuka dan membaca dokumen...")
    document: ExtractedDocument = extract_document(data, filename, report=report)

    reporter.begin("classify", "Memeriksa apakah dokumen materi matematika SD...")
    if not assume_math:
        is_math, confidence = is_math_document(document.text)
        if not is_math:
            raise NonMathDocumentError(
                f"Dokumen ini terdeteksi bukan materi atau soal Matematika SD (keyakinan MTK: {confidence:.0%}). "
                "RoboMath hanya memproses dokumen Matematika."
            )
    reporter.emit("classify", 1.0, "Materi matematika SD terdeteksi")

    reporter.begin("summarize", "Meringkas materi dan menemukan konsep kunci...")
    summary = summarize(document.text, sentence_count=max(8, count + 3))
    reporter.emit("summarize", 0.6, "Memverifikasi fakta bilangan pada materi...")
    facts = extract_arithmetic_facts(document.text)
    reporter.emit("summarize", 1.0, "Ringkasan materi selesai disusun")

    reporter.begin("detect", "Mencocokkan materi dengan dataset kurikulum...")
    catalog = DatasetCatalog(dataset_path)
    detection = catalog.detect(document.text, summary.key_concepts, grade)
    reporter.emit(
        "detect",
        1.0,
        (
            f"Materi terdeteksi: {detection.material}"
            if detection.material_matched
            else "Materi belum cocok dengan dataset kurikulum"
        ),
    )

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
    def report_question(current: int, total: int) -> None:
        reporter.emit(
            "generate",
            current / max(1, total),
            f"Menyusun soal {current} dari {total}...",
            current=current,
            total=total,
            unit="soal",
        )

    question_progress = report_question if progress is not None else None

    if detection.material_matched:
        reporter.begin("generate", f"Menyusun {count} butir soal...")
        questions = generator.generate(
            detection.blueprints,
            count,
            detection.grade,
            detection.material,
            progress=question_progress,
        )
        reporter.emit(
            "generate",
            1.0,
            f"{len(questions)} butir soal selesai disusun",
            current=len(questions),
            total=count,
            unit="soal",
        )
    else:
        reporter.begin("generate", f"Menyusun {count} butir soal draf...")
        questions = generator.generate_source_drafts(
            count,
            detection.grade,
            detection.material,
            progress=question_progress,
        )
        reporter.emit(
            "generate",
            1.0,
            f"{len(questions)} butir soal draf selesai disusun",
            current=len(questions),
            total=count,
            unit="soal",
        )

    reporter.begin("finalize", "Memeriksa hasil dan mencatat riwayat variasi soal...")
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

    reporter.emit("finalize", 1.0, "Analisis dokumen selesai")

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
