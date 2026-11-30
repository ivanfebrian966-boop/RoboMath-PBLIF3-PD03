"""Pengujian mesin AI AlgoKids dengan unittest."""

from __future__ import annotations

import io
import sys
import tempfile
import unittest
import zipfile
from pathlib import Path
from xml.sax.saxutils import escape

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from engine.classifier import NonMathDocumentError  # noqa: E402
from engine.extractors import DocumentExtractionError, extract_document, is_readable_text  # noqa: E402
from engine.mathfacts import extract_arithmetic_facts  # noqa: E402
from engine.pipeline import analyze_document  # noqa: E402
from engine.summarizer import extract_key_concepts, summarize  # noqa: E402

SAMPLE_TEXT = """Penjumlahan sampai 10

Kelas 1 mempelajari penjumlahan bilangan sampai 10. Penjumlahan adalah operasi \
menggabungkan dua kumpulan benda menjadi satu kumpulan. Contohnya, 3 + 4 = 7. \
Jadi Ani memiliki 3 apel dan mendapat 4 apel lagi sehingga menjadi 7 apel. \
Pengurangan adalah operasi mengurangi nilai suatu bilangan. Contoh lain, 9 - 2 = 7. \
Bilangan cacah dipakai untuk menghitung banyak benda di sekitar kita."""


class ExtractorTests(unittest.TestCase):
    def test_extracts_plain_text(self) -> None:
        document = extract_document(SAMPLE_TEXT.encode("utf-8"), "materi.txt")

        self.assertEqual(document.extension, "txt")
        self.assertIn("Penjumlahan adalah operasi", document.text)

    def test_extracts_docx_paragraphs(self) -> None:
        paragraphs = "".join(
            f"<w:p><w:r><w:t>{escape(line)}</w:t></w:r></w:p>"
            for line in SAMPLE_TEXT.splitlines()
            if line
        )
        xml = (
            '<?xml version="1.0" encoding="UTF-8"?>'
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            f"<w:body>{paragraphs}</w:body></w:document>"
        )
        buffer = io.BytesIO()
        with zipfile.ZipFile(buffer, "w") as archive:
            archive.writestr("word/document.xml", xml)

        document = extract_document(buffer.getvalue(), "materi.docx")

        self.assertEqual(document.extension, "docx")
        self.assertIn("3 + 4 = 7", document.text)

    def test_rejects_unsupported_extension(self) -> None:
        with self.assertRaises(DocumentExtractionError):
            extract_document(SAMPLE_TEXT.encode("utf-8"), "materi.doc")

    def test_rejects_garbled_pdf_glyph_ids(self) -> None:
        garbled = "/29/25/26/39/32/39/26/27/30 " * 20
        self.assertFalse(is_readable_text(garbled))
        self.assertTrue(is_readable_text(SAMPLE_TEXT))


class SummaryTests(unittest.TestCase):
    def test_finds_key_concepts_from_material(self) -> None:
        concepts = extract_key_concepts(SAMPLE_TEXT.split(". "))

        self.assertIn("penjumlahan", concepts)
        self.assertIn("bilangan", concepts)

    def test_summary_keeps_sentence_with_equation(self) -> None:
        summary = summarize(SAMPLE_TEXT, sentence_count=5)

        self.assertTrue(any("3 + 4 = 7" in sentence for sentence in summary.sentences))
        self.assertGreater(summary.statistics["sentence_count"], 0)

    def test_extracts_verified_arithmetic_facts(self) -> None:
        facts = extract_arithmetic_facts(SAMPLE_TEXT)

        self.assertEqual(len(facts), 2)
        self.assertEqual(facts[0].expression, "3 + 4 = 7")
        self.assertEqual(facts[0].result, 7)
        self.assertEqual(facts[1].operator, "-")

    def test_ignores_incorrect_equation(self) -> None:
        facts = extract_arithmetic_facts("Contoh soal: 2 + 2 = 5 pada materi ini.")

        self.assertEqual(facts, [])


class PipelineTests(unittest.TestCase):
    def test_generates_questions_from_dataset_blueprints(self) -> None:
        result = analyze_document(
            data=SAMPLE_TEXT.encode("utf-8"),
            filename="penjumlahan.txt",
            question_count=5,
        )

        self.assertEqual(result["detected"]["grade"], "Grade 1")
        self.assertTrue(result["detected"]["material_matched"])
        self.assertEqual(len(result["questions"]), 5)

        for question in result["questions"]:
            self.assertEqual(len(question["options"]), 4)
            self.assertIn(question["answer"], question["options"])
            self.assertTrue(question["question"])

        self.assertTrue(
            any(question["answer"] == "7" for question in result["questions"])
        )

    def test_respects_requested_question_count(self) -> None:
        result = analyze_document(
            data=SAMPLE_TEXT.encode("utf-8"),
            filename="penjumlahan.txt",
            question_count=17,
        )

        self.assertEqual(len(result["questions"]), 17)

    def test_rejects_non_math_document(self) -> None:
        imk_text = (
            "Praktikum Interaksi Manusia dan Komputer (IMK) membahas evaluasi heuristik, "
            "usability antarmuka pengguna, wireframe, dan prototype aplikasi menggunakan Figma."
        )
        with self.assertRaises(NonMathDocumentError):
            analyze_document(
                data=imk_text.encode("utf-8"),
                filename="P3_IMK.txt",
                question_count=5,
            )


if __name__ == "__main__":
    unittest.main()
