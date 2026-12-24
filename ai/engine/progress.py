"""Pelaporan progres nyata untuk pemrosesan dokumen."""

from __future__ import annotations

import time
from typing import Any, Callable

ProgressCallback = Callable[[dict[str, Any]], None]

# Bobot relatif setiap fase. Total 95%; sisa 5% dipakai Laravel saat
# menyimpan topik dan butir soal ke basis data.
PHASE_WEIGHTS: dict[str, dict[str, float]] = {
    "pdf": {
        "read": 20.0,
        "ocr": 45.0,
        "classify": 3.0,
        "summarize": 4.0,
        "detect": 3.0,
        "generate": 15.0,
        "finalize": 5.0,
    },
    "text": {
        "read": 4.0,
        "classify": 5.0,
        "summarize": 10.0,
        "detect": 4.0,
        "generate": 65.0,
        "finalize": 7.0,
    },
}

PHASE_STAGES = {
    "read": "Membaca dokumen",
    "ocr": "OCR halaman scan",
    "classify": "Memeriksa materi",
    "summarize": "Meringkas materi",
    "detect": "Mencocokkan kurikulum",
    "generate": "Menyusun soal",
    "finalize": "Menyelesaikan analisis",
}


class ProgressReporter:
    """Menghitung persentase, kecepatan, dan ETA dari kemajuan nyata."""

    def __init__(
        self,
        callback: ProgressCallback | None = None,
        *,
        is_pdf: bool = False,
    ) -> None:
        self._callback = callback
        self._weights = PHASE_WEIGHTS["pdf" if is_pdf else "text"]
        self._offsets: dict[str, float] = {}
        cursor = 0.0
        for phase, weight in self._weights.items():
            self._offsets[phase] = cursor
            cursor += weight
        self._started_at = time.monotonic()
        self._phase_started_at: dict[str, float] = {}
        self._percent = 0.0

    @property
    def enabled(self) -> bool:
        return self._callback is not None

    @property
    def percent(self) -> float:
        return self._percent

    def begin(self, phase: str, label: str) -> None:
        """Tandai awal fase agar pengukuran kecepatan tidak bias."""
        self._phase_started_at.setdefault(phase, time.monotonic())
        self.emit(phase, 0.0, label)

    def emit(
        self,
        phase: str,
        fraction: float,
        label: str,
        *,
        current: int | None = None,
        total: int | None = None,
        unit: str | None = None,
        page: int | None = None,
        pages_total: int | None = None,
    ) -> None:
        if phase not in self._weights:
            return

        weight = self._weights[phase]
        offset = self._offsets[phase]
        clamped = max(0.0, min(1.0, float(fraction)))
        percent = offset + weight * clamped
        if phase == "finalize" and clamped >= 1.0:
            percent = 95.0
        self._percent = max(self._percent, min(95.0, percent))

        callback = self._callback
        if callback is None:
            return

        now = time.monotonic()
        phase_started = self._phase_started_at.setdefault(phase, now)
        elapsed = max(0.0, now - self._started_at)

        event: dict[str, Any] = {
            "type": "progress",
            "phase": phase,
            "stage": PHASE_STAGES.get(phase, phase),
            "label": label,
            "percent": round(self._percent, 1),
            "elapsed_ms": int(elapsed * 1000),
        }
        if current is not None and current > 0:
            phase_elapsed = max(0.001, now - phase_started)
            event["speed"] = round(current / phase_elapsed, 2)
        if current is not None:
            event["current"] = current
        if total is not None:
            event["total"] = total
        if unit is not None:
            event["unit"] = unit
        if page is not None:
            event["page"] = page
        if pages_total is not None:
            event["pages_total"] = pages_total
        if self._percent >= 1.0 and elapsed > 0:
            event["eta_seconds"] = max(
                0,
                int(round(elapsed * (100.0 - self._percent) / self._percent)),
            )

        callback(event)
