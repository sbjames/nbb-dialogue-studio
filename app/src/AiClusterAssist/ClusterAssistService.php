<?php
declare(strict_types=1);

namespace App\AiClusterAssist;

use App\AiAssist\ContextRegistry;
use App\AiAssist\Database;
use App\AiAssist\DynamicContextService;
use App\AiAssist\FieldRegistry;
use App\AiAssist\PromptCompiler;
use App\AiAssist\PromptRepository;
use App\AiAssist\Providers\OpenAiCompatibleProvider;
use App\AiAssist\Providers\ProviderResult;

final class ClusterAssistService
{
    public function __construct(
        private ClusterDefinitionRepository $definitions = new ClusterDefinitionRepository(),
        private ClusterRequestValidator $requests = new ClusterRequestValidator(),
        private ClusterContextBuilder $contextBuilder = new ClusterContextBuilder(),
        private PromptRepository $prompts = new PromptRepository(),
        private ContextRegistry $contexts = new ContextRegistry(),
        private PromptCompiler $compiler = new PromptCompiler(),
        private ClusterResponseValidator $responses = new ClusterResponseValidator(),
        private DynamicContextService $dynamicContexts = new DynamicContextService(),
    ) {}

    /** @return array<string,mixed> */
    public function bootstrap(array $payload): array
    {
        $this->assertEnabled();
        Database::ensureSchema();
        $definition = $this->definitions->require((string)($payload['cluster_key'] ?? ''));
        $entityId = $this->positiveInt($payload['entity_id'] ?? null);
        if ($entityId === null) {
            throw new \RuntimeException('A valid cluster entity is required.');
        }
        $context = $this->contextBuilder->build($definition, [
            'entity_id' => $entityId,
            'parent_scene_id' => $this->positiveInt($payload['parent_scene_id'] ?? null),
        ]);
        $field = FieldRegistry::get((string)$definition['field_key']);
        $promptRows = $this->prompts->promptsForField((string)$field['field_key']);
        return [
            'schema_version' => 1,
            'cluster' => $this->definitions->presentation($definition),
            'clusters' => [$this->definitions->presentation($definition)],
            'prompts' => array_map(static fn(array $prompt): array => [
                'id' => (int)$prompt['id'],
                'key' => (string)$prompt['prompt_key'],
                'name' => (string)$prompt['name'],
                'description' => (string)($prompt['description'] ?? ''),
                'version' => (int)($prompt['current_version_number'] ?? 0),
                'is_default' => (int)($prompt['is_default'] ?? 0) === 1,
            ], $promptRows),
            'providers' => $this->safeProviders($this->prompts->providerProfiles()),
            'context_summary' => array_map(static fn(string $label): array => [
                'label' => $label,
                'status' => 'included',
            ], array_values(array_map('strval', $context['source_labels'] ?? []))),
            'context_templates' => $this->dynamicContexts->bootstrap([
                'scene_id' => $context['scene_id'] ?? null,
            ])['templates'],
        ];
    }

    /** @return array<string,mixed> */
    public function generate(array $payload): array
    {
        $this->assertEnabled();
        $compiled = $this->compile($payload);
        $provider = $this->prompts->requireProvider($compiled['request']['provider_profile_id']);
        if ((string)$provider['execution_mode'] === 'browser_local') {
            throw new \RuntimeException('Use browser-local start for this provider.');
        }
        $provider['model'] = $this->selectedModel($compiled['request'], $provider);
        $provider = $this->withTemperature($provider, (float)$compiled['request']['temperature']);
        if ((string)$provider['execution_mode'] === 'mock' || (string)$provider['driver'] === 'mock') {
            return $this->mockResult($compiled);
        }
        $result = (new OpenAiCompatibleProvider())->generate($provider, [
            'request_uuid' => $this->uuid(),
            'messages' => $compiled['messages'],
            'model' => (string)$provider['model'],
            'field_key' => (string)$compiled['field']['field_key'],
            'current_value' => $compiled['field_value'],
            'goal' => $compiled['request']['message'],
            'output_mode' => 'cluster_proposals',
        ]);
        return $this->providerResult($compiled, $result);
    }

