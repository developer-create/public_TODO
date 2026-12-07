<?php

namespace App\Services;

use ZipArchive;

class ResumeParserService
{
    /**
     * Extract plain text from a PDF, DOCX, or DOC resume file.
     */
    public function extractText(string $filePath, string $extension): string
    {
        $ext = strtolower(trim($extension));

        if ($ext === 'docx') {
            return $this->extractDocxText($filePath);
        }
        if ($ext === 'pdf') {
            return $this->extractPdfText($filePath);
        }
        if ($ext === 'doc') {
            return $this->extractLegacyDocText($filePath);
        }

        return @file_get_contents($filePath) ?: '';
    }

    /**
     * Extract structured candidate fields from raw resume text.
     */
    public function parseFields(string $rawText): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $rawText);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), function ($l) {
            return $l !== '';
        }));

        $email = $this->extractEmail($text);
        $mobile = $this->extractMobile($text);
        [$firstName, $lastName] = $this->extractName($lines, $email);
        $linkedin = $this->extractLinkedin($text);
        $portfolio = $this->extractPortfolio($text, $linkedin);
        $experience = $this->extractExperience($text);
        $currentCompany = $this->extractCurrentCompany($text);
        $noticePeriod = $this->extractNoticePeriod($text);
        $currentSalary = $this->extractSalary($text, 'current');
        $expectedSalary = $this->extractSalary($text, 'expected');
        $skills = $this->extractSkills($text);
        $summary = $this->extractSummary($lines);

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'mobile' => $mobile,
            'total_experience' => $experience,
            'current_company' => $currentCompany,
            'notice_period' => $noticePeriod,
            'current_salary' => $currentSalary,
            'expected_salary' => $expectedSalary,
            'linkedin_url' => $linkedin,
            'portfolio_url' => $portfolio,
            'skills' => $skills,
            'cover_letter' => $summary,
        ];
    }

    protected function extractDocxText(string $filePath): string
    {
        if (! class_exists(ZipArchive::class)) {
            return '';
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return '';
        }

        $parts = ['word/header1.xml', 'word/header2.xml', 'word/document.xml'];
        $out = [];

        foreach ($parts as $entry) {
            $xml = $zip->getFromName($entry);
            if ($xml === false) {
                continue;
            }
            $xml = str_replace(['</w:p>', '</w:tr>', '<w:br/>', '<w:br />'], "\n", $xml);
            $xml = str_replace(['</w:tc>', '<w:tab/>', '<w:tab />'], '  ', $xml);
            $plain = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
            $out[] = $plain;
        }

        $zip->close();

        return implode("\n", $out);
    }

    protected function extractPdfText(string $filePath): string
    {
        $content = @file_get_contents($filePath);
        if ($content === false || $content === '') {
            return '';
        }

        $chunks = [];

        // Extract all stream ... endstream blocks
        if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]*endstream/s', $content, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = @gzinflate(substr($stream, 2));
                }
                if ($decoded === false) {
                    $decoded = $stream;
                }

                // Extract PDF text objects (BT ... ET)
                if (preg_match_all('/BT\s*(.*?)\s*ET/s', $decoded, $btMatches)) {
                    foreach ($btMatches[1] as $bt) {
                        $extracted = $this->parsePdfTextBlock($bt);
                        if ($extracted !== '') {
                            $chunks[] = $extracted;
                        }
                    }
                }
            }
        }

        $text = implode("\n", $chunks);
        $text = preg_replace('/[^\P{C}\n\t]+/u', ' ', $text);

        return trim($text);
    }

    protected function parsePdfTextBlock(string $bt): string
    {
        $out = '';
        // Match literal strings (...) Tj, arrays [...] TJ, or hex strings <...> Tj
        $pattern = '/(\((?:\\\\.|[^\\\\()])*\)\s*Tj|\[(?:[^\[\]]|\((?:\\\\.|[^\\\\()])*\))*\]\s*TJ|<[0-9A-Fa-f\s]+>\s*Tj|T\*|\bTd\b|\bTD\b)/s';
        if (preg_match_all($pattern, $bt, $tokens)) {
            foreach ($tokens[0] as $tok) {
                if ($tok === 'T*' || $tok === 'Td' || $tok === 'TD') {
                    $out .= "\n";
                } elseif (substr($tok, -2) === 'Tj' && $tok[0] === '(') {
                    $inner = substr($tok, 1, strrpos($tok, ')') - 1);
                    $out .= $this->decodePdfLiteral($inner).' ';
                } elseif (substr($tok, -2) === 'Tj' && $tok[0] === '<') {
                    $hex = preg_replace('/[^0-9A-Fa-f]/', '', substr($tok, 1, strrpos($tok, '>') - 1));
                    $out .= $this->decodePdfHex($hex).' ';
                } elseif (substr($tok, -2) === 'TJ' && $tok[0] === '[') {
                    if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)|<[0-9A-Fa-f\s]+>/s', $tok, $parts)) {
                        foreach ($parts[0] as $p) {
                            if ($p[0] === '(') {
                                $out .= $this->decodePdfLiteral(substr($p, 1, -1));
                            } else {
                                $out .= $this->decodePdfHex(preg_replace('/[^0-9A-Fa-f]/', '', substr($p, 1, -1)));
                            }
                        }
                        $out .= ' ';
                    }
                }
            }
        }

        return trim($out);
    }

    protected function decodePdfLiteral(string $s): string
    {
        $s = str_replace(['\\n', '\\r', '\\t', '\\(', '\\)', '\\\\'], ["\n", "\r", "\t", '(', ')', '\\'], $s);
        $s = preg_replace_callback('/\\\\([0-7]{1,3})/', function ($m) {
            return chr(octdec($m[1]));
        }, $s);

        return $s;
    }

    protected function decodePdfHex(string $hex): string
    {
        if ($hex === '') {
            return '';
        }
        if (strlen($hex) % 2 !== 0) {
            $hex .= '0';
        }
        $bin = @hex2bin($hex);
        if ($bin === false) {
            return '';
        }
        // UTF-16BE detection
        if (substr($bin, 0, 2) === "\xFE\xFF" || (strlen($bin) >= 4 && $bin[0] === "\x00")) {
            $converted = @mb_convert_encoding($bin, 'UTF-8', 'UTF-16BE');

            return $converted !== false ? $converted : '';
        }

        return preg_replace('/[^\x20-\x7E\n]/', '', $bin);
    }

    protected function extractLegacyDocText(string $filePath): string
    {
        $bin = @file_get_contents($filePath);
        if ($bin === false) {
            return '';
        }
        if (preg_match_all('/[\x20-\x7E\r\n]{5,}/', $bin, $m)) {
            return implode("\n", $m[0]);
        }

        return '';
    }

    protected function extractEmail(string $text): string
    {
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $m)) {
            return strtolower(trim($m[0]));
        }

        return '';
    }

    protected function extractMobile(string $text): string
    {
        // Prefer +91 or 10-digit Indian mobile numbers
        if (preg_match('/(?:\+91[\s\-]?|0)?([6-9]\d{4}[\s\-]?\d{5})\b/', $text, $m)) {
            return preg_replace('/\D+/', '', $m[1]);
        }
        if (preg_match('/(?:\+\d{1,3}[\s\-]?)?\(?\d{3,4}\)?[\s\-]?\d{3,4}[\s\-]?\d{3,4}/', $text, $m)) {
            $digits = preg_replace('/\D+/', '', $m[0]);
            if (strlen($digits) >= 10 && strlen($digits) <= 13) {
                return strlen($digits) > 10 ? substr($digits, -10) : $digits;
            }
        }

        return '';
    }

    protected function extractName(array $lines, string $email): array
    {
        // Check explicit "Name:" label first
        foreach (array_slice($lines, 0, 15) as $line) {
            if (preg_match('/^(?:full\s*)?name\s*[:\-]\s*([A-Za-z][A-Za-z\.\'\s]{1,50})$/i', $line, $m)) {
                return $this->splitName($m[1]);
            }
        }

        $skipPattern = '/\b(resume|curriculum|vitae|cv|profile|summary|objective|contact|phone|mobile|email|address|experience|education|skills|developer|engineer|manager|designer|executive|intern|analyst|specialist|consultant)\b/i';

        foreach (array_slice($lines, 0, 8) as $line) {
            if (strpos($line, '@') !== false || preg_match('/\d{4,}/', $line) || preg_match('/https?:\/\//i', $line)) {
                continue;
            }
            $clean = trim(preg_replace('/[^A-Za-z\s\.]/', ' ', $line));
            $clean = preg_replace('/\s+/', ' ', $clean);
            if ($clean === '' || preg_match($skipPattern, $clean)) {
                continue;
            }
            $words = explode(' ', $clean);
            if (count($words) >= 2 && count($words) <= 4 && strlen($clean) <= 45) {
                return $this->splitName($clean);
            }
        }

        // Fallback: derive from email local part
        if ($email !== '' && strpos($email, '@') !== false) {
            $local = explode('@', $email)[0];
            $local = preg_replace('/\d+/', '', $local);
            $parts = array_values(array_filter(preg_split('/[._\-]+/', $local)));
            if (count($parts) >= 2) {
                return [ucfirst(strtolower($parts[0])), ucfirst(strtolower($parts[1]))];
            } elseif (count($parts) === 1 && strlen($parts[0]) >= 2) {
                return [ucfirst(strtolower($parts[0])), ''];
            }
        }

        return ['', ''];
    }

    protected function splitName(string $name): array
    {
        $parts = array_values(array_filter(preg_split('/\s+/', trim($name))));
        if (empty($parts)) {
            return ['', ''];
        }
        $first = ucfirst(strtolower(array_shift($parts)));
        $last = ! empty($parts) ? ucwords(strtolower(implode(' ', $parts))) : '';

        return [$first, $last];
    }

    protected function extractLinkedin(string $text): string
    {
        if (preg_match('/(?:https?:\/\/)?(?:www\.)?linkedin\.com\/in\/[A-Za-z0-9\-_%]+/i', $text, $m)) {
            $url = trim($m[0], ".,;) ");

            return stripos($url, 'http') === 0 ? $url : 'https://'.$url;
        }

        return '';
    }

    protected function extractPortfolio(string $text, string $linkedin): string
    {
        if (preg_match('/(?:https?:\/\/)?(?:www\.)?(?:github\.com|behance\.net|dribbble\.com|gitlab\.com)\/[A-Za-z0-9\-_\/.%]+/i', $text, $m)) {
            $url = trim($m[0], ".,;) ");

            return stripos($url, 'http') === 0 ? $url : 'https://'.$url;
        }
        if (preg_match_all('/https?:\/\/[A-Za-z0-9.\-]+\.[A-Za-z]{2,}(?:\/[^\s,)]*)?/i', $text, $matches)) {
            foreach ($matches[0] as $u) {
                $u = trim($u, ".,;) ");
                if (stripos($u, 'linkedin.com') === false && $u !== $linkedin) {
                    return $u;
                }
            }
        }

        return '';
    }

    protected function extractExperience(string $text): string
    {
        if (preg_match('/(?:total\s*)?experience\s*[:\-]?\s*(\d+(?:\.\d+)?\s*\+?\s*(?:years?|yrs?|months?|mos?))/i', $text, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/(\d+(?:\.\d+)?\s*\+?\s*(?:years?|yrs?|months?|mos?))\s+(?:of\s+)?(?:relevant\s+|work\s+|total\s+)?experience/i', $text, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/\b(\d+(?:\.\d+)?\s*\+?\s*(?:years?|yrs?))\s+(?:in|working)\b/i', $text, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/\bfresher\b/i', $text)) {
            return 'Fresher';
        }

        return '';
    }

    protected function extractCurrentCompany(string $text): string
    {
        if (preg_match('/(?:current\s*(?:company|employer|organization))\s*[:\-]\s*([^\n]{2,60})/i', $text, $m)) {
            return trim($m[1]);
        }

        return '';
    }

    protected function extractNoticePeriod(string $text): string
    {
        if (preg_match('/notice\s*period\s*[:\-]?\s*(immediate(?:ly)?|\d+\s*(?:days?|months?|weeks?))/i', $text, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/\bimmediate\s*joiner\b/i', $text)) {
            return 'Immediate';
        }

        return '';
    }

    protected function extractSalary(string $text, string $type): string
    {
        $prefix = $type === 'expected' ? 'expected' : 'current';
        if (preg_match('/'.$prefix.'\s*(?:ctc|salary|package)\s*[:\-]?\s*([₹$Rs\.\s]*[\d,\.]+\s*(?:LPA|Lakhs?|K|\/month|per\s*month|per\s*annum)?)/i', $text, $m)) {
            return trim($m[1]);
        }

        return '';
    }

    protected function extractSkills(string $text): string
    {
        $catalog = [
            'PHP', 'Laravel', 'CodeIgniter', 'Symfony', 'WordPress', 'JavaScript', 'TypeScript',
            'React', 'Vue.js', 'Angular', 'Next.js', 'Node.js', 'Express.js', 'jQuery', 'HTML', 'CSS',
            'Tailwind CSS', 'Bootstrap', 'Python', 'Django', 'Flask', 'FastAPI', 'Java', 'Spring Boot',
            'C++', 'C#', '.NET', 'Flutter', 'React Native', 'Android', 'iOS', 'Swift', 'Kotlin',
            'MySQL', 'PostgreSQL', 'MongoDB', 'Redis', 'SQL', 'REST API', 'GraphQL', 'Git', 'GitHub',
            'Docker', 'Kubernetes', 'AWS', 'Azure', 'Linux', 'CI/CD', 'Machine Learning', 'Deep Learning',
            'AI', 'NLP', 'LLM', 'Data Analysis', 'Power BI', 'Tableau', 'Excel', 'MS Office',
            'SEO', 'SEM', 'Google Ads', 'Meta Ads', 'Facebook Ads', 'Google Analytics', 'Social Media Marketing',
            'Digital Marketing', 'Content Writing', 'Copywriting', 'Email Marketing', 'WhatsApp Marketing',
            'Photoshop', 'Illustrator', 'CorelDRAW', 'Canva', 'Figma', 'Adobe XD', 'InDesign',
            'Premiere Pro', 'After Effects', 'DaVinci Resolve', 'Video Editing', 'Motion Graphics',
            'HR', 'Recruitment', 'Payroll', 'Tally', 'Accounting', 'CRM', 'Sales', 'Communication', 'Project Management',
        ];

        $found = [];
        foreach ($catalog as $skill) {
            $escaped = preg_quote($skill, '/');
            if (preg_match('/(?<![A-Za-z0-9])'.$escaped.'(?![A-Za-z0-9])/i', $text)) {
                $found[] = $skill;
            }
        }

        return implode(', ', array_slice(array_values(array_unique($found)), 0, 15));
    }

    protected function extractSummary(array $lines): string
    {
        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            if (preg_match('/^(?:professional\s+|career\s+)?(?:summary|objective|profile|about\s*me)\s*:?$/i', $lines[$i])) {
                $buf = [];
                for ($j = $i + 1; $j < min($count, $i + 5); $j++) {
                    if (preg_match('/^(?:experience|work\s+history|education|skills|projects|certifications)\b/i', $lines[$j])) {
                        break;
                    }
                    $buf[] = $lines[$j];
                }
                if (! empty($buf)) {
                    return mb_substr(implode(' ', $buf), 0, 400);
                }
            }
        }

        return '';
    }
}
