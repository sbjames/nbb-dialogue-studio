<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class PlannerService
{
    public function plan(array $payload, string $requestId): array
    {
        $gptKey = trim((string)($payload['gpt_key'] ?? Database::GPT_KEY)) ?: Database::GPT_KEY;
        $userRequest = trim((string)($payload['user_request'] ?? ''));
        if ($userRequest === '') {
            throw new RuntimeError('MISSING_USER_REQUEST', 'user_request is required.', true, 422);
        }

        $knownSelectors = $payload['known_selectors'] ?? [];
        if (!is_array($knownSelectors)) {
            $knownSelectors = [];
        }

        $moduleRepository = new ModuleRepository();
        $rules = $moduleRepository->activeIntentRules($gptKey);
        $selected = $this->selectIntent($userRequest, $rules);
        $selectors = $this->extractSelectors($userRequest, $knownSelectors);

        if (!$selected) {
            $data = [
                'intent_key' => 'clarification.required',
                'confidence' => 0.2,
                'required_instruction_keys' => ['global.runtime.rules'],
                'required_context_bundle_key' => null,
                'extracted_selectors' => $selectors,
                'missing_required_selectors' => [],
                'allowed_operation_keys' => [],
                'next_action' => 'askUser',
                'notes_for_gpt' => 'Ask one concise clarification question. Do not fetch broad context.',
            ];
            $this->recordPlan($requestId, $gptKey, $userRequest, $data);
            return $data;
        }

        $missing = [];
        if ($selected['intent_key'] === 'dialogue.generate' && empty($selectors['scene_id'])) {
            $missing[] = 'scene_id';
        }

        $nextAction = 'answer';
        $notes = 'Use only the returned runtime guidance.';
        if ($selected['required_context_bundle_key'] !== null) {
            $nextAction = $missing ? 'askUser' : 'getContextPack';
            if ($missing) {
                $notes = 'Ask for the missing scene selector. Do not fetch broad canon.';
            } elseif ($selected['intent_key'] === 'dialogue.rules.read') {
                $notes = 'Fetch the context pack and summarize the returned dialogue writing rules. No scene selector is required for this rules-only request.';
            } elseif ($selected['intent_key'] === 'exchange.dialogue.preview_recipes') {
                $notes = 'Fetch the exchange workflow context, then use exchange.dialogue.current_scene to identify the next, current, or selected exchange and available exchange recipes. Generate previews in chat only; do not save.';
            } elseif ($selected['default_operation_key'] !== null) {
                $notes = 'Fetch the context pack, then use the default operation if the user is asking for live site data. Do not fetch broad canon.';
            } else {
                $notes = 'Fetch the context pack before writing dialogue. Do not fetch broad canon.';
            }
        } elseif ($selected['default_operation_key'] !== null) {
            $nextAction = 'executeOperation';
            $notes = 'Use executeOperation only after required payload fields and confirmation policy are satisfied.';
        }

        $data = [
            'intent_key' => $selected['intent_key'],
            'confidence' => $selected['confidence'],
            'required_instruction_keys' => $selected['required_instruction_keys'],
            'required_context_bundle_key' => $selected['required_context_bundle_key'],
            'extracted_selectors' => $selectors,
            'missing_required_selectors' => $missing,
            'allowed_operation_keys' => $selected['allowed_operation_keys'],
            'default_operation_key' => $selected['default_operation_key'],
            'next_action' => $nextAction,
            'notes_for_gpt' => $notes,
        ];
        $this->recordPlan($requestId, $gptKey, $userRequest, $data);

        if ($missing) {
            throw new RuntimeError('MISSING_SELECTOR', 'The request appears to require a scene, but no scene_id or scene title was detected.', true, 422);
        }

        return $data;
    }

    private function selectIntent(string $userRequest, array $rules): ?array
    {
        $text = strtolower($userRequest);
        $candidates = [];
        foreach ($rules as $rule) {
            $score = 0;
            foreach ($rule['example_phrases'] as $phrase) {
                $phrase = strtolower((string)$phrase);
                if ($phrase !== '' && str_contains($text, $phrase)) {
                    $score += 60;
                }
            }
            if ($rule['intent_key'] === 'dialogue.generate') {
                if (preg_match('/\b(write|draft|rewrite|revise|generate|create|improve|punch up)\b/', $text)) {
                    $score += 35;
                }
                if (preg_match('/\b(dialogue|dialog|scene|exchange|conversation|script|line|lines)\b/', $text)) {
                    $score += 35;
                }
            }
            if ($rule['intent_key'] === 'dialogue.rules.read') {
                if (preg_match('/\b(writing|dialogue|dialog|dialogue-generation|dialogue generation)\b.*\b(rules?|instructions?|guidance|style)\b/', $text)) {
                    $score += 85;
                }
                if (preg_match('/\b(rules?|instructions?|guidance|style)\b.*\b(write|writing|generate|dialogue|dialog)\b/', $text)) {
                    $score += 85;
                }
                if (preg_match('/\b(automatically use|use when you generate|use to generate|writing instructions)\b/', $text)) {
                    $score += 50;
                }
            }
            if ($rule['intent_key'] === 'dialogue.save') {
                if (preg_match('/\b(save|store|commit|canonise|canonize|keep|update)\b/', $text)) {
                    $score += 45;
                }
                if (preg_match('/\b(dialogue|dialog|draft|scene|lines|script)\b/', $text)) {
                    $score += 25;
                }
            }
            if ($rule['intent_key'] === 'recipe.lens') {
                if (preg_match('/\b(recipe|recipes|lens|preview|previews|compare)\b/', $text)) {
                    $score += 35;
                }
                if (preg_match('/\b(every|all|each|plays?|fit|tailor)\b/', $text)) {
                    $score += 25;
                }
            }
            if ($rule['intent_key'] === 'exchange.dialogue.preview_recipes') {
                if (preg_match('/\b(preview|previews|variant|variants|option|options)\b.*\b(dialogue|dialog|lines)\b.*\b(exchange recipes?|recipes?)\b/', $text)) {
                    $score += 90;
                }
                if (preg_match('/\b(generate|write|draft|create)\b.*\b(dialogue|dialog|lines)\b.*\b(each|every|all)\b.*\b(exchange recipes?|recipes?)\b/', $text)) {
                    $score += 90;
                }
                if (preg_match('/\bnext exchang(?:e)?\b.*\b(generate|write|draft|create)?\b.*\b(dialogue|dialog|lines)\b.*\b(recipe|recipes)\b/', $text)) {
                    $score += 85;
                }
                if (preg_match('/\bnext exchang(?:e)?\b.*\b(recipe|recipes)\b.*\b(dialogue|dialog|lines)\b/', $text)) {
                    $score += 85;
                }
                if (preg_match('/\b(dialogue|dialog|lines)\b.*\b(each|every|all)\b.*\b(exchange recipes?|recipes?)\b/', $text)) {
                    $score += 75;
                }
                if (preg_match('/\bexchange\b.*\b(dialogue|dialog|lines)\b.*\b(recipe|recipes)\b.*\bpreview/', $text)) {
                    $score += 75;
                }
            }
            if ($rule['intent_key'] === 'exchange.recipes') {
                if (preg_match('/\b(exchange recipes?|tailored exchange recipes?|micro[- ]recipes?)\b/', $text)) {
                    $score += 85;
                }
                if (preg_match('/\b(generate|create|draft|show|make|tailor|revise)\b.*\bexchanges?\b.*\brecipes?\b/', $text)) {
                    $score += 70;
                }
                if (preg_match('/\brecipes?\b.*\b(each|all|every|current)\b.*\bexchanges?\b/', $text)) {
                    $score += 65;
                }
            }
            if ($rule['intent_key'] === 'exchange.plan') {
                if (preg_match('/\b(exchange plan|ordered exchanges|break .*exchange|plan .*exchange)\b/', $text)) {
                    $score += 55;
                }
            }
            if ($rule['intent_key'] === 'exchange.dialogue.read') {
                if (preg_match('/\b(get|show|list|return|fetch|pull|extract)\b.*\b(dialogue|dialog|lines)\b.*\bexchanges?\b/', $text)) {
                    $score += 80;
                }
                if (preg_match('/\bexchanges?\b.*\b(dialogue|dialog|lines)\b/', $text)) {
                    $score += 70;
                }
                if (preg_match('/\b(current saved dialogue|saved exchange dialogue|current exchange plan)\b/', $text)) {
                    $score += 35;
                }
            }
            if ($rule['intent_key'] === 'exchange.write') {
                if (preg_match('/\b(exchange)\s*#?\s*\d+\b/', $text) || preg_match('/\b(write|rewrite|revise|work on|save)\b.*\bexchange\b/', $text)) {
                    $score += 55;
                }
            }
            if ($rule['intent_key'] === 'continuity.review') {
                if (preg_match('/\b(canon|continuity|contradiction|callback|pressure debt|song structure|future payoff|arc)\b/', $text)) {
                    $score += 50;
                }
            }
            if (preg_match('/scene\s*#?\s*\d+/i', $userRequest)) {
                $score += 10;
            }
            if ($score > 0) {
                $rule['confidence'] = min(0.95, max(0.45, $score / 100));
                $candidates[] = $rule;
            }
        }
        if (!$candidates) {
            return null;
        }
        usort($candidates, fn(array $a, array $b) => [$b['confidence'], -$b['priority']] <=> [$a['confidence'], -$a['priority']]);
        return $candidates[0];
    }

    private function extractSelectors(string $userRequest, array $knownSelectors): array
    {
        $selectors = $knownSelectors;
        if (isset($selectors['scene_id']) && is_numeric((string)$selectors['scene_id'])) {
            $selectors['scene_id'] = (int)$selectors['scene_id'];
        }

        if (preg_match('/\bscene(?:\s*id)?\s*#?\s*(\d+)\b/i', $userRequest, $match)) {
            $selectors['scene_id'] = (int)$match[1];
        } elseif (preg_match('/\b(active|current|selected)\s+scene\b/i', $userRequest)) {
            $current = \Repository::getCurrentSceneId();
            if ($current) {
                $selectors['scene_id'] = $current;
            }
        } else {
            $sceneId = $this->matchSceneTitle($userRequest);
            if ($sceneId !== null) {
                $selectors['scene_id'] = $sceneId;
            }
        }
        if (empty($selectors['scene_id']) && preg_match('/\b(dialogue|dialog|scene|exchange|recipe|recipes|continuity|canon|callback|song)\b/i', $userRequest)) {
            $current = \Repository::getCurrentSceneId();
            if ($current) {
                $selectors['scene_id'] = $current;
            }
        }
        if (preg_match('/\bexchange\s*#?\s*(\d+)\b/i', $userRequest, $match)) {
            $selectors['exchange_order'] = (int)$match[1];
        }

        $characters = [];
        if (isset($selectors['characters']) && is_array($selectors['characters'])) {
            $characters = array_values(array_filter(array_map('strval', $selectors['characters'])));
        }
        foreach (\Repository::getAllCharacters() as $character) {
            $name = (string)$character['name'];
            if ($name !== '' && stripos($userRequest, $name) !== false) {
                $characters[] = $name;
            }
        }
        if ($characters) {
            $selectors['characters'] = array_values(array_unique($characters));
        }

        return $selectors;
    }

    private function matchSceneTitle(string $userRequest): ?int
    {
        $needle = strtolower($userRequest);
        foreach (\Repository::getAllScenes() as $scene) {
            $title = strtolower((string)$scene['title']);
            if ($title !== '' && str_contains($needle, $title)) {
                return (int)$scene['id'];
            }
        }
        return null;
    }

    private function recordPlan(string $requestId, string $gptKey, string $userRequest, array $data): void
    {
        \execute_sql(
            'INSERT INTO ai_request_plans (request_id, gpt_key, user_request, detected_intent_key, confidence, extracted_selectors, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, planner_response)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE detected_intent_key=VALUES(detected_intent_key), confidence=VALUES(confidence), extracted_selectors=VALUES(extracted_selectors), required_instruction_keys=VALUES(required_instruction_keys), required_context_bundle_key=VALUES(required_context_bundle_key), allowed_operation_keys=VALUES(allowed_operation_keys), planner_response=VALUES(planner_response)',
            [
                $requestId,
                $gptKey,
                $userRequest,
                $data['intent_key'] ?? null,
                $data['confidence'] ?? null,
                Database::json($data['extracted_selectors'] ?? []),
                Database::json($data['required_instruction_keys'] ?? []),
                $data['required_context_bundle_key'] ?? null,
                Database::json($data['allowed_operation_keys'] ?? []),
                Database::json($data),
            ]
        );
    }
}
