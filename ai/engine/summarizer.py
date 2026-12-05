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
    "ialah",
    "yaitu",
    "yakni",
    "merupakan",
    "disebut",
    "dinamakan",
    "dinyatakan",
    "maksudnya",
    "sama artinya",
    "rumus",
    "definisi",
    "contoh",
    "misalkan",
    "jika",
    "maka",
    "artinya",
)
EXERCISE_STARTERS = (
    "tentukan",
    "bacalah",
    "susunlah",
    "hitunglah",
    "kerjakan",
    "jawablah",
    "sebutkan",
    "berilah",
    "lengkapi",
    "pasangkan",
    "carilah",
    "buatlah",
    "urutkan",
    "tulislah",
    "tuliskan",
    "pilihlah",
)
MATH_PATTERN = re.compile(r"\d|[+\-×÷=]")
LEAD_IN_PATTERN = re.compile(
    r"\b(?:sebagai berikut|di bawah ini|pada gambar|jika digambarkan|"
    r"perhatikan (?:gambar|tabel|diagram)|tampak seperti)\b",
    re.IGNORECASE,
)
SENTENCE_SPLIT = re.compile(r"(?<=[.!?])\s+|\n+")
TOKEN_PATTERN = re.compile(r"[a-z0-9]+")
BULLET_PATTERN = re.compile(r"^\s*(?:[-•*\u2013\u2014]|\d+[.)])\s*")
URL_PATTERN = re.compile(r"(?:https?://|www\.)\S+", re.IGNORECASE)
NON_CONCEPT_TOKENS = frozenset({"www", "http", "https", "com", "org", "net", "edu", "pdf", "html", "php"})
FURNITURE_PATTERNS = (
    re.compile(r"^bab\s+\d+", re.IGNORECASE),
    re.compile(r"^matematika\s+untuk\s+sd", re.IGNORECASE),
    re.compile(r"^\d+\s+matematika\s+untuk\s+sd", re.IGNORECASE),
    re.compile(
        r"^(?:\d+\s+)?cepat\s+cerdas\s+belajar\s+matematika",
        re.IGNORECASE,
    ),
    re.compile(
        r"^(?:ratusan|puluhan|satuan|ribuan)(?:\s+(?:ratusan|puluhan|satuan|ribuan))+$",
        re.IGNORECASE,
    ),
)
ACTIVITY_HEADING = re.compile(
    r"^(?:ayo|aktivitas|kegiatan|uji|latihan|evaluasi|asesmen|proyek)\b",
    re.IGNORECASE,
)

# Istilah matematika SD yang layak dijadikan konsep kunci. Dibandingkan sebagai
# frasa utuh agar hasilnya tidak menjadi potongan tabel seperti "puluhan satuan".
MATH_CONCEPT_TERMS = (
    "nilai tempat",
    "bilangan cacah",
    "bilangan bulat",
    "bilangan prima",
    "bilangan asli",
    "lambang bilangan",
    "garis bilangan",
    "pola bilangan",
    "barisan bilangan",
    "operasi hitung",
    "hitung campuran",
    "soal cerita",
    "kalimat matematika",
    "penjumlahan",
    "pengurangan",
    "perkalian",
    "pembagian",
    "pecahan",
    "pembilang",
    "penyebut",
    "desimal",
    "persen",
    "kpk",
    "fpb",
    "kelipatan",
    "faktor",
    "faktorisasi prima",
    "bangun datar",
    "bangun ruang",
    "segitiga",
    "persegi panjang",
    "persegi",
    "lingkaran",
    "trapesium",
    "jajar genjang",
    "belah ketupat",
    "layang-layang",
    "kubus",
    "balok",
    "tabung",
    "kerucut",
    "prisma",
    "limas",
    "bola",
    "sisi",
    "rusuk",
    "titik sudut",
    "sudut",
    "keliling",
    "luas",
    "volume",
    "luas permukaan",
    "jaring-jaring",
    "simetri lipat",
    "simetri putar",
    "satuan panjang",
    "satuan berat",
    "satuan waktu",
    "pengukuran",
    "panjang",
    "berat",
    "waktu",
    "jam",
    "menit",
    "kilogram",
    "gram",
    "meter",
    "sentimeter",
    "milimeter",
    "rupiah",
    "uang",
    "tabel",
    "diagram batang",
    "diagram garis",
    "diagram gambar",
    "piktogram",
    "turus",
    "data",
    "rata-rata",
    "median",
    "modus",
    "peluang",
    "rasio",
    "perbandingan",
    "skala",
    "koordinat",
    "ratusan",
    "puluhan",
    "satuan",
    "ribuan",
    "membaca bilangan",
    "menulis bilangan",
    "membandingkan bilangan",
    "mengurutkan bilangan",
    "menghitung",
    "berhitung",
)


@dataclass(frozen=True, slots=True)
class Summary:
    sentences: list[str]
    key_concepts: list[str]
    statistics: dict[str, int]


def garbled_token_ratio(text: str) -> float:
    """Perkiraan proporsi token hasil OCR yang tidak menyerupai kata."""
    tokens = TOKEN_PATTERN.findall(text.lower())
    if not tokens:
        return 0.0

    suspicious = 0
    for token in tokens:
        if token.isdigit():
            continue
        if len(token) <= 2:
            suspicious += 1
        elif not re.search(r"[aeiou]", token):
            suspicious += 1
        elif len(set(token)) <= 2:
            suspicious += 1

    return suspicious / len(tokens)


