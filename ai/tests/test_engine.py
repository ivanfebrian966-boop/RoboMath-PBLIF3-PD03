"""Pengujian mesin AI AlgoKids dengan unittest."""

from __future__ import annotations

import importlib.util
import io
import json
import os
import random
import sys
import tempfile
import threading
import unittest
import zipfile
from http.client import HTTPConnection
from http.server import ThreadingHTTPServer
from pathlib import Path
from unittest.mock import patch
from xml.sax.saxutils import escape

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from engine.classifier import NonMathDocumentError  # noqa: E402
from engine.dataset import DatasetCatalog  # noqa: E402
from engine.exampaper import (  # noqa: E402
    build_variant,
    format_number,
    normalize_numbers,
    parse_exam_items,
    parse_exam_paper,
    safe_eval,
)
from engine.extractors import (  # noqa: E402
    DocumentExtractionError,
    _boilerplate_signatures,
    _needs_ocr_for_page,
    _page_needs_ocr,
    _strip_boilerplate,
    _text_score,
    extract_document,
    is_readable_text,
)
from engine.mathfacts import extract_arithmetic_facts  # noqa: E402
from engine.numberfacts import (  # noqa: E402
    extract_number_facts,
    number_to_words,
    parse_number_words,
)
from engine.ocr import (  # noqa: E402
    _enhance_image,
    _estimate_skew,
    _needs_enhancement,
    _ordered_text,
    _result_quality,
    reflow_ocr_text,
)
from engine.pipeline import analyze_document  # noqa: E402
from engine.summarizer import extract_key_concepts, summarize  # noqa: E402

SAMPLE_TEXT = """Penjumlahan sampai 100

Kelas 3 mempelajari penjumlahan bilangan sampai 100. Penjumlahan adalah operasi \
menggabungkan dua kumpulan benda menjadi satu kumpulan. Contohnya, 3 + 4 = 7. \
Jadi Ani memiliki 3 apel dan mendapat 4 apel lagi sehingga menjadi 7 apel. \
Pengurangan adalah operasi mengurangi nilai suatu bilangan. Contoh lain, 9 - 2 = 7. \
Bilangan cacah dipakai untuk menghitung banyak benda di sekitar kita."""

SAMPLE_EXAM = """Soal Ujian Matematika SD

1. Hasil dari 500 + 75 x 12 adalah....
A. 6.900
B. 1.400
C. 900
D. 587

2. Hasil dari 8 - 4 : (-2) + 6 adalah....
A. 1
B. 4
C. 12
D. 16

3. FPB dari 27, 45 dan 63 adalah....
A. 3
B. 8
C. 9
D. 10

4. Hasil penjualan kue Bu Ipah selama satu minggu adalah: 21, 30, 20, 27, 25, 22 dan 30.
Rata-rata penjualan kue tersebut adalah....
A. 24
B. 25
C. 26
D. 27

5. Data nilai ulangan beberapa siswa: 5, 6, 5, 8, 8, 8, 9, 6, 7, 7 dan 6.
Median dari data tersebut adalah....
A. 5
B. 6
C. 7
D. 8

6. Nilai ulangan siswa: 9, 9, 6, 7, 7, 8, 5, 5, 8, 6, 7, 7, 7, 9, 7, 7, 6, 6, 8 dan 6.
Modus dari data tersebut adalah....
A. 6
B. 7
C. 8
D. 9
"""

SAMPLE_GRADE_THREE_EXAM = """Latihan Bilangan Cacah Kelas 3

1. Hasil penjumlahan bilangan cacah 24 + 15 adalah....
A. 39
B. 38
C. 40
D. 41

2. Hasil pengurangan bilangan cacah 67 - 25 adalah....
A. 32
B. 42
C. 52
D. 92

3. Hasil perkalian bilangan cacah 6 * 7 adalah....
A. 36
B. 40
C. 42
D. 48

4. Hasil penjumlahan bilangan cacah 35 + 42 adalah....
A. 67
B. 77
C. 87
D. 97

5. Hasil pengurangan bilangan cacah 90 - 36 adalah....
A. 44
B. 54
C. 64
D. 74
"""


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

    def test_accepts_fraction_heavy_math_document(self) -> None:
        fraction_text = (
            "Latihan pecahan SD: 1/2 + 1/4 = 3/4, 2/3 + 1/6 = 5/6, "
            "3/5 + 1/5 = 4/5, 7/8 - 3/8 = 4/8, 5/10 + 2/10 = 7/10."
        )
        self.assertTrue(is_readable_text(fraction_text))

    def test_extracts_docx_office_math_equations(self) -> None:
        xml = (
            '<?xml version="1.0" encoding="UTF-8"?>'
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            'xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math">'
            "<w:body><w:p>"
            "<w:r><w:t>Hitunglah hasil dari </w:t></w:r>"
            "<m:oMath><m:r><m:t>12 + 8 = 20</m:t></m:r></m:oMath>"
            "<w:r><w:t> pada latihan penjumlahan ini.</w:t></w:r>"
            "</w:p></w:body></w:document>"
        )
        buffer = io.BytesIO()
        with zipfile.ZipFile(buffer, "w") as archive:
            archive.writestr("word/document.xml", xml)

        document = extract_document(buffer.getvalue(), "persamaan.docx")

        self.assertIn("12 + 8 = 20", document.text)


