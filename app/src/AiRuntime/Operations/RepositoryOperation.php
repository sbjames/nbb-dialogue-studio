<?php
declare(strict_types=1);

namespace App\AiRuntime\Operations;

use App\AiRuntime\Contracts\OperationHandlerInterface;
use App\AiRuntime\RuntimeError;

final class RepositoryOperation implements OperationHandlerInterface
{
    public function handle(array $payload, array $context = []): array
    {
        $operationKey = (string)($context['operation']['operation_key'] ?? '');
        return match ($operationKey) {
            'runtime.ping' => $this->ping(),
            'runtime.diagnostics' => $this->diagnostics(),
            'writing.packet.current' => $this->currentWritingPacket($payload),
            'writing.packet.scene' => $this->sceneWritingPacket($payload),
            'story.outline.get' => $this->storyOutline($payload),
            'story.scene.packet.get' => $this->storyScenePacket($payload),
            'story.continuity.get' => $this->storyContinuity($payload),
            'story.generations.list' => $this->storyGenerationsList($payload),
            'story.scene_card.save' => $this->saveStorySceneCard($payload),
            'story.scene.move' => $this->moveStoryScene($payload),
            'story.generation.save' => $this->saveStoryGeneration($payload),
            'brainstorming.sessions.list' => $this->brainstormSessionsList($payload),
            'brainstorming.session.get' => $this->brainstormSessionGet($payload),
            'brainstorming.session.save' => $this->saveBrainstormSession($payload),
            'brainstorming.session.archive' => $this->archiveBrainstormSession($payload),
            'exchange.packet.get' => $this->exchangeWritingPacket($payload),
            'exchange.dialogue.current_scene' => $this->currentSceneExchangeDialogue($payload),
            'exchange.recipe_templates.list' => $this->listExchangeRecipeTemplates(),
            'song.lookup' => $this->lookupSong($payload),
            'song.packet.get' => $this->getSongPacket($payload),
            'song.scene_packet.get' => $this->getSongScenePacket($payload),
            'song.setup.save' => $this->saveSongSetup($payload),
            'song.plan.save' => $this->saveSongPlan($payload, $context),
            'song.lyrics.save' => $this->saveSongLyrics($payload, $context),
            'song.line_lock.save' => $this->saveSongLineLock($payload),
            'song.line_alternate.save' => $this->saveSongLineAlternate($payload),
            'song.version.set_current' => $this->setCurrentSongVersion($payload),
            'song.scene.assign' => $this->assignSongToScene($payload),
            'song.block.move' => $this->moveSongBlock($payload),
            'song.recipe_templates.list' => $this->listSongRecipeTemplates(),
            'song.recipe_template.save' => $this->saveSongRecipeTemplate($payload),
            'song.recipe.save' => $this->saveSongRecipe($payload),
            'song.audio.list' => $this->listSongAudio($payload),
            'recipe.list' => $this->listRecipes(),
            'recipe.get' => $this->getRecipe($payload),
            'recipe.previews.get' => $this->getRecipePreviews($payload),
            'recipe.previews.save' => $this->saveRecipePreviews($payload),
            'exchange.plan.save' => $this->saveSceneExchangePlan($payload, $context),
            'exchange.recipes.save' => $this->saveExchangeRecipes($payload),
            'exchange.dialogue.save' => $this->saveExchangeDialogue($payload, $context),
            'exchange.variable.save' => $this->saveExchangeVariable($payload),
            'exchange.sequence.compile' => $this->compileExchanges($payload),
            'canon.item.save' => $this->saveCanonItem($payload),
            'context.text_blob.save' => $this->saveTextBlob($payload),
            'dialogue.line_lock.save' => $this->saveLineLock($payload),
            'character.upsert' => $this->upsertCharacter($payload),
            'scene.upsert' => $this->upsertScene($payload),
            'recipe.upsert' => $this->upsertRecipe($payload),
            default => throw new RuntimeError('UNHANDLED_OPERATION', 'This operation key is not handled by the repository operation handler.', false, 500),
        };
    }

    private function ping(): array
    {
        return [
            'ok' => true,
            'service' => (string)\setting('site_name', 'NBB Dialogue Studio'),
            'time' => gmdate('c'),
            'active_scene_id' => \Repository::getCurrentSceneId(),
        ];
    }

    private function diagnostics(): array
    {
        return [
            'checks' => [
                'database' => \row('SELECT 1 AS ok') ? 'ok' : 'failed',
                'scene_count' => count(\Repository::getAllScenes()),
                'character_count' => count(\Repository::getAllCharacters()),
                'recipe_count' => count(\Repository::getAllRecipes(true)),
                'active_scene_id' => \Repository::getCurrentSceneId(),
                'base_url' => (string)\setting('base_url', ''),
            ],
        ];
    }

    private function currentWritingPacket(array $payload): array
    {
        $sceneId = \Repository::getCurrentSceneId();
        if (!$sceneId) {
            throw new RuntimeError('NO_ACTIVE_SCENE', 'No active scene is set.', true, 404);
        }
        return \Repository::buildWritingPacket($sceneId, $this->mode($payload));
    }

    private function sceneWritingPacket(array $payload): array
    {
        $sceneId = (int)($payload['scene_id'] ?? 0);
        if ($sceneId <= 0) {
            throw new RuntimeError('MISSING_SCENE_ID', 'scene_id is required.', true, 422);
        }
        if (!\Repository::findScene($sceneId)) {
            throw new RuntimeError('SCENE_NOT_FOUND', 'No scene exists for the selected scene_id.', true, 404);
        }
        return \Repository::buildWritingPacket($sceneId, $this->mode($payload));
    }

    private function storyOutline(array $payload): array
    {
        \Repository::ensureStoryEngineTables();
        $context = \Repository::storyEngineContext();
        return [
            'packet_type' => 'story_outline',
            'project' => $context['project'],
            'draft' => $context['draft'],
            'active_scene_id' => \Repository::getCurrentSceneId(),
            'outline' => \Repository::storyOutline(),
            'recent_generations' => \Repository::storyGenerations(null, (int)($payload['limit'] ?? 10)),
            'action_policy_hint' => 'Use story.scene.packet.get for one scene. Save outline order changes with story.scene.move only after explicit approval.',
        ];
    }

    private function storyScenePacket(array $payload): array
    {
        $sceneId = (int)($payload['scene_id'] ?? \Repository::getCurrentSceneId());
        if ($sceneId <= 0) {
            throw new RuntimeError('MISSING_SCENE_ID', 'scene_id is required or an active scene must be set.', true, 422);
        }
        if (!\Repository::findScene($sceneId)) {
            throw new RuntimeError('SCENE_NOT_FOUND', 'No scene exists for the selected scene_id.', true, 404);
        }
        return \Repository::storyScenePacket($sceneId, $this->mode($payload));
    }

    private function storyContinuity(array $payload): array
    {
        $sceneId = isset($payload['scene_id']) ? (int)$payload['scene_id'] : null;
        if ($sceneId !== null && $sceneId > 0 && !\Repository::findScene($sceneId)) {
            throw new RuntimeError('SCENE_NOT_FOUND', 'No scene exists for the selected scene_id.', true, 404);
        }
        return \Repository::storyContinuityPacket($sceneId && $sceneId > 0 ? $sceneId : null, $this->mode($payload));
    }

    private function storyGenerationsList(array $payload): array
    {
        \Repository::ensureStoryEngineTables();
        $sceneId = isset($payload['scene_id']) ? (int)$payload['scene_id'] : null;
        return [
            'packet_type' => 'story_generations',
            'scene_id' => $sceneId && $sceneId > 0 ? $sceneId : null,
            'generations' => \Repository::storyGenerations($sceneId && $sceneId > 0 ? $sceneId : null, (int)($payload['limit'] ?? 20), !empty($payload['include_archived'])),
        ];
    }

    private function saveStorySceneCard(array $payload): array
    {
        $sceneId = (int)($payload['scene_id'] ?? \Repository::getCurrentSceneId());
        if ($sceneId <= 0) {
            throw new RuntimeError('MISSING_SCENE_ID', 'scene_id is required or an active scene must be set.', true, 422);
        }
        $cardId = \Repository::saveSceneStoryCard($sceneId, $payload, 'gpt-v2');
        return [
            'scene_story_card_id' => $cardId,
            'scene_id' => $sceneId,
            'story_scene_packet' => \Repository::storyScenePacket($sceneId, 'normal'),
        ];
    }

