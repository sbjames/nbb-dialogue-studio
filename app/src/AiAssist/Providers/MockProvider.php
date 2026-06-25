<?php
declare(strict_types=1);

namespace App\AiAssist\Providers;

final class MockProvider implements ProviderInterface
{
    public function generate(array $profile, array $request): ProviderResult
    {
        $start = microtime(true);
        $messages = $request['messages'] ?? [];
        $joined = json_encode($messages, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
        if (str_contains($joined, 'AI_ASSIST_FORCE_429')) {
            return new ProviderResult(false, [], ['mode' => 'forced_429'], 'RATE_LIMIT', 'Provider rate limit.', (int)((microtime(true) - $start) * 1000));
        }
        if (str_contains($joined, 'AI_ASSIST_FORCE_EMPTY')) {
            return new ProviderResult(true, [''], ['mode' => 'forced_empty'], null, null, (int)((microtime(true) - $start) * 1000));
        }
        $field = (string)($request['field_key'] ?? 'field');
        $goal = (string)($request['goal'] ?? '');
        $value = (string)($request['current_value'] ?? '');
        $mode = (string)($request['output_mode'] ?? 'replacement_text');
        if ($mode === 'alternatives') {
            $base = trim($value) !== '' ? trim($value) : 'dialogue line';
            $content = "1. [AI Assist {$field}] {$base} -- option A; goal={$goal}\n2. [AI Assist {$field}] {$base} -- option B; goal={$goal}\n3. [AI Assist {$field}] {$base} -- option C; goal={$goal}";
        } else {
            $content = '[AI Assist ' . $field . '] ' . trim($value . ' ' . ($goal !== '' ? 'Goal: ' . $goal : 'Refined.'));
        }
        return new ProviderResult(true, [$content], [
            'provider' => 'mock',
            'model' => (string)($profile['model'] ?? 'ai-assist-mock'),
            'captured_contains_goal' => $goal !== '' && str_contains($joined, $goal),
            'captured_contains_field_value' => $value !== '' && str_contains($joined, $value),
            'input_tokens' => (int)ceil(strlen($joined) / 4),
            'output_tokens' => (int)ceil(strlen($content) / 4),
        ], null, null, (int)((microtime(true) - $start) * 1000));
    }

    public function test(array $profile): ProviderResult
    {
        return new ProviderResult(true, ['Mock provider ready.'], ['models' => [(string)($profile['model'] ?? 'ai-assist-mock')]]);
    }
}