class OcrFallbackTests(unittest.TestCase):
    def test_detects_pages_that_need_ocr(self) -> None:
        garbled = "/0 /1/2/3/4/5/2/3/6/7/2\u25a1/9/10/3/9/7\u25a1/11/12/13/1/14\u25a1"
        readable = (
            "Bilangan dua angka dimulai dari 10, 11, 12, sampai 99. "
            "10 satuan dapat disebut 1 puluhan."
        )

        self.assertTrue(_page_needs_ocr(garbled))
        self.assertFalse(_page_needs_ocr(readable))
        self.assertGreater(_text_score(readable), _text_score(garbled))

    def test_reflow_joins_wrapped_ocr_lines(self) -> None:
        text = "\n".join(
            [
                "Ayo Mengingat",
                "Bilangan dan Lambang Bilangan Cacah sampai",
                "1.000",
                "Bilangan dua angka dimulai dari 10, 11, 12, ... , 99.",
                "Setelah kalian mengingat bilangan",
                "dua angka, bagaimana dengan",
                "bilangan tiga angka?",
                "10 satuan dapat disebut 1 puluhan.",
            ]
        )

        result = reflow_ocr_text(text)

        self.assertIn("Ayo Mengingat", result)
        self.assertIn("Cacah sampai 1.000", result)
        self.assertIn(
            "Setelah kalian mengingat bilangan dua angka, bagaimana dengan bilangan tiga angka?",
            result,
        )
        self.assertNotIn("Setelah kalian mengingat bilangan\n", result)

    def test_ordered_text_sorts_ocr_boxes_into_reading_order(self) -> None:
        result = type(
            "OcrResult",
            (),
            {
                "txts": ["kedua", "pertama"],
                "boxes": [
                    [[60, 20], [120, 20], [120, 30], [60, 30]],
                    [[10, 20], [50, 20], [50, 30], [10, 30]],
                ],
                "scores": [0.9, 0.9],
            },
        )()

        self.assertEqual(_ordered_text(result), "pertama kedua")

    def test_ordered_text_rebuilds_stacked_fraction(self) -> None:
        result = type(
            "OcrResult",
            (),
            {
                "txts": ["A.", "1", "18", "Pilih"],
                "boxes": [
                    [[40, 48], [80, 48], [80, 68], [40, 68]],
                    [[58, 30], [70, 30], [70, 44], [58, 44]],
                    [[54, 46], [74, 46], [74, 66], [54, 66]],
                    [[120, 48], [170, 48], [170, 68], [120, 68]],
                ],
                "scores": [0.99, 0.99, 0.99, 0.99],
            },
        )()

        self.assertEqual(_ordered_text(result), "A. 1/18 Pilih")

    def test_ordered_text_drops_cjk_hallucination(self) -> None:
        result = type(
            "OcrResult",
            (),
            {
                "txts": ["3 \u5341 10", "\u5e38", "1/2"],
                "boxes": [
                    [[10, 10], [60, 10], [60, 24], [10, 24]],
                    [[100, 10], [110, 10], [110, 24], [100, 24]],
                    [[10, 30], [40, 30], [40, 44], [10, 44]],
                ],
                "scores": [0.9, 0.5, 0.95],
            },
        )()

        ordered = _ordered_text(result)
        self.assertIn("3 10", ordered)
        self.assertNotIn("\u5341", ordered)
        self.assertNotIn("\u5e38", ordered)

    def test_needs_enhancement_flags_low_confidence_result(self) -> None:
        good = type(
            "OcrResult",
            (),
            {
                "txts": ["Bilangan dua angka dimulai dari 10 sampai 99"] * 2,
                "scores": [0.98, 0.97],
            },
        )()
        weak = type(
            "OcrResult",
            (),
            {
                "txts": ["Bilangan dua angka dimulai dari 10 sampai 99"],
                "scores": [0.55],
            },
        )()
        garbled = type(
            "OcrResult",
            (),
            {
                "txts": ["xq zt rk bv nm kl pp qw rr ww tt yy"],
                "scores": [0.99],
            },
        )()

        self.assertFalse(_needs_enhancement(good))
        self.assertTrue(_needs_enhancement(weak))
        self.assertTrue(_needs_enhancement(garbled))
        self.assertGreater(_result_quality(good), _result_quality(weak))
        self.assertGreater(_result_quality(weak), _result_quality(garbled))

    @unittest.skipUnless(
        importlib.util.find_spec("cv2") and importlib.util.find_spec("numpy"),
        "OpenCV/NumPy tidak terpasang",
    )
    def test_enhance_image_deskews_and_normalizes_contrast(self) -> None:
        import cv2
        import numpy as np

        image = np.full((400, 300, 3), 180, dtype=np.uint8)
        for y in range(60, 340, 24):
            cv2.line(image, (40, y), (260, y), (60, 60, 60), 3)
        angle = 4.0
        matrix = cv2.getRotationMatrix2D((150, 200), angle, 1.0)
        rotated = cv2.warpAffine(
            image,
            matrix,
            (300, 400),
            flags=cv2.INTER_LINEAR,
            borderValue=(180, 180, 180),
        )
        gray = cv2.cvtColor(rotated, cv2.COLOR_RGB2GRAY)

        estimated = _estimate_skew(gray)
        enhanced = _enhance_image(rotated)

        self.assertGreater(abs(estimated), 1.5)
        self.assertIsNotNone(enhanced)
        self.assertEqual(enhanced.shape, rotated.shape)
        self.assertEqual(enhanced.dtype, np.uint8)
        self.assertGreater(int(enhanced[0, 0, 0]), 200)

    def test_garbled_glyph_block_is_not_readable(self) -> None:
        glyph_block = "/18/19 \u25a1 /21/22/23/24/25/26/24/25 \u25a1 " * 40

        self.assertFalse(is_readable_text(glyph_block))
        self.assertLessEqual(_text_score(glyph_block), 0)

    def test_scanned_page_with_large_image_needs_ocr(self) -> None:
        pages = [
            f"Diunduh dari http://contoh.test Soal UN Matematika Halaman {number}"
            for number in range(1, 5)
        ]
        boilerplate = _boilerplate_signatures(pages)
        header = pages[0]
        rich_text = (
            "Hasil dari 500 + 75 x 12 adalah 1.400. Bu Ayu mempunyai 162 buku tulis "
            "dan membeli lagi 15 ikat yang setiap ikatnya berisi 18 buku tulis. "
            "Berapa buku tulis yang diterima setiap anak jika dibagikan kepada 27 anak?"
        )

        self.assertTrue(_needs_ocr_for_page(header, boilerplate, 0.81))
        self.assertFalse(_needs_ocr_for_page(rich_text, boilerplate, 0.81))
        self.assertFalse(_needs_ocr_for_page(header, boilerplate, 0.10))

    def test_repeated_header_and_footer_are_stripped(self) -> None:
        topics = ["pecahan senilai", "bangun datar", "satuan panjang", "diagram batang"]
        pages = [
            f"Diunduh dari http://contoh.test Soal UN Matematika Halaman {number}\n\n"
            f"Materi {topic} dijelaskan lengkap pada halaman ini.\n\n"
            f"MAT-SD/MI-P1-2012/2013 {'©' if number % 2 else ''}Hak Cipta pada Pusat Penilaian"
            for number, topic in enumerate(topics, start=1)
        ]

        cleaned = _strip_boilerplate(pages)

        for page, topic in zip(cleaned, topics):
            self.assertNotIn("Diunduh dari", page)
            self.assertNotIn("Hak Cipta", page)
            self.assertIn(topic, page)


