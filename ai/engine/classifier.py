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
    # --- Label 1: Materi, LKS, Modul Ajar & Soal Matematika SD ---
    ("Penjumlahan dan pengurangan bilangan cacah sampai 1000. Contoh 245 + 132 = 377.", 1),
    ("Penjumlahan yang hasilnya kurang dari 20 dengan menghitung maju dan benda konkret.", 1),
    ("Pengurangan yang hasilnya kurang dari 20 serta mengenal konsep lebih dari, kurang dari, dan selisih.", 1),
    ("Perkalian adalah penjumlahan berulang. Contoh 3 x 4 = 12 dan 5 x 6 = 30.", 1),
    ("Pembagian adalah pengurangan berulang sampai habis. 20 : 4 = 5.", 1),
    ("Pecahan setengah 1/2, sepertiga 1/3, dan seperempat 1/4 dari benda utuh dan kumpulan benda.", 1),
    ("Mengurutkan pecahan campuran, menjumlahkan pecahan berpenyebut sama, dan mengubah ke desimal dan persen.", 1),
    ("Bilangan pecahan memiliki pembilang di atas dan penyebut di bawah.", 1),
    ("Bangun datar memiliki sisi, sudut, dan titik sudut seperti segitiga, persegi, dan persegi panjang.", 1),
    ("Mengurai dan menyusun bangun datar serta membandingkan ciri-ciri bangun datar.", 1),
    ("Hitunglah keliling dan luas daerah bangun datar persegi panjang dengan panjang 12 cm dan lebar 8 cm.", 1),
    ("Luas lingkaran dan keliling lingkaran menggunakan nilai pi 22/7 atau 3,14.", 1),
    ("Bangun ruang kubus dan balok, tabung, kerucut, prisma, limas, dan bola memiliki rusuk, sisi, volume, dan luas permukaan.", 1),
    ("Sudut lancip kurang dari 90 derajat, sudut siku-siku 90 derajat, sudut tumpul lebih dari 90 derajat.", 1),
    ("Menentukan KPK kelipatan persekutuan terkecil dan FPB faktor persekutuan terbesar dari dua bilangan.", 1),
    ("Bilangan prima adalah bilangan yang hanya memiliki dua faktor yaitu 1 dan dirinya sendiri.", 1),
    ("Satuan panjang baku adalah kilometer, hektometer, dekameter, meter, desimeter, sentimeter, milimeter.", 1),
    ("Membandingkan dan mengurutkan panjang benda serta mengukur panjang benda dengan penggaris cm.", 1),
    ("Satuan berat kilogram, hektogram, gram, dan ons. Mengukur berat benda dengan satuan tidak baku dan timbangan.", 1),
    ("Pengukuran waktu menggunakan jam, menit, dan detik. 1 jam = 60 menit. Pukul 07.30 sampai 09.00.", 1),
    ("Penyajian data dalam bentuk tabel, diagram gambar piktogram, diagram turus, diagram batang, dan diagram garis.", 1),
    ("Mengelompokkan data hasil pengamatan dan menghitung rata-rata mean, median, dan modus.", 1),
    ("Skala pada peta merupakan perbandingan jarak pada peta dengan jarak sebenarnya.", 1),
    ("Ibu membeli 15 apel lalu dimakan 6 apel. Berapa sisa apel ibu sekarang? Soal cerita penjumlahan dan pengurangan.", 1),
    ("Ani memiliki 12 kelereng dan Budi memberi 8 kelereng lagi. Jumlah kelereng Ani adalah 20.", 1),
    ("Bilangan bulat positif, nol, dan bilangan bulat negatif pada garis bilangan.", 1),
    ("Operasi hitung campuran mendahulukan tanda kurung, perkalian, dan pembagian sebelum penjumlahan.", 1),
    ("Simetri lipat dan simetri putar pada bangun datar beraturan.", 1),
    ("Koordinat kartesius dan posisi benda kanan kiri atas bawah depan belakang.", 1),
    ("Perbandingan senilai dan rasio dua besaran dalam kehidupan sehari-hari.", 1),
    ("Peluang kejadian sederhana pada pelemparan dadu dan koin.", 1),
    ("Kalimat matematika untuk penjumlahan bersusun pendek dan bersusun panjang.", 1),
    ("Nilai tempat bilangan ratusan, puluhan, satuan, ribuan, sampai 100.000 dan 1.000.000.", 1),
    ("Menghitung membaca dan menulis bilangan sampai 50 dan sampai 100 serta membandingkan dua bilangan.", 1),
    ("Pola bilangan dan pola gambar berulang. Tentukan bilangan selanjutnya dari barisan 2, 4, 6, 8.", 1),
    ("Addition up to 10, reduction up to 10, recognizing shapes, whole numbers up to 1000, measurement of length and weight.", 1),
    ("Modul Ajar Matematika SD Fase B Kelas 4. Capaian Pembelajaran menghitung operasi bilangan cacah, pecahan, keliling, dan luas.", 1),
    ("LKPD Lembar Kerja Peserta Didik Matematika Kelas 3. Jawablah soal hitungan berikut: 1) 24 + 15 = ... 2) 48 - 19 = ...", 1),
    ("Asesmen Formatif Matematika SD. Tujuan pembelajaran peserta didik mampu menghitung pembagian, perkalian, dan soal cerita.", 1),
    ("Menghitung uang kembalian dan harga barang dalam rupiah. Andi membeli 3 buku seharga Rp 5.000.", 1),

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
    ("Organ pencernaan manusia meliputi mulut, kerongkongan, lambung, usus halus, dan usus besar.", 0),
    ("Proklamasi kemerdekaan Indonesia dibacakan oleh Soekarno dan Hatta pada 17 Agustus 1945.", 0),
    ("Kerajaan Majapahit mencapai puncak kejayaan pada masa pemerintahan Hayam Wuruk dan Gajah Mada.", 0),
    ("Pancasila sebagai dasar negara dan ideologi bangsa Indonesia memiliki lima sila.", 0),
    ("Hak dan kewajiban warga negara serta norma kesopanan dalam kehidupan bermasyarakat.", 0),
    ("Paragraf deduktif memiliki kalimat utama di awal paragraf sedangkan induktif di akhir.", 0),
    ("Cerita rakyat, dongeng, fabel, dan legenda merupakan karya sastra prosa lama.", 0),
    ("Teks eksplanasi menjelaskan proses terjadinya fenomena alam atau sosial secara ilmiah.", 0),
    ("Simple present tense in English grammar describes daily habits and general truths.", 0),
    ("Reading comprehension passage about animals, holidays, and daily routines in English.", 0),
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
    ("Surat undangan rapat orang tua siswa pada hari Senin tanggal 12 Mei pukul 08.00 di aula sekolah.", 0),
    ("Tata tertib sekolah, jadwal piket kebersihan kelas, dan daftar hadir siswa semester ganjil.", 0),
]

