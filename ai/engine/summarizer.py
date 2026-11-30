"""Peringkasan ekstraktif berbasis frekuensi istilah dan isyarat materi."""

from __future__ import annotations

import math
import re
from collections import Counter
from dataclasses import dataclass

STOPWORDS = frozenset(
    """
    yang dan atau dengan dari pada untuk adalah adalah yaitu merupakan disebut
    disebutkan jika maka seperti dalam tentang ini itu tersebut mereka kita anda
    saya dia nya ke di oleh sebagai antara setelah sebelum ketika karena agar
    sehingga dapat boleh akan sudah tidak bukan lebih kurang sama saja juga
    yang mana caranya untuknya diperoleh yaitu yakni artinya contoh misalkan
    berikut ini berikut itu berikutlah apakah bagaimana berapakah mengapa
    where when what which with from into that this these those for are was were
    the and or of to in on at as by is be it its their our your has have had
    """.split()
)

CUE_WORDS = (
    "adalah",
    "yaitu",
    "merupakan",
    "disebut",
    "dinyatakan",
    "rumus",
    "definisi",
    "contoh",
    "misalkan",
    "jika",
    "maka",
    "artinya",
)
MATH_PATTERN = re.compile(r"\d|[+\-×÷=]")
SENTENCE_SPLIT = re.compile(r"(?<=[.!?])\s+|\n+")
TOKEN_PATTERN = re.compile(r"[a-z0-9]+")
BULLET_PATTERN = re.compile(r"^\s*(?:[-•*\u2013\u2014]|\d+[.)])\s*")
URL_PATTERN = re.compile(r"(?:https?://|www\.)\S+", re.IGNORECASE)
NON_CONCEPT_TOKENS = frozenset({"www", "http", "https", "com", "org", "net", "edu", "pdf", "html", "php"})


@dataclass(frozen=True, slots=True)
class Summary:
    sentences: list[str]
    key_concepts: list[str]
    statistics: dict[str, int]


def summarize(text: str, sentence_count: int = 8) -> Summary:
    """Memilih kalimat penting tanpa mengubah kalimat asli dokumen."""
    sentences = split_sentences(text)
    if not sentences:
        return Summary(sentences=[], key_concepts=[], statistics={"sentence_count": 0})

    term_frequencies = Counter(
        token
        for sentence in sentences
        for token in content_tokens(sentence)
    )

    scored: list[tuple[float, int, str]] = []
    for index, sentence in enumerate(sentences):
        tokens = content_tokens(sentence)
        has_equation = "=" in sentence and bool(MATH_PATTERN.search(sentence))
        if len(tokens) < 2 and not has_equation:
            continue

        score = sum(term_frequencies[token] for token in tokens) / math.sqrt(len(tokens))
        if has_equation:
            score += 5.0
        elif MATH_PATTERN.search(sentence):
            score += 1.5
        if any(cue in sentence.lower() for cue in CUE_WORDS):
            score += 1.5
        if index < max(1, int(len(sentences) * 0.15)):
            score += 1.0
        if len(tokens) > 60:
            score *= 0.6
        scored.append((score, index, sentence))

    chosen: list[tuple[int, str]] = []
    seen: set[str] = set()
    for _score, index, sentence in sorted(scored, key=lambda item: (-item[0], item[1])):
        fingerprint = re.sub(r"\W+", " ", sentence.lower()).strip()
        if fingerprint in seen:
            continue
        seen.add(fingerprint)
        chosen.append((index, sentence))
        if len(chosen) >= sentence_count:
            break

    summary_sentences = [sentence for _index, sentence in sorted(chosen)]

    return Summary(
        sentences=summary_sentences,
        key_concepts=extract_key_concepts(sentences),
        statistics={
            "sentence_count": len(sentences),
            "selected_sentence_count": len(summary_sentences),
            "word_count": len(TOKEN_PATTERN.findall(text.lower())),
        },
    )


def split_sentences(text: str) -> list[str]:
    """Memecah teks menjadi kalimat dan membersihkan penanda daftar serta URL."""
    cleaned = URL_PATTERN.sub("", text)
    lines = [line.strip() for line in cleaned.splitlines() if line.strip()]
    if len(lines) >= 10:
        single_word_lines = sum(1 for line in lines if len(line.split()) <= 2)
        if (single_word_lines / len(lines)) > 0.60:
            cleaned = " ".join(lines)

    result: list[str] = []
    for chunk in SENTENCE_SPLIT.split(cleaned):
        sentence = BULLET_PATTERN.sub("", chunk).strip()
        sentence = re.sub(r"\s+", " ", sentence)
        if len(sentence) < 20 and not (
            any(char.isdigit() for char in sentence) and MATH_PATTERN.search(sentence)
        ):
            continue
        result.append(sentence)
    return result


def content_tokens(text: str) -> list[str]:
    """Token bermakna yang dipakai untuk penilaian dan pencocokan materi."""
    return [
        token
        for token in TOKEN_PATTERN.findall(text.lower())
        if len(token) >= 3 and token not in STOPWORDS
    ]


def extract_key_concepts(sentences: list[str], limit: int = 8) -> list[str]:
    """Mengambil istilah tunggal dan pasangan istilah yang paling sering muncul."""
    counts: Counter[str] = Counter()
    bigrams: Counter[str] = Counter()

    for sentence in sentences:
        tokens = [
            token
            for token in TOKEN_PATTERN.findall(sentence.lower())
            if token not in STOPWORDS
        ]
        words = [
            token
            for token in tokens
            if len(token) >= 3 and not token.isdigit() and token not in NON_CONCEPT_TOKENS
        ]
        counts.update(words)
        bigrams.update(
            f"{words[index]} {words[index + 1]}"
            for index in range(len(words) - 1)
        )

    concepts = [
        phrase
        for phrase, count in bigrams.most_common()
        if count >= 2 and phrase not in counts
    ]
    concepts.extend(word for word, _count in counts.most_common())

    unique: list[str] = []
    seen: set[str] = set()
    for phrase in concepts:
        if phrase in seen:
            continue
        seen.add(phrase)
        unique.append(phrase)
        if len(unique) >= limit:
            break
    return unique


def find_source_sentence(concept: str, sentences: list[str], fallback: str = "") -> str:
    """Mencari kalimat ringkasan yang paling relevan dengan suatu istilah."""
    needles = {token for token in content_tokens(concept)}
    if not needles:
        return fallback or (sentences[0] if sentences else "")

    best: str | None = None
    best_overlap = 0
    for sentence in sentences:
        overlap = len(needles & set(content_tokens(sentence)))
        if overlap > best_overlap:
            best, best_overlap = sentence, overlap

    return best or fallback or (sentences[0] if sentences else "")
