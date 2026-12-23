"""Server HTTP lokal (stdlib) untuk dipanggil dari aplikasi Laravel."""

from __future__ import annotations

import hmac
import json
import os
import sys
import traceback
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import unquote, urlparse

from .classifier import NonMathDocumentError
from .extractors import DocumentExtractionError, MAX_FILE_BYTES
from .pipeline import ENGINE_VERSION, analyze_document

DEFAULT_TOKEN = "algokids-local-secret"


class ClientDisconnected(Exception):
    """Klien menutup koneksi saat progres sedang dikirim."""


class AiRequestHandler(BaseHTTPRequestHandler):
    server_version = "AlgoKidsAI/1.0"
    protocol_version = "HTTP/1.1"

    def do_GET(self) -> None:  # noqa: N802 - required by BaseHTTPRequestHandler
        if urlparse(self.path).path == "/health":
            self._send_json(200, {
                "status": "ok",
                "engine": ENGINE_VERSION,
                "endpoints": ["GET /health", "POST /analyze"],
            })
            return
        self._send_json(404, {"error": "Endpoint tidak ditemukan."})

    def do_POST(self) -> None:  # noqa: N802 - required by BaseHTTPRequestHandler
        if urlparse(self.path).path != "/analyze":
            self._send_json(404, {"error": "Endpoint tidak ditemukan."})
            return

        if not self._token_valid():
            self._send_json(401, {"error": "Token AI tidak valid."})
            return

        filename = unquote(self.headers.get("X-Filename", "")).strip()
        if not filename:
            self._send_json(400, {"error": "Header X-Filename wajib diisi."})
            return

        content_length = self.headers.get("Content-Length")
        if content_length is None:
            self._send_json(411, {"error": "Content-Length wajib diisi."})
            return
        try:
            size = int(content_length)
        except ValueError:
            self._send_json(400, {"error": "Content-Length tidak valid."})
            return
        if size <= 0 or size > MAX_FILE_BYTES:
            self._send_json(413, {"error": f"Ukuran berkas tidak valid atau melebihi {MAX_FILE_BYTES // (1024 * 1024)} MB."})
            return

        try:
            count = int(self.headers.get("X-Question-Count", "5"))
        except ValueError:
            self._send_json(400, {"error": "X-Question-Count harus berupa angka."})
            return

        custom_prompt = unquote(self.headers.get("X-Custom-Prompt", "")).strip()
        question_type = (self.headers.get("X-Question-Type") or "pilihan_ganda").strip()
        difficulty = (self.headers.get("X-Difficulty") or "").strip() or None
        history_key = unquote(self.headers.get("X-History-Key", "")).strip() or None
        seed = (self.headers.get("X-Seed") or "").strip() or None
        assume_math = (self.headers.get("X-Assume-Math") or "").strip().lower() in {
            "1",
            "true",
            "yes",
            "on",
        }
        stream_progress = (self.headers.get("X-Stream-Progress") or "").strip().lower() in {
            "1",
            "true",
            "yes",
            "on",
        }

        data = self.rfile.read(size)
        if stream_progress:
            self._analyze_streaming(
                data=data,
                filename=filename,
                question_count=count,
                grade=self.headers.get("X-Grade") or None,
                custom_prompt=custom_prompt or None,
                question_type=question_type,
                difficulty=difficulty,
                seed=seed,
                history_key=history_key,
                assume_math=assume_math,
            )
            return

        try:
            result = analyze_document(
                data=data,
                filename=filename,
                question_count=count,
                grade=self.headers.get("X-Grade") or None,
                custom_prompt=custom_prompt or None,
                question_type=question_type,
                difficulty=difficulty,
                seed=seed,
                history_key=history_key,
                assume_math=assume_math,
            )
        except NonMathDocumentError as error:
            self._send_json(422, {"rejected": True, "error": str(error)})
            return
        except DocumentExtractionError as error:
            self._send_json(422, {"error": str(error)})
            return
        except (FileNotFoundError, ValueError) as error:
            self._send_json(500, {"error": str(error)})
            return
        except Exception as error:  # pragma: no cover - safeguard for the HTTP boundary
            traceback.print_exc(file=sys.stderr)
            self._send_json(500, {"error": "Gagal menganalisis dokumen."})
            return

        self._send_json(200, result)

    def _analyze_streaming(self, **kwargs) -> None:
        self.send_response(200)
        self.send_header("Content-Type", "application/x-ndjson; charset=utf-8")
        self.send_header("Cache-Control", "no-cache, no-transform")
        self.send_header("X-Accel-Buffering", "no")
        self.send_header("Connection", "close")
        self.end_headers()
        self.close_connection = True

        def emit(event: dict) -> None:
            line = (json.dumps(event, ensure_ascii=False) + "\n").encode("utf-8")
            try:
                self.wfile.write(line)
                self.wfile.flush()
            except (BrokenPipeError, ConnectionResetError, OSError) as error:
                raise ClientDisconnected from error

        def emit_error(status: int, payload: dict) -> None:
            try:
                emit({"type": "error", "status": status, "payload": payload})
            except ClientDisconnected:
                pass

        try:
            result = analyze_document(progress=emit, **kwargs)
            emit({"type": "result", "result": result})
        except ClientDisconnected:
            pass
        except NonMathDocumentError as error:
            emit_error(422, {"rejected": True, "error": str(error)})
        except DocumentExtractionError as error:
            emit_error(422, {"error": str(error)})
        except (FileNotFoundError, ValueError) as error:
            emit_error(500, {"error": str(error)})
        except Exception:  # pragma: no cover - safeguard for the HTTP boundary
            traceback.print_exc(file=sys.stderr)
            emit_error(500, {"error": "Gagal menganalisis dokumen."})

    def _token_valid(self) -> bool:
        expected = os.environ.get("AI_SERVICE_TOKEN", DEFAULT_TOKEN)
        actual = self.headers.get("X-AI-Token", "")
        return hmac.compare_digest(expected, actual)

    def _send_json(self, status: int, payload: dict) -> None:
        body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        try:
            self.wfile.write(body)
        except (BrokenPipeError, ConnectionResetError):
            # Klien bisa menutup koneksi (misalnya saat browser pindah halaman).
            # Ini bukan kegagalan analisis, jadi jangan sampai server berhenti.
            pass

    def log_message(self, format: str, *args) -> None:
        sys.stderr.write("%s - %s\n" % (self.address_string(), format % args))

    def handle_one_request(self) -> None:
        try:
            super().handle_one_request()
        except (ConnectionResetError, BrokenPipeError):
            self.close_connection = True


def main() -> None:
    host = os.environ.get("AI_HOST", "127.0.0.1")
    port = int(os.environ.get("AI_PORT", "8765"))

    server = ThreadingHTTPServer((host, port), AiRequestHandler)
    print(f"AlgoKids AI listening on http://{host}:{port}", flush=True)
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        server.server_close()


if __name__ == "__main__":
    main()
