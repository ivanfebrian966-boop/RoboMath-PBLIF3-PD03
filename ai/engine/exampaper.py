"""Pembacaan butir soal ujian dan penyusunan variasi soal baru.

Dokumen seperti kumpulan soal UN berisi butir bernomor dengan opsi A-D. Modul
ini membaca butir tersebut, menghitung jawaban yang dapat diverifikasi, lalu
menyusun soal baru dengan pola yang sama. Semua perhitungan dilakukan lokal.
"""

from __future__ import annotations

import ast
import math
import operator
import random
import re
from collections import Counter
from dataclasses import dataclass

ITEM_START = re.compile(r"^\s*(\d{1,2})\s*[.)]\s*(.*)$")
OPTION_START = re.compile(r"^\s*([A-D])\s*[.)]\s*(.*)$")
INLINE_OPTION = re.compile(r"\s([A-D])[.)]\s+(.+)")
NUMBER_TOKEN = re.compile(r"-?\d+(?:[.,]\d+)*")
EXPRESSION = re.compile(
    r"-?\d+(?:\.\d+)?(?:\s*[-+*/]\s*\(?-?\d+(?:\.\d+)?\)?)+"
)
NUMBER_LIST = re.compile(r"\d+(?:[.,]\d+)?(?:\s*(?:,|dan)\s*\d+(?:[.,]\d+)?)+")
OPERATORS = {"+", "-", "*", "/"}
DISPLAY_OPERATORS = {"*": "×", "/": ":"}
SAFE_BINARY = {
    ast.Add: operator.add,
    ast.Sub: operator.sub,
    ast.Mult: operator.mul,
    ast.Div: operator.truediv,
}


@dataclass(frozen=True, slots=True)
class ExamItem:
    """Satu butir soal pilihan ganda yang terbaca dari dokumen."""

    number: int
    stem: str
    options: tuple[tuple[str, str], ...]


@dataclass(frozen=True, slots=True)
class SolvedItem:
    """Butir soal beserta jawaban yang sudah diverifikasi."""

    item: ExamItem
    method: str
    answer: str
    explanation: str
    payload: dict


@dataclass(frozen=True, slots=True)
class ExamPaper:
    """Hasil pembacaan dokumen ujian."""

    items: list[ExamItem]
    solved: list[SolvedItem]

    @property
    def is_exam(self) -> bool:
        return len(self.items) >= 5


@dataclass(frozen=True, slots=True)
class VariantQuestion:
    """Soal baru yang disusun dari pola butir ujian."""

    question: str
    options: list[str]
    answer: str
    explanation: str
    source: str


@dataclass(frozen=True, slots=True)
class VariantData:
    """Bahan mentah satu variasi soal sebelum diacak."""

    question: str
    correct: str
    distractors: list[str]
    explanation: str
    essay_question: str
    essay_answer: str


def parse_exam_paper(text: str) -> ExamPaper:
    """Baca butir soal dan jawaban yang dapat diverifikasi dari dokumen."""
    if not text:
        return ExamPaper(items=[], solved=[])

    items = parse_exam_items(text)
    solved = [
        result
        for item in items
        if (result := solve_item(item)) is not None
    ]
    return ExamPaper(items=items, solved=solved)


def parse_exam_items(text: str) -> list[ExamItem]:
    """Pisahkan butir bernomor dan opsi A-D dari teks hasil ekstraksi."""
    items: list[ExamItem] = []
    number = 0
    stem_parts: list[str] = []
    options: list[tuple[str, str]] = []

    def flush() -> None:
        nonlocal number, stem_parts, options
        if number:
            stem = _clean(" ".join(stem_parts))
            finalized = _finalize_options(options)
            if len(stem) >= 12 and len(finalized) >= 3:
                items.append(ExamItem(number, stem, tuple(finalized)))
        number = 0
        stem_parts = []
        options = []

    for raw_line in text.splitlines():
        line = _clean(raw_line)
        if not line:
            continue

        start = ITEM_START.match(line)
        if start and _valid_item_start(start):
            flush()
            number = int(start.group(1))
            rest = start.group(2).strip()
            before, inline = _split_inline_option(rest)
            stem_parts = [before] if before else []
            options = [inline] if inline else []
            continue

        if not number:
            continue

        option = OPTION_START.match(line)
        if option:
            options.append((option.group(1), _clean(option.group(2))))
            continue

        if options:
            letter, existing = options[-1]
            if len(existing) <= 24:
                options[-1] = (letter, _clean(f"{existing} {line}"))
            else:
                stem_parts.append(line)
        else:
            stem_parts.append(line)

    flush()
    return items


