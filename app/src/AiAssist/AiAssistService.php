<?php
declare(strict_types=1);

namespace App\AiAssist;

use App\AiAssist\Providers\MockProvider;
use App\AiAssist\Providers\OpenAiCompatibleProvider;
use App\AiAssist\Providers\ProviderResult;

final class AiAssistService
{
    public function __construct(
        private PromptRepository $prompts = new PromptRepository(),
        private ContextRegistry $contexts = new ContextRegistry(),
        private PromptCompiler $compiler = new PromptCompiler(),
        private OutputValidator $validator = new OutputValidator(),
        private RunRepository $runs = new RunRepository(),
    ) {}

    /** @return array<string,mixed> */
    public function bootstrap(array $query): array
    {
        Database::ensureSchema();
        $field = FieldRegistry::get((string)($query['field_key'] ?? ''));
        $entityId = $this->positiveInt($query['entity_id'] ?? null);
        $prompts = $this->prompts->promptsForField((string)$field['field_key']);
        $promptVersions = [];
        foreach ($prompts as $prompt) {
            $promptVersions[(int)$prompt['id']] = $this->prompts->versionsForPrompt((int)$prompt['id']);
        }
        return [
            'field' => $field,
            'prompts' => $prompts,
            'prompt_versions' => $promptVersions,
            'context_presets' => $this->prompts->contextPresetsForField((string)$field['field_key'], $field['allowed_context_keys']),
            'instruction_blocks' => $this->prompts->optionalInstructionBlocks(),
            'providers' => $this->prompts->providerProfiles(),
            'recent_runs' => $this->prompts->recentRuns((string)$field['field_key'], $entityId),
        ];
    }

    /** @return array<string,mixed> */
    public function compile(array $payload): array
    {
        Database::ensureSchema();
        $field = FieldRegistry::get((string)($payload['field_key'] ?? ''));
        $promptId = (int)($payload['prompt_id'] ?? 0);
        $prompt = $this->prompts->requirePromptForField($promptId, (string)$field['field_key']);
        $version = $this->prompts->requireVersion($promptId, $this->positiveInt($payload['prompt_version_id'] ?? null));
        $preset = $this->prompts->requirePresetForField($this->positiveInt($payload['context_preset_id'] ?? null), (string)$field['field_key'], $field['allowed_context_keys']);
        $provider = $this->prompts->requireProvider($this->positiveInt($payload['provider_profile_id'] ?? null));
        $currentValue = (string)($payload['current_value'] ?? '');
        $goal = (string)($payload['goal'] ?? '');
        $adHoc = (string)($payload['ad_hoc_instruction'] ?? '');
        $requiredBlocks = $this->prompts->instructionBlocksForPrompt($promptId);
        $selectedBlocks = $this->prompts->selectedInstructionBlocks(is_array($payload['instruction_block_ids'] ?? null) ? $payload['instruction_block_ids'] : []);
        $instructions = $this->mergeInstructions($requiredBlocks, $selectedBlocks);
        $contextValues = $this->contexts->resolveAll($payload + ['current_value' => $currentValue, 'goal' => $goal], $field, $this->contextItemsForRun($payload, $field, $preset));
        $missingRequired = array_values(array_filter($contextValues, static fn(array $v): bool => !empty($v['blocks_generation'])));
        $draft = is_array($payload['draft_prompt'] ?? null) ? $payload['draft_prompt'] : null;
        $compileVersion = $version;
        if (!empty($field['locked_output_contract'])) {
            $compileVersion['output_contract'] = (string)$field['locked_output_contract'];
            if ($draft !== null) {
                $draft['output_contract'] = (string)$field['locked_output_contract'];
            }
        }
        $compiled = $this->compiler->compile($field, $compileVersion, $contextValues, $instructions, $currentValue, $goal, $adHoc, $draft);
        $outputMode = (string)($payload['output_mode'] ?? $prompt['output_mode'] ?? 'replacement_text');
        if (!in_array($outputMode, $field['output_modes'], true)) {
            throw new \RuntimeException('Output mode is not supported by this field.');
        }
        return [
            'field' => $field,
            'prompt' => $prompt,
            'version' => $version,
            'preset' => $preset,
            'provider' => $this->safeProvider($provider),
            'instructions' => $instructions,
            'context_values' => $contextValues,
            'missing_required' => $missingRequired,
            'messages' => $compiled['messages'],
            'context_block' => $compiled['context_block'],
            'approx_tokens' => $compiled['approx_tokens'],
            'character_count' => $compiled['character_count'],
            'warnings' => array_merge($compiled['warnings'], $this->providerWarnings($compiled, $provider), $missingRequired ? ['Required context is missing.'] : []),
            'can_generate' => !$missingRequired,
            'output_mode' => $outputMode,
            'current_value_hash' => hash('sha256', $currentValue),
        ];
    }