def is_heading_like(sentence: str) -> bool:
    """Deteksi judul bagian, label tabel, dan teks halaman yang bukan kalimat materi."""
    stripped = sentence.strip()
    if not stripped:
        return True
    if any(pattern.search(stripped) for pattern in FURNITURE_PATTERNS):
        return True

    words = stripped.split()
    if len(words) <= 2:
        return True
    if len(words) <= 6 and ACTIVITY_HEADING.match(stripped):
        return True
    if (
        len(words) <= 8
        and stripped[0].isupper()
        and not stripped.endswith((".", "!", "?", ";", ":"))
        and not MATH_PATTERN.search(stripped)
    ):
        return True
    return False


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
        if is_heading_like(sentence):
            continue
        tokens = content_tokens(sentence)
        has_equation = "=" in sentence and bool(MATH_PATTERN.search(sentence))
        if len(tokens) < 2 and not has_equation:
            continue
        # Kalimat utuh lebih layak menjadi ringkasan daripada judul/potongan tabel.
        if len(tokens) < 4 and not has_equation:
            continue

        if tokens:
            score = sum(term_frequencies[token] for token in tokens) / math.sqrt(len(tokens))
        else:
            score = 0.0
        if has_equation:
            score += 3.5
        elif MATH_PATTERN.search(sentence):
            score += 1.5
        if any(cue in sentence.lower() for cue in CUE_WORDS):
            score += 2.5
        if LEAD_IN_PATTERN.search(sentence):
            score *= 0.5
        if index < max(1, int(len(sentences) * 0.15)):
            score += 1.0
        if len(tokens) > 60:
            score *= 0.6
        if sentence.rstrip()[-1] not in ".!?;:" and not has_equation:
            score *= 0.55
        # Kalimat yang berakhir dengan titik dua biasanya hanya pengantar daftar.
        if sentence.rstrip().endswith(":"):
            score *= 0.6
        if sentence.lstrip().lower().startswith(EXERCISE_STARTERS):
            score -= 3.0
        if sentence.rstrip().endswith("?"):
            score -= 1.5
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
        if is_heading_like(sentence):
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
    """Mengambil istilah matematika dan pasangan istilah yang paling sering muncul."""
    counts: Counter[str] = Counter()
    bigrams: Counter[str] = Counter()
    lowered_sentences = [sentence.lower() for sentence in sentences]
    term_hits: Counter[str] = Counter()

    for sentence, lowered in zip(sentences, lowered_sentences):
        tokens = [
            token
            for token in TOKEN_PATTERN.findall(lowered)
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

    for term in MATH_CONCEPT_TERMS:
        pattern = re.compile(rf"(?<!\w){re.escape(term)}(?!\w)", re.IGNORECASE)
        hits = sum(len(pattern.findall(sentence)) for sentence in lowered_sentences)
        if hits:
            term_hits[term] = hits

    concepts: list[str] = [
        phrase for phrase, _count in term_hits.most_common()
    ]

    concepts.extend(
        phrase
        for phrase, count in bigrams.most_common()
        if count >= 2 and phrase not in counts and phrase not in concepts
    )
    concepts.extend(
        word for word, _count in counts.most_common() if word not in concepts
    )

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
    """Mencari kalimat penjelas yang paling relevan dengan suatu istilah."""
    needles = {token for token in content_tokens(concept)}
    if not needles:
        return fallback or (sentences[0] if sentences else "")

    concept_lower = concept.lower().strip()
    definition_verbs = (
        r"(?:adalah|ialah|merupakan|yaitu|yakni|disebut|dinamakan|"
        r"sama\s+artinya(?:\s+dengan)?|artinya)"
    )
    definition_pattern = re.compile(
        rf"^(?:definisi\s+)?{re.escape(concept_lower)}\s+{definition_verbs}\b",
        re.IGNORECASE,
    )

    best: str | None = None
    best_score = float("-inf")
    for sentence in sentences:
        if is_heading_like(sentence):
            continue
        tokens = content_tokens(sentence)
        overlap = len(needles & set(tokens))
        if overlap == 0:
            continue

        lowered = sentence.lower()
        score = overlap * 5.0
        if definition_pattern.match(lowered):
            score += 8.0
        elif lowered.startswith(concept_lower):
            score += 3.0
        elif concept_lower in lowered[:60]:
            score += 1.5
        if sentence.rstrip().endswith(("?", "!")):
            score -= 4.0
        if sentence.lstrip().startswith(("=", "+", "-", "×", "÷")):
            score -= 3.0
        if tokens and all(token.isdigit() for token in tokens):
            score -= 3.0
        if any(cue in lowered for cue in CUE_WORDS):
            score += 2.0
        if LEAD_IN_PATTERN.search(sentence):
            score -= 4.0
        if garbled_token_ratio(sentence) > 0.5:
            score -= 8.0
        if sentence.lstrip().lower().startswith(EXERCISE_STARTERS):
            score -= 4.0
        if sentence.rstrip()[-1] not in ".!?;:":
            score -= 1.5
        if 4 <= len(tokens) <= 40:
            score += 1.5
        score += min(len(tokens), 20) / 20

        if score > best_score:
            best, best_score = sentence, score

    return best or fallback or (sentences[0] if sentences else "")