def solve_item(item: ExamItem) -> SolvedItem | None:
    """Coba hitung jawaban butir soal dengan beberapa strategi."""
    for solver in (
        _solve_cube_root,
        _solve_fpb,
        _solve_kpk,
        _solve_mean,
        _solve_median,
        _solve_mode,
        _solve_arithmetic,
    ):
        solved = solver(item)
        if solved is not None:
            return solved
    return None


def build_variant(
    solved: SolvedItem,
    rng: random.Random,
    question_type: str = "pilihan_ganda",
) -> VariantQuestion | None:
    """Susun soal baru dari pola butir ujian yang sudah dihitung."""
    builder = _BUILDERS.get(solved.method)
    if builder is None:
        return None

    data = builder(solved, rng)
    if data is None:
        return None

    if question_type == "essay":
        return VariantQuestion(
            question=data.essay_question,
            options=[],
            answer=data.essay_answer,
            explanation=data.explanation,
            source=solved.item.stem,
        )

    return VariantQuestion(
        question=data.question,
        options=_mcq_options(data.correct, data.distractors, rng),
        answer=data.correct,
        explanation=data.explanation,
        source=solved.item.stem,
    )


def safe_eval(expression: str) -> float | None:
    """Hitung ekspresi aritmetika tanpa eval bebas."""
    try:
        tree = ast.parse(expression, mode="eval")
    except SyntaxError:
        return None

    def evaluate(node: ast.AST) -> float:
        if isinstance(node, ast.Expression):
            return evaluate(node.body)
        if isinstance(node, ast.Constant) and isinstance(node.value, (int, float)):
            return float(node.value)
        if isinstance(node, ast.UnaryOp) and isinstance(node.op, ast.USub):
            return -evaluate(node.operand)
        if isinstance(node, ast.UnaryOp) and isinstance(node.op, ast.UAdd):
            return evaluate(node.operand)
        if isinstance(node, ast.BinOp) and type(node.op) in SAFE_BINARY:
            left = evaluate(node.left)
            right = evaluate(node.right)
            if isinstance(node.op, ast.Div) and right == 0:
                raise ZeroDivisionError
            return SAFE_BINARY[type(node.op)](left, right)
        raise ValueError("operasi tidak didukung")

    try:
        return evaluate(tree)
    except (ValueError, ZeroDivisionError, TypeError):
        return None


def normalize_numbers(text: str) -> str:
    """Ubah format angka Indonesia agar dapat dihitung."""
    text = re.sub(r"(?<=\d)\.(?=\d{3}(?!\d))", "", text)
    return text.replace(",", ".")


def parse_number(raw: str) -> float | None:
    """Baca satu angka dengan pemisah ribuan/desimal gaya Indonesia."""
    match = NUMBER_TOKEN.search(raw.strip())
    if not match:
        return None

    token = match.group(0)
    if "," in token and "." in token:
        token = token.replace(".", "").replace(",", ".")
    elif "," in token:
        token = token.replace(",", ".")
    elif re.fullmatch(r"-?\d{1,3}(?:\.\d{3})+", token):
        token = token.replace(".", "")

    try:
        return float(token)
    except ValueError:
        return None


def format_number(value: float | int) -> str:
    """Tampilkan angka dengan pemisah ribuan dan desimal Indonesia."""
    if isinstance(value, float):
        if abs(value - round(value)) < 1e-9:
            value = int(round(value))
        else:
            text = f"{value:,.2f}".rstrip("0").rstrip(".")
            return text.replace(",", "_").replace(".", ",").replace("_", ".")

    return f"{int(value):,}".replace(",", ".")