    /** @return array<string,mixed> */
    public function generate(array $payload, ?int $userId): array
    {
        $compiled = $this->compile($payload);
        if (!$compiled['can_generate']) {
            throw new \RuntimeException('Required context is missing.');
        }
        $provider = $this->prompts->requireProvider((int)$compiled['provider']['id']);
        if (!in_array((string)$provider['execution_mode'], ['server', 'mock'], true)) {
            throw new \RuntimeException('Use browser-local start for this provider.');
        }
        $provider['model'] = $this->selectedModel($payload, $provider);
        $requestUuid = $this->uuid();
        $runId = $this->runs->createRun($this->runData($compiled, $payload, $userId, $requestUuid, $provider, $compiled['messages']), 'running');
        $result = $this->providerFor($provider)->generate($provider, $this->providerRequest($compiled, $payload, $requestUuid));
        return $this->completeProviderResult($runId, $compiled, $result);
    }

    /** @return array<string,mixed> */
    public function startLocalRun(array $payload, ?int $userId): array
    {
        $compiled = $this->compile($payload);
        if (!$compiled['can_generate']) {
            throw new \RuntimeException('Required context is missing.');
        }
        $provider = $this->prompts->requireProvider((int)$compiled['provider']['id']);
        if ((string)$provider['execution_mode'] !== 'browser_local') {
            throw new \RuntimeException('Selected provider is not browser-local.');
        }
        $provider['model'] = $this->selectedModel($payload, $provider);
        $messages = $this->browserLocalMessages($compiled['messages'], (string)$provider['model']);
        $this->assertLoopback((string)$provider['base_url']);
        $requestUuid = $this->uuid();
        $nonce = bin2hex(random_bytes(24));
        $runId = $this->runs->createRun($this->runData($compiled, $payload, $userId, $requestUuid, $provider, $messages), 'pending_local', $nonce);
        $settings = json_decode((string)($provider['settings_json'] ?? '{}'), true) ?: [];
        return [
            'run_id' => $runId,
            'request_uuid' => $requestUuid,
            'nonce' => $nonce,
            'local_request' => [
                'url' => rtrim((string)$provider['base_url'], '/') . '/chat/completions',
                'model' => (string)$provider['model'],
                'headers' => ['Content-Type' => 'application/json'],
                'body' => [
                    'model' => (string)$provider['model'],
                    'messages' => $messages,
                    'temperature' => (float)($settings['temperature'] ?? 0.2),
                    'max_tokens' => (int)($settings['max_tokens'] ?? 800),
                ],
            ],
            'setup_guidance' => 'Start LM Studio server at 127.0.0.1:1234, load qwen3.6-35b-a3b-uncensored-hauhaucs-aggressive, and enable CORS.',
        ];
    }

    /** @return array<string,mixed> */
    public function completeLocalRun(array $payload): array
    {
        $runId = (int)($payload['run_id'] ?? 0);
        $nonce = (string)($payload['nonce'] ?? '');
        if ($runId <= 0 || $nonce === '') {
            throw new \RuntimeException('Run and nonce are required.');
        }
        $run = $this->runs->consumeLocalNonce($runId, $nonce);
        if (!empty($payload['error'])) {
            $message = is_string($payload['error']) ? $payload['error'] : 'Browser-local provider failed.';
            $this->runs->markFailed($runId, 'BROWSER_LOCAL_ERROR', $message, ['browser_local' => true]);
            return $this->runs->runWithResults($runId);
        }
        $raw = is_array($payload['provider_response'] ?? null) ? $payload['provider_response'] : [];
        $content = '';
        foreach (($raw['choices'] ?? []) as $choice) {
            $candidate = $choice['message']['content'] ?? $choice['text'] ?? '';
            if (is_string($candidate) && trim($candidate) !== '') {
                $content = $candidate;
                break;
            }
            $reasoning = $choice['message']['reasoning_content'] ?? '';
            if (is_string($reasoning) && trim($reasoning) !== '') {
                $content = $this->lastJsonObject($reasoning) ?? '';
            }
        }
        $field = FieldRegistry::get((string)$run['field_key']);
        $metadata = ['browser_local' => true, 'model' => $raw['model'] ?? null, 'provider_request_id' => $raw['id'] ?? null];
        try {
            $results = $this->validator->normalizeCandidates($content, (string)$run['output_mode'], $field);
            $this->runs->markSucceeded($runId, $results, $metadata);
        } catch (\Throwable $e) {
            $this->runs->markFailed($runId, 'OUTPUT_VALIDATION_FAILED', $e->getMessage(), $metadata);
        }
        return $this->runs->runWithResults($runId);
    }

