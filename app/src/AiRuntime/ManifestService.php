<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class ManifestService
{
    public function manifest(string $gptKey = Database::GPT_KEY): array
    {
        $instructions = new InstructionRepository();
        $modules = new ModuleRepository();
        $profile = $instructions->profile($gptKey);
        if (!$profile) {
            throw new RuntimeError('UNKNOWN_GPT_PROFILE', 'The requested GPT profile does not exist.', false, 404);
        }

        return [
            'gpt_key' => $gptKey,
            'manifest_version' => '2026-06-16.1',
            'profile' => [
                'name' => (string)$profile['name'],
                'description' => (string)($profile['description'] ?? ''),
                'static_instruction_version' => (string)($profile['static_instruction_version'] ?? ''),
            ],
            'global_instruction_keys' => $instructions->activeGlobalKeys($gptKey),
            'modules' => $modules->activeModulesWithOperations(),
            'intent_hints' => array_map(fn(array $intent) => [
                'intent_key' => $intent['intent_key'],
                'when_to_use' => $intent['classifier_hint'],
                'required_context_bundle_key' => $intent['required_context_bundle_key'],
                'allowed_operation_keys' => $intent['allowed_operation_keys'],
            ], $modules->activeIntentRules($gptKey)),
        ];
    }
}
