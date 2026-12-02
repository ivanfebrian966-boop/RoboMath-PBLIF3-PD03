"""Fakta bilangan dari dokumen: lambang, cara baca, dan nilai tempat.

Modul ini hanya memakai aturan bahasa Indonesia dan pola teks dokumen, tanpa
model bahasa atau layanan eksternal. Tujuannya agar soal yang dibuat benar-benar
mengacu pada contoh bilangan yang tertulis di materi.
"""

from __future__ import annotations

import re
from dataclasses import dataclass

ONES_WORDS = (
    "nol",
    "satu",
    "dua",
    "tiga",
    "empat",
    "lima",
    "enam",
    "tujuh",
    "delapan",
    "sembilan",
)
UNITS = {word: value for value, word in enumerate(ONES_WORDS)}
SPECIAL = {
    "sepuluh": 10,
    "sebelas": 11,
    "seratus": 100,
    "seribu": 1000,
}
PLACES = {
    "puluh": 10,
    "ratus": 100,
    "ribu": 1000,
    "juta": 1_000_000,
}
NUMBER_WORDS = set(UNITS) | set(SPECIAL) | set(PLACES)
WORD_PATTERN = re.compile(r"[a-z]+")
NUMBER_TOKEN = r"\d{1,3}(?:\.\d{3})+|\d{1,6}"
PLACE_ORDER = ("ratusan", "puluhan", "satuan")


@dataclass(frozen=True, slots=True)
class NumberFact:
    """Satu pasangan lambang bilangan dan cara membacanya dari dokumen."""

    number: int
    name: str
    source: str


def number_to_words(number: int) -> str:
    """Ubah bilangan bulat positif menjadi cara baca bahasa Indonesia."""
    if number < 0 or number > 999_999_999:
        return ""

    if number < 10:
        return ONES_WORDS[number]
    if number == 10:
        return "sepuluh"
    if number == 11:
        return "sebelas"
    if number < 20:
        return f"{number_to_words(number - 10)} belas"
    if number < 100:
        tens, rest = divmod(number, 10)
        return f"{number_to_words(tens)} puluh" + (
            f" {number_to_words(rest)}" if rest else ""
        )
    if number < 200:
        return "seratus" + (f" {number_to_words(number - 100)}" if number > 100 else "")
    if number < 1000:
        hundreds, rest = divmod(number, 100)
        return f"{number_to_words(hundreds)} ratus" + (
            f" {number_to_words(rest)}" if rest else ""
        )
    if number < 2000:
        return "seribu" + (f" {number_to_words(number - 1000)}" if number > 1000 else "")
    if number < 1_000_000:
        thousands, rest = divmod(number, 1000)
        return f"{number_to_words(thousands)} ribu" + (
            f" {number_to_words(rest)}" if rest else ""
        )
    millions, rest = divmod(number, 1_000_000)
    return f"{number_to_words(millions)} juta" + (
        f" {number_to_words(rest)}" if rest else ""
    )


def parse_number_words(phrase: str) -> int | None:
    """Baca frasa bilangan Indonesia menjadi angka, atau None jika tidak valid."""
    words = [word for word in WORD_PATTERN.findall(phrase.lower()) if word in NUMBER_WORDS]
    if not words:
        return None

    total = 0
    index = 0
    while index < len(words):
        word = words[index]

        if word in SPECIAL:
            total += SPECIAL[word]
            index += 1
            continue

        if word in UNITS:
            value = UNITS[word]
            index += 1
            if index < len(words):
                follower = words[index]
                if follower == "belas":
                    value += 10
                    index += 1
                elif follower in PLACES:
                    value *= PLACES[follower]
                    index += 1
            total += value
            continue

        # Kata tempat tanpa angka di depannya, mis. "seratus ribu".
        if word == "ribu":
            total *= 1000
            index += 1
            continue
        if word == "juta":
            total *= 1_000_000
            index += 1
            continue

        return None

    if total < 0 or total > 1_000_000:
        return None
    return total


