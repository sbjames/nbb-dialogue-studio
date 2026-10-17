<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/includes/dialogue-generator-lib.php';

if (!is_installed()) {
    json_response(['ok' => false, 'error' => 'Application is not installed.'], 503);
}
if (!is_admin_logged_in()) {
    json_response(['ok' => false, 'error' => 'Authentication required.'], 401);
}

$payload = read_json_body();
$token = (string)($payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if ($token === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    json_response(['ok' => false, 'error' => 'Invalid CSRF token.'], 403);
}

dgen_ensure_schema();

function dgen_speaker_map_text(array $speakers): string
{
    $lines = [];
    foreach (['A', 'B', 'C', 'D'] as $slot) {
        $speaker = $speakers[$slot] ?? null;
        if (!is_array($speaker) || trim((string)($speaker['name'] ?? '')) === '' || empty($speaker['include'])) {
            continue;
        }
        $line = 'Speaker ' . $slot . ' = ' . trim((string)$speaker['name']);
        if (trim((string)($speaker['role'] ?? '')) !== '') {
            $line .= ' (role: ' . trim((string)$speaker['role']) . ')';
        }
        $lines[] = $line;
        if (trim((string)($speaker['context'] ?? '')) !== '') {
            $lines[] = trim((string)$speaker['context']);
        }
    }
    return implode("\n", $lines);
}

function dgen_context_stack_text(array $stack): string
{
    $parts = [];
    foreach ($stack as $item) {
        if (!is_array($item) || empty($item['include'])) {
            continue;
        }
        $parts[] = '[' . (string)($item['type'] ?? 'context') . '] ' . (string)($item['title'] ?? '') . "\n" . trim((string)($item['text'] ?? ''));
    }
    return implode("\n\n", $parts);
}

function dgen_lines_text(array $lines, bool $lockedOnly = false): string
{
    $out = [];
    foreach ($lines as $line) {
        if (!is_array($line) || ($lockedOnly && empty($line['locked']))) {
            continue;
        }
        $row = '[' . (string)($line['speaker_slot'] ?? '?') . '] ' . (string)($line['speaker'] ?? '')
            . ((string)($line['beat'] ?? '') !== '' ? ' — ' . (string)$line['beat'] : '')
            . (!empty($line['locked']) ? ' (LOCKED)' : '') . ': ' . (string)($line['text'] ?? '');
        $out[] = $row;
    }
    return implode("\n", $out);
}

function dgen_output_contract(): string
{
    return "Return ONLY valid JSON. No markdown, no commentary. Format:\n"
        . '{"title":"Exchange title","lines":[{"beat_key":"exact supplied beat_key","speaker_slot":"A","speaker":"Name","beat":"exact adapted beat","text":"Line text.","locked":false}],"notes":"Brief explanation."}'
        . "\nReturn exactly one line for every supplied active beat_key, in the same order. Never invent, omit, or duplicate a beat_key. Stage directions must be their own beat with Stage Directions as the speaker; put that direction in text. Never return action or stage_direction.";
}

function dgen_lines_for_editor(array $rows): array
{
    $speakerSlots = [];
    $nextSlot = 0;
    $slots = ['A', 'B', 'C', 'D'];
    $lines = [];
    foreach ($rows as $row) {
        $speaker = trim((string)($row['speaker'] ?? ''));
        if ($speaker !== '' && !isset($speakerSlots[$speaker])) {
            $speakerSlots[$speaker] = $slots[$nextSlot] ?? 'D';
            $nextSlot += 1;
        }
        $text = trim((string)($row['body'] ?? $row['text'] ?? ''));
        if ($text === '') {
            continue;
        }
        $locked = !empty($row['is_locked']) || !empty($row['locked']);
        $storedSlot = strtoupper(trim((string)($row['speaker_slot'] ?? '')));
        $lines[] = [
            'exchange_beat_id' => (int)($row['exchange_beat_id'] ?? 0),
            'beat_key' => (string)($row['beat_key'] ?? ''),
            'speaker_slot' => in_array($storedSlot, $slots, true) ? $storedSlot : ($speaker !== '' ? ($speakerSlots[$speaker] ?? 'A') : 'A'),
            'speaker' => $speaker,
            'beat' => trim((string)($row['beat_label'] ?? $row['beat'] ?? '')),
            'text' => $text,
            'action' => '',
            'locked' => $locked,
            'status' => $locked ? 'locked' : 'generated',
        ];
    }
    return $lines;
}

function dgen_template_body(array $payload, string $type): array
{
    $templateId = (int)($payload['prompt_template_id'] ?? 0);
    $template = $templateId > 0
        ? row('SELECT * FROM dgen_prompt_templates WHERE id = ? AND is_active = 1', [$templateId])
        : null;
    if ($template === null || ($type !== '' && (string)$template['type'] !== $type)) {
        $template = row('SELECT * FROM dgen_prompt_templates WHERE type = ? AND is_active = 1 ORDER BY is_current DESC, id ASC LIMIT 1', [$type]);
    }
    if ($template === null) {
        throw new RuntimeException('No prompt template found for type "' . $type . '".');
    }
    return $template;
}

function dgen_system_prompt(): string
{
    $template = row("SELECT body FROM dgen_prompt_templates WHERE type = 'system' AND is_active = 1 ORDER BY is_current DESC, id ASC LIMIT 1");
    return $template !== null ? (string)$template['body'] : 'You write playable stage dialogue.';
}

function dgen_prompt_vars(array $payload, string $instruction): array
{
    $lines = is_array($payload['current_lines'] ?? null) ? $payload['current_lines'] : [];
    $objectContext = trim((string)($payload['object_text'] ?? ''));
    $userNotes = trim((string)($payload['user_notes'] ?? ''));
    if ($objectContext !== '') {
        $objectInstruction = "DEFINED OBJECT / SECRET / EVIDENCE:\n" . $objectContext . "\n\n"
            . "If the exchange recipe, exchange plan, or existing script mentions a generic object, prop, secret, evidence object, physical item, or placeholder object, replace that object with the defined object above. Do not invent a competing object.";
        $userNotes = trim($objectInstruction . ($userNotes !== '' ? "\n\nUSER NOTES:\n" . $userNotes : ''));
    }
    return [
        'SPEAKER_MAP' => dgen_speaker_map_text(is_array($payload['speakers'] ?? null) ? $payload['speakers'] : []),
        'CONTEXT_STACK' => dgen_context_stack_text(is_array($payload['context_stack'] ?? null) ? $payload['context_stack'] : []),
        'SCENE_CONTEXT' => trim((string)($payload['scene_context'] ?? '')),
        'BEAT_ROWS' => json_encode(is_array($payload['beats'] ?? null) ? $payload['beats'] : [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'PROJECT_CONTEXT' => trim((string)($payload['project_context'] ?? '')),
        'CHARACTER_CONTEXT' => '',
        'RECIPE' => trim((string)($payload['recipe_text'] ?? '')),
        'RAW_EXCHANGE_PLAN' => trim((string)($payload['raw_plan'] ?? '')),
        'ADAPTED_EXCHANGE_PLAN' => trim((string)($payload['adapted_plan'] ?? '')),
        'OBJECT_CONTEXT' => $objectContext,
        'CURRENT_LINES' => dgen_lines_text($lines),
        'LOCKED_LINES' => dgen_lines_text($lines, true),
        'USER_NOTES' => $userNotes,
        'OUTPUT_FORMAT' => dgen_output_contract(),
        'INSTRUCTION' => $instruction,
    ];
}

/** Validate parsed generation JSON and normalise lines. */
function dgen_normalise_lines(array $parsed, array $speakers): array
{
    $lines = [];
    foreach (($parsed['lines'] ?? []) as $line) {
        if (!is_array($line)) {
            continue;
        }
        $text = trim((string)($line['text'] ?? ''));
        if ($text === '') {
            continue;
        }
        $slot = strtoupper(trim((string)($line['speaker_slot'] ?? 'A')));
        $slot = in_array($slot, ['A', 'B', 'C', 'D'], true) ? $slot : 'A';
        $selectedSpeaker = $speakers[$slot] ?? [];
        $speakerName = trim((string)($line['speaker'] ?? ''));
        if ($speakerName === '' && is_array($selectedSpeaker)) {
            $speakerName = trim((string)($selectedSpeaker['name'] ?? ''));
        }
        $attachedDirection = trim((string)($line['action'] ?? $line['stage_direction'] ?? ''));
        if ($attachedDirection !== '') {
            throw new RuntimeException('Stage directions must be written as their own Stage Directions beat, not attached to dialogue.');
        }
        $lines[] = [
            'exchange_beat_id' => (int)($line['exchange_beat_id'] ?? $line['beat_id'] ?? 0),
            'beat_key' => trim((string)($line['beat_key'] ?? '')),
            'speaker_slot' => $slot,
            'speaker' => $speakerName,
            'beat' => trim((string)($line['beat'] ?? '')),
            'text' => $text,
            'action' => '',
            'locked' => false,
            'status' => 'generated',
        ];
    }
    return $lines;
}

function dgen_bind_lines_to_beats(array $lines, array $beats): array
{
    if (!$beats) {
        return [$lines, null];
    }
    $active = array_values(array_filter($beats, static fn($beat): bool => is_array($beat) && empty($beat['archive']) && (!array_key_exists('is_active', $beat) || !empty($beat['is_active']))));
    if (count($lines) !== count($active)) {
        return [$lines, 'The local LLM returned ' . count($lines) . ' lines for ' . count($active) . ' active beats.'];
    }
    $seen = [];
    foreach ($lines as $index => &$line) {
        $expected = $active[$index];
        $expectedKey = trim((string)($expected['beat_key'] ?? ''));
        $actualKey = trim((string)($line['beat_key'] ?? ''));
        if ($expectedKey === '' || $actualKey !== $expectedKey || isset($seen[$actualKey])) {
            return [$lines, 'The local LLM returned missing, duplicate, unknown, or out-of-order beat keys.'];
        }
        $seen[$actualKey] = true;
        $line['exchange_beat_id'] = (int)($expected['id'] ?? $expected['exchange_beat_id'] ?? 0);
        $line['beat'] = trim((string)($expected['adapted_beat'] ?? $line['beat'] ?? ''));
    }
    unset($line);
    return [$lines, null];
}

/** Re-insert locked lines exactly; warn if the LLM changed them. */
function dgen_preserve_locked_lines(array $newLines, array $previousLines): array
{
    $warnings = [];
    $locked = array_values(array_filter($previousLines, static fn($l): bool => is_array($l) && !empty($l['locked'])));
    if (!$locked) {
        return [$newLines, $warnings];
    }
    $newTexts = array_map(static fn(array $l): string => trim((string)$l['text']), $newLines);
    foreach ($locked as $lockedLine) {
        $lockedText = trim((string)($lockedLine['text'] ?? ''));
        $pos = array_search($lockedText, $newTexts, true);
        if ($pos === false) {
            $warnings[] = 'Locked line was altered or dropped by the LLM and has been restored: "' . mb_substr($lockedText, 0, 80) . '"';
            // Restore at its original position among the previous lines.
            $origIndex = 0;
            foreach ($previousLines as $i => $prev) {
                if ($prev === $lockedLine) {
                    $origIndex = (int)$i;
                    break;
                }
            }
            $restored = $lockedLine;
            $restored['locked'] = true;
            $restored['status'] = 'locked';
            array_splice($newLines, min($origIndex, count($newLines)), 0, [$restored]);
            $newTexts = array_map(static fn(array $l): string => trim((string)$l['text']), $newLines);
        } else {
            $newLines[$pos]['locked'] = true;
            $newLines[$pos]['status'] = 'locked';
            $newLines[$pos]['speaker_slot'] = (string)($lockedLine['speaker_slot'] ?? $newLines[$pos]['speaker_slot']);
            $newLines[$pos]['speaker'] = (string)($lockedLine['speaker'] ?? $newLines[$pos]['speaker']);
        }
    }
    return [$newLines, $warnings];
}

function dgen_regen_line_text(string $text): string
{
    return trim((string)preg_replace('/^>>> REGENERATE THIS LINE <<<\s*/i', '', $text));
}

function dgen_normalized_line_text(array $line): string
{
    $text = dgen_regen_line_text((string)($line['text'] ?? ''));
    return strtolower(trim((string)preg_replace('/\s+/', ' ', $text)));
}

function dgen_line_regeneration_error(array $newLines, array $previousLines): ?string
{
    $markedIndex = null;
    $originalText = '';
    foreach ($previousLines as $index => $line) {
        if (!is_array($line)) {
            continue;
        }
        $text = (string)($line['text'] ?? '');
        if (preg_match('/^>>> REGENERATE THIS LINE <<<\s*/i', $text) === 1) {
            $markedIndex = (int)$index;
            $originalText = dgen_regen_line_text($text);
            break;
        }
    }

    if ($markedIndex === null) {
        return 'The line to regenerate could not be identified.';
    }
    if (!isset($newLines[$markedIndex]) || !is_array($newLines[$markedIndex])) {
        return 'The model did not return a replacement for the selected line.';
    }

    $replacementText = dgen_normalized_line_text($newLines[$markedIndex]);
    if ($replacementText === '' || $replacementText === dgen_normalized_line_text(['text' => $originalText])) {
        return 'The model returned the same line. Retry regeneration for a different version.';
    }

    foreach ($previousLines as $index => $line) {
        if ((int)$index === $markedIndex || !is_array($line)) {
            continue;
        }
        if ($replacementText === dgen_normalized_line_text($line)) {
            return 'The model copied another existing line. Retry regeneration for a unique version.';
        }
    }

    return null;
}

function dgen_save_generation(array $payload, string $mode, array $requestMeta, ?array $parsed, string $raw, string $status, array $lines): int
{
    execute_sql(
        'INSERT INTO dgen_generations (scene_id, exchange_id, recipe_id, prompt_template_id, mode, source_mode, request_json, response_json, raw_response, status) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [
            (int)($payload['scene_id'] ?? 0) ?: null,
            (int)($payload['exchange_id'] ?? 0) ?: null,
            (int)($payload['recipe_id'] ?? 0) ?: null,
            (int)($payload['prompt_template_id'] ?? 0) ?: null,
            $mode,
            (string)($payload['source_mode'] ?? 'exchange_plan'),
            json_encode($requestMeta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $parsed !== null ? json_encode($parsed, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            $raw,
            $status,
        ]
    );
    $generation = row('SELECT LAST_INSERT_ID() AS id');
    $generationId = (int)($generation['id'] ?? 0);
    foreach ($lines as $order => $line) {
        execute_sql(
            'INSERT INTO dgen_generation_lines (generation_id, exchange_beat_id, line_order, speaker_slot, speaker, beat, text, action, is_locked) VALUES (?,?,?,?,?,?,?,?,?)',
            [$generationId, (int)($line['exchange_beat_id'] ?? 0) ?: null, (int)$order, $line['speaker_slot'], $line['speaker'], $line['beat'], $line['text'], $line['action'], !empty($line['locked']) ? 1 : 0]
        );
    }
    return $generationId;
}

try {
    $action = (string)($payload['action'] ?? '');
    $llm = array_merge(dgen_llm_settings(), is_array($payload['llm'] ?? null) ? $payload['llm'] : []);

    switch ($action) {
        case 'test_connection': {
            $baseUrl = rtrim((string)$llm['base_url'], '/');
            $body = @file_get_contents($baseUrl . '/models', false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]));
            if ($body === false) {
                json_response(['ok' => false, 'error' => 'Endpoint unreachable: ' . $baseUrl]);
            }
            $json = json_decode((string)$body, true);
            $models = [];
            foreach ((is_array($json['data'] ?? null) ? $json['data'] : []) as $model) {
                $models[] = (string)($model['id'] ?? '');
            }
            $models = array_values(array_filter($models));
            json_response(['ok' => true, 'data' => [
                'models' => $models,
                'model_present' => $llm['model'] !== '' && in_array($llm['model'], $models, true),
            ]]);
            break;
        }

        case 'save_settings': {
            set_setting('dgen_llm_settings', json_encode($llm, JSON_UNESCAPED_SLASHES));
            json_response(['ok' => true, 'data' => $llm]);
            break;
        }

        case 'get_scene_dialogue': {
            $sceneId = (int)($payload['scene_id'] ?? 0);
            if ($sceneId <= 0) {
                throw new RuntimeException('A scene id is required.');
            }
            $dialogue = Repository::latestDialogueLines($sceneId, 240);
            if (!empty($dialogue['lines']) && is_array($dialogue['lines'])) {
                json_response(['ok' => true, 'data' => [
                    'source' => 'scene_dialogue',
                    'version_id' => (int)($dialogue['version']['id'] ?? 0),
                    'label' => (string)($dialogue['version']['label'] ?? 'Current scene dialogue'),
                    'lines' => dgen_lines_for_editor($dialogue['lines']),
                ]]);
            }

            $generation = row(
                "SELECT * FROM dgen_generations WHERE scene_id = ? AND status IN ('accepted','generated') ORDER BY status = 'accepted' DESC, created_at DESC, id DESC LIMIT 1",
                [$sceneId]
            );
            if ($generation !== null) {
                $rows = rows('SELECT * FROM dgen_generation_lines WHERE generation_id = ? ORDER BY line_order ASC', [(int)$generation['id']]);
                json_response(['ok' => true, 'data' => [
                    'source' => 'generation',
                    'generation_id' => (int)$generation['id'],
                    'label' => 'Generation #' . (int)$generation['id'],
                    'lines' => dgen_lines_for_editor($rows),
                ]]);
            }

            json_response(['ok' => true, 'data' => [
                'source' => 'empty',
                'label' => '',
                'lines' => [],
            ]]);
            break;
        }

        case 'adapt_plan': {
            $template = dgen_template_body($payload, 'plan_adaptation');
            $prompt = dgen_render_template((string)$template['body'], dgen_prompt_vars($payload, ''));
            $result = dgen_call_llm($llm, [
                ['role' => 'system', 'content' => dgen_system_prompt()],
                ['role' => 'user', 'content' => $prompt],
            ]);
            if (!$result['ok']) {
                json_response(['ok' => false, 'error' => $result['error'], 'raw' => $result['raw']]);
            }
            json_response(['ok' => true, 'data' => ['adapted_plan' => trim($result['content'])]]);
            break;
        }

        case 'generate':
        case 'regenerate_exchange':
        case 'regenerate_line': {
            $mode = (string)($payload['mode'] ?? 'single_exchange');
            $type = $action === 'regenerate_line' ? 'line_regeneration' : ($mode === 'multi_exchange' ? 'multi_exchange' : 'single_exchange');
            $template = dgen_template_body($payload, $type);
            $generationStack = is_array($payload['generation_stack'] ?? null) ? array_map('strval', $payload['generation_stack']) : [];
            $stackLabels = [
                'exchange_plan' => 'exchange plan',
                'recipe' => 'recipe',
                'current_lines' => 'current lines',
                'locked_lines' => 'locked lines only',
                'context_stack' => 'context stack',
            ];
            $stackText = [];
            foreach ($generationStack as $stackItem) {
                if (isset($stackLabels[$stackItem])) {
                    $stackText[] = $stackLabels[$stackItem];
                }
            }
            $stackInstruction = $stackText ? 'Use this generation stack: ' . implode(', ', $stackText) . '. ' : '';

            if ($action === 'regenerate_line') {
                $instruction = $stackInstruction
                    . 'Regenerate ONLY the line marked >>> REGENERATE THIS LINE <<< in CURRENT LINES. '
                    . 'Write a visibly different alternative for that marked line: change the wording, tactic, or subtext while preserving the same speaker, scene facts, and continuity. '
                    . 'Do not copy the exact text of any other current line. '
                    . 'Keep every other line, including locked lines, exactly as they are. '
                    . 'Return the full exchange in the JSON format with the regenerated line replaced.';
            } elseif ($mode === 'multi_exchange') {
                $multi = is_array($payload['multi'] ?? null) ? $payload['multi'] : [];
                $targets = is_array($multi['target_exchanges'] ?? null) ? array_values(array_filter(array_map('intval', $multi['target_exchanges']))) : [];
                $instruction = $stackInstruction
                    . 'Generate ' . max(1, (int)($multi['count'] ?? 2)) . ' consecutive exchanges as one continuous "lines" array. '
                    . ($targets ? 'Focus generation on exchange number(s): ' . implode(', ', $targets) . '. ' : '')
                    . 'Target about ' . max(2, (int)($multi['lines_per_exchange'] ?? 8)) . ' lines per exchange. '
                    . 'Mark the first beat of each new exchange with a beat label starting "Exchange N:". '
                    . (!empty($multi['escalate']) ? 'Escalate pressure with each exchange. ' : '')
                    . (!empty($multi['keep_recipe']) ? 'Keep the same recipe structure for each exchange. ' : '')
                    . (!empty($multi['allow_tactic_shift']) ? 'Allow tactics to shift between exchanges. ' : '')
                    . (!empty($multi['continue_from_current']) ? 'Continue from CURRENT LINES. ' : '');
            } else {
                $instruction = $stackInstruction
                    . 'Generate ONE complete exchange now.'
                    . ($action === 'regenerate_exchange' ? ' This is a regeneration: improve unlocked lines while preserving locked lines exactly.' : '');
            }

            $vars = dgen_prompt_vars($payload, $instruction);
            $prompt = dgen_render_template((string)$template['body'], $vars);
            $prompt .= "\n\nAUTHORITATIVE EXCHANGE BEATS JSON (one output line per beat_key, same order):\n" . $vars['BEAT_ROWS'];
            $messages = [
                ['role' => 'system', 'content' => dgen_system_prompt()],
                ['role' => 'user', 'content' => $prompt],
            ];
            $requestMeta = ['action' => $action, 'model' => $llm['model'], 'messages' => $messages];
            $result = dgen_call_llm($llm, $messages);
            if (!$result['ok']) {
                dgen_save_generation($payload, $mode, $requestMeta, null, $result['raw'], 'failed', []);
                json_response(['ok' => false, 'error' => $result['error'], 'raw' => $result['raw'] !== '' ? $result['raw'] : $result['content']]);
            }
            $parsed = dgen_parse_llm_json($result['content']);
            if ($parsed === null || !is_array($parsed['lines'] ?? null)) {
                dgen_save_generation($payload, $mode, $requestMeta, null, $result['content'], 'parse_failed', []);
                json_response(['ok' => false, 'error' => 'LLM did not return valid JSON with a "lines" array.', 'raw' => $result['content']]);
            }
            $lines = dgen_normalise_lines($parsed, is_array($payload['speakers'] ?? null) ? $payload['speakers'] : []);
            if (!$lines) {
                dgen_save_generation($payload, $mode, $requestMeta, $parsed, $result['content'], 'parse_failed', []);
                json_response(['ok' => false, 'error' => 'LLM JSON contained no usable lines.', 'raw' => $result['content']]);
            }
            [$lines, $beatError] = dgen_bind_lines_to_beats($lines, is_array($payload['beats'] ?? null) ? $payload['beats'] : []);
            if ($beatError !== null) {
                dgen_save_generation($payload, $mode, $requestMeta, $parsed, $result['content'], 'parse_failed', []);
                json_response(['ok' => false, 'error' => $beatError, 'raw' => $result['content']]);
            }
            $previous = is_array($payload['current_lines'] ?? null) ? $payload['current_lines'] : [];
            [$lines, $warnings] = dgen_preserve_locked_lines($lines, $previous);
            if ($action === 'regenerate_line') {
                $lineError = dgen_line_regeneration_error($lines, $previous);
                if ($lineError !== null) {
                    json_response(['ok' => false, 'error' => $lineError, 'raw' => $result['content']]);
                }
            }
            $savedStatus = $action === 'regenerate_line' ? 'line_regenerated' : 'generated';
            $generationId = dgen_save_generation($payload, $mode, $requestMeta, $parsed, $result['content'], $savedStatus, $lines);
            json_response(['ok' => true, 'data' => [
                'generation_id' => $generationId,
                'title' => (string)($parsed['title'] ?? ''),
                'notes' => (string)($parsed['notes'] ?? ''),
                'lines' => $lines,
                'warnings' => $warnings,
                'raw' => $result['content'],
            ]]);
            break;
        }

        case 'accept_generation': {
            $generationId = (int)($payload['generation_id'] ?? 0);
            $exchangeId = (int)($payload['exchange_id'] ?? 0);
            $lines = is_array($payload['lines'] ?? null) ? $payload['lines'] : [];
            if ($generationId <= 0 || $exchangeId <= 0 || !$lines) {
                throw new RuntimeException('A generation id, exchange, and lines are required to accept.');
            }
            execute_sql('DELETE FROM dgen_generation_lines WHERE generation_id = ?', [$generationId]);
            foreach ($lines as $order => $line) {
                if (!is_array($line)) {
                    continue;
                }
                if (trim((string)($line['action'] ?? $line['stage_direction'] ?? '')) !== '') {
                    throw new RuntimeException('Stage directions must be written as their own Stage Directions beat, not attached to dialogue.');
                }
                execute_sql(
                    'INSERT INTO dgen_generation_lines (generation_id, exchange_beat_id, line_order, speaker_slot, speaker, beat, text, action, is_locked, is_accepted) VALUES (?,?,?,?,?,?,?,?,?,1)',
                    [
                        $generationId,
                        (int)($line['exchange_beat_id'] ?? 0) ?: null,
                        (int)$order,
                        (string)($line['speaker_slot'] ?? 'A'),
                        (string)($line['speaker'] ?? ''),
                        (string)($line['beat'] ?? ''),
                        (string)($line['text'] ?? ''),
                        '',
                        !empty($line['locked']) ? 1 : 0,
                    ]
                );
            }
            $dialogueLines = array_map(static fn(array $line, int $order): array => [
                'order' => $order + 1,
                'exchange_beat_id' => (int)($line['exchange_beat_id'] ?? 0),
                'beat_key' => (string)($line['beat_key'] ?? ''),
                'speaker_slot' => (string)($line['speaker_slot'] ?? ''),
                'speaker' => (string)($line['speaker'] ?? 'Unknown'),
                'beat_label' => (string)($line['beat'] ?? ''),
                'line' => (string)($line['text'] ?? ''),
                'stage_direction' => '',
                'locked' => !empty($line['locked']),
            ], $lines, array_keys($lines));
            $versionId = Repository::saveExchangeDialogue($exchangeId, 'Dialogue Generator ' . date('Y-m-d H:i'), $dialogueLines, 'local-llm', 'Accepted from Dialogue Generator generation #' . $generationId, true);
            execute_sql("UPDATE dgen_generations SET status = 'accepted' WHERE id = ?", [$generationId]);
            json_response(['ok' => true, 'data' => ['generation_id' => $generationId, 'exchange_dialogue_version_id' => $versionId]]);
            break;
        }

        case 'save_prompt_template': {
            $id = (int)($payload['id'] ?? 0);
            $name = trim((string)($payload['name'] ?? ''));
            $type = trim((string)($payload['type'] ?? 'single_exchange'));
            $body = (string)($payload['body'] ?? '');
            if ($name === '' || $body === '') {
                throw new RuntimeException('Template name and body are required.');
            }
            if ($id > 0) {
                execute_sql('UPDATE dgen_prompt_templates SET name = ?, type = ?, body = ? WHERE id = ?', [$name, $type, $body, $id]);
            } else {
                execute_sql('INSERT INTO dgen_prompt_templates (name, type, body) VALUES (?,?,?)', [$name, $type, $body]);
                $id = (int)(row('SELECT LAST_INSERT_ID() AS id')['id'] ?? 0);
            }
            $nextVersion = (int)(row('SELECT COALESCE(MAX(version_number),0)+1 AS version_number FROM dgen_prompt_versions WHERE prompt_template_id=?', [$id])['version_number'] ?? 1);
            execute_sql('INSERT INTO dgen_prompt_versions (prompt_template_id, version_number, body, model_params_json, change_note, created_by) VALUES (?,?,?,?,?,?)', [$id, $nextVersion, $body, json_encode($llm, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), trim((string)($payload['change_note'] ?? '')), 'web-ui']);
            if (!empty($payload['is_current'])) {
                execute_sql('UPDATE dgen_prompt_templates SET is_current = 0 WHERE type = ?', [$type]);
                execute_sql('UPDATE dgen_prompt_templates SET is_current = 1 WHERE id = ?', [$id]);
            }
            json_response(['ok' => true, 'data' => ['id' => $id, 'templates' => rows('SELECT * FROM dgen_prompt_templates WHERE is_active = 1 ORDER BY type, name'), 'versions' => rows('SELECT * FROM dgen_prompt_versions ORDER BY prompt_template_id, version_number DESC')]]);
            break;
        }

        case 'use_prompt_version': {
            $templateId = (int)($payload['id'] ?? 0);
            $versionId = (int)($payload['version_id'] ?? 0);
            $version = row('SELECT * FROM dgen_prompt_versions WHERE id=? AND prompt_template_id=?', [$versionId, $templateId]);
            if (!$version) {
                throw new RuntimeException('Prompt version not found.');
            }
            execute_sql('UPDATE dgen_prompt_templates SET body=? WHERE id=?', [(string)$version['body'], $templateId]);
            json_response(['ok' => true, 'data' => ['templates' => rows('SELECT * FROM dgen_prompt_templates WHERE is_active=1 ORDER BY type,name'), 'versions' => rows('SELECT * FROM dgen_prompt_versions ORDER BY prompt_template_id,version_number DESC')]]);
            break;
        }

        case 'delete_prompt_template': {
            execute_sql('UPDATE dgen_prompt_templates SET is_active = 0, is_current = 0 WHERE id = ?', [(int)($payload['id'] ?? 0)]);
            json_response(['ok' => true, 'data' => ['templates' => rows('SELECT * FROM dgen_prompt_templates WHERE is_active = 1 ORDER BY type, name')]]);
            break;
        }

        case 'save_context_template': {
            $id = (int)($payload['id'] ?? 0);
            $name = trim((string)($payload['name'] ?? ''));
            $config = json_encode(is_array($payload['config'] ?? null) ? $payload['config'] : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($name === '') {
                throw new RuntimeException('Context template name is required.');
            }
            if ($id > 0) {
                execute_sql('UPDATE dgen_context_templates SET name = ?, description = ?, config_json = ? WHERE id = ?', [$name, (string)($payload['description'] ?? ''), $config, $id]);
            } else {
                execute_sql('INSERT INTO dgen_context_templates (name, description, config_json) VALUES (?,?,?)', [$name, (string)($payload['description'] ?? ''), $config]);
            }
            json_response(['ok' => true, 'data' => ['templates' => rows('SELECT * FROM dgen_context_templates ORDER BY name')]]);
            break;
        }

        case 'delete_context_template': {
            execute_sql('DELETE FROM dgen_context_templates WHERE id = ?', [(int)($payload['id'] ?? 0)]);
            json_response(['ok' => true, 'data' => ['templates' => rows('SELECT * FROM dgen_context_templates ORDER BY name')]]);
            break;
        }

        case 'save_plan_as_recipe': {
            $title = trim((string)($payload['title'] ?? ''));
            $plan = trim((string)($payload['plan'] ?? ''));
            if ($title === '' || $plan === '') {
                throw new RuntimeException('A title and a plan are required.');
            }
            $beats = array_values(array_filter(array_map('trim', explode("\n", $plan))));
            $objectText = trim((string)($payload['object_text'] ?? ''));
            $useFor = trim((string)($payload['use_for'] ?? ''));
            $riskNotes = $objectText !== '' ? 'Object / secret / evidence: ' . $objectText : '';
            Repository::saveExchangeRecipeTemplate([
                'title' => $title,
                'label' => $title,
                'category' => 'exchange_recipe',
                'use_for' => $useFor !== '' ? $useFor : 'Created from the dialogue generator exchange plan.',
                'beats' => $beats,
                'required_pivot' => '',
                'risk_notes' => $riskNotes,
                'is_active' => 1,
            ], 'web-ui');
            $templates = Repository::getExchangeRecipeTemplates(true);
            json_response(['ok' => true, 'data' => [
                'recipes' => Repository::getAllRecipes(),
                'recipeTemplates' => array_map(static function (array $r): array {
                    $beats = json_decode((string)($r['beats_json'] ?? '[]'), true);
                    $beatLabels = [];
                    if (is_array($beats)) {
                        foreach ($beats as $b) {
                            $beatLabels[] = is_array($b) ? (string)($b['label'] ?? $b['beat'] ?? '') : (string)$b;
                        }
                    }
                    return [
                        'id' => (int)$r['id'],
                        'title' => (string)$r['title'],
                        'label' => (string)($r['label'] ?? ''),
                        'category' => (string)($r['category'] ?? ''),
                        'summary' => (string)($r['use_for'] ?? ''),
                        'required_pivot' => (string)($r['required_pivot'] ?? ''),
                        'risk_notes' => (string)($r['risk_notes'] ?? ''),
                        'beats' => array_values(array_filter($beatLabels)),
                    ];
                }, $templates),
            ]]);
            break;
        }

        case 'get_history': {
            $history = rows('SELECT id, scene_id, mode, source_mode, status, created_at FROM dgen_generations ORDER BY id DESC LIMIT 20');
            json_response(['ok' => true, 'data' => ['history' => $history]]);
            break;
        }

        case 'get_generation': {
            $generation = row('SELECT * FROM dgen_generations WHERE id = ?', [(int)($payload['id'] ?? 0)]);
            if ($generation === null) {
                throw new RuntimeException('Generation not found.');
            }
            $generation['lines'] = rows('SELECT * FROM dgen_generation_lines WHERE generation_id = ? ORDER BY line_order', [(int)$generation['id']]);
            json_response(['ok' => true, 'data' => ['generation' => $generation]]);
            break;
        }

        default:
            throw new RuntimeException('Unknown action: ' . $action);
    }
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
}