def _solve_cube_root(item: ExamItem) -> SolvedItem | None:
    lowered = item.stem.lower()
    if (
        "∛" not in item.stem
        and "akar pangkat tiga" not in lowered
        and "akar tiga" not in lowered
    ):
        return None

    for raw in NUMBER_TOKEN.findall(item.stem):
        value = parse_number(raw)
        if value is None or value <= 0:
            continue
        root = round(value ** (1 / 3))
        if root <= 0 or root**3 != int(value):
            continue
        letter = _match_option(root, item.options)
        if letter is None:
            continue
        number = int(value)
        return SolvedItem(
            item=item,
            method="cube_root",
            answer=letter,
            explanation=(
                f"∛{format_number(number)} = {root} karena "
                f"{root} × {root} × {root} = {format_number(number)}."
            ),
            payload={"root": root},
        )

    return None


def _solve_fpb(item: ExamItem) -> SolvedItem | None:
    lowered = item.stem.lower()
    if "fpb" not in lowered and "faktor persekutuan terbesar" not in lowered:
        return None

    values = _number_list(item.stem, minimum=2)
    if len(values) < 2:
        return None

    result = values[0]
    for value in values[1:]:
        result = math.gcd(result, value)

    letter = _match_option(result, item.options)
    if letter is None:
        return None

    return SolvedItem(
        item=item,
        method="fpb",
        answer=letter,
        explanation=(
            f"FPB dari {_join_numbers(values)} adalah {result}."
        ),
        payload={"values": values},
    )


def _solve_kpk(item: ExamItem) -> SolvedItem | None:
    lowered = item.stem.lower()
    if "kpk" not in lowered and "kelipatan persekutuan terkecil" not in lowered:
        return None

    values = _number_list(item.stem, minimum=2)
    if len(values) < 2:
        return None

    result = values[0]
    for value in values[1:]:
        result = math.lcm(result, value)

    letter = _match_option(result, item.options)
    if letter is None:
        return None

    return SolvedItem(
        item=item,
        method="kpk",
        answer=letter,
        explanation=(
            f"KPK dari {_join_numbers(values)} adalah {result}."
        ),
        payload={"values": values},
    )


def _solve_mean(item: ExamItem) -> SolvedItem | None:
    if "rata-rata" not in item.stem.lower():
        return None

    values = _number_list(item.stem, minimum=3)
    if len(values) < 3:
        return None

    total = sum(values)
    mean = total / len(values)
    letter = _match_option(mean, item.options)
    if letter is None:
        return None

    return SolvedItem(
        item=item,
        method="mean",
        answer=letter,
        explanation=(
            f"Jumlah data = {format_number(total)}; banyak data = {len(values)}; "
            f"rata-rata = {format_number(total)} : {len(values)} = {format_number(mean)}."
        ),
        payload={"values": values},
    )


def _solve_median(item: ExamItem) -> SolvedItem | None:
    if "median" not in item.stem.lower():
        return None

    values = _number_list(item.stem, minimum=3)
    if len(values) < 3:
        return None

    ordered = sorted(values)
    middle = len(ordered) // 2
    median = (
        ordered[middle]
        if len(ordered) % 2 == 1
        else (ordered[middle - 1] + ordered[middle]) / 2
    )
    letter = _match_option(median, item.options)
    if letter is None:
        return None

    return SolvedItem(
        item=item,
        method="median",
        answer=letter,
        explanation=(
            f"Data diurutkan: {_join_numbers(ordered)}. "
            f"Median data tersebut adalah {format_number(median)}."
        ),
        payload={"values": values},
    )


def _solve_mode(item: ExamItem) -> SolvedItem | None:
    if "modus" not in item.stem.lower():
        return None

    values = _number_list(item.stem, minimum=3)
    if len(values) < 3:
        return None

    counts = Counter(values)
    mode, frequency = counts.most_common(1)[0]
    if frequency < 2:
        return None

    letter = _match_option(mode, item.options)
    if letter is None:
        return None

    return SolvedItem(
        item=item,
        method="mode",
        answer=letter,
        explanation=(
            f"Nilai {format_number(mode)} muncul paling sering, yaitu {frequency} kali."
        ),
        payload={"values": values},
    )


