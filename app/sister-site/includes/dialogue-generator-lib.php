<?php
declare(strict_types=1);

/**
 * Shared helpers for the local-LLM Dialogue Generator (sister site).
 * Additive feature: uses its own dgen_* tables and a local OpenAI-compatible endpoint.
 */

function dgen_ensure_schema(): void
{
    execute_sql("CREATE TABLE IF NOT EXISTS dgen_prompt_templates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(190) NOT NULL,
        type VARCHAR(60) NOT NULL DEFAULT 'single_exchange',
        body LONGTEXT NOT NULL,
        is_current TINYINT(1) NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_dgen_prompt_templates_type (type, is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    execute_sql("CREATE TABLE IF NOT EXISTS dgen_context_templates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(190) NOT NULL,
        description LONGTEXT NULL,
        config_json LONGTEXT NOT NULL,
        is_current TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    execute_sql("CREATE TABLE IF NOT EXISTS dgen_generations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        scene_id INT NULL,
        exchange_id INT NULL,
        recipe_id INT NULL,
        prompt_template_id INT NULL,
        mode VARCHAR(40) NOT NULL DEFAULT 'single_exchange',
        source_mode VARCHAR(40) NOT NULL DEFAULT 'exchange_plan',
        request_json LONGTEXT NULL,
        response_json LONGTEXT NULL,
        raw_response LONGTEXT NULL,
        status VARCHAR(40) NOT NULL DEFAULT 'generated',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_dgen_generations_scene (scene_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    execute_sql("CREATE TABLE IF NOT EXISTS dgen_generation_lines (
        id INT AUTO_INCREMENT PRIMARY KEY,
        generation_id INT NOT NULL,
        exchange_beat_id INT NULL,
        line_order INT NOT NULL DEFAULT 0,
        speaker_slot VARCHAR(4) NOT NULL DEFAULT 'A',
        speaker VARCHAR(190) NOT NULL DEFAULT '',
        beat VARCHAR(190) NULL,
        text LONGTEXT NOT NULL,
        action LONGTEXT NULL,
        is_locked TINYINT(1) NOT NULL DEFAULT 0,
        is_accepted TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_dgen_generation_lines_gen (generation_id, line_order),
        CONSTRAINT fk_dgen_generation_lines_gen FOREIGN KEY (generation_id) REFERENCES dgen_generations(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    execute_sql("CREATE TABLE IF NOT EXISTS dgen_exchange_drafts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        draft_key VARCHAR(80) NOT NULL UNIQUE,
        scene_id INT NOT NULL,
        title VARCHAR(190) NOT NULL,
        source_recipe_id INT NULL,
        source_template_id INT NULL,
        recipe_snapshot_json LONGTEXT NULL,
        speaker_map_json LONGTEXT NULL,
        context_snapshot_json LONGTEXT NULL,
        user_instructions LONGTEXT NULL,
        object_context LONGTEXT NULL,
        workflow_status VARCHAR(40) NOT NULL DEFAULT 'draft',
        promoted_exchange_id INT NULL UNIQUE,
        row_version INT NOT NULL DEFAULT 1,
        is_archived TINYINT(1) NOT NULL DEFAULT 0,
        created_by VARCHAR(80) DEFAULT 'web-ui',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_dgen_exchange_drafts_scene (scene_id, is_archived, updated_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    execute_sql("CREATE TABLE IF NOT EXISTS dgen_exchange_draft_beats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        draft_id INT NOT NULL,
        beat_key VARCHAR(80) NOT NULL UNIQUE,
        source_beat_order INT NULL,
        beat_order INT NULL,
        speaker_slot VARCHAR(4) NULL,
        original_beat LONGTEXT NULL,
        adapted_beat LONGTEXT NULL,
        original_beat_locked TINYINT(1) NOT NULL DEFAULT 0,
        adapted_beat_locked TINYINT(1) NOT NULL DEFAULT 0,
        is_locked TINYINT(1) NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        row_version INT NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_dgen_draft_beats_order (draft_id, beat_order),
        INDEX idx_dgen_draft_beats_active (draft_id, is_active, beat_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    execute_sql("CREATE TABLE IF NOT EXISTS dgen_exchange_draft_lines (
        id INT AUTO_INCREMENT PRIMARY KEY,
        draft_id INT NOT NULL,
        draft_beat_id INT NOT NULL,
        speaker_slot VARCHAR(4) NULL,
        speaker VARCHAR(190) NULL,
        body LONGTEXT NOT NULL,
        stage_direction LONGTEXT NULL,
        is_locked TINYINT(1) NOT NULL DEFAULT 0,
        status VARCHAR(40) NOT NULL DEFAULT 'generated',
        row_version INT NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_dgen_draft_line_beat (draft_id, draft_beat_id),
        INDEX idx_dgen_draft_lines_draft (draft_id, draft_beat_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    execute_sql("CREATE TABLE IF NOT EXISTS dgen_exchange_draft_line_versions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        draft_line_id INT NOT NULL,
        generation_id INT NULL,
        version_number INT NOT NULL,
        speaker_slot VARCHAR(4) NULL,
        speaker VARCHAR(190) NULL,
        body LONGTEXT NOT NULL,
        stage_direction LONGTEXT NULL,
        source_type VARCHAR(40) NOT NULL DEFAULT 'generated',
        is_selected TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_dgen_draft_line_version (draft_line_id, version_number),
        INDEX idx_dgen_draft_line_versions_selected (draft_line_id, is_selected)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    execute_sql("CREATE TABLE IF NOT EXISTS dgen_exchange_draft_beat_field_versions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        draft_beat_id INT NOT NULL,
        field_key VARCHAR(32) NOT NULL,
        version_number INT NOT NULL,
        body LONGTEXT NOT NULL,
        source_type VARCHAR(40) NOT NULL DEFAULT 'manual',
        is_selected TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_dgen_beat_field_version (draft_beat_id, field_key, version_number),
        INDEX idx_dgen_beat_field_selected (draft_beat_id, field_key, is_selected)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    execute_sql("CREATE TABLE IF NOT EXISTS dgen_prompt_versions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        prompt_template_id INT NOT NULL,
        version_number INT NOT NULL,
        body LONGTEXT NOT NULL,
        model_params_json LONGTEXT NULL,
        change_note VARCHAR(255) NULL,
        created_by VARCHAR(80) DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_dgen_prompt_version (prompt_template_id, version_number),
        INDEX idx_dgen_prompt_versions_template (prompt_template_id, created_at),
        CONSTRAINT fk_dgen_prompt_versions_template FOREIGN KEY (prompt_template_id) REFERENCES dgen_prompt_templates(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $runtimeColumns = [
        ['dgen_generations', 'exchange_id', 'ALTER TABLE dgen_generations ADD COLUMN exchange_id INT NULL AFTER scene_id'],
        ['dgen_generations', 'draft_id', 'ALTER TABLE dgen_generations ADD COLUMN draft_id INT NULL AFTER exchange_id'],
        ['dgen_generations', 'operation_type', 'ALTER TABLE dgen_generations ADD COLUMN operation_type VARCHAR(60) NULL AFTER draft_id'],
        ['dgen_generation_lines', 'exchange_beat_id', 'ALTER TABLE dgen_generation_lines ADD COLUMN exchange_beat_id INT NULL AFTER generation_id'],
        ['dgen_exchange_draft_beats', 'original_beat_locked', 'ALTER TABLE dgen_exchange_draft_beats ADD COLUMN original_beat_locked TINYINT(1) NOT NULL DEFAULT 0 AFTER adapted_beat'],
        ['dgen_exchange_draft_beats', 'adapted_beat_locked', 'ALTER TABLE dgen_exchange_draft_beats ADD COLUMN adapted_beat_locked TINYINT(1) NOT NULL DEFAULT 0 AFTER original_beat_locked'],
    ];
    foreach ($runtimeColumns as [$table, $column, $sql]) {
        if (!row('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1', [$table, $column])) {
            execute_sql($sql);
        }
    }

    // A dialogue line represents exactly one beat. Directions belong to a dedicated
    // Stage Directions beat, never to the optional per-line field.
    execute_sql('UPDATE dgen_generation_lines SET action="" WHERE TRIM(COALESCE(action, ""))<>""');
    execute_sql('UPDATE dgen_exchange_draft_lines SET stage_direction=NULL WHERE TRIM(COALESCE(stage_direction, ""))<>""');
    execute_sql('UPDATE dgen_exchange_draft_line_versions SET stage_direction=NULL WHERE TRIM(COALESCE(stage_direction, ""))<>""');

    dgen_seed_default_templates();
}

function dgen_seed_default_templates(): void
{
    $rules = "Write playable stage dialogue.\n"
        . "Every line must change pressure, status, evidence, tactic, or decision.\n"
        . "Avoid clever filler. Avoid polite banter.\n"
        . "Do not personify inanimate objects.\n"
        . "Dirty lines are allowed only when earned by pressure, embarrassment, status, or evidence.\n"
        . "Keep lines short enough for stage rhythm.\n"
        . "Characters should use different tactics.\n"
        . "The scene must move forward.\n"
        . "Avoid generic therapy language.\n"
        . "Avoid sitcom-style one-liners unless they increase pressure.\n"
        . "Keep the tone sex-positive, adult, theatrical, comic, and specific.";
    $ruleText = "The user may provide an exchange plan written with speaker slots A, B, C, and D.\n"
        . "Resolve each speaker slot into the selected character.\n"
        . "Adapt the plan to the current scene, character tactics, relationship pressure, and selected context.\n"
        . "If an object, secret, situation, or evidence item is defined, replace generic object references in the exchange plan or recipe with that defined object.\n"
        . "Preserve the user's intended beat order unless explicitly told to change it.\n"
        . "Generate dialogue that follows the adapted plan.\n"
        . "Every line must change pressure, status, evidence, tactic, or decision.\n"
        . "Preserve locked lines exactly.";
    $shared = "SPEAKER MAP:\n{{SPEAKER_MAP}}\n\nCONTEXT:\n{{CONTEXT_STACK}}\n\nSCENE:\n{{SCENE_CONTEXT}}\n\nEXCHANGE BEATS JSON:\n{{BEAT_ROWS}}\n\n"
        . "EXCHANGE RECIPE:\n{{RECIPE}}\n\nRAW EXCHANGE PLAN:\n{{RAW_EXCHANGE_PLAN}}\n\nADAPTED EXCHANGE PLAN:\n{{ADAPTED_EXCHANGE_PLAN}}\n\n"
        . "DEFINED OBJECT / SECRET / EVIDENCE:\n{{OBJECT_CONTEXT}}\n\n"
        . "CURRENT LINES:\n{{CURRENT_LINES}}\n\nLOCKED LINES (preserve exactly):\n{{LOCKED_LINES}}\n\nUSER NOTES:\n{{USER_NOTES}}\n\n"
        . $ruleText . "\n\n{{OUTPUT_FORMAT}}\n\n{{INSTRUCTION}}";
    $templates = [
        ['NBB - System (Default)', 'system', "You are a stage-dialogue writer for an adult musical comedy.\n" . $rules],
        ['NBB - Single Exchange (Default)', 'single_exchange', $shared],
        ['NBB - Multi Exchange (Default)', 'multi_exchange', $shared],
        ['NBB - Line Regeneration (Default)', 'line_regeneration', $shared],
        ['NBB - Plan Adaptation (Default)', 'plan_adaptation',
            "SPEAKER MAP:\n{{SPEAKER_MAP}}\n\nCONTEXT:\n{{CONTEXT_STACK}}\n\nSCENE:\n{{SCENE_CONTEXT}}\n\n"
            . "EXCHANGE RECIPE:\n{{RECIPE}}\n\nRAW EXCHANGE PLAN:\n{{RAW_EXCHANGE_PLAN}}\n\nUSER NOTES:\n{{USER_NOTES}}\n\n"
            . "DEFINED OBJECT / SECRET / EVIDENCE:\n{{OBJECT_CONTEXT}}\n\n"
            . "Rewrite the raw exchange plan as an adapted plan. Resolve speaker slots A/B/C/D into the selected characters. "
            . "Adapt each beat to the scene, character tactics, and relationship pressure. Keep the beat order. "
            . "Return ONLY the adapted plan as plain text, one beat per line. No JSON, no commentary."],
        ['NBB - Generate Exchange Beats', 'beat_generate',
            "Create an ordered exchange beat plan from the scene, speakers, and recipe context. Keep every beat playable and specific. Return only the application JSON contract."],
        ['NBB - Rewrite One Beat', 'beat_rewrite',
            "Rewrite only the requested adapted exchange beat. Preserve its beat_key and dramatic function. Return only the application JSON contract."],
        ['NBB - Rewrite Exchange Beats', 'beat_rewrite_exchange',
            "Improve the complete adapted exchange beat plan. Preserve existing beat_key values. Use explicit insert or archive operations for structural changes. Return only the application JSON contract."],
    ];
    foreach ($templates as [$name, $type, $body]) {
        $activeForType = row('SELECT id FROM dgen_prompt_templates WHERE type = ? AND is_active = 1 LIMIT 1', [$type]);
        if ($activeForType === null) {
            execute_sql('INSERT INTO dgen_prompt_templates (name, type, body, is_current, is_active) VALUES (?,?,?,1,1)', [$name, $type, $body]);
            continue;
        }

        $currentForType = row('SELECT id FROM dgen_prompt_templates WHERE type = ? AND is_active = 1 AND is_current = 1 LIMIT 1', [$type]);
        if ($currentForType === null) {
            execute_sql('UPDATE dgen_prompt_templates SET is_current = 1 WHERE id = ?', [(int)$activeForType['id']]);
        }
    }
    foreach (rows('SELECT id, body FROM dgen_prompt_templates') as $prompt) {
        if (!row('SELECT id FROM dgen_prompt_versions WHERE prompt_template_id = ? LIMIT 1', [(int)$prompt['id']])) {
            execute_sql('INSERT INTO dgen_prompt_versions (prompt_template_id, version_number, body, change_note, created_by) VALUES (?,?,?,?,?)', [(int)$prompt['id'], 1, (string)$prompt['body'], 'Initial imported version', 'system']);
        }
    }
}

function dgen_default_llm_settings(): array
{
    return [
        'base_url' => 'http://127.0.0.1:1234/v1',
        'model' => '',
        'temperature' => 0.75,
        'max_tokens' => 4000,
        'top_p' => 1.0,
        'presence_penalty' => 0.0,
        'frequency_penalty' => 0.0,
        'reasoning_effort' => 'none',
        'timeout' => 120,
    ];
}

function dgen_llm_settings(): array
{
    $saved = json_decode((string)setting('dgen_llm_settings', '{}'), true);
    return array_merge(dgen_default_llm_settings(), is_array($saved) ? $saved : []);
}

function dgen_estimate_tokens(string $text): int
{
    return (int)ceil(mb_strlen($text) / 4);
}

/** Build searchable context blocks from existing app data. */
function dgen_context_blocks(): array
{
    $blocks = [];
    $add = function (string $type, string $title, string $text, $sceneId = null) use (&$blocks): void {
        $text = trim($text);
        if ($text === '') {
            return;
        }
        $blocks[] = [
            'id' => $type . ':' . md5($title),
            'type' => $type,
            'title' => $title,
            'text' => $text,
            'scene_id' => $sceneId,
            'tokens' => dgen_estimate_tokens($text),
        ];
    };

    foreach (rows("SELECT item_key, item_value, entity_name FROM canon_items WHERE status IN ('active','locked') ORDER BY id DESC LIMIT 200") as $item) {
        $label = trim((string)($item['entity_name'] ?? ''));
        $add('project', 'Bible: ' . ($label !== '' ? $label . ' — ' : '') . (string)$item['item_key'], (string)$item['item_value']);
    }
    foreach (rows("SELECT title, rules_text FROM rule_sets WHERE status <> 'deprecated' ORDER BY is_active DESC, id DESC LIMIT 40") as $set) {
        $add('rules', 'Rules: ' . (string)$set['title'], (string)$set['rules_text']);
    }
    foreach (Repository::getAllScenes() as $scene) {
        $title = (string)$scene['title'];
        $sceneId = (int)$scene['id'];
        $add('scene', 'Scene Summary: ' . $title, (string)($scene['summary'] ?? ''), $sceneId);
        $goal = trim(implode("\n", array_filter([
            $scene['pressure'] ? 'Pressure: ' . $scene['pressure'] : '',
            $scene['emotional_core'] ? 'Emotional core: ' . $scene['emotional_core'] : '',
            $scene['exit_state'] ? 'Exit state: ' . $scene['exit_state'] : '',
        ])));
        $add('scene_goal', 'Scene Goal: ' . $title, $goal, $sceneId);
    }
    foreach (Repository::getAllCharacters() as $char) {
        $name = (string)$char['name'];
        $text = trim(implode("\n", array_filter([
            $char['archetype'] ? 'Archetype: ' . $char['archetype'] : '',
            $char['core_identity'] ? 'Identity: ' . $char['core_identity'] : '',
            $char['current_want'] ? 'Wants: ' . $char['current_want'] : '',
            $char['current_fear'] ? 'Fears: ' . $char['current_fear'] : '',
            $char['voice_notes'] ? 'Voice: ' . $char['voice_notes'] : '',
            $char['do_not_write'] ? 'Do not write: ' . $char['do_not_write'] : '',
        ])));
        $add('character', 'Character Voice: ' . $name, $text);
    }
    foreach (Repository::getAllRecipes() as $recipe) {
        $beats = json_decode((string)($recipe['abstract_beats_json'] ?? '[]'), true);
        $beatText = is_array($beats) ? implode(' -> ', array_map('strval', $beats)) : '';
        $add('recipe', 'Recipe: ' . (string)$recipe['title'], trim((string)($recipe['summary'] ?? '') . ($beatText ? "\nBeats: " . $beatText : '')));
    }
    foreach (rows('SELECT title, use_for, beats_json FROM exchange_recipe_templates WHERE is_active = 1 ORDER BY id LIMIT 100') as $tpl) {
        $beats = json_decode((string)($tpl['beats_json'] ?? '[]'), true);
        $beatText = '';
        if (is_array($beats)) {
            $beatText = implode(' -> ', array_map(static fn($b): string => is_array($b) ? (string)($b['label'] ?? $b['beat'] ?? json_encode($b)) : (string)$b, $beats));
        }
        $add('recipe', 'Exchange Recipe: ' . (string)$tpl['title'], trim((string)($tpl['use_for'] ?? '') . ($beatText ? "\nBeats: " . $beatText : '')));
    }
    return $blocks;
}

function dgen_render_template(string $body, array $vars): string
{
    foreach ($vars as $key => $value) {
        $body = str_replace('{{' . $key . '}}', (string)$value, $body);
    }
    // Blank out any placeholders that were not supplied.
    return (string)preg_replace('/\{\{[A-Z_]+\}\}/', '', $body);
}

/** @return array{ok:bool,content:string,raw:string,error:?string,status:int} */
function dgen_call_llm(array $llm, array $messages): array
{
    $baseUrl = rtrim((string)($llm['base_url'] ?? ''), '/');
    if ($baseUrl === '') {
        return ['ok' => false, 'content' => '', 'raw' => '', 'error' => 'LLM base URL is empty.', 'status' => 0];
    }
    $timeout = max(5, (int)($llm['timeout'] ?? 120));
    if (function_exists('set_time_limit')) {
        @set_time_limit($timeout + 15);
    }
    @ini_set('default_socket_timeout', (string)$timeout);
    $payload = [
        'model' => (string)($llm['model'] ?? ''),
        'messages' => $messages,
        'temperature' => (float)($llm['temperature'] ?? 0.75),
        'max_tokens' => (int)($llm['max_tokens'] ?? 4000),
        'top_p' => (float)($llm['top_p'] ?? 1.0),
        'presence_penalty' => (float)($llm['presence_penalty'] ?? 0),
        'frequency_penalty' => (float)($llm['frequency_penalty'] ?? 0),
        'stream' => false,
    ];
    $reasoningEffort = trim((string)($llm['reasoning_effort'] ?? ''));
    if ($reasoningEffort !== '') {
        $payload['reasoning_effort'] = $reasoningEffort;
    }
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/json',
        'content' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        'timeout' => $timeout,
        'ignore_errors' => true,
    ]]);
    $body = @file_get_contents($baseUrl . '/chat/completions', false, $context);
    $status = 0;
    foreach (($http_response_header ?? []) as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $m)) {
            $status = (int)$m[1];
            break;
        }
    }
    if ($body === false) {
        return ['ok' => false, 'content' => '', 'raw' => '', 'error' => 'LLM endpoint unreachable or timed out.', 'status' => $status];
    }
    if ($status < 200 || $status >= 300) {
        $errorDetail = '';
        $errorJson = json_decode((string)$body, true);
        if (is_array($errorJson)) {
            $rawError = $errorJson['error'] ?? $errorJson['message'] ?? '';
            if (is_array($rawError)) {
                $rawError = $rawError['message'] ?? json_encode($rawError, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }
            $errorDetail = trim((string)$rawError);
        }
        if ($errorDetail === '') {
            $errorDetail = trim(mb_substr((string)$body, 0, 240));
        }
        $message = 'LLM returned HTTP ' . $status . '.';
        if ($errorDetail !== '') {
            $message .= ' ' . $errorDetail;
        }
        return ['ok' => false, 'content' => '', 'raw' => (string)$body, 'error' => $message, 'status' => $status];
    }
    $json = json_decode((string)$body, true);
    $content = is_array($json) ? (string)($json['choices'][0]['message']['content'] ?? '') : '';
    if ($content === '') {
        return ['ok' => false, 'content' => '', 'raw' => (string)$body, 'error' => 'LLM response had no text content.', 'status' => $status];
    }
    return ['ok' => true, 'content' => $content, 'raw' => (string)$body, 'error' => null, 'status' => $status];
}

/** Extract the first JSON object from LLM text (handles code fences / chatter). */
function dgen_parse_llm_json(string $content): ?array
{
    $content = trim($content);
    if (preg_match('/```(?:json)?\s*(.*?)```/s', $content, $m)) {
        $content = trim($m[1]);
    }
    $start = strpos($content, '{');
    $end = strrpos($content, '}');
    if ($start === false || $end === false || $end <= $start) {
        return null;
    }
    $json = json_decode(substr($content, $start, $end - $start + 1), true);
    return is_array($json) ? $json : null;
}
