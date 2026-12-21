<?php

namespace App\Services;

class TranskripParserService
{
    /**
     * Parse academic transcript PDF and extract key qualification indicators.
     */
    public static function parse(string $absoluteFilePath): array
    {
        $rawText = self::extractRawText($absoluteFilePath);

        if (empty($rawText)) {
            return [
                'parsed_success' => false,
                'ipk' => null,
                'ipk_status' => null,
                'sks' => null,
                'statistika' => [
                    'found' => false,
                    'courses' => [],
                    'nilai' => null,
                    'lulus' => null,
                    'summary' => 'Tidak terdeteksi',
                ],
                'metopel' => [
                    'found' => false,
                    'courses' => [],
                    'nilai' => null,
                    'lulus' => null,
                    'summary' => 'Tidak terdeteksi',
                ],
                'semester' => null,
                'student_info' => [
                    'nama' => null,
                    'nim' => null,
                ],
                'note' => 'Dokumen transkrip berupa pindaian/scan gambar atau teks tidak terbaca langsung. Harap periksa fisik dokumen PDF.',
                'parsed_at' => now()->toIso8601String(),
            ];
        }

        // 1. Ekstrak IPK dari tabel bawah
        $ipk = self::extractIpk($rawText);

        // 2. Ekstrak Total SKS dari tabel bawah
        $sks = self::extractSks($rawText);

        // 3. Ekstrak semua mata kuliah yang mengandung kata Statistik (Statistika 1, Statistika 2, Probstat, dll)
        $statistika = self::extractCourseMatches($rawText, ['STATISTIK']);

        // 4. Ekstrak mata kuliah Metodologi Penelitian / Metopel
        $metopel = self::extractCourseMatches($rawText, ['METODOLOGI PENELITIAN', 'METODE PENELITIAN', 'METOPEL']);

        // 5. Ekstrak Semester
        $semester = self::extractSemester($rawText);

        // 6. Ekstrak Identitas Mahasiswa (Nama & NIM)
        $studentInfo = self::extractStudentInfo($rawText);

        return [
            'parsed_success' => true,
            'ipk' => $ipk,
            'ipk_status' => $ipk !== null ? ($ipk >= 2.0) : null,
            'sks' => $sks,
            'statistika' => $statistika,
            'metopel' => $metopel,
            'semester' => $semester,
            'student_info' => $studentInfo,
            'note' => 'Teks transkrip berhasil dianalisis otomatis.',
            'parsed_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Native PDF raw text extraction via stream decompression.
     */
    public static function extractRawText(string $filePath): string
    {
        if (! file_exists($filePath)) {
            return '';
        }

        $content = @file_get_contents($filePath);
        if (! $content) {
            return '';
        }

        $text = '';

        // Match all stream ... endstream blocks
        if (preg_match_all('#stream[\r\n]+(.*?)[\r\n]+endstream#s', $content, $matches)) {
            foreach ($matches[1] as $stream) {
                // Try to decompress FlateDecode streams
                $uncompressed = @gzuncompress($stream);
                if ($uncompressed === false) {
                    $uncompressed = @gzuncompress(substr($stream, 2));
                }
                if ($uncompressed === false) {
                    $uncompressed = $stream;
                }

                // Extract TJ arrays: [(text) 123 (text)] TJ
                if (preg_match_all('#\[(.*?)\]\s*TJ#s', $uncompressed, $tjMatches)) {
                    foreach ($tjMatches[1] as $tj) {
                        if (preg_match_all('#\((.*?)\)#s', $tj, $partMatches)) {
                            $text .= implode('', $partMatches[1]) . ' ';
                        }
                    }
                }

                // Extract Tj strings: (text) Tj
                if (preg_match_all('#\((.*?)\)\s*Tj#s', $uncompressed, $tjMatches)) {
                    foreach ($tjMatches[1] as $tj) {
                        $text .= $tj . ' ';
                    }
                }
            }
        }

        // Clean common PDF escape characters
        $text = str_replace(
            ['\\(', '\\)', '\\\\', '\\n', '\\r', '\\t'],
            ['(', ')', '\\', "\n", "\r", "\t"],
            $text
        );

        return trim($text);
    }

    /**
     * Helper to extract IPK from raw text (bottom section or general).
     */
    protected static function extractIpk(string $text): ?float
    {
        $patterns = [
            // E.g. "Indeks Prestasi Kumulatif (IPK) / Grade Point Average (GPA) : 3.14"
            '#(?:Indeks\s*Prestasi\s*Kumulatif|Grade\s*Point\s*Average|IP\s*Kumulatif)[^:\n\r]*[:=]\s*([0-4][.,]\d{1,2})#i',
            '#(?:IPK|I\.P\.K|GPA)\s*[:=]?\s*([0-4][.,]\d{1,2})#i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $val = str_replace(',', '.', $m[1]);
                $num = (float) $val;
                if ($num >= 0.0 && $num <= 4.0) {
                    return $num;
                }
            }
        }

        return null;
    }

    /**
     * Helper to extract total SKS from raw text (bottom section or general).
     */
    protected static function extractSks(string $text): ?int
    {
        $patterns = [
            // E.g. "Jumlah SKS / Total of Credit : 145"
            '#(?:Jumlah\s*SKS|Total\s*(?:of\s*)?Credit)[^:\n\r]*[:=]\s*(\d{1,3})#i',
            '#(?:Total\s*SKS|SKS\s*Kumulatif|SKS\s*Diperoleh|SKS\s*Lulus)\s*[:=]?\s*(\d{2,3})#i',
            '#(?:SKS|Kredit)\s*[:=]?\s*(\d{2,3})\s*(?:SKS|Kredit)?#i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $num = (int) $m[1];
                if ($num >= 10 && $num <= 180) {
                    return $num;
                }
            }
        }

        return null;
    }

