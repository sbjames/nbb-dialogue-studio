<?php
declare(strict_types=1);

namespace App\AiAssist;

final class OutputValidator
{
    /** @param array<string,mixed> $field @return array<int,string> */
    public function normalizeCandidates(string $text, string $outputMode, array $field): array
    {
        $text = $this->stripFences(trim($text));
        if ($text === '') {
            throw new \RuntimeException('Model returned empty content.');
        }
        if ($outputMode === 'alternatives') {
            $parts = preg_split('/\r?\n+/', $text) ?: [];
            $candidates = [];
            foreach ($parts as $part) {
                $part = trim(preg_replace('/^\s*(?:[-*]|\d+[\).:-])\s*/', '', $part) ?? $part);
                if ($part !== '') {
                    $candidates[] = $this->normalizeFieldText($part, $field);
                }
            }
            if (count($candidates) !== 3) {
                throw new \RuntimeException('Expected exactly 3 alternatives.');
            }
            return $candidates;
        }
        return [$this->normalizeFieldText($text, $field)];
    }

    /** @param array<string,mixed> $field */
    private function normalizeFieldText(string $text, array $field): string
    {
        $singleLine = !empty($field['current_value_rules']['single_line']);
        if ($singleLine) {
            $text = preg_replace('/\s*\R+\s*/', ' ', $text) ?? $text;
        }
        $max = (int)($field['max_output_length'] ?? 12000);
        if (mb_strlen($text) > $max) {
            throw new \RuntimeException('Model output exceeds the configured field length.');
        }
        if (trim($text) === '') {
            throw new \RuntimeException('Model output is empty after normalization.');
        }
        return $text;
    }

    private function stripFences(string $text): string
    {
        if (preg_match('/^```[a-zA-Z0-9_-]*\s*(.*?)\s*```$/s', $text, $matches)) {
            return trim((string)$matches[1]);
        }
        return $text;
    }
}
