<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/dialogue-generator-lib.php';

sister_site_require_admin();
dgen_ensure_schema();

header('Content-Type: application/json; charset=utf-8');

function exchange_beats_response(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function exchange_beats_parse_json(string $content): ?array
{
    $start = strpos($content, '{');
    $end = strrpos($content, '}');
    if ($start !== false && $end !== false && $end >= $start) {
        $content = substr($content, $start, $end - $start + 1);
    }
    $decoded = json_decode(trim($content), true);
    return is_array($decoded) ? $decoded : null;
}

function exchange_beats_ai_text(mixed $value, int $limit = 500): string
{
    $text = trim((string)$value);
    if ($text === '') {
        return '';
    }
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return mb_substr($text, 0, $limit - 3) . '...';
}

function exchange_beats_ai_fields(?array $row, array $fields, int $limit = 900): array
{
    $out = [];
    foreach ($fields as $field) {
        $value = exchange_beats_ai_text($row[$field] ?? '', $limit);
        if ($value !== '') {
            $out[$field] = $value;
        }
    }
    return $out;
}

function exchange_beats_ai_context(int $exchangeId, array $exchange, array $beats, array $target, string $goal): array
{
    $scene = Repository::findScene((int)$exchange['scene_id']);
    $recipe = Repository::exchangeRecipeForExchange($exchangeId);
    $dialogue = Repository::latestExchangeDialogue($exchangeId, 40);
    $lines = [];
    foreach (($dialogue['lines'] ?? []) as $line) {
        $body = exchange_beats_ai_text($line['body'] ?? '', 220);
        if ($body === '') {
            continue;
        }
        $lines[] = [
            'order' => (int)($line['line_order'] ?? 0),
            'speaker' => exchange_beats_ai_text($line['speaker'] ?? '', 80),
            'beat_key' => exchange_beats_ai_text($line['beat_key'] ?? '', 80),
            'line' => $body,
        ];
    }

    return [
        'goal' => exchange_beats_ai_text($goal, 700),
        'scene' => exchange_beats_ai_fields($scene, ['title', 'summary', 'pressure', 'emotional_core', 'entry_state', 'exit_state'], 450),
        'exchange' => exchange_beats_ai_fields($exchange, ['label', 'summary', 'local_pressure', 'emotional_core', 'entry_state', 'exit_state', 'required_pivot', 'evidence_object', 'public_witnesses', 'deadline', 'song_pressure'], 450),
        'recipe' => exchange_beats_ai_fields($recipe, ['source_recipe_title', 'recipe_title', 'title', 'use_for', 'beats_json'], 700),
        'beats' => array_map(static fn(array $beat): array => [
            'beat_key' => (string)$beat['beat_key'],
            'beat_order' => (int)$beat['beat_order'],
            'speaker_slot' => exchange_beats_ai_text($beat['speaker_slot'] ?? '', 8),
            'recipe_beat' => exchange_beats_ai_text($beat['recipe_beat'] ?? '', 280),
            'adapted_beat' => exchange_beats_ai_text($beat['adapted_beat'] ?? '', 280),
        ], $beats),
        'target_beat_keys' => array_values(array_filter(array_map(static fn(array $beat): string => (string)($beat['beat_key'] ?? ''), $target))),
        'current_dialogue' => array_slice($lines, 0, 24),
    ];
}

try {
    $payload = json_decode((string)file_get_contents('php://input'), true);
    $payload = is_array($payload) ? $payload : $_POST;
    $csrf = (string)($payload['csrf_token'] ?? '');
    if ($csrf === '' || !hash_equals(csrf_token(), $csrf)) {
        throw new RuntimeException('Invalid CSRF token.');
    }
    $action = (string)($payload['action'] ?? 'load');
    $exchangeId = (int)($payload['exchange_id'] ?? 0);
    $exchange = $exchangeId > 0 ? Repository::findExchangeById($exchangeId) : null;
    if (!$exchange) {
        throw new RuntimeException('Exchange not found.');
    }

    if ($action === 'load') {
        exchange_beats_response(['ok' => true, 'data' => [
            'exchange' => $exchange,
            'recipe' => Repository::exchangeRecipeForExchange($exchangeId),
            'beats' => Repository::exchangeBeats($exchangeId),
            'dialogue' => Repository::latestExchangeDialogue($exchangeId, 200),
        ]]);
    }

    if ($action === 'save_beats' || $action === 'apply_ai_beats') {
        $beats = is_array($payload['beats'] ?? null) ? $payload['beats'] : [];
        if (empty($payload['archive_missing'])) {
            $submitted = [];
            foreach ($beats as $beat) {
                if (is_array($beat) && !empty($beat['beat_key'])) {
                    $submitted[(string)$beat['beat_key']] = $beat;
                }
            }
            $merged = [];
            foreach (Repository::exchangeBeats($exchangeId) as $existingBeat) {
                $merged[] = $submitted[(string)$existingBeat['beat_key']] ?? $existingBeat;
                unset($submitted[(string)$existingBeat['beat_key']]);
            }
            $beats = array_merge($merged, array_values($submitted));
        }
        exchange_beats_response(['ok' => true, 'data' => [
            'beats' => Repository::saveExchangeBeats($exchangeId, $beats, 'web-ui', !empty($payload['archive_missing'])),
        ]]);
    }

    if ($action === 'preview_ai_beats') {
        $scope = (string)($payload['scope'] ?? 'single');
        $type = $scope === 'exchange' ? 'beat_rewrite_exchange' : 'beat_rewrite';
        $templateId = (int)($payload['prompt_template_id'] ?? 0);
        $template = $templateId > 0 ? row('SELECT * FROM dgen_prompt_templates WHERE id=? AND type=? AND is_active=1', [$templateId, $type]) : null;
        if (!$template) {
            $template = row('SELECT * FROM dgen_prompt_templates WHERE type=? AND is_active=1 ORDER BY is_current DESC, id ASC LIMIT 1', [$type]);
        }
        if (!$template) {
            throw new RuntimeException('No beat prompt is configured.');
        }
        $beats = Repository::exchangeBeats($exchangeId);
        $targetKey = trim((string)($payload['beat_key'] ?? ''));
        $target = $targetKey !== '' ? array_values(array_filter($beats, static fn(array $beat): bool => (string)$beat['beat_key'] === $targetKey)) : [];
        if ($scope !== 'exchange' && !$target) {
            throw new RuntimeException('The selected beat was not found.');
        }
        $context = exchange_beats_ai_context($exchangeId, $exchange, $beats, $scope === 'exchange' ? $beats : $target, trim((string)($payload['goal'] ?? '')));
        $contract = 'Return JSON only: {"beats":[{"operation":"update|insert|reorder|archive","beat_key":"existing key or null","after_beat_key":"key or null","speaker_slot":"A|B|C|D|null","adapted_beat":"text"}]}. Echo existing beat_key values. Use insert for new rows. Never infer archive from omission.';
        $systemTemplate = row('SELECT body FROM dgen_prompt_templates WHERE type="system" AND is_active=1 ORDER BY is_current DESC, id ASC LIMIT 1');
        $messages = [
            ['role' => 'system', 'content' => (string)($systemTemplate['body'] ?? 'You write playable stage dialogue.')],
            ['role' => 'user', 'content' => (string)$template['body'] . "\n\nCONTEXT JSON:\n" . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n" . $contract],
        ];
        $llm = dgen_llm_settings();
        $llm['max_tokens'] = min(max(200, (int)($llm['max_tokens'] ?? 4000)), $scope === 'exchange' ? 1800 : 700);
        $result = dgen_call_llm($llm, $messages);
        if (!$result['ok']) {
            throw new RuntimeException($result['error'] ?: 'The local LLM request failed.');
        }
        $parsed = exchange_beats_parse_json($result['content']);
        if (!$parsed || !is_array($parsed['beats'] ?? null)) {
            exchange_beats_response(['ok' => false, 'error' => 'The local LLM did not return valid beat JSON.', 'raw' => $result['content']], 422);
        }
        $known = array_fill_keys(array_map(static fn(array $beat): string => (string)$beat['beat_key'], $beats), true);
        foreach ($parsed['beats'] as $proposal) {
            $operation = is_array($proposal) ? (string)($proposal['operation'] ?? 'update') : '';
            $key = is_array($proposal) ? trim((string)($proposal['beat_key'] ?? '')) : '';
            if (!in_array($operation, ['update', 'insert', 'reorder', 'archive'], true)) {
                throw new RuntimeException('The local LLM returned an unsupported beat operation.');
            }
            if ($operation !== 'insert' && ($key === '' || !isset($known[$key]))) {
                throw new RuntimeException('The local LLM returned an unknown beat key.');
            }
        }
        exchange_beats_response(['ok' => true, 'data' => ['proposal' => $parsed['beats'], 'raw' => $result['content']]]);
    }

    throw new RuntimeException('Unknown beat action.');
} catch (Throwable $e) {
    exchange_beats_response(['ok' => false, 'error' => $e->getMessage()], 400);
}