def place_values(number: int) -> dict[str, int]:
    """Kembalikan nilai angka pada tempat ratusan, puluhan, dan satuan."""
    return {
        "ratusan": (number // 100) % 10,
        "puluhan": (number // 10) % 10,
        "satuan": number % 10,
    }


def leading_number_phrase(text: str) -> str:
    """Ambil frasa bilangan di awal teks, mis. 'tujuh ratus tiga' dari satu kalimat."""
    words = WORD_PATTERN.findall(text.lower())
    collected: list[str] = []
    for word in words:
        if word in NUMBER_WORDS:
            collected.append(word)
        elif collected:
            break
        else:
            return ""

    if len(collected) < 2 and not (collected and collected[0] in SPECIAL):
        return ""
    return " ".join(collected)


def trailing_number_phrase(text: str) -> str:
    """Ambil frasa bilangan di akhir teks, mis. sebelum kata 'ditulis'."""
    words = WORD_PATTERN.findall(text.lower())
    collected: list[str] = []
    for word in reversed(words):
        if word in NUMBER_WORDS:
            collected.insert(0, word)
        elif collected:
            break
        else:
            return ""

    if len(collected) < 2 and not (collected and collected[0] in SPECIAL):
        return ""
    return " ".join(collected)


def extract_number_facts(text: str) -> list[NumberFact]:
    """Kumpulkan contoh bilangan yang ditulis beserta cara membacanya."""
    facts: dict[int, NumberFact] = {}

    def add(number: int | None, name: str, source: str) -> None:
        if number is None or number <= 0:
            return
        if parse_number_words(name) != number:
            return
        canonical = number_to_words(number)
        chosen = canonical or name
        facts.setdefault(
            number,
            NumberFact(number=number, name=chosen, source=source.strip()),
        )

    # Pola eksplisit: "703 dibaca tujuh ratus tiga".
    for match in re.finditer(
        rf"(?P<num>{NUMBER_TOKEN})\s+dibaca\s+(?P<name>[A-Za-z ]{{3,80}})",
        text,
    ):
        number = int(match.group("num").replace(".", ""))
        add(number, leading_number_phrase(match.group("name")), match.group(0))

    # Pola eksplisit: "Lima ratus tujuh puluh dua ditulis 572".
    for match in re.finditer(
        rf"(?P<name>[A-Za-z ]{{5,90}}?)\s+ditulis(?:kan)?\s+(?P<num>{NUMBER_TOKEN})",
        text,
    ):
        number = int(match.group("num").replace(".", ""))
        add(number, trailing_number_phrase(match.group("name")), match.group(0))

    # Pola tabel nilai tempat: "Ratusan Puluhan Satuan" lalu "7 0 3" lalu namanya.
    table_pattern = re.compile(
        r"Ratusan\s+Puluhan\s+Satuan\s+"
        r"(?P<h>[1-9])\s+(?P<t>\d)\s+(?P<u>\d)\s+"
        r"(?P<name>[A-Za-z ]{3,80})"
    )
    for match in table_pattern.finditer(text):
        number = (
            int(match.group("h")) * 100
            + int(match.group("t")) * 10
            + int(match.group("u"))
        )
        add(number, leading_number_phrase(match.group("name")), match.group(0))

    # Pola "Bilangan 703" yang diikuti tabel dan cara baca pada baris berikutnya.
    lines = [line.strip() for line in text.splitlines() if line.strip()]
    for index, line in enumerate(lines):
        match = re.search(rf"Bilangan\s+({NUMBER_TOKEN})", line)
        if not match:
            continue
        number = int(match.group(1).replace(".", ""))
        for following in lines[index + 1 : index + 5]:
            if parse_number_words(leading_number_phrase(following)) == number:
                add(number, leading_number_phrase(following), f"{line} {following}")
                break

    # Pola longgar untuk OCR: frasa bilangan dan lambangnya berdekatan.
    # Hanya dipakai jika bilangan tersebut belum ditemukan dari pola eksplisit.
    word_alternation = "|".join(
        sorted((re.escape(word) for word in NUMBER_WORDS), key=len, reverse=True)
    )
    phrase_pattern = re.compile(
        rf"\b(?:{word_alternation})(?:\s+(?:{word_alternation}))+\b",
        re.IGNORECASE,
    )
    for row, line in enumerate(lines):
        for match in phrase_pattern.finditer(line):
            number = parse_number_words(match.group(0))
            if number is None or number < 100 or number > 999 or number in facts:
                continue
            if "ratus" not in match.group(0).lower() and "puluh" not in match.group(0).lower():
                continue
            window = lines[max(0, row - 2) : row + 3]
            for candidate_line in window:
                for token in re.findall(NUMBER_TOKEN, candidate_line):
                    if int(token.replace(".", "")) == number:
                        add(number, match.group(0), candidate_line)
                        break
                if number in facts:
                    break

    return list(facts.values())
