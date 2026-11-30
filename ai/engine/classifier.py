"""Klasifikator dokumen Matematika SD vs Non-Matematika menggunakan TF-IDF + Logistic Regression."""

from __future__ import annotations

import re
from pathlib import Path

import joblib
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.pipeline import Pipeline

from .mathfacts import extract_arithmetic_facts

MODEL_PATH = Path(__file__).resolve().parent / "math_classifier.joblib"

# Dataset latih berlabel: (teks, label) -> 1 = Matematika SD, 0 = Bukan Matematika
TRAINING_DATASET: list[tuple[str, int]] = [
    # --- Label 1: Materi & Soal Matematika SD ---
    ("Penjumlahan dan pengurangan bilangan cacah sampai 1000. Contoh 245 + 132 = 377.", 1),
    ("Perkalian adalah penjumlahan berulang. Contoh 3 x 4 = 12 dan 5 x 6 = 30.", 1),
    ("Pembagian adalah pengurangan berulang sampai habis. 20 : 4 = 5.", 1),
    ("Pecahan setengah 1/2, sepertiga 1/3, dan seperempat 1/4 dari benda utuh.", 1),
    ("Mengubah pecahan biasa menjadi pecahan desimal dan persen.", 1),
    ("Bangun datar memiliki sisi, sudut, dan titik sudut seperti segitiga, persegi, dan persegi panjang.", 1),
    ("Hitunglah keliling dan luas persegi panjang dengan panjang 12 cm dan lebar 8 cm.", 1),
    ("Luas lingkaran dan keliling lingkaran menggunakan nilai pi 22/7 atau 3,14.", 1),
    ("Bangun ruang kubus, balok, tabung, kerucut, dan bola memiliki volume dan luas permukaan.", 1),
    ("Sudut lancip kurang dari 90 derajat, sudut siku-siku 90 derajat, sudut tumpul lebih dari 90 derajat.", 1),
    ("Menentukan KPK kelipatan persekutuan terkecil dan FPB faktor persekutuan terbesar dari dua bilangan.", 1),
    ("Bilangan prima adalah bilangan yang hanya memiliki dua faktor yaitu 1 dan dirinya sendiri.", 1),
    ("Satuan panjang baku adalah kilometer, hektometer, dekameter, meter, desimeter, sentimeter, milimeter.", 1),
    ("Satuan berat kilogram, hektogram, gram, dan ons. 1 kg sama dengan 1000 gram.", 1),
    ("Pengukuran waktu menggunakan jam, menit, dan detik. 1 jam = 60 menit.", 1),
    ("Penyajian data dalam bentuk tabel, diagram batang, diagram garis, dan piktogram gambar.", 1),
    ("Menghitung rata-rata mean, median nilai tengah, dan modus data yang paling sering muncul.", 1),
    ("Skala pada peta merupakan perbandingan jarak pada peta dengan jarak sebenarnya.", 1),
    ("Ibu membeli 15 apel lalu dimakan 6 apel. Berapa sisa apel ibu sekarang?", 1),
    ("Ani memiliki 12 kelereng dan Budi memberi 8 kelereng lagi. Jumlah kelereng Ani adalah 20.", 1),
    ("Bilangan bulat positif, nol, dan bilangan bulat negatif pada garis bilangan.", 1),
    ("Operasi hitung campuran mendahulukan tanda kurung, perkalian, dan pembagian sebelum penjumlahan.", 1),
    ("Simetri lipat dan simetri putar pada bangun datar beraturan.", 1),
    ("Koordinat kartesius menentukan posisi titik pada sumbu x dan sumbu y.", 1),
    ("Perbandingan senilai dan rasio dua besaran dalam kehidupan sehari-hari.", 1),
    ("Peluang kejadian sederhana pada pelemparan dadu dan koin.", 1),
    ("Kalimat matematika untuk penjumlahan bersusun pendek dan bersusun panjang.", 1),
    ("Nilai tempat bilangan ratusan, puluhan, dan satuan pada bilangan tiga angka.", 1),

    # --- Label 0: Bukan Matematika (IMK, Informatika, IPA, IPS, Bahasa, Umum) ---
    ("Praktikum Interaksi Manusia dan Komputer IMK membahas usability, user experience, dan antarmuka pengguna.", 0),
    ("Evaluasi heuristik Nielsen digunakan untuk menilai desain UI/UX aplikasi web dan mobile.", 0),
    ("Wireframe dan prototype interaktif dibuat menggunakan Figma untuk menguji alur pengguna.", 0),
    ("Ergonomi kognitif mempelajari bagaimana manusia memproses informasi pada layar komputer.", 0),
    ("Algoritma pemrograman web menggunakan HTML, CSS, JavaScript, dan framework Laravel PHP.", 0),
    ("Basis data relasional menggunakan query SQL SELECT, INSERT, UPDATE, DELETE, dan JOIN tabel.", 0),
    ("Rekayasa perangkat lunak mencakup analisis kebutuhan, desain arsitektur, implementasi, dan pengujian.", 0),
    ("Jaringan komputer menggunakan protokol TCP/IP, DNS, HTTP, dan routing paket data.", 0),
    ("Fotosintesis adalah proses tumbuhan hijau membuat makanan menggunakan klorofil dan cahaya matahari.", 0),
    ("Sistem pernapasan manusia terdiri dari rongga hidung, faring, laring, trakea, bronkus, dan paru-paru.", 0),
    ("Rantai makanan dalam ekosistem terdiri dari produsen, konsumen tingkat satu, dan pengurai.", 0),
    ("Perubahan wujud benda meliputi mencair, membeku, menguap, mengembun, dan menyublim.", 0),
    ("Proklamasi kemerdekaan Indonesia dibacakan oleh Soekarno dan Hatta pada 17 Agustus 1945.", 0),
    ("Kerajaan Majapahit mencapai puncak kejayaan pada masa pemerintahan Hayam Wuruk dan Gajah Mada.", 0),
    ("Pancasila sebagai dasar negara dan ideologi bangsa Indonesia memiliki lima sila.", 0),
    ("Paragraf deduktif memiliki kalimat utama di awal paragraf sedangkan induktif di akhir.", 0),
    ("Cerita rakyat, dongeng, fabel, dan legenda merupakan karya sastra prosa lama.", 0),
    ("Simple present tense in English grammar describes daily habits and general truths.", 0),
    ("Seni rupa dua dimensi meliputi lukisan, gambar ilustrasi, poster, dan batik.", 0),
    ("Pendidikan jasmani olahraga dan kesehatan melatih kebugaran, senam lantai, dan permainan bola besar.", 0),
    ("Laporan praktikum mahasiswa berisi tujuan, dasar teori, langkah percobaan, hasil, dan kesimpulan.", 0),
    ("Metodologi penelitian kualitatif menggunakan wawancara, observasi lapangan, dan studi pustaka.", 0),
    ("Manajemen proyek perangkat lunak menggunakan metode Agile Scrum dengan sprint backlog.", 0),
    ("Keamanan siber melindungi sistem dari serangan phishing, malware, SQL injection, dan XSS.", 0),
    ("Sistem operasi mengelola proses CPU, manajemen memori, sistem berkas, dan perangkat input output.", 0),
    ("Etika profesi teknologi informasi mengatur privasi data pengguna dan hak kekayaan intelektual.", 0),
    ("Struktur organisasi perusahaan terdiri dari direktur utama, manajer, dan staf operasional.", 0),
    ("Kebudayaan daerah di Indonesia meliputi rumah adat, tarian tradisional, dan alat musik daerah.", 0),
    ("Target praktikum mahasiswa memahami konsep dasar teknologi Speech Recognition atau pengenalan suara.", 0),
    ("Aplikasi Speech-to-Text mengubah input suara menjadi teks secara otomatis menggunakan Python.", 0),
    ("Nama kelompok, NIM mahasiswa, judul proyek PBL aplikasi website berbasis AI, dan kesimpulan praktikum.", 0),
]

