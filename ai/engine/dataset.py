"""Pembaca dan pemetakan spesifikasi soal dari dataset Excel."""

from __future__ import annotations

import math
import re
from collections import Counter, defaultdict
from dataclasses import dataclass
from pathlib import Path

from openpyxl import load_workbook

from .summarizer import content_tokens

DEFAULT_DATASET = (
    Path(__file__).resolve().parents[2]
    / "Dataset_Inventarisasi_Soal_Matematika_SD.xlsx"
)

QUESTION_FORMS = {
    "reproduction": "reproduction",
    "connection": "connection",
    "reflection": "reflection",
}
CONTEXTS = {
    "contextual": "contextual",
    "non-contextual": "non_contextual",
    "noncontextual": "non_contextual",
    "non contextual": "non_contextual",
    "applicative": "applicative",
    "applicative/authentic": "applicative",
    "authentic": "applicative",
}
ANSWER_FORMS = {
    "close-ended": "close_ended",
    "closed-ended": "close_ended",
    "close ended": "close_ended",
    "closed ended": "close_ended",
    "multiple answer": "multiple_answer",
    "multiple-answer": "multiple_answer",
    "open-ended": "open_ended",
    "open ended": "open_ended",
}
COGNITIVE_LEVELS = {
    "remembering": "remembering",
    "remembering (knowledge)": "remembering",
    "knowledge": "remembering",
    "understanding": "understanding",
    "understanding (comprehension)": "understanding",
    "comprehension": "understanding",
    "applying": "applying",
    "applying (application)": "applying",
    "application": "applying",
    "analyzing": "analyzing",
    "analyzing (analysis)": "analyzing",
    "analysis": "analyzing",
    "evaluating": "evaluating",
    "evaluating (synthesis)": "evaluating",
    "synthesis": "evaluating",
    "creating": "creating",
    "creating (creation)": "creating",
    "creation": "creating",
}

CL_ORDER = {
    "remembering": 0,
    "understanding": 1,
    "applying": 2,
    "analyzing": 3,
    "evaluating": 4,
    "creating": 5,
}
QF_ORDER = {"reproduction": 0, "connection": 1, "reflection": 2}

MATERIAL_STOPWORDS = frozenset(
    "up to the and of a an for in on let s level levels matematika materi".split()
)

ENGLISH_KEYWORDS = {
    "addition": ("penjumlahan", "tambah", "jumlah"),
    "reduction": ("pengurangan", "kurang", "selisih"),
    "subtraction": ("pengurangan", "kurang"),
    "count": ("menghitung", "berhitung", "hitung"),
    "counting": ("menghitung", "berhitung"),
    "recognizing": ("mengenal", "mengenali"),
    "shapes": ("bangun", "bentuk"),
    "shape": ("bangun", "bentuk"),
    "elements": ("unsur", "bagian", "sisi"),
    "dimensional": ("dimensi", "datar"),
    "whole": ("bilangan", "cacah"),
    "numbers": ("bilangan", "angka"),
    "measurement": ("pengukuran", "mengukur"),
    "length": ("panjang",),
    "weight": ("berat",),
    "presentation": ("penyajian", "menyajikan"),
    "tables": ("tabel",),
    "table": ("tabel",),
    "mathematical": ("matematika", "persamaan"),
    "sentence": ("kalimat", "persamaan"),
    "data": ("data",),
    "diagram": ("diagram",),
    "picture": ("gambar",),
    "pictogram": ("diagram", "gambar"),
    "probability": ("peluang",),
    "ratio": ("rasio", "perbandingan"),
    "fraction": ("pecahan",),
    "decimal": ("desimal",),
    "mixed": ("campuran",),
    "angle": ("sudut",),
    "perimeter": ("keliling",),
    "area": ("luas",),
    "volume": ("volume",),
    "pattern": ("pola",),
    "position": ("posisi",),
    "time": ("waktu", "jam"),
    "comparing": ("membandingkan", "banding"),
    "ordering": ("mengurutkan", "urutan"),
    "forward": ("maju",),
    "backward": ("mundur",),
    "money": ("uang",),
}