class NumberFactTests(unittest.TestCase):
    def test_parses_and_writes_indonesian_number_names(self) -> None:
        self.assertEqual(parse_number_words("tujuh ratus tiga"), 703)
        self.assertEqual(parse_number_words("lima ratus tujuh puluh dua"), 572)
        self.assertEqual(number_to_words(634), "enam ratus tiga puluh empat")

    def test_extracts_number_examples_from_material(self) -> None:
        text = (
            "Bilangan 703 dapat dituliskan dalam bentuk:\n"
            "Ratusan Puluhan Satuan\n7 0 3\nTujuh ratus tiga\n"
            "Jadi, 703 dibaca tujuh ratus tiga.\n"
            "Lima ratus tujuh puluh dua ditulis 572."
        )
        facts = {fact.number: fact for fact in extract_number_facts(text)}

        self.assertEqual(facts[703].name, "tujuh ratus tiga")
        self.assertEqual(facts[572].name, "lima ratus tujuh puluh dua")
        self.assertIn("703", facts[703].source)


class SummaryTests(unittest.TestCase):
    def test_finds_key_concepts_from_material(self) -> None:
        concepts = extract_key_concepts(SAMPLE_TEXT.split(". "))

        self.assertIn("penjumlahan", concepts)
        self.assertIn("bilangan", concepts)

    def test_summary_keeps_sentence_with_equation(self) -> None:
        summary = summarize(SAMPLE_TEXT, sentence_count=5)

        self.assertTrue(any("3 + 4 = 7" in sentence for sentence in summary.sentences))
        self.assertGreater(summary.statistics["sentence_count"], 0)

    def test_summary_skips_lead_in_sentences(self) -> None:
        text = (
            "Bilangan cacah ialah bilangan yang terdiri dari bilangan asli dan bilangan nol.\n"
            "Sehingga kita dapat membentuk himpunan bilangan cacah, yaitu:\n"
            "Bilangan cacah genap adalah bilangan cacah yang habis dibagi dua.\n"
            "Bilangan prima adalah bilangan lebih dari 1 yang hanya dapat dibagi "
            "oleh dua bilangan berbeda, yakni bilangan itu sendiri dan 1."
        )

        summary = summarize(text, sentence_count=2)

        joined = " ".join(summary.sentences).lower()
        self.assertNotIn("yaitu:", joined)
        self.assertIn("bilangan cacah", joined)

    def test_extracts_verified_arithmetic_facts(self) -> None:
        facts = extract_arithmetic_facts(SAMPLE_TEXT)

        self.assertEqual(len(facts), 2)
        self.assertEqual(facts[0].expression, "3 + 4 = 7")
        self.assertEqual(facts[0].result, 7)
        self.assertEqual(facts[1].operator, "-")

    def test_ignores_incorrect_equation(self) -> None:
        facts = extract_arithmetic_facts("Contoh soal: 2 + 2 = 5 pada materi ini.")

        self.assertEqual(facts, [])