def _solve_arithmetic(item: ExamItem) -> SolvedItem | None:
    normalized = normalize_numbers(item.stem)
    normalized = re.sub(r"\(\s*(-?\d+(?:\.\d+)?)\s*\)", r"\1", normalized)
    normalized = re.sub(r"(?<=\d)\s*[xX]\s*(?=\d)", " * ", normalized)
    normalized = normalized.replace(":", "/").replace("÷", "/").replace("−", "-")
    has_result_cue = bool(
        re.search(r"\b(hasil|hitunglah|hitung|nilai)\b", item.stem.lower())
    )

    for match in EXPRESSION.finditer(normalized):
        expression = match.group(0)
        numbers, operators = _split_expression(expression)
        if len(numbers) < 2 or not operators:
            continue
        if len(operators) < 2 and not has_result_cue:
            continue

        value = safe_eval(expression)
        if value is None:
            continue

        letter = _match_option(value, item.options)
        if letter is None:
            continue

        display = _display_expression(numbers, operators)
        return SolvedItem(
            item=item,
            method="arithmetic",
            answer=letter,
            explanation=f"{display} = {format_number(value)}.",
            payload={"numbers": numbers, "operators": operators},
        )

    return None


def _split_expression(expression: str) -> tuple[list[float], list[str]]:
    tokens: list[str] = []
    index = 0
    length = len(expression)

    while index < length:
        char = expression[index]
        if char.isspace():
            index += 1
            continue

        if char in "+-*/()":
            if char in "+-" and _is_sign_position(tokens):
                start = index
                index += 1
                while index < length and expression[index].isspace():
                    index += 1
                digits_start = index
                while index < length and (
                    expression[index].isdigit() or expression[index] == "."
                ):
                    index += 1
                if digits_start == index:
                    tokens.append(char)
                else:
                    tokens.append(expression[start] + expression[digits_start:index])
                continue
            tokens.append(char)
            index += 1
            continue

        if char.isdigit() or char == ".":
            start = index
            while index < length and (
                expression[index].isdigit() or expression[index] == "."
            ):
                index += 1
            tokens.append(expression[start:index])
            continue

        index += 1

    if "(" in tokens or ")" in tokens:
        return [], []

    numbers: list[float] = []
    operators: list[str] = []

    for token in tokens:
        if token in OPERATORS:
            operators.append(token)
            continue
        try:
            value = float(token)
        except ValueError:
            return [], []
        numbers.append(int(value) if value.is_integer() else value)

    if len(operators) != len(numbers) - 1:
        return [], []
    return numbers, operators


def _is_sign_position(tokens: list[str]) -> bool:
    """Tanda +/- adalah tanda bilangan bila di awal atau setelah operator."""
    if not tokens:
        return True
    return tokens[-1] in OPERATORS or tokens[-1] == "("


def _match_option(value: float, options: tuple[tuple[str, str], ...]) -> str | None:
    for letter, text in options:
        parsed = parse_number(text)
        if parsed is None:
            continue
        if abs(parsed - value) <= max(1e-6, abs(value) * 1e-9):
            return letter
    return None


def _number_list(text: str, minimum: int = 2) -> list[int]:
    for match in NUMBER_LIST.finditer(text):
        values = [
            int(float(raw))
            for raw in re.findall(r"\d+(?:\.\d+)?", match.group(0))
        ]
        if len(values) >= minimum:
            return values
    return []


def _build_arithmetic(solved: SolvedItem, rng: random.Random) -> VariantData | None:
    numbers = list(solved.payload["numbers"])
    operators = list(solved.payload["operators"])

    for _ in range(80):
        updated = _perturb_numbers(numbers, operators, rng)
        expression = _compose_expression(updated, operators)
        value = safe_eval(expression)
        if value is None or value <= 0 or value > 1_000_000:
            continue
        if abs(value - round(value)) > 1e-9:
            continue

        value = int(round(value))
        display = _display_expression(updated, operators)
        correct = format_number(value)
        distractors = _arithmetic_distractors(updated, operators, value)
        if len(distractors) < 3:
            continue

        return VariantData(
            question=f"Hasil dari {display} adalah ....",
            correct=correct,
            distractors=distractors,
            explanation=f"{display} = {correct}.",
            essay_question=(
                f"Hitunglah {display}. Tuliskan langkah penyelesaianmu."
            ),
            essay_answer=(
                f"Hasilnya {correct}. Kerjakan perkalian atau pembagian lebih dahulu, "
                f"lalu penjumlahan atau pengurangan sehingga {display} = {correct}."
            ),
        )

    return None