MATH_STRONG_TERMS = re.compile(
    r"\b(?:matematika|matematik|aritmetika|aljabar|geometri|trigonometri|"
    r"penjumlahan|menjumlahkan|pengurangan|mengurangi|perkalian|mengalikan|pembagian|membagi|"
    r"pecahan|pembilang|penyebut|setengah|sepertiga|seperempat|desimal|persen|"
    r"bangun\s+datar|bangun\s+ruang|keliling|luas\s+(?:daerah|permukaan|persegi|segitiga|lingkaran|bangun)|volume|"
    r"sudut|siku-siku|lancip|tumpul|derajat|segitiga|persegi(?:\s+panjang)?|lingkaran|"
    r"trapesium|jajar\s+genjang|belah\s+ketupat|layang-layang|kubus|balok|tabung|kerucut|prisma|limas|bola|"
    r"rusuk|titik\s+sudut|diagonal|jaring-jaring|diameter|jari-jari|simetri(?:\s+lipat|\s+putar)?|"
    r"bilangan\s+cacah|bilangan\s+bulat|bilangan\s+prima|bilangan\s+asli|nilai\s+tempat|"
    r"ratusan|puluhan|satuan|ribuan|puluh\s+ribuan|ratus\s+ribuan|jutaan|"
    r"kpk|fpb|kelipatan|faktor\s+persekutuan|faktorisasi\s+prima|"
    r"piktogram|diagram\s+(?:batang|garis|gambar|turus|lingkaran)|turus|"
    r"mean|median|modus|rata-rata|peluang|rasio|skala|perbandingan|"
    r"garis\s+bilangan|koordinat|pola\s+bilangan|barisan\s+bilangan|"
    r"satuan\s+(?:panjang|berat|waktu|volume|baku|tidak\s+baku)|"
    r"kilometer|hektometer|dekameter|desimeter|sentimeter|milimeter|"
    r"kilogram|hektogram|dekagram|gram|miligram|kuintal|"
    r"kalimat\s+matematika|soal\s+cerita|operasi\s+hitung|hitung\s+campuran|selisih|"
    r"berhitung|menghitung|lambang\s+bilangan|membandingkan\s+bilangan|"
    r"addition|subtraction|multiplication|division|fraction|fractions|decimal|geometry|shapes|whole\s+numbers)\b",
    re.IGNORECASE,
)