class ExamPaperTests(unittest.TestCase):
    def test_parses_numbered_items_with_options(self) -> None:
        items = parse_exam_items(SAMPLE_EXAM)

        self.assertEqual(len(items), 6)
        self.assertEqual(items[0].number, 1)
        self.assertIn("500 + 75 x 12", items[0].stem)
        self.assertEqual(
            [letter for letter, _text in items[0].options], ["A", "B", "C", "D"]
        )
        self.assertEqual(items[0].options[1][1], "1.400")

    def test_solves_arithmetic_items(self) -> None:
        paper = parse_exam_paper(SAMPLE_EXAM)
        keys = {
            solved.item.number: solved.answer
            for solved in paper.solved
        }

        self.assertEqual(keys[1], "B")
        self.assertEqual(keys[2], "D")

    def test_solves_data_and_number_theory_items(self) -> None:
        paper = parse_exam_paper(SAMPLE_EXAM)
        keys = {
            solved.item.number: (solved.method, solved.answer)
            for solved in paper.solved
        }

        self.assertEqual(keys[3], ("fpb", "C"))
        self.assertEqual(keys[4], ("mean", "B"))
        self.assertEqual(keys[5], ("median", "C"))
        self.assertEqual(keys[6], ("mode", "B"))

    def test_builds_variants_with_verified_answers(self) -> None:
        paper = parse_exam_paper(SAMPLE_EXAM)
        rng = random.Random(11)

        for solved in paper.solved:
            variant = build_variant(solved, rng, "pilihan_ganda")
            self.assertIsNotNone(variant)
            assert variant is not None
            self.assertEqual(len(variant.options), 4)
            self.assertIn(variant.answer, variant.options)
            self.assertNotIn("Pilihan lain", " ".join(variant.options))

            if solved.method == "arithmetic":
                expression = variant.question.removeprefix("Hasil dari ").removesuffix(
                    " adalah ...."
                )
                expression = expression.replace("×", "*").replace(":", "/")
                value = safe_eval(normalize_numbers(expression))
                self.assertIsNotNone(value)
                self.assertEqual(format_number(value), variant.answer)

    def test_builds_essay_variants_without_options(self) -> None:
        paper = parse_exam_paper(SAMPLE_EXAM)
        rng = random.Random(5)

        for solved in paper.solved:
            variant = build_variant(solved, rng, "essay")
            self.assertIsNotNone(variant)
            assert variant is not None
            self.assertEqual(variant.options, [])
            self.assertTrue(variant.question)
            self.assertTrue(variant.answer)

    def test_textbook_without_options_is_not_an_exam(self) -> None:
        paper = parse_exam_paper(SAMPLE_TEXT)

        self.assertFalse(paper.is_exam)
        self.assertEqual(paper.solved, [])


