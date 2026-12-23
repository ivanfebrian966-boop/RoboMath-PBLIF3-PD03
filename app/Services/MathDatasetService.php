<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class MathDatasetService
{
    /** Path to the Excel dataset relative to base_path(). */
    protected string $datasetPath;

    /** Cache TTL in seconds (24 hours). */
    protected int $cacheTtl = 86400;

    public function __construct()
    {
        $this->datasetPath = base_path('Dataset_Inventarisasi_Soal_Matematika_SD.xlsx');
    }

    /**
     * Return all dataset rows as an array of associative arrays.
     *
     * @return list<array{
     *     Grade: string,
     *     Material: string,
     *     QuestionForm: string,
     *     QuestionContext: string,
     *     AnswerForm: string,
     *     CognitiveLevel: string,
     *     Evidence: string
     * }>
     */
    public function all(): array
    {
        return Cache::remember('math_dataset_rows_grade3_v1', $this->cacheTtl, fn () => array_values(array_filter(
            $this->parseXlsx(),
            fn (array $row): bool => strtolower(trim($row['Grade'] ?? '')) === 'grade 3'
        )));
    }

    /**
     * Return the flat list of unique material (topic) names from the dataset.
     *
     * @return list<string>
     */
    public function materials(): array
    {
        return Cache::remember('math_dataset_materials_grade3_v1', $this->cacheTtl, function () {
            $materials = array_unique(array_column($this->all(), 'Material'));
            sort($materials);

            return array_values($materials);
        });
    }

    /**
     * Return topics grouped by grade level.
     *
     * @return array<string, list<string>>
     */
    public function materialsByGrade(): array
    {
        return Cache::remember('math_dataset_by_grade_grade3_v1', $this->cacheTtl, function () {
            $grouped = [];

            foreach ($this->all() as $row) {
                $grade = $row['Grade'];
                $material = $row['Material'];

                if (! isset($grouped[$grade])) {
                    $grouped[$grade] = [];
                }

                if (! in_array($material, $grouped[$grade], true)) {
                    $grouped[$grade][] = $material;
                }
            }

            ksort($grouped);

            return $grouped;
        });
    }

    /**
     * Build the Grade 3 book topics for injection into AI prompts.
     */
    public function buildTopicListForPrompt(): string
    {
        $chapters = config('curriculum.chapters', []);
        $lines = ['Kelas 3 SD:'];

        foreach ($chapters as $chapter) {
            $lines[] = '- '.$chapter['title'];
            foreach ($chapter['subtopics'] as $subtopic) {
                $lines[] = '  - '.$subtopic;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Determine whether the given text appears to be math-related, based on keywords
     * extracted from the official dataset's material names and common math vocabulary.
     *
     * Returns true when the text contains at least $threshold matching math keywords.
     */
    public function isMathRelated(string $text, int $threshold = 2): bool
    {
        if (empty(trim($text))) {
            return false;
        }

        $lowerText = mb_strtolower($text);

        // Generic words that appear in non-math subjects (e.g. IMK, reports, general quizzes)
        $ambiguousWords = [
            'data', 'tabel', 'gambar', 'kalimat', 'bentuk', 'unsur', 'bagian',
            'soal', 'latihan', 'kuis', 'ujian', 'ulangan', 'waktu', 'posisi',
            'skala', 'faktor', 'akar', 'pola', 'benda', 'utuh', 'kumpulan',
            'mengenal', 'mengenali', 'penyajian', 'menyajikan', 'cara', 'melakukan',
            'membandingkan', 'mengurutkan', 'urutan', 'maju', 'mundur',
        ];

        // Build keyword list from dataset materials (cached alongside dataset)
        $datasetKeywords = Cache::remember('math_dataset_keywords_grade3_v1', $this->cacheTtl, function () {
            $keywords = [];
            foreach ($this->materials() as $material) {
                $words = preg_split('/[\s,\-\/]+/u', mb_strtolower($material), -1, PREG_SPLIT_NO_EMPTY);
                foreach ($words as $word) {
                    if (mb_strlen($word) >= 4) {
                        $keywords[] = $word;
                    }
                }
            }

            return array_values(array_unique($keywords));
        });

        // Core math vocabulary always checked regardless of dataset
        $coreKeywords = [
            'matematika', 'matematik', 'aritmetika', 'bilangan', 'berhitung', 'menghitung',
            'penjumlahan', 'menjumlahkan', 'pengurangan', 'mengurangi', 'perkalian', 'mengalikan',
            'pembagian', 'membagi', 'pecahan', 'pembilang', 'penyebut', 'setengah', 'seperempat',
            'sepertiga', 'desimal', 'persen', 'geometri', 'bangun datar', 'bangun ruang',
            'luas', 'keliling', 'volume', 'sudut', 'derajat', 'lancip', 'tumpul', 'siku-siku',
            'segitiga', 'persegi', 'persegi panjang', 'lingkaran', 'trapesium', 'jajar genjang',
            'belah ketupat', 'layang-layang', 'kubus', 'balok', 'tabung', 'kerucut', 'prisma',
            'limas', 'bola', 'rusuk', 'titik sudut', 'simetri', 'diagram batang', 'diagram garis',
            'diagram gambar', 'diagram turus', 'turus', 'piktogram', 'rata-rata', 'mean',
            'median', 'modus', 'kpk', 'fpb', 'prima', 'kelipatan', 'pangkat', 'koordinat',
            'rasio', 'proporsi', 'peluang', 'aljabar', 'persamaan', 'pertidaksamaan',
            'garis bilangan', 'nilai tempat', 'ratusan', 'puluhan', 'satuan', 'ribuan',
            'selisih', 'kalimat matematika', 'soal cerita', 'pola bilangan', 'satuan panjang',
            'satuan berat', 'satuan waktu', 'kilogram', 'gram', 'sentimeter', 'meter',
            'kilometer', 'jam', 'menit', 'detik', 'rupiah', 'waktu', 'berat', 'panjang',
        ];

        $filteredDatasetKeywords = array_diff($datasetKeywords, $ambiguousWords);
        $allKeywords = array_values(array_unique(array_merge($coreKeywords, $filteredDatasetKeywords)));

        $hits = 0;
        foreach ($allKeywords as $keyword) {
            if (preg_match('/\b'.preg_quote($keyword, '/').'\b/u', $lowerText)) {
                $hits++;
                if ($hits >= $threshold) {
                    return true;
                }
            }
        }

        // Count explicit solved/unsolved arithmetic expressions, fractions, and math units
        $solvedCount = preg_match_all('/\d+\s*[+\-×x*÷\/:]\s*\d+\s*=\s*\d+/u', $lowerText) ?: 0;
        $exprCount = preg_match_all('/(?:\b\d+\s*[+\-×x*÷:]\s*\d+\b|\b\d+\s*\/\s*\d+\b|\b\d+(?:[.,]\d+)?\s*(?:cm|mm|dm|km|kg|gram|ons|liter|ml|%)\b)/u', $lowerText) ?: 0;

        if ($solvedCount >= 1 && $hits >= 1) {
            return true;
        }

        if ($exprCount >= 3 && $hits >= 1) {
            return true;
        }

        return false;
    }

    /**
     * Flush all cached dataset data (call after replacing the Excel file).
     */
    public function flushCache(): void
    {
        Cache::forget('math_dataset_rows_grade3_v1');
        Cache::forget('math_dataset_materials');
        Cache::forget('math_dataset_materials_grade3_v1');
        Cache::forget('math_dataset_by_grade');
        Cache::forget('math_dataset_by_grade_grade3_v1');
        Cache::forget('math_dataset_keywords_grade3_v1');
    }

    /**
     * Parse the .xlsx file using ZipArchive + shared-strings XML (no external library).
     *
     * @return list<array<string, string>>
     */
    protected function parseXlsx(): array
    {
        if (! file_exists($this->datasetPath)) {
            Log::warning('MathDatasetService: dataset file not found at '.$this->datasetPath);

            return [];
        }

        $zip = new ZipArchive;
        if ($zip->open($this->datasetPath) !== true) {
            Log::error('MathDatasetService: cannot open dataset xlsx file.');

            return [];
        }

        // 1. Load shared strings table
        $sharedStrings = [];
        $ssIndex = $zip->locateName('xl/sharedStrings.xml');
        if ($ssIndex !== false) {
            $ssXml = $zip->getFromIndex($ssIndex);
            if ($ssXml) {
                $sharedStrings = $this->parseSharedStrings($ssXml);
            }
        }

        // 2. Load the first worksheet
        $wsIndex = $zip->locateName('xl/worksheets/sheet1.xml');
        $wsXml = $wsIndex !== false ? $zip->getFromIndex($wsIndex) : false;
        $zip->close();

        if (! $wsXml) {
            Log::error('MathDatasetService: sheet1.xml not found in dataset xlsx.');

            return [];
        }

        return $this->parseWorksheet($wsXml, $sharedStrings);
    }

    /**
     * Parse sharedStrings.xml into an indexed array of string values.
     *
     * @return list<string>
     */
    protected function parseSharedStrings(string $xml): array
    {
        $strings = [];

        try {
            $dom = new \DOMDocument;
            @$dom->loadXML($xml);
            $siNodes = $dom->getElementsByTagName('si');

            foreach ($siNodes as $si) {
                $tNodes = $si->getElementsByTagName('t');
                $value = '';
                foreach ($tNodes as $t) {
                    $value .= $t->nodeValue;
                }
                $strings[] = $value;
            }
        } catch (\Throwable $e) {
            Log::warning('MathDatasetService: error parsing sharedStrings.xml — '.$e->getMessage());
        }

        return $strings;
    }

    /**
     * Parse sheet1.xml into rows of associative arrays keyed by header names.
     *
     * @param  list<string>  $sharedStrings
     * @return list<array<string, string>>
     */
    protected function parseWorksheet(string $xml, array $sharedStrings): array
    {
        $rows = [];
        $headers = [];

        try {
            $dom = new \DOMDocument;
            @$dom->loadXML($xml);

            $rowNodes = $dom->getElementsByTagName('row');

            foreach ($rowNodes as $rowNode) {
                /** @var \DOMElement $rowNode */
                $rowIndex = (int) $rowNode->getAttribute('r');
                $cells = [];

                $cNodes = $rowNode->getElementsByTagName('c');
                foreach ($cNodes as $cNode) {
                    /** @var \DOMElement $cNode */
                    $cellRef = $cNode->getAttribute('r');
                    $type = $cNode->getAttribute('t');
                    $vNode = $cNode->getElementsByTagName('v')->item(0);
                    $rawValue = $vNode ? $vNode->nodeValue : '';

                    preg_match('/^([A-Z]+)/', $cellRef, $colMatch);
                    $colLetter = $colMatch[1] ?? 'A';
                    $colIndex = $this->columnLetterToIndex($colLetter);

                    if ($type === 's') {
                        $cells[$colIndex] = $sharedStrings[(int) $rawValue] ?? '';
                    } else {
                        $cells[$colIndex] = $rawValue;
                    }
                }

                if ($rowIndex === 1) {
                    $headers = $cells;
                } else {
                    if (empty($cells)) {
                        continue;
                    }

                    $assoc = [];
                    foreach ($headers as $colIdx => $headerName) {
                        $rawHeader = trim((string) $headerName);
                        $key = $this->normaliseHeader($rawHeader);
                        $assoc[$key] = trim((string) ($cells[$colIdx] ?? ''));
                    }

                    if (array_filter($assoc) !== []) {
                        $rows[] = $assoc;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('MathDatasetService: error parsing sheet1.xml — '.$e->getMessage());
        }

        return $rows;
    }

    /**
     * Convert spreadsheet column letters (A, B, ..., Z, AA, AB, ...) to 0-based integer index.
     */
    protected function columnLetterToIndex(string $letters): int
    {
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    /**
     * Normalise Excel header names to short PHP-friendly keys.
     */
    protected function normaliseHeader(string $header): string
    {
        return match (true) {
            str_contains($header, 'Grade') => 'Grade',
            str_contains($header, 'Material') => 'Material',
            str_contains($header, 'Question Form') || $header === 'QF' => 'QuestionForm',
            str_contains($header, 'Question Context') || $header === 'QC' => 'QuestionContext',
            str_contains($header, 'Answer Form') || $header === 'AF' => 'AnswerForm',
            str_contains($header, 'Cognitive') || $header === 'CL' => 'CognitiveLevel',
            str_contains($header, 'Evidence') => 'Evidence',
            default => $header,
        };
    }
}
