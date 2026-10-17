<?php
declare(strict_types=1);

namespace App\AiAssist;

final class FieldRegistry
{
    /** @return array<string,array<string,mixed>> */
    public static function definitions(): array
    {
        $common = [
            'output_modes' => ['replacement_text'],
            'prompt_intents' => ['rewrite', 'shorten'],
            'current_value_rules' => ['single_line' => false],
            'accepted_parent_ids' => ['scene_id', 'exchange_id', 'line_index', 'draft_id', 'beat_key'],
            'max_output_length' => 12000,
        ];
        $definitions = [
            'cluster.scene_setup' => $common + [
                'field_key' => 'cluster.scene_setup',
                'label' => 'Scene setup cluster',
                'entity_type' => 'scene',
                'output_modes' => ['cluster_proposals'],
                'prompt_intents' => ['cluster_scene_setup'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_entry_state', 'scene_exit_state', 'scene_characters', 'active_writing_rules', 'active_recipe', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
                'max_output_length' => 30000,
            ],
            'cluster.exchange_setup' => $common + [
                'field_key' => 'cluster.exchange_setup',
                'label' => 'Exchange setup cluster',
                'entity_type' => 'exchange_draft',
                'output_modes' => ['cluster_proposals'],
                'prompt_intents' => ['cluster_exchange_setup'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_characters', 'active_writing_rules', 'active_recipe', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
                'max_output_length' => 30000,
            ],
            'cluster.exchange_beat' => $common + [
                'field_key' => 'cluster.exchange_beat',
                'label' => 'Exchange row cluster',
                'entity_type' => 'exchange_draft',
                'output_modes' => ['cluster_proposals'],
                'prompt_intents' => ['cluster_exchange_beat'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_characters', 'active_writing_rules', 'active_recipe', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
                'max_output_length' => 18000,
            ],
            'cluster.exchange_rows' => $common + [
                'field_key' => 'cluster.exchange_rows',
                'label' => 'Exchange rows cluster',
                'entity_type' => 'exchange_draft',
                'output_modes' => ['cluster_proposals'],
                'prompt_intents' => ['cluster_exchange_rows'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_characters', 'active_writing_rules', 'active_recipe', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
                'max_output_length' => 90000,
            ],
            'cluster.character_setup' => $common + [
                'field_key' => 'cluster.character_setup',
                'label' => 'Character scene setup cluster',
                'entity_type' => 'character',
                'output_modes' => ['cluster_proposals'],
                'prompt_intents' => ['cluster_character_setup'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'character_name', 'character_description', 'character_want', 'character_need', 'character_fear', 'character_voice', 'character_relationships', 'scene_title', 'scene_summary', 'scene_pressure', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'character_aware',
                'max_output_length' => 30000,
            ],
            'character.description' => $common + [
                'field_key' => 'character.description',
                'label' => 'Character description',
                'entity_type' => 'character',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'character_name', 'character_description', 'character_want', 'character_fear', 'character_voice', 'character_relationships', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'character_aware',
            ],
            'character.want' => $common + [
                'field_key' => 'character.want',
                'label' => 'Character want',
                'entity_type' => 'character',
                'prompt_intents' => ['character_want', 'rewrite', 'shorten'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'character_name', 'character_description', 'character_want', 'character_need', 'character_fear', 'character_voice', 'character_relationships', 'scene_title', 'scene_summary', 'scene_pressure', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'character_aware',
            ],
            'character.fear' => $common + [
                'field_key' => 'character.fear',
                'label' => 'Character fear',
                'entity_type' => 'character',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'character_name', 'character_description', 'character_want', 'character_fear', 'character_voice', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'character_aware',
            ],
            'character.state' => $common + [
                'field_key' => 'character.state',
                'label' => 'Character state',
                'entity_type' => 'character',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'character_name', 'character_description', 'character_want', 'character_fear', 'character_voice', 'scene_title', 'scene_pressure', 'canon_notes'],
                'default_context_preset' => 'character_aware',
            ],
            'character.voice' => $common + [
                'field_key' => 'character.voice',
                'label' => 'Character voice notes',
                'entity_type' => 'character',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'character_name', 'character_description', 'character_want', 'character_fear', 'character_voice', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'canon_safe',
            ],
            'character.boundaries' => $common + [
                'field_key' => 'character.boundaries',
                'label' => 'Character do-not-write notes',
                'entity_type' => 'character',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'character_name', 'character_description', 'character_voice', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'canon_safe',
            ],
            'scene.summary' => $common + [
                'field_key' => 'scene.summary',
                'label' => 'Scene summary',
                'entity_type' => 'scene',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_entry_state', 'scene_exit_state', 'scene_characters', 'active_writing_rules', 'active_recipe', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
            ],
            'scene.pressure' => $common + [
                'field_key' => 'scene.pressure',
                'label' => 'Scene pressure',
                'entity_type' => 'scene',
                'prompt_intents' => ['scene_pressure', 'rewrite', 'shorten'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_characters', 'active_writing_rules', 'active_recipe', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
            ],
            'scene.emotional_core' => $common + [
                'field_key' => 'scene.emotional_core',
                'label' => 'Scene emotional core',
                'entity_type' => 'scene',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_characters', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
            ],
            'scene.exit_state' => $common + [
                'field_key' => 'scene.exit_state',
                'label' => 'Scene exit state',
                'entity_type' => 'scene',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_entry_state', 'scene_characters', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
            ],
            'scene.song_trigger' => $common + [
                'field_key' => 'scene.song_trigger',
                'label' => 'Scene song trigger',
                'entity_type' => 'scene',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_characters', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
            ],
            'scene.public_witnesses' => $common + [
                'field_key' => 'scene.public_witnesses',
                'label' => 'Scene public witnesses',
                'entity_type' => 'scene',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_characters', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
            ],
            'exchange.summary' => $common + [
                'field_key' => 'exchange.summary',
                'label' => 'Exchange summary',
                'entity_type' => 'exchange',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_pressure', 'exchange_goal', 'exchange_pressure', 'exchange_recipe', 'exchange_variables', 'exchange_dialogue', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'exchange_aware',
            ],
            'exchange.plan_outline' => $common + [
                'field_key' => 'exchange.plan_outline',
                'label' => 'Exchange plan outline',
                'entity_type' => 'scene',
                'prompt_intents' => ['exchange_plan_outline', 'rewrite', 'shorten'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'scene_characters', 'active_writing_rules', 'active_recipe', 'canon_notes'],
                'default_context_preset' => 'scene_aware',
            ],
            'exchange.pressure' => $common + [
                'field_key' => 'exchange.pressure',
                'label' => 'Exchange pressure',
                'entity_type' => 'exchange',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_pressure', 'exchange_goal', 'exchange_pressure', 'exchange_recipe', 'exchange_variables', 'exchange_dialogue', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'exchange_aware',
            ],
            'exchange.recipe' => $common + [
                'field_key' => 'exchange.recipe',
                'label' => 'Exchange recipe',
                'entity_type' => 'exchange',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_pressure', 'exchange_goal', 'exchange_pressure', 'exchange_recipe', 'exchange_variables', 'exchange_dialogue', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'exchange_aware',
            ],
            'dialogue.text' => $common + [
                'field_key' => 'dialogue.text',
                'label' => 'Dialogue line',
                'entity_type' => 'dialogue_line',
                'output_modes' => ['replacement_text', 'alternatives'],
                'prompt_intents' => ['dialogue_alternatives', 'rewrite', 'shorten'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'speaker_name', 'current_dialogue_line', 'previous_dialogue_lines', 'next_dialogue_lines', 'full_exchange_dialogue', 'full_scene_dialogue', 'scene_title', 'scene_pressure', 'exchange_recipe', 'exchange_variables', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'dialogue_nearby',
                'max_output_length' => 3000,
            ],
            'exchange_draft.beats' => $common + [
                'field_key' => 'exchange_draft.beats',
                'label' => 'Adapt exchange draft beats',
                'entity_type' => 'exchange_draft',
                'prompt_intents' => ['exchange_draft_adapt'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'minimal',
                'max_output_length' => 30000,
                'locked_output_contract' => '/no_think. Start with the JSON object immediately. Return JSON only: {"beats":[{"beat_key":"exact supplied key","speaker_slot":"A|B|C|D|null","original_beat":"generic structural beat using A/B/C/D speaker roles","adapted_beat":"character-specific playable beat","is_locked":false}]}. Speaker slots are only A, B, C, or D; if Stage Directions is a speaker, use its assigned A-D slot. Return every active beat_key exactly once in supplied order. Locked beats must be returned unchanged. Include original_beat for every unlocked beat. No markdown, reasoning, analysis, or commentary.',
            ],
            'exchange_draft.field' => $common + [
                'field_key' => 'exchange_draft.field',
                'label' => 'Rewrite exchange draft field',
                'entity_type' => 'exchange_draft',
                'prompt_intents' => ['exchange_draft_field_rewrite'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'minimal',
                'max_output_length' => 5000,
                'locked_output_contract' => '/no_think. Start with the JSON object immediately. Return JSON only: {"field_key":"exact requested_field","value":"replacement text for that one exchange field"}. Rewrite only the requested field. Keep it concise, playable, and specific to the supplied exchange draft. No markdown, reasoning, analysis, or commentary.',
            ],
            'exchange_draft.beat' => $common + [
                'field_key' => 'exchange_draft.beat',
                'label' => 'Rewrite selected adapted beat',
                'entity_type' => 'exchange_draft',
                'prompt_intents' => ['exchange_draft_beat_rewrite'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'minimal',
                'max_output_length' => 8000,
                'locked_output_contract' => '/no_think. Start with the JSON object immediately. Return JSON only: {"beats":[{"beat_key":"exact selected key","speaker_slot":"A|B|C|D|null","adapted_beat":"rewritten beat"}]}. Speaker slots are only A, B, C, or D; if Stage Directions is a speaker, use its assigned A-D slot. Return exactly one known beat_key. Do not alter its original structural beat. No markdown, reasoning, analysis, or commentary.',
            ],
            'exchange_draft.line_to_beats' => $common + [
                'field_key' => 'exchange_draft.line_to_beats',
                'label' => 'Derive beats from dialogue line',
                'entity_type' => 'exchange_draft',
                'prompt_intents' => ['exchange_draft_line_to_beats'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'minimal',
                'max_output_length' => 8000,
                'locked_output_contract' => '/no_think. Start with the JSON object immediately. Return JSON only: {"beats":[{"beat_key":"exact selected key","speaker_slot":"A|B|C|D|null","original_beat":"generic structural beat using A/B/C/D speaker roles","adapted_beat":"scene-specific playable beat explaining the supplied dialogue line"}]}. Return exactly one known beat_key. If selected_dialogue_speaker_slot is supplied, speaker_slot must match it. If Stage Directions is the dialogue speaker, use its assigned A-D slot. No markdown, reasoning, analysis, or commentary.',
            ],
            'exchange_draft.adapted_to_structural' => $common + [
                'field_key' => 'exchange_draft.adapted_to_structural',
                'label' => 'Derive structural beat from adapted beat',
                'entity_type' => 'exchange_draft',
                'prompt_intents' => ['exchange_draft_adapted_to_structural'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'minimal',
                'max_output_length' => 8000,
                'locked_output_contract' => '/no_think. Start with the JSON object immediately. Return JSON only: {"beats":[{"beat_key":"exact selected key","speaker_slot":"A|B|C|D|null","original_beat":"generic structural beat using A/B/C/D speaker roles"}]}. Return exactly one known beat_key. Convert the supplied adapted_beat into reusable structural language. Do not return adapted_beat or dialogue. No markdown, reasoning, analysis, or commentary.',
            ],
            'exchange_draft.lines_to_beats' => $common + [
                'field_key' => 'exchange_draft.lines_to_beats',
                'label' => 'Build beat plan from dialogue lines',
                'entity_type' => 'exchange_draft',
                'prompt_intents' => ['exchange_draft_lines_to_beats'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'minimal',
                'max_output_length' => 30000,
                'locked_output_contract' => '/no_think. Start with the JSON object immediately. Return JSON only: {"beats":[{"beat_key":"exact supplied key","speaker_slot":"A|B|C|D|null","original_beat":"generic structural beat using A/B/C/D speaker roles","adapted_beat":"scene-specific playable beat explaining the supplied dialogue line"}]}. Return every unlocked active beat_key exactly once in supplied order. If dialogue_speaker_slot is supplied for a beat, speaker_slot must match it. If Stage Directions is the dialogue speaker, use its assigned A-D slot. Locked beats may be echoed unchanged or omitted. No markdown, reasoning, analysis, or commentary.',
            ],
            'exchange_draft.dialogue' => $common + [
                'field_key' => 'exchange_draft.dialogue',
                'label' => 'Generate exchange stack dialogue',
                'entity_type' => 'exchange_draft',
                'prompt_intents' => ['exchange_draft_dialogue'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'minimal',
                'max_output_length' => 50000,
                'locked_output_contract' => '/no_think. Start with the JSON object immediately. Return JSON only: {"exchanges":[{"draft_key":"exact supplied draft key","lines":[{"beat_key":"exact supplied beat key","speaker_slot":"A|B|C|D","speaker":"selected character name","text":"one playable dialogue line"}]}]}. Speaker slots are only A, B, C, or D. Stage directions must be their own beat whose speaker is "Stage Directions" (using its assigned A-D slot); put that direction in text. Never return action or stage_direction. Return every supplied draft_key and every active beat_key exactly once and in order. Preserve locked lines exactly. No markdown, reasoning, analysis, or commentary.',
            ],
            'exchange_draft.line' => $common + [
                'field_key' => 'exchange_draft.line',
                'label' => 'Regenerate selected dialogue line',
                'entity_type' => 'exchange_draft',
                'prompt_intents' => ['exchange_draft_line_rewrite'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'minimal',
                'max_output_length' => 8000,
                'locked_output_contract' => '/no_think. Start with the JSON object immediately. Return JSON only: {"lines":[{"beat_key":"exact selected beat key","speaker_slot":"A|B|C|D","speaker":"selected character name","text":"replacement dialogue line"}]}. Speaker slots are only A, B, C, or D. If this beat belongs to Stage Directions, return speaker as "Stage Directions" with its assigned A-D slot and put the direction in text. Never return action or stage_direction. Return exactly one known unlocked beat_key. No markdown, reasoning, analysis, or commentary.',
            ],
            'exchange_draft.generalize' => $common + [
                'field_key' => 'exchange_draft.generalize',
                'label' => 'Generalize exchange as recipe',
                'entity_type' => 'exchange_draft',
                'prompt_intents' => ['exchange_draft_generalize'],
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'minimal',
                'max_output_length' => 16000,
                'locked_output_contract' => '/no_think. Start with the JSON object immediately. Return JSON only: {"title":"reusable recipe title","use_for":"short reusable purpose","beats":[{"beat_key":"exact supplied key","generalized_beat":"structural beat using A/B/C/D and generic objects"}]}. Return every active beat_key exactly once and in order. Remove character names and scene-specific objects without changing dramatic function. No markdown, reasoning, analysis, or commentary.',
            ],
            'note.content' => $common + [
                'field_key' => 'note.content',
                'label' => 'Bible note',
                'entity_type' => 'context_item',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'scene_title', 'scene_summary', 'scene_pressure', 'character_name', 'character_description', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'canon_safe',
            ],
            'canon.content' => $common + [
                'field_key' => 'canon.content',
                'label' => 'Canon value',
                'entity_type' => 'canon_item',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes', 'scene_title', 'scene_pressure'],
                'default_context_preset' => 'canon_safe',
            ],
            'recipe.content' => $common + [
                'field_key' => 'recipe.content',
                'label' => 'Recipe prose',
                'entity_type' => 'recipe',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'active_recipe', 'canon_notes'],
                'default_context_preset' => 'minimal',
            ],
            'rule.content' => $common + [
                'field_key' => 'rule.content',
                'label' => 'Writing rules',
                'entity_type' => 'rule_set',
                'allowed_context_keys' => ['field_value', 'field_label', 'entity_type', 'goal', 'active_writing_rules', 'canon_notes'],
                'default_context_preset' => 'minimal',
            ],
        ];
        $definitions['character.want']['prompt_intents'] = ['character_want', 'rewrite', 'shorten'];
        $definitions['scene.pressure']['prompt_intents'] = ['scene_pressure', 'rewrite', 'shorten'];
        $definitions['dialogue.text']['output_modes'] = ['replacement_text', 'alternatives'];
        $definitions['dialogue.text']['prompt_intents'] = ['dialogue_alternatives', 'rewrite', 'shorten'];
        $definitions['dialogue.text']['max_output_length'] = 3000;
        return $definitions;
    }

    /** @return array<string,mixed> */
    public static function get(string $fieldKey): array
    {
        $definitions = self::definitions();
        if (!isset($definitions[$fieldKey])) {
            throw new \RuntimeException('Unknown AI Assist field: ' . $fieldKey);
        }
        return $definitions[$fieldKey];
    }

    /** @return array<int,array<string,mixed>> */
    public static function safeDefinitions(): array
    {
        return array_values(array_map(static function (array $definition): array {
            return [
                'field_key' => $definition['field_key'],
                'label' => $definition['label'],
                'entity_type' => $definition['entity_type'],
                'output_modes' => $definition['output_modes'],
                'default_context_preset' => $definition['default_context_preset'],
                'allowed_context_keys' => $definition['allowed_context_keys'],
                'current_value_rules' => $definition['current_value_rules'],
                'max_output_length' => $definition['max_output_length'],
                'locked_output_contract' => $definition['locked_output_contract'] ?? null,
            ];
        }, self::definitions()));
    }
}