    /** @return array<string,mixed> */
    public function startLocalRun(array $payload): array
    {
        $this->assertEnabled();
        $compiled = $this->compile($payload);
        $provider = $this->prompts->requireProvider($compiled['request']['provider_profile_id']);
        if ((string)$provider['execution_mode'] !== 'browser_local') {
            throw new \RuntimeException('Selected provider is not browser-local.');
        }
        $provider['model'] = $this->selectedModel($compiled['request'], $provider);
        $this->assertLoopback((string)$provider['base_url']);
        $requestUuid = $this->uuid();
        $nonce = bin2hex(random_bytes(24));
        $_SESSION['ai_cluster_runs'][$requestUuid] = [
            'nonce_hash' => hash('sha256', $nonce),
            'expires_at' => time() + 900,
            'compiled' => $compiled,
        ];
        $settings = json_decode((string)($provider['settings_json'] ?? '{}'), true) ?: [];
        return [
            'run_id' => $requestUuid,
            'nonce' => $nonce,
            'local_request' => [
                'url' => rtrim((string)$provider['base_url'], '/') . '/chat/completions',
                'headers' => ['Content-Type' => 'application/json'],
                'body' => [
                    'model' => (string)$provider['model'],
                    'messages' => $compiled['messages'],
                    'temperature' => (float)$compiled['request']['temperature'],
                    'max_tokens' => (int)($settings['max_tokens'] ?? 6000),
                ],
            ],
        ];
    }

    /** @return array<string,mixed> */
    public function completeLocalRun(array $payload): array
    {
        $this->assertEnabled();
        $runId = (string)($payload['run_id'] ?? '');
        $nonce = (string)($payload['nonce'] ?? '');
        $run = $_SESSION['ai_cluster_runs'][$runId] ?? null;
        if (!is_array($run) || $nonce === '' || !hash_equals((string)$run['nonce_hash'], hash('sha256', $nonce))) {
            throw new \RuntimeException('Local run is missing or expired.');
        }
        unset($_SESSION['ai_cluster_runs'][$runId]);
        if ((int)$run['expires_at'] < time()) {
            throw new \RuntimeException('Local run expired.');
        }
        if (!empty($payload['error'])) {
            throw new \RuntimeException((string)$payload['error']);
        }
        $raw = is_array($payload['provider_response'] ?? null) ? $payload['provider_response'] : [];
        return $this->normalizeRawResponse(
            (array)$run['compiled'],
            $this->contentFromProviderResponse($raw),
            ['browser_local' => true, 'model' => $raw['model'] ?? null]
        );
    }