MATH_STRONG_TERMS = re.compile(
    r"\b(?:matematika|penjumlahan|pengurangan|perkalian|pembagian|pecahan|desimal|persen|"
    r"geometri|bangun\s+datar|bangun\s+ruang|keliling|luas|volume|sudut|segitiga|"
    r"persegi|lingkaran|trapesium|jajar\s+genjang|belah\s+ketupat|kubus|balok|tabung|"
    r"kerucut|prisma|limas|bilangan\s+cacah|bilangan\s+bulat|bilangan\s+prima|"
    r"kpk|fpb|kelipatan|piktogram|diagram\s+batang|garis\s+bilangan|nilai\s+tempat|"
    r"satuan\s+panjang|satuan\s+berat|aritmetika|aljabar|simetri|koordinat)\b",
    re.IGNORECASE,
)


class NonMathDocumentError(ValueError):
    """Dokumen terdeteksi bukan materi atau soal Matematika SD."""


def train_classifier(save_path: Path | None = None) -> Pipeline:
    """Melatih model TF-IDF + Logistic Regression dan menyimpannya ke disk."""
    texts = [item[0] for item in TRAINING_DATASET]
    labels = [item[1] for item in TRAINING_DATASET]

    model = Pipeline([
        ("tfidf", TfidfVectorizer(ngram_range=(1, 2), lowercase=True, sublinear_tf=True)),
        ("clf", LogisticRegression(max_iter=1000, class_weight="balanced", C=1.5)),
    ])
    model.fit(texts, labels)

    target = save_path or MODEL_PATH
    target.parent.mkdir(parents=True, exist_ok=True)
    joblib.dump(model, target)
    return model


def load_classifier(model_path: Path | None = None) -> Pipeline:
    """Memuat model terlatih; melatih otomatis jika berkas model belum ada."""
    target = model_path or MODEL_PATH
    if not target.exists():
        return train_classifier(target)
    return joblib.load(target)


def is_math_document(text: str, threshold: float = 0.50) -> tuple[bool, float]:
    """Mengembalikan (is_math, confidence_score) untuk teks dokumen."""
    sample = text[:4000].strip()
    if not sample:
        return False, 0.0

    model = load_classifier()
    math_prob = float(model.predict_proba([sample])[0][1])

    # Sinyal kuat tambahan: keberadaan persamaan aritmetika terverifikasi & istilah matematika eksplisit
    facts = extract_arithmetic_facts(sample, limit=3)
    strong_terms = len(MATH_STRONG_TERMS.findall(sample))

    # Jika ada >= 2 persamaan aritmetika valid atau >= 3 istilah matematika eksplisit, naikkan keyakinan
    if len(facts) >= 2 and strong_terms >= 1:
        math_prob = max(math_prob, 0.85)
    elif strong_terms >= 3 and math_prob >= 0.35:
        math_prob = max(math_prob, 0.70)

    return math_prob >= threshold, math_prob


if __name__ == "__main__":
    trained = train_classifier()
    sample_math = "Penjumlahan pecahan dan keliling persegi panjang. 3 + 4 = 7."
    sample_imk = "Praktikum Interaksi Manusia dan Komputer IMK membahas usability antarmuka pengguna."
    print("Trained successfully ->", MODEL_PATH)
    print("Math sample:", is_math_document(sample_math))
    print("IMK sample:", is_math_document(sample_imk))