    /** @return array<string,mixed> */
    public function recordDecision(array $payload): array
    {
        $runId = (int)($payload['run_id'] ?? 0);
        $action = (string)($payload['action_taken'] ?? '');
        if ($runId <= 0) {
            throw new \RuntimeException('Run is required.');
        }
        $selected = $this->nonNegativeInt($payload['selected_result_index'] ?? null);
        $this->runs->recordDecision($runId, $action, $selected);
        return $this->runs->runWithResults($runId);
    }

    /** @return array<string,mixed> */
    public function savePromptVersion(array $payload, ?int $userId): array
    {
        Database::ensureSchema();
        $promptId = (int)($payload['prompt_id'] ?? 0);
        $expected = (int)($payload['expected_current_version_id'] ?? 0);
        $version = $this->prompts->createVersion(
            $promptId,
            $expected,
            (string)($payload['system_template'] ?? ''),
            (string)($payload['user_template'] ?? ''),
            (string)($payload['output_contract'] ?? ''),
            is_array($payload['model_params'] ?? null) ? $payload['model_params'] : [],
            (string)($payload['change_note'] ?? ''),
            $userId ? 'user-' . $userId : 'web-ui'
        );
        return ['version' => $version, 'versions' => $this->prompts->versionsForPrompt($promptId)];
    }

    /** @return array<string,mixed> */
    public function managePrompt(array $payload, ?int $userId): array
    {
        Database::ensureSchema();
        $field = FieldRegistry::get((string)($payload['field_key'] ?? ''));
        $fieldKey = (string)$field['field_key'];
        $action = (string)($payload['prompt_action'] ?? '');
        $createdBy = $userId ? 'user-' . $userId : 'web-ui';
        if ($action === 'create_prompt') {
            $prompt = $this->prompts->createPromptForField(
                $fieldKey,
                (string)($payload['name'] ?? ''),
                (string)($payload['description'] ?? ''),
                (string)($payload['output_mode'] ?? 'replacement_text'),
                (string)($payload['system_template'] ?? ''),
                (string)($payload['user_template'] ?? ''),
                (string)($payload['output_contract'] ?? ''),
                (string)($payload['change_note'] ?? ''),
                $createdBy,
                is_array($payload['model_params'] ?? null) ? $payload['model_params'] : []
            );
            return $this->promptLibrary($fieldKey, (int)$prompt['id']);
        }
        $promptId = (int)($payload['prompt_id'] ?? 0);
        if ($promptId <= 0) {
            throw new \RuntimeException('Prompt is required.');
        }
        if ($action === 'update_prompt') {
            $prompt = $this->prompts->updatePromptForField(
                $promptId,
                $fieldKey,
                (string)($payload['name'] ?? ''),
                (string)($payload['description'] ?? ''),
                (string)($payload['output_mode'] ?? 'replacement_text')
            );
            return $this->promptLibrary($fieldKey, (int)$prompt['id']);
        }
        if ($action === 'set_default_prompt') {
            $this->prompts->setFieldDefaultPrompt($fieldKey, $promptId);
            return $this->promptLibrary($fieldKey, $promptId);
        }
        if ($action === 'set_current_version') {
            $versionId = (int)($payload['version_id'] ?? 0);
            if ($versionId <= 0) {
                throw new \RuntimeException('Version is required.');
            }
            $this->prompts->setCurrentVersionForField($promptId, $fieldKey, $versionId);
            return $this->promptLibrary($fieldKey, $promptId);
        }
        if ($action === 'archive_prompt') {
            $this->prompts->archivePromptForField($promptId, $fieldKey);
            return $this->promptLibrary($fieldKey);
        }
        if ($action === 'archive_version') {
            $versionId = (int)($payload['version_id'] ?? 0);
            if ($versionId <= 0) {
                throw new \RuntimeException('Version is required.');
            }
            $this->prompts->archiveVersionForField($promptId, $fieldKey, $versionId);
            return $this->promptLibrary($fieldKey, $promptId);
        }
        throw new \RuntimeException('Unsupported prompt action.');
    }

