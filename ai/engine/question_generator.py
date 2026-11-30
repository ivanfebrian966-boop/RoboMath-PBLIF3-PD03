"""Penyusun soal berbasis spesifikasi dataset dan bukti dari dokumen."""

from __future__ import annotations

import random
from dataclasses import dataclass, field

from .dataset import Blueprint
from .mathfacts import ArithmeticFact
from .summarizer import Summary, find_source_sentence

FORM_LABELS = {
    "reproduction": "Reproduksi",
    "connection": "Koneksi",
    "reflection": "Refleksi",
}
CONTEXT_LABELS = {
    "contextual": "Kontekstual",
    "non_contextual": "Non-kontekstual",
    "applicative": "Aplikatif",
}
ANSWER_LABELS = {
    "close_ended": "Tertutup",
    "multiple_answer": "Jawaban ganda",
    "open_ended": "Terbuka",
}
LEVEL_LABELS = {
    "remembering": "Mengingat",
    "understanding": "Memahami",
    "applying": "Menerapkan",
    "analyzing": "Menganalisis",
    "evaluating": "Mengevaluasi",
    "creating": "Mencipta",
}
NOUN_CANDIDATES = (
    "apel", "mangga", "kelereng", "buku", "pensil", "uang", "permen",
    "balon", "kue", "bola", "bunga", "mobil",
)


@dataclass(slots=True)
class GeneratedQuestion:
    number: int
    grade: str
    material: str
    blueprint: dict[str, str]
    question: str
    options: list[str] = field(default_factory=list)
    answer: str = ""
    explanation: str = ""
    source: str = ""
    needs_review: bool = False

    def to_dict(self) -> dict:
        return {
            "number": self.number,
            "grade": self.grade,
            "material": self.material,
            "blueprint": self.blueprint,
            "question": self.question,
            "options": self.options,
            "answer": self.answer,
            "explanation": self.explanation,
            "source": self.source,
            "needs_review": self.needs_review,
        }


