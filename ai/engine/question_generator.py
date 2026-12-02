"""Penyusun soal berbasis spesifikasi dataset dan bukti dari dokumen."""

from __future__ import annotations

import random
import re
from dataclasses import dataclass, field

from .dataset import Blueprint
from .mathfacts import ArithmeticFact
from .numberfacts import (
    NumberFact,
    extract_number_facts,
    number_to_words,
    place_values,
)
from .summarizer import (
    Summary,
    find_source_sentence,
    garbled_token_ratio,
    split_sentences,
)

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
UNIT_CONCEPTS = frozenset(
    {
        "meter",
        "sentimeter",
        "milimeter",
        "kilometer",
        "kilogram",
        "gram",
        "jam",
        "menit",
        "rupiah",
    }
)
PLACE_VALUE_CONCEPTS = frozenset({"ratusan", "puluhan", "satuan", "ribuan"})
PLACE_VALUE_HINTS = (
    "nilai tempat",
    "place value",
    "ratusan",
    "puluhan",
    "satuan",
    "ribuan",
)
MEASUREMENT_HINTS = (
    "panjang",
    "berat",
    "waktu",
    "pengukuran",
    "ukur",
    "jarak",
    "uang",
    "satuan",
)
DEFINITION_CUES = (
    "adalah",
    "ialah",
    "merupakan",
    "yaitu",
    "yakni",
    "disebut",
    "dinamakan",
    "artinya",
    "maksudnya",
)
META_SENTENCE_PATTERN = re.compile(
    r"^(?:berikut|di bawah ini|sebelum|perhatikan|contoh|misalnya|ayo|mari|"
    r"setelah|pada bagian|dalam bab)\b",
    re.IGNORECASE,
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
        self.source_sentences = split_sentences(text) if text else summary.sentences
        if not self.source_sentences:
            self.source_sentences = summary.sentences
        self.concepts = [
            concept for concept in summary.key_concepts if not concept.isdigit()
        ] or ["materi"]
        self.facts = self._ordered_arithmetic_facts(facts)
        self.number_facts = self._ordered_number_facts(text)
        lowered_text = text.lower()
        self.noun = next(
            (
                noun
                for noun in NOUN_CANDIDATES
                if re.search(rf"\b{re.escape(noun)}\b", lowered_text)
            ),
            "kelereng",
        )
        self._random = random.Random(42)
        self._number_mode = False
        self._active_concepts = self.concepts

    def generate(
        self,
        blueprints: list[Blueprint],
        count: int,
        grade: str,
        material: str,
    ) -> list[GeneratedQuestion]:
        if not blueprints:
            return []

        concepts = self._concepts_for_material(material)
        self._active_concepts = concepts
        self._number_mode = self._uses_number_questions(material)
        questions: list[GeneratedQuestion] = []
        seen: set[str] = set()

        for index in range(count):
            blueprint = blueprints[index % len(blueprints)]
            variant = index // len(blueprints)
            question = self._render(
                blueprint, index + 1, variant, grade, material, concepts
            )

            if question.question.lower() in seen:
                for offset in range(1, max(len(blueprints), len(concepts)) + 1):
                    alt_blueprint = blueprints[(index + offset) % len(blueprints)]
                    adjusted = self._render(
                        alt_blueprint,
                        index + 1,
                        variant + offset,
                        grade,
                        material,
                        concepts,
                    )
                    if adjusted.question.lower() not in seen:
                        question = adjusted
                        break

            if question.options:
                self._random.shuffle(question.options)
            seen.add(question.question.lower())
            questions.append(question)

        return questions

    def _concepts_for_material(self, material: str) -> list[str]:
        lowered = material.lower()
        if any(hint in lowered for hint in MEASUREMENT_HINTS):
            return self.concepts

        filtered = [
            concept
            for concept in self.concepts
            if concept not in UNIT_CONCEPTS
        ]
        if not any(hint in lowered for hint in PLACE_VALUE_HINTS):
            filtered = [
                concept
                for concept in filtered
                if concept not in PLACE_VALUE_CONCEPTS
            ]
        return filtered or self.concepts

    @staticmethod
    def _ordered_arithmetic_facts(facts: list[ArithmeticFact]) -> list[ArithmeticFact]:
        """Dahulukan contoh yang bukan langkah antara seperti 5 - 1 = 4."""

        def is_step(fact: ArithmeticFact) -> bool:
            return (
                abs(fact.left) <= 1
                or abs(fact.right) <= 1
                or fact.result == 0
            )

        return sorted(facts, key=is_step)

    @staticmethod
    def _has_definition_cue(sentence: str) -> bool:
        lowered = sentence.lower()
        return any(cue in lowered for cue in DEFINITION_CUES)

    @staticmethod
    def _ordered_number_facts(text: str) -> list[NumberFact]:
        """Dahulukan contoh bilangan yang kaya angka agar soal nilai tempat bervariasi."""
        if not text:
            return []

        facts = extract_number_facts(text)
        ordered = sorted(
            enumerate(facts),
            key=lambda pair: (
                0
                if len({digit for digit in str(pair[1].number) if digit != "0"}) >= 2
                else 1,
                pair[0],
            ),
        )
        return [fact for _index, fact in ordered]

    def _uses_number_questions(self, material: str) -> bool:
        """Soal berbasis contoh bilangan hanya untuk materi bilangan/nilai tempat."""
        if len(self.number_facts) < 2:
            return False

        lowered = material.lower()
        hints = (
            "bilangan",
            "cacah",
            "nilai tempat",
            "membaca bilangan",
            "menulis bilangan",
            "membandingkan",
            "mengurutkan",
            "whole number",
        )
        return any(hint in lowered for hint in hints)

    def _render(
        self,
        blueprint: Blueprint,
        number: int,
        variant: int,
        grade: str,
        material: str,
        concepts: list[str],
    ) -> GeneratedQuestion:
        concept = concepts[(number - 1 + variant) % len(concepts)]
        next_concept = concepts[(number + variant) % len(concepts)]
        if next_concept == concept and len(concepts) > 1:
            next_concept = concepts[(number + variant + 1) % len(concepts)]
        fact = self.facts[(number - 1 + variant) % len(self.facts)] if self.facts else None
        number_fact = None
        if self._number_mode and self.number_facts:
            number_fact = self.number_facts[
                (number - 1 + variant) % len(self.number_facts)
            ]
        excerpt = number_fact.source if number_fact else self._excerpt(concept)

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

        if number_fact is not None:
            return self._render_number_question(
                blueprint, common, number_fact, number, variant
            )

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
            correct = self._shorten(excerpt, 220)
            return GeneratedQuestion(
                **common,
                question=f"Apa yang dimaksud dengan {concept} menurut materi tersebut?",
                options=self._concept_options(correct, concept),
                answer=correct,
                explanation=f"Jawaban diambil dari kalimat materi: {self._shorten(excerpt, 160)}",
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
            correct = self._shorten(excerpt, 220)
            return GeneratedQuestion(
                **common,
                question=(
                    f"Pernyataan manakah yang benar tentang {concept} "
                    "menurut materi tersebut?"
                ),
                options=self._concept_options(correct, concept),
                answer=correct,
                explanation=f"Kalimat acuan: {self._shorten(excerpt, 160)}",
            )

        if level == "applying":
            return self._applying(blueprint, common, fact, concept, excerpt)

        if level == "analyzing":
            correct = self._shorten(excerpt, 220)
            return GeneratedQuestion(
                **common,
                question=(
                    f"Perhatikan penjelasan tentang {concept}. Manakah pernyataan "
                    "yang paling sesuai dengan materi?"
                ),
                options=self._concept_options(correct, concept),
                answer=correct,
                explanation=f"Penjelasan yang tepat bersumber dari: {self._shorten(excerpt, 160)}",
                needs_review=True,
            )

        if level == "evaluating":
            target = concept if variant % 2 == 0 else next_concept
            statement = self._shorten(self._excerpt(target), 220)
            is_true = target == concept
            return GeneratedQuestion(
                **common,
                question=(
                    "Benar atau salah? Pernyataan berikut merupakan penjelasan "
                    f"tentang {concept}: \"{statement}\""
                ),
                options=[
                    "Benar",
                    "Salah",
                    "Tidak dapat ditentukan",
                    "Semua pernyataan salah",
                ],
                answer="Benar" if is_true else "Salah",
                explanation=(
                    f"Pernyataan yang tepat tentang {concept}: "
                    f"{self._shorten(excerpt, 160)}"
                ),
                needs_review=True,
            )

        if fact is not None:
            correct = self._shorten(
                f"Contoh: {fact.expression}. Kunci jawaban: {fact.result}."
            )
            return GeneratedQuestion(
                **{**common, "source": fact.source},
                question=(
                    f"Buatlah satu soal cerita tentang {concept} yang dapat diselesaikan "
                    f"dengan operasi {fact.operator}. Sertakan kunci jawabannya."
                ),
                options=self._single_choice_options(correct),
                answer=correct,
                explanation=f"Contoh pada materi: {fact.expression}",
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

    def _render_number_question(
        self,
        blueprint: Blueprint,
        common: dict,
        fact: NumberFact,
        number: int,
        variant: int,
    ) -> GeneratedQuestion:
        """Susun soal dari contoh bilangan yang benar-benar ada di dokumen."""
        level = blueprint.cognitive_level
        answer_form = blueprint.answer_form
        value = fact.number
        formatted = self._format_number(value)
        digit, place, digit_value = self._unique_digit(value, offset=number - 1)

        if level == "remembering":
            correct = fact.name
            return GeneratedQuestion(
                **common,
                question=f"Bilangan {formatted} dibaca ....",
                options=self._number_name_options(correct, value),
                answer=correct,
                explanation=f"Contoh pada materi: {fact.source}",
            )

        if level == "understanding":
            if digit is not None and answer_form != "multiple_answer":
                return GeneratedQuestion(
                    **common,
                    question=(
                        f"Pada bilangan {formatted}, angka {digit} menempati "
                        "nilai tempat ...."
                    ),
                    options=["ratusan", "puluhan", "satuan", "ribuan"],
                    answer=place,
                    explanation=(
                        f"Angka {digit} pada bilangan {formatted} bernilai {digit_value}, "
                        f"yaitu nilai tempat {place}."
                    ),
                )

            parts = place_values(value)
            correct = (
                f"{parts['ratusan']} ratusan, {parts['puluhan']} puluhan, "
                f"dan {parts['satuan']} satuan"
            )
            options = self._unique_options(
                correct,
                [
                    f"{parts['puluhan']} ratusan, {parts['ratusan']} puluhan, dan {parts['satuan']} satuan",
                    f"{parts['ratusan']} ratusan, {parts['satuan']} puluhan, dan {parts['puluhan']} satuan",
                    f"{parts['satuan']} ratusan, {parts['puluhan']} puluhan, dan {parts['ratusan']} satuan",
                ],
            )
            return GeneratedQuestion(
                **common,
                question=f"Bilangan {formatted} tersusun atas ....",
                options=options,
                answer=correct,
                explanation=(
                    f"Bilangan {formatted} memiliki angka {parts['ratusan']} pada ratusan, "
                    f"{parts['puluhan']} pada puluhan, dan {parts['satuan']} pada satuan."
                ),
            )

        if level == "applying":
            return GeneratedQuestion(
                **common,
                question=f"Lambang bilangan dari '{self._capitalize(fact.name)}' adalah ....",
                options=self._number_options(value),
                answer=str(value),
                explanation=(
                    f"Materi menuliskan '{fact.name}' sebagai {formatted}."
                ),
            )

        if level == "analyzing" and digit is not None:
            correct = str(digit_value)
            bases = {"ratusan": 100, "puluhan": 10, "satuan": 1}
            options = self._unique_options(
                correct,
                [
                    str(digit),
                    str(bases[place]),
                    str(digit_value + bases[place]),
                    str(digit_value * 10),
                ],
            )
            return GeneratedQuestion(
                **common,
                question=f"Pada bilangan {formatted}, angka {digit} memiliki nilai ....",
                options=options,
                answer=correct,
                explanation=(
                    f"Angka {digit} menempati {place} sehingga nilainya {digit_value}."
                ),
                needs_review=True,
            )

        if level == "evaluating":
            if digit is not None:
                is_true = variant % 2 == 0
                other_place = next(name for name in ("ratusan", "puluhan", "satuan") if name != place)
                stated_place = place if is_true else other_place
                problem = (
                    f"Pada bilangan {formatted}, angka {digit} menempati "
                    f"nilai tempat {stated_place}."
                )
                correct = "Benar" if is_true else "Salah"
                explanation = (
                    f"Angka {digit} pada bilangan {formatted} menempati {place} "
                    f"dengan nilai {digit_value}."
                )
            else:
                is_true = variant % 2 == 0
                wrong_fact = self.number_facts[
                    (self.number_facts.index(fact) + 1) % len(self.number_facts)
                ]
                stated_name = fact.name if is_true else wrong_fact.name
                problem = f"Bilangan {formatted} dibaca {stated_name}."
                correct = "Benar" if is_true else "Salah"
                explanation = f"Bilangan {formatted} dibaca {fact.name}."

            return GeneratedQuestion(
                **common,
                question=f"Benar atau salah? \"{problem}\"",
                options=["Benar", "Salah", "Tidak dapat ditentukan", "Semua pernyataan salah"],
                answer=correct,
                explanation=explanation,
                needs_review=True,
            )

        if level == "creating":
            digits = sorted(str(value), reverse=True)
            largest = int("".join(digits))
            correct = str(largest)
            return GeneratedQuestion(
                **common,
                question=(
                    "Susunlah bilangan tiga angka terbesar yang dapat dibentuk "
                    f"dari angka {', '.join(digits)}."
                ),
                options=self._number_options(largest),
                answer=correct,
                explanation=(
                    f"Dengan angka {', '.join(digits)}, bilangan tiga angka terbesar "
                    f"adalah {self._format_number(largest)}."
                ),
                needs_review=True,
            )

        correct = fact.name
        return GeneratedQuestion(
            **common,
            question=f"Bilangan {formatted} dibaca ....",
            options=self._number_name_options(correct, value),
            answer=correct,
            explanation=f"Contoh pada materi: {fact.source}",
        )

    @staticmethod
    def _format_number(value: int) -> str:
        return f"{value:,}".replace(",", ".")

    @staticmethod
    def _capitalize(text: str) -> str:
        return text[:1].upper() + text[1:]

    @staticmethod
    def _unique_digit(
        value: int, offset: int = 0
    ) -> tuple[int | None, str | None, int | None]:
        """Ambil angka yang hanya muncul sekali agar nilai tempatnya tidak ambigu."""
        parts = place_values(value)
        bases = {"ratusan": 100, "puluhan": 10, "satuan": 1}
        places = ("ratusan", "puluhan", "satuan")
        for step in range(len(places)):
            place = places[(offset + step) % len(places)]
            digit = parts[place]
            if digit and str(value).count(str(digit)) == 1:
                return digit, place, digit * bases[place]
        return None, None, None

    def _number_name_options(self, correct: str, value: int) -> list[str]:
        candidates = [
            number_to_words(candidate)
            for candidate in (
                value + 1,
                value - 1,
                value + 10,
                value - 10,
                value + 100,
                value - 100,
            )
            if candidate > 0
        ]
        return self._unique_options(correct, candidates)

    def _number_options(self, value: int) -> list[str]:
        candidates = [
            str(candidate)
            for candidate in (
                value + 1,
                value - 1,
                value + 10,
                value - 10,
                value + 100,
                value - 100,
            )
            if candidate > 0
        ]
        return self._unique_options(str(value), candidates)

    @staticmethod
    def _unique_options(correct: str, candidates: list[str], size: int = 4) -> list[str]:
        options = [correct]
        for candidate in candidates:
            if candidate and candidate not in options:
                options.append(candidate)
            if len(options) >= size:
                break
        while len(options) < size:
            options.append(f"Pilihan lain {len(options)}")
        return options

    def _applying(
        self,
        blueprint: Blueprint,
        common: dict,
        fact: ArithmeticFact | None,
        concept: str,
        excerpt: str,
    ) -> GeneratedQuestion:
        if fact is None:
            correct = self._shorten(excerpt, 220)
            return GeneratedQuestion(
                **common,
                question=(
                    f"Pernyataan manakah yang menunjukkan penerapan {concept} "
                    "sesuai materi tersebut?"
                ),
                options=self._concept_options(correct, concept),
                answer=correct,
                explanation=(
                    f"Acuan jawaban diambil dari materi: {self._shorten(excerpt, 160)}"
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
            **{**common, "source": fact.source},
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
        sentence = find_source_sentence(concept, self.source_sentences)
        if len(sentence) > 260:
            return sentence[:257].rstrip() + "..."
        return sentence

    @staticmethod
    def _shorten(text: str, limit: int = 180) -> str:
        return text if len(text) <= limit else text[: limit - 3].rstrip() + "..."

    def _concept_options(self, correct: str, concept: str) -> list[str]:
        """Gunakan penjelasan konsep lain sebagai pengecoh yang masih dari materi."""
        candidates: list[str] = []
        concept_pattern = re.compile(rf"\b{re.escape(concept)}\b", re.IGNORECASE)
        for other in self._active_concepts:
            if other == concept:
                continue
            source = self._excerpt(other)
            if META_SENTENCE_PATTERN.match(source.strip()):
                continue
            if garbled_token_ratio(source) > 0.5:
                continue
            candidate = self._shorten(source, 220)
            if not candidate or candidate == correct or candidate in candidates:
                continue
            candidates.append(candidate)
            if len(candidates) >= 3:
                break

        if len(candidates) < 3:
            # Kalimat definisi lebih layak menjadi pengecoh daripada kalimat
            # pengantar. Kalimat lain tetap dipakai bila jumlahnya kurang.
            for require_cue in (True, False):
                for sentence in self.source_sentences:
                    if require_cue and not self._has_definition_cue(sentence):
                        continue
                    if concept_pattern.search(sentence):
                        continue
                    if META_SENTENCE_PATTERN.match(sentence.strip()):
                        continue
                    if garbled_token_ratio(sentence) > 0.5:
                        continue
                    candidate = self._shorten(sentence, 220)
                    if not candidate or candidate == correct or candidate in candidates:
                        continue
                    candidates.append(candidate)
                    if len(candidates) >= 3:
                        break
                if len(candidates) >= 3:
                    break

        return self._unique_options(correct, candidates)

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