class PipelineTests(unittest.TestCase):
    def test_only_grade_three_book_topics_are_detected(self) -> None:
        catalog = DatasetCatalog()
        chapters = {
            "Bab 1: Bilangan Cacah sampai 1.000. Nilai tempat, penjumlahan, pengurangan, perkalian, dan pembagian bilangan cacah.": "Whole numbers up to 1000",
            "Bab 2: Kalimat Matematika berkaitan dengan penjumlahan dan pengurangan bilangan cacah.": "Mathematical sentence",
            "Bab 3: Pengukuran panjang dan berat dengan satuan baku serta hubungan antarsatuan.": "Measurement of length and weight",
            "Bab 4: Unsur-unsur bangun datar, sisi, sudut, garis tegak lurus, dan garis sejajar.": "Elements of 2-dimensional shapes",
            "Bab 5: Penyajian data dalam tabel, mengurutkan dan membandingkan data.": "Data presentation in tables",
        }

        self.assertEqual({blueprint.grade for blueprint in catalog.blueprints}, {"Grade 3"})
        for text, expected_material in chapters.items():
            with self.subTest(material=expected_material):
                detection = catalog.detect(text, [], requested_grade="Grade 6")

                self.assertEqual(detection.grade, "Grade 3")
                self.assertEqual(detection.material, expected_material)

    def test_generated_geometry_questions_stay_within_detected_book_topic(self) -> None:
        material = (
            "Bab 4: Unsur-Unsur Bangun Datar\n\n"
            "Sisi pada bangun datar membentuk batas suatu bentuk. Sudut terbentuk "
            "ketika dua garis bertemu. Garis sejajar tidak pernah berpotongan.\n"
            "Luas daerah bangun datar dibahas pada materi yang berbeda."
        )

        result = analyze_document(
            data=material.encode("utf-8"),
            filename="unsur-bangun-datar.txt",
            question_count=5,
            use_history=False,
        )

        self.assertEqual(
            result["detected"]["material"], "Elements of 2-dimensional shapes"
        )
        self.assertEqual(len(result["questions"]), 5)
        question_content = " ".join(
            question["question"]
            + " "
            + question["answer"]
            + " "
            + " ".join(question["options"])
            for question in result["questions"]
        ).lower()
        self.assertNotIn("luas", question_content)

    def test_generates_questions_from_dataset_blueprints(self) -> None:
        result = analyze_document(
            data=SAMPLE_TEXT.encode("utf-8"),
            filename="penjumlahan.txt",
            question_count=5,
            use_history=False,
        )

        self.assertEqual(result["detected"]["grade"], "Grade 3")
        self.assertTrue(result["detected"]["material_matched"])
        self.assertEqual(len(result["questions"]), 5)

        for question in result["questions"]:
            self.assertEqual(len(question["options"]), 4)
            self.assertIn(question["answer"], question["options"])
            self.assertTrue(question["question"])

        self.assertTrue(
            any(question["answer"] == "7" for question in result["questions"])
        )

    def test_generates_source_grounded_drafts_for_unmatched_math_material(self) -> None:
        material = (
            "Bilangan kompleks adalah bilangan yang memiliki bagian real dan imajiner. "
            "Bentuk umum bilangan kompleks adalah a + bi, dengan i sebagai akar kuadrat dari -1."
        )

        result = analyze_document(
            data=material.encode("utf-8"),
            filename="bilangan-kompleks.txt",
            question_count=5,
            use_history=False,
        )

        self.assertFalse(result["detected"]["material_matched"])
        self.assertEqual(len(result["questions"]), 5)
        self.assertTrue(all(question["needs_review"] for question in result["questions"]))
        self.assertTrue(
            all(
                len(question["options"]) == 4
                and question["answer"] in question["options"]
                for question in result["questions"]
            )
        )
        self.assertTrue(
            all(
                question["answer"].lower() in question["source"].lower()
                for question in result["questions"]
            )
        )
        self.assertNotIn(
            "pilihan lain",
            " ".join(
                option
                for question in result["questions"]
                for option in question["options"]
            ).lower(),
        )
        self.assertIn(
            "perlu ditinjau guru",
            " ".join(result["warnings"]).lower(),
        )

    def test_limits_unmatched_drafts_when_document_has_too_few_source_terms(self) -> None:
        result = analyze_document(
            data=("Bilangan kompleks merupakan konsep. " * 3).encode(),
            filename="bilangan-kompleks.txt",
            question_count=3,
            assume_math=True,
            use_history=False,
        )

        self.assertFalse(result["detected"]["material_matched"])
        self.assertEqual(len(result["questions"]), 2)
        self.assertTrue(all(question["needs_review"] for question in result["questions"]))
        self.assertTrue(
            any("hanya 2 dari 3 soal" in warning.lower() for warning in result["warnings"])
        )

    def test_respects_requested_question_count(self) -> None:
        result = analyze_document(
            data=SAMPLE_TEXT.encode("utf-8"),
            filename="penjumlahan.txt",
            question_count=17,
            use_history=False,
        )

        self.assertEqual(len(result["questions"]), 17)

    def test_generates_questions_from_number_examples_in_document(self) -> None:
        material = (
            "Bilangan Cacah sampai 1.000\n\n"
            "Bilangan 703 dapat dituliskan dalam bentuk:\n"
            "Ratusan Puluhan Satuan\n7 0 3\nTujuh ratus tiga\n"
            "Jadi, 703 dibaca tujuh ratus tiga.\n\n"
            "Bilangan 634 dapat dituliskan dalam bentuk:\n"
            "Ratusan Puluhan Satuan\n6 3 4\nEnam ratus tiga puluh empat\n"
            "Jadi, 634 dibaca enam ratus tiga puluh empat.\n\n"
            "Lima ratus tujuh puluh dua ditulis 572.\n"
            "100 satuan disebut 1 ratusan. 10 satuan dapat disebut 1 puluhan.\n"
        )
        result = analyze_document(
            data=material.encode("utf-8"),
            filename="bilangan.txt",
            question_count=5,
            grade="Grade 3",
            use_history=False,
        )

        self.assertEqual(result["detected"]["material"], "Whole numbers up to 1000")
        self.assertEqual(len(result["questions"]), 5)

        body = " ".join(
            question["question"] + " " + question["answer"]
            for question in result["questions"]
        ).lower()
        self.assertIn("703", body)
        self.assertIn("tujuh ratus tiga", body)
        self.assertIn("634", body)
        self.assertNotIn("hubungan antara", body)

    def test_uses_document_statements_for_conceptual_questions(self) -> None:
        material = (
            "BAB 1\nBILANGAN CACAH SAMPAI 1.000\n\n"
            "Bilangan cacah ialah bilangan yang terdiri dari bilangan asli dan bilangan nol.\n"
            "Bilangan cacah genap adalah bilangan cacah yang habis dibagi dua.\n"
            "Bilangan cacah ganjil adalah bilangan cacah yang tidak habis dibagi dua.\n"
            "Nilai tempat ratusan, puluhan, dan satuan dipelajari pada bagian lain.\n"
            "Operasi penjumlahan adalah operasi menggabungkan dua bilangan.\n"
            "Operasi pengurangan adalah operasi mengurangi suatu bilangan.\n"
            "Contoh: 2 + 3 = 5. Contoh: 9 - 4 = 5.\n"
        )
        result = analyze_document(
            data=material.encode("utf-8"),
            filename="bilangan_cacah.txt",
            question_count=5,
            grade="Grade 4",
            use_history=False,
        )

        self.assertEqual(result["detected"]["material"], "Whole numbers up to 1000")
        self.assertEqual(result["detected"]["grade"], "Grade 3")
        body = " ".join(
            question["question"] + " " + question["answer"]
            for question in result["questions"]
        ).lower()
        self.assertNotIn("hubungan antara", body)
        self.assertIn("bilangan cacah", body)

        for question in result["questions"]:
            self.assertEqual(len(question["options"]), 4)
            self.assertIn(question["answer"], question["options"])
            self.assertNotIn("Pilihan lain", " ".join(question["options"]))

    def test_generates_multiple_choice_questions_when_essay_is_requested(self) -> None:
        result = analyze_document(
            data=SAMPLE_TEXT.encode("utf-8"),
            filename="penjumlahan.txt",
            question_count=3,
            question_type="essay",
            custom_prompt="Buat 3 soal essay tentang penjumlahan",
            use_history=False,
        )

        self.assertEqual(len(result["questions"]), 3)
        for question in result["questions"]:
            self.assertEqual(question["type"], "pilihan_ganda")
            self.assertEqual(len(question["options"]), 4)
            self.assertIn(question["answer"], question["options"])

    def test_generates_only_multiple_choice_when_mixed_types_are_requested(self) -> None:
        result = analyze_document(
            data=SAMPLE_TEXT.encode("utf-8"),
            filename="penjumlahan.txt",
            question_count=4,
            question_type="campuran",
            use_history=False,
        )

        self.assertEqual(
            {question["type"] for question in result["questions"]},
            {"pilihan_ganda"},
        )

    def test_prompt_focus_is_used_for_first_multiple_choice_question(self) -> None:
        result = analyze_document(
            data=SAMPLE_TEXT.encode("utf-8"),
            filename="penjumlahan.txt",
            question_count=2,
            question_type="essay",
            custom_prompt="Buat soal essay tentang pengurangan",
            use_history=False,
        )

        self.assertEqual(result["questions"][0]["type"], "pilihan_ganda")
        self.assertIn("pengurangan", result["questions"][0]["question"].lower())

    def test_history_prevents_repeating_questions_between_generations(self) -> None:
        with tempfile.TemporaryDirectory() as directory:
            history_path = Path(directory) / "history.json"
            kwargs = {
                "data": SAMPLE_TEXT.encode("utf-8"),
                "filename": "penjumlahan.txt",
                "question_count": 5,
                "history_path": history_path,
                "use_history": True,
            }

            first = analyze_document(**kwargs)
            second = analyze_document(**kwargs)

        first_texts = {question["question"] for question in first["questions"]}
        second_texts = {question["question"] for question in second["questions"]}

        self.assertTrue(first_texts)
        self.assertTrue(second_texts)
        self.assertEqual(first_texts & second_texts, set())

    def test_generates_new_questions_from_exam_paper(self) -> None:
        result = analyze_document(
            data=SAMPLE_GRADE_THREE_EXAM.encode("utf-8"),
            filename="soal-un.txt",
            question_count=5,
            grade="Grade 6",
            use_history=False,
        )

        self.assertEqual(len(result["questions"]), 5)
        self.assertEqual(result["detected"]["grade"], "Grade 3")
        self.assertTrue(
            any("butir soal ujian" in warning for warning in result["warnings"])
        )

        document_stems = {
            item.stem for item in parse_exam_items(SAMPLE_GRADE_THREE_EXAM)
        }
        for question in result["questions"]:
            self.assertEqual(len(question["options"]), 4)
            self.assertIn(question["answer"], question["options"])
            self.assertNotIn(question["question"], document_stems)
            self.assertNotIn("Pilihan lain", " ".join(question["options"]))

    def test_exam_paper_questions_change_between_generations(self) -> None:
        with tempfile.TemporaryDirectory() as directory:
            history_path = Path(directory) / "history.json"
            kwargs = {
                "data": SAMPLE_GRADE_THREE_EXAM.encode("utf-8"),
                "filename": "soal-un.txt",
                "question_count": 5,
                "grade": "Grade 6",
                "history_path": history_path,
                "use_history": True,
            }

            first = analyze_document(**kwargs)
            second = analyze_document(**kwargs)

        first_texts = {question["question"] for question in first["questions"]}
        second_texts = {question["question"] for question in second["questions"]}

        self.assertEqual(len(first_texts), 5)
        self.assertEqual(len(second_texts), 5)
        self.assertEqual(first_texts & second_texts, set())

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
                use_history=False,
            )

    def test_detects_math_after_long_cover_boilerplate(self) -> None:
        cover = (
            "Modul Ajar Kurikulum Merdeka Sekolah Dasar Tahun Pelajaran 2026. "
            "Identitas penyusun, capaian pembelajaran, dan profil pelajar pancasila. "
        ) * 60
        body = (
            "Materi pokok: Penjumlahan dan pengurangan bilangan cacah sampai 1000. "
            "Nilai tempat ratusan, puluhan, dan satuan. Contoh: 245 + 132 = 377 dan 500 - 125 = 375."
        )
        result = analyze_document(
            data=(cover + "\n\n" + body).encode("utf-8"),
            filename="modul_ajar_mtk.txt",
            question_count=5,
            use_history=False,
        )

        self.assertEqual(len(result["questions"]), 5)

    def test_detects_unsolved_math_worksheet_and_single_word_topic(self) -> None:
        worksheet = (
            "Latihan Pengukuran Panjang Kelas 3 SD. "
            "Gunakan satuan baku sentimeter dan meter. "
            "1 meter = 100 sentimeter. Panjang pita adalah 125 sentimeter. "
            "Berapa sentimeter sisa pita setelah dipotong 25 sentimeter?"
        )
        result = analyze_document(
            data=worksheet.encode("utf-8"),
            filename="latihan_waktu.txt",
            question_count=5,
            use_history=False,
        )

        self.assertTrue(result["detected"]["material_matched"])
        self.assertEqual(
            result["detected"]["material"], "Measurement of length and weight"
        )

    def test_reports_monotonic_progress_from_real_processing_steps(self) -> None:
        events: list[dict] = []
        result = analyze_document(
            data=SAMPLE_TEXT.encode("utf-8"),
            filename="penjumlahan.txt",
            question_count=5,
            use_history=False,
            progress=events.append,
        )

        self.assertEqual(len(result["questions"]), 5)
        self.assertGreater(len(events), 5)

        percents = [event["percent"] for event in events]
        self.assertEqual(percents, sorted(percents))
        self.assertEqual(events[-1]["phase"], "finalize")
        self.assertEqual(events[-1]["percent"], 95.0)

        phases = {event["phase"] for event in events}
        self.assertTrue(
            {"read", "classify", "summarize", "detect", "generate", "finalize"}
            <= phases
        )

        generate_events = [
            event for event in events if event["phase"] == "generate"
        ]
        self.assertEqual(generate_events[-1]["current"], 5)
        self.assertEqual(generate_events[-1]["total"], 5)
        self.assertTrue(any("speed" in event for event in generate_events))
        self.assertTrue(any("eta_seconds" in event for event in events[1:]))


