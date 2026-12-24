<?php

namespace App\Services;

use DomainException;
use Illuminate\Http\Client\Response;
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
     * @param  array{custom_prompt?: ?string, question_type?: ?string, difficulty?: ?string, history_key?: ?string, seed?: int|string|null, assume_math?: bool}  $options
     * @param  (callable(array<string, mixed>): void)|null  $onProgress
     * @return array<string, mixed>
     */
    public function analyzeUpload(
        UploadedFile $file,
        int $questionCount = 5,
        ?string $grade = null,
        array $options = [],
        ?callable $onProgress = null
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
            $grade,
            $options,
            $onProgress
        );
    }

    /**
     * @param  array{custom_prompt?: ?string, question_type?: ?string, difficulty?: ?string, history_key?: ?string, seed?: int|string|null, assume_math?: bool}  $options
     * @param  (callable(array<string, mixed>): void)|null  $onProgress
     * @return array<string, mixed>
     */
    public function analyzeFile(
        string $path,
        string $filename,
        int $questionCount = 5,
        ?string $grade = null,
        array $options = [],
        ?callable $onProgress = null
    ): array {
        if (! is_readable($path)) {
            throw new RuntimeException('Berkas dokumen tidak dapat dibaca.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Berkas dokumen tidak dapat dibaca.');
        }

        return $this->analyzeBytes($contents, $filename, $questionCount, $grade, $options, $onProgress);
    }

    /**
     * @param  array{custom_prompt?: ?string, question_type?: ?string, difficulty?: ?string, history_key?: ?string, seed?: int|string|null, assume_math?: bool}  $options
     * @param  (callable(array<string, mixed>): void)|null  $onProgress
     * @return array<string, mixed>
     */
    public function analyzeBytes(
        string $contents,
        string $filename,
        int $questionCount = 5,
        ?string $grade = null,
        array $options = [],
        ?callable $onProgress = null
    ): array {
        $headers = [
            'X-AI-Token' => (string) config('services.ai.python.token'),
            'X-Filename' => rawurlencode($filename),
            'X-Question-Count' => (string) max(1, min(20, $questionCount)),
        ];

        if ($grade !== null && $grade !== '') {
            $headers['X-Grade'] = $grade;
        }

        $customPrompt = trim((string) ($options['custom_prompt'] ?? ''));
        if ($customPrompt !== '') {
            $headers['X-Custom-Prompt'] = rawurlencode($customPrompt);
        }

        $questionType = trim((string) ($options['question_type'] ?? ''));
        if ($questionType !== '') {
            $headers['X-Question-Type'] = $questionType;
        }

        $difficulty = trim((string) ($options['difficulty'] ?? ''));
        if ($difficulty !== '') {
            $headers['X-Difficulty'] = $difficulty;
        }

        $historyKey = trim((string) ($options['history_key'] ?? ''));
        if ($historyKey !== '') {
            $headers['X-History-Key'] = rawurlencode($historyKey);
        }

        $seed = $options['seed'] ?? null;
        if ($seed !== null && $seed !== '') {
            $headers['X-Seed'] = (string) $seed;
        }

        if (! empty($options['assume_math'])) {
            $headers['X-Assume-Math'] = '1';
        }

        $streamProgress = $onProgress !== null;
        if ($streamProgress) {
            $headers['X-Stream-Progress'] = '1';
            $headers['Accept'] = 'application/x-ndjson';
        }

        $request = Http::connectTimeout(3)
            ->timeout((int) config('services.ai.python.timeout', 60));

        if ($streamProgress) {
            $request = $request->withOptions(['stream' => true]);
        }

        $response = $request
            ->withHeaders($headers)
            ->withBody($contents, 'application/octet-stream')
            ->post(rtrim((string) config('services.ai.python.url'), '/').'/analyze');

        $isNdjson = str_contains(
            strtolower((string) $response->header('Content-Type')),
            'application/x-ndjson'
        );

        if ($streamProgress && $isNdjson) {
            return $this->readNdjsonResponse($response, $onProgress);
        }

        $payload = $streamProgress
            ? $this->decodeStreamedJson($response)
            : $response->json();

        if ($response->status() === 422) {
            $this->throwValidationExceptionFromPayload($payload);
        }

        if ($response->failed()) {
            $this->logErrorResponse($response->status(), $payload);

            throw new RuntimeException('Layanan AI Python sedang tidak tersedia.');
        }

        if (! is_array($payload) || array_key_exists('error', $payload)) {
            throw new RuntimeException('Respons AI Python tidak valid.');
        }

        return $payload;
    }

    /**
     * @param  callable(array<string, mixed>): void  $onProgress
     * @return array<string, mixed>
     */
    protected function readNdjsonResponse(Response $response, callable $onProgress): array
    {
        $body = $response->toPsrResponse()->getBody();
        $buffer = '';
        $result = null;
        $errorEvent = null;

        $consume = function (string $line) use (&$result, &$errorEvent, $onProgress): void {
            $event = json_decode($line, true);
            if (! is_array($event)) {
                return;
            }

            $type = $event['type'] ?? null;
            if ($type === 'progress') {
                $onProgress($event);
            } elseif ($type === 'result') {
                $result = is_array($event['result'] ?? null) ? $event['result'] : null;
            } elseif ($type === 'error') {
                $errorEvent = $event;
            }
        };

        while (! $body->eof()) {
            $chunk = $body->read(8192);
            if ($chunk === '') {
                if ($body->eof()) {
                    break;
                }

                usleep(2000);

                continue;
            }

            $buffer .= $chunk;
            while (($newline = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $newline));
                $buffer = substr($buffer, $newline + 1);
                if ($line !== '') {
                    $consume($line);
                }
            }
        }

        if (trim($buffer) !== '') {
            $consume(trim($buffer));
        }

        if ($errorEvent !== null) {
            $status = (int) ($errorEvent['status'] ?? 500);
            $payload = is_array($errorEvent['payload'] ?? null)
                ? $errorEvent['payload']
                : ['error' => (string) ($errorEvent['error'] ?? '')];

            if ($status === 422) {
                $this->throwValidationExceptionFromPayload($payload);
            }

            $this->logErrorResponse($status, $payload);

            throw new RuntimeException('Layanan AI Python sedang tidak tersedia.');
        }

        if (! is_array($result)) {
            throw new RuntimeException('Respons AI Python tidak valid.');
        }

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function decodeStreamedJson(Response $response): ?array
    {
        $contents = (string) $response->toPsrResponse()->getBody()->getContents();
        $decoded = json_decode($contents, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    protected function throwValidationExceptionFromPayload(?array $payload): never
    {
        $errorMessage = is_array($payload) ? ($payload['error'] ?? null) : null;
        $message = is_string($errorMessage) && $errorMessage !== ''
            ? $errorMessage
            : 'Dokumen tidak dapat diproses oleh mesin AI Python.';

        if (is_array($payload) && ($payload['rejected'] ?? null) === true) {
            throw new DomainException($message);
        }

        throw new InvalidArgumentException($message);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    protected function logErrorResponse(int $status, ?array $payload): void
    {
        Log::warning('Python AI service returned an error response.', [
            'status' => $status,
            'body' => mb_substr((string) json_encode($payload), 0, 300),
        ]);
    }
}
