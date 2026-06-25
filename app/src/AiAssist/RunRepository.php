<?php
declare(strict_types=1);

namespace App\AiAssist;

final class RunRepository
{
    /** @param array<string,mixed> $data */
    public function createRun(array $data, string $status = 'compiled', ?string $nonce = null): int
    {
        $nonceHash = $nonce !== null ? hash('sha256', $nonce) : null;
        $expires = $nonce !== null ? date('Y-m-d H:i:s', time() + 600) : null;
        \execute_sql(
            'INSERT INTO ai_assist_runs
             (request_uuid, user_id, field_key, entity_type, entity_id, parent_context_json, prompt_id, prompt_version_id, context_preset_id, provider_profile_id,
              output_mode, current_value_snapshot, current_value_hash, goal, ad_hoc_instruction, instruction_snapshot_json, context_snapshot_json,
              compiled_messages_json, provider_request_json, status, browser_local_nonce_hash, browser_local_expires_at, started_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                $data['request_uuid'],
                $data['user_id'],
                $data['field_key'],
                $data['entity_type'],
                $data['entity_id'],
                json_encode($data['parent_context'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $data['prompt_id'],
                $data['prompt_version_id'],
                $data['context_preset_id'],
                $data['provider_profile_id'],
                $data['output_mode'],
                $data['current_value'],
                hash('sha256', (string)$data['current_value']),
                $data['goal'],
                $data['ad_hoc_instruction'],
                json_encode($data['instruction_snapshot'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                json_encode($data['context_snapshot'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                json_encode($data['messages'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                json_encode($data['provider_request'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $status,
                $nonceHash,
                $expires,
            ]
        );
        return (int)\db()->lastInsertId();
    }

    /** @param array<int,string> $results @param array<string,mixed> $metadata */
    public function markSucceeded(int $runId, array $results, array $metadata = [], ?int $durationMs = null): void
    {
        foreach ($results as $index => $result) {
            \execute_sql(
                'INSERT INTO ai_assist_run_results (run_id, result_index, result_text, result_metadata_json)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE result_text=VALUES(result_text), result_metadata_json=VALUES(result_metadata_json)',
                [$runId, $index, $result, json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]
            );
        }
        \execute_sql(
            'UPDATE ai_assist_runs SET status = "succeeded", provider_response_metadata_json = ?, duration_ms = ?, input_tokens = ?, output_tokens = ?, completed_at = NOW() WHERE id = ?',
            [
                json_encode($this->scrub($metadata), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $durationMs,
                $metadata['input_tokens'] ?? null,
                $metadata['output_tokens'] ?? null,
                $runId,
            ]
        );
    }

    /** @param array<string,mixed> $metadata */
    public function markFailed(int $runId, string $code, string $message, array $metadata = [], ?int $durationMs = null): void
    {
        \execute_sql(
            'UPDATE ai_assist_runs SET status = "failed", error_code = ?, error_message = ?, provider_response_metadata_json = ?, duration_ms = ?, completed_at = NOW() WHERE id = ?',
            [$code, $message, json_encode($this->scrub($metadata), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $durationMs, $runId]
        );
    }

    /** @return array<string,mixed> */
    public function requireRun(int $runId): array
    {
        $run = \row('SELECT * FROM ai_assist_runs WHERE id = ?', [$runId]);
        if (!$run) {
            throw new \RuntimeException('Run was not found.');
        }
        return $run;
    }

    /** @return array<string,mixed> */
    public function consumeLocalNonce(int $runId, string $nonce): array
    {
        $run = \row('SELECT * FROM ai_assist_runs WHERE id = ? FOR UPDATE', [$runId]);
        if (!$run) {
            throw new \RuntimeException('Run was not found.');
        }
        if ((string)$run['status'] !== 'pending_local') {
            throw new \RuntimeException('Local run is not pending.');
        }
        if (!empty($run['browser_local_consumed_at'])) {
            throw new \RuntimeException('Local completion nonce was already used.');
        }
        if (strtotime((string)$run['browser_local_expires_at']) < time()) {
            throw new \RuntimeException('Local completion nonce expired.');
        }
        if (!hash_equals((string)$run['browser_local_nonce_hash'], hash('sha256', $nonce))) {
            throw new \RuntimeException('Invalid local completion nonce.');
        }
        \execute_sql('UPDATE ai_assist_runs SET browser_local_consumed_at = NOW() WHERE id = ?', [$runId]);
        return $run;
    }

    public function recordDecision(int $runId, string $action, ?int $selectedIndex): void
    {
        if (!in_array($action, ['replace', 'append', 'prepend', 'copy', 'rejected'], true)) {
            throw new \RuntimeException('Invalid AI Assist decision.');
        }
        \execute_sql('UPDATE ai_assist_runs SET accepted_action = ?, selected_result_index = ?, accepted_at = NOW() WHERE id = ?', [$action, $selectedIndex, $runId]);
    }

    /** @return array<string,mixed> */
    public function runWithResults(int $runId): array
    {
        $run = $this->requireRun($runId);
        $run['results'] = \rows('SELECT * FROM ai_assist_run_results WHERE run_id = ? ORDER BY result_index ASC', [$runId]);
        return $run;
    }

    /** @param array<string,mixed> $value @return array<string,mixed> */
    public function scrub(array $value): array
    {
        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        $encoded = preg_replace('/(Bearer\s+)[A-Za-z0-9._~+\/=-]+/i', '$1[redacted]', $encoded) ?? $encoded;
        $encoded = preg_replace('/("?(?:authorization|api[_-]?key|token|secret|cookie)"?\s*:\s*)"[^"]*"/i', '$1"[redacted]"', $encoded) ?? $encoded;
        $decoded = json_decode($encoded, true);
        return is_array($decoded) ? $decoded : ['scrubbed' => true];
    }
}
