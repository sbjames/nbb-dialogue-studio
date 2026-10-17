<?php
declare(strict_types=1);

namespace App\AiClusterAssist;

final class ClusterResponseValidator
{
    /**
     * @param array<string,mixed> $definition
     * @param array<int,string> $lockedFields
     * @param array<string,string> $snapshots
     * @return array<string,mixed>
     */
    public function normalize(
        string $raw,
        array $definition,
        array $lockedFields = [],
        array $snapshots = [],
        string $mode = 'generate_cluster',
        ?string $targetFieldKey = null
    ): array {
        $decoded = json_decode($this->extractJsonObject($raw), true);
        if (!is_array($decoded) || array_is_list($decoded)) {
            throw new \RuntimeException('Provider returned invalid JSON.');
        }
        $message = trim((string)($decoded['message'] ?? $decoded['assistant_message'] ?? ''));
        if (mb_strlen($message) > 2400) {
            throw new \RuntimeException('Provider message exceeds the allowed length.');
        }

        $allowed = (array)$definition['fields'];
        $locked = array_flip($lockedFields);
        $seen = [];
        $warnings = [];
        $proposals = [];
        $items = $this->proposalItems($decoded);
        if (count($items) > count($allowed)) {
            throw new \RuntimeException('Provider returned too many field proposals.');
        }
        foreach ($items as $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new \RuntimeException('Each proposal must be an object.');
            }
            $fieldKey = trim((string)($item['field_key'] ?? $item['key'] ?? ''));
            if ($fieldKey === '' || !isset($allowed[$fieldKey])) {
                throw new \RuntimeException('Provider proposed an unknown cluster field.');
            }
            if (isset($seen[$fieldKey])) {
                throw new \RuntimeException('Provider proposed the same cluster field more than once.');
            }
            $seen[$fieldKey] = true;
            if (in_array($mode, ['quick_edit', 'field_chat'], true) && $fieldKey !== $targetFieldKey) {
                throw new \RuntimeException('Focused AI work returned a proposal for the wrong field.');
            }
            if (isset($locked[$fieldKey])) {
                $warnings[] = $allowed[$fieldKey]['label'] . ' was ignored because it is AI locked.';
                continue;
            }

            $field = $allowed[$fieldKey];
            $rawValue = $item['value'] ?? $item['text'] ?? $item['proposed_value'] ?? '';
            if (($field['format'] ?? 'plain_text') === 'json' && (is_array($rawValue) || is_object($rawValue))) {
                $value = json_encode($rawValue, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            } else {
                $value = str_replace(["\r\n", "\r"], "\n", (string)$rawValue);
            }
            if (($field['format'] ?? 'plain_text') === 'short_text') {
                $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);
            } else {
                $value = trim($value);
            }
            if (($field['format'] ?? 'plain_text') === 'json') {
                try {
                    json_decode($value, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    throw new \RuntimeException('Provider returned invalid JSON for a cluster field.');
                }
            }
            if (mb_strlen($value) > (int)($field['max_length'] ?? 4000)) {
                throw new \RuntimeException('Provider returned a proposal longer than the field allows.');
            }
            $baseValue = (string)($snapshots[$fieldKey] ?? '');
            if ($value === $baseValue) {
                continue;
            }
            $reason = trim((string)($item['reason'] ?? $item['rationale'] ?? ''));
            if (mb_strlen($reason) > 800) {
                throw new \RuntimeException('Provider returned an overlong field reason.');
            }
            $proposals[] = [
                'field_key' => $fieldKey,
                'label' => (string)$field['label'],
                'base_value' => $baseValue,
                'proposed_value' => $value,
                'value' => $value,
                'reason' => $reason,
                'rationale' => $reason,
            ];
        }
        if (in_array($mode, ['quick_edit', 'field_chat'], true) && count($proposals) > 1) {
            throw new \RuntimeException('Focused AI work returned more than one proposal.');
        }
        return [
            'assistant_message' => $message !== '' ? $message : 'I reviewed the cluster and prepared the changes that improve it.',
            'proposals' => $proposals,
            'warnings' => $warnings,
        ];
    }

    private function extractJsonObject(string $raw): string
    {
        $text = trim($raw);
        if (preg_match('/```(?:json)?\s*(.*?)```/is', $text, $matches)) {
            $text = trim($matches[1]);
        }
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end <= $start) {
            throw new \RuntimeException('Provider did not return a JSON object.');
        }
        return substr($text, $start, $end - $start + 1);
    }

    /** @return array<int,mixed> */
    private function proposalItems(array $decoded): array
    {
        foreach (['changes', 'proposals'] as $key) {
            if (array_key_exists($key, $decoded)) {
                if (!is_array($decoded[$key])) {
                    throw new \RuntimeException('Provider changes must be an array.');
                }
                return $decoded[$key];
            }
        }
        if (isset($decoded['fields']) && is_array($decoded['fields'])) {
            $items = [];
            foreach ($decoded['fields'] as $key => $value) {
                $items[] = is_array($value)
                    ? ['field_key' => (string)$key] + $value
                    : ['field_key' => (string)$key, 'value' => (string)$value];
            }
            return $items;
        }
        throw new \RuntimeException('Provider response must include a changes array.');
    }
}