    private function moveStoryScene(array $payload): array
    {
        $sceneId = (int)($payload['scene_id'] ?? 0);
        if ($sceneId <= 0) {
            throw new RuntimeError('MISSING_SCENE_ID', 'scene_id is required.', true, 422);
        }
        $beforeSceneId = isset($payload['before_scene_id']) && (int)$payload['before_scene_id'] > 0 ? (int)$payload['before_scene_id'] : null;
        $afterSceneId = isset($payload['after_scene_id']) && (int)$payload['after_scene_id'] > 0 ? (int)$payload['after_scene_id'] : null;
        if ($beforeSceneId !== null && $afterSceneId !== null) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'Use before_scene_id or after_scene_id, not both.', true, 422);
        }
        return \Repository::moveStoryScene(
            $sceneId,
            $beforeSceneId,
            $afterSceneId,
            isset($payload['act_number']) ? (int)$payload['act_number'] : null,
            isset($payload['section_label']) ? (string)$payload['section_label'] : null,
            (string)($payload['status'] ?? ''),
            'gpt-v2'
        );
    }

    private function saveStoryGeneration(array $payload): array
    {
        $generationId = (int)($payload['generation_id'] ?? 0);
        if ($generationId > 0) {
            \Repository::updateStoryGeneration($generationId, $payload, 'gpt-v2');
        } else {
            $generationId = \Repository::createStoryGeneration($payload, 'gpt-v2');
            if (trim((string)($payload['output_text'] ?? '')) !== '' || trim((string)($payload['acceptance_notes'] ?? '')) !== '') {
                \Repository::updateStoryGeneration($generationId, $payload, 'gpt-v2', (string)($payload['status'] ?? 'draft_received'));
            }
        }
        return [
            'story_generation_id' => $generationId,
            'story_generation' => \Repository::findStoryGeneration($generationId),
        ];
    }

    private function brainstormSessionsList(array $payload): array
    {
        \Repository::ensureStoryEngineTables();
        $filters = [
            'intent_type' => (string)($payload['intent_type'] ?? ''),
            'status' => (string)($payload['status'] ?? ''),
            'tags' => (string)($payload['tags'] ?? ''),
            'search' => (string)($payload['search'] ?? $payload['title'] ?? ''),
            'include_archived' => !empty($payload['include_archived']),
        ];
        return [
            'packet_type' => 'brainstorming_sessions',
            'sessions' => \Repository::storyBrainstormSessions($filters, (int)($payload['limit'] ?? 30)),
            'intent_type_options' => \Repository::brainstormIntentTypeLabels(),
            'action_policy_hint' => 'Use brainstorming.session.get to continue a specific session. Do not create story cards, characters, canon, scenes, songs, or dialogue from brainstorming unless the user switches workflows explicitly.',
        ];
    }

    private function brainstormSessionGet(array $payload): array
    {
        \Repository::ensureStoryEngineTables();
        $sessionId = (int)($payload['session_id'] ?? $payload['id'] ?? 0);
        if ($sessionId <= 0) {
            $search = trim((string)($payload['search'] ?? $payload['title'] ?? ''));
            if ($search !== '') {
                return [
                    'packet_type' => 'brainstorming_session_candidates',
                    'sessions' => \Repository::storyBrainstormSessions([
                        'search' => $search,
                        'include_archived' => !empty($payload['include_archived']),
                    ], (int)($payload['limit'] ?? 10)),
                    'action_policy_hint' => 'Choose the matching session_id, then call brainstorming.session.get without include_versions so the GPT sees only the latest/current_version. Use include_versions=true only when the user explicitly asks for version history.',
                ];
            }
            throw new RuntimeError('MISSING_SESSION_ID', 'session_id or a search/title selector is required.', true, 422);
        }
        $includeVersions = !empty($payload['include_versions']);
        $session = \Repository::findStoryBrainstormSession($sessionId, $includeVersions);
        if (!$session) {
            throw new RuntimeError('BRAINSTORM_SESSION_NOT_FOUND', 'No brainstorming session exists for the selected session_id.', true, 404);
        }
        return [
            'packet_type' => 'brainstorming_session',
            'session' => $session,
            'action_policy_hint' => $includeVersions
                ? 'Version history was explicitly requested. Use the newest version first and do not merge older versions into the current answer unless asked.'
                : 'This packet is latest-only: use session.current_version as the source of truth. Continue brainstorming in chat. Save only a new brainstorming snapshot after explicit approval.',
        ];
    }

    private function saveBrainstormSession(array $payload): array
    {
        $sessionId = \Repository::saveStoryBrainstormSession($payload, 'gpt-v2');
        return [
            'brainstorming_session_id' => $sessionId,
            'session' => \Repository::findStoryBrainstormSession($sessionId, false),
            'action_policy_hint' => 'Saved snapshot returned latest-only. Use session.current_version for readback.',
        ];
    }

    private function archiveBrainstormSession(array $payload): array
    {
        $sessionId = (int)($payload['session_id'] ?? $payload['id'] ?? 0);
        if ($sessionId <= 0) {
            throw new RuntimeError('MISSING_SESSION_ID', 'session_id is required.', true, 422);
        }
        \Repository::archiveStoryBrainstormSession($sessionId, (string)($payload['status'] ?? 'archived'), 'gpt-v2');
        return [
            'brainstorming_session_id' => $sessionId,
            'session' => \Repository::findStoryBrainstormSession($sessionId, false),
            'action_policy_hint' => 'Archived/restored session returned latest-only. Use session.current_version for readback.',
        ];
    }

    private function exchangeWritingPacket(array $payload): array
    {
        \Repository::ensureExchangeTables();
        $exchangeId = isset($payload['exchange_id']) ? (int)$payload['exchange_id'] : null;
        $sceneId = isset($payload['scene_id']) ? (int)$payload['scene_id'] : \Repository::getCurrentSceneId();
        $exchangeOrder = isset($payload['exchange_order']) ? (int)$payload['exchange_order'] : (isset($payload['order']) ? (int)$payload['order'] : null);
        $exchange = $exchangeId ? \Repository::findExchangeById($exchangeId) : null;
        if (!$exchange && $sceneId && $exchangeOrder) {
            $exchange = \Repository::findExchangeBySceneOrder($sceneId, $exchangeOrder);
            $exchangeId = $exchange ? (int)$exchange['id'] : $exchangeId;
        }
        if (!$exchange) {
            throw new RuntimeError('EXCHANGE_NOT_FOUND', 'Provide exchange_id or scene_id plus exchange_order.', true, 404);
        }
        return \Repository::buildExchangeWritingPacket($exchangeId, $sceneId, $exchangeOrder, $this->mode($payload));
    }

    private function currentSceneExchangeDialogue(array $payload): array
    {
        \Repository::ensureExchangeTables();
        $sceneId = (int)($payload['scene_id'] ?? \Repository::getCurrentSceneId());
        if ($sceneId <= 0) {
            throw new RuntimeError('MISSING_SCENE_ID', 'scene_id is required or an active scene must be set.', true, 422);
        }
        $scene = \Repository::findScene($sceneId);
        if (!$scene) {
            throw new RuntimeError('SCENE_NOT_FOUND', 'No scene exists for the selected scene_id.', true, 404);
        }

        $plan = \Repository::currentExchangePlan($sceneId);
        if (!$plan) {
            return [
                'packet_type' => 'current_scene_exchange_dialogue',
                'scene' => $this->sceneSummary($scene),
                'exchange_plan' => null,
                'exchange_count' => 0,
                'exchanges' => [],
                'missing_dialogue_exchange_orders' => [],
                'action_policy_hint' => 'No exchange plan exists for this scene. Do not fall back to scene dialogue as exchange dialogue.',
            ];
        }

        $plan = \Repository::exchangePlanWithExchanges((int)$plan['id']) ?: $plan + ['exchanges' => []];
        $exchanges = is_array($plan['exchanges'] ?? null) ? $plan['exchanges'] : [];
        $exchangeIds = array_values(array_map(fn(array $exchange) => (int)$exchange['id'], $exchanges));
        $dialogueMap = \Repository::exchangeDialogueMap($exchangeIds);
        $recipeMap = \Repository::exchangeRecipeMap($exchangeIds);
        $recipeListMap = \Repository::exchangeRecipeListMap($exchangeIds);
        $templateRows = \Repository::getExchangeRecipeTemplates(true);
        $packets = [];
        $missingDialogue = [];

        foreach ($exchanges as $exchange) {
            $exchangeId = (int)$exchange['id'];
            $dialogue = $dialogueMap[$exchangeId] ?? [];
            $currentDialogue = $dialogue ? $this->exchangeDialoguePacket($dialogue) : null;
            if (!$currentDialogue) {
                $missingDialogue[] = (int)$exchange['exchange_order'];
            }
            $savedExchangeRecipes = array_map(fn(array $recipe) => $this->exchangeRecipeSummary($recipe), $recipeListMap[$exchangeId] ?? []);
            $packets[] = [
                'id' => $exchangeId,
                'plan_id' => (int)$exchange['plan_id'],
                'scene_id' => (int)$exchange['scene_id'],
                'order' => (int)$exchange['exchange_order'],
                'label' => (string)$exchange['label'],
                'target_line_count' => $exchange['target_line_count'] !== null ? (int)$exchange['target_line_count'] : null,
                'summary' => \compact_text($exchange['summary'], 500),
                'local_pressure' => \compact_text($exchange['local_pressure'], 600),
                'emotional_core' => \compact_text($exchange['emotional_core'], 500),
                'entry_state' => \compact_text($exchange['entry_state'], 450),
                'exit_state' => \compact_text($exchange['exit_state'], 450),
                'required_pivot' => \compact_text($exchange['required_pivot'], 400),
                'evidence_object' => $exchange['evidence_object'],
                'public_witnesses' => \compact_text($exchange['public_witnesses'], 350),
                'deadline' => $exchange['deadline'],
                'song_pressure' => \compact_text($exchange['song_pressure'], 350),
                'status' => $exchange['status'],
                'current_exchange_recipe' => $this->exchangeRecipeSummary($recipeMap[$exchangeId] ?? null),
                'saved_exchange_recipes' => $savedExchangeRecipes,
                'exchange_recipes' => array_map(fn(array $recipe) => $this->exchangeRecipeSummary($recipe), $recipeListMap[$exchangeId] ?? []),
                'current_exchange_dialogue' => $currentDialogue,
            ];
        }

        return [
            'packet_type' => 'current_scene_exchange_dialogue',
            'exchange_recipe_scope' => [
                'source_of_truth' => 'exchanges[].saved_exchange_recipes',
                'current_recipe_field' => 'exchanges[].current_exchange_recipe',
                'template_field' => 'exchange_recipe_templates',
                'save_operation' => 'exchange.recipes.save',
                'note' => 'Saved exchange recipes are exchange-scoped micro-recipes. When no saved exchange recipes exist yet, use exchange_recipe_templates as the exchange recipe database. Scene recipes, recipe previews, and parent_scene_recipe fields are macro context, not the exchange recipe list.',
            ],
            'scene' => $this->sceneSummary($scene),
            'exchange_plan' => [
                'id' => (int)$plan['id'],
                'label' => (string)$plan['label'],
                'status' => (string)$plan['status'],
                'is_current' => (bool)$plan['is_current'],
                'notes' => \compact_text($plan['notes'], 500),
                'parent_scene_recipe_id' => $plan['parent_scene_recipe_id'] !== null ? (int)$plan['parent_scene_recipe_id'] : null,
                'parent_scene_recipe_title' => $plan['parent_scene_recipe_title'] ?? null,
                'parent_scene_recipe_slug' => $plan['parent_scene_recipe_slug'] ?? null,
            ],
            'exchange_count' => count($packets),
            'exchange_recipe_templates' => array_map(fn(array $template) => $this->exchangeRecipeTemplateSummary($template), $templateRows),
            'exchanges' => $packets,
            'missing_dialogue_exchange_orders' => $missingDialogue,
            'action_policy_hint' => 'Use exchanges[].saved_exchange_recipes for exchange recipe dialogue previews and exchanges[].current_exchange_recipe for the current micro-recipe. If there are no saved exchange recipes, use exchange_recipe_templates as the exchange recipe database. Do not treat scene recipes, recipe previews, or parent_scene_recipe as saved exchange recipes. Return exchanges in order. Do not fall back to scene dialogue versions such as Exchange 1 Only.',
        ];
    }

    private function listExchangeRecipeTemplates(): array
    {
        \Repository::ensureExchangeTables();
        return [
            'packet_type' => 'exchange_recipe_templates',
            'exchange_recipe_scope' => [
                'source_of_truth' => 'exchange_recipe_templates',
                'save_operation' => 'exchange.recipes.save',
                'note' => 'These are the exchange/dialogue recipe templates from exchange_recipe_templates. They are not scene recipes from recipes.',
            ],
            'exchange_recipe_templates' => array_map(
                fn(array $template) => $this->exchangeRecipeTemplateSummary($template),
                \Repository::getExchangeRecipeTemplates(true)
            ),
        ];
    }

    private function lookupSong(array $payload): array
    {
        \Repository::ensureSongTables();
        $selector = $payload['song_id'] ?? $payload['id'] ?? $payload['song_title'] ?? $payload['title'] ?? $payload['slug'] ?? $payload['search'] ?? null;
        $song = \Repository::findSongBySlugTitleOrId($selector);
        if ($song) {
            return [
                'packet_type' => 'song_lookup',
                'song' => $this->songSummary($song),
                'action_policy_hint' => 'Use song.packet.get with song_id for the full writing packet.',
            ];
        }
        $search = strtolower(trim((string)$selector));
        $songs = array_values(array_filter(\Repository::getAllSongs(true), function (array $candidate) use ($search): bool {
            if ($search === '') {
                return true;
            }
            return str_contains(strtolower((string)$candidate['title']), $search) || str_contains(strtolower((string)$candidate['slug']), $search);
        }));
        return [
            'packet_type' => 'song_lookup_candidates',
            'songs' => array_map(fn(array $candidate) => $this->songSummary($candidate), array_slice($songs, 0, 20)),
            'action_policy_hint' => 'Choose the matching song_id, then call song.packet.get. If no song exists and the user wants a new song, save metadata with song.plan.save or song.lyrics.save after approval.',
        ];
    }

    private function getSongPacket(array $payload): array
    {
        \Repository::ensureSongTables();
        $songId = $this->resolveSongId($payload);
        if ($songId <= 0) {
            throw new RuntimeError('SONG_NOT_FOUND', 'Provide song_id, song_title, title, slug, or search.', true, 404);
        }
        $sceneId = isset($payload['scene_id']) && (int)$payload['scene_id'] > 0 ? (int)$payload['scene_id'] : null;
        return \Repository::buildSongPacket($songId, $this->mode($payload), $sceneId);
    }

    private function getSongScenePacket(array $payload): array
    {
        \Repository::ensureSongTables();
        $sceneId = (int)($payload['scene_id'] ?? \Repository::getCurrentSceneId());
        if ($sceneId <= 0) {
            throw new RuntimeError('MISSING_SCENE_ID', 'scene_id is required or an active scene must be set.', true, 422);
        }
        return \Repository::buildSongScenePacket($sceneId, $this->mode($payload));
    }

    private function saveSongSetup(array $payload): array
    {
        \Repository::ensureSongTables();
        $songId = $this->resolveSongId($payload);
        $existing = $songId > 0 ? \Repository::findSongBySlugTitleOrId($songId) : null;
        $title = trim((string)($payload['title'] ?? $payload['song_title'] ?? $existing['title'] ?? ''));
        if ($title === '') {
            throw new RuntimeError('MISSING_SONG_TITLE', 'title or song_title is required when creating song setup fields.', true, 422);
        }
        $setup = is_array($existing) ? $existing : [];
        foreach ([
            'slug',
            'title',
            'status',
            'song_type',
            'dramatic_function',
            'summary',
            'hook',
            'style_notes',
            'key_signature',
            'tempo',
            'meter',
            'chord_notes',
            'motif_notes',
            'reprise_of_song_id',
            'per_song_instructions',
            'source_label',
        ] as $field) {
            if (array_key_exists($field, $payload)) {
                $setup[$field] = $payload[$field];
            }
        }
        $setup['song_id'] = $songId;
        $setup['title'] = $title;
        $savedSongId = \Repository::saveSong($setup, 'gpt-v2');
        return [
            'song_id' => $savedSongId,
            'song_packet' => \Repository::buildSongPacket($savedSongId, 'thin', isset($payload['scene_id']) ? (int)$payload['scene_id'] : null),
        ];
    }

    private function saveSongPlan(array $payload, array $context): array
    {
        \Repository::ensureSongTables();
        $songId = $this->resolveSongId($payload);
        if ($songId <= 0) {
            $songId = \Repository::saveSong($payload + ['title' => (string)($payload['title'] ?? $payload['song_title'] ?? 'Untitled song')], 'gpt-v2');
        }
        $planId = \Repository::saveSongPlan($songId, $payload, 'gpt-v2', (bool)($payload['make_current'] ?? true));
        if (!empty($payload['scene_id'])) {
            \Repository::assignSongToScene($songId, (int)$payload['scene_id'], $payload, 'gpt-v2');
        }
        return [
            'song_id' => $songId,
            'song_plan_id' => $planId,
            'song_packet' => \Repository::buildSongPacket($songId, 'thin', isset($payload['scene_id']) ? (int)$payload['scene_id'] : null),
        ];
    }

    private function saveSongLyrics(array $payload, array $context): array
    {
        \Repository::ensureSongTables();
        $songId = $this->resolveSongId($payload);
        if ($songId <= 0) {
            $songId = \Repository::saveSong($payload + ['title' => (string)($payload['title'] ?? $payload['song_title'] ?? 'Untitled song')], 'gpt-v2');
        }
        $lines = $payload['lines'] ?? $payload['lyrics'] ?? $payload['song_text'] ?? $payload['lyrics_text'] ?? '';
        $parsedLines = is_string($lines) ? \Repository::parseSongText($lines) : (is_array($lines) ? $lines : []);
        if (!$parsedLines) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'lines, lyrics, song_text, or lyrics_text is required.', true, 422);
        }
        $this->assertLockedSongLinesPreserved($songId, $parsedLines);
        $sceneId = isset($payload['scene_id']) && (int)$payload['scene_id'] > 0 ? (int)$payload['scene_id'] : null;
        $versionId = \Repository::saveSongLyrics(
            $songId,
            $parsedLines,
            trim((string)($payload['label'] ?? $payload['version_label'] ?? 'GPT v2 song lyrics ' . gmdate('Y-m-d H:i'))),
            'gpt-v2',
            $sceneId,
            isset($payload['notes']) ? (string)$payload['notes'] : null,
            (bool)($payload['make_current'] ?? true),
            (string)($payload['source_prompt'] ?? 'Saved through Custom GPT v2 request ' . (string)($context['request_id'] ?? ''))
        );
        if ($sceneId !== null) {
            \Repository::assignSongToScene($songId, $sceneId, $payload, 'gpt-v2');
        }
        return [
            'song_id' => $songId,
            'song_version_id' => $versionId,
            'line_count' => count($parsedLines),
        ];
    }

    private function saveSongLineLock(array $payload): array
    {
        \Repository::ensureSongTables();
        $locked = !empty($payload['locked']);
        if (!empty($payload['line_id'])) {
            $line = \Repository::setSongLineLock((int)$payload['line_id'], $locked, 'gpt-v2');
        } else {
            $songId = $this->resolveSongId($payload);
            $lineKey = trim((string)($payload['line_key'] ?? ''));
            if ($songId <= 0 || $lineKey === '') {
                throw new RuntimeError('INVALID_ARGUMENTS', 'line_id or song selector plus line_key is required.', true, 422);
            }
            $line = \Repository::setSongLineLockByKey($songId, $lineKey, $locked, 'gpt-v2');
        }
        return [
            'line' => $this->songLineSummary($line),
            'locked' => $locked,
        ];
    }

    private function saveSongLineAlternate(array $payload): array
    {
        \Repository::ensureSongTables();
        $songId = $this->resolveSongId($payload);
        $lineKey = trim((string)($payload['line_key'] ?? ''));
        if ($songId <= 0 || $lineKey === '') {
            throw new RuntimeError('INVALID_ARGUMENTS', 'song selector and line_key are required.', true, 422);
        }
        $alternateId = \Repository::saveSongLineAlternate($songId, $lineKey, $payload, 'gpt-v2');
        return [
            'song_id' => $songId,
            'line_key' => $lineKey,
            'alternate_id' => $alternateId,
        ];
    }

    private function setCurrentSongVersion(array $payload): array
    {
        \Repository::ensureSongTables();
        $songId = $this->resolveSongId($payload);
        $versionId = (int)($payload['version_id'] ?? $payload['song_version_id'] ?? 0);
        if ($songId <= 0 || $versionId <= 0) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'song selector and version_id are required.', true, 422);
        }
        \Repository::setCurrentSongVersion($songId, $versionId, 'gpt-v2');
        return [
            'song_id' => $songId,
            'current_version_id' => $versionId,
        ];
    }

    private function assignSongToScene(array $payload): array
    {
        \Repository::ensureSongTables();
        $songId = $this->resolveSongId($payload);
        $sceneId = (int)($payload['scene_id'] ?? \Repository::getCurrentSceneId());
        if ($songId <= 0 || $sceneId <= 0) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'song selector and scene_id are required.', true, 422);
        }
        $blockId = \Repository::assignSongToScene($songId, $sceneId, $payload, 'gpt-v2');
        return [
            'song_id' => $songId,
            'scene_id' => $sceneId,
            'song_scene_block_id' => $blockId,
            'song_scene_packet' => \Repository::buildSongScenePacket($sceneId, 'thin'),
        ];
    }

    private function moveSongBlock(array $payload): array
    {
        \Repository::ensureSongTables();
        $blockId = (int)($payload['block_id'] ?? $payload['song_scene_block_id'] ?? 0);
        $direction = (string)($payload['direction'] ?? 'down');
        if ($blockId <= 0 || !in_array($direction, ['up', 'down'], true)) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'block_id and direction up/down are required.', true, 422);
        }
        return [
            'song_scene_block' => \Repository::moveSongBlock($blockId, $direction, 'gpt-v2'),
        ];
    }

    private function listSongRecipeTemplates(): array
    {
        \Repository::ensureSongTables();
        return [
            'packet_type' => 'song_recipe_templates',
            'song_recipe_scope' => [
                'source_of_truth' => 'song_recipe_templates',
                'save_operation' => 'song.recipe_template.save',
                'note' => 'These are song lyric recipe templates. They are not scene recipes from recipes or exchange recipes from exchange_recipe_templates.',
            ],
            'song_recipe_templates' => array_map(fn(array $template) => $this->songRecipeTemplateSummary($template), \Repository::getSongRecipeTemplates(true)),
        ];
    }

    private function saveSongRecipeTemplate(array $payload): array
    {
        \Repository::ensureSongTables();
        $id = \Repository::saveSongRecipeTemplate($payload, 'gpt-v2');
        return [
            'song_recipe_template_id' => $id,
            'song_recipe_templates' => array_map(fn(array $template) => $this->songRecipeTemplateSummary($template), \Repository::getSongRecipeTemplates(true)),
        ];
    }

    private function saveSongRecipe(array $payload): array
    {
        \Repository::ensureSongTables();
        $songId = $this->resolveSongId($payload);
        if ($songId <= 0) {
            throw new RuntimeError('SONG_NOT_FOUND', 'Provide song_id, song_title, title, slug, or search.', true, 404);
        }
        $recipes = $payload['recipes'] ?? null;
        if ($recipes === null && isset($payload['recipe']) && is_array($payload['recipe'])) {
            $recipes = [$payload['recipe']];
        }
        if ($recipes === null) {
            $recipes = [$payload];
        }
        if (!is_array($recipes) || !$recipes) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'recipe or recipes array is required.', true, 422);
        }
        $ids = [];
        foreach ($recipes as $recipe) {
            if (is_array($recipe)) {
                $ids[] = \Repository::saveSongRecipe($songId, $recipe, 'gpt-v2', (bool)($recipe['make_current'] ?? $payload['make_current'] ?? true));
            }
        }
        return [
            'song_id' => $songId,
            'song_recipe_ids' => $ids,
            'saved_count' => count($ids),
        ];
    }

    private function listSongAudio(array $payload): array
    {
        \Repository::ensureSongTables();
        $songId = $this->resolveSongId($payload);
        if ($songId <= 0) {
            throw new RuntimeError('SONG_NOT_FOUND', 'Provide song_id, song_title, title, slug, or search.', true, 404);
        }
        return [
            'packet_type' => 'song_audio_metadata',
            'song_id' => $songId,
            'audio_files' => array_map(fn(array $audio) => $this->songAudioSummary($audio), \Repository::songAudioFiles($songId, !empty($payload['include_archived']))),
            'action_policy_hint' => 'GPT sees audio metadata only. Upload binary files in the sister-site UI.',
        ];
    }
    private function listRecipes(): array
    {
        return [
            'recipes' => array_map(fn(array $recipe) => $this->recipePacket($recipe), \Repository::getAllRecipes(true)),
        ];
    }

    private function getRecipe(array $payload): array
    {
        $recipe = \Repository::findRecipeBySlugOrId($payload['recipe_id'] ?? $payload['recipe_slug'] ?? $payload['id'] ?? null);
        if (!$recipe) {
            throw new RuntimeError('RECIPE_NOT_FOUND', 'Recipe not found.', true, 404);
        }
        return [
            'recipe' => $this->recipePacket($recipe),
        ];
    }

    private function getRecipePreviews(array $payload): array
    {
        $sceneId = (int)($payload['scene_id'] ?? \Repository::getCurrentSceneId());
        if ($sceneId <= 0) {
            throw new RuntimeError('MISSING_SCENE_ID', 'scene_id is required.', true, 422);
        }
        return [
            'scene_id' => $sceneId,
            'previews' => \Repository::recipePreviews($sceneId, 50),
        ];
    }

    private function saveRecipePreviews(array $payload): array
    {
        $sceneId = (int)($payload['scene_id'] ?? \Repository::getCurrentSceneId());
        $previews = $payload['previews'] ?? [];
        if ($sceneId <= 0) {
            throw new RuntimeError('MISSING_SCENE_ID', 'scene_id is required.', true, 422);
        }
        if (!is_array($previews) || !$previews) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'previews array is required.', true, 422);
        }
        $ids = [];
        foreach ($previews as $preview) {
            if (is_array($preview)) {
                $ids[] = \Repository::saveRecipePreview($sceneId, $preview);
            }
        }
        return [
            'saved_preview_ids' => $ids,
            'saved_count' => count($ids),
        ];
    }

    private function saveSceneExchangePlan(array $payload, array $context): array
    {
        \Repository::ensureExchangeTables();
        $sceneId = (int)($payload['scene_id'] ?? \Repository::getCurrentSceneId());
        $exchanges = $payload['exchanges'] ?? [];
        if ($sceneId <= 0) {
            throw new RuntimeError('MISSING_SCENE_ID', 'scene_id is required.', true, 422);
        }
        if (!is_array($exchanges) || !$exchanges) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'exchanges array is required.', true, 422);
        }
        $parentRecipe = \Repository::findRecipeBySlugOrId($payload['parent_scene_recipe_id'] ?? $payload['parent_scene_recipe_slug'] ?? null);
        $planId = \Repository::saveSceneExchangePlan(
            $sceneId,
            $parentRecipe ? (int)$parentRecipe['id'] : null,
            trim((string)($payload['label'] ?? 'GPT v2 exchange plan ' . gmdate('Y-m-d H:i'))),
            $exchanges,
            'gpt-v2',
            isset($payload['notes']) ? (string)$payload['notes'] : null,
            (bool)($payload['make_current'] ?? true),
            (string)($payload['source_prompt'] ?? 'Saved through Custom GPT v2 request ' . (string)($context['request_id'] ?? ''))
        );
        return [
            'exchange_plan_id' => $planId,
            'exchange_count' => count($exchanges),
        ];
    }

    private function saveExchangeRecipes(array $payload): array
    {
        \Repository::ensureExchangeTables();
        $recipes = $payload['recipes'] ?? null;
        if ($recipes === null && isset($payload['recipe']) && is_array($payload['recipe'])) {
            $recipes = [$payload['recipe']];
        }
        if (!is_array($recipes) || !$recipes) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'recipes array is required.', true, 422);
        }
        $ids = [];
        foreach ($recipes as $recipe) {
            if (!is_array($recipe)) {
                continue;
            }
            if (!array_key_exists('beats', $recipe)) {
                foreach (['original_structural_beats', 'original_beats', 'recipe_beats'] as $sourceBeatField) {
                    if (isset($recipe[$sourceBeatField]) && is_array($recipe[$sourceBeatField])) {
                        $recipe['beats'] = $recipe[$sourceBeatField];
                        break;
                    }
                }
            }
            $exchangeId = $this->resolveExchangeId($recipe + $payload);
            if ($exchangeId > 0) {
                $ids[] = \Repository::saveExchangeRecipe($exchangeId, $recipe, 'gpt-v2', (bool)($recipe['make_current'] ?? $payload['make_current'] ?? true));
            }
        }
        return [
            'saved_exchange_recipe_ids' => $ids,
            'saved_count' => count($ids),
        ];
    }

    private function saveExchangeDialogue(array $payload, array $context): array
    {
        \Repository::ensureExchangeTables();
        $exchangeId = $this->resolveExchangeId($payload);
        if ($exchangeId <= 0) {
            throw new RuntimeError('MISSING_EXCHANGE_SELECTOR', 'exchange_id or scene_id plus exchange_order is required.', true, 422);
        }
        $lines = $payload['lines'] ?? [];
        if ((!is_array($lines) || !$lines) && isset($payload['dialogue_text'])) {
            $lines = \Repository::parseDialogueText((string)$payload['dialogue_text']);
        }
        if (!is_array($lines) || !$lines) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'lines array or dialogue_text is required.', true, 422);
        }
        $lines = $this->normalizeExchangeDialogueLines($lines);
        $this->assertLockedExchangeLinesPreserved($exchangeId, $lines);
        $versionId = \Repository::saveExchangeDialogue(
            $exchangeId,
            trim((string)($payload['label'] ?? $payload['version_label'] ?? 'GPT v2 exchange draft ' . gmdate('Y-m-d H:i'))),
            $lines,
            'gpt-v2',
            isset($payload['notes']) ? (string)$payload['notes'] : null,
            (bool)($payload['make_current'] ?? true),
            (string)($payload['source_prompt'] ?? 'Saved through Custom GPT v2 request ' . (string)($context['request_id'] ?? ''))
        );
        $countStmt = \db()->prepare('SELECT COUNT(*) FROM exchange_dialogue_lines WHERE exchange_dialogue_version_id = ?');
        $countStmt->execute([$versionId]);
        $savedLineCount = (int)$countStmt->fetchColumn();
        if ($savedLineCount !== count($lines)) {
            throw new RuntimeError('DIALOGUE_SAVE_INCOMPLETE', 'The exchange dialogue version did not store every submitted line.', true, 500);
        }
        return [
            'exchange_dialogue_version_id' => $versionId,
            'line_count' => $savedLineCount,
        ];
    }

    private function normalizeExchangeDialogueLines(array $lines): array
    {
        $normalized = [];
        foreach (array_values($lines) as $index => $line) {
            if (!is_array($line)) {
                throw new RuntimeError('INVALID_DIALOGUE_LINE', 'Every dialogue line must be an object.', true, 422);
            }
            $speaker = trim((string)($line['speaker'] ?? $line['speaker_name'] ?? ''));
            $body = trim((string)($line['body'] ?? $line['line'] ?? $line['text'] ?? $line['dialogue'] ?? ''));
            if ($speaker === '' || $body === '') {
                throw new RuntimeError('INVALID_DIALOGUE_LINE', 'Every dialogue line requires speaker and body, line, or text.', true, 422);
            }
            $order = max(1, (int)($line['line_order'] ?? $line['order'] ?? ($index + 1)));
            $line['order'] = $order;
            $line['line_order'] = $order;
            $line['speaker'] = $speaker;
            $line['body'] = $body;
            $line['beat_label'] = trim((string)($line['beat_label'] ?? $line['beat'] ?? $line['adapted_beat'] ?? ''));
            if (isset($line['exchange_beat_id']) && $line['exchange_beat_id'] !== '') {
                $line['exchange_beat_id'] = (int)$line['exchange_beat_id'];
            }
            $normalized[] = $line;
        }
        return $normalized;
    }

    private function assertLockedExchangeLinesPreserved(int $exchangeId, array $proposedLines): void
    {
        $current = \Repository::latestExchangeDialogue($exchangeId, 300);
        $locked = array_values(array_filter(
            is_array($current['lines'] ?? null) ? $current['lines'] : [],
            fn(array $line) => !empty($line['is_locked'])
        ));
        if (!$locked) {
            return;
        }
        $proposedByOrder = $this->indexProposedLinesByOrder($proposedLines);
        foreach ($locked as $line) {
            $order = (int)$line['line_order'];
            $proposed = $proposedByOrder[$order] ?? null;
            if (!$proposed || !$this->sameSpeakerAndBody($line, $proposed)) {
                throw new RuntimeError(
                    'LOCKED_LINE_CHANGED',
                    'Locked exchange line ' . $order . ' must be preserved exactly. Ask the user to unlock or explicitly change that locked line before saving.',
                    true,
                    409
                );
            }
        }
    }

    private function saveExchangeVariable(array $payload): array
    {
        \Repository::ensureExchangeTables();
        $exchangeId = $this->resolveExchangeId($payload);
        if ($exchangeId <= 0) {
            throw new RuntimeError('MISSING_EXCHANGE_SELECTOR', 'exchange_id or scene_id plus exchange_order is required.', true, 422);
        }
        return [
            'exchange_variable_id' => \Repository::saveExchangeVariable($exchangeId, $payload, 'gpt-v2'),
        ];
    }

    private function compileExchanges(array $payload): array
    {
        \Repository::ensureExchangeTables();
        $sceneId = (int)($payload['scene_id'] ?? \Repository::getCurrentSceneId());
        if ($sceneId <= 0) {
            throw new RuntimeError('MISSING_SCENE_ID', 'scene_id is required.', true, 422);
        }
        $versionId = \Repository::compileExchangesToDialogue(
            $sceneId,
            isset($payload['exchange_plan_id']) || isset($payload['plan_id']) ? (int)($payload['exchange_plan_id'] ?? $payload['plan_id']) : null,
            trim((string)($payload['label'] ?? $payload['version_label'] ?? 'Compiled exchanges ' . gmdate('Y-m-d H:i'))),
            'gpt-v2',
            isset($payload['notes']) ? (string)$payload['notes'] : null
        );
        return [
            'dialogue_version_id' => $versionId,
        ];
    }

    private function saveCanonItem(array $payload): array
    {
        \Repository::ensureRevisionTables();
        $key = trim((string)($payload['key'] ?? $payload['item_key'] ?? ''));
        $value = trim((string)($payload['value'] ?? $payload['item_value'] ?? ''));
        if ($key === '' || $value === '') {
            throw new RuntimeError('INVALID_ARGUMENTS', 'key and value are required.', true, 422);
        }
        $status = $this->variableStatus((string)($payload['status'] ?? 'experimental'));
        $stmt = \db()->prepare('INSERT INTO canon_items (entity_type, entity_id, entity_name, item_key, item_value, status, scene_id, source_label, priority) VALUES (?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            (string)($payload['entity_type'] ?? 'project'),
            isset($payload['entity_id']) ? (int)$payload['entity_id'] : null,
            (string)($payload['entity_name'] ?? ''),
            $key,
            $value,
            $status,
            isset($payload['scene_id']) ? (int)$payload['scene_id'] : null,
            (string)($payload['source_label'] ?? 'gpt-v2'),
            (int)($payload['priority'] ?? 5),
        ]);
        $id = (int)\db()->lastInsertId();
        \Repository::logRevision('canon_items', $id, 'create', null, \Repository::snapshotRecord('canon_items', $id), 'gpt-v2', 'gpt-v2-canon');
        return [
            'canon_item_id' => $id,
            'status' => $status,
        ];
    }

    private function saveTextBlob(array $payload): array
    {
        \Repository::ensureRevisionTables();
        $title = trim((string)($payload['title'] ?? ''));
        $body = trim((string)($payload['body'] ?? ''));
        if ($title === '' || $body === '') {
            throw new RuntimeError('INVALID_ARGUMENTS', 'title and body are required.', true, 422);
        }
        $status = $this->variableStatus((string)($payload['status'] ?? 'experimental'));
        $stmt = \db()->prepare('INSERT INTO context_items (item_type, title, body, status, tags, scene_id, character_id, source_label) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([
            (string)($payload['type'] ?? $payload['item_type'] ?? 'note'),
            $title,
            $body,
            $status,
            (string)($payload['tags'] ?? ''),
            isset($payload['scene_id']) ? (int)$payload['scene_id'] : null,
            isset($payload['character_id']) ? (int)$payload['character_id'] : null,
            (string)($payload['source_label'] ?? 'gpt-v2'),
        ]);
        $id = (int)\db()->lastInsertId();
        \Repository::logRevision('context_items', $id, 'create', null, \Repository::snapshotRecord('context_items', $id), 'gpt-v2', 'gpt-v2-text-blob');
        return [
            'context_item_id' => $id,
            'status' => $status,
        ];
    }

    private function saveLineLock(array $payload): array
    {
        $lineId = (int)($payload['line_id'] ?? 0);
        if ($lineId <= 0) {
            throw new RuntimeError('INVALID_ARGUMENTS', 'line_id is required.', true, 422);
        }
        $isLocked = !empty($payload['locked']) ? 1 : 0;
        \execute_sql('UPDATE dialogue_lines SET is_locked = ? WHERE id = ?', [$isLocked, $lineId]);
        return [
            'line_id' => $lineId,
            'locked' => (bool)$isLocked,
        ];
    }

    private function upsertCharacter(array $payload): array
    {
        \Repository::ensureRevisionTables();
        $name = trim((string)($payload['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeError('INVALID_ARGUMENTS', 'name is required.', true, 422);
        }
        $slug = trim((string)($payload['slug'] ?? '')) ?: \slugify($name);
        $beforeRow = \row('SELECT id FROM characters WHERE slug = ?', [$slug]);
        $beforeId = $beforeRow ? (int)$beforeRow['id'] : 0;
        $before = $beforeId > 0 ? \Repository::snapshotRecord('characters', $beforeId) : null;
        $status = $this->basicStatus((string)($payload['status'] ?? 'active'));
        $stmt = \db()->prepare('INSERT INTO characters (slug, name, archetype, core_identity, current_want, current_fear, current_state, arc_notes, voice_notes, do_not_write, status) VALUES (?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name), archetype=VALUES(archetype), core_identity=VALUES(core_identity), current_want=VALUES(current_want), current_fear=VALUES(current_fear), current_state=VALUES(current_state), arc_notes=VALUES(arc_notes), voice_notes=VALUES(voice_notes), do_not_write=VALUES(do_not_write), status=VALUES(status)');
        $stmt->execute([$slug, $name, (string)($payload['archetype'] ?? ''), (string)($payload['core_identity'] ?? ''), (string)($payload['current_want'] ?? ''), (string)($payload['current_fear'] ?? ''), (string)($payload['current_state'] ?? ''), (string)($payload['arc_notes'] ?? ''), (string)($payload['voice_notes'] ?? ''), (string)($payload['do_not_write'] ?? ''), $status]);
        $character = \row('SELECT * FROM characters WHERE slug = ?', [$slug]);
        if ($character) {
            \Repository::logRevision('characters', (int)$character['id'], $before ? 'update' : 'create', $before, \Repository::snapshotRecord('characters', (int)$character['id']), 'gpt-v2', 'gpt-v2-upsert-character');
        }
        return [
            'character' => $character,
        ];
    }

    private function upsertScene(array $payload): array
    {
        \Repository::ensureRevisionTables();
        $title = trim((string)($payload['title'] ?? ''));
        if ($title === '') {
            throw new RuntimeError('INVALID_ARGUMENTS', 'title is required.', true, 422);
        }
        $slug = trim((string)($payload['slug'] ?? '')) ?: \slugify($title);
        $beforeRow = \row('SELECT id FROM scenes WHERE slug = ?', [$slug]);
        $beforeId = $beforeRow ? (int)$beforeRow['id'] : 0;
        $before = $beforeId > 0 ? \Repository::snapshotRecord('scenes', $beforeId) : null;
        $stmt = \db()->prepare('INSERT INTO scenes (slug, title, act_number, scene_number, location, summary, pressure, emotional_core, public_witnesses, evidence_object, deadline, exit_state, song_trigger, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title), act_number=VALUES(act_number), scene_number=VALUES(scene_number), location=VALUES(location), summary=VALUES(summary), pressure=VALUES(pressure), emotional_core=VALUES(emotional_core), public_witnesses=VALUES(public_witnesses), evidence_object=VALUES(evidence_object), deadline=VALUES(deadline), exit_state=VALUES(exit_state), song_trigger=VALUES(song_trigger), status=VALUES(status)');
        $stmt->execute([$slug, $title, isset($payload['act_number']) ? (int)$payload['act_number'] : null, isset($payload['scene_number']) ? (float)$payload['scene_number'] : null, (string)($payload['location'] ?? ''), (string)($payload['summary'] ?? ''), (string)($payload['pressure'] ?? ''), (string)($payload['emotional_core'] ?? ''), (string)($payload['public_witnesses'] ?? ''), (string)($payload['evidence_object'] ?? ''), (string)($payload['deadline'] ?? ''), (string)($payload['exit_state'] ?? ''), (string)($payload['song_trigger'] ?? ''), $this->basicStatus((string)($payload['status'] ?? 'active'))]);
        $scene = \row('SELECT * FROM scenes WHERE slug = ?', [$slug]);
        if ($scene) {
            \Repository::logRevision('scenes', (int)$scene['id'], $before ? 'update' : 'create', $before, \Repository::snapshotRecord('scenes', (int)$scene['id']), 'gpt-v2', 'gpt-v2-upsert-scene');
            if (!empty($payload['make_active'])) {
                \Repository::setCurrentSceneId((int)$scene['id']);
            }
        }
        return [
            'scene' => $scene,
        ];
    }

    private function upsertRecipe(array $payload): array
    {
        \Repository::ensureRevisionTables();
        $title = trim((string)($payload['title'] ?? ''));
        if ($title === '') {
            throw new RuntimeError('INVALID_ARGUMENTS', 'title is required.', true, 422);
        }
        $slug = trim((string)($payload['slug'] ?? '')) ?: \slugify($title);
        $beforeRow = \row('SELECT id FROM recipes WHERE slug = ?', [$slug]);
        $beforeId = $beforeRow ? (int)$beforeRow['id'] : 0;
        $before = $beforeId > 0 ? \Repository::snapshotRecord('recipes', $beforeId) : null;
        $beats = $payload['abstract_beats'] ?? [];
        if (is_string($beats)) {
            $beats = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $beats) ?: [])));
        }
        $stmt = \db()->prepare('INSERT INTO recipes (slug, title, category, summary, abstract_beats_json, pressure_type, fit_notes, risk_notes, is_active) VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title), category=VALUES(category), summary=VALUES(summary), abstract_beats_json=VALUES(abstract_beats_json), pressure_type=VALUES(pressure_type), fit_notes=VALUES(fit_notes), risk_notes=VALUES(risk_notes), is_active=VALUES(is_active)');
        $stmt->execute([$slug, $title, (string)($payload['category'] ?? 'dialogue_pressure'), (string)($payload['summary'] ?? ''), json_encode(is_array($beats) ? $beats : [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (string)($payload['pressure_type'] ?? ''), (string)($payload['fit_notes'] ?? ''), (string)($payload['risk_notes'] ?? ''), !empty($payload['is_active']) ? 1 : 0]);
        $recipe = \row('SELECT * FROM recipes WHERE slug = ?', [$slug]);
        if ($recipe) {
            \Repository::logRevision('recipes', (int)$recipe['id'], $before ? 'update' : 'create', $before, \Repository::snapshotRecord('recipes', (int)$recipe['id']), 'gpt-v2', 'gpt-v2-upsert-recipe');
            $recipe = $this->recipePacket($recipe);
        }
        return [
            'recipe' => $recipe,
        ];
    }

    private function recipePacket(array $recipe): array
    {
        $recipe['id'] = (int)$recipe['id'];
        $recipe['is_active'] = (bool)$recipe['is_active'];
        $recipe['abstract_beats'] = json_decode((string)($recipe['abstract_beats_json'] ?? ''), true) ?: [];
        unset($recipe['abstract_beats_json']);
        return $recipe;
    }

    private function sceneSummary(array $scene): array
    {
        return [
            'id' => (int)$scene['id'],
            'slug' => (string)$scene['slug'],
            'title' => (string)$scene['title'],
            'act_number' => $scene['act_number'] !== null ? (int)$scene['act_number'] : null,
            'scene_number' => $scene['scene_number'],
            'location' => $scene['location'],
            'summary' => \compact_text($scene['summary'], 600),
            'status' => $scene['status'],
        ];
    }

    private function exchangeDialoguePacket(array $dialogue): ?array
    {
        if (empty($dialogue['version']) || !is_array($dialogue['version'])) {
            return null;
        }
        $lines = is_array($dialogue['lines'] ?? null) ? $dialogue['lines'] : [];
        return [
            'version' => [
                'id' => (int)$dialogue['version']['id'],
                'label' => (string)$dialogue['version']['label'],
                'created_at' => (string)$dialogue['version']['created_at'],
                'is_current' => (bool)$dialogue['version']['is_current'],
            ],
            'line_count' => count($lines),
            'lines' => array_map(fn(array $line) => [
                'id' => (int)$line['id'],
                'order' => (int)$line['line_order'],
                'speaker' => (string)$line['speaker'],
                'line' => (string)$line['body'],
                'body' => (string)$line['body'],
                'stage_direction' => $line['stage_direction'],
                'locked' => (bool)$line['is_locked'],
                'beat' => $line['beat_label'],
                'beat_label' => $line['beat_label'],
                'exchange_beat_id' => isset($line['exchange_beat_id']) && $line['exchange_beat_id'] !== null ? (int)$line['exchange_beat_id'] : null,
                'pressure_shift' => $line['pressure_shift'],
                'status_shift' => $line['status_shift'],
                'evidence_used' => $line['evidence_used'],
            ], $lines),
        ];
    }

    private function exchangeRecipeSummary(?array $recipe): ?array
    {
        if (!$recipe) {
            return null;
        }
        $originalBeats = json_decode((string)($recipe['beats_json'] ?? ''), true) ?: [];
        return [
            'id' => (int)$recipe['id'],
            'exchange_id' => (int)$recipe['exchange_id'],
            'label' => (string)$recipe['label'],
            'template_title' => $recipe['template_title'] ?? null,
            'template_slug' => $recipe['template_slug'] ?? null,
            'parent_scene_recipe_title' => $recipe['parent_scene_recipe_title'] ?? null,
            'parent_scene_recipe_slug' => $recipe['parent_scene_recipe_slug'] ?? null,
            'relationship_to_scene_recipe' => $recipe['relationship_to_scene_recipe'],
            'use_for' => \compact_text($recipe['use_for'], 350),
            'beats' => $originalBeats,
            'original_beats' => $originalBeats,
            'tailored_beats' => json_decode((string)($recipe['tailored_beats'] ?? ''), true) ?: $recipe['tailored_beats'],
            'pressure_path' => json_decode((string)($recipe['pressure_path'] ?? ''), true) ?: $recipe['pressure_path'],
            'required_pivot' => \compact_text($recipe['required_pivot'], 400),
            'default_a_act' => $recipe['default_a_act'] ?? null,
            'default_b_response' => $recipe['default_b_response'] ?? null,
            'risk_notes' => \compact_text($recipe['risk_notes'], 350),
            'is_current' => (bool)$recipe['is_current'],
        ];
    }

    private function exchangeRecipeTemplateSummary(array $template): array
    {
        return [
            'id' => (int)$template['id'],
            'slug' => (string)$template['slug'],
            'title' => (string)$template['title'],
            'label' => $template['label'] ?? null,
            'category' => $template['category'] ?? null,
            'ui_prefix' => $template['ui_prefix'] ?? null,
            'tone_intensity' => $template['tone_intensity'] ?? null,
            'scene_modes' => json_decode((string)($template['scene_modes_json'] ?? ''), true) ?: [],
            'use_for' => \compact_text($template['use_for'] ?? '', 500),
            'beats' => json_decode((string)($template['beats_json'] ?? ''), true) ?: [],
            'required_pivot' => \compact_text($template['required_pivot'] ?? '', 400),
            'comedy_engine' => json_decode((string)($template['comedy_engine_json'] ?? ''), true) ?: [],
            'default_a_act' => $template['default_a_act'] ?? null,
            'default_b_response' => $template['default_b_response'] ?? null,
            'risk_notes' => \compact_text($template['risk_notes'] ?? '', 350),
        ];
    }

    private function resolveSongId(array $payload): int
    {
        $songId = (int)($payload['song_id'] ?? 0);
        if ($songId > 0) {
            return $songId;
        }
        $selector = $payload['id'] ?? $payload['song_title'] ?? $payload['title'] ?? $payload['slug'] ?? $payload['search'] ?? null;
        $song = \Repository::findSongBySlugTitleOrId($selector);
        return $song ? (int)$song['id'] : 0;
    }

    private function assertLockedSongLinesPreserved(int $songId, array $proposedLines): void
    {
        $current = \Repository::latestSongVersion($songId, 600);
        $locked = array_values(array_filter(
            is_array($current['lines'] ?? null) ? $current['lines'] : [],
            fn(array $line) => !empty($line['is_locked'])
        ));
        if (!$locked) {
            return;
        }
        $byOrder = [];
        $byKey = [];
        $fallbackOrder = 1;
        foreach ($proposedLines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $order = (int)($line['order'] ?? $fallbackOrder);
            $byOrder[$order] = $line;
            $key = trim((string)($line['line_key'] ?? ''));
            if ($key !== '') {
                $byKey[$key] = $line;
            }
            $fallbackOrder++;
        }
        foreach ($locked as $line) {
            $lineKey = (string)$line['line_key'];
            $proposed = $byKey[$lineKey] ?? $byOrder[(int)$line['line_order']] ?? null;
            if (!$proposed || !$this->sameSongLine($line, $proposed)) {
                throw new RuntimeError(
                    'LOCKED_SONG_LINE_CHANGED',
                    'Locked song line ' . (int)$line['line_order'] . ' must be preserved exactly. Ask the user to unlock or explicitly change that locked song line before saving.',
                    true,
                    409
                );
            }
        }
    }

    private function sameSongLine(array $currentLine, array $proposedLine): bool
    {
        $currentRowType = strtolower(trim((string)$currentLine['row_type']));
        $proposedRowType = strtolower(trim((string)($proposedLine['row_type'] ?? 'lyric')));
        $currentSinger = strtolower(trim((string)$currentLine['singer']));
        $proposedSinger = strtolower(trim((string)($proposedLine['singer'] ?? $proposedLine['speaker'] ?? '')));
        $currentLyric = trim((string)$currentLine['lyric_text']);
        $proposedLyric = trim((string)($proposedLine['lyric_text'] ?? $proposedLine['line'] ?? $proposedLine['body'] ?? ''));
        $currentMarker = trim((string)$currentLine['marker_text']);
        $proposedMarker = trim((string)($proposedLine['marker_text'] ?? $proposedLine['marker'] ?? ''));
        $currentChord = trim((string)$currentLine['chord_text']);
        $proposedChord = trim((string)($proposedLine['chord_text'] ?? $proposedLine['chords'] ?? ''));
        return $currentRowType === $proposedRowType
            && $currentSinger === $proposedSinger
            && $currentLyric === $proposedLyric
            && $currentMarker === $proposedMarker
            && $currentChord === $proposedChord;
    }

    private function songSummary(array $song): array
    {
        return [
            'id' => (int)$song['id'],
            'slug' => (string)$song['slug'],
            'title' => (string)$song['title'],
            'status' => (string)$song['status'],
            'song_type' => $song['song_type'] ?? null,
            'dramatic_function' => \compact_text($song['dramatic_function'] ?? '', 500),
            'hook' => $song['hook'] ?? null,
            'current_version_id' => isset($song['current_version_id']) && $song['current_version_id'] !== null ? (int)$song['current_version_id'] : null,
        ];
    }

    private function songLineSummary(array $line): array
    {
        return [
            'id' => (int)$line['id'],
            'song_id' => (int)$line['song_id'],
            'order' => (int)$line['line_order'],
            'line_key' => (string)$line['line_key'],
            'row_type' => (string)$line['row_type'],
            'section_label' => $line['section_label'] ?? null,
            'singer' => $line['singer'] ?? null,
            'chord_text' => $line['chord_text'] ?? null,
            'lyric_text' => $line['lyric_text'] ?? null,
            'marker_text' => $line['marker_text'] ?? null,
            'locked' => !empty($line['is_locked']),
        ];
    }

    private function songRecipeTemplateSummary(array $template): array
    {
        return [
            'id' => (int)$template['id'],
            'slug' => (string)$template['slug'],
            'title' => (string)$template['title'],
            'label' => $template['label'] ?? null,
            'category' => $template['category'] ?? null,
            'use_for' => \compact_text($template['use_for'] ?? '', 500),
            'structure' => json_decode((string)($template['structure_json'] ?? ''), true) ?: [],
            'beats' => json_decode((string)($template['beats_json'] ?? ''), true) ?: [],
            'rhyme_guidance' => \compact_text($template['rhyme_guidance'] ?? '', 400),
            'chord_guidance' => \compact_text($template['chord_guidance'] ?? '', 400),
            'dramatic_use' => \compact_text($template['dramatic_use'] ?? '', 400),
            'risk_notes' => \compact_text($template['risk_notes'] ?? '', 300),
        ];
    }

    private function songAudioSummary(array $audio): array
    {
        return [
            'id' => (int)$audio['id'],
            'song_id' => (int)$audio['song_id'],
            'storage_path' => (string)$audio['storage_path'],
            'original_filename' => (string)$audio['original_filename'],
            'mime_type' => $audio['mime_type'] ?? null,
            'file_size_bytes' => $audio['file_size_bytes'] !== null ? (int)$audio['file_size_bytes'] : null,
            'duration_seconds' => $audio['duration_seconds'] !== null ? (float)$audio['duration_seconds'] : null,
            'label' => $audio['label'] ?? null,
            'notes' => \compact_text($audio['notes'] ?? '', 500),
            'intended_use' => $audio['intended_use'] ?? null,
            'sort_order' => (int)$audio['sort_order'],
            'status' => (string)$audio['status'],
        ];
    }
    private function indexProposedLinesByOrder(array $lines): array
    {
        $indexed = [];
        $fallbackOrder = 1;
        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $order = (int)($line['order'] ?? $fallbackOrder);
            $indexed[$order] = $line;
            $fallbackOrder++;
        }
        return $indexed;
    }

    private function sameSpeakerAndBody(array $currentLine, array $proposedLine): bool
    {
        $currentSpeaker = strtolower(trim((string)$currentLine['speaker']));
        $proposedSpeaker = strtolower(trim((string)($proposedLine['speaker'] ?? '')));
        $currentBody = trim((string)$currentLine['body']);
        $proposedBody = trim((string)($proposedLine['body'] ?? $proposedLine['line'] ?? $proposedLine['text'] ?? ''));
        return $currentSpeaker === $proposedSpeaker && $currentBody === $proposedBody;
    }

    private function resolveExchangeId(array $payload): int
    {
        $exchangeId = (int)($payload['exchange_id'] ?? 0);
        if ($exchangeId > 0) {
            return $exchangeId;
        }
        $sceneId = (int)($payload['scene_id'] ?? \Repository::getCurrentSceneId());
        $order = (int)($payload['exchange_order'] ?? $payload['order'] ?? 0);
        $exchange = ($sceneId > 0 && $order > 0) ? \Repository::findExchangeBySceneOrder($sceneId, $order) : null;
        return $exchange ? (int)$exchange['id'] : 0;
    }

    private function mode(array $payload): string
    {
        $mode = (string)($payload['mode'] ?? 'thin');
        return in_array($mode, ['thin', 'normal', 'deep'], true) ? $mode : 'thin';
    }

    private function basicStatus(string $status): string
    {
        return in_array($status, ['active', 'experimental', 'deprecated', 'locked'], true) ? $status : 'active';
    }

    private function variableStatus(string $status): string
    {
        $allowed = ['active', 'experimental', 'deprecated', 'locked', 'scene_specific', 'arc_future', 'contradiction'];
        return in_array($status, $allowed, true) ? $status : 'experimental';
    }
}