class StreamingServerTests(unittest.TestCase):
    def test_analyze_endpoint_streams_progress_and_final_result(self) -> None:
        from engine.server import AiRequestHandler, DEFAULT_TOKEN

        server = ThreadingHTTPServer(("127.0.0.1", 0), AiRequestHandler)
        thread = threading.Thread(target=server.serve_forever, daemon=True)
        thread.start()

        try:
            with patch.dict(os.environ, {"AI_DISABLE_HISTORY": "1"}):
                connection = HTTPConnection(
                    "127.0.0.1", server.server_address[1], timeout=15
                )
                body = SAMPLE_TEXT.encode("utf-8")
                connection.request(
                    "POST",
                    "/analyze",
                    body=body,
                    headers={
                        "Content-Type": "application/octet-stream",
                        "Content-Length": str(len(body)),
                        "X-AI-Token": DEFAULT_TOKEN,
                        "X-Filename": "penjumlahan.txt",
                        "X-Question-Count": "3",
                        "X-Stream-Progress": "1",
                    },
                )
                response = connection.getresponse()
                events = [
                    json.loads(line)
                    for line in response.read().decode("utf-8").splitlines()
                    if line.strip()
                ]
                connection.close()
        finally:
            server.shutdown()
            server.server_close()

        self.assertEqual(response.status, 200)
        self.assertIn("application/x-ndjson", response.getheader("Content-Type"))
        progress_events = [
            event for event in events if event.get("type") == "progress"
        ]
        self.assertGreater(len(progress_events), 5)
        self.assertEqual(events[-1]["type"], "result")
        self.assertEqual(len(events[-1]["result"]["questions"]), 3)
        percents = [event["percent"] for event in progress_events]
        self.assertEqual(percents, sorted(percents))


if __name__ == "__main__":
    unittest.main()