MATERIAL_ALIASES = {
    "let's count up to 10": {"menghitung", "berhitung", "bilangan", "sepuluh", "10"},
    "addition up to 10": {"penjumlahan", "tambah", "jumlah", "10"},
    "reduction up to 10": {"pengurangan", "kurang", "selisih", "10"},
    "recognizing shapes": {"mengenal", "mengenali", "bangun", "bentuk"},
    "elements of 2-dimensional shapes": {
        "unsur",
        "bangun",
        "datar",
        "sisi",
        "titik",
        "segitiga",
    },
    "whole numbers up to 1000": {"bilangan", "cacah", "1000", "ribu"},
    "measurement of length and weight": {"pengukuran", "panjang", "berat", "mengukur"},
    "data presentation in tables": {"data", "tabel", "penyajian", "menyajikan"},
    "mathematical sentence": {"kalimat", "matematika", "persamaan", "operasi"},
    "cara melakukan penjumlahan": {"penjumlahan", "menjumlahkan", "tambah"},
    "cara melakukan pengurangan": {"pengurangan", "mengurangi", "kurang"},
    "seperempat dari benda utuh": {"seperempat", "pecahan", "benda", "utuh"},
    "setengah dari benda utuh": {"setengah", "pecahan", "benda", "utuh"},
    "setengah dari kumpulan benda": {"setengah", "kumpulan", "benda", "pecahan"},
}


@dataclass(frozen=True, slots=True)
class Blueprint:
    """Satu spesifikasi soal dari dataset."""

    grade: str
    material: str
    question_form: str
    question_context: str
    answer_form: str
    cognitive_level: str
    evidence: str


@dataclass(frozen=True, slots=True)
class Detection:
    grade: str
    material: str
    material_matched: bool
    blueprints: list[Blueprint]


