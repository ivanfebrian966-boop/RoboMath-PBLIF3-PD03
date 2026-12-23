<?php

namespace App\Services;

use App\AI\AIManager;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;
use ZipArchive;

class DocumentSummarizerService
{
    public function __construct(
        protected AIManager $aiManager,
        protected MathDatasetService $mathDatasetService,
        protected PythonAiService $pythonAiService,
    ) {}

    /**
     * @return list<string>
     */
    public function chunkText(string $text, int $maxCharacters = 3000): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $chunks = [];
        $chunk = '';

        foreach ($words ?: [] as $word) {
            if ($chunk !== '' && mb_strlen($chunk) + mb_strlen($word) + 1 > $maxCharacters) {
                $chunks[] = $chunk;
                $chunk = '';
            }

            $chunk = $chunk === '' ? $word : $chunk.' '.$word;
        }

        if ($chunk !== '') {
            $chunks[] = $chunk;
        }

        return $chunks;
    }

    /**
     * Extract text, metadata, and properties from an uploaded file.
     *
     * @return array{
     *     text: string,
     *     title: string,
     *     file_type: string,
     *     file_size: int,
     *     word_count: int,
     *     raw_base64: ?string,
     *     mime_type: string
     * }
     */
    public function extractContent(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        $originalName = $file->getClientOriginalName();
        $title = pathinfo($originalName, PATHINFO_FILENAME);
        $size = $file->getSize() ?: 0;
        $path = $file->getRealPath();

        $extractedText = match ($extension) {
            'txt', 'md', 'markdown', 'csv', 'json', 'log' => $this->extractFromPlainText($path),
            'docx' => $this->extractFromDocx($path),
            'pdf' => $this->extractFromPdf($path),
            default => $this->extractFromPlainText($path),
        };

        // Fallback title formatting
        $cleanTitle = ucwords(str_replace(['-', '_'], ' ', $title));
        $extractedText = trim($extractedText);

        // Sanitize extracted text to valid UTF-8 (PDF parsers can return invalid byte sequences)
        if ($extractedText !== '') {
            $extractedText = @iconv('UTF-8', 'UTF-8//IGNORE', $extractedText) ?: mb_convert_encoding($extractedText, 'UTF-8', 'UTF-8');
            $extractedText = trim($extractedText);
        }

        // Validate extracted text quality; clear garbled/unreadable text so the caller
        // can surface a meaningful error instead of generating nonsensical quiz questions.
        if ($extractedText !== '' && ! $this->isTextQualityAcceptable($extractedText)) {
            Log::warning('DocumentSummarizer: extracted text quality too low (likely garbled PDF encoding), clearing text.', [
                'file' => $originalName,
                'sample' => mb_substr($extractedText, 0, 200),
            ]);
            $extractedText = '';
        }

        $wordCount = $extractedText !== '' ? str_word_count(strip_tags($extractedText)) : 0;

        return [
            'text' => $extractedText,
            'title' => $cleanTitle ?: 'Dokumen Tanpa Judul',
            'file_type' => $extension ?: 'dokumen',
            'file_size' => $size,
            'word_count' => $wordCount,
            'raw_base64' => $size <= 8 * 1024 * 1024 ? base64_encode(file_get_contents($path)) : null,
            'mime_type' => $mimeType,
        ];
    }

    /**
     * Determine whether extracted text is readable and usable for AI question generation.
     *
     * Garbled PDF output (from non-standard font encoding) typically consists mostly of
     * characters outside the printable Latin/Indonesian character range. We accept the text
     * only when at least 60 % of its characters are printable ASCII or common Indonesian
     * Unicode letters, digits, punctuation, or whitespace.
     */
    protected function isTextQualityAcceptable(string $text): bool
    {
        // Ensure clean UTF-8 before evaluating regex
        $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $text) ?: $text;
        $totalChars = mb_strlen($clean, 'UTF-8');
        if ($totalChars === 0) {
            return false;
        }

        // Count characters that are clearly "normal" (ASCII printable + common UTF-8 Latin)
        $normalCount = preg_match_all(
            '/[\x20-\x7E\xC0-\xFF\s]/u',
            $clean,
            $dummy
        );

        if ($normalCount === false) {
            // Fallback without /u if still has UTF-8 encoding issue
            $normalCount = preg_match_all('/[\x20-\x7E\s]/', $clean, $dummy);
        }

        $ratio = ($normalCount ?: 0) / $totalChars;

        // Reject PDF glyph-ID artifacts (e.g. "/29/25/26...") from Type3/unmapped fonts,
        // without falsely flagging valid fractions (1/2, 3/4) or dates (17/08/2025).
        $glyphTokens = preg_match_all('/(?<![\w\/])\/\d+/', $clean, $dummyGlyph);
        $alphaWords = preg_match_all('/\b[a-zA-Z]{3,}\b/', $clean, $dummy2);
        $mathExprs = preg_match_all('/\d+\s*[+\-×x*÷:\/=]\s*\d+/u', $clean, $dummyMath);

        if (($alphaWords ?: 0) < 3 && ($mathExprs ?: 0) < 2) {
            return false;
        }

        if (($glyphTokens ?: 0) >= 3 && ($alphaWords ?: 0) < ($glyphTokens ?: 0) * 4) {
            return false;
        }

        if (($glyphTokens ?: 0) > max((int) ($alphaWords ?: 0), 5)) {
            return false;
        }

        $nonSpaceCount = mb_strlen(preg_replace('/\s+/u', '', $clean) ?? '', 'UTF-8');
        if ($nonSpaceCount > 0) {
            $alphaCharCount = preg_match_all('/[a-zA-Z]/', $clean, $dummyAlpha);
            if ((($alphaCharCount ?: 0) / $nonSpaceCount) < 0.20) {
                $mathSafeCount = preg_match_all('/[a-zA-Z0-9+\-×÷=:.,%()?!\/]/u', $clean, $dummySafe);
                if (($mathExprs ?: 0) < 2 || ((($mathSafeCount ?: 0) / $nonSpaceCount) < 0.60)) {
                    return false;
                }
            }
        }

        return $ratio >= 0.50;
    }

    /**
     * Extract text from plain text files.
     */
    protected function extractFromPlainText(string $filePath): string
    {
        if (! file_exists($filePath)) {
            return '';
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            return '';
        }

        // Convert encoding to UTF-8 if necessary
        $encoding = mb_detect_encoding($content, ['UTF-8', 'ISO-8859-1', 'Windows-1252', 'ASCII'], true);
        if ($encoding && $encoding !== 'UTF-8') {
            $content = mb_convert_encoding($content, 'UTF-8', $encoding);
        }

        return $content;
    }

    /**
     * Extract text from Word DOCX archive.
     */
    protected function extractFromDocx(string $filePath): string
    {
        if (! class_exists(ZipArchive::class)) {
            return '';
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            return '';
        }

        $xmlIndex = $zip->locateName('word/document.xml');
        if ($xmlIndex === false) {
            $zip->close();

            return '';
        }

        $xmlData = $zip->getFromIndex($xmlIndex);
        $zip->close();

        if (! $xmlData) {
            return '';
        }

        // Add line breaks at paragraph and break tags
        $xmlData = str_replace(['</w:p>', '<w:br/>', '<w:br >'], "\n", $xmlData);
        $text = strip_tags($xmlData);

        // Normalize multiple blank lines
        return preg_replace("/\n{3,}/", "\n\n", trim($text));
    }

    /**
     * Extract clean text from PDF documents using Smalot Parser or stream decompression fallback.
     */
    protected function extractFromPdf(string $filePath): string
    {
        if (! file_exists($filePath)) {
            return '';
        }

        // Primary: use Smalot PDF Parser for full font mapping and decompression
        if (class_exists(Parser::class)) {
            try {
                @ini_set('memory_limit', '1024M');
                $parser = new Parser;
                $pdf = $parser->parseFile($filePath);
                $text = $pdf->getText();

                if (empty(trim($text))) {
                    $pages = $pdf->getPages();
                    $pageTexts = [];
                    foreach ($pages as $page) {
                        $pText = trim($page->getText());
                        if ($pText !== '') {
                            $pageTexts[] = $pText;
                        }
                    }
                    $text = implode("\n\n", $pageTexts);
                }

                if (! empty(trim($text))) {
                    return trim($text);
                }
            } catch (\Throwable $e) {
                Log::warning('Smalot PDF Parser fallback triggered: '.$e->getMessage());
            }
        }

        $content = file_get_contents($filePath);
        if ($content === false || strlen($content) === 0) {
            return '';
        }

        $extracted = '';

        // Fallback: Match all stream ... endstream blocks
        if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $matches)) {
            foreach ($matches[1] as $stream) {
                // Try decompressing flate stream
                $decompressed = @gzuncompress($stream);
                if ($decompressed === false) {
                    $decompressed = @gzinflate($stream);
                }
                if ($decompressed === false) {
                    $decompressed = $stream;
                }

                // Look for text blocks BT ... ET
                if (preg_match_all('/BT[\r\n\s]+(.*?)[\r\n\s]+ET/s', $decompressed, $textBlocks)) {
                    foreach ($textBlocks[1] as $block) {
                        // Extract text from (text) Tj
                        if (preg_match_all('/\((.*?)\)\s*Tj/s', $block, $tjMatches)) {
                            foreach ($tjMatches[1] as $t) {
                                $extracted .= $this->decodePdfString($t).' ';
                            }
                            $extracted .= "\n";
                        }

                        // Extract text from [(t1)(t2)] TJ
                        if (preg_match_all('/\[(.*?)\]\s*TJ/s', $block, $tjArrayMatches)) {
                            foreach ($tjArrayMatches[1] as $arrayContent) {
                                if (preg_match_all('/\((.*?)\)/s', $arrayContent, $subStrings)) {
                                    foreach ($subStrings[1] as $sub) {
                                        $extracted .= $this->decodePdfString($sub);
                                    }
                                    $extracted .= ' ';
                                }
                            }
                            $extracted .= "\n";
                        }
                    }
                }
            }
        }

        return trim(preg_replace('/\s+/', ' ', $extracted));
    }

    /**
     * Decode PDF literal escaped characters.
     */
    protected function decodePdfString(string $str): string
    {
        $search = ['\\\\', '\(', '\)', '\n', '\r', '\t', '\b', '\f'];
        $replace = ['\\', '(', ')', "\n", "\r", "\t", "\x08", "\x0C"];
        $str = str_replace($search, $replace, $str);

        // Octal escape sequences \ddd
        return preg_replace_callback('/\\\\([0-7]{1,3})/', function ($m) {
            return chr(octdec($m[1]));
        }, $str);
    }

    /**
     * Generate an AI question set / summary for the given text.
     *
     * @param  (callable(array<string, mixed>): void)|null  $onProgress
     * @return array{
     *     summary: string,
     *     key_points: list<string>,
     *     provider: string,
     *     tokens_used: ?int,
     *     word_count: int,
     *     rejected: bool
     * }
     */
    public function summarize(
        string $text,
        string $title,
        ?string $customPrompt = null,
        string $style = 'kuis_latihan',
        string $length = 'sedang',
        ?string $focus = null,
        ?User $user = null,
        ?string $rawBase64 = null,
        ?string $mimeType = null,
        ?string $filePath = null,
        ?string $originalFilename = null,
        ?string $grade = null,
        ?callable $onProgress = null
    ): array {
        $text = trim($text);
        $hasVisionInput = ! empty($rawBase64) && ! empty($mimeType);
        $usesPythonQuizGenerator = config('services.ai.quiz_generator') === 'python'
            || config('services.ai.provider') === 'python';
        $canDelegateToPython = $usesPythonQuizGenerator;

        if (empty($text) && ! $hasVisionInput && ! $canDelegateToPython) {
            return [
                'summary' => "## ⚠️ Dokumen Tidak Dapat Dibaca\n\n"
                    ."Maaf, teks dalam dokumen ini **tidak dapat diekstrak** karena menggunakan encoding font khusus atau merupakan hasil pindaian gambar (scanned PDF) yang tidak memiliki lapisan teks.\n\n"
                    ."**Solusi yang disarankan:**\n"
                    ."- Gunakan PDF yang memiliki teks asli (bukan hasil scan).\n"
                    ."- Konversi dokumen ke format **DOCX** atau **TXT** terlebih dahulu.\n"
                    .'- Pastikan file tidak diproteksi atau terenkripsi.',
                'key_points' => ['Dokumen tidak dapat diekstrak — gunakan PDF berteks atau format DOCX/TXT.'],
                'provider' => 'system',
                'tokens_used' => 0,
                'word_count' => 0,
                'rejected' => false,
            ];
        }

        // ── Math-only guardrail ──────────────────────────────────────────────
        // Sample beginning, middle, and end so cover/TOC pages do not cause false rejections.
        if (! $hasVisionInput && ! $canDelegateToPython && ! empty($text)) {
            $sampleText = $this->sampleTextForDetection($text).' '.$title;
            if (! $this->mathDatasetService->isMathRelated($sampleText)) {
                $rejectionMessage = $this->buildRejectionMessage($title);

                return [
                    'summary' => $rejectionMessage,
                    'key_points' => ['Dokumen ini tidak berkaitan dengan matematika SD — RoboMath hanya memproses materi matematika.'],
                    'provider' => 'system',
                    'tokens_used' => 0,
                    'word_count' => str_word_count(strip_tags($rejectionMessage)),
                    'rejected' => true,
                ];
            }
        }
        // ────────────────────────────────────────────────────────────────────

        if ($usesPythonQuizGenerator) {
            try {
                return $this->summarizeWithPython(
                    $text,
                    $title,
                    $customPrompt,
                    $filePath,
                    $originalFilename,
                    $grade,
                    $onProgress
                );
            } catch (\InvalidArgumentException|\UnexpectedValueException $exception) {
                throw $exception;
            } catch (\Throwable $exception) {
                Log::warning('Python quiz generator failed; using the configured AI provider.', [
                    'exception' => $exception->getMessage(),
                ]);

                if (config('services.ai.provider') === 'python') {
                    throw new \UnexpectedValueException(
                        'Mesin AI Python tidak tersedia. Jalankan ai/start-server.bat lalu coba kembali.',
                        previous: $exception
                    );
                }
            }
        }

        // Limit input size to prevent token exhaustion (approx ~25,000 chars)
        $truncatedText = mb_substr($text, 0, 25000);
        if (mb_strlen($text) > 25000) {
            $truncatedText .= "\n\n[... teks dokumen dipotong untuk batas analisis AI ...]";
        }

        $hasCustomPrompt = ! empty(trim((string) $customPrompt));

        // Detect requested question count if specified by user (e.g. "6 soal", "10 butir").
        $requestedCount = null;
        if ($hasCustomPrompt && preg_match('/(\d+)\s*(?:soal|butir|nomor|buah|pertanyaan)/i', (string) $customPrompt, $countMatches)) {
            $requestedCount = (int) $countMatches[1];
        }

        $countText = $requestedCount ? "TEPAT {$requestedCount}" : 'TEPAT 5';
        $instruction = $hasCustomPrompt
            ? 'INSTRUKSI TAMBAHAN: "'.trim((string) $customPrompt)."\"\n"
                ."- Target jumlah: Buat {$countText} butir soal.\n"
            : "Buat {$countText} butir soal yang merangkum materi dokumen.\n";
        $instruction .= '- Semua soal wajib berbentuk pilihan ganda A, B, C, D. Jika instruksi tambahan meminta essay, uraian, isian, atau format campuran, ubah menjadi pilihan ganda.';
        $formatGuide = <<<'FMT'
FORMAT SETIAP BUTIR SOAL (Pilihan Ganda):
### 📝 Soal [Nomor]
[Tuliskan pertanyaan dengan jelas dan ramah anak. Tuliskan pecahan secara natural dan sederhana seperti "1/2" atau "1/3", DILARANG menggunakan kode LaTeX seperti $\frac{1}{2}$]
- A. [Pilihan A]
- B. [Pilihan B]
- C. [Pilihan C]
- D. [Pilihan D]

> **🔑 Kunci Jawaban:** [Pilihan benar]
> **💡 Pembahasan Seru:** [Penjelasan cara menjawab dengan bahasa sederhana yang mudah dimengerti anak]
FMT;

        if (! empty($focus)) {
            $instruction .= "\nFokus Topik: Berikan penekanan utama pada materi: \"{$focus}\".";
        }

        $documentContentContext = ! empty($truncatedText)
            ? "ISI DOKUMEN MATERI (HASIL EKSTRAKSI TEKS):\n---\n{$truncatedText}\n---"
            : 'Dokumen ini dikirimkan langsung sebagai berkas PDF/Gambar visual (terlampir). Analisislah seluruh teks, ilustrasi, diagram, dan soal matematika yang ada di dalam gambar/dokumen terlampir.';

        $prompt = <<<EOT
Anda adalah Guru Matematika & Sahabat Belajar Anak SD di RoboMath.
Tugas Anda: Meringkas dokumen berjudul "{$title}" LANGSUNG MENJADI PAKET SOAL LATIHAN MATEMATIKA ANAK SD YANG RAPI, CERIA, DAN MENARIK.

═══════════════════════════════════════════════════════
GUARDRAIL WAJIB — BACA SEBELUM MELANJUTKAN
═══════════════════════════════════════════════════════
RoboMath adalah aplikasi latihan MATEMATIKA SD. Anda HANYA boleh membuat soal yang berkaitan dengan
materi matematika Sekolah Dasar (operasi hitung, pecahan, geometri, pengukuran, data/statistik, dll.).

Jika isi dokumen ini BUKAN tentang matematika (misalnya: IPA, IPS, Bahasa Indonesia, Sejarah,
Agama, Olahraga, Pemrograman, dsb.), JANGAN buat soal sama sekali. Sebagai gantinya, tuliskan
PERSIS kalimat berikut (tanpa perubahan apapun):

## ❌ Dokumen Bukan Materi Matematika

Maaf, RoboMath hanya dapat memproses dokumen materi **matematika SD** 📐🔢
Dokumen "{$title}" tampaknya berisi materi di luar matematika.

**Silakan unggah dokumen yang berisi:**
- Operasi hitung (penjumlahan, pengurangan, perkalian, pembagian)
- Pecahan, desimal, atau persen
- Geometri dan pengukuran (bangun datar/ruang, luas, keliling, volume)
- Data dan statistik (diagram, grafik, rata-rata)
- Bilangan (cacah, bulat, prima, KPK, FPB)
- Materi matematika SD lainnya

═══════════════════════════════════════════════════════

ATURAN UTAMA (SANGAT PENTING):
1. DILARANG KERAS menyertakan kalimat pembuka/sapaan formal/basa-basi robotik (JANGAN tulis "Sebagai Asisten...", "Saya telah menganalisis...", "Berikut ini adalah...", dll).
2. LANGSUNG MULAI dari judul dokumen: "## 🌟 Paket Soal: {$title}".
3. Gaya Bahasa: Ramah, santun, ceria, dan mudah dipahami oleh anak-anak Sekolah Dasar (SD). Gunakan analogi konkret dan situasi sehari-hari yang menyenangkan.
4. {$instruction}
5. Jika dokumen berupa pindaian/scan atau memiliki ilustrasi/diagram gambar dalam berkas terlampir, pahami dan gunakan isi gambar/diagram tersebut untuk menyusun soal matematika kontekstual.
6. SELURUH soal WAJIB berkaitan dengan matematika. Jika materi dokumen menyinggung topik non-matematika, ubah/adaptasi soal agar tetap berbasis perhitungan atau konsep matematika yang relevan.
7. PENULISAN SIMBOL/PECAHAN: DILARANG menggunakan notasi LaTeX (seperti $\frac{a}{b}$ atau $\times$). Gunakan penulisan teks biasa yang mudah dibaca anak SD: tulis pecahan sebagai "1/2", "1/3", atau "setengah"; perkalian sebagai "x"; pembagian sebagai ":" atau "bagi".

{$formatGuide}

DI AKHIR TANGGAPAN:
### 📌 Rangkuman Konsep Kunci
- [Poin kesimpulan materi 1]
- [Poin kesimpulan materi 2]
- [Poin kesimpulan materi 3]

{$documentContentContext}

Mulai paket soal sekarang (tanpa pembuka basa-basi):
EOT;

        $providerName = 'gemini';
        $summaryText = '';
        $tokensUsed = null;

        try {
            // Prioritize multimodal/vision mode when base64 file data is available and text is sparse/garbled
            // or directly send document to multimodal model (e.g. Gemini)
            if ($hasVisionInput && (empty($text) || mb_strlen($text) < 150)) {
                $response = $this->aiManager->chatWithDocument(
                    message: $prompt,
                    base64Data: (string) $rawBase64,
                    mimeType: (string) $mimeType,
                    user: $user,
                    context: 'raw'
                );
            } else {
                // Standard text chat
                $response = $this->aiManager->chat($prompt, $user, 'raw');
            }

            $summaryText = $this->stripIntroPreamble($response->text);

            $providerName = $response->provider;
            $tokensUsed = $response->tokensUsed;
        } catch (\Throwable $e) {
            Log::error('AI Document Summarizer Error: '.$e->getMessage());
        }

        // If AI provider failed, returned generic conversational mock fallback, or didn't generate questions, provide enhanced structured questions
        $hasQuestionSection = preg_match('/###\s*(?:📝|🌟)?\s*Soal/i', $summaryText);

        // Check whether the AI itself rejected the document as non-math content
        $aiRejectedAsMathIrrelevant = str_contains($summaryText, '❌ Dokumen Bukan Materi Matematika');

        if ($aiRejectedAsMathIrrelevant) {
            $wordCountSummary = str_word_count(strip_tags($summaryText));

            return [
                'summary' => $summaryText,
                'key_points' => ['Dokumen ini tidak berkaitan dengan matematika SD — RoboMath hanya memproses materi matematika.'],
                'provider' => $providerName,
                'tokens_used' => $tokensUsed,
                'word_count' => $wordCountSummary,
                'rejected' => true,
            ];
        }

        if (empty($summaryText) || ! $hasQuestionSection || str_contains($summaryText, 'koneksi ke otak AI RoboBot di server sedang mengalami antrean padat')) {
            throw new \UnexpectedValueException(
                'AI belum berhasil menyusun soal yang valid dari dokumen ini. Silakan coba lagi atau periksa hasil ekstraksi teks dokumen.'
            );
        }

        $keyPoints = $this->extractKeyPointsFromMarkdown($summaryText);
        $summaryText = $this->cleanLatexNotation($summaryText);
        $wordCountSummary = str_word_count(strip_tags($summaryText));

        return [
            'summary' => $summaryText,
            'key_points' => $keyPoints,
            'provider' => $providerName,
            'tokens_used' => $tokensUsed,
            'word_count' => $wordCountSummary,
            'rejected' => false,
        ];
    }

    /**
     * Ringkas dokumen memakai mesin AI Python lokal.
     *
     * @return array{
     *     summary: string,
     *     key_points: list<string>,
     *     provider: string,
     *     tokens_used: ?int,
     *     word_count: int,
     *     rejected: bool
     * }
     */
    protected function summarizeWithPython(
        string $text,
        string $title,
        ?string $customPrompt,
        ?string $filePath,
        ?string $originalFilename,
        ?string $grade,
        ?callable $onProgress = null
    ): array {
        $questionCount = $this->detectRequestedQuestionCount($customPrompt);
        $difficulty = $this->detectRequestedDifficulty($customPrompt);
        $options = [
            'custom_prompt' => $customPrompt,
            'question_type' => 'pilihan_ganda',
            'difficulty' => $difficulty,
        ];

        try {
            $extension = strtolower(pathinfo((string) $originalFilename, PATHINFO_EXTENSION));

            if ($filePath && in_array($extension, ['pdf', 'docx', 'txt'], true)) {
                $result = $this->pythonAiService->analyzeFile(
                    $filePath,
                    (string) $originalFilename,
                    $questionCount,
                    $grade,
                    $options,
                    $onProgress
                );
            } else {
                $result = $this->pythonAiService->analyzeBytes(
                    $text,
                    mb_substr($title, 0, 80).'.txt',
                    $questionCount,
                    $grade,
                    $options,
                    $onProgress
                );
            }

            $detected = is_array($result['detected'] ?? null) ? $result['detected'] : [];
            if (($detected['material_matched'] ?? true) === false) {
                $warnings = is_array($result['warnings'] ?? null) ? $result['warnings'] : [];
                $hasTeacherReviewWarning = collect($warnings)->contains(
                    fn ($warning): bool => is_string($warning)
                        && str_contains(mb_strtolower($warning), 'ditinjau guru')
                );
                if (! $hasTeacherReviewWarning) {
                    $warnings[] = 'Materi belum tercakup dalam dataset kurikulum. Soal draf perlu ditinjau guru.';
                }
                $result['warnings'] = array_values($warnings);
            }

            if (! is_array($result['questions'] ?? null) || $result['questions'] === []) {
                throw new \UnexpectedValueException(
                    'Mesin AI Python tidak menghasilkan soal yang sesuai dengan isi dokumen.'
                );
            }

            $formatted = $this->formatPythonResult($result, $title);
            if (($detected['material_matched'] ?? true) === false) {
                array_unshift(
                    $formatted['key_points'],
                    'Materi belum tercakup dalam dataset; soal draf perlu ditinjau guru.'
                );
            }
            $provider = 'python ('.($result['engine'] ?? 'algokids-local').')';
        } catch (\DomainException $exception) {
            return [
                'summary' => $exception->getMessage(),
                'key_points' => [$exception->getMessage()],
                'provider' => 'python',
                'tokens_used' => 0,
                'word_count' => 0,
                'rejected' => true,
            ];
        } catch (\InvalidArgumentException $exception) {
            throw $exception;
        }

        return [
            'summary' => $formatted['summary'],
            'key_points' => $formatted['key_points'],
            'provider' => $provider,
            'tokens_used' => 0,
            'word_count' => str_word_count(strip_tags($formatted['summary'])),
            'rejected' => false,
        ];
    }

    /**
     * @return array{summary: string, key_points: list<string>}
     */
    protected function formatPythonResult(array $result, string $title): array
    {
        $detected = is_array($result['detected'] ?? null) ? $result['detected'] : [];
        $summaryData = is_array($result['summary'] ?? null) ? $result['summary'] : [];
        $sentences = is_array($summaryData['sentences'] ?? null) ? $summaryData['sentences'] : [];
        $questions = is_array($result['questions'] ?? null) ? $result['questions'] : [];
        $warnings = is_array($result['warnings'] ?? null) ? $result['warnings'] : [];

        $markdown = "## 🌟 Paket Soal: {$title}\n\n";
        $markdown .= '> **Kelas:** '.($detected['grade'] ?? '-')
            .' | **Materi:** '.($detected['material'] ?? '-')."\n\n";

        $markdown .= "### 📖 Ringkasan Materi\n\n";
        foreach ($sentences as $sentence) {
            $markdown .= '- '.trim((string) $sentence)."\n";
        }
        $markdown .= "\n";

        foreach ($questions as $question) {
            if (! is_array($question)) {
                continue;
            }

            $number = (int) ($question['number'] ?? 0);
            $options = is_array($question['options'] ?? null) ? array_values($question['options']) : [];
            $answer = trim((string) ($question['answer'] ?? ''));
            if (($question['type'] ?? '') !== 'pilihan_ganda'
                || count($options) !== 4
                || in_array('', array_map('trim', $options), true)
                || ! in_array($answer, $options, true)
            ) {
                throw new \UnexpectedValueException(
                    'Mesin AI Python harus menghasilkan soal pilihan ganda dengan empat opsi dan kunci jawaban yang valid.'
                );
            }

            $markdown .= "### 📝 Soal {$number}\n";
            $markdown .= trim((string) ($question['question'] ?? ''))."\n\n";

            foreach (['A', 'B', 'C', 'D'] as $index => $letter) {
                $markdown .= "- {$letter}. ".trim((string) $options[$index])."\n";
            }

            $answerIndex = array_search($answer, $options, true);
            $answerLetter = ['A', 'B', 'C', 'D'][(int) $answerIndex];
            $markdown .= "\n> **🔑 Kunci Jawaban:** {$answerLetter}. {$answer}\n";
            $markdown .= '> **💡 Pembahasan & Langkah:** '
                .trim((string) ($question['explanation'] ?? ''))."\n\n";
        }

        $keyPoints = [];
        $concepts = is_array($summaryData['key_concepts'] ?? null) ? $summaryData['key_concepts'] : [];
        foreach ($concepts as $concept) {
            $point = trim((string) $concept);
            if (mb_strlen($point) > 2) {
                $keyPoints[] = $point;
            }
        }
        if ($keyPoints === []) {
            $keyPoints = array_slice(array_map('strval', $sentences), 0, 5);
        }

        $markdown .= "### 📌 Rangkuman Konsep Kunci\n";
        foreach (array_slice($keyPoints, 0, 8) as $point) {
            $markdown .= '- '.$point."\n";
        }

        foreach ($warnings as $warning) {
            $markdown .= "\n> ⚠️ ".trim((string) $warning)."\n";
        }

        return ['summary' => $markdown, 'key_points' => $keyPoints];
    }

    /**
     * Sample representative windows from start, middle, and end of document text.
     */
    protected function sampleTextForDetection(string $text, int $maxCharacters = 15000): string
    {
        $length = mb_strlen($text);
        if ($length <= $maxCharacters) {
            return $text;
        }

        $window = intdiv($maxCharacters, 3);
        $midStart = max(0, intdiv($length - $window, 2));

        return mb_substr($text, 0, $window)
            ."\n".mb_substr($text, $midStart, $window)
            ."\n".mb_substr($text, -$window);
    }

    protected function detectRequestedQuestionCount(?string $customPrompt): int
    {
        if (! empty(trim((string) $customPrompt))
            && preg_match('/(\d+)\s*(?:soal|butir|nomor|buah|pertanyaan)/i', (string) $customPrompt, $matches)
        ) {
            return max(1, min(20, (int) $matches[1]));
        }

        return 5;
    }

    /**
     * Tentukan jenis soal dari permintaan guru.
     */
    /**
     * Tentukan tingkat kesulitan dari permintaan guru.
     */
    protected function detectRequestedDifficulty(?string $customPrompt): string
    {
        $prompt = mb_strtolower(trim((string) $customPrompt));

        if (preg_match('/\b(mudah|dasar|sederhana)\b/i', $prompt)) {
            return 'mudah';
        }

        if (preg_match('/\b(sulit|tantangan|hots|tinggi)\b/i', $prompt)) {
            return 'sulit';
        }

        return 'sedang';
    }

    /**
     * Clean raw LaTeX notation like $\frac{a}{b}$ into plain human-readable math like a/b.
     */
    protected function cleanLatexNotation(string $text): string
    {
        // Replace \frac{a}{b} with a/b (handle optional spacing or escaped slashes)
        $text = preg_replace_callback('/\\\\?frac\s*\{([^{}]+)\}\s*\{([^{}]+)\}/i', function ($m) {
            return trim($m[1]).'/'.trim($m[2]);
        }, $text);

        // Replace common LaTeX symbols
        $replacements = [
            '\\times' => 'x',
            '\\div' => ':',
            '\\pm' => '±',
            '\\le' => '≤',
            '\\ge' => '≥',
            '\\neq' => '≠',
            '\\approx' => '≈',
        ];
        $text = str_replace(array_keys($replacements), array_values($replacements), $text);

        // Strip lone $ or \$ delimiters wrapping math expressions: $ 1/2 $ -> 1/2
        $text = preg_replace('/(?<!\\\\)\$([^\$]+)\$/', '$1', $text);
        $text = str_replace(['\$', '\\\\'], ['', ''], $text);

        return $text;
    }

    /**
     * Build a user-facing rejection message for documents that are not math-related.
     */
    protected function buildRejectionMessage(string $title): string
    {
        return <<<MD
## ❌ Dokumen Bukan Materi Matematika

Maaf, RoboMath hanya dapat memproses dokumen materi **matematika SD** 📐🔢
Dokumen "{$title}" tidak terdeteksi sebagai materi matematika.

**Silakan unggah dokumen yang berisi:**
- Operasi hitung (penjumlahan, pengurangan, perkalian, pembagian)
- Pecahan, desimal, atau persen
- Geometri dan pengukuran (bangun datar/ruang, luas, keliling, volume)
- Data dan statistik (diagram, grafik, rata-rata)
- Bilangan (cacah, bulat, prima, KPK, FPB)
- Materi matematika SD lainnya
MD;
    }

    /**
     * Strip robotic / conversational preamble before markdown headers or questions.
     */
    protected function stripIntroPreamble(string $text): string
    {
        $trimmed = trim($text);

        // If text starts with conversational preamble like "Sebagai Asisten...", strip until first markdown heading ## or ### or Soal 1
        if (preg_match('/^(?:Sebagai\s+Asisten|Tentu|Halo|Berikut\s+adalah|Saya\s+telah|Baiklah|Berikut\s+ini).*?(?=(##|###|📝|Soal\s+1))/is', $trimmed, $matches, PREG_OFFSET_CAPTURE)) {
            $pos = $matches[1][1] ?? 0;
            if ($pos > 0) {
                $trimmed = trim(substr($trimmed, $pos));
            }
        }

        return $trimmed;
    }

    /**
     * Extract key points from generated markdown text.
     *
     * @return list<string>
     */
    protected function extractKeyPointsFromMarkdown(string $markdown): array
    {
        $points = [];

        // Look for bullet lines starting with - or * in Rangkuman Konsep section
        if (preg_match('/###\s*📌\s*Rangkuman Konsep Kunci(.*?)(?=###|$)/s', $markdown, $sectionMatch)) {
            if (preg_match_all('/^[*-]\s+(.+)$/m', $sectionMatch[1], $matches)) {
                foreach ($matches[1] as $match) {
                    $clean = trim(strip_tags($match));
                    if (mb_strlen($clean) > 8 && mb_strlen($clean) < 300) {
                        $points[] = $clean;
                    }
                }
            }
        }

        // Fallback to any bullet lines
        if (empty($points) && preg_match_all('/^[*-]\s+(.+)$/m', $markdown, $matches)) {
            foreach ($matches[1] as $match) {
                $clean = trim(strip_tags($match));
                // Skip options like A., B., C., D.
                if (preg_match('/^[A-D]\.\s/i', $clean)) {
                    continue;
                }
                if (mb_strlen($clean) > 8 && mb_strlen($clean) < 300) {
                    $points[] = $clean;
                }
                if (count($points) >= 5) {
                    break;
                }
            }
        }

        if (empty($points)) {
            // Extract sentences as fallback
            $sentences = preg_split('/(?<=[.?!])\s+/', strip_tags($markdown));
            foreach ($sentences as $sentence) {
                $s = trim($sentence);
                if (mb_strlen($s) > 20 && mb_strlen($s) < 250 && ! preg_match('/^[A-D]\./i', $s)) {
                    $points[] = $s;
                }
                if (count($points) >= 4) {
                    break;
                }
            }
        }

        return array_values($points);
    }

    /**
     * Convert essay/uraian question markdown into interactive multiple-choice quiz questions.
     */
    public function convertEssayToMultipleChoice(string $markdown, ?User $user = null): string
    {
        $prompt = <<<EOT
Anda adalah Guru Matematika & Pembuat Kuis Anak SD di RoboMath.
Tugas Anda: Ubah butir-butir soal uraian/essay berikut ini menjadi BUTIR SOAL PILIHAN GANDA (A, B, C, D) interaktif yang seru dan mudah dimengerti anak SD.

ATURAN UTAMA:
1. Pertahankan topik dan maksud pertanyaan dari setiap butir soal.
2. Buatkan 4 pilihan jawaban yang masuk akal: - A., - B., - C., - D.
3. Tentukan 1 kunci jawaban yang benar sesuai kunci jawaban asli.
4. Buatkan pembahasan singkat dan jelas.
5. DILARANG ada teks pembuka atau basa-basi robotik, langsung mulai dari "### 📝 Soal 1".

FORMAT WAJIB SETIAP SOAL:
### 📝 Soal [Nomor]
[Pertanyaan pilihan ganda ramah anak]
- A. [Pilihan A]
- B. [Pilihan B]
- C. [Pilihan C]
- D. [Pilihan D]

> **🔑 Kunci Jawaban:** [Pilihan benar, contoh: A. ...]
> **💡 Pembahasan:** [Penjelasan cara menjawab]

SOAL ASLI YANG PERLU DIUBAH:
{$markdown}
EOT;

        try {
            $response = $this->aiManager->chat($prompt, $user, 'raw');
            $clean = $this->stripIntroPreamble($response->text);
            if (! empty($clean) && preg_match('/###\s*(?:📝|🌟)?\s*Soal/i', $clean) && preg_match('/[-*]?\s*[A-D][\.\)]/i', $clean)) {
                return $clean;
            }
        } catch (\Throwable $e) {
            Log::warning('Convert essay to MCQ failed: '.$e->getMessage());
        }

        return '';
    }
}
