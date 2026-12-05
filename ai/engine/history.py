"""Riwayat soal agar setiap generate menghasilkan butir yang baru.

Riwayat disimpan lokal dalam berkas JSON. Kunci riwayat dihitung dari isi
dokumen (atau dari kunci khusus seperti id topik), sehingga dokumen yang sama
yang diunggah ulang tetap memakai riwayat yang sama.
"""

from __future__ import annotations

import hashlib
import json
import os
import re
import threading
from pathlib import Path

DEFAULT_HISTORY_PATH = (
    Path(__file__).resolve().parents[1] / ".state" / "question_history.json"
)
MAX_PER_DOCUMENT = 400
MAX_DOCUMENTS = 60

_LOCK = threading.Lock()


def _history_path(path: Path | str | None = None) -> Path:
    if path:
        return Path(path)
    configured = os.environ.get("AI_HISTORY_PATH")
    return Path(configured) if configured else DEFAULT_HISTORY_PATH


def history_disabled() -> bool:
    return os.environ.get("AI_DISABLE_HISTORY", "").strip().lower() in {
        "1",
        "true",
        "yes",
        "on",
    }


def document_key(
    text: str,
    grade: str = "",
    override: str | None = None,
) -> str:
    """Kunci stabil untuk sekelompok soal dari satu sumber."""
    if override:
        return re.sub(r"\s+", "-", override.strip().lower())[:80]

    normalized = re.sub(r"\s+", " ", text.lower()).strip()
    digest = hashlib.sha256(
        f"{grade}|{normalized[:12000]}".encode("utf-8")
    ).hexdigest()
    return digest[:24]


def question_fingerprint(question: str) -> str:
    """Sidik jari teks soal; angka tetap dipertahankan agar soal hitung berbeda."""
    normalized = re.sub(r"[^a-z0-9]+", " ", question.lower())
    normalized = re.sub(r"\s+", " ", normalized).strip()
    return hashlib.sha256(normalized.encode("utf-8")).hexdigest()[:24]


def load_history(
    key: str,
    path: Path | str | None = None,
) -> set[str]:
    if history_disabled():
        return set()

    with _LOCK:
        data = _read(path)
        return set(data.get(key, []))


def record_history(
    key: str,
    fingerprints: list[str],
    path: Path | str | None = None,
) -> None:
    if history_disabled() or not fingerprints:
        return

    with _LOCK:
        data = _read(path)
        merged = list(dict.fromkeys([*data.get(key, []), *fingerprints]))
        data[key] = merged[-MAX_PER_DOCUMENT:]

        while len(data) > MAX_DOCUMENTS:
            data.pop(next(iter(data)), None)

        _write(data, path)


def clear_history(path: Path | str | None = None) -> None:
    """Hapus seluruh riwayat (dipakai pengujian)."""
    with _LOCK:
        target = _history_path(path)
        try:
            target.unlink()
        except FileNotFoundError:
            pass


def _read(path: Path | str | None) -> dict[str, list[str]]:
    target = _history_path(path)
    try:
        raw = json.loads(target.read_text(encoding="utf-8"))
    except (FileNotFoundError, json.JSONDecodeError, OSError):
        return {}

    if not isinstance(raw, dict):
        return {}

    result: dict[str, list[str]] = {}
    for key, values in raw.items():
        if isinstance(key, str) and isinstance(values, list):
            result[key] = [str(value) for value in values]
    return result


def _write(data: dict[str, list[str]], path: Path | str | None) -> None:
    target = _history_path(path)
    target.parent.mkdir(parents=True, exist_ok=True)
    temporary = target.with_suffix(target.suffix + ".tmp")
    temporary.write_text(
        json.dumps(data, ensure_ascii=False),
        encoding="utf-8",
    )
    os.replace(temporary, target)
