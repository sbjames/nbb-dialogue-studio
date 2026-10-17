<?php
declare(strict_types=1);

$field = static fn(
    string $label,
    string $help,
    string $role,
    string $format = 'plain_text',
    int $maxLength = 4000
): array => [
    'label' => $label,
    'help' => $help,
    'role' => $role,
    'format' => $format,
    'max_length' => $maxLength,
];

return [
    'scene.setup' => [
        'cluster_key' => 'scene.setup',
        'label' => 'Scene Story Engine',
        'entity_type' => 'scene',
        'field_key' => 'cluster.scene_setup',
        'main_goal' => 'Create a coherent dramatic engine for the scene.',
        'context_sources' => ['Current scene draft', 'Scene characters', 'Continuity and canon', 'Active writing rules'],
        'max_history_messages' => 8,
        'fields' => [
            'summary' => $field('Scene purpose', 'State the single narrative job of this scene.', 'Define what must become different because this scene exists.'),
            'pressure' => $field('Pressure escalation', 'What makes avoidance costly now?', 'Create active pressure that forces choices and escalation.'),
            'emotional_core' => $field('Emotional core', 'What contradiction or wound drives the scene?', 'Name the emotional engine without duplicating the scene purpose.'),
            'public_witnesses' => $field('Public witnesses', 'Who can see or hear the event?', 'Show how the audience inside the scene changes behavior.', 'short_text', 1200),
            'evidence_object' => $field('Evidence object', 'What concrete proof or leverage can turn the conflict?', 'Anchor the conflict in a playable object, fact, or piece of evidence.', 'short_text', 1200),
            'deadline' => $field('Deadline', 'What is the immediate clock or point of no return?', 'Make delay visibly costly and time-bound.', 'short_text', 1200),
            'exit_state' => $field('Exit state', 'What condition is specifically different at scene end?', 'State the resulting dramatic and emotional condition.', 'short_text', 1600),
            'song_trigger' => $field('Song trigger', 'What threshold makes speech insufficient?', 'Define the dramatic or emotional event that makes song necessary.', 'plain_text', 3000),
        ],
    ],
    'exchange.setup' => [
        'cluster_key' => 'exchange.setup',
        'label' => 'Exchange Story Engine',
        'entity_type' => 'exchange_draft',
        'field_key' => 'cluster.exchange_setup',
        'main_goal' => 'Create one playable turn of pressure across this exchange.',
        'context_sources' => ['Current exchange draft', 'Scene context', 'Speaker map', 'Recipe and selected context', 'Active writing rules'],
        'max_history_messages' => 8,
        'fields' => [
            'title' => $field('Exchange title', 'Name this dramatic unit clearly.', 'Give the exchange a concise working identity.', 'short_text', 190),
            'instructions' => $field('AI instructions', 'What should writing and adaptation emphasize?', 'Capture exchange-specific writing constraints and priorities.'),
            'object_context' => $field('Object / secret / evidence', 'What concrete thing does the exchange turn on?', 'Define the specific object, secret, evidence, or situation in play.'),
            'intent' => $field('Exchange intent', 'What is this exchange trying to accomplish?', 'State the exchange\'s single dramatic job.'),
            'pressure' => $field('Local pressure', 'What immediate trap, risk, or urgency operates here?', 'Create pressure specific to this exchange rather than the whole scene.'),
            'entry_state' => $field('Character state before', 'How do the important characters enter?', 'Define the playable starting balance and emotional state.'),
            'exit_state' => $field('Character state after', 'How do the important characters leave?', 'Define the changed state produced by this exchange.'),
            'stakes' => $field('Stakes / risk', 'What becomes costly if the exchange fails?', 'Clarify the immediate loss, exposure, or reversal at risk.'),
            'outcome' => $field('Outcome / turn', 'What decision, reversal, or exposure occurs?', 'Name the concrete turn that earns the next exchange.'),
        ],
    ],
    'exchange.beat' => [
        'cluster_key' => 'exchange.beat',
        'label' => 'Exchange Row Assistant',
        'entity_type' => 'exchange_draft',
        'field_key' => 'cluster.exchange_beat',
        'main_goal' => 'Keep this row structurally clear, playable in dialogue, and specific to the exchange.',
        'context_sources' => ['Current exchange draft', 'Selected row values', 'Scene context', 'Speaker map', 'Recipe and selected context', 'Active writing rules'],
        'max_history_messages' => 8,
        'fields' => [
            'structural_beat' => $field('Structural beat', 'The reusable dramatic move in this row.', 'State the beat using generic A/B/C/D speaker roles and a clear tactical action.'),
            'dialogue' => $field('Dialogue line', 'The playable spoken line for this row.', 'Write one concise line that enacts the structural beat for the selected speaker and exchange.'),
            'adapted_beat' => $field('Adapted beat', 'Why this line belongs in this exchange.', 'Describe the scene-specific tactical move, including the pressure or turn it advances.'),
        ],
    ],
    'exchange.rows' => [
        'cluster_key' => 'exchange.rows',
        'label' => 'Exchange Rows Assistant',
        'entity_type' => 'exchange_draft',
        'field_key' => 'cluster.exchange_rows',
        'main_goal' => 'Coordinate every row so structural beats, dialogue, and adapted beats form one playable exchange.',
        'context_sources' => ['Current exchange draft', 'All current row values', 'Scene context', 'Speaker map', 'Recipe and selected context', 'Active writing rules'],
        'max_history_messages' => 8,
        'fields' => [
            'rows_json' => $field('Exchange rows', 'The complete ordered row set.', 'Return every supplied beat_key exactly once, with structural_beat, dialogue, and adapted_beat for each row.', 'json', 60000),
        ],
    ],
    'character.setup' => [
        'cluster_key' => 'character.setup',
        'label' => 'Character Scene Engine',
        'entity_type' => 'character',
        'field_key' => 'cluster.character_setup',
        'main_goal' => 'Create one coherent, playable character strategy for this scene.',
        'context_sources' => ['Canonical character record', 'Current scene role and state', 'Scene pressure', 'Relationships and canon', 'Active writing rules'],
        'max_history_messages' => 8,
        'fields' => [
            'role_label' => $field('Role', 'What dramatic function does this character serve here?', 'Define the character\'s role in this scene.', 'short_text', 600),
            'scene_want' => $field('Scene want', 'What does this character need right now?', 'Express an active, playable objective that creates conflict.'),
            'tactic' => $field('Tactic', 'How do they try to get it?', 'Choose behavior the actor can play and vary under pressure.'),
            'leverage_notes' => $field('Leverage', 'What power, secret, object, or social pressure can they use?', 'Identify concrete leverage available in this scene.'),
            'risk_notes' => $field('Risk', 'What can go wrong for them?', 'Clarify the loss, humiliation, or exposure driving defensive behavior.'),
            'current_state' => $field('Current state', 'How do they enter emotionally and strategically?', 'Describe a visible present-tense condition that affects behavior.'),
        ],
    ],
];