# Pola soal hitungan belum terjawab, pecahan, satuan ukur, atau mata uang
UNSOLVED_MATH_EXPR = re.compile(
    r"(?:"
    r"\b\d+(?:[.,]\d+)?\s*[+\-×x*÷:]\s*\d+(?:[.,]\d+)?(?:\s*=)?|"
    r"\b\d+\s*/\s*\d+\b|"
    r"\b\d+(?:[.,]\d+)?\s*(?:cm|mm|dm|km|kg|gram|ons|liter|ml|%)\b|"
    r"\bRp\.?\s*\d+(?:[.,]\d{3})*"
    r")",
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


def _sample_document(text: str, max_chars: int = 12000) -> str:
    """Mengambil sampel representatif dari awal, tengah, dan akhir dokumen."""
    stripped = text.strip()
    if len(stripped) <= max_chars:
        return stripped

    part = max_chars // 3
    mid_start = max(0, (len(stripped) - part) // 2)
    return "\n".join([
        stripped[:part],
        stripped[mid_start : mid_start + part],
        stripped[-part:],
    ])


def is_math_document(text: str, threshold: float = 0.50) -> tuple[bool, float]:
    """Mengembalikan (is_math, confidence_score) untuk teks dokumen."""
    stripped = text.strip()
    if not stripped:
        return False, 0.0

    sample = _sample_document(stripped)
    scan_text = stripped[:50000]

    model = load_classifier()
    math_prob = float(model.predict_proba([sample])[0][1])

    # Evaluasi sinyal matematika di seluruh dokumen (bukan hanya halaman cover awal)
    facts = extract_arithmetic_facts(scan_text, limit=5)
    strong_matches = MATH_STRONG_TERMS.findall(scan_text)
    strong_terms = len(strong_matches)
    unique_strong_terms = len({term.lower() for term in strong_matches})
    unsolved_exprs = len(UNSOLVED_MATH_EXPR.findall(scan_text))

    # Sinyal sangat kuat: persamaan terverifikasi + istilah matematika, atau banyak istilah matematika unik
    if len(facts) >= 2 and strong_terms >= 1:
        math_prob = max(math_prob, 0.90)
    elif unique_strong_terms >= 4 or strong_terms >= 6:
        math_prob = max(math_prob, 0.85)
    elif strong_terms >= 2 and unsolved_exprs >= 2:
        math_prob = max(math_prob, 0.80)
    elif strong_terms >= 2 and math_prob >= 0.30:
        math_prob = max(math_prob, 0.70)
    elif unsolved_exprs >= 4 and strong_terms >= 1:
        math_prob = max(math_prob, 0.72)

    return math_prob >= threshold, math_prob


if __name__ == "__main__":
    trained = train_classifier()
    sample_math = "Penjumlahan pecahan dan keliling persegi panjang. 3 + 4 = 7."
    sample_imk = "Praktikum Interaksi Manusia dan Komputer IMK membahas usability antarmuka pengguna."
    print("Trained successfully ->", MODEL_PATH)
    print("Math sample:", is_math_document(sample_math))
    print("IMK sample:", is_math_document(sample_imk))
