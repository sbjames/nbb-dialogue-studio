<?php
declare(strict_types=1);

namespace App\AiAssist;

final class PromptCompiler
{
    /** @param array<string,mixed> $field @param array<string,mixed> $version @param array<int,array<string,mixed>> $contextValues @param array<int,array<string,mixed>> $instructions @return array<string,mixed> */
    public function compile(array $field, array $version, array $contextValues, array $instructions, string $fieldValue, string $goal, string $adHocInstruction = '', ?array $draft = null): array
    {
        $system = $draft['system_template'] ?? (string)$version['system_template'];
        $user = $draft['user_template'] ?? (string)$version['user_template'];
        $contract = $draft['output_contract'] ?? (string)$version['output_contract'];
        $contextByKey = [];
        foreach ($contextValues as $value) {
            $contextByKey[(string)$value['key']] = (string)$value['text'];
        }
        $instructionText = $this->instructionText($instructions, $adHocInstruction);
        $contextBlock = $this->contextBlock($contextValues);
        $vars = [
            'field_value' => $fieldValue,
            'field_label' => (string)$field['label'],
            'goal' => $goal,
            'additional_instructions' => $instructionText,
            'context_block' => $contextBlock,
            'output_contract' => $contract,
        ] + $contextByKey;

        $unknown = array_values(array_unique(array_merge($this->unknownPlaceholders($system, $vars), $this->unknownPlaceholders($user, $vars), $this->unknownPlaceholders($contract, $vars))));
        if ($unknown) {
            throw new \RuntimeException('Unknown prompt placeholder: ' . implode(', ', $unknown));
        }

        $messages = [
            ['role' => 'system', 'content' => $this->replaceOnce($system, $vars)],
            ['role' => 'user', 'content' => $this->replaceOnce($user, $vars)],
        ];
        $characters = mb_strlen($messages[0]['content']) + mb_strlen($messages[1]['content']);
        return [
            'messages' => $messages,
            'context_block' => $contextBlock,
            'instruction_text' => $instructionText,
            'approx_tokens' => (int)ceil($characters / 4),
            'character_count' => $characters,
            'warnings' => $characters > 32000 ? ['Compiled request is large for smaller local models.'] : [],
        ];
    }

    /** @param array<int,array<string,mixed>> $instructions */
    private function instructionText(array $instructions, string $adHocInstruction): string
    {
        $lines = [];
        foreach ($instructions as $instruction) {
            $body = trim((string)($instruction['body'] ?? ''));
            if ($body !== '') {
                $lines[] = '- ' . $body;
            }
        }
        $adHocInstruction = trim($adHocInstruction);
        if ($adHocInstruction !== '') {
            $lines[] = '- ' . $adHocInstruction;
        }
        return $lines ? implode("\n", $lines) : '- No additional reusable instructions selected.';
    }

    /** @param array<int,array<string,mixed>> $contextValues */
    private function contextBlock(array $contextValues): string
    {
        $chunks = [];
        foreach ($contextValues as $value) {
            if (!in_array((string)$value['status'], ['available', 'truncated'], true)) {
                $chunks[] = '### ' . (string)$value['label'] . "\n[" . (string)$value['status'] . '] ' . (string)($value['reason'] ?? 'No value.');
                continue;
            }
            $chunks[] = '### ' . (string)$value['label'] . ' (' . (string)$value['key'] . ")\n" . (string)$value['text'];
        }
        return $chunks ? implode("\n\n---\n\n", $chunks) : 'No context selected.';
    }

    /** @param array<string,string> $vars @return array<int,string> */
    private function unknownPlaceholders(string $template, array $vars): array
    {
        preg_match_all('/{{\s*([a-zA-Z0-9_.-]+)\s*}}/', $template, $matches);
        $unknown = [];
        foreach ($matches[1] ?? [] as $name) {
            if (!array_key_exists($name, $vars)) {
                $unknown[] = $name;
            }
        }
        return $unknown;
    }

    /** @param array<string,string> $vars */
    private function replaceOnce(string $template, array $vars): string
    {
        return preg_replace_callback('/{{\s*([a-zA-Z0-9_.-]+)\s*}}/', static fn(array $m): string => (string)($vars[$m[1]] ?? $m[0]), $template) ?? $template;
    }
}
