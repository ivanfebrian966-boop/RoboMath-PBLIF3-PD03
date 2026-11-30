<?php

namespace App\Services;

use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class PythonAiService
{
    /**
     * Kirim berkas ke mesin AI Python dan kembalikan hasil terstruktur.
     *
     * @return array<string, mixed>
     */
    public function analyzeUpload(
        UploadedFile $file,
        int $questionCount = 5,
        ?string $grade = null
    ): array {
        $path = $file->getRealPath();

        if ($path === false || ! is_readable($path)) {
            throw new RuntimeException('Berkas upload tidak dapat dibaca.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Berkas upload tidak dapat dibaca.');
        }

        return $this->analyzeBytes(
            $contents,
            $file->getClientOriginalName(),
            $questionCount,
            $grade
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function analyzeFile(
        string $path,
        string $filename,
        int $questionCount = 5,
        ?string $grade = null
    ): array {
        if (! is_readable($path)) {
            throw new RuntimeException('Berkas dokumen tidak dapat dibaca.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Berkas dokumen tidak dapat dibaca.');
        }

        return $this->analyzeBytes($contents, $filename, $questionCount, $grade);
    }

    /**
     * @return array<string, mixed>
     */
    public function analyzeBytes(
        string $contents,
        string $filename,
        int $questionCount = 5,
        ?string $grade = null
    ): array {
        $headers = [
            'X-AI-Token' => (string) config('services.ai.python.token'),
            'X-Filename' => rawurlencode($filename),
            'X-Question-Count' => (string) max(1, min(20, $questionCount)),
        ];

        if ($grade !== null && $grade !== '') {
            $headers['X-Grade'] = $grade;
        }

        $response = Http::connectTimeout(3)
            ->timeout((int) config('services.ai.python.timeout', 60))
            ->withHeaders($headers)
            ->withBody($contents, 'application/octet-stream')
            ->post(rtrim((string) config('services.ai.python.url'), '/').'/analyze');

        if ($response->status() === 422) {
            $errorMessage = $response->json('error');
            $message = is_string($errorMessage) && $errorMessage !== ''
                ? $errorMessage
                : 'Dokumen tidak dapat diproses oleh mesin AI Python.';

            if ($response->json('rejected') === true) {
                throw new DomainException($message);
            }

            throw new InvalidArgumentException($message);
        }

        if ($response->failed()) {
            Log::warning('Python AI service returned an error response.', [
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 300),
            ]);

            throw new RuntimeException('Layanan AI Python sedang tidak tersedia.');
        }

        $payload = $response->json();
        if (! is_array($payload) || array_key_exists('error', $payload)) {
            throw new RuntimeException('Respons AI Python tidak valid.');
        }

        return $payload;
    }
}