    /** @return array<string,mixed> */
    public function testProvider(array $payload): array
    {
        $provider = $this->prompts->requireProvider($this->positiveInt($payload['provider_profile_id'] ?? null));
        $result = $this->providerFor($provider)->test($provider);
        return [
            'success' => $result->success,
            'error_code' => $result->errorCode,
            'error_message' => $result->errorMessage,
            'metadata' => $result->metadata,
        ];
    }

    /** @param array<string,mixed> $compiled @param array<string,mixed> $payload @param array<string,mixed> $provider @param array<int,array<string,string>> $messages @return array<string,mixed> */
    private function runData(array $compiled, array $payload, ?int $userId, string $requestUuid, array $provider, array $messages): array
    {
        return [
            'request_uuid' => $requestUuid,
            'user_id' => $userId,
            'field_key' => $compiled['field']['field_key'],
            'entity_type' => $compiled['field']['entity_type'],
            'entity_id' => $this->positiveInt($payload['entity_id'] ?? null),
            'parent_context' => is_array($payload['parent_context'] ?? null) ? $payload['parent_context'] : [],
            'prompt_id' => (int)$compiled['prompt']['id'],
            'prompt_version_id' => (int)$compiled['version']['id'],
            'context_preset_id' => (int)$compiled['preset']['id'],
            'provider_profile_id' => (int)$provider['id'],
            'output_mode' => $compiled['output_mode'],
            'current_value' => (string)($payload['current_value'] ?? ''),
            'goal' => (string)($payload['goal'] ?? ''),
            'ad_hoc_instruction' => (string)($payload['ad_hoc_instruction'] ?? ''),
            'instruction_snapshot' => $compiled['instructions'],
            'context_snapshot' => $compiled['context_values'],
            'messages' => $messages,
            'provider_request' => ['model' => $provider['model'], 'execution_mode' => $provider['execution_mode']],
        ];
    }

    /** @return array<string,mixed> */
    private function providerRequest(array $compiled, array $payload, string $requestUuid): array
    {
        return [
            'request_uuid' => $requestUuid,
            'messages' => $compiled['messages'],
            'model' => $this->selectedModel($payload, $compiled['provider']),
            'field_key' => (string)$compiled['field']['field_key'],
            'current_value' => (string)($payload['current_value'] ?? ''),
            'goal' => (string)($payload['goal'] ?? ''),
            'output_mode' => (string)$compiled['output_mode'],
        ];
    }

    /** @return array<string,mixed> */
    private function completeProviderResult(int $runId, array $compiled, ProviderResult $result): array
    {
        if (!$result->success) {
            $this->runs->markFailed($runId, $result->errorCode ?: 'PROVIDER_ERROR', $result->errorMessage ?: 'Provider failed.', $result->metadata, $result->durationMs);
            return $this->runs->runWithResults($runId);
        }
        try {
            $normalized = [];
            foreach ($result->candidates as $candidate) {
                foreach ($this->validator->normalizeCandidates($candidate, (string)$compiled['output_mode'], $compiled['field']) as $text) {
                    $normalized[] = $text;
                }
            }
            $this->runs->markSucceeded($runId, $normalized, $result->metadata, $result->durationMs);
        } catch (\Throwable $e) {
            $this->runs->markFailed($runId, 'OUTPUT_VALIDATION_FAILED', $e->getMessage(), $result->metadata, $result->durationMs);
        }
        return $this->runs->runWithResults($runId);
    }

    /** @param array<int,array<string,mixed>> $required @param array<int,array<string,mixed>> $selected @return array<int,array<string,mixed>> */
    private function mergeInstructions(array $required, array $selected): array
    {
        $seen = [];
        $merged = [];
        foreach (array_merge($required, $selected) as $block) {
            $id = (int)$block['id'];
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $merged[] = $block;
        }
        return $merged;
    }

    /** @param array<string,mixed> $payload @param array<string,mixed> $field @param array<string,mixed> $preset @return array<int,array<string,mixed>> */
    private function contextItemsForRun(array $payload, array $field, array $preset): array
    {
        $items = is_array($preset['items'] ?? null) ? $preset['items'] : [];
        $requested = is_array($payload['context_variable_keys'] ?? null)
            ? array_values(array_unique(array_map('strval', $payload['context_variable_keys'])))
            : [];
        if (!$requested) {
            return $items;
        }
        $allowed = array_flip($field['allowed_context_keys']);
        $requested = array_values(array_filter($requested, static fn(string $key): bool => isset($allowed[$key])));
        if (!in_array('field_value', $requested, true) && isset($allowed['field_value'])) {
            array_unshift($requested, 'field_value');
        }
        $byKey = [];
        foreach ($items as $item) {
            $byKey[(string)$item['variable_key']] = $item;
        }
        $selected = [];
        foreach ($requested as $index => $key) {
            $selected[] = $byKey[$key] ?? [
                'variable_key' => $key,
                'sort_order' => ($index + 1) * 10,
                'required' => $key === 'field_value' ? 1 : 0,
                'options_json' => '{}',
            ];
        }
        return $selected;
    }

