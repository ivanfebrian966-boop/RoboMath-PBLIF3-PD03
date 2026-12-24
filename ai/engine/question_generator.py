"""Penyusun soal berbasis spesifikasi dataset dan bukti dari dokumen."""

from __future__ import annotations

import math
import random
import re
from collections.abc import Callable
from dataclasses import dataclass, field

from .dataset import Blueprint
from .exampaper import ExamPaper, SolvedItem, VariantQuestion, build_variant, parse_exam_paper
from .history import question_fingerprint
from .mathfacts import ArithmeticFact
from .numberfacts import (
    NumberFact,
    extract_number_facts,
    number_to_words,
    place_values,
)
from .summarizer import (
    Summary,
    content_tokens,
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
STORY_NAMES = ("Ani", "Budi", "Siti", "Doni", "Rina", "Bayu", "Lina", "Fajar")
MATERIAL_CONCEPT_HINTS = {
    "whole numbers up to 1000": (
        "bilangan", "cacah", "lambang", "angka", "nilai tempat", "ratusan",
        "puluhan", "satuan", "ribuan", "penjumlahan", "pengurangan",
        "perkalian", "pembagian", "mengurutkan", "membandingkan",
    ),
    "mathematical sentence": (
        "kalimat matematika", "penjumlahan", "pengurangan", "bilangan cacah",
        "persamaan", "operasi",
    ),
    "measurement of length and weight": (
        "panjang", "berat", "pengukuran", "satuan", "meter", "sentimeter",
        "kilometer", "kilogram", "gram",
    ),
    "elements of 2-dimensional shapes": (
        "bangun datar", "sisi", "sudut", "garis", "tegak lurus", "sejajar",
    ),
    "data presentation in tables": (
        "data", "tabel", "penyajian", "menyajikan", "frekuensi",
        "mengurutkan", "membandingkan",
    ),
}
MATERIAL_EXCLUDED_CONCEPT_HINTS = {
    "whole numbers up to 1000": (
        "pecahan", "desimal", "rasio", "luas", "waktu", "uang", "kpk", "fpb",
    ),
    "mathematical sentence": ("perkalian", "pembagian", "pecahan", "desimal"),
    "measurement of length and weight": ("luas", "volume", "waktu", "jam", "uang"),
    "elements of 2-dimensional shapes": ("luas", "keliling", "volume"),
    "data presentation in tables": ("diagram", "median", "modus", "rata-rata", "piktogram"),
}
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

DIFFICULTY_LEVELS = {
    "mudah": frozenset({"remembering", "understanding"}),
    "sedang": frozenset({"applying", "analyzing"}),
    "sulit": frozenset({"evaluating", "creating"}),
}

REMEMBER_TEMPLATES = (
    "Apa yang dimaksud dengan {concept} menurut materi tersebut?",
    "Bagaimana materi tersebut menjelaskan pengertian {concept}?",
    "Jelaskan pengertian {concept} berdasarkan bacaan!",
    "Menurut materi, {concept} adalah ....",
    "Pilih pernyataan yang menjelaskan pengertian {concept} dengan tepat!",
    "Berdasarkan bacaan, apa arti {concept}?",
)
UNDERSTAND_TEMPLATES = (
    "Pernyataan manakah yang benar tentang {concept} menurut materi tersebut?",
    "Berdasarkan materi, manakah pernyataan yang tepat mengenai {concept}?",
    "Manakah pernyataan berikut yang sesuai dengan penjelasan {concept} pada materi?",
    "Pilih pernyataan yang benar tentang {concept} berdasarkan bacaan!",
    "Pernyataan mana yang paling menggambarkan {concept} pada materi?",
    "Manakah uraian yang tepat tentang {concept} menurut bacaan?",
)
ANALYZE_TEMPLATES = (
    "Perhatikan penjelasan tentang {concept}. Manakah pernyataan yang paling sesuai dengan materi?",
    "Berdasarkan uraian materi, manakah pernyataan yang tepat mengenai {concept}?",
    "Analisislah pernyataan berikut tentang {concept}. Pilih yang sesuai dengan materi!",
    "Manakah kesimpulan yang benar tentang {concept} berdasarkan materi?",
    "Dari penjelasan pada materi, manakah yang paling tepat menggambarkan {concept}?",
)
EVALUATE_TEMPLATES = (
    'Benar atau salah? Pernyataan berikut merupakan penjelasan tentang {concept}: "{statement}"',
    'Setujukah kamu dengan pernyataan tentang {concept} berikut? "{statement}"',
    'Periksa pernyataan berikut tentang {concept}. Apakah pernyataan itu benar? "{statement}"',
    'Benarkah pernyataan tentang {concept} ini menurut materi? "{statement}"',
)
APPLY_TEMPLATES = (
    "Pernyataan manakah yang menunjukkan penerapan {concept} sesuai materi tersebut?",
    "Manakah contoh penerapan {concept} yang sesuai dengan materi?",
    "Berdasarkan materi, manakah yang merupakan penerapan {concept}?",
    "Pilih contoh yang tepat untuk menerapkan konsep {concept} menurut bacaan!",
)
ESSAY_REMEMBER_TEMPLATES = (
    "Jelaskan dengan bahasamu sendiri apa yang dimaksud dengan {concept} menurut materi tersebut.",
    "Uraikan pengertian {concept} berdasarkan bacaan dengan kalimatmu sendiri.",
    "Tuliskan penjelasan lengkap tentang {concept} sesuai isi materi.",
    "Menurut pemahamanmu, bagaimana materi menjelaskan {concept}? Uraikan.",
)
ESSAY_UNDERSTAND_TEMPLATES = (
    'Uraikan mengapa pernyataan berikut sesuai dengan {concept}: "{statement}"',
    'Jelaskan hubungan antara {concept} dan pernyataan berikut menurut materi: "{statement}"',
    'Berdasarkan materi, jelaskan maksud pernyataan tentang {concept} ini: "{statement}"',
    'Tuliskan penjelasanmu tentang {concept} dengan mengacu pada pernyataan: "{statement}"',
)
ESSAY_ANALYZE_TEMPLATES = (
    "Analisislah penjelasan tentang {concept} pada materi, lalu tuliskan kesimpulanmu.",
    "Berdasarkan materi, analisislah ciri-ciri {concept} dan berikan satu contohnya.",
    "Bandingkan penjelasan {concept} dengan konsep lain pada materi, lalu simpulkan.",
    "Uraikan hasil analisismu tentang {concept} berdasarkan bacaan.",
)
ESSAY_EVALUATE_TEMPLATES = (
    'Setujukah kamu dengan pernyataan berikut tentang {concept}? Jelaskan alasanmu. "{statement}"',
    'Menurutmu, benarkah pernyataan berikut tentang {concept}? Berikan alasan berdasarkan materi. "{statement}"',
    'Nilai pernyataan berikut tentang {concept}, lalu jelaskan apakah kamu setuju. "{statement}"',
)
ESSAY_APPLY_TEMPLATES = (
    "Buatlah satu contoh penerapan {concept} dalam kehidupan sehari-hari, lalu jelaskan langkah penyelesaiannya.",
    "Terapkan konsep {concept} pada satu situasi di sekitarmu dan uraikan jawabanmu.",
    "Tuliskan contoh soal cerita yang menggunakan {concept} beserta cara menyelesaikannya.",
    "Gunakan pemahamanmu tentang {concept} untuk menyelesaikan satu masalah sederhana dan jelaskan caranya.",
)
NUMBER_READ_TEMPLATES = (
    "Bilangan {formatted} dibaca ....",
    "Bagaimana cara membaca bilangan {formatted}?",
    "Lambang bilangan {formatted} dibaca ....",
    "Cara membaca bilangan {formatted} yang tepat adalah ....",
)
NUMBER_PLACE_TEMPLATES = (
    "Pada bilangan {formatted}, angka {digit} menempati nilai tempat ....",
    "Angka {digit} pada bilangan {formatted} berada pada nilai tempat ....",
    "Nilai tempat angka {digit} pada bilangan {formatted} adalah ....",
)
NUMBER_SYMBOL_TEMPLATES = (
    "Lambang bilangan dari '{name}' adalah ....",
    "Bilangan '{name}' ditulis dengan lambang ....",
    "Lambang yang tepat untuk '{name}' adalah ....",
)
NUMBER_VALUE_TEMPLATES = (
    "Pada bilangan {formatted}, angka {digit} memiliki nilai ....",
    "Berapakah nilai angka {digit} pada bilangan {formatted}?",
    "Nilai angka {digit} pada bilangan {formatted} adalah ....",
)
NUMBER_CREATE_TEMPLATES = (
    "Susunlah bilangan tiga angka terbesar yang dapat dibentuk dari angka {digits}.",
    "Dengan angka {digits}, susunlah bilangan tiga angka terbesar.",
    "Bentuklah bilangan tiga angka terbesar dari angka {digits}.",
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
    question_type: str = "pilihan_ganda"

    def to_dict(self) -> dict:
        return {
            "number": self.number,
            "grade": self.grade,
            "material": self.material,
            "blueprint": self.blueprint,
            "type": self.question_type,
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
        *,
        seed: int | str | None = None,
        prompt: str = "",
        question_type: str = "pilihan_ganda",
        difficulty: str | None = None,
        history: set[str] | None = None,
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
        self.prompt = (prompt or "").strip()
        self.question_type = self._normalize_question_type(question_type)
        self.difficulty = (difficulty or "").strip().lower() or None
        self.history = set(history or ())
        self.history_exhausted = False
        self.exam = parse_exam_paper(text) if text else ExamPaper(items=[], solved=[])
        self._prompt_focus = self._extract_prompt_focus()
        self._prefer_contextual = bool(
            re.search(r"(cerita|kontekstual|aplikasi|penerapan|sehari-hari)", self.prompt, re.I)
        )
        self._rng = random.Random(self._resolve_seed(seed))
        self._number_mode = False
        self._active_concepts = self.concepts
        self._active_material = ""

    @staticmethod
    def _resolve_seed(seed: int | str | None) -> int:
        if seed is None:
            return random.SystemRandom().randint(1, 2**31 - 1)
        if isinstance(seed, int):
            return seed
        return int.from_bytes(str(seed).encode("utf-8"), "little") % (2**31 - 1)

    @staticmethod
    def _normalize_question_type(value: str | None) -> str:
        return "pilihan_ganda"

    def _extract_prompt_focus(self) -> list[str]:
        if not self.prompt:
            return []
        lowered = self.prompt.lower()
        focus = [
            concept
            for concept in self.concepts
            if len(concept) >= 3 and re.search(rf"\b{re.escape(concept.lower())}\b", lowered)
        ]
        return list(dict.fromkeys(focus))

    def _type_for_slot(self, index: int) -> str:
        return "pilihan_ganda"

    def _slot_type_for_attempt(self, attempt: int) -> str:
        """Jenis soal untuk kandidat variasi butir ujian."""
        return "pilihan_ganda"

    def _order_blueprints(self, blueprints: list[Blueprint]) -> list[Blueprint]:
        if not self.difficulty or self.difficulty not in DIFFICULTY_LEVELS:
            return list(blueprints)

        preferred = DIFFICULTY_LEVELS[self.difficulty]
        return sorted(
            blueprints,
            key=lambda blueprint: 0 if blueprint.cognitive_level in preferred else 1,
        )

    def _order_concepts(self, concepts: list[str]) -> list[str]:
        if not self._prompt_focus:
            return list(concepts)
        focus = [concept for concept in self._prompt_focus if concept in concepts]
        rest = [concept for concept in concepts if concept not in focus]
        return [*focus, *rest] or list(concepts)

    def generate(
        self,
        blueprints: list[Blueprint],
        count: int,
        grade: str,
        material: str,
        progress: Callable[[int, int], None] | None = None,
    ) -> list[GeneratedQuestion]:
        if not blueprints:
            return []

        concepts = self._order_concepts(self._concepts_for_material(material))
        self._active_concepts = concepts
        self._active_material = material.lower()
        self._number_mode = self._uses_number_questions(material)
        ordered_blueprints = self._order_blueprints(blueprints)
        questions: list[GeneratedQuestion] = []
        seen: set[str] = set()
        used_fingerprints: set[str] = set()

        if self.exam.is_exam and self.exam.solved:
            questions.extend(
                self._exam_questions(
                    count,
                    grade,
                    material,
                    seen,
                    used_fingerprints,
                    progress=progress,
                )
            )
            if len(questions) >= count:
                return questions[:count]

        attempts_per_slot = max(
            24,
            len(ordered_blueprints) * max(len(concepts), 1) * 6,
        )

        while len(questions) < count:
            index = len(questions)
            slot_type = self._type_for_slot(index)
            question = self._pick_question(
                index,
                ordered_blueprints,
                concepts,
                grade,
                material,
                slot_type,
                seen,
                used_fingerprints,
                attempts_per_slot,
            )

            if question is None:
                self.history_exhausted = True
                question = self._render(
                    ordered_blueprints[index % len(ordered_blueprints)],
                    index + 1,
                    index,
                    grade,
                    material,
                    concepts,
                    concept=concepts[index % len(concepts)],
                    fact=self.facts[index % len(self.facts)] if self.facts else None,
                    number_fact=(
                        self.number_facts[index % len(self.number_facts)]
                        if self._number_mode and self.number_facts
                        else None
                    ),
                    question_type=slot_type,
                )
                if question.options:
                    self._rng.shuffle(question.options)

            seen.add(question.question.lower())
            questions.append(question)
            if progress is not None:
                progress(len(questions), count)

        return questions

    def generate_source_drafts(
        self,
        count: int,
        grade: str,
        material: str,
        progress: Callable[[int, int], None] | None = None,
    ) -> list[GeneratedQuestion]:
        """Buat draf cloze terbatas dari istilah yang benar-benar ada di sumber."""
        source_terms = list(
            dict.fromkeys(
                [
                    *self._order_concepts(self.concepts),
                    *content_tokens(" ".join(self.source_sentences)),
                ]
            )
        )
        questions: list[GeneratedQuestion] = []
        seen: set[str] = set()

        for concept in source_terms:
            if len(questions) >= count:
                break

            if len(concept) < 3:
                continue

            concept_pattern = re.compile(
                rf"(?<!\w){re.escape(concept)}(?!\w)", re.IGNORECASE
            )
            source = next(
                (
                    sentence
                    for sentence in self.source_sentences
                    if concept_pattern.search(sentence)
                    and len(sentence) <= 280
                    and not META_SENTENCE_PATTERN.match(sentence.strip())
                    and garbled_token_ratio(sentence) <= 0.5
                ),
                "",
            )
            if not source:
                continue

            distractors: list[str] = []
            seen_distractors: set[str] = set()
            concept_tokens = set(content_tokens(concept))
            for candidate in source_terms:
                if candidate.casefold() == concept.casefold():
                    continue
                if concept_tokens.intersection(content_tokens(candidate)):
                    continue
                candidate_key = candidate.casefold()
                if candidate_key in seen_distractors:
                    continue
                seen_distractors.add(candidate_key)
                distractors.append(candidate)
                if len(distractors) == 3:
                    break

            if len(distractors) < 3:
                continue

            question_text = concept_pattern.sub("_____", source)
            if question_text.casefold() in seen:
                continue
            seen.add(question_text.casefold())

            options = [concept, *distractors]
            self._rng.shuffle(options)
            questions.append(
                GeneratedQuestion(
                    number=len(questions) + 1,
                    grade=grade,
                    material=material,
                    blueprint={
                        "question_form": "Koneksi",
                        "question_context": "Non-kontekstual",
                        "answer_form": "Tertutup",
                        "cognitive_level": "Memahami",
                        "evidence": "Istilah diambil langsung dari dokumen",
                    },
                    question=(
                        "Lengkapi kalimat sumber berikut dengan istilah yang tepat: "
                        f'"{question_text}"'
                    ),
                    options=options,
                    answer=concept,
                    explanation=f"Kunci diambil dari kalimat sumber: {source}",
                    source=source,
                    needs_review=True,
                )
            )
            if progress is not None:
                progress(len(questions), count)

        return questions

    def _exam_questions(
        self,
        count: int,
        grade: str,
        material: str,
        seen: set[str],
        used_fingerprints: set[str],
        progress: Callable[[int, int], None] | None = None,
    ) -> list[GeneratedQuestion]:
        """Susun soal baru mengikuti pola butir ujian pada dokumen."""
        questions: list[GeneratedQuestion] = []
        excluded_hints = MATERIAL_EXCLUDED_CONCEPT_HINTS.get(material.lower(), ())
        allowed_hints = MATERIAL_CONCEPT_HINTS.get(material.lower(), ())
        solved_items = [
            solved
            for solved in self.exam.solved
            if not any(
                hint in solved.item.stem.lower()
                for hint in excluded_hints
            )
            and (
                material.lower() == "whole numbers up to 1000"
                or any(hint in solved.item.stem.lower() for hint in allowed_hints)
            )
        ]
        per_item = max(4, math.ceil(count / max(1, len(solved_items))) + 2)

        for _round in range(12):
            if len(questions) >= count:
                break

            candidates: list[tuple[SolvedItem, VariantQuestion, str]] = []
            for solved in solved_items:
                for attempt in range(per_item):
                    slot_type = self._slot_type_for_attempt(attempt)
                    variant = build_variant(solved, self._rng, slot_type)
                    if variant is not None:
                        candidates.append((solved, variant, slot_type))

            if not candidates:
                break

            self._rng.shuffle(candidates)
            for solved, variant, slot_type in self._interleave_methods(candidates):
                if len(questions) >= count:
                    break
                if slot_type != self._type_for_slot(len(questions)):
                    continue
                fingerprint = question_fingerprint(variant.question)
                if fingerprint in self.history or fingerprint in used_fingerprints:
                    continue
                if variant.question.lower() in seen:
                    continue

                used_fingerprints.add(fingerprint)
                seen.add(variant.question.lower())
                questions.append(
                    self._exam_question(
                        solved,
                        variant,
                        slot_type,
                        len(questions) + 1,
                        grade,
                        material,
                    )
                )
                if progress is not None:
                    progress(len(questions), count)

        return questions

    def _interleave_methods(
        self,
        candidates: list[tuple[SolvedItem, VariantQuestion, str]],
    ) -> list[tuple[SolvedItem, VariantQuestion, str]]:
        """Selang-seling jenis soal agar satu paket tidak didominasi satu tipe."""
        groups: dict[str, list[tuple[SolvedItem, VariantQuestion, str]]] = {}
        for entry in candidates:
            groups.setdefault(entry[0].method, []).append(entry)

        methods = list(groups)
        self._rng.shuffle(methods)
        ordered: list[tuple[SolvedItem, VariantQuestion, str]] = []
        while any(groups[method] for method in methods):
            for method in methods:
                if groups[method]:
                    ordered.append(groups[method].pop(0))
        return ordered

    def _exam_question(
        self,
        solved: SolvedItem,
        variant: VariantQuestion,
        slot_type: str,
        number: int,
        grade: str,
        material: str,
    ) -> GeneratedQuestion:
        options = list(variant.options)
        if options:
            self._rng.shuffle(options)

        return GeneratedQuestion(
            number=number,
            grade=grade,
            material=material,
            blueprint={
                "question_form": "Reproduksi",
                "question_context": "Kontekstual",
                "answer_form": "Terbuka" if slot_type == "essay" else "Tertutup",
                "cognitive_level": "Menerapkan",
                "evidence": "Pola butir soal pada dokumen",
            },
            question=variant.question,
            options=options,
            answer=variant.answer,
            explanation=variant.explanation,
            source=self._shorten(variant.source, 240),
            needs_review=False,
            question_type=slot_type,
        )

    def _pick_question(
        self,
        index: int,
        blueprints: list[Blueprint],
        concepts: list[str],
        grade: str,
        material: str,
        slot_type: str,
        seen: set[str],
        used_fingerprints: set[str],
        attempts: int,
    ) -> GeneratedQuestion | None:
        for attempt in range(attempts):
            blueprint = blueprints[(index + attempt) % len(blueprints)]
            concept = concepts[(index * 3 + attempt) % len(concepts)]
            fact = (
                self.facts[(index + attempt) % len(self.facts)]
                if self.facts
                else None
            )
            number_fact = None
            if self._number_mode and self.number_facts:
                number_fact = self.number_facts[
                    (index * 2 + attempt) % len(self.number_facts)
                ]

            question = self._render(
                blueprint,
                index + 1,
                attempt,
                grade,
                material,
                concepts,
                concept=concept,
                fact=fact,
                number_fact=number_fact,
                question_type=slot_type,
            )

            if question.options:
                self._rng.shuffle(question.options)

            fingerprint = question_fingerprint(question.question)
            if fingerprint in self.history or fingerprint in used_fingerprints:
                continue
            if question.question.lower() in seen:
                continue

            used_fingerprints.add(fingerprint)
            return question

        return None

    def _concepts_for_material(self, material: str) -> list[str]:
        lowered = material.lower()
        hints = MATERIAL_CONCEPT_HINTS.get(lowered, ())
        excluded_hints = MATERIAL_EXCLUDED_CONCEPT_HINTS.get(lowered, ())
        filtered = [
            concept
            for concept in self.concepts
            if any(hint in concept.lower() for hint in hints)
            and not any(hint in concept.lower() for hint in excluded_hints)
        ]

        return filtered or [material]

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
        *,
        concept: str,
        fact: ArithmeticFact | None,
        number_fact: NumberFact | None,
        question_type: str,
    ) -> GeneratedQuestion:
        concept_index = concepts.index(concept) if concept in concepts else 0
        next_concept = concepts[(concept_index + 1 + variant) % len(concepts)]
        if next_concept == concept and len(concepts) > 1:
            next_concept = concepts[(concept_index + 2 + variant) % len(concepts)]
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
            "question_type": question_type,
        }

        if number_fact is not None:
            return self._render_number_question(
                blueprint, common, number_fact, number, variant, question_type
            )

        if question_type == "essay":
            return self._render_essay(
                blueprint,
                common,
                concept,
                next_concept,
                excerpt,
                fact,
                variant,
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
                question=self._template(REMEMBER_TEMPLATES, variant).format(concept=concept),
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
                question=self._template(UNDERSTAND_TEMPLATES, variant).format(concept=concept),
                options=self._concept_options(correct, concept),
                answer=correct,
                explanation=f"Kalimat acuan: {self._shorten(excerpt, 160)}",
            )

        if level == "applying":
            return self._applying(blueprint, common, fact, concept, excerpt, variant)

        if level == "analyzing":
            correct = self._shorten(excerpt, 220)
            return GeneratedQuestion(
                **common,
                question=self._template(ANALYZE_TEMPLATES, variant).format(concept=concept),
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
                question=self._template(EVALUATE_TEMPLATES, variant).format(
                    concept=concept, statement=statement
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

    def _render_essay(
        self,
        blueprint: Blueprint,
        common: dict,
        concept: str,
        next_concept: str,
        excerpt: str,
        fact: ArithmeticFact | None,
        variant: int,
    ) -> GeneratedQuestion:
        """Susun soal uraian dengan kunci jawaban model dari materi."""
        level = blueprint.cognitive_level
        statement = self._shorten(excerpt, 220)

        if level == "remembering":
            question = self._template(ESSAY_REMEMBER_TEMPLATES, variant).format(
                concept=concept
            )
            answer = self._shorten(excerpt, 320)
            explanation = f"Jawaban model mengacu pada materi: {self._shorten(excerpt, 180)}"
        elif level == "understanding":
            question = self._template(ESSAY_UNDERSTAND_TEMPLATES, variant).format(
                concept=concept, statement=statement
            )
            answer = (
                f"{self._shorten(excerpt, 280)} "
                f"Pernyataan tersebut sesuai karena materi menjelaskan {concept} seperti di atas."
            )
            explanation = f"Acuan materi: {self._shorten(excerpt, 180)}"
        elif level == "applying":
            contextual = self._prefer_contextual or blueprint.question_context != "non_contextual"
            if fact is not None:
                question = self._story_question(fact, contextual, variant)
                question += " Tuliskan langkah penyelesaianmu."
                answer = (
                    f"Jawaban: {fact.result}. Langkah penyelesaian: {fact.expression}."
                )
                explanation = f"Perhitungan: {fact.expression}"
            else:
                question = self._template(ESSAY_APPLY_TEMPLATES, variant).format(
                    concept=concept
                )
                answer = f"Contoh penerapan {concept}: {self._shorten(excerpt, 260)}"
                explanation = f"Acuan materi: {self._shorten(excerpt, 180)}"
        elif level == "analyzing":
            question = self._template(ESSAY_ANALYZE_TEMPLATES, variant).format(
                concept=concept
            )
            answer = (
                f"Berdasarkan materi, {concept} dijelaskan sebagai berikut: "
                f"{self._shorten(excerpt, 280)}"
            )
            explanation = "Jawaban dinilai dari ketepatan analisis dan rujukan pada materi."
        elif level == "evaluating":
            target = concept if variant % 2 == 0 else next_concept
            target_statement = self._shorten(self._excerpt(target), 220)
            question = self._template(ESSAY_EVALUATE_TEMPLATES, variant).format(
                concept=concept, statement=target_statement
            )
            is_true = target == concept
            answer = (
                f"Pernyataan tersebut {'benar' if is_true else 'tidak tepat'}. "
                f"Alasannya, materi menjelaskan {concept} sebagai berikut: "
                f"{self._shorten(excerpt, 240)}"
            )
            explanation = f"Pernyataan acuan: {self._shorten(target_statement, 180)}"
            common = {**common, "needs_review": True}
        elif level == "creating":
            question = (
                f"Buatlah satu soal cerita atau contoh baru tentang {concept} "
                "berdasarkan materi, lalu tuliskan cara menyelesaikannya."
            )
            answer = (
                f"Kriteria jawaban: soal harus menggunakan konsep {concept} dan "
                f"sesuai dengan materi, misalnya: {self._shorten(excerpt, 240)}"
            )
            explanation = "Soal terbuka; periksa kesesuaian soal dan langkah dengan materi."
            common = {**common, "needs_review": True}
        else:
            question = self._template(ESSAY_REMEMBER_TEMPLATES, variant).format(
                concept=concept
            )
            answer = self._shorten(excerpt, 300)
            explanation = f"Acuan materi: {self._shorten(excerpt, 180)}"

        return GeneratedQuestion(
            **common,
            question=question,
            options=[],
            answer=answer,
            explanation=explanation,
        )

    def _render_number_question(
        self,
        blueprint: Blueprint,
        common: dict,
        fact: NumberFact,
        number: int,
        variant: int,
        question_type: str,
    ) -> GeneratedQuestion:
        """Susun soal dari contoh bilangan yang benar-benar ada di dokumen."""
        level = blueprint.cognitive_level
        answer_form = blueprint.answer_form
        value = fact.number
        formatted = self._format_number(value)
        digit, place, digit_value = self._unique_digit(value, offset=number - 1)

        if question_type == "essay":
            return self._render_number_essay(
                blueprint, common, fact, value, formatted, digit, place, digit_value, variant
            )

        if level == "remembering":
            correct = fact.name
            return GeneratedQuestion(
                **common,
                question=self._template(NUMBER_READ_TEMPLATES, variant).format(
                    formatted=formatted
                ),
                options=self._number_name_options(correct, value),
                answer=correct,
                explanation=f"Contoh pada materi: {fact.source}",
            )

        if level == "understanding":
            if digit is not None and answer_form != "multiple_answer":
                return GeneratedQuestion(
                    **common,
                    question=self._template(NUMBER_PLACE_TEMPLATES, variant).format(
                        formatted=formatted, digit=digit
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
                question=self._template(NUMBER_SYMBOL_TEMPLATES, variant).format(
                    name=self._capitalize(fact.name)
                ),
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
                question=self._template(NUMBER_VALUE_TEMPLATES, variant).format(
                    formatted=formatted, digit=digit
                ),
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
                question=f'Benar atau salah? "{problem}"',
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
                question=self._template(NUMBER_CREATE_TEMPLATES, variant).format(
                    digits=", ".join(digits)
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
            question=self._template(NUMBER_READ_TEMPLATES, variant).format(
                formatted=formatted
            ),
            options=self._number_name_options(correct, value),
            answer=correct,
            explanation=f"Contoh pada materi: {fact.source}",
        )

    def _render_number_essay(
        self,
        blueprint: Blueprint,
        common: dict,
        fact: NumberFact,
        value: int,
        formatted: str,
        digit: int | None,
        place: str | None,
        digit_value: int | None,
        variant: int,
    ) -> GeneratedQuestion:
        level = blueprint.cognitive_level

        if level == "remembering":
            question = f"Jelaskan cara membaca bilangan {formatted}."
            answer = f"Bilangan {formatted} dibaca {fact.name}."
            explanation = f"Contoh pada materi: {fact.source}"
        elif level == "understanding":
            parts = place_values(value)
            question = f"Jelaskan nilai tempat setiap angka pada bilangan {formatted}."
            answer = (
                f"Bilangan {formatted} tersusun atas {parts['ratusan']} ratusan, "
                f"{parts['puluhan']} puluhan, dan {parts['satuan']} satuan."
            )
            explanation = f"Contoh pada materi: {fact.source}"
        elif level == "applying":
            question = f"Tuliskan lambang bilangan dari '{fact.name}' dan jelaskan caramu."
            answer = f"Lambang bilangan '{fact.name}' adalah {formatted}."
            explanation = f"Materi menuliskan '{fact.name}' sebagai {formatted}."
        elif level == "analyzing" and digit is not None:
            question = (
                f"Jelaskan nilai angka {digit} pada bilangan {formatted} "
                "beserta alasanmu."
            )
            answer = (
                f"Angka {digit} menempati {place} sehingga nilainya {digit_value}."
            )
            explanation = f"Contoh pada materi: {fact.source}"
        elif level == "evaluating":
            is_true = variant % 2 == 0
            other = self.number_facts[
                (self.number_facts.index(fact) + 1) % len(self.number_facts)
            ]
            stated = fact.name if is_true else other.name
            question = (
                f'Benarkah pernyataan "Bilangan {formatted} dibaca {stated}"? '
                "Jelaskan alasanmu."
            )
            answer = (
                f"Pernyataan tersebut {'benar' if is_true else 'salah'}. "
                f"Bilangan {formatted} dibaca {fact.name}."
            )
            explanation = f"Contoh pada materi: {fact.source}"
            common = {**common, "needs_review": True}
        elif level == "creating":
            digits = sorted(str(value), reverse=True)
            largest = int("".join(digits))
            question = (
                f"Susunlah bilangan tiga angka terbesar dari angka {', '.join(digits)}, "
                "lalu jelaskan langkahmu."
            )
            answer = (
                f"Bilangan terbesar adalah {self._format_number(largest)}, "
                "diperoleh dengan menuliskan angka dari terbesar ke terkecil."
            )
            explanation = "Soal terbuka; periksa urutan angka dan alasannya."
            common = {**common, "needs_review": True}
        else:
            question = f"Jelaskan cara membaca bilangan {formatted}."
            answer = f"Bilangan {formatted} dibaca {fact.name}."
            explanation = f"Contoh pada materi: {fact.source}"

        return GeneratedQuestion(
            **common,
            question=question,
            options=[],
            answer=answer,
            explanation=explanation,
        )

    @staticmethod
    def _template(templates: tuple[str, ...], variant: int) -> str:
        return templates[variant % len(templates)]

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
        variant: int,
    ) -> GeneratedQuestion:
        if fact is None:
            correct = self._shorten(excerpt, 220)
            return GeneratedQuestion(
                **common,
                question=self._template(APPLY_TEMPLATES, variant).format(concept=concept),
                options=self._concept_options(correct, concept),
                answer=correct,
                explanation=(
                    f"Acuan jawaban diambil dari materi: {self._shorten(excerpt, 160)}"
                ),
                needs_review=True,
            )

        contextual = self._prefer_contextual or blueprint.question_context != "non_contextual"
        question = self._story_question(fact, contextual, variant)
        correct = str(fact.result)
        wrongs = self._wrong_results(correct)
        options = self._rng.sample([correct, *wrongs], k=4)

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

    def _story_question(
        self, fact: ArithmeticFact, contextual: bool, variant: int = 0
    ) -> str:
        left, right, operator, noun = fact.left, fact.right, fact.operator, self.noun
        if not contextual:
            return f"Hitunglah hasil dari {left:g} {operator} {right:g}."

        name = STORY_NAMES[variant % len(STORY_NAMES)]
        friend = STORY_NAMES[(variant + 1) % len(STORY_NAMES)]

        if operator == "+":
            return (
                f"{name} memiliki {left:g} {noun} dan menerima {right:g} {noun} lagi. "
                f"Berapa banyak {noun} yang dimiliki {name} sekarang?"
            )
        if operator == "-":
            return (
                f"{name} memiliki {left:g} {noun}, lalu memberikan {right:g} {noun} "
                f"kepada {friend}. Berapa sisa {noun} {name}?"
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
        excluded_hints = MATERIAL_EXCLUDED_CONCEPT_HINTS.get(
            self._active_material, ()
        )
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
                    if any(hint in sentence.lower() for hint in excluded_hints):
                        continue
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
        excluded_hints = MATERIAL_EXCLUDED_CONCEPT_HINTS.get(
            self._active_material, ()
        )
        for candidate in self.sentences:
            if any(hint in candidate.lower() for hint in excluded_hints):
                continue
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
