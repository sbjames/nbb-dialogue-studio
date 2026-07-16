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
        $conversationSummary = trim((string)($payload['conversation_summary'] ?? ''));

        $knownSelectors = $payload['known_selectors'] ?? [];
        if (!is_array($knownSelectors)) {
            $knownSelectors = [];
        }

        $moduleRepository = new ModuleRepository();
        $rules = $moduleRepository->activeIntentRules($gptKey);
        $selected = $this->selectIntent($userRequest, $rules, $conversationSummary, $knownSelectors);
        if ($this->isSongSetupRequest($userRequest, $conversationSummary, $knownSelectors) && (!$selected || $selected['intent_key'] !== 'song.setup')) {
            $selected = [
                'intent_key' => 'song.setup',
                'confidence' => 0.94,
                'required_instruction_keys' => ['global.runtime.rules','policy.save_confirmation','workflow.song_routing','writing.song.core','format.song_output'],
                'required_context_bundle_key' => 'song.writing.context',
                'allowed_operation_keys' => ['song.lookup','song.packet.get','song.setup.save'],
                'default_operation_key' => 'song.packet.get',
                'priority' => 34,
            ];
        }
        $selectorText = trim($userRequest . "\n" . $conversationSummary);
        $selectors = $this->extractSelectors($selectorText, $knownSelectors);
        $isMetaToolQuestion = $this->isMetaToolQuestion($userRequest, $conversationSummary);
        $isNewSceneRequest = preg_match('/\b(create|add|start|make)\b.*\b(new\s+)?scene\b/i', $selectorText) === 1;
        if ($isNewSceneRequest && !array_key_exists('scene_id', $knownSelectors) && preg_match('/\bscene\s*id\b/i', $selectorText) !== 1) {
            unset($selectors['scene_id']);
        }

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
        if (!$isMetaToolQuestion && !$isNewSceneRequest && in_array($selected['intent_key'], ['story.scene.plan', 'story.scene.move'], true) && empty($selectors['scene_id'])) {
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
                $notes = 'Fetch the exchange workflow context, then use exchange.dialogue.current_scene to identify the next, current, or selected exchange. Use exchanges[].saved_exchange_recipes as the saved exchange recipe list and current_exchange_recipe as the current micro-recipe. If no saved exchange recipes exist, call exchange.recipe_templates.list or use exchange_recipe_templates from the packet for the actual exchange recipe database. Do not use recipe.list for exchange recipes. Generate previews in chat only; do not save.';
            } elseif ($selected['intent_key'] === 'brainstorming.session.manage') {
                $notes = 'Fetch the brainstorming guidance. Use brainstorming.sessions.list or brainstorming.session.get only when continuing an existing session; omit include_versions so only the latest/current_version is returned unless the user explicitly asks for version history. Use story.outline.get only if the user asks to brainstorm against story structure. Save only approved snapshots with brainstorming.session.save. Do not create cards, characters, canon, dialogue, songs, or scenes from this prompt.';
            } elseif ($selected['intent_key'] === 'context.notes.manage') {
                $notes = 'Fetch the continuity/context guidance and answer from operation_map. Use context.text_blob.save for approved living-bible notes, ramble captures, draft plans, motifs, callbacks, and development notes; no scene selector is required unless the user wants the note tied to one scene.';
            } elseif ($selected['intent_key'] === 'song.setup') {
                $notes = 'Fetch the song writing context, then use song.packet.get for readback or song.setup.save for explicitly approved song setup/metadata saves. Do not use story continuity tools for song setup fields.';
            } elseif ($selected['intent_key'] === 'story.scene.plan' && $isNewSceneRequest) {
                $notes = 'Fetch the story planning guidance, draft the new scene fields in chat, and use scene.upsert only after explicit user approval. Do not require an existing scene selector.';
            } elseif (str_starts_with((string)$selected['intent_key'], 'story.')) {
                $notes = $isMetaToolQuestion
                    ? 'Fetch the story planning context and explain which operation/context would be used. Do not require a scene selector for workflow, packet, instruction, or capability questions.'
                    : 'Fetch the story planning context, then use the default story operation when live story data is needed. Generate analysis or proposed patches in chat first; save only after explicit approval.';
            } elseif ($selected['default_operation_key'] !== null) {
                $notes = 'Fetch the context pack, then use the default operation if the user is asking for live site data. Do not fetch broad canon.';
            } else {
                $notes = 'Fetch the context pack before writing dialogue. Do not fetch broad canon.';
            }
        } elseif ($selected['default_operation_key'] !== null) {
            $nextAction = 'executeOperation';
            if ($selected['intent_key'] === 'exchange.dialogue.read') {
                $notes = 'Call executeOperation with exchange.dialogue.current_scene. No context pack is needed for this read-only exchange dialogue request.';
            } elseif ($selected['intent_key'] === 'story.outline') {
                $notes = 'Call executeOperation with story.outline.get. No context pack is needed for this read-only outline request.';
            } else {
                $notes = 'Use executeOperation only after required payload fields and confirmation policy are satisfied.';
            }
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

    private function selectIntent(string $userRequest, array $rules, string $conversationSummary = '', array $knownSelectors = []): ?array
    {
        $text = strtolower($userRequest);
        $selectorText = json_encode($knownSelectors, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
        $contextText = strtolower(trim($userRequest . "\n" . $conversationSummary . "\n" . $selectorText));
        $saveVerb = preg_match('/\b(save|store|commit|update|persist|write)\b/', $text)
            || preg_match('/\b(to|in|into)\s+(the\s+)?(db|database)\b/', $text);
        $isMetaToolQuestion = $this->isMetaToolQuestion($userRequest, $conversationSummary);
        $candidates = [];
        foreach ($rules as $rule) {
            $score = 0;
            foreach ($rule['example_phrases'] as $phrase) {
                $phrase = strtolower((string)$phrase);
                if ($phrase !== '' && str_contains($text, $phrase)) {
                    $score += 60;
                }
            }
            if ($rule['intent_key'] === 'song.read') {
                if (preg_match('/\b(song|lyrics?|audio attachment|audio files?)\b/i', $contextText)) {
                    $score += 28;
                }
                if (preg_match('/\b(get|pull|show|lookup|find|read|packet|metadata)\b/i', $contextText)) {
                    $score += 20;
                }
                if (preg_match('/\btitle|titled|called\b/i', $contextText)) {
                    $score += 8;
                }
            }

            if ($rule['intent_key'] === 'song.write') {
                if (preg_match('/\b(song|lyrics?|chorus|verse|bridge|pre-chorus|audio metadata)\b/i', $contextText)) {
                    $score += 28;
                }
                if (preg_match('/\b(create|write|generate|revise|regenerate|save|lock|unlock|alternate|assign|insert|move)\b/i', $contextText)) {
                    $score += 24;
                }
                if (preg_match('/\blocked\b/i', $contextText)) {
                    $score += 12;
                }
            }

            if ($rule['intent_key'] === 'song.setup') {
                if (preg_match('/\b(song|lyrics?)\b/i', $contextText) && preg_match('/\b(setup|metadata|song type|dramatic function|summary|hook|style|key signature|tempo|meter|chord notes?|motif notes?|per[- ]song instructions?)\b/i', $contextText)) {
                    $score += 70;
                }
                if ($saveVerb && preg_match('/\b(song|lyrics?)\b/i', $contextText) && preg_match('/\b(setup|metadata|song type|dramatic function|summary|hook|style|key signature|tempo|meter|chord notes?|motif notes?|per[- ]song instructions?)\b/i', $contextText)) {
                    $score += 90;
                }
            }

            if ($rule['intent_key'] === 'song.plan') {
                if (preg_match('/\b(song|lyrics?)\b/i', $contextText) && preg_match('/\b(brainstorm|plan|outline|convert|premise|hook|title ideas?)\b/i', $contextText)) {
                    $score += 36;
                }
            }

            if ($rule['intent_key'] === 'song.recipes') {
                if (preg_match('/\b(song|lyric)\b.*\b(recipes?|templates?)\b/i', $contextText) || preg_match('/\b(create|edit|save|update|list|show)\b.*\b(song|lyric)\b.*\b(recipes?|templates?)\b/i', $contextText)) {
                    $score += 42;
                }
            }

            if ($rule['intent_key'] === 'song.rules.read') {
                if (preg_match('/\b(song|lyric)\b.*\b(rules?|instructions?|guidance)\b/i', $contextText)) {
                    $score += 34;
                }
            }

            if ($rule['intent_key'] === 'dialogue.generate') {
                if (preg_match('/\b(write|draft|rewrite|revise|generate|create|improve|punch up)\b/', $text)
                    && preg_match('/\b(dialogue|dialog|exchange|conversation|script|line|lines)\b/', $text)) {
                    $score += 70;
                }
            }
            if ($rule['intent_key'] === 'story.outline') {
                if (preg_match('/\b(story outline|outline|story map|scene order|act structure|whole story|whole play)\b/', $text)) {
                    $score += 80;
                }
                if (preg_match('/\b(show|get|pull|list|return|fetch|inspect|diagnose|plan)\b.*\b(scenes?|outline|acts?)\b/', $text)) {
                    $score += 75;
                }
                if (preg_match('/\b(scenes?|acts?)\b.*\b(order|structure|map|outline)\b/', $text)) {
                    $score += 60;
                }
            }
            if ($rule['intent_key'] === 'story.scene.plan') {
                if (preg_match('/\b(create|add|start|make)\b.*\b(new\s+)?scene\b/', $text)) {
                    $score += 95;
                }
                if (preg_match('/\b(scene card|story card|scene engine|story engine|dramatic question|thematic question|value shift|inciting incident|crisis question|climax choice|scene purpose|song function|song trigger)\b/', $text)) {
                    $score += 85;
                }
                if (preg_match('/\b(pull|open|get|inspect|plan|define|revise|update|edit|chat about|talk about)\b.*\bscene\b/', $text) && !preg_match('/\b(dialogue|dialog|lines|script)\b/', $text)) {
                    $score += 75;
                }
                if ($saveVerb && preg_match('/\b(scene[- ]?card|story[- ]?card|scene engine|story engine|scene purpose|dramatic question|thematic question|value shift|inciting incident|crisis question|climax choice|song function|song trigger)\b/', $contextText)) {
                    $score += 100;
                }
                if ($saveVerb && preg_match('/story\.scene_card\.save|approved_operation_key["\']?\s*:\s*["\']story\.scene_card\.save/', $contextText)) {
                    $score += 110;
                }
                if ($isMetaToolQuestion && preg_match('/\b(one[- ]scene|single scene|scene card|story card|scene engine|story engine|scene packet|story packet)\b/', $contextText)) {
                    $score += 65;
                }
                if (preg_match('/\b(brainstorm|brainstorming|creative blast|ramble|rambling|save-ready brainstorming)\b/', $contextText)) {
                    $score -= 150;
                }
                if (preg_match('/\b(not|isn.t|aren.t|without|instead of)\b.*\b(story card|scene card|story[- ]?card|scene[- ]?card|story engine|scene engine)\b/', $contextText)) {
                    $score -= 90;
                }
            }
            if ($rule['intent_key'] === 'story.scene.move') {
                if (preg_match('/\b(move|reorder|place|put|shift|cut|restore)\b.*\bscene\b/', $text)) {
                    $score += 90;
                }
                if (preg_match('/\b(before|after|act\s+\d+|scene order)\b.*\bscene\b/', $text)) {
                    $score += 65;
                }
            }
            if ($rule['intent_key'] === 'story.continuity.review') {
                if (preg_match('/\b(story continuity|setup\/payoff|setup payoff|payoff|contradiction|character arc|motif|callback|act logic|song function|continuity review)\b/', $text)) {
                    $score += 90;
                }
                if (preg_match('/\b(across|between|whole story|outline)\b.*\b(continuity|arc|motif|callback|payoff|song)\b/', $text)) {
                    $score += 75;
                }
            }
            if ($rule['intent_key'] === 'brainstorming.session.manage') {
                if (preg_match('/\b(brainstorm|brainstorming|creative blast|ramble|rambling|freewrite|free write|scratch ideas?|organize my thoughts|organise my thoughts|save my ramble)\b/', $contextText)) {
                    $score += 105;
                }
                if (preg_match('/\b(pull|fetch|get|list|show|continue|resume|open)\b.*\b(brainstorm|brainstorming session|creative blast|ramble)\b/', $text)) {
                    $score += 95;
                }
                if (preg_match('/\b(character traits?|plot|flow|song|lyrics|theme|scene ideas?|structure|worldbuilding)\b.*\b(brainstorm|brainstorming|session|ramble|ideas?)\b/', $contextText)) {
                    $score += 95;
                }
                if (preg_match('/\b(brainstorm|brainstorming|ramble|ideas?)\b.*\b(character traits?|plot|flow|song|lyrics|theme|scene ideas?|structure|worldbuilding|outline)\b/', $contextText)) {
                    $score += 95;
                }
                if ($saveVerb && preg_match('/\b(brainstorm|brainstorming|creative blast|ramble|organized thoughts|organised thoughts|save-ready brainstorming|brainstorming\.session\.save)\b/', $contextText)) {
                    $score += 115;
                }
                if (preg_match('/\b(story outline|story structure|whole play|act structure|outline)\b.*\b(brainstorm|brainstorming|ideas?|ramble)\b/', $contextText)) {
                    $score += 85;
                }
            }
            if ($rule['intent_key'] === 'context.notes.manage') {
                if (preg_match('/\b(living bible|context notes?|text blobs?|ramble|rambling|scratchpad|development notes?|draft plans?|story notes?|not ready for cards|non[- ]canon|motifs?|callbacks?|pressure debts?|timeline events?|design notes?)\b/', $contextText)) {
                    $score += 95;
                }
                if (preg_match('/\b(able to|can you|could you|where|what|which|how)\b.*\b(save|write|store|pull|read|fetch|get|sent|packet|tool|operation|action)\b/', $text)) {
                    $score += 45;
                }
                if (preg_match('/\b(context\.text_blob\.save|canon\.item\.save|living[- ]bible)\b/', $contextText)) {
                    $score += 85;
                }
                if (preg_match('/\b(scene cards?|story cards?)\b/', $contextText) && preg_match('/\b(not|isn.t|aren.t|without|instead of)\b/', $contextText)) {
                    $score += 30;
                }
            }
            if ($rule['intent_key'] === 'story.generation.manage') {
                if (preg_match('/\b(story generation|generation brief|story draft|scene-card draft|saved generations?|generation queue)\b/', $text)) {
                    $score += 85;
                }
                if (preg_match('/\b(save|store|accept|reject|archive|list|review)\b.*\b(generation|brief|story draft)\b/', $text)) {
                    $score += 80;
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
                $isExchangeDialogueSave = preg_match('/exchange\.dialogue\.save/', $contextText) === 1
                    || (preg_match('/\b(save|store|commit|update)\b.*\b(dialogue|dialog|lines)\b/', $text) && preg_match('/\bexchange\b/', $text));
                if ($isExchangeDialogueSave) {
                    $score -= 150;
                }
                if (preg_match('/\b(save|store|commit|canonise|canonize|keep|update)\b/', $text) && preg_match('/\b(dialogue|dialog|lines|script)\b/', $contextText)) {
                    $score += 70;
                }
                if (preg_match('/\b(dialogue|dialog|lines|script)\b/', $text)) {
                    $score += 25;
                }
                if ($saveVerb && preg_match('/dialogue\.save|approved_operation_key["\']?\s*:\s*["\']dialogue\.save/', $contextText)) {
                    $score += 90;
                }
            }
            $negatedSceneRecipes = preg_match('/\b(?:not|no|without)\s+(?:the\s+)?scene recipes?\b/', $text) === 1
                || preg_match('/\b(?:rather than|instead of)\s+(?:the\s+)?scene recipes?\b/', $text) === 1;
            $negatedExchangeRecipes = preg_match('/\b(?:not|no|without)\s+(?:the\s+)?exchange recipes?\b/', $text) === 1
                || preg_match('/\b(?:rather than|instead of)\s+(?:the\s+)?exchange recipes?\b/', $text) === 1;

            if ($rule['intent_key'] === 'recipe.lens') {
                if (preg_match('/\b(recipe|recipes|lens|preview|previews|compare)\b/', $text)) {
                    $score += 35;
                }
                if (preg_match('/\b(every|all|each|plays?|fit|tailor)\b/', $text)) {
                    $score += 25;
                }
                if (!$negatedSceneRecipes && preg_match('/\bscene recipes?\b|\bscene recipe list\b/', $text)) {
                    $score += 80;
                }
            }
            if ($rule['intent_key'] === 'exchange.dialogue.preview_recipes') {
                if ($negatedExchangeRecipes) {
                    $score -= 120;
                } else {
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
            }
            if ($rule['intent_key'] === 'exchange.recipes') {
                if ($negatedExchangeRecipes) {
                    $score -= 120;
                } else {
                    if (preg_match('/\b(save|store|update|correct|revise)\b.*\b(?:exchange\s+)?(?:micro[- ]?)?recipes?\b/', $text)
                        || preg_match('/\brecipes?\b.*\bfor\b.*\bexchange\b/', $text)) {
                        $score += 95;
                    }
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
            }
            if ($rule['intent_key'] === 'exchange.plan') {
                if (preg_match('/\b(exchange plan|ordered exchanges|break .*exchange|plan .*exchange)\b/', $text)) {
                    $score += 55;
                }
            }
            if ($rule['intent_key'] === 'exchange.dialogue.read') {
                if (preg_match('/\b(get|show|list|return|fetch|pull|extract|give)\b.*\b(dialogue|dialog|lines)\b.*\bexchanges?\b/', $text)) {
                    $score += 90;
                }
                if (preg_match('/\bexchanges?\b.*\b(dialogue|dialog|lines)\b/', $text)) {
                    $score += 85;
                }
                if (preg_match('/\b(dialogue|dialog|lines)\b.*\bexchanges?\b/', $text)) {
                    $score += 85;
                }
                if (preg_match('/\b(current saved dialogue|saved exchange dialogue|current exchange plan)\b/', $text)) {
                    $score += 35;
                }
            }
            if ($rule['intent_key'] === 'exchange.write') {
                if (preg_match('/exchange\.dialogue\.save/', $contextText) === 1
                    || (preg_match('/\b(save|store|commit|update)\b.*\b(dialogue|dialog|lines)\b/', $text) && preg_match('/\bexchange\b/', $text))) {
                    $score += 120;
                }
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

    private function isSongSetupRequest(string $userRequest, string $conversationSummary = '', array $knownSelectors = []): bool
    {
        $selectorText = json_encode($knownSelectors, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
        $contextText = strtolower(trim($userRequest . "\n" . $conversationSummary . "\n" . $selectorText));
        if (!preg_match('/\b(song|lyrics?)\b/i', $contextText)) {
            return false;
        }
        return preg_match('/\b(setup fields?|song setup|metadata|song type|dramatic function|summary|hook|style notes?|key signature|tempo|meter|chord notes?|motif notes?|per[- ]song instructions?)\b/i', $contextText) === 1;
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

    private function isMetaToolQuestion(string $userRequest, string $conversationSummary = ''): bool
    {
        $text = strtolower(trim($userRequest . "\n" . $conversationSummary));
        if ($text === '') {
            return false;
        }
        return (bool)(
            preg_match('/\b(what|which|how|where|when)\b.*\b(call|tool|action|operation|packet|context|information|info|sent|send|pull|fetch|read|receive|route|workflow|instructions?|rules?)\b/', $text)
            || preg_match('/\b(are you able to|can you|could you|do you|would you)\b.*\b(save|write|store|pull|read|fetch|get|update|call|use)\b/', $text)
            || preg_match('/\b(what gets sent|what information is sent|which packet|what packet|what do you call|which tool|which operation|which action|what can you save)\b/', $text)
        );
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