    /** @return array<string,mixed> */
    private function safeProvider(array $provider): array
    {
        unset($provider['secret_ref']);
        return $provider;
    }

    /** @return array<int,string> */
    private function providerWarnings(array $compiled, array $provider): array
    {
        $settings = json_decode((string)($provider['settings_json'] ?? '{}'), true) ?: [];
        $budget = (int)($settings['input_budget_tokens'] ?? 12000);
        return (int)$compiled['approx_tokens'] > $budget ? ['Approximate prompt size exceeds provider profile budget.'] : [];
    }

    private function providerFor(array $provider): \App\AiAssist\Providers\ProviderInterface
    {
        return (string)$provider['driver'] === 'mock' || (string)$provider['execution_mode'] === 'mock'
            ? new MockProvider()
            : new OpenAiCompatibleProvider();
    }

    private function positiveInt(mixed $value): ?int
    {
        return is_numeric((string)$value) && (int)$value > 0 ? (int)$value : null;
    }

    private function nonNegativeInt(mixed $value): ?int
    {
        return is_numeric((string)$value) && (int)$value >= 0 ? (int)$value : null;
    }

    /** @return array<string,mixed> */
    private function promptLibrary(string $fieldKey, ?int $selectedPromptId = null): array
    {
        $prompts = $this->prompts->promptsForField($fieldKey);
        $promptVersions = [];
        foreach ($prompts as $prompt) {
            $promptVersions[(int)$prompt['id']] = $this->prompts->versionsForPrompt((int)$prompt['id']);
        }
        return [
            'prompts' => $prompts,
            'prompt_versions' => $promptVersions,
            'selected_prompt_id' => $selectedPromptId,
        ];
    }

    /** @param array<string,mixed> $payload @param array<string,mixed> $provider */
    private function selectedModel(array $payload, array $provider): string
    {
        $model = trim((string)($payload['model'] ?? ''));
        if ($model === '') {
            $model = trim((string)($provider['model'] ?? ''));
        }
        if ($model === '' || mb_strlen($model) > 190 || !preg_match('/^[A-Za-z0-9._:\/@+-]+$/', $model)) {
            throw new \RuntimeException('Selected model is invalid.');
        }
        return $model;
    }

    /** @param array<int,array<string,string>> $messages @return array<int,array<string,string>> */
    private function browserLocalMessages(array $messages, string $model): array
    {
        if (!preg_match('/qwen/i', $model)) {
            return $messages;
        }
        foreach ($messages as $index => $message) {
            if (($message['role'] ?? '') !== 'user') {
                continue;
            }
            $content = (string)($message['content'] ?? '');
            if (!str_starts_with(ltrim($content), '/no_think')) {
                $messages[$index]['content'] = "/no_think\nReturn the final JSON only. Do not spend tokens on hidden reasoning.\n\n" . $content;
            }
            break;
        }
        return $messages;
    }

    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private function assertLoopback(string $baseUrl): void
    {
        $host = strtolower((string)(parse_url($baseUrl, PHP_URL_HOST) ?? ''));
        if (!in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new \RuntimeException('Browser-local provider must use a loopback host.');
        }
    }

    private function lastJsonObject(string $text): ?string
    {
        $last = null;
        $length = strlen($text);
        for ($start = 0; $start < $length; $start++) {
            if ($text[$start] !== '{') {
                continue;
            }
            $depth = 0;
            $inString = false;
            $escape = false;
            for ($offset = $start; $offset < $length; $offset++) {
                $char = $text[$offset];
                if ($escape) {
                    $escape = false;
                    continue;
                }
                if ($char === '\\') {
                    $escape = $inString;
                    continue;
                }
                if ($char === '"') {
                    $inString = !$inString;
                    continue;
                }
                if ($inString) {
                    continue;
                }
                if ($char === '{') {
                    $depth++;
                } elseif ($char === '}') {
                    $depth--;
                    if ($depth === 0) {
                        $candidate = substr($text, $start, $offset - $start + 1);
                        if (json_decode($candidate, true) !== null) {
                            $last = $candidate;
                        }
                        break;
                    }
                }
            }
        }
        return $last;
    }
}