class QuestionGenerator:
    """Membuat soal yang selalu dapat ditelusuri ke kalimat materi."""

    def __init__(
        self,
        summary: Summary,
        facts: list[ArithmeticFact],
        text: str = "",
    ) -> None:
        self.sentences = summary.sentences
        self.concepts = [
            concept for concept in summary.key_concepts if not concept.isdigit()
        ] or ["materi"]
        self.facts = facts
        self.noun = next(
            (noun for noun in NOUN_CANDIDATES if noun in text.lower()), "benda"
        )
        self._random = random.Random(42)

    def generate(
        self,
        blueprints: list[Blueprint],
        count: int,
        grade: str,
        material: str,
    ) -> list[GeneratedQuestion]:
        if not blueprints:
            return []

        questions: list[GeneratedQuestion] = []
        seen: set[str] = set()

        for index in range(count):
            blueprint = blueprints[index % len(blueprints)]
            variant = index // len(blueprints)
            question = self._render(blueprint, index + 1, variant, grade, material)

            if question.question.lower() in seen:
                for offset in range(1, max(len(blueprints), len(self.concepts)) + 1):
                    alt_blueprint = blueprints[(index + offset) % len(blueprints)]
                    adjusted = self._render(
                        alt_blueprint, index + 1, variant + offset, grade, material
                    )
                    if adjusted.question.lower() not in seen:
                        question = adjusted
                        break

            seen.add(question.question.lower())
            questions.append(question)

        return questions

    def _render(
        self,
        blueprint: Blueprint,
        number: int,
        variant: int,
        grade: str,
        material: str,
    ) -> GeneratedQuestion:
        concept = self.concepts[(number - 1 + variant) % len(self.concepts)]
        next_concept = self.concepts[(number + variant) % len(self.concepts)]
        if next_concept == concept and len(self.concepts) > 1:
            next_concept = self.concepts[(number + variant + 1) % len(self.concepts)]
        fact = self.facts[(number - 1 + variant) % len(self.facts)] if self.facts else None
        excerpt = self._excerpt(concept)

        common = {
            "number": number,
            "grade": grade,
            "material": material,
            "blueprint": {
                "question_form": FORM_LABELS.get(blueprint.question_form, blueprint.question_form),
                "question_context": CONTEXT_LABELS.get(blueprint.question_context, blueprint.question_context),
                "answer_form": ANSWER_LABELS.get(blueprint.answer_form, blueprint.answer_form),
                "cognitive_level": LEVEL_LABELS.get(blueprint.cognitive_level, blueprint.cognitive_level),
                "evidence": blueprint.evidence,
            },
            "source": excerpt,
        }

        level = blueprint.cognitive_level
        answer_form = blueprint.answer_form

        if level == "remembering" and answer_form == "multiple_answer":
            question_text, options, correct = self._statement_options(concept)
            return GeneratedQuestion(
                **common,
                question=question_text,
                options=options,
                answer=correct,
                explanation="Pilihan benar diambil langsung dari kalimat materi.",
            )

        if level == "remembering":
            correct = self._shorten(excerpt)
            return GeneratedQuestion(
                **common,
                question=f"Apa yang dimaksud dengan {concept} menurut materi tersebut?",
                options=self._single_choice_options(correct),
                answer=correct,
                explanation="Jawaban merupakan kalimat pendukung dari dokumen.",
            )

        if level == "understanding" and answer_form == "multiple_answer":
            question_text, options, correct = self._statement_options(concept)
            return GeneratedQuestion(
                **common,
                question=question_text,
                options=options,
                answer=correct,
                explanation="Tiga pernyataan pertama bersumber dari materi; kombinasi yang benar dipilih dari opsi.",
            )

        if level == "understanding":
            second = self._excerpt(next_concept)
            correct = self._shorten(f"{excerpt} {second}".strip())
            return GeneratedQuestion(
                **common,
                question=f"Jelaskan hubungan antara {concept} dan {next_concept} menggunakan bahasamu sendiri.",
                options=self._single_choice_options(correct),
                answer=correct,
                explanation="Kedua kalimat berikut menjadi acuan jawaban.",
            )

        if level == "applying":
            return self._applying(blueprint, common, fact, concept, excerpt)

        if level == "analyzing":
            second = self._excerpt(next_concept)
            correct = self._shorten(f"{excerpt} {second}".strip())
            return GeneratedQuestion(
                **common,
                question=f"Bandingkan {concept} dan {next_concept}. Apa perbedaan utama keduanya menurut materi?",
                options=self._single_choice_options(correct),
                answer=correct,
                explanation="Perbandingan disusun dari dua kalimat materi yang relevan.",
                needs_review=True,
            )

        if level == "evaluating":
            correct = self._shorten(excerpt)
            return GeneratedQuestion(
                **common,
                question=(
                    f"Apakah pernyataan ini benar? \"{self._false_statement(excerpt)}\" "
                    "Berikan alasanmu berdasarkan materi."
                ),
                options=self._single_choice_options(correct),
                answer=correct,
                explanation="Pernyataan soal merupakan negasi dari kalimat materi.",
                needs_review=True,
            )

        if fact is not None:
            correct = self._shorten(
                f"Contoh: {fact.expression}. Kunci jawaban: {fact.result}."
            )
            return GeneratedQuestion(
                **common,
                question=(
                    f"Buatlah satu soal cerita tentang {concept} yang dapat diselesaikan "
                    f"dengan operasi {fact.operator}. Sertakan kunci jawabannya."
                ),
                options=self._single_choice_options(correct),
                answer=correct,
                explanation="Contoh kunci jawaban memakai operasi yang memang ada pada materi.",
                needs_review=True,
            )

        correct = self._shorten(f"Kriteria jawaban: gunakan informasi berikut — {excerpt}")
        return GeneratedQuestion(
            **common,
            question=(
                f"Buatlah satu soal terbuka tentang {concept} berdasarkan materi ini "
                "dan tuliskan kriteria jawaban yang benar."
            ),
            options=self._single_choice_options(correct),
            answer=correct,
            explanation="Soal terbuka perlu diperiksa guru sebelum dipakai.",
            needs_review=True,
        )

    def _applying(
        self,
        blueprint: Blueprint,
        common: dict,
        fact: ArithmeticFact | None,
        concept: str,
        excerpt: str,
    ) -> GeneratedQuestion:
        if fact is None:
            correct = self._shorten(excerpt)
            return GeneratedQuestion(
                **common,
                question=(
                    f"Gunakan informasi pada materi untuk menghitung nilai yang terkait "
                    f"dengan {concept}. Tuliskan langkah perhitunganmu."
                ),
                options=self._single_choice_options(correct),
                answer=correct,
                explanation=(
                    "Materi tidak memuat persamaan yang dapat dipakai sebagai kunci jawaban otomatis."
                ),
                needs_review=True,
            )

        contextual = blueprint.question_context != "non_contextual"
        question = self._story_question(fact, contextual)
        correct = str(fact.result)
        wrongs = self._wrong_results(correct)
        options = self._random.sample([correct, *wrongs], k=4)

        if blueprint.answer_form == "open_ended":
            question += " Jelaskan langkah perhitunganmu."
        elif blueprint.answer_form == "multiple_answer":
            question += " Pilihlah jawaban yang benar."

        return GeneratedQuestion(
            **common,
            question=question,
            options=options,
            answer=correct,
            explanation=f"Perhitungan: {fact.expression}",
        )

    def _story_question(self, fact: ArithmeticFact, contextual: bool) -> str:
        left, right, operator, noun = fact.left, fact.right, fact.operator, self.noun
        if not contextual:
            return f"Hitunglah hasil dari {left:g} {operator} {right:g}."

        if operator == "+":
            return (
                f"Ani memiliki {left:g} {noun} dan menerima {right:g} {noun} lagi. "
                f"Berapa banyak {noun} yang dimiliki Ani sekarang?"
            )
        if operator == "-":
            return (
                f"Ani memiliki {left:g} {noun}, lalu memberikan {right:g} {noun} "
                f"ke temannya. Berapa sisa {noun} Ani?"
            )
        if operator == "×":
            return (
                f"Ada {left:g} kotak yang masing-masing berisi {right:g} {noun}. "
                f"Berapa banyak {noun} seluruhnya?"
            )
        return (
            f"{left:g} {noun} dibagikan sama rata kepada {right:g} anak. "
            f"Berapa banyak {noun} yang diterima setiap anak?"
        )

    @staticmethod
    def _wrong_results(correct: int | float | str) -> list[str]:
        base = int(float(correct))
        candidates = [base + 1, base - 1, base + 2, base * 2, base + 10, 0]
        unique: list[str] = []
        for value in candidates:
            text = str(value)
            if text != str(correct) and text not in unique:
                unique.append(text)
        while len(unique) < 3:
            unique.append(str(base + len(unique) + 20))
        return unique[:3]

    def _excerpt(self, concept: str) -> str:
        sentence = find_source_sentence(concept, self.sentences)
        if len(sentence) > 260:
            return sentence[:257].rstrip() + "..."
        return sentence

    @staticmethod
    def _shorten(text: str, limit: int = 180) -> str:
        return text if len(text) <= limit else text[: limit - 3].rstrip() + "..."

    def _single_choice_options(self, correct: str) -> list[str]:
        distractors = [
            "Pernyataan ini bertentangan dengan isi materi.",
            "Informasi tersebut tidak dibahas dalam materi.",
            "Jawaban itu hanya benar jika data pada materi diubah.",
        ]
        return [correct, *distractors]

    def _statement_options(self, concept: str) -> tuple[str, list[str], str]:
        statements: list[str] = []
        for candidate in self.sentences:
            statement = self._shorten(candidate)
            if statement not in statements:
                statements.append(statement)
            if len(statements) == 3:
                break

        while len(statements) < 3:
            statements.append(f"{concept} termasuk informasi yang dibahas dalam materi ini.")

        body = "Perhatikan pernyataan berikut:\n" + "\n".join(
            f"({index}) {statement}" for index, statement in enumerate(statements, start=1)
        )
        options = [
            "Pernyataan 1, 2, dan 3 benar",
            "Pernyataan 1 dan 2 benar",
            "Hanya pernyataan 1 yang benar",
            "Semua pernyataan salah",
        ]
        return f"{body}\nManakah yang paling sesuai dengan materi?", options, options[0]

    @staticmethod
    def _false_statement(statement: str) -> str:
        shortened = statement if len(statement) <= 150 else statement[:147] + "..."
        return f"Tidak benar bahwa {shortened[0].lower() + shortened[1:]}"