class DatasetCatalog:
    """Memuat dataset dan memilih spesifikasi soal yang relevan."""

    def __init__(self, path: Path | str | None = None) -> None:
        self.path = Path(path) if path else DEFAULT_DATASET
        self.blueprints = self._load(self.path)
        self._materials = sorted({item.material for item in self.blueprints})

    def detect(
        self,
        text: str,
        concepts: list[str],
        requested_grade: str | None = None,
    ) -> Detection:
        """Menebak kelas/materi lalu mengambil spesifikasi soalnya."""
        document_tokens = set(content_tokens(text))
        document_tokens.update(re.findall(r"\d+", text))
        document_lower = text.lower()

        material, material_matched = self._match_material(
            document_tokens, document_lower, concepts
        )
        grade = self._match_grade(text, requested_grade, material, material_matched)

        exact = [
            item
            for item in self.blueprints
            if item.grade == grade and item.material == material
        ]
        if not exact:
            exact = [item for item in self.blueprints if item.grade == grade]
        if not exact:
            exact = list(self.blueprints)

        return Detection(
            grade=grade,
            material=material,
            material_matched=material_matched,
            blueprints=self._ordered_unique(exact),
        )

    def _load(self, path: Path) -> list[Blueprint]:
        if not path.exists():
            raise FileNotFoundError(f"Dataset tidak ditemukan: {path}")

        workbook = load_workbook(path, read_only=True, data_only=True)
        try:
            sheet = workbook.active
            rows = sheet.iter_rows(values_only=True)
            header = next(rows, None)
            if not header:
                raise ValueError("Dataset Excel tidak memiliki baris judul.")

            columns = {
                self._normalize_header(str(value)): index
                for index, value in enumerate(header)
                if value is not None
            }
            required = ("grade", "material", "question form", "question context", "answer form", "cognitive level")
            if any(column not in columns for column in required):
                raise ValueError("Kolom dataset Excel tidak lengkap.")

            def cell(row: tuple, name: str) -> str:
                index = columns[name]
                return "" if index >= len(row) or row[index] is None else str(row[index]).strip()

            blueprints: list[Blueprint] = []
            for row in rows:
                if not any(value is not None for value in row):
                    continue
                grade_match = re.search(r"\d+", cell(row, "grade"))
                if not grade_match:
                    continue
                blueprints.append(
                    Blueprint(
                        grade=f"Grade {int(grade_match.group())}",
                        material=cell(row, "material"),
                        question_form=QUESTION_FORMS.get(
                            self._normalize_header(cell(row, "question form")),
                            "reproduction",
                        ),
                        question_context=CONTEXTS.get(
                            self._normalize_header(cell(row, "question context")),
                            "non_contextual",
                        ),
                        answer_form=ANSWER_FORMS.get(
                            self._normalize_header(cell(row, "answer form")),
                            "close_ended",
                        ),
                        cognitive_level=COGNITIVE_LEVELS.get(
                            self._normalize_header(cell(row, "cognitive level")),
                            "remembering",
                        ),
                        evidence=cell(row, "evidence"),
                    )
                )
        finally:
            workbook.close()

        if not blueprints:
            raise ValueError("Dataset Excel tidak memiliki baris spesifikasi soal.")
        return blueprints

    @staticmethod
    def _normalize_header(value: str) -> str:
        value = re.sub(r"\s*\([^)]*\)", "", value.strip().lower())
        return re.sub(r"\s+", " ", value).strip()

    @staticmethod
    def material_keywords(material: str) -> set[str]:
        if material.lower() in MATERIAL_ALIASES:
            return set(MATERIAL_ALIASES[material.lower()])

        keywords: set[str] = set(re.findall(r"\d+", material))
        for word in re.findall(r"[a-z]+", material.lower()):
            if word in MATERIAL_STOPWORDS:
                continue
            keywords.add(word)
            keywords.update(ENGLISH_KEYWORDS.get(word, ()))
        return keywords - MATERIAL_STOPWORDS

    def _match_material(
        self,
        document_tokens: set[str],
        document_lower: str,
        concepts: list[str],
    ) -> tuple[str, bool]:
        best_material = ""
        best_score = 0.0

        for material in self._materials:
            keywords = self.material_keywords(material)
            if not keywords:
                continue
            matches = keywords & document_tokens
            score = len(matches) / math.sqrt(len(keywords))
            if material.lower() in MATERIAL_ALIASES:
                score *= 1.5
            if material.lower() in document_lower:
                score += 0.5
            if score > best_score:
                best_material, best_score = material, score

        if best_score >= 0.55 and len(self.material_keywords(best_material) & document_tokens) >= 2:
            return best_material, True
        return (concepts[0] if concepts else "Materi Matematika"), False

    def _match_grade(
        self,
        text: str,
        requested_grade: str | None,
        material: str,
        material_matched: bool,
    ) -> str:
        if requested_grade:
            match = re.search(r"\d+", requested_grade)
            if match:
                return f"Grade {int(match.group())}"

        mention = re.search(r"\b(?:kelas|grade|tingkat)\s*([1-6])\b", text.lower())
        if mention:
            return f"Grade {int(mention.group(1))}"

        if material_matched:
            grades = Counter(
                item.grade for item in self.blueprints if item.material == material
            )
            if grades:
                return grades.most_common(1)[0][0]

        grades = Counter(item.grade for item in self.blueprints)
        return grades.most_common(1)[0][0]

    @staticmethod
    def _ordered_unique(blueprints: list[Blueprint]) -> list[Blueprint]:
        groups: dict[str, list[Blueprint]] = defaultdict(list)
        seen: set[tuple[str, str, str, str]] = set()

        for item in blueprints:
            key = (
                item.question_form,
                item.question_context,
                item.answer_form,
                item.cognitive_level,
            )
            if key in seen:
                continue
            seen.add(key)
            groups[item.cognitive_level].append(item)

        for items in groups.values():
            items.sort(key=lambda item: (QF_ORDER[item.question_form], item.material))

        ordered: list[Blueprint] = []
        for level in sorted(groups, key=lambda name: CL_ORDER.get(name, 99)):
            ordered.extend(groups[level])
        return ordered