def _build_mean(solved: SolvedItem, rng: random.Random) -> VariantData | None:
    for _ in range(60):
        count = rng.choice([5, 6, 7])
        target = rng.randint(20, 35)
        values = [
            rng.randint(max(8, target - 12), target + 12)
            for _ in range(count - 1)
        ]
        last = target * count - sum(values)
        if not (5 <= last <= 60):
            continue
        values.append(last)
        rng.shuffle(values)

        total = sum(values)
        correct = format_number(target)
        distractors = [
            format_number(candidate)
            for candidate in (target + 1, target - 1, target + 2, target - 2)
            if candidate > 0
        ]
        data = _join_numbers(values)

        return VariantData(
            question=f"Rata-rata dari data {data} adalah ....",
            correct=correct,
            distractors=distractors,
            explanation=(
                f"Rata-rata = jumlah data : banyak data = "
                f"{format_number(total)} : {count} = {correct}."
            ),
            essay_question=(
                f"Diketahui data {data}. Tentukan rata-rata data tersebut "
                "dan tuliskan langkah penyelesaiannya."
            ),
            essay_answer=(
                f"Jumlah data = {format_number(total)}. Banyak data = {count}. "
                f"Rata-rata = {format_number(total)} : {count} = {correct}."
            ),
        )

    return None