    /**
     * Extract all matching courses by keywords with course number, title, semester, SKS, and grade.
     *
     * @param string $text
     * @param array<string> $keywords
     * @return array
     */
    protected static function extractCourseMatches(string $text, array $keywords): array
    {
        $courses = [];
        $uniqueKeys = [];

        foreach ($keywords as $keyword) {
            $offset = 0;
            while (($pos = stripos($text, $keyword, $offset)) !== false) {
                // Look backwards up to 45 chars for row number & any uppercase title prefix
                // e.g. "33 " or "21 PROBABILITAS DAN "
                $start = max(0, $pos - 45);
                $before = substr($text, $start, $pos - $start);

                $courseNo = null;
                $namePrefix = '';
                if (preg_match('#\b(\d{1,2})\s+([A-Z\s&()/-]*)$#', $before, $mNo)) {
                    $courseNo = (int) $mNo[1];
                    $namePrefix = trim($mNo[2]);
                }

                // Look forward up to 80 chars for course name suffix, semester, SKS, grade
                // e.g. "STATISTIKA 1 3 3 B" or "METODOLOGI PENELITIAN 7 2 AB"
                $forward = substr($text, $pos, 80);

                if (preg_match('#^([A-Z0-9\s&()/-]*?)\s+(\d{1,2})\s+(\d{1,2})\s+(A|AB|B|BC|C|CD|D|E|[A-E][+-]?)\b#', $forward, $mFwd)) {
                    $fullName = trim(($namePrefix ? $namePrefix . ' ' : '') . $mFwd[1]);
                    $fullName = preg_replace('/\s+/', ' ', $fullName);
                    $sem = (int) $mFwd[2];
                    $sks = (int) $mFwd[3];
                    $grade = strtoupper(trim($mFwd[4]));
                    $isLulus = ! in_array($grade, ['D', 'E', 'T']);

                    $key = $courseNo . '_' . $fullName;
                    if (! isset($uniqueKeys[$key])) {
                        $uniqueKeys[$key] = true;
                        $courses[] = [
                            'no' => $courseNo,
                            'nama' => $fullName,
                            'semester' => $sem,
                            'sks' => $sks,
                            'nilai' => $grade,
                            'lulus' => $isLulus,
                        ];
                    }

                    $offset = $pos + strlen($mFwd[0]);
                } else {
                    $offset = $pos + strlen($keyword);
                }
            }
        }

        if (empty($courses)) {
            return [
                'found' => false,
                'courses' => [],
                'nilai' => null,
                'lulus' => null,
                'summary' => 'Tidak terdeteksi di transkrip',
            ];
        }

        $summaries = array_map(fn($c) => "{$c['nama']} ({$c['nilai']})", $courses);
        $allPassed = ! in_array(false, array_column($courses, 'lulus'), true);
        $atLeastOnePassed = in_array(true, array_column($courses, 'lulus'), true);
        $grades = implode(', ', array_column($courses, 'nilai'));

        return [
            'found' => true,
            'courses' => $courses,
            'nilai' => $grades,
            'lulus' => $atLeastOnePassed,
            'all_lulus' => $allPassed,
            'summary' => implode('; ', $summaries),
        ];
    }

    /**
     * Helper to extract semester (from courses or header).
     */
    protected static function extractSemester(string $text): ?int
    {
        // 1. Check max semester in course list
        if (preg_match_all('#\b[A-Z0-9\s&()/-]{3,40}?\s+(\d{1,2})\s+(\d{1,2})\s+(A|AB|B|BC|C|CD|D|E|[A-E][+-]?)\b#', $text, $matches)) {
            $semesters = array_filter(array_map('intval', $matches[1]), fn($s) => $s >= 1 && $s <= 14);
            if (! empty($semesters)) {
                return max($semesters);
            }
        }

        // 2. Fallback to direct label
        if (preg_match('#(?:Semester|Smt)\s*[:=]?\s*(\d{1,2})#i', $text, $m)) {
            $num = (int) $m[1];
            if ($num >= 1 && $num <= 14) {
                return $num;
            }
        }

        return null;
    }

    /**
     * Helper to extract student identity (Nama & NIM) from transcript header.
     */
    protected static function extractStudentInfo(string $text): array
    {
        $nama = null;
        $nim = null;

        if (preg_match('#Nama\s*[:=]\s*([A-Z\s.,\'-]+?)\s+(?:Nomor\s*Pokok\s*Mahasiswa|NIM|NPP|Name)\b#i', $text, $m)) {
            $nama = trim(preg_replace('/\s+/', ' ', $m[1]));
        }

        if (preg_match('#(?:Nomor\s*Pokok\s*Mahasiswa|NIM|NPP)[^:]*:\s*([A-Z0-9.-]+)#i', $text, $m)) {
            $nim = trim($m[1]);
        }

        return [
            'nama' => $nama,
            'nim' => $nim,
        ];
    }
}