    /** @return array<string,mixed> */
    private function compile(array $payload): array
    {
        Database::ensureSchema();
        $definition = $this->definitions->require((string)($payload['cluster_key'] ?? ''));
        $request = $this->requests->validate($payload, $definition);
        $canonicalContext = $this->contextBuilder->build($definition, $request);
        $field = FieldRegistry::get((string)$definition['field_key']);
        $prompt = $this->selectedPrompt((string)$field['field_key'], $request['prompt_id']);
        $version = $this->prompts->requireVersion((int)$prompt['id'], null);
        $promptContext = $this->promptContext($version);
        $hasRunContext = $request['context_template_id'] !== null || $request['context_selection'] !== null;
        $dynamicPacket = $this->dynamicContexts->resolveForCluster(
            (int)$canonicalContext['scene_id'],
            (string)$request['entity_type'] === 'exchange_draft' ? (int)$request['entity_id'] : null,
            $hasRunContext ? $request['context_template_id'] : $this->positiveInt($promptContext['context_template_id'] ?? null),
            $hasRunContext ? $request['context_template_version'] : $this->positiveInt($promptContext['context_template_version'] ?? null),
            $hasRunContext ? $request['context_selection'] : (is_array($promptContext['context_selection'] ?? null) ? $promptContext['context_selection'] : null)
        );
        if ($dynamicPacket !== null) {
            if (empty($dynamicPacket['usable'])) {
                throw new \RuntimeException('The selected context packet contains no usable values for this scene.');
            }
            $dynamicPacket['focused_exchange_override'] = [
                'rule' => 'Current unsaved Exchange Assist fields override saved context values for the focused exchange.',
                'fields' => $request['fields'],
            ];
            $canonicalContext['canonical']['selected_context_packet'] = $dynamicPacket;
            $templateName = trim((string)($dynamicPacket['template']['name'] ?? ''));
            $canonicalContext['source_labels'][] = $templateName !== ''
                ? 'Dynamic context: ' . $templateName
                : 'Dynamic context: one-off selection';
        }
        $preset = $this->minimalPreset((string)$field['field_key'], $field['allowed_context_keys']);

        $clusterInput = [
            'schema_version' => 1,
            'mode' => $request['mode'],
            'cluster_key' => $definition['cluster_key'],
            'main_goal' => $definition['main_goal'],
            'field_contract' => $definition['fields'],
            'current_fields' => $request['fields'],
            'locked_fields' => $request['locked_fields'],
            'target_field_key' => $request['target_field_key'],
            'beat_key' => $request['beat_key'] ?? null,
            'canonical_context' => $canonicalContext['canonical'],
            'conversation' => $request['history'],
            'user_request' => $request['message'],
        ];
        $fieldValue = json_encode($clusterInput, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $parentContext = ['scene_id' => $canonicalContext['scene_id'] ?? null];
        $contextValues = $this->contexts->resolveAll([
            'entity_id' => $request['entity_id'],
            'current_value' => $fieldValue,
            'goal' => $request['message'],
            'parent_context' => $parentContext,
        ], $field, $preset['items'] ?? []);
        $modeInstruction = match ($request['mode']) {
            'quick_edit' => 'Quick edit only field ' . $request['target_field_key'] . '. Return at most one change for that exact field.',
            'field_chat' => 'Discuss only field ' . $request['target_field_key'] . '. Answer conversationally and, if proposing a change, return at most one change for that exact field.',
            'cluster_chat' => 'Respond conversationally to the user request and propose only changes that materially improve the cluster.',
            default => 'Review the whole cluster and generate a coordinated set of selective improvements.',
        };
        $compiled = $this->compiler->compile(
            $field,
            $version,
            $contextValues,
            $this->prompts->instructionBlocksForPrompt((int)$prompt['id']),
            $fieldValue,
            $request['message'],
            $modeInstruction
        );
        return $compiled + [
            'definition' => $definition,
            'field' => $field,
            'prompt' => $prompt,
            'version' => $version,
            'preset' => $preset,
            'field_value' => $fieldValue,
            'context_values' => $contextValues,
            'context_source_labels' => $canonicalContext['source_labels'] ?? [],
            'request' => $request,
        ];
    }

    /** @return array<string,mixed> */
    private function selectedPrompt(string $fieldKey, ?int $promptId): array
    {
        if ($promptId !== null) {
            return $this->prompts->requirePromptForField($promptId, $fieldKey);
        }
        $rows = $this->prompts->promptsForField($fieldKey);
        foreach ($rows as $prompt) {
            if ((int)($prompt['is_default'] ?? 0) === 1) {
                return $prompt;
            }
        }
        if (!$rows) {
            throw new \RuntimeException('Cluster prompt is not seeded.');
        }
        return $rows[0];
    }

    /** @param array<string,mixed> $version @return array<string,mixed> */
    private function promptContext(array $version): array
    {
        $params = json_decode((string)($version['model_params_json'] ?? '{}'), true);
        return is_array($params) && is_array($params['cluster_context'] ?? null)
            ? $params['cluster_context']
            : [];
    }

    /** @param array<int,string> $allowedKeys @return array<string,mixed> */
    private function minimalPreset(string $fieldKey, array $allowedKeys): array
    {
        foreach ($this->prompts->contextPresetsForField($fieldKey, $allowedKeys) as $preset) {
            if ((string)($preset['preset_key'] ?? '') === 'minimal') {
                return $preset;
            }
        }
        throw new \RuntimeException('Minimal AI context preset is missing.');
    }

    /** @return array<string,mixed> */
    private function mockResult(array $compiled): array
    {
        $changes = [];
        foreach ($compiled['request']['fields'] as $key => $value) {
            if (in_array($compiled['request']['mode'], ['quick_edit', 'field_chat'], true) && $key !== $compiled['request']['target_field_key']) {
                continue;
            }
            if (in_array($key, $compiled['request']['locked_fields'], true)) {
                continue;
            }
            $changes[] = [
                'field_key' => $key,
                'value' => trim((string)$value) !== '' ? '[AI Cluster] ' . (string)$value : '[AI Cluster] ' . (string)$compiled['definition']['fields'][$key]['role'],
                'reason' => 'Mock cluster proposal.',
            ];
        }
        $raw = json_encode(['message' => 'Mock cluster proposal ready.', 'changes' => $changes], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        return $this->normalizeRawResponse($compiled, $raw, ['provider' => 'mock']);
    }

    /** @return array<string,mixed> */
    private function providerResult(array $compiled, ProviderResult $result): array
    {
        if (!$result->success) {
            throw new \RuntimeException($result->errorMessage ?: $result->errorCode ?: 'Provider failed.');
        }
        return $this->normalizeRawResponse($compiled, (string)($result->candidates[0] ?? ''), $result->metadata);
    }

    /** @return array<string,mixed> */
    private function normalizeRawResponse(array $compiled, string $raw, array $metadata): array
    {
        $request = $compiled['request'];
        $normalized = $this->responses->normalize(
            $raw,
            $compiled['definition'],
            $request['locked_fields'],
            $request['fields'],
            $request['mode'],
            $request['target_field_key']
        );
        return [
            'schema_version' => 1,
            'cluster' => $this->definitions->presentation($compiled['definition']),
            'assistant_message' => $normalized['assistant_message'],
            'proposals' => $normalized['proposals'],
            'warnings' => $normalized['warnings'],
            'meta' => [
                'cluster_key' => $compiled['definition']['cluster_key'],
                'mode' => $request['mode'],
                'prompt_id' => (int)$compiled['prompt']['id'],
                'prompt_name' => (string)$compiled['prompt']['name'],
                'prompt_version' => (int)$compiled['version']['version_number'],
                'context_sources' => array_values($compiled['context_source_labels']),
            ] + $metadata,
        ];
    }

    private function contentFromProviderResponse(array $raw): string
    {
        foreach (($raw['choices'] ?? []) as $choice) {
            $content = $choice['message']['content'] ?? $choice['text'] ?? '';
            if (is_string($content) && trim($content) !== '') {
                return $content;
            }
            $reasoning = $choice['message']['reasoning_content'] ?? '';
            if (is_string($reasoning) && trim($reasoning) !== '') {
                return $reasoning;
            }
        }
        throw new \RuntimeException('Provider returned no text content.');
    }

    /** @param array<int,array<string,mixed>> $providers @return array<int,array<string,mixed>> */
    private function safeProviders(array $providers): array
    {
        return array_map(static function (array $provider): array {
            $settings = json_decode((string)($provider['settings_json'] ?? '{}'), true) ?: [];
            unset($provider['secret_ref'], $provider['settings_json']);
            $provider['default_temperature'] = (float)($settings['temperature'] ?? 0.7);
            return $provider;
        }, $providers);
    }

    /** @param array<string,mixed> $request @param array<string,mixed> $provider */
    private function selectedModel(array $request, array $provider): string
    {
        $configured = trim((string)($provider['model'] ?? ''));
        $requested = trim((string)($request['model'] ?? ''));
        $model = (string)$provider['execution_mode'] === 'browser_local' ? ($requested ?: $configured) : $configured;
        if ((string)$provider['execution_mode'] !== 'browser_local' && $requested !== '' && $requested !== $configured) {
            throw new \RuntimeException('Selected model is not allowed for this provider.');
        }
        if ($model === '' || mb_strlen($model) > 190 || !preg_match('/^[A-Za-z0-9._:\/@+-]+$/', $model)) {
            throw new \RuntimeException('Selected model is invalid.');
        }
        return $model;
    }

    /** @param array<string,mixed> $provider @return array<string,mixed> */
    private function withTemperature(array $provider, float $temperature): array
    {
        $settings = json_decode((string)($provider['settings_json'] ?? '{}'), true) ?: [];
        $settings['temperature'] = max(0.0, min(2.0, $temperature));
        $provider['settings_json'] = json_encode($settings, JSON_UNESCAPED_SLASHES) ?: '{}';
        return $provider;
    }

    private function assertEnabled(): void
    {
        $flag = strtolower(trim((string)getenv('AI_CLUSTER_ASSIST_ENABLED')));
        if (in_array($flag, ['0', 'false', 'off', 'disabled'], true)) {
            throw new \RuntimeException('AI Cluster Assist is disabled.');
        }
    }

    private function positiveInt(mixed $value): ?int
    {
        return is_numeric((string)$value) && (int)$value > 0 ? (int)$value : null;
    }

    private function assertLoopback(string $baseUrl): void
    {
        $host = strtolower((string)(parse_url($baseUrl, PHP_URL_HOST) ?? ''));
        if (!in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new \RuntimeException('Browser-local provider must use a loopback host.');
        }
    }

    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
