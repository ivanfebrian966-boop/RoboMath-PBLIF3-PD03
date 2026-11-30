"""Menjalankan mesin AI dari terminal tanpa server."""

from __future__ import annotations

import argparse
import json
from pathlib import Path

from .pipeline import analyze_document


def main() -> None:
    parser = argparse.ArgumentParser(description="Ringkas materi dan buat soal matematika SD.")
    parser.add_argument("file", type=Path, help="Berkas PDF, DOCX, atau TXT")
    parser.add_argument("--count", type=int, default=5, help="Jumlah soal (1-20)")
    parser.add_argument("--grade", help="Kelas, misalnya 'Grade 3'")
    parser.add_argument("--out", type=Path, help="Simpan hasil JSON ke berkas")
    args = parser.parse_args()

    result = analyze_document(
        data=args.file.read_bytes(),
        filename=args.file.name,
        question_count=args.count,
        grade=args.grade,
    )
    output = json.dumps(result, ensure_ascii=False, indent=2)

    if args.out:
        args.out.write_text(output, encoding="utf-8")
        print(f"Hasil disimpan di {args.out}")
    else:
        print(output)


if __name__ == "__main__":
    main()