def _build_median(solved: SolvedItem, rng: random.Random) -> VariantData | None:
    count = rng.choice([7, 9])
    values = [rng.randint(3, 10) for _ in range(count)]
    ordered = sorted(values)
    median = ordered[count // 2]
    correct = format_number(median)
    distractors = [
        format_number(candidate)
        for candidate in (median + 1, median - 1, median + 2, median - 2)
        if candidate > 0
    ]
    data = _join_numbers(values)

    return VariantData(
        question=f"Median dari data {data} adalah ....",
        correct=correct,
        distractors=distractors,
        explanation=(
            f"Data diurutkan: {_join_numbers(ordered)}. "
            f"Nilai tengahnya adalah {correct}."
        ),
        essay_question=(
            f"Diketahui data {data}. Tentukan median data tersebut "
            "dan tuliskan langkah penyelesaiannya."
        ),
        essay_answer=(
            f"Urutkan data: {_join_numbers(ordered)}. Karena banyak data {count} "
            f"(ganjil), median adalah nilai tengah, yaitu {correct}."
        ),
    )


def _build_mode(solved: SolvedItem, rng: random.Random) -> VariantData | None:
    for _ in range(60):
        mode_value = rng.randint(4, 9)
        count = rng.choice([9, 11])
        values = [mode_value] * rng.randint(3, 5)
        while len(values) < count:
            values.append(rng.randint(3, 10))

        counts = Counter(values)
        ranking = counts.most_common()
        if len(ranking) > 1 and ranking[0][1] == ranking[1][1]:
            continue

        rng.shuffle(values)
        correct = format_number(mode_value)
        distractors = [
            format_number(candidate)
            for candidate in (mode_value + 1, mode_value - 1, mode_value + 2)
            if candidate > 0
        ]
        data = _join_numbers(values)

        return VariantData(
            question=f"Modus dari data {data} adalah ....",
            correct=correct,
            distractors=distractors,
            explanation=(
                f"Nilai {correct} muncul paling sering, yaitu "
                f"{counts[mode_value]} kali."
            ),
            essay_question=(
                f"Diketahui data {data}. Tentukan modus data tersebut "
                "dan jelaskan alasanmu."
            ),
            essay_answer=(
                f"Modus adalah nilai yang paling sering muncul. Nilai {correct} "
                f"muncul sebanyak {counts[mode_value]} kali, paling banyak di antara data lain."
            ),
        )

    return None


def _build_fpb(solved: SolvedItem, rng: random.Random) -> VariantData | None:
    for _ in range(60):
        factor = rng.randint(2, 9)
        multipliers = rng.sample([2, 3, 4, 5, 6, 7, 8], k=3)
        if math.gcd(math.gcd(multipliers[0], multipliers[1]), multipliers[2]) != 1:
            continue

        values = [factor * multiplier for multiplier in multipliers]
        result = math.gcd(math.gcd(values[0], values[1]), values[2])
        if result != factor:
            continue

        correct = format_number(result)
        distractors = [
            format_number(candidate)
            for candidate in (result * 2, result + 1, result - 1, result * 3)
            if candidate > 0
        ]
        data = _join_numbers(values)

        return VariantData(
            question=(
                f"Faktor Persekutuan Terbesar (FPB) dari {data} adalah ...."
            ),
            correct=correct,
            distractors=distractors,
            explanation=f"FPB dari {data} adalah {correct}.",
            essay_question=(
                f"Tentukan Faktor Persekutuan Terbesar (FPB) dari {data} "
                "dan tuliskan langkah penyelesaiannya."
            ),
            essay_answer=(
                f"Faktor persekutuan terbesar dari {data} adalah {correct}, "
                f"karena {correct} membagi habis ketiga bilangan tersebut dan "
                "tidak ada faktor persekutuan yang lebih besar."
            ),
        )

    return None


def _build_kpk(solved: SolvedItem, rng: random.Random) -> VariantData | None:
    for _ in range(40):
        values = rng.sample(range(4, 13), k=3)
        result = math.lcm(math.lcm(values[0], values[1]), values[2])
        if result > 1000:
            continue

        correct = format_number(result)
        distractors = [
            format_number(candidate)
            for candidate in (result * 2, result + values[0], result - values[1], result + 1)
            if candidate > 0
        ]
        data = _join_numbers(values)

        return VariantData(
            question=f"Kelipatan Persekutuan Terkecil (KPK) dari {data} adalah ....",
            correct=correct,
            distractors=distractors,
            explanation=f"KPK dari {data} adalah {correct}.",
            essay_question=(
                f"Tentukan Kelipatan Persekutuan Terkecil (KPK) dari {data} "
                "dan tuliskan langkah penyelesaiannya."
            ),
            essay_answer=(
                f"Kelipatan persekutuan terkecil dari {data} adalah {correct}."
            ),
        )

    return None


def _build_cube_root(solved: SolvedItem, rng: random.Random) -> VariantData | None:
    root = rng.randint(11, 30)
    value = root**3
    correct = format_number(root)
    display = format_number(value)
    distractors = [
        format_number(candidate)
        for candidate in (root + 1, root - 1, root + 2, root - 2)
        if candidate > 0
    ]

    return VariantData(
        question=f"Hasil dari ∛{display} adalah ....",
        correct=correct,
        distractors=distractors,
        explanation=(
            f"∛{display} = {correct} karena {correct} × {correct} × {correct} "
            f"= {display}."
        ),
        essay_question=(
            f"Hitunglah ∛{display} dan jelaskan cara kamu memperoleh hasilnya."
        ),
        essay_answer=(
            f"∛{display} = {correct}, karena {correct} × {correct} × {correct} = {display}."
        ),
    )


_BUILDERS = {
    "arithmetic": _build_arithmetic,
    "mean": _build_mean,
    "median": _build_median,
    "mode": _build_mode,
    "fpb": _build_fpb,
    "kpk": _build_kpk,
    "cube_root": _build_cube_root,
}


def _perturb_numbers(
    numbers: list[float],
    operators: list[str],
    rng: random.Random,
) -> list[float]:
    updated: list[float] = []
    for index, value in enumerate(numbers):
        previous = operators[index - 1] if index > 0 else None
        if previous == "/":
            updated.append(rng.choice([2, 3, 4, 5, 6, 8, 9]))
        else:
            updated.append(_perturb_value(value, rng))

    for index, operator in enumerate(operators):
        if operator != "/" or index + 1 >= len(updated):
            continue
        divisor = updated[index + 1]
        if divisor == 0:
            divisor = 2
            updated[index + 1] = 2
        updated[index] = divisor * rng.randint(2, 20)

    return updated


def _perturb_value(value: float, rng: random.Random) -> int:
    number = int(round(value))
    if number >= 1000:
        step = rng.choice([100, 200, 500])
    elif number >= 100:
        step = rng.choice([10, 20, 50])
    elif number >= 20:
        step = rng.choice([2, 5, 10])
    elif number >= 5:
        step = rng.choice([1, 2])
    else:
        step = 1

    delta = step * rng.choice([-2, -1, 1, 2])
    return max(1, number + delta)


def _compose_expression(numbers: list[float], operators: list[str]) -> str:
    parts = [str(numbers[0])]
    for operator, value in zip(operators, numbers[1:]):
        parts.append(operator)
        parts.append(str(value))
    return " ".join(parts)


def _display_expression(numbers: list[float], operators: list[str]) -> str:
    parts = [format_number(numbers[0])]
    for operator, value in zip(operators, numbers[1:]):
        parts.append(DISPLAY_OPERATORS.get(operator, operator))
        parts.append(format_number(value))
    return " ".join(parts)


def _arithmetic_distractors(
    numbers: list[float],
    operators: list[str],
    correct: int,
) -> list[str]:
    candidates: list[float] = []
    left_to_right = _evaluate_left_to_right(numbers, operators)
    if left_to_right is not None:
        candidates.append(left_to_right)
    candidates.extend([correct + 10, correct - 10, correct * 2, correct + 1, correct - 1])

    result: list[str] = []
    for value in candidates:
        if value <= 0:
            continue
        # Soal hitung pada dokumen memakai bilangan bulat; pengecoh desimal
        # seperti 6,33 terlihat janggal untuk siswa SD.
        if abs(value - round(value)) > 1e-9:
            continue
        text = format_number(value)
        if text == format_number(correct) or text in result:
            continue
        result.append(text)
        if len(result) >= 3:
            break
    return result


def _evaluate_left_to_right(
    numbers: list[float],
    operators: list[str],
) -> float | None:
    value = numbers[0]
    for operator, operand in zip(operators, numbers[1:]):
        if operator == "+":
            value += operand
        elif operator == "-":
            value -= operand
        elif operator == "*":
            value *= operand
        else:
            if operand == 0:
                return None
            value /= operand
    return value


def _mcq_options(
    correct: str,
    distractors: list[str],
    rng: random.Random,
) -> list[str]:
    options = [correct]
    for candidate in distractors:
        if candidate and candidate != correct and candidate not in options:
            options.append(candidate)
        if len(options) >= 4:
            break

    while len(options) < 4:
        options.append(f"Pilihan lain {len(options)}")

    rng.shuffle(options)
    return options


def _valid_item_start(match: re.Match[str]) -> bool:
    number = int(match.group(1))
    rest = match.group(2).strip()
    if not 1 <= number <= 60:
        return False
    if len(rest) < 3:
        return False
    # Baris seperti "2.500" adalah angka, bukan awal butir soal.
    if re.fullmatch(r"[\d.,\s]+", rest):
        return False
    return True


def _split_inline_option(text: str) -> tuple[str, tuple[str, str] | None]:
    match = INLINE_OPTION.search(text)
    if not match:
        return text, None
    before = text[: match.start()].strip()
    return before, (match.group(1), _clean(match.group(2)))


def _finalize_options(
    options: list[tuple[str, str]],
) -> list[tuple[str, str]]:
    seen: set[str] = set()
    result: list[tuple[str, str]] = []
    for letter, text in options:
        if letter in seen or not text:
            continue
        seen.add(letter)
        result.append((letter, text))

    if len(result) < 3:
        return []

    letters = [letter for letter, _text in result]
    if letters != sorted(letters):
        return []
    return result


def _join_numbers(values: list[int] | list[float]) -> str:
    parts = [format_number(value) for value in values]
    if len(parts) <= 1:
        return "".join(parts)
    return ", ".join(parts[:-1]) + " dan " + parts[-1]


def _clean(text: str) -> str:
    return re.sub(r"\s+", " ", text).strip()
