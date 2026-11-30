"""Mendeteksi fakta aritmetika yang benar-benar tertulis pada materi."""

from __future__ import annotations

import re
from dataclasses import dataclass
from decimal import Decimal, InvalidOperation

NUMBER = r"[-+]?\d+(?:[.,]\d+)?"
EQUATION = re.compile(rf"({NUMBER})\s*([+\-×xX*÷:/])\s*({NUMBER})\s*=\s*({NUMBER})")
OPERATORS = {
    "+": lambda left, right: left + right,
    "-": lambda left, right: left - right,
    "×": lambda left, right: left * right,
    "x": lambda left, right: left * right,
    "*": lambda left, right: left * right,
    "÷": lambda left, right: left / right,
    ":": lambda left, right: left / right,
    "/": lambda left, right: left / right,
}
DISPLAY_OPERATORS = {"x": "×", "*": "×", ":": "÷", "/": "÷"}


class ArithmeticExtractionError(ValueError):
    """Fakta aritmetika tidak dapat dihitung dengan aman."""


@dataclass(frozen=True, slots=True)
class ArithmeticFact:
    expression: str
    operator: str
    left: int | float
    right: int | float
    result: int | float
    source: str


def extract_arithmetic_facts(text: str, limit: int = 12) -> list[ArithmeticFact]:
    """Mengambil persamaan dari dokumen dan memverifikasi hasilnya."""
    facts: list[ArithmeticFact] = []
    seen: set[tuple[str, int | float, int | float]] = set()

    for line in text.splitlines():
        for match in EQUATION.finditer(line):
            raw_left, raw_operator, raw_right, raw_result = match.groups()
            operator = DISPLAY_OPERATORS.get(raw_operator, raw_operator)

            try:
                left = _to_number(raw_left)
                right = _to_number(raw_right)
                stated = _to_number(raw_result)
                calculated = OPERATORS[raw_operator](left, right)
            except (InvalidOperation, KeyError, ZeroDivisionError, ValueError):
                continue

            if abs(Decimal(str(calculated)) - Decimal(str(stated))) > Decimal("0.001"):
                continue
            if max(abs(left), abs(right)) > 1_000_000:
                continue

            key = (operator, left, right)
            if key in seen:
                continue
            seen.add(key)

            expression = f"{_format(left)} {operator} {_format(right)} = {_format(stated)}"
            facts.append(
                ArithmeticFact(
                    expression=expression,
                    operator=operator,
                    left=left,
                    right=right,
                    result=_format_number(calculated),
                    source=line.strip()[:240],
                )
            )
            if len(facts) >= limit:
                return facts

    return facts


def _to_number(value: str) -> int | float:
    decimal_value = Decimal(value.replace(",", "."))
    if decimal_value == decimal_value.to_integral_value():
        return int(decimal_value)
    return float(decimal_value)


def _format_number(value: int | float) -> int | float:
    if isinstance(value, float) and value.is_integer():
        return int(value)
    return round(value, 2)


def _format(value: int | float) -> str:
    return f"{value:g}"
