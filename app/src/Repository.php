<?php
declare(strict_types=1);

final class Repository
{
    private const DEFAULT_CONTEXT_ITEM_TYPES = [
        'note',
        'pressure_debt',
        'callback',
        'song_trigger',
        'banned_pattern',
        'motif',
        'relationship',
        'timeline_event',
        'image_reference',
        'design_note',
        'world_rule',
    ];

    private const BRAINSTORM_INTENT_TYPES = [
        'general' => 'General',
        'character_traits' => 'Character traits',
        'plot' => 'Plot',
        'flow' => 'Flow',
        'song' => 'Song',
        'theme' => 'Theme',
        'scene_idea' => 'Scene idea',
        'structure' => 'Structure',
        'lyrics' => 'Lyrics',
        'worldbuilding' => 'Worldbuilding',
    ];

    private const BRAINSTORM_STATUSES = ['active', 'paused', 'archived', 'locked'];

    private const REVISION_COLUMNS = [
        'characters' => ['slug', 'name', 'archetype', 'core_identity', 'current_want', 'current_fear', 'current_state', 'arc_notes', 'voice_notes', 'do_not_write', 'status'],
        'scenes' => ['slug', 'title', 'sort_order', 'act_number', 'scene_number', 'location', 'summary', 'pressure', 'emotional_core', 'public_witnesses', 'evidence_object', 'deadline', 'exit_state', 'song_trigger', 'active_rule_set_id', 'status'],
        'scene_characters' => ['scene_id', 'character_id', 'role_label', 'scene_want', 'tactic', 'leverage_notes', 'risk_notes', 'current_state'],
        'recipes' => ['slug', 'title', 'category', 'summary', 'abstract_beats_json', 'pressure_type', 'fit_notes', 'risk_notes', 'is_active'],
        'rule_sets' => ['slug', 'title', 'rules_text', 'status', 'is_active'],
        'canon_items' => ['entity_type', 'entity_id', 'entity_name', 'item_key', 'item_value', 'status', 'scene_id', 'source_label', 'priority'],
        'context_items' => ['item_type', 'title', 'body', 'status', 'tags', 'scene_id', 'character_id', 'source_label'],
        'recipe_previews' => ['scene_id', 'recipe_id', 'recipe_slug', 'label', 'fit_label', 'fit_score', 'tailored_beats', 'pressure_path', 'sample_exchange', 'best_use', 'risk_notes', 'song_potential', 'created_by'],
        'exchange_recipe_templates' => ['slug', 'title', 'label', 'category', 'ui_prefix', 'tone_intensity', 'scene_modes_json', 'use_for', 'beats_json', 'required_pivot', 'comedy_engine_json', 'default_a_act', 'default_b_response', 'risk_notes', 'is_active'],
        'scene_exchange_plans' => ['scene_id', 'parent_scene_recipe_id', 'label', 'notes', 'status', 'is_current', 'created_by', 'source_prompt'],
        'scene_exchanges' => ['plan_id', 'scene_id', 'exchange_order', 'label', 'target_line_count', 'summary', 'local_pressure', 'emotional_core', 'entry_state', 'exit_state', 'required_pivot', 'evidence_object', 'public_witnesses', 'deadline', 'song_pressure', 'status'],
        'scene_exchange_recipes' => ['exchange_id', 'parent_scene_recipe_id', 'template_id', 'relationship_to_scene_recipe', 'label', 'category', 'ui_prefix', 'tone_intensity', 'scene_modes_json', 'use_for', 'beats_json', 'required_pivot', 'comedy_engine_json', 'default_a_act', 'default_b_response', 'tailored_beats', 'pressure_path', 'risk_notes', 'created_by', 'is_current'],
        'exchange_variables' => ['exchange_id', 'variable_type', 'variable_key', 'variable_value', 'status', 'source_label'],
        'scene_order_items' => ['project_id', 'draft_id', 'scene_id', 'act_number', 'section_label', 'order_key', 'display_scene_number', 'is_active', 'status'],
        'scene_story_cards' => ['project_id', 'draft_id', 'scene_id', 'card_version', 'is_current', 'scene_type', 'structural_beat', 'scene_purpose', 'pov_character_id', 'focus_character_id', 'opposing_force', 'dramatic_question', 'thematic_question', 'entry_state', 'exit_state', 'value_start', 'value_end', 'value_shift', 'inciting_incident', 'progressive_complication', 'crisis_question', 'climax_choice', 'resolution', 'objective', 'obstacle', 'stakes', 'urgency', 'pressure', 'emotional_core', 'public_witnesses', 'evidence_object', 'deadline', 'song_trigger', 'song_type', 'song_function', 'reprise_of_scene_id', 'motifs_json', 'setup_payoff_json', 'gpt_brief', 'notes', 'status'],
        'story_generations' => ['project_id', 'draft_id', 'scene_id', 'generation_type', 'title', 'brief', 'context_md', 'output_text', 'acceptance_notes', 'status', 'created_by'],
        'story_brainstorm_sessions' => ['project_id', 'draft_id', 'scene_id', 'character_id', 'title', 'intent_type', 'tags', 'status', 'created_by', 'source_label'],
        'story_brainstorm_versions' => ['session_id', 'version_number', 'raw_capture', 'organized_notes', 'summary', 'open_questions', 'decisions_json', 'source_prompt', 'created_by'],
        'songs' => ['slug', 'title', 'status', 'song_type', 'dramatic_function', 'summary', 'hook', 'style_notes', 'key_signature', 'tempo', 'meter', 'chord_notes', 'motif_notes', 'reprise_of_song_id', 'per_song_instructions', 'created_by', 'source_label', 'current_version_id'],
        'song_scene_blocks' => ['scene_id', 'song_id', 'block_order', 'label', 'placement_note', 'status'],
        'song_plans' => ['song_id', 'scene_id', 'plan_version', 'title', 'premise', 'dramatic_function', 'structure_json', 'singers_json', 'rhyme_strategy', 'chord_strategy', 'notes', 'source_prompt', 'created_by', 'is_current'],
        'song_versions' => ['song_id', 'scene_id', 'label', 'created_by', 'source_prompt', 'notes', 'is_current'],
        'song_lines' => ['song_version_id', 'song_id', 'scene_id', 'line_order', 'line_key', 'row_type', 'section_label', 'singer', 'chord_text', 'lyric_text', 'marker_text', 'notes', 'syllable_count', 'rhyme_label', 'is_locked'],
        'song_line_alternates' => ['song_id', 'line_key', 'option_type', 'label', 'lyric_text', 'chord_text', 'notes', 'sort_order', 'is_active', 'created_by'],
        'song_rhyme_palettes' => ['slug', 'title', 'palette_text', 'category', 'source_notes', 'sort_order', 'is_system', 'is_active', 'created_by'],
        'song_recipes' => ['song_id', 'template_id', 'label', 'category', 'use_for', 'structure_json', 'beats_json', 'rhyme_guidance', 'chord_guidance', 'dramatic_use', 'tailored_notes', 'risk_notes', 'created_by', 'is_current'],
        'song_recipe_templates' => ['slug', 'title', 'label', 'category', 'use_for', 'structure_json', 'beats_json', 'rhyme_guidance', 'chord_guidance', 'dramatic_use', 'risk_notes', 'is_active'],
        'song_audio_files' => ['song_id', 'storage_path', 'original_filename', 'mime_type', 'file_size_bytes', 'duration_seconds', 'label', 'notes', 'intended_use', 'sort_order', 'status', 'is_active', 'created_by'],
    ];

    public static function ensureRevisionTables(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        execute_sql(
            'CREATE TABLE IF NOT EXISTS change_batches (
                id INT AUTO_INCREMENT PRIMARY KEY,
                label VARCHAR(190) NOT NULL,
                created_by VARCHAR(80) NOT NULL DEFAULT "user",
                source_label VARCHAR(190) NULL,
                notes LONGTEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_change_batches_created (created_at),
                INDEX idx_change_batches_actor (created_by)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS record_revisions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                batch_id INT NULL,
                entity_table VARCHAR(80) NOT NULL,
                entity_id INT NOT NULL,
                entity_label VARCHAR(190) NULL,
                action VARCHAR(40) NOT NULL DEFAULT "update",
                old_snapshot LONGTEXT NULL,
                new_snapshot LONGTEXT NULL,
                created_by VARCHAR(80) NOT NULL DEFAULT "user",
                source_label VARCHAR(190) NULL,
                notes LONGTEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_record_revisions_entity (entity_table, entity_id, created_at),
                INDEX idx_record_revisions_created (created_at),
                INDEX idx_record_revisions_batch (batch_id),
                CONSTRAINT fk_record_revisions_batch FOREIGN KEY (batch_id) REFERENCES change_batches(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $ensured = true;
    }

    public static function ensureExchangeTables(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        self::ensureDialogueExchangeColumns();
        execute_sql(
            'CREATE TABLE IF NOT EXISTS exchange_recipe_templates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(190) NOT NULL UNIQUE,
                title VARCHAR(190) NOT NULL,
                label VARCHAR(255) NULL,
                category VARCHAR(120) DEFAULT "exchange_recipe",
                ui_prefix VARCHAR(60) NULL,
                tone_intensity VARCHAR(60) NULL,
                scene_modes_json LONGTEXT NULL,
                use_for LONGTEXT NULL,
                beats_json LONGTEXT NULL,
                required_pivot LONGTEXT NULL,
                comedy_engine_json LONGTEXT NULL,
                default_a_act VARCHAR(190) NULL,
                default_b_response VARCHAR(190) NULL,
                risk_notes LONGTEXT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_exchange_recipe_templates_active (is_active),
                INDEX idx_exchange_recipe_templates_slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS scene_exchange_plans (
                id INT AUTO_INCREMENT PRIMARY KEY,
                scene_id INT NOT NULL,
                parent_scene_recipe_id INT NULL,
                label VARCHAR(190) NOT NULL,
                notes LONGTEXT NULL,
                status ENUM("active","experimental","deprecated","locked") NOT NULL DEFAULT "active",
                is_current TINYINT(1) NOT NULL DEFAULT 1,
                created_by VARCHAR(80) DEFAULT "user",
                source_prompt LONGTEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_scene_exchange_plans_scene (scene_id, is_current),
                INDEX idx_scene_exchange_plans_recipe (parent_scene_recipe_id),
                CONSTRAINT fk_scene_exchange_plans_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE,
                CONSTRAINT fk_scene_exchange_plans_recipe FOREIGN KEY (parent_scene_recipe_id) REFERENCES recipes(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS scene_exchanges (
                id INT AUTO_INCREMENT PRIMARY KEY,
                plan_id INT NOT NULL,
                scene_id INT NOT NULL,
                exchange_order INT NOT NULL,
                label VARCHAR(190) NOT NULL,
                target_line_count INT NULL,
                summary LONGTEXT NULL,
                local_pressure LONGTEXT NULL,
                emotional_core LONGTEXT NULL,
                entry_state LONGTEXT NULL,
                exit_state LONGTEXT NULL,
                required_pivot LONGTEXT NULL,
                evidence_object VARCHAR(190) NULL,
                public_witnesses LONGTEXT NULL,
                deadline VARCHAR(190) NULL,
                song_pressure LONGTEXT NULL,
                status ENUM("active","experimental","deprecated","locked") NOT NULL DEFAULT "active",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_scene_exchanges_order (plan_id, exchange_order),
                INDEX idx_scene_exchanges_scene (scene_id, exchange_order),
                INDEX idx_scene_exchanges_plan (plan_id, exchange_order),
                CONSTRAINT fk_scene_exchanges_plan FOREIGN KEY (plan_id) REFERENCES scene_exchange_plans(id) ON DELETE CASCADE,
                CONSTRAINT fk_scene_exchanges_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS scene_exchange_recipes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                exchange_id INT NOT NULL,
                parent_scene_recipe_id INT NULL,
                template_id INT NULL,
                relationship_to_scene_recipe VARCHAR(80) DEFAULT "intensifies",
                label VARCHAR(255) NOT NULL,
                category VARCHAR(120) DEFAULT "exchange_recipe",
                ui_prefix VARCHAR(60) NULL,
                tone_intensity VARCHAR(60) NULL,
                scene_modes_json LONGTEXT NULL,
                use_for LONGTEXT NULL,
                beats_json LONGTEXT NULL,
                required_pivot LONGTEXT NULL,
                comedy_engine_json LONGTEXT NULL,
                default_a_act VARCHAR(190) NULL,
                default_b_response VARCHAR(190) NULL,
                tailored_beats LONGTEXT NULL,
                pressure_path LONGTEXT NULL,
                risk_notes LONGTEXT NULL,
                created_by VARCHAR(80) DEFAULT "gpt",
                is_current TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_scene_exchange_recipes_exchange (exchange_id, is_current),
                INDEX idx_scene_exchange_recipes_parent (parent_scene_recipe_id),
                INDEX idx_scene_exchange_recipes_template (template_id),
                CONSTRAINT fk_scene_exchange_recipes_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE,
                CONSTRAINT fk_scene_exchange_recipes_parent FOREIGN KEY (parent_scene_recipe_id) REFERENCES recipes(id) ON DELETE SET NULL,
                CONSTRAINT fk_scene_exchange_recipes_template FOREIGN KEY (template_id) REFERENCES exchange_recipe_templates(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS exchange_dialogue_versions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                exchange_id INT NOT NULL,
                scene_id INT NOT NULL,
                label VARCHAR(190) NOT NULL,
                created_by VARCHAR(80) DEFAULT "user",
                source_prompt LONGTEXT NULL,
                notes LONGTEXT NULL,
                is_current TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_exchange_dialogue_versions_exchange (exchange_id, is_current),
                INDEX idx_exchange_dialogue_versions_scene (scene_id, created_at),
                CONSTRAINT fk_exchange_dialogue_versions_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE,
                CONSTRAINT fk_exchange_dialogue_versions_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS scene_exchange_beats (
                id INT AUTO_INCREMENT PRIMARY KEY,
                beat_key VARCHAR(80) NOT NULL UNIQUE,
                exchange_id INT NOT NULL,
                source_exchange_recipe_id INT NULL,
                source_beat_order INT NULL,
                beat_order INT NULL,
                speaker_slot VARCHAR(4) NULL,
                recipe_beat LONGTEXT NULL,
                adapted_beat LONGTEXT NULL,
                row_version INT NOT NULL DEFAULT 1,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_by VARCHAR(80) DEFAULT "user",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_scene_exchange_beats_order (exchange_id, beat_order),
                INDEX idx_scene_exchange_beats_active (exchange_id, is_active, beat_order),
                INDEX idx_scene_exchange_beats_recipe (source_exchange_recipe_id),
                CONSTRAINT fk_scene_exchange_beats_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE,
                CONSTRAINT fk_scene_exchange_beats_recipe FOREIGN KEY (source_exchange_recipe_id) REFERENCES scene_exchange_recipes(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS exchange_dialogue_lines (
                id INT AUTO_INCREMENT PRIMARY KEY,
                exchange_dialogue_version_id INT NOT NULL,
                exchange_id INT NOT NULL,
                scene_id INT NOT NULL,
                line_order INT NOT NULL,
                speaker VARCHAR(190) NOT NULL,
                body LONGTEXT NOT NULL,
                stage_direction LONGTEXT NULL,
                is_locked TINYINT(1) NOT NULL DEFAULT 0,
                beat_label VARCHAR(190) NULL,
                pressure_shift LONGTEXT NULL,
                status_shift LONGTEXT NULL,
                evidence_used LONGTEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_exchange_dialogue_lines_version (exchange_dialogue_version_id, line_order),
                INDEX idx_exchange_dialogue_lines_exchange (exchange_id, line_order),
                INDEX idx_exchange_dialogue_lines_locked (is_locked),
                CONSTRAINT fk_exchange_dialogue_lines_version FOREIGN KEY (exchange_dialogue_version_id) REFERENCES exchange_dialogue_versions(id) ON DELETE CASCADE,
                CONSTRAINT fk_exchange_dialogue_lines_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE,
                CONSTRAINT fk_exchange_dialogue_lines_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS exchange_dialogue_line_keys (
                id INT AUTO_INCREMENT PRIMARY KEY,
                line_key VARCHAR(80) NOT NULL,
                exchange_id INT NOT NULL,
                scene_id INT NOT NULL,
                exchange_dialogue_version_id INT NOT NULL,
                exchange_dialogue_line_id INT NOT NULL,
                line_order INT NOT NULL,
                speaker VARCHAR(190) NOT NULL,
                body LONGTEXT NOT NULL,
                is_current TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_exchange_dialogue_line_key_line (exchange_dialogue_line_id),
                UNIQUE KEY uniq_exchange_dialogue_line_key_version (exchange_dialogue_version_id, line_key),
                INDEX idx_exchange_dialogue_line_keys_key (line_key),
                INDEX idx_exchange_dialogue_line_keys_exchange_current (exchange_id, is_current, line_order),
                CONSTRAINT fk_exchange_dialogue_line_keys_line FOREIGN KEY (exchange_dialogue_line_id) REFERENCES exchange_dialogue_lines(id) ON DELETE CASCADE,
                CONSTRAINT fk_exchange_dialogue_line_keys_version FOREIGN KEY (exchange_dialogue_version_id) REFERENCES exchange_dialogue_versions(id) ON DELETE CASCADE,
                CONSTRAINT fk_exchange_dialogue_line_keys_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE,
                CONSTRAINT fk_exchange_dialogue_line_keys_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS exchange_dialogue_line_alternates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                exchange_id INT NOT NULL,
                line_key VARCHAR(80) NOT NULL,
                option_type ENUM("original","alternate") NOT NULL DEFAULT "alternate",
                label VARCHAR(190) NULL,
                body LONGTEXT NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_by VARCHAR(80) DEFAULT "user",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_exchange_dialogue_line_alternates_line (exchange_id, line_key, is_active, sort_order),
                INDEX idx_exchange_dialogue_line_alternates_type (option_type, is_active),
                CONSTRAINT fk_exchange_dialogue_line_alternates_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS exchange_variables (
                id INT AUTO_INCREMENT PRIMARY KEY,
                exchange_id INT NOT NULL,
                variable_type VARCHAR(80) NOT NULL DEFAULT "note",
                variable_key VARCHAR(190) NOT NULL,
                variable_value LONGTEXT NOT NULL,
                status ENUM("active","experimental","deprecated","locked","scene_specific","arc_future","contradiction") NOT NULL DEFAULT "active",
                source_label VARCHAR(190) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_exchange_variables_exchange (exchange_id, status),
                INDEX idx_exchange_variables_key (variable_key),
                CONSTRAINT fk_exchange_variables_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        self::ensureExchangeBeatColumns();
        set_setting('exchange_context_budget_thin', setting('exchange_context_budget_thin') ?: '{"scene_mode":"thin","exchange_dialogue_lines":20,"exchange_summaries":12,"variables":8}');
        set_setting('exchange_context_budget_normal', setting('exchange_context_budget_normal') ?: '{"scene_mode":"normal","exchange_dialogue_lines":40,"exchange_summaries":20,"variables":14}');
        set_setting('exchange_context_budget_deep', setting('exchange_context_budget_deep') ?: '{"scene_mode":"deep","exchange_dialogue_lines":80,"exchange_summaries":40,"variables":30}');
        self::seedDefaultExchangeRecipeTemplates();
        $ensured = true;
        self::backfillExchangeBeats();
    }

    private static function ensureExchangeBeatColumns(): void
    {
        $columns = [
            ['dialogue_lines', 'exchange_beat_id', 'ALTER TABLE dialogue_lines ADD COLUMN exchange_beat_id INT NULL AFTER exchange_label'],
            ['exchange_dialogue_lines', 'exchange_beat_id', 'ALTER TABLE exchange_dialogue_lines ADD COLUMN exchange_beat_id INT NULL AFTER evidence_used'],
            ['dgen_generations', 'exchange_id', 'ALTER TABLE dgen_generations ADD COLUMN exchange_id INT NULL AFTER scene_id'],
            ['dgen_generation_lines', 'exchange_beat_id', 'ALTER TABLE dgen_generation_lines ADD COLUMN exchange_beat_id INT NULL AFTER generation_id'],
        ];
        foreach ($columns as [$table, $column, $sql]) {
            if (row('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1', [$table])
                && !row('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1', [$table, $column])) {
                execute_sql($sql);
            }
        }
        $indexes = [
            ['dialogue_lines', 'idx_dialogue_lines_exchange_beat', 'ALTER TABLE dialogue_lines ADD INDEX idx_dialogue_lines_exchange_beat (exchange_beat_id)'],
            ['exchange_dialogue_lines', 'idx_exchange_dialogue_lines_beat', 'ALTER TABLE exchange_dialogue_lines ADD INDEX idx_exchange_dialogue_lines_beat (exchange_beat_id)'],
            ['exchange_dialogue_lines', 'uniq_exchange_dialogue_line_beat', 'ALTER TABLE exchange_dialogue_lines ADD UNIQUE KEY uniq_exchange_dialogue_line_beat (exchange_dialogue_version_id, exchange_beat_id)'],
            ['dgen_generation_lines', 'idx_dgen_generation_lines_beat', 'ALTER TABLE dgen_generation_lines ADD INDEX idx_dgen_generation_lines_beat (exchange_beat_id)'],
        ];
        foreach ($indexes as [$table, $index, $sql]) {
            if (row('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1', [$table])
                && !row('SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1', [$table, $index])) {
                execute_sql($sql);
            }
        }
    }

    private static function ensureDialogueExchangeColumns(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        if (!row('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1', ['dialogue_lines', 'exchange_id'])) {
            execute_sql('ALTER TABLE dialogue_lines ADD COLUMN exchange_id INT NULL AFTER evidence_used');
        }
        if (!row('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1', ['dialogue_lines', 'exchange_order'])) {
            execute_sql('ALTER TABLE dialogue_lines ADD COLUMN exchange_order INT NULL AFTER exchange_id');
        }
        if (!row('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1', ['dialogue_lines', 'exchange_label'])) {
            execute_sql('ALTER TABLE dialogue_lines ADD COLUMN exchange_label VARCHAR(190) NULL AFTER exchange_order');
        }
        if (!row('SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1', ['dialogue_lines', 'idx_dialogue_lines_exchange'])) {
            execute_sql('ALTER TABLE dialogue_lines ADD INDEX idx_dialogue_lines_exchange (exchange_id, exchange_order)');
        }
        $ensured = true;
    }

    public static function ensureSceneOrderColumn(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        if (!row('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1', ['scenes', 'sort_order'])) {
            execute_sql('ALTER TABLE scenes ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER title');
        }
        if (!row('SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1', ['scenes', 'idx_scenes_sort_order'])) {
            execute_sql('ALTER TABLE scenes ADD INDEX idx_scenes_sort_order (sort_order)');
        }

        $orderedScenes = rows(
            'SELECT id, sort_order, act_number, scene_number, title
             FROM scenes
             ORDER BY CASE WHEN sort_order > 0 THEN 0 ELSE 1 END ASC, sort_order ASC, COALESCE(act_number, 99) ASC, COALESCE(scene_number, 999) ASC, title ASC, id ASC'
        );
        $seenSortOrders = [];
        $needsNormalization = false;
        foreach ($orderedScenes as $scene) {
            $sortOrder = (int)$scene['sort_order'];
            if ($sortOrder <= 0 || isset($seenSortOrders[$sortOrder])) {
                $needsNormalization = true;
                break;
            }
            $seenSortOrders[$sortOrder] = true;
        }
        if ($needsNormalization) {
            $stmt = db()->prepare('UPDATE scenes SET sort_order = ? WHERE id = ?');
            $sortOrder = 1;
            foreach ($orderedScenes as $scene) {
                $stmt->execute([$sortOrder, (int)$scene['id']]);
                $sortOrder++;
            }
        }
        $ensured = true;
    }

    public static function ensurePromptBuilderTables(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        execute_sql(
            'CREATE TABLE IF NOT EXISTS prompt_builder_presets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(190) NOT NULL,
                description LONGTEXT NULL,
                config_json LONGTEXT NOT NULL,
                is_archived TINYINT(1) NOT NULL DEFAULT 0,
                created_by VARCHAR(80) DEFAULT "user",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_prompt_builder_presets_archived (is_archived, updated_at),
                INDEX idx_prompt_builder_presets_name (name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $ensured = true;
    }

    public static function promptBuilderPresets(bool $includeArchived = false): array
    {
        self::ensurePromptBuilderTables();
        $sql = 'SELECT * FROM prompt_builder_presets '
            . ($includeArchived ? '' : 'WHERE is_archived = 0 ')
            . 'ORDER BY is_archived ASC, updated_at DESC, name ASC, id DESC';
        return array_map(fn(array $row) => self::promptBuilderPresetPacket($row), rows($sql));
    }

    public static function findPromptBuilderPreset(int $presetId): ?array
    {
        self::ensurePromptBuilderTables();
        $preset = row('SELECT * FROM prompt_builder_presets WHERE id = ?', [$presetId]);
        return $preset ? self::promptBuilderPresetPacket($preset) : null;
    }

    public static function savePromptBuilderPreset(string $name, array $config, ?string $description = null, string $createdBy = 'web-ui'): int
    {
        self::ensurePromptBuilderTables();
        $name = trim($name);
        if ($name === '') {
            throw new RuntimeException('Preset name is required.');
        }
        execute_sql(
            'INSERT INTO prompt_builder_presets (name, description, config_json, is_archived, created_by) VALUES (?, ?, ?, 0, ?)',
            [$name, trim((string)$description) ?: null, self::canonicalJson($config), $createdBy]
        );
        return (int)db()->lastInsertId();
    }

    public static function updatePromptBuilderPreset(int $presetId, string $name, array $config, ?string $description = null): void
    {
        self::ensurePromptBuilderTables();
        $name = trim($name);
        if ($presetId <= 0) {
            throw new RuntimeException('Preset is required.');
        }
        if ($name === '') {
            throw new RuntimeException('Preset name is required.');
        }
        execute_sql(
            'UPDATE prompt_builder_presets SET name = ?, description = ?, config_json = ?, is_archived = 0 WHERE id = ?',
            [$name, trim((string)$description) ?: null, self::canonicalJson($config), $presetId]
        );
    }

    public static function archivePromptBuilderPreset(int $presetId): void
    {
        self::ensurePromptBuilderTables();
        if ($presetId <= 0) {
            throw new RuntimeException('Preset is required.');
        }
        execute_sql('UPDATE prompt_builder_presets SET is_archived = 1 WHERE id = ?', [$presetId]);
    }

    public static function ensureStoryEngineTables(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        self::ensureRevisionTables();
        self::ensureSceneOrderColumn();
        execute_sql(
            'CREATE TABLE IF NOT EXISTS story_projects (
                id INT AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(160) NOT NULL UNIQUE,
                title VARCHAR(190) NOT NULL,
                logline LONGTEXT NULL,
                controlling_idea LONGTEXT NULL,
                genre_notes LONGTEXT NULL,
                format VARCHAR(80) NOT NULL DEFAULT "musical",
                default_draft_id INT NULL,
                status ENUM("active","archived") NOT NULL DEFAULT "active",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_story_projects_status (status),
                INDEX idx_story_projects_slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS story_drafts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                project_id INT NOT NULL,
                parent_draft_id INT NULL,
                slug VARCHAR(160) NOT NULL,
                title VARCHAR(190) NOT NULL,
                description LONGTEXT NULL,
                draft_kind ENUM("main","branch","snapshot","workshop","archive") NOT NULL DEFAULT "main",
                is_current TINYINT(1) NOT NULL DEFAULT 1,
                status ENUM("active","merged","abandoned","archived") NOT NULL DEFAULT "active",
                created_from_change_set_id INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_story_drafts_project_slug (project_id, slug),
                INDEX idx_story_drafts_current (project_id, is_current, status),
                INDEX idx_story_drafts_parent (parent_draft_id),
                CONSTRAINT fk_story_drafts_project FOREIGN KEY (project_id) REFERENCES story_projects(id) ON DELETE CASCADE,
                CONSTRAINT fk_story_drafts_parent FOREIGN KEY (parent_draft_id) REFERENCES story_drafts(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS scene_order_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                project_id INT NOT NULL,
                draft_id INT NOT NULL,
                scene_id INT NOT NULL,
                act_number INT NOT NULL DEFAULT 1,
                section_label VARCHAR(190) NULL,
                order_key VARCHAR(80) NOT NULL,
                display_scene_number VARCHAR(80) NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                status ENUM("planned","drafting","locked","cut") NOT NULL DEFAULT "planned",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_scene_order_draft_scene (draft_id, scene_id),
                INDEX idx_scene_order_items_list (draft_id, act_number, order_key),
                INDEX idx_scene_order_items_project (project_id, draft_id),
                CONSTRAINT fk_scene_order_items_project FOREIGN KEY (project_id) REFERENCES story_projects(id) ON DELETE CASCADE,
                CONSTRAINT fk_scene_order_items_draft FOREIGN KEY (draft_id) REFERENCES story_drafts(id) ON DELETE CASCADE,
                CONSTRAINT fk_scene_order_items_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS scene_story_cards (
                id INT AUTO_INCREMENT PRIMARY KEY,
                project_id INT NOT NULL,
                draft_id INT NOT NULL,
                scene_id INT NOT NULL,
                card_version INT NOT NULL DEFAULT 1,
                is_current TINYINT(1) NOT NULL DEFAULT 1,
                scene_type VARCHAR(60) NOT NULL DEFAULT "book",
                structural_beat VARCHAR(120) NULL,
                scene_purpose LONGTEXT NULL,
                pov_character_id INT NULL,
                focus_character_id INT NULL,
                opposing_force LONGTEXT NULL,
                dramatic_question LONGTEXT NULL,
                thematic_question LONGTEXT NULL,
                entry_state LONGTEXT NULL,
                exit_state LONGTEXT NULL,
                value_start VARCHAR(190) NULL,
                value_end VARCHAR(190) NULL,
                value_shift VARCHAR(255) NULL,
                inciting_incident LONGTEXT NULL,
                progressive_complication LONGTEXT NULL,
                crisis_question LONGTEXT NULL,
                climax_choice LONGTEXT NULL,
                resolution LONGTEXT NULL,
                objective LONGTEXT NULL,
                obstacle LONGTEXT NULL,
                stakes LONGTEXT NULL,
                urgency LONGTEXT NULL,
                pressure LONGTEXT NULL,
                emotional_core LONGTEXT NULL,
                public_witnesses LONGTEXT NULL,
                evidence_object VARCHAR(190) NULL,
                deadline VARCHAR(190) NULL,
                song_trigger LONGTEXT NULL,
                song_type VARCHAR(80) NULL,
                song_function LONGTEXT NULL,
                reprise_of_scene_id INT NULL,
                motifs_json LONGTEXT NULL,
                setup_payoff_json LONGTEXT NULL,
                gpt_brief LONGTEXT NULL,
                notes LONGTEXT NULL,
                status ENUM("seed","planned","drafting","review","locked","cut") NOT NULL DEFAULT "planned",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_scene_story_cards_draft_scene (draft_id, scene_id),
                INDEX idx_scene_story_cards_project (project_id, draft_id),
                INDEX idx_scene_story_cards_status (status),
                CONSTRAINT fk_scene_story_cards_project FOREIGN KEY (project_id) REFERENCES story_projects(id) ON DELETE CASCADE,
                CONSTRAINT fk_scene_story_cards_draft FOREIGN KEY (draft_id) REFERENCES story_drafts(id) ON DELETE CASCADE,
                CONSTRAINT fk_scene_story_cards_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE,
                CONSTRAINT fk_scene_story_cards_pov FOREIGN KEY (pov_character_id) REFERENCES characters(id) ON DELETE SET NULL,
                CONSTRAINT fk_scene_story_cards_focus FOREIGN KEY (focus_character_id) REFERENCES characters(id) ON DELETE SET NULL,
                CONSTRAINT fk_scene_story_cards_reprise FOREIGN KEY (reprise_of_scene_id) REFERENCES scenes(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS story_generations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                project_id INT NOT NULL,
                draft_id INT NOT NULL,
                scene_id INT NULL,
                generation_type VARCHAR(80) NOT NULL DEFAULT "scene_card",
                title VARCHAR(190) NOT NULL,
                brief LONGTEXT NOT NULL,
                context_md LONGTEXT NULL,
                output_text LONGTEXT NULL,
                acceptance_notes LONGTEXT NULL,
                status ENUM("brief","ready_for_gpt","draft_received","accepted","rejected","archived") NOT NULL DEFAULT "ready_for_gpt",
                created_by VARCHAR(80) DEFAULT "web-ui",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_story_generations_project (project_id, draft_id, updated_at),
                INDEX idx_story_generations_scene (scene_id, status, updated_at),
                INDEX idx_story_generations_status (status),
                CONSTRAINT fk_story_generations_project FOREIGN KEY (project_id) REFERENCES story_projects(id) ON DELETE CASCADE,
                CONSTRAINT fk_story_generations_draft FOREIGN KEY (draft_id) REFERENCES story_drafts(id) ON DELETE CASCADE,
                CONSTRAINT fk_story_generations_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS story_brainstorm_sessions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                project_id INT NOT NULL,
                draft_id INT NOT NULL,
                scene_id INT NULL,
                character_id INT NULL,
                title VARCHAR(190) NOT NULL,
                intent_type VARCHAR(80) NOT NULL DEFAULT "general",
                tags VARCHAR(255) NULL,
                status ENUM("active","paused","archived","locked") NOT NULL DEFAULT "active",
                created_by VARCHAR(80) DEFAULT "web-ui",
                source_label VARCHAR(190) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_story_brainstorm_draft_status (draft_id, status, updated_at),
                INDEX idx_story_brainstorm_intent_status (intent_type, status, updated_at),
                INDEX idx_story_brainstorm_scene (scene_id),
                INDEX idx_story_brainstorm_character (character_id),
                CONSTRAINT fk_story_brainstorm_sessions_project FOREIGN KEY (project_id) REFERENCES story_projects(id) ON DELETE CASCADE,
                CONSTRAINT fk_story_brainstorm_sessions_draft FOREIGN KEY (draft_id) REFERENCES story_drafts(id) ON DELETE CASCADE,
                CONSTRAINT fk_story_brainstorm_sessions_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE SET NULL,
                CONSTRAINT fk_story_brainstorm_sessions_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS story_brainstorm_versions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                session_id INT NOT NULL,
                version_number INT NOT NULL,
                raw_capture LONGTEXT NULL,
                organized_notes LONGTEXT NOT NULL,
                summary LONGTEXT NULL,
                open_questions LONGTEXT NULL,
                decisions_json LONGTEXT NULL,
                source_prompt LONGTEXT NULL,
                created_by VARCHAR(80) DEFAULT "web-ui",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_story_brainstorm_versions_session_number (session_id, version_number),
                INDEX idx_story_brainstorm_versions_session (session_id, created_at),
                CONSTRAINT fk_story_brainstorm_versions_session FOREIGN KEY (session_id) REFERENCES story_brainstorm_sessions(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        self::ensureDefaultStoryEngineRows();
        $ensured = true;
    }

    public static function storyEngineContext(): array
    {
        self::ensureStoryEngineTables();
        $project = row('SELECT * FROM story_projects WHERE status = "active" ORDER BY id ASC LIMIT 1');
        if (!$project) {
            return ['project' => null, 'draft' => null];
        }
        $draft = row(
            'SELECT * FROM story_drafts WHERE project_id = ? AND is_current = 1 AND status = "active" ORDER BY id DESC LIMIT 1',
            [(int)$project['id']]
        );
        return ['project' => $project, 'draft' => $draft];
    }

    public static function storyOutline(): array
    {
        $context = self::storyEngineContext();
        $draft = $context['draft'];
        if (!$draft) {
            return [];
        }
        return rows(
            'SELECT soi.*, s.slug, s.title, s.location, s.summary, s.pressure, s.song_trigger, s.status AS scene_status,
                    s.act_number AS legacy_act_number, s.scene_number, s.sort_order,
                    ssc.scene_type, ssc.structural_beat, ssc.scene_purpose, ssc.dramatic_question,
                    ssc.value_shift, ssc.song_type, ssc.status AS card_status
             FROM scene_order_items soi
             JOIN scenes s ON s.id = soi.scene_id
             LEFT JOIN scene_story_cards ssc ON ssc.draft_id = soi.draft_id AND ssc.scene_id = soi.scene_id
             WHERE soi.draft_id = ? AND soi.is_active = 1
             ORDER BY soi.act_number ASC, soi.order_key ASC, s.sort_order ASC, s.id ASC',
            [(int)$draft['id']]
        );
    }

    public static function sceneStoryCard(int $sceneId): ?array
    {
        $context = self::storyEngineContext();
        $draft = $context['draft'];
        if (!$draft || $sceneId <= 0) {
            return null;
        }
        return row('SELECT * FROM scene_story_cards WHERE draft_id = ? AND scene_id = ? LIMIT 1', [(int)$draft['id'], $sceneId]);
    }

    public static function saveSceneStoryCard(int $sceneId, array $data, string $createdBy = 'web-ui'): int
    {
        $context = self::storyEngineContext();
        $project = $context['project'];
        $draft = $context['draft'];
        if (!$project || !$draft) {
            throw new RuntimeException('Story project and current draft are required.');
        }
        if ($sceneId <= 0 || !self::findScene($sceneId)) {
            throw new RuntimeException('Scene is required.');
        }

        $existing = row('SELECT * FROM scene_story_cards WHERE draft_id = ? AND scene_id = ? LIMIT 1', [(int)$draft['id'], $sceneId]);
        $cardId = $existing ? (int)$existing['id'] : 0;
        $before = $cardId > 0 ? self::snapshotRecord('scene_story_cards', $cardId) : null;
        $values = self::sceneStoryCardValues((int)$project['id'], (int)$draft['id'], $sceneId, $data, $existing);

        $pdo = db();
        try {
            $pdo->beginTransaction();
            $batchId = self::createChangeBatch('Story card save', $createdBy, 'sister-story-generations', 'Saved scene story planning fields.');
            if ($cardId > 0) {
                execute_sql(
                    'UPDATE scene_story_cards
                     SET card_version=?, is_current=?, scene_type=?, structural_beat=?, scene_purpose=?, pov_character_id=?, focus_character_id=?,
                         opposing_force=?, dramatic_question=?, thematic_question=?, entry_state=?, exit_state=?, value_start=?, value_end=?,
                         value_shift=?, inciting_incident=?, progressive_complication=?, crisis_question=?, climax_choice=?, resolution=?,
                         objective=?, obstacle=?, stakes=?, urgency=?, pressure=?, emotional_core=?, public_witnesses=?, evidence_object=?,
                         deadline=?, song_trigger=?, song_type=?, song_function=?, reprise_of_scene_id=?, motifs_json=?, setup_payoff_json=?,
                         gpt_brief=?, notes=?, status=?
                     WHERE id=?',
                    [
                        $values['card_version'],
                        $values['is_current'],
                        $values['scene_type'],
                        $values['structural_beat'],
                        $values['scene_purpose'],
                        $values['pov_character_id'],
                        $values['focus_character_id'],
                        $values['opposing_force'],
                        $values['dramatic_question'],
                        $values['thematic_question'],
                        $values['entry_state'],
                        $values['exit_state'],
                        $values['value_start'],
                        $values['value_end'],
                        $values['value_shift'],
                        $values['inciting_incident'],
                        $values['progressive_complication'],
                        $values['crisis_question'],
                        $values['climax_choice'],
                        $values['resolution'],
                        $values['objective'],
                        $values['obstacle'],
                        $values['stakes'],
                        $values['urgency'],
                        $values['pressure'],
                        $values['emotional_core'],
                        $values['public_witnesses'],
                        $values['evidence_object'],
                        $values['deadline'],
                        $values['song_trigger'],
                        $values['song_type'],
                        $values['song_function'],
                        $values['reprise_of_scene_id'],
                        $values['motifs_json'],
                        $values['setup_payoff_json'],
                        $values['gpt_brief'],
                        $values['notes'],
                        $values['status'],
                        $cardId,
                    ]
                );
            } else {
                execute_sql(
                    'INSERT INTO scene_story_cards
                     (project_id, draft_id, scene_id, card_version, is_current, scene_type, structural_beat, scene_purpose, pov_character_id, focus_character_id,
                      opposing_force, dramatic_question, thematic_question, entry_state, exit_state, value_start, value_end, value_shift, inciting_incident,
                      progressive_complication, crisis_question, climax_choice, resolution, objective, obstacle, stakes, urgency, pressure, emotional_core,
                      public_witnesses, evidence_object, deadline, song_trigger, song_type, song_function, reprise_of_scene_id, motifs_json, setup_payoff_json,
                      gpt_brief, notes, status)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    array_values($values)
                );
                $cardId = (int)$pdo->lastInsertId();
            }
            self::logRevision('scene_story_cards', $cardId, $before ? 'update' : 'create', $before, self::snapshotRecord('scene_story_cards', $cardId), $createdBy, 'sister-story-generations', $batchId);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return $cardId;
    }

    public static function createStoryGeneration(array $data, string $createdBy = 'web-ui'): int
    {
        $context = self::storyEngineContext();
        $project = $context['project'];
        $draft = $context['draft'];
        if (!$project || !$draft) {
            throw new RuntimeException('Story project and current draft are required.');
        }

        $sceneId = self::optionalPositiveInt($data['generation_scene_id'] ?? $data['scene_id'] ?? null);
        if ($sceneId !== null && !self::findScene($sceneId)) {
            throw new RuntimeException('Selected scene was not found.');
        }
        $type = self::storyGenerationType((string)($data['generation_type'] ?? 'scene_card'));
        $brief = trim((string)($data['brief'] ?? ''));
        if ($brief === '') {
            throw new RuntimeException('Generation brief is required.');
        }
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            $title = self::storyGenerationTypeLabel($type);
            if ($sceneId !== null) {
                $scene = self::findScene($sceneId);
                $title .= ': ' . (string)($scene['title'] ?? 'Scene');
            }
        }
        $status = self::storyGenerationStatus((string)($data['status'] ?? 'ready_for_gpt'));
        $contextMd = self::buildStoryGenerationContext((int)$project['id'], (int)$draft['id'], $sceneId, $type, $title, $brief);

        $pdo = db();
        try {
            $pdo->beginTransaction();
            execute_sql(
                'INSERT INTO story_generations (project_id, draft_id, scene_id, generation_type, title, brief, context_md, output_text, acceptance_notes, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NULL, NULL, ?, ?)',
                [(int)$project['id'], (int)$draft['id'], $sceneId, $type, $title, $brief, $contextMd, $status, $createdBy]
            );
            $id = (int)$pdo->lastInsertId();
            $batchId = self::createChangeBatch('Story generation brief', $createdBy, 'sister-story-generations', 'Created a GPT-ready story generation brief.');
            self::logRevision('story_generations', $id, 'create', null, self::snapshotRecord('story_generations', $id), $createdBy, 'sister-story-generations', $batchId);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return $id;
    }

    public static function updateStoryGeneration(int $generationId, array $data, string $createdBy = 'web-ui', ?string $forcedStatus = null): void
    {
        $existing = self::findStoryGeneration($generationId);
        if (!$existing) {
            throw new RuntimeException('Story generation was not found.');
        }
        $status = self::storyGenerationStatus($forcedStatus ?? (string)($data['status'] ?? $existing['status']));
        $outputText = trim((string)($data['output_text'] ?? $existing['output_text'] ?? ''));
        $acceptanceNotes = trim((string)($data['acceptance_notes'] ?? $existing['acceptance_notes'] ?? ''));
        $before = self::snapshotRecord('story_generations', $generationId);

        $pdo = db();
        try {
            $pdo->beginTransaction();
            execute_sql(
                'UPDATE story_generations SET output_text = ?, acceptance_notes = ?, status = ? WHERE id = ?',
                [$outputText, $acceptanceNotes, $status, $generationId]
            );
            $batchId = self::createChangeBatch('Story generation review', $createdBy, 'sister-story-generations', 'Updated a saved story generation draft.');
            self::logRevision('story_generations', $generationId, 'update', $before, self::snapshotRecord('story_generations', $generationId), $createdBy, 'sister-story-generations', $batchId);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function storyGenerations(?int $sceneId = null, int $limit = 20, bool $includeArchived = false): array
    {
        $context = self::storyEngineContext();
        $draft = $context['draft'];
        if (!$draft) {
            return [];
        }
        $where = ['sg.draft_id = ?'];
        $params = [(int)$draft['id']];
        if ($sceneId !== null && $sceneId > 0) {
            $where[] = '(sg.scene_id = ? OR sg.scene_id IS NULL)';
            $params[] = $sceneId;
        }
        if (!$includeArchived) {
            $where[] = 'sg.status <> "archived"';
        }
        return rows(
            'SELECT sg.*, s.title AS scene_title, s.slug AS scene_slug
             FROM story_generations sg
             LEFT JOIN scenes s ON s.id = sg.scene_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY FIELD(sg.status, "ready_for_gpt", "draft_received", "brief", "accepted", "rejected", "archived"), sg.updated_at DESC, sg.id DESC
             LIMIT ' . (int)$limit,
            $params
        );
    }

    public static function findStoryGeneration(int $generationId): ?array
    {
        self::ensureStoryEngineTables();
        return row(
            'SELECT sg.*, s.title AS scene_title, s.slug AS scene_slug
             FROM story_generations sg
             LEFT JOIN scenes s ON s.id = sg.scene_id
             WHERE sg.id = ?',
            [$generationId]
        );
    }

    public static function brainstormIntentTypeLabels(): array
    {
        $labels = self::BRAINSTORM_INTENT_TYPES;
        self::ensureStoryEngineTables();
        foreach (rows('SELECT DISTINCT intent_type FROM story_brainstorm_sessions WHERE intent_type IS NOT NULL AND intent_type <> "" ORDER BY intent_type') as $row) {
            $type = self::normalizeBrainstormIntentType((string)$row['intent_type']);
            if (!isset($labels[$type])) {
                $labels[$type] = ucwords(str_replace('_', ' ', $type));
            }
        }
        return $labels;
    }

    public static function storyBrainstormSessions(array $filters = [], int $limit = 30): array
    {
        $context = self::storyEngineContext();
        $draft = $context['draft'];
        if (!$draft) {
            return [];
        }
        $limit = max(1, min(100, $limit));
        $where = ['sbs.draft_id = ?'];
        $params = [(int)$draft['id']];

        $status = trim((string)($filters['status'] ?? ''));
        if ($status !== '') {
            $where[] = 'sbs.status = ?';
            $params[] = self::brainstormStatus($status);
        } elseif (empty($filters['include_archived'])) {
            $where[] = 'sbs.status <> "archived"';
        }

        $intentType = trim((string)($filters['intent_type'] ?? ''));
        if ($intentType !== '') {
            $where[] = 'sbs.intent_type = ?';
            $params[] = self::normalizeBrainstormIntentType($intentType);
        }

        $tags = trim((string)($filters['tags'] ?? ''));
        if ($tags !== '') {
            $where[] = 'sbs.tags LIKE ?';
            $params[] = '%' . $tags . '%';
        }

        $search = trim((string)($filters['search'] ?? $filters['title'] ?? ''));
        if ($search !== '') {
            $where[] = '(sbs.title LIKE ? OR sbs.tags LIKE ? OR current_version.summary LIKE ? OR current_version.organized_notes LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        return rows(
            'SELECT sbs.*, s.title AS scene_title, c.name AS character_name,
                    current_version.id AS current_version_id,
                    current_version.version_number AS current_version_number,
                    current_version.summary AS current_summary,
                    current_version.created_at AS current_version_created_at,
                    version_counts.version_count
             FROM story_brainstorm_sessions sbs
             LEFT JOIN scenes s ON s.id = sbs.scene_id
             LEFT JOIN characters c ON c.id = sbs.character_id
             LEFT JOIN (
                SELECT session_id, MAX(version_number) AS current_version_number, COUNT(*) AS version_count
                FROM story_brainstorm_versions
                GROUP BY session_id
             ) version_counts ON version_counts.session_id = sbs.id
             LEFT JOIN story_brainstorm_versions current_version
                ON current_version.session_id = sbs.id AND current_version.version_number = version_counts.current_version_number
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY FIELD(sbs.status, "active", "paused", "locked", "archived"), sbs.updated_at DESC, sbs.id DESC
             LIMIT ' . $limit,
            $params
        );
    }

    public static function findStoryBrainstormSession(int $sessionId, bool $includeVersions = false): ?array
    {
        self::ensureStoryEngineTables();
        if ($sessionId <= 0) {
            return null;
        }
        $session = row(
            'SELECT sbs.*, s.title AS scene_title, c.name AS character_name
             FROM story_brainstorm_sessions sbs
             LEFT JOIN scenes s ON s.id = sbs.scene_id
             LEFT JOIN characters c ON c.id = sbs.character_id
             WHERE sbs.id = ?',
            [$sessionId]
        );
        if (!$session) {
            return null;
        }
        $versions = self::storyBrainstormVersions($sessionId);
        $session['current_version'] = $versions[0] ?? null;
        $session['version_count'] = count($versions);
        if ($includeVersions) {
            $session['versions'] = $versions;
        }
        return $session;
    }

    public static function storyBrainstormVersions(int $sessionId): array
    {
        self::ensureStoryEngineTables();
        if ($sessionId <= 0) {
            return [];
        }
        return rows(
            'SELECT * FROM story_brainstorm_versions WHERE session_id = ? ORDER BY version_number DESC, id DESC',
            [$sessionId]
        );
    }

    public static function saveStoryBrainstormSession(array $data, string $createdBy = 'web-ui'): int
    {
        $context = self::storyEngineContext();
        $project = $context['project'];
        $draft = $context['draft'];
        if (!$project || !$draft) {
            throw new RuntimeException('Story project and current draft are required.');
        }

        $sessionId = self::optionalPositiveInt($data['session_id'] ?? $data['id'] ?? null) ?? 0;
        $existing = $sessionId > 0 ? self::findStoryBrainstormSession($sessionId, false) : null;
        if ($sessionId > 0 && !$existing) {
            throw new RuntimeException('Brainstorming session was not found.');
        }
        if ($existing && (int)$existing['draft_id'] !== (int)$draft['id']) {
            throw new RuntimeException('Brainstorming session belongs to a different story draft.');
        }

        $title = trim((string)($data['title'] ?? $existing['title'] ?? ''));
        if ($title === '') {
            throw new RuntimeException('Brainstorming title is required.');
        }
        $organizedNotes = trim((string)($data['organized_notes'] ?? $data['organizedNotes'] ?? ''));
        if ($organizedNotes === '') {
            throw new RuntimeException('Organized brainstorming notes are required.');
        }

        $sceneId = array_key_exists('scene_id', $data)
            ? self::optionalPositiveInt($data['scene_id'])
            : self::optionalPositiveInt($existing['scene_id'] ?? null);
        if ($sceneId !== null && !self::findScene($sceneId)) {
            throw new RuntimeException('Selected scene was not found.');
        }
        $characterId = array_key_exists('character_id', $data)
            ? self::optionalPositiveInt($data['character_id'])
            : self::optionalPositiveInt($existing['character_id'] ?? null);
        if ($characterId !== null && !row('SELECT id FROM characters WHERE id = ?', [$characterId])) {
            throw new RuntimeException('Selected character was not found.');
        }

        $values = [
            'project_id' => (int)$project['id'],
            'draft_id' => (int)$draft['id'],
            'scene_id' => $sceneId,
            'character_id' => $characterId,
            'title' => $title,
            'intent_type' => self::normalizeBrainstormIntentType((string)($data['intent_type'] ?? $existing['intent_type'] ?? 'general')),
            'tags' => self::nullableTrim($data['tags'] ?? $existing['tags'] ?? null),
            'status' => self::brainstormStatus((string)($data['status'] ?? $existing['status'] ?? 'active')),
            'created_by' => $createdBy,
            'source_label' => self::nullableTrim($data['source_label'] ?? 'brainstorming-session'),
        ];
        $versionValues = [
            'raw_capture' => self::nullableTrim($data['raw_capture'] ?? $data['rawCapture'] ?? null),
            'organized_notes' => $organizedNotes,
            'summary' => self::nullableTrim($data['summary'] ?? null),
            'open_questions' => self::nullableTrim($data['open_questions'] ?? $data['openQuestions'] ?? null),
            'decisions_json' => self::normalizeBrainstormDecisions($data['decisions_json'] ?? $data['decisions'] ?? null),
            'source_prompt' => self::nullableTrim($data['source_prompt'] ?? $data['sourcePrompt'] ?? null),
            'created_by' => $createdBy,
        ];

        $pdo = db();
        try {
            $pdo->beginTransaction();
            $batchId = self::createChangeBatch('Brainstorming session save', $createdBy, 'brainstorming-session', 'Saved a complete brainstorming snapshot version.');
            $before = $sessionId > 0 ? self::snapshotRecord('story_brainstorm_sessions', $sessionId) : null;
            if ($sessionId > 0) {
                execute_sql(
                    'UPDATE story_brainstorm_sessions
                     SET scene_id = ?, character_id = ?, title = ?, intent_type = ?, tags = ?, status = ?, source_label = ?
                     WHERE id = ?',
                    [$values['scene_id'], $values['character_id'], $values['title'], $values['intent_type'], $values['tags'], $values['status'], $values['source_label'], $sessionId]
                );
            } else {
                execute_sql(
                    'INSERT INTO story_brainstorm_sessions (project_id, draft_id, scene_id, character_id, title, intent_type, tags, status, created_by, source_label)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    array_values($values)
                );
                $sessionId = (int)$pdo->lastInsertId();
            }

            $nextVersion = (int)(row('SELECT COALESCE(MAX(version_number), 0) + 1 AS next_version FROM story_brainstorm_versions WHERE session_id = ?', [$sessionId])['next_version'] ?? 1);
            execute_sql(
                'INSERT INTO story_brainstorm_versions (session_id, version_number, raw_capture, organized_notes, summary, open_questions, decisions_json, source_prompt, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $sessionId,
                    $nextVersion,
                    $versionValues['raw_capture'],
                    $versionValues['organized_notes'],
                    $versionValues['summary'],
                    $versionValues['open_questions'],
                    $versionValues['decisions_json'],
                    $versionValues['source_prompt'],
                    $versionValues['created_by'],
                ]
            );
            $versionId = (int)$pdo->lastInsertId();
            self::logRevision('story_brainstorm_sessions', $sessionId, $before ? 'update' : 'create', $before, self::snapshotRecord('story_brainstorm_sessions', $sessionId), $createdBy, 'brainstorming-session', $batchId);
            self::logRevision('story_brainstorm_versions', $versionId, 'create', null, self::snapshotRecord('story_brainstorm_versions', $versionId), $createdBy, 'brainstorming-session', $batchId);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return $sessionId;
    }

    public static function archiveStoryBrainstormSession(int $sessionId, string $status = 'archived', string $createdBy = 'web-ui'): void
    {
        self::ensureStoryEngineTables();
        $session = self::findStoryBrainstormSession($sessionId, false);
        if (!$session) {
            throw new RuntimeException('Brainstorming session was not found.');
        }
        $status = self::brainstormStatus($status);
        $before = self::snapshotRecord('story_brainstorm_sessions', $sessionId);
        execute_sql('UPDATE story_brainstorm_sessions SET status = ? WHERE id = ?', [$status, $sessionId]);
        self::logRevision('story_brainstorm_sessions', $sessionId, 'update', $before, self::snapshotRecord('story_brainstorm_sessions', $sessionId), $createdBy, 'brainstorming-session');
    }

    public static function storyScenePacket(int $sceneId, string $mode = 'normal'): array
    {
        self::ensureStoryEngineTables();
        $mode = in_array($mode, ['thin', 'normal', 'deep'], true) ? $mode : 'normal';
        $context = self::storyEngineContext();
        $project = $context['project'];
        $draft = $context['draft'];
        $scene = self::findScene($sceneId);
        if (!$project || !$draft || !$scene) {
            throw new RuntimeException('Story project, draft, and scene are required.');
        }

        $order = row('SELECT * FROM scene_order_items WHERE draft_id = ? AND scene_id = ? LIMIT 1', [(int)$draft['id'], $sceneId]);
        $card = self::sceneStoryCard($sceneId);
        $characters = array_map(fn(array $character): array => [
            'id' => (int)$character['id'],
            'slug' => (string)$character['slug'],
            'name' => (string)$character['name'],
            'role' => (string)($character['role_label'] ?? ''),
            'scene_want' => compact_text((string)($character['scene_want'] ?: $character['current_want']), $mode === 'deep' ? 700 : 320),
            'tactic' => compact_text((string)($character['tactic'] ?? ''), 300),
            'leverage_notes' => compact_text((string)($character['leverage_notes'] ?? ''), 260),
            'risk_notes' => compact_text((string)($character['risk_notes'] ?: $character['current_fear']), 320),
            'current_state' => compact_text((string)($character['scene_current_state'] ?: $character['current_state']), 320),
            'voice_notes' => compact_text((string)($character['voice_notes'] ?? ''), $mode === 'deep' ? 700 : 320),
            'do_not_write' => compact_text((string)($character['do_not_write'] ?? ''), 320),
        ], self::sceneCharacters($sceneId));

        $plan = self::currentExchangePlan($sceneId);
        $exchangePlan = null;
        if ($plan) {
            $fullPlan = self::exchangePlanWithExchanges((int)$plan['id']) ?: $plan + ['exchanges' => []];
            $exchanges = is_array($fullPlan['exchanges'] ?? null) ? $fullPlan['exchanges'] : [];
            $exchangePlan = [
                'id' => (int)$fullPlan['id'],
                'label' => (string)$fullPlan['label'],
                'parent_scene_recipe_id' => $fullPlan['parent_scene_recipe_id'] !== null ? (int)$fullPlan['parent_scene_recipe_id'] : null,
                'parent_scene_recipe_title' => $fullPlan['parent_scene_recipe_title'] ?? null,
                'status' => (string)$fullPlan['status'],
                'notes' => compact_text((string)($fullPlan['notes'] ?? ''), 450),
                'exchanges' => array_map(fn(array $exchange): array => [
                    'id' => (int)$exchange['id'],
                    'order' => (int)$exchange['exchange_order'],
                    'label' => (string)$exchange['label'],
                    'target_line_count' => $exchange['target_line_count'] !== null ? (int)$exchange['target_line_count'] : null,
                    'summary' => compact_text((string)($exchange['summary'] ?? ''), 260),
                    'local_pressure' => compact_text((string)($exchange['local_pressure'] ?? ''), 320),
                    'entry_state' => compact_text((string)($exchange['entry_state'] ?? ''), 220),
                    'exit_state' => compact_text((string)($exchange['exit_state'] ?? ''), 220),
                    'required_pivot' => compact_text((string)($exchange['required_pivot'] ?? ''), 260),
                    'status' => (string)$exchange['status'],
                ], $exchanges),
            ];
        }

        $continuityLimit = $mode === 'deep' ? 18 : 8;
        $generations = array_map(fn(array $generation): array => [
            'id' => (int)$generation['id'],
            'type' => (string)$generation['generation_type'],
            'title' => (string)$generation['title'],
            'status' => (string)$generation['status'],
            'brief' => compact_text((string)$generation['brief'], 350),
            'output_text' => $mode === 'deep' ? compact_text((string)($generation['output_text'] ?? ''), 700) : '',
            'updated_at' => (string)$generation['updated_at'],
        ], self::storyGenerations($sceneId, $mode === 'deep' ? 10 : 5));

        return [
            'packet_type' => 'story_scene_packet',
            'mode' => $mode,
            'project' => [
                'id' => (int)$project['id'],
                'slug' => (string)$project['slug'],
                'title' => (string)$project['title'],
                'format' => (string)$project['format'],
            ],
            'draft' => [
                'id' => (int)$draft['id'],
                'slug' => (string)$draft['slug'],
                'title' => (string)$draft['title'],
            ],
            'scene' => [
                'id' => (int)$scene['id'],
                'slug' => (string)$scene['slug'],
                'title' => (string)$scene['title'],
                'act_number' => $scene['act_number'] !== null ? (int)$scene['act_number'] : null,
                'scene_number' => $scene['scene_number'],
                'location' => $scene['location'],
                'summary' => compact_text((string)($scene['summary'] ?? ''), $mode === 'deep' ? 1200 : 500),
                'pressure' => compact_text((string)($scene['pressure'] ?? ''), 600),
                'song_trigger' => compact_text((string)($scene['song_trigger'] ?? ''), 500),
                'status' => (string)$scene['status'],
            ],
            'order' => $order ? [
                'id' => (int)$order['id'],
                'act_number' => (int)$order['act_number'],
                'section_label' => $order['section_label'],
                'order_key' => (string)$order['order_key'],
                'display_scene_number' => $order['display_scene_number'],
                'status' => (string)$order['status'],
            ] : null,
            'story_card' => $card ? self::storyCardPacket($card, $mode) : null,
            'characters' => $characters,
            'exchange_plan' => $exchangePlan,
            'continuity' => [
                'canon' => array_map(fn(array $item): array => self::canonPacket($item, $mode === 'deep' ? 1000 : 600), self::canonItems($sceneId, array_column($characters, 'name'), $continuityLimit)),
                'context_items' => array_map(fn(array $item): array => self::contextItemPacket($item, $mode === 'deep' ? 1000 : 600), self::contextItems($sceneId, null, $continuityLimit)),
            ],
            'generation_history' => $generations,
            'action_policy_hint' => 'Use this packet to discuss, plan, revise, or propose scene-card changes. Save with story.scene_card.save only after explicit user approval.',
        ];
    }

    public static function storyContinuityPacket(?int $sceneId = null, string $mode = 'normal'): array
    {
        self::ensureStoryEngineTables();
        $mode = in_array($mode, ['thin', 'normal', 'deep'], true) ? $mode : 'normal';
        $outline = array_map(fn(array $item): array => [
            'scene_id' => (int)$item['scene_id'],
            'title' => (string)$item['title'],
            'act_number' => (int)$item['act_number'],
            'display_scene_number' => $item['display_scene_number'],
            'scene_type' => $item['scene_type'],
            'structural_beat' => $item['structural_beat'],
            'purpose' => compact_text((string)($item['scene_purpose'] ?: $item['summary']), 220),
            'dramatic_question' => compact_text((string)($item['dramatic_question'] ?? ''), 180),
            'value_shift' => (string)($item['value_shift'] ?? ''),
            'song_type' => $item['song_type'],
            'status' => (string)($item['card_status'] ?: $item['scene_status']),
        ], self::storyOutline());

        $targetScene = $sceneId && self::findScene($sceneId) ? self::storyScenePacket($sceneId, $mode === 'thin' ? 'normal' : $mode) : null;
        $canonLimit = $mode === 'deep' ? 80 : 35;
        $contextLimit = $mode === 'deep' ? 80 : 35;

        return [
            'packet_type' => 'story_continuity_packet',
            'mode' => $mode,
            'target_scene_id' => $sceneId,
            'outline' => $outline,
            'target_scene_packet' => $targetScene,
            'canon_items' => array_map(
                fn(array $item): array => self::canonPacket($item, $mode === 'deep' ? 1200 : 700),
                rows(
                    'SELECT id, entity_type, entity_id, entity_name, item_key, item_value, status, scene_id, priority, updated_at
                     FROM canon_items
                     WHERE status IN ("active","locked","scene_specific","arc_future","experimental","contradiction")
                     ORDER BY FIELD(status,"locked","active","scene_specific","arc_future","experimental","contradiction"), priority ASC, updated_at DESC
                     LIMIT ' . (int)$canonLimit
                )
            ),
            'context_items' => array_map(
                fn(array $item): array => self::contextItemPacket($item, $mode === 'deep' ? 1200 : 700),
                rows(
                    'SELECT id, item_type, title, body, status, tags, scene_id, character_id, updated_at
                     FROM context_items
                     WHERE status IN ("active","locked","scene_specific","arc_future","experimental","contradiction")
                     ORDER BY FIELD(status,"locked","active","scene_specific","arc_future","experimental","contradiction"), updated_at DESC
                     LIMIT ' . (int)$contextLimit
                )
            ),
            'action_policy_hint' => 'Use this for continuity, setup/payoff, contradiction, character-arc, and song-function review. Save new facts with canon.item.save or context.text_blob.save only after explicit status approval.',
        ];
    }

    public static function moveStoryScene(int $sceneId, ?int $beforeSceneId, ?int $afterSceneId, ?int $actNumber = null, ?string $sectionLabel = null, string $status = '', string $createdBy = 'web-ui'): array
    {
        self::ensureStoryEngineTables();
        $context = self::storyEngineContext();
        $draft = $context['draft'];
        if (!$draft || $sceneId <= 0 || !self::findScene($sceneId)) {
            throw new RuntimeException('Current draft and scene are required.');
        }
        if ($beforeSceneId !== null && !self::findScene($beforeSceneId)) {
            throw new RuntimeException('before_scene_id was not found.');
        }
        if ($afterSceneId !== null && !self::findScene($afterSceneId)) {
            throw new RuntimeException('after_scene_id was not found.');
        }

        $draftId = (int)$draft['id'];
        $current = row('SELECT * FROM scene_order_items WHERE draft_id = ? AND scene_id = ? LIMIT 1', [$draftId, $sceneId]);
        if (!$current) {
            self::ensureDefaultStoryEngineRows();
            $current = row('SELECT * FROM scene_order_items WHERE draft_id = ? AND scene_id = ? LIMIT 1', [$draftId, $sceneId]);
        }
        if (!$current) {
            throw new RuntimeException('Scene order item was not found.');
        }

        $referenceSceneId = $beforeSceneId ?? $afterSceneId;
        if ($referenceSceneId !== null && $referenceSceneId === $sceneId) {
            throw new RuntimeException('A scene cannot be moved before or after itself.');
        }
        $reference = $referenceSceneId !== null
            ? row('SELECT * FROM scene_order_items WHERE draft_id = ? AND scene_id = ? LIMIT 1', [$draftId, $referenceSceneId])
            : null;
        if ($referenceSceneId !== null && !$reference) {
            throw new RuntimeException('Reference scene is not in the current story draft.');
        }
        $newActNumber = $reference ? (int)$reference['act_number'] : ($actNumber !== null && $actNumber > 0 ? $actNumber : (int)$current['act_number']);
        $newSectionLabel = $sectionLabel !== null && trim($sectionLabel) !== '' ? trim($sectionLabel) : (string)($reference['section_label'] ?? $current['section_label'] ?? ('Act ' . $newActNumber));
        $newStatus = $status !== '' ? self::storyOrderStatus($status) : (string)$current['status'];
        $newIsActive = $newStatus === 'cut' ? 0 : 1;

        $siblings = rows(
            'SELECT id, scene_id, order_key
             FROM scene_order_items
             WHERE draft_id = ? AND act_number = ? AND is_active = 1 AND scene_id <> ?
             ORDER BY order_key ASC, id ASC',
            [$draftId, $newActNumber, $sceneId]
        );
        $insertIndex = count($siblings);
        if ($beforeSceneId !== null) {
            foreach ($siblings as $index => $sibling) {
                if ((int)$sibling['scene_id'] === $beforeSceneId) {
                    $insertIndex = $index;
                    break;
                }
            }
        } elseif ($afterSceneId !== null) {
            foreach ($siblings as $index => $sibling) {
                if ((int)$sibling['scene_id'] === $afterSceneId) {
                    $insertIndex = $index + 1;
                    break;
                }
            }
        }

        $previousKey = $insertIndex > 0 ? (string)$siblings[$insertIndex - 1]['order_key'] : null;
        $nextKey = $insertIndex < count($siblings) ? (string)$siblings[$insertIndex]['order_key'] : null;
        $keyPlan = self::storyOrderKeyBetween($previousKey, $nextKey, $insertIndex + 1);
        $newOrderKey = (string)$keyPlan['key'];

        $pdo = db();
        try {
            $pdo->beginTransaction();
            $batchId = self::createChangeBatch('Story scene move', $createdBy, 'gpt-v2-story', 'Moved a scene in the story draft order.');
            $affectedIds = [(int)$current['id']];
            if (!empty($keyPlan['rebalance'])) {
                array_splice($siblings, $insertIndex, 0, [[
                    'id' => (int)$current['id'],
                    'scene_id' => $sceneId,
                    'order_key' => (string)$current['order_key'],
                ]]);
                $affectedIds = array_values(array_unique(array_map(fn(array $sibling): int => (int)$sibling['id'], $siblings)));
            }

            $beforeById = [];
            foreach ($affectedIds as $affectedId) {
                $beforeById[$affectedId] = self::snapshotRecord('scene_order_items', $affectedId);
            }

            if (!empty($keyPlan['rebalance'])) {
                $orderStmt = $pdo->prepare('UPDATE scene_order_items SET order_key = ? WHERE id = ?');
                $moveStmt = $pdo->prepare('UPDATE scene_order_items SET act_number = ?, section_label = ?, order_key = ?, status = ?, is_active = ? WHERE id = ?');
                foreach ($siblings as $index => $sibling) {
                    $nextOrderKey = self::storyOrderKey($index + 1);
                    if ((int)$sibling['id'] === (int)$current['id']) {
                        $moveStmt->execute([$newActNumber, $newSectionLabel, $nextOrderKey, $newStatus, $newIsActive, (int)$sibling['id']]);
                    } else {
                        $orderStmt->execute([$nextOrderKey, (int)$sibling['id']]);
                    }
                }
            } else {
                $stmt = $pdo->prepare('UPDATE scene_order_items SET act_number = ?, section_label = ?, order_key = ?, status = ?, is_active = ? WHERE id = ?');
                $stmt->execute([$newActNumber, $newSectionLabel, $newOrderKey, $newStatus, $newIsActive, (int)$current['id']]);
            }

            foreach ($affectedIds as $affectedId) {
                $after = self::snapshotRecord('scene_order_items', $affectedId);
                if ($beforeById[$affectedId] && $after && $beforeById[$affectedId] != $after) {
                    self::logRevision('scene_order_items', $affectedId, 'update', $beforeById[$affectedId], $after, $createdBy, 'gpt-v2-story-move', $batchId, 'Scene order changed in current story draft.');
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return [
            'scene_id' => $sceneId,
            'act_number' => $newActNumber,
            'section_label' => $newSectionLabel,
            'status' => $newStatus,
            'is_active' => (bool)$newIsActive,
            'outline' => self::storyOutline(),
        ];
    }

    private static function ensureDefaultStoryEngineRows(): array
    {
        $project = row('SELECT * FROM story_projects WHERE status = "active" ORDER BY id ASC LIMIT 1');
        if (!$project) {
            $title = setting('site_name', 'NBB Dialogue Studio') ?: 'NBB Dialogue Studio';
            $slug = slugify($title);
            execute_sql(
                'INSERT INTO story_projects (slug, title, format, status) VALUES (?, ?, "musical", "active")',
                [$slug, $title]
            );
            $project = row('SELECT * FROM story_projects WHERE id = ?', [(int)db()->lastInsertId()]);
        }
        if (!$project) {
            throw new RuntimeException('Could not create the default story project.');
        }

        $projectId = (int)$project['id'];
        $draft = row(
            'SELECT * FROM story_drafts WHERE project_id = ? AND is_current = 1 AND status = "active" ORDER BY id DESC LIMIT 1',
            [$projectId]
        );
        if (!$draft) {
            execute_sql(
                'INSERT INTO story_drafts (project_id, slug, title, description, draft_kind, is_current, status) VALUES (?, "current", "Current Draft", ?, "main", 1, "active")',
                [$projectId, 'Default working draft created for the sister-site story generation workflow.']
            );
            $draftId = (int)db()->lastInsertId();
            execute_sql('UPDATE story_drafts SET is_current = 0 WHERE project_id = ? AND id <> ?', [$projectId, $draftId]);
            execute_sql('UPDATE story_projects SET default_draft_id = ? WHERE id = ?', [$draftId, $projectId]);
            $draft = row('SELECT * FROM story_drafts WHERE id = ?', [$draftId]);
        } elseif ((int)($project['default_draft_id'] ?? 0) !== (int)$draft['id']) {
            execute_sql('UPDATE story_projects SET default_draft_id = ? WHERE id = ?', [(int)$draft['id'], $projectId]);
        }
        if (!$draft) {
            throw new RuntimeException('Could not create the current story draft.');
        }

        $position = 1;
        foreach (self::getAllScenes() as $scene) {
            $sceneId = (int)$scene['id'];
            if (!row('SELECT id FROM scene_order_items WHERE draft_id = ? AND scene_id = ? LIMIT 1', [(int)$draft['id'], $sceneId])) {
                $actNumber = (int)($scene['act_number'] ?? 0);
                if ($actNumber <= 0) {
                    $actNumber = 1;
                }
                execute_sql(
                    'INSERT INTO scene_order_items (project_id, draft_id, scene_id, act_number, section_label, order_key, display_scene_number, is_active, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)',
                    [
                        $projectId,
                        (int)$draft['id'],
                        $sceneId,
                        $actNumber,
                        'Act ' . $actNumber,
                        self::storyOrderKey($position),
                        $scene['scene_number'] !== null ? (string)$scene['scene_number'] : (string)$position,
                        self::storyOrderStatus((string)$scene['status']),
                    ]
                );
            }
            if (!row('SELECT id FROM scene_story_cards WHERE draft_id = ? AND scene_id = ? LIMIT 1', [(int)$draft['id'], $sceneId])) {
                $seedData = [
                    'scene_type' => trim((string)($scene['song_trigger'] ?? '')) !== '' ? 'book_to_song' : 'book',
                    'scene_purpose' => $scene['summary'] ?? '',
                    'pressure' => $scene['pressure'] ?? '',
                    'emotional_core' => $scene['emotional_core'] ?? '',
                    'public_witnesses' => $scene['public_witnesses'] ?? '',
                    'evidence_object' => $scene['evidence_object'] ?? '',
                    'deadline' => $scene['deadline'] ?? '',
                    'exit_state' => $scene['exit_state'] ?? '',
                    'song_trigger' => $scene['song_trigger'] ?? '',
                    'status' => self::storyCardStatusFromScene((string)$scene['status']),
                ];
                $values = self::sceneStoryCardValues($projectId, (int)$draft['id'], $sceneId, $seedData, null);
                execute_sql(
                    'INSERT INTO scene_story_cards
                     (project_id, draft_id, scene_id, card_version, is_current, scene_type, structural_beat, scene_purpose, pov_character_id, focus_character_id,
                      opposing_force, dramatic_question, thematic_question, entry_state, exit_state, value_start, value_end, value_shift, inciting_incident,
                      progressive_complication, crisis_question, climax_choice, resolution, objective, obstacle, stakes, urgency, pressure, emotional_core,
                      public_witnesses, evidence_object, deadline, song_trigger, song_type, song_function, reprise_of_scene_id, motifs_json, setup_payoff_json,
                      gpt_brief, notes, status)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    array_values($values)
                );
            }
            $position++;
        }

        return ['project' => $project, 'draft' => $draft];
    }

    private static function sceneStoryCardValues(int $projectId, int $draftId, int $sceneId, array $data, ?array $existing): array
    {
        return [
            'project_id' => $projectId,
            'draft_id' => $draftId,
            'scene_id' => $sceneId,
            'card_version' => max(1, (int)($existing['card_version'] ?? 0) + 1),
            'is_current' => 1,
            'scene_type' => self::storySceneType((string)($data['scene_type'] ?? $existing['scene_type'] ?? 'book')),
            'structural_beat' => self::nullableTrim($data['structural_beat'] ?? $existing['structural_beat'] ?? null),
            'scene_purpose' => self::nullableTrim($data['scene_purpose'] ?? $existing['scene_purpose'] ?? null),
            'pov_character_id' => self::optionalPositiveInt($data['pov_character_id'] ?? $existing['pov_character_id'] ?? null),
            'focus_character_id' => self::optionalPositiveInt($data['focus_character_id'] ?? $existing['focus_character_id'] ?? null),
            'opposing_force' => self::nullableTrim($data['opposing_force'] ?? $existing['opposing_force'] ?? null),
            'dramatic_question' => self::nullableTrim($data['dramatic_question'] ?? $existing['dramatic_question'] ?? null),
            'thematic_question' => self::nullableTrim($data['thematic_question'] ?? $existing['thematic_question'] ?? null),
            'entry_state' => self::nullableTrim($data['entry_state'] ?? $existing['entry_state'] ?? null),
            'exit_state' => self::nullableTrim($data['exit_state'] ?? $existing['exit_state'] ?? null),
            'value_start' => self::nullableTrim($data['value_start'] ?? $existing['value_start'] ?? null),
            'value_end' => self::nullableTrim($data['value_end'] ?? $existing['value_end'] ?? null),
            'value_shift' => self::nullableTrim($data['value_shift'] ?? $existing['value_shift'] ?? null),
            'inciting_incident' => self::nullableTrim($data['inciting_incident'] ?? $existing['inciting_incident'] ?? null),
            'progressive_complication' => self::nullableTrim($data['progressive_complication'] ?? $existing['progressive_complication'] ?? null),
            'crisis_question' => self::nullableTrim($data['crisis_question'] ?? $existing['crisis_question'] ?? null),
            'climax_choice' => self::nullableTrim($data['climax_choice'] ?? $existing['climax_choice'] ?? null),
            'resolution' => self::nullableTrim($data['resolution'] ?? $existing['resolution'] ?? null),
            'objective' => self::nullableTrim($data['objective'] ?? $existing['objective'] ?? null),
            'obstacle' => self::nullableTrim($data['obstacle'] ?? $existing['obstacle'] ?? null),
            'stakes' => self::nullableTrim($data['stakes'] ?? $existing['stakes'] ?? null),
            'urgency' => self::nullableTrim($data['urgency'] ?? $existing['urgency'] ?? null),
            'pressure' => self::nullableTrim($data['pressure'] ?? $existing['pressure'] ?? null),
            'emotional_core' => self::nullableTrim($data['emotional_core'] ?? $existing['emotional_core'] ?? null),
            'public_witnesses' => self::nullableTrim($data['public_witnesses'] ?? $existing['public_witnesses'] ?? null),
            'evidence_object' => self::nullableTrim($data['evidence_object'] ?? $existing['evidence_object'] ?? null),
            'deadline' => self::nullableTrim($data['deadline'] ?? $existing['deadline'] ?? null),
            'song_trigger' => self::nullableTrim($data['song_trigger'] ?? $existing['song_trigger'] ?? null),
            'song_type' => self::nullableTrim($data['song_type'] ?? $existing['song_type'] ?? null),
            'song_function' => self::nullableTrim($data['song_function'] ?? $existing['song_function'] ?? null),
            'reprise_of_scene_id' => self::optionalPositiveInt($data['reprise_of_scene_id'] ?? $existing['reprise_of_scene_id'] ?? null),
            'motifs_json' => self::jsonField($data['motifs_json'] ?? $existing['motifs_json'] ?? null),
            'setup_payoff_json' => self::jsonField($data['setup_payoff_json'] ?? $existing['setup_payoff_json'] ?? null),
            'gpt_brief' => self::nullableTrim($data['gpt_brief'] ?? $existing['gpt_brief'] ?? null),
            'notes' => self::nullableTrim($data['notes'] ?? $existing['notes'] ?? null),
            'status' => self::storyCardStatus((string)($data['status'] ?? $existing['status'] ?? 'planned')),
        ];
    }

    private static function storyCardPacket(array $card, string $mode = 'normal'): array
    {
        $limit = $mode === 'deep' ? 1000 : 450;
        return [
            'id' => (int)$card['id'],
            'scene_id' => (int)$card['scene_id'],
            'card_version' => (int)$card['card_version'],
            'scene_type' => (string)$card['scene_type'],
            'structural_beat' => $card['structural_beat'],
            'scene_purpose' => compact_text((string)($card['scene_purpose'] ?? ''), $limit),
            'opposing_force' => compact_text((string)($card['opposing_force'] ?? ''), 450),
            'dramatic_question' => compact_text((string)($card['dramatic_question'] ?? ''), 450),
            'thematic_question' => compact_text((string)($card['thematic_question'] ?? ''), 450),
            'entry_state' => compact_text((string)($card['entry_state'] ?? ''), 380),
            'exit_state' => compact_text((string)($card['exit_state'] ?? ''), 380),
            'value_start' => $card['value_start'],
            'value_end' => $card['value_end'],
            'value_shift' => $card['value_shift'],
            'inciting_incident' => compact_text((string)($card['inciting_incident'] ?? ''), 450),
            'progressive_complication' => compact_text((string)($card['progressive_complication'] ?? ''), 450),
            'crisis_question' => compact_text((string)($card['crisis_question'] ?? ''), 450),
            'climax_choice' => compact_text((string)($card['climax_choice'] ?? ''), 450),
            'resolution' => compact_text((string)($card['resolution'] ?? ''), 450),
            'objective' => compact_text((string)($card['objective'] ?? ''), 450),
            'obstacle' => compact_text((string)($card['obstacle'] ?? ''), 450),
            'stakes' => compact_text((string)($card['stakes'] ?? ''), 450),
            'urgency' => compact_text((string)($card['urgency'] ?? ''), 300),
            'pressure' => compact_text((string)($card['pressure'] ?? ''), $limit),
            'emotional_core' => compact_text((string)($card['emotional_core'] ?? ''), 450),
            'public_witnesses' => compact_text((string)($card['public_witnesses'] ?? ''), 350),
            'evidence_object' => $card['evidence_object'],
            'deadline' => $card['deadline'],
            'song_trigger' => compact_text((string)($card['song_trigger'] ?? ''), 450),
            'song_type' => $card['song_type'],
            'song_function' => compact_text((string)($card['song_function'] ?? ''), 450),
            'motifs' => json_decode((string)($card['motifs_json'] ?? ''), true) ?: [],
            'setup_payoff' => json_decode((string)($card['setup_payoff_json'] ?? ''), true) ?: [],
            'gpt_brief' => compact_text((string)($card['gpt_brief'] ?? ''), $limit),
            'notes' => compact_text((string)($card['notes'] ?? ''), $mode === 'deep' ? 900 : 450),
            'status' => (string)$card['status'],
        ];
    }

    private static function canonPacket(array $item, int $limit): array
    {
        return [
            'id' => (int)$item['id'],
            'entity_type' => (string)$item['entity_type'],
            'entity_id' => isset($item['entity_id']) && $item['entity_id'] !== null ? (int)$item['entity_id'] : null,
            'entity_name' => (string)($item['entity_name'] ?? ''),
            'key' => (string)($item['item_key'] ?? ''),
            'value' => compact_text((string)($item['item_value'] ?? ''), $limit),
            'status' => (string)$item['status'],
            'scene_id' => isset($item['scene_id']) && $item['scene_id'] !== null ? (int)$item['scene_id'] : null,
            'priority' => isset($item['priority']) ? (int)$item['priority'] : null,
            'updated_at' => (string)($item['updated_at'] ?? ''),
        ];
    }

    private static function contextItemPacket(array $item, int $limit): array
    {
        return [
            'id' => (int)$item['id'],
            'type' => (string)($item['item_type'] ?? ''),
            'title' => (string)($item['title'] ?? ''),
            'body' => compact_text((string)($item['body'] ?? ''), $limit),
            'status' => (string)$item['status'],
            'tags' => (string)($item['tags'] ?? ''),
            'scene_id' => isset($item['scene_id']) && $item['scene_id'] !== null ? (int)$item['scene_id'] : null,
            'character_id' => isset($item['character_id']) && $item['character_id'] !== null ? (int)$item['character_id'] : null,
            'updated_at' => (string)($item['updated_at'] ?? ''),
        ];
    }

    private static function buildStoryGenerationContext(int $projectId, int $draftId, ?int $sceneId, string $type, string $title, string $brief): string
    {
        $project = row('SELECT * FROM story_projects WHERE id = ?', [$projectId]);
        $draft = row('SELECT * FROM story_drafts WHERE id = ?', [$draftId]);
        $lines = [
            '# Story generation request',
            '',
            '- Project: ' . (string)($project['title'] ?? 'Story project'),
            '- Draft: ' . (string)($draft['title'] ?? 'Current draft'),
            '- Request type: ' . self::storyGenerationTypeLabel($type),
            '- Request title: ' . $title,
            '',
            '## Writer brief',
            compact_text($brief, 1800),
        ];

        $outline = self::storyOutline();
        if ($outline) {
            $lines[] = '';
            $lines[] = '## Current outline';
            foreach (array_slice($outline, 0, 30) as $item) {
                $label = 'Act ' . (string)$item['act_number'] . ', ' . (string)($item['display_scene_number'] ?: $item['scene_number'] ?: $item['id']);
                $summary = compact_text((string)($item['scene_purpose'] ?: $item['summary'] ?: $item['pressure']), 180);
                $lines[] = '- ' . $label . ': ' . (string)$item['title'] . ($summary !== '' ? ' - ' . $summary : '');
            }
        }

        if ($sceneId !== null) {
            $scene = self::findScene($sceneId);
            $card = self::sceneStoryCard($sceneId);
            $lines[] = '';
            $lines[] = '## Target scene';
            if ($scene) {
                self::appendMarkdownField($lines, 'Scene', (string)$scene['title'] . ' (' . (string)$scene['slug'] . ')');
                self::appendMarkdownField($lines, 'Location', $scene['location'] ?? null);
                self::appendMarkdownField($lines, 'Legacy summary', $scene['summary'] ?? null);
                self::appendMarkdownField($lines, 'Legacy pressure', $scene['pressure'] ?? null);
                self::appendMarkdownField($lines, 'Legacy song trigger', $scene['song_trigger'] ?? null);
            }
            if ($card) {
                $lines[] = '';
                $lines[] = '## Scene story card';
                foreach ([
                    'Scene type' => 'scene_type',
                    'Structural beat' => 'structural_beat',
                    'Purpose' => 'scene_purpose',
                    'Dramatic question' => 'dramatic_question',
                    'Thematic question' => 'thematic_question',
                    'Opposing force' => 'opposing_force',
                    'Objective' => 'objective',
                    'Obstacle' => 'obstacle',
                    'Stakes' => 'stakes',
                    'Urgency' => 'urgency',
                    'Entry state' => 'entry_state',
                    'Exit state' => 'exit_state',
                    'Value shift' => 'value_shift',
                    'Inciting incident' => 'inciting_incident',
                    'Progressive complication' => 'progressive_complication',
                    'Crisis question' => 'crisis_question',
                    'Climax choice' => 'climax_choice',
                    'Resolution' => 'resolution',
                    'Song type' => 'song_type',
                    'Song function' => 'song_function',
                    'GPT brief' => 'gpt_brief',
                ] as $label => $key) {
                    self::appendMarkdownField($lines, $label, $card[$key] ?? null);
                }
            }

            $characters = self::sceneCharacters($sceneId);
            if ($characters) {
                $lines[] = '';
                $lines[] = '## Characters in scene';
                foreach ($characters as $character) {
                    $parts = array_filter([
                        (string)$character['name'],
                        $character['role_label'] ? 'role: ' . (string)$character['role_label'] : '',
                        $character['scene_want'] ? 'want: ' . compact_text((string)$character['scene_want'], 180) : '',
                        $character['tactic'] ? 'tactic: ' . compact_text((string)$character['tactic'], 180) : '',
                        $character['scene_current_state'] ? 'state: ' . compact_text((string)$character['scene_current_state'], 180) : '',
                    ]);
                    $lines[] = '- ' . implode('; ', $parts);
                }
            }

            $dialogue = self::latestDialogueLines($sceneId, 12);
            if ($dialogue) {
                $lines[] = '';
                $lines[] = '## Current dialogue sample';
                foreach ($dialogue['lines'] as $line) {
                    $locked = !empty($line['is_locked']) ? ' [locked]' : '';
                    $lines[] = '- ' . (string)$line['speaker'] . $locked . ': ' . compact_text((string)$line['body'], 220);
                }
            }
        }

        $lines[] = '';
        $lines[] = '## Response contract';
        $lines[] = '- Generate in chat first. Do not claim anything is saved.';
        $lines[] = '- Preserve locked facts and locked lines.';
        $lines[] = '- Return clear sections for story effect, scene/card changes, character impact, song impact, continuity risks, and a compact draft or patch.';
        $lines[] = '- If the request needs a database save, propose exact fields for the writer to review.';

        return implode("\n", $lines);
    }

    private static function appendMarkdownField(array &$lines, string $label, ?string $value): void
    {
        $value = compact_text($value, 700);
        if ($value !== '') {
            $lines[] = '- ' . $label . ': ' . $value;
        }
    }

    private static function storyOrderKey(int $position): string
    {
        return str_pad((string)($position * 1000), 8, '0', STR_PAD_LEFT);
    }

    private static function storyOrderKeyBetween(?string $previousKey, ?string $nextKey, int $fallbackPosition): array
    {
        $previous = $previousKey !== null && is_numeric($previousKey) ? (int)$previousKey : null;
        $next = $nextKey !== null && is_numeric($nextKey) ? (int)$nextKey : null;

        if ($previous === null && $next === null) {
            return ['key' => self::storyOrderKey($fallbackPosition), 'rebalance' => false];
        }
        if ($previous === null && $next !== null) {
            if ($next > 1) {
                return ['key' => str_pad((string)max(1, intdiv($next, 2)), 8, '0', STR_PAD_LEFT), 'rebalance' => false];
            }
            return ['key' => self::storyOrderKey($fallbackPosition), 'rebalance' => true];
        }
        if ($previous !== null && $next === null) {
            return ['key' => str_pad((string)($previous + 1000), 8, '0', STR_PAD_LEFT), 'rebalance' => false];
        }
        if ($previous !== null && $next !== null && $next - $previous > 1) {
            return ['key' => str_pad((string)($previous + intdiv($next - $previous, 2)), 8, '0', STR_PAD_LEFT), 'rebalance' => false];
        }

        return ['key' => self::storyOrderKey($fallbackPosition), 'rebalance' => true];
    }

    private static function storyOrderStatus(string $status): string
    {
        return match ($status) {
            'planned' => 'planned',
            'drafting' => 'drafting',
            'locked' => 'locked',
            'cut' => 'cut',
            'deprecated' => 'cut',
            'active' => 'drafting',
            default => 'planned',
        };
    }

    private static function storyCardStatusFromScene(string $status): string
    {
        return match ($status) {
            'locked' => 'locked',
            'deprecated' => 'cut',
            'experimental' => 'seed',
            default => 'planned',
        };
    }

    private static function storySceneType(string $type): string
    {
        $allowed = ['book', 'song', 'book_to_song', 'song_to_book', 'transition', 'reprise', 'finale'];
        return in_array($type, $allowed, true) ? $type : 'book';
    }

    private static function storyCardStatus(string $status): string
    {
        return match ($status) {
            'seed', 'planned', 'drafting', 'review', 'locked', 'cut' => $status,
            'active' => 'drafting',
            'deprecated' => 'cut',
            default => 'planned',
        };
    }

    private static function storyGenerationType(string $type): string
    {
        $allowed = ['outline', 'scene_card', 'exchange_plan', 'dialogue_pass', 'song_moment', 'rewrite', 'continuity_review', 'character_arc'];
        return in_array($type, $allowed, true) ? $type : 'scene_card';
    }

    private static function storyGenerationTypeLabel(string $type): string
    {
        return [
            'outline' => 'Outline generation',
            'scene_card' => 'Scene card generation',
            'exchange_plan' => 'Exchange plan generation',
            'dialogue_pass' => 'Dialogue pass',
            'song_moment' => 'Song moment',
            'rewrite' => 'Rewrite',
            'continuity_review' => 'Continuity review',
            'character_arc' => 'Character arc',
        ][$type] ?? 'Story generation';
    }

    private static function storyGenerationStatus(string $status): string
    {
        $allowed = ['brief', 'ready_for_gpt', 'draft_received', 'accepted', 'rejected', 'archived'];
        return in_array($status, $allowed, true) ? $status : 'ready_for_gpt';
    }

    private static function normalizeBrainstormIntentType(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';
        $value = trim($value, '_');
        if ($value === '') {
            return 'general';
        }
        return substr($value, 0, 80);
    }

    private static function brainstormStatus(string $status): string
    {
        $status = strtolower(trim($status));
        return in_array($status, self::BRAINSTORM_STATUSES, true) ? $status : 'active';
    }

    private static function normalizeBrainstormDecisions(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_array($value)) {
            return self::canonicalJson($value);
        }
        $text = trim((string)$value);
        if ($text === '') {
            return null;
        }
        $decoded = json_decode($text, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return self::canonicalJson($decoded);
        }
        return self::canonicalJson([$text]);
    }

    private static function nullableTrim(mixed $value): ?string
    {
        $text = trim((string)$value);
        return $text !== '' ? $text : null;
    }

    private static function optionalPositiveInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $int = (int)$value;
        return $int > 0 ? $int : null;
    }

    private static function seedDefaultExchangeRecipeTemplates(): void
    {
        $templates = [
            [
                1,
                'comedy__flirtatious_comment_literal_misread',
                'Flirtatious Comment → Literal Misread → Awkward Clarification',
                '[COMEDY] Flirtatious Comment → Literal Misread → Awkward Clarification → Honest Permission',
                'comedy',
                '[COMEDY]',
                'low',
                ['[COMEDY] awkward flirting', '[COMEDY] accidental honesty', '[COMEDY] consent check'],
                'Comic sexual tension, double meanings, awkward flirting, accidental honesty.',
                [
                    'A makes a flirtatious or suggestive comment.',
                    'B misreads it too literally, too innocently, or too intensely.',
                    'A clarifies, but the clarification makes the wording more awkward.',
                    'B reveals they were not offended, only surprised or amused.',
                    'Both recalibrate with a joke, invitation, or boundary.',
                ],
                'The misunderstanding becomes permission to be more honest or more playful.',
                ['[COMEDY] misunderstanding', '[COMEDY] bad wording', '[COMEDY] desire translated badly'],
                '[COMEDY] tease',
                '[COMEDY] misreads',
                'Must keep consent and character dignity clear; do not let awkwardness become shame.',
            ],
            [
                2,
                'comedy__smooth_intent_practical_interruption',
                'Smooth Intent → Practical Interruption → Awkward Logistics',
                '[COMEDY] Smooth Intent → Practical Interruption → Awkward Logistics → Intimacy Survives',
                'comedy',
                '[COMEDY]',
                'low',
                ['[COMEDY] awkward logistics', '[COMEDY] flirtation', '[COMEDY] consent check'],
                'Sex-positive comedy where practical details interrupt erotic confidence.',
                [
                    'A tries to create a smooth, sexy, or romantic moment.',
                    'B interrupts with a practical question or logistical concern.',
                    'A tries to stay sexy while answering something deeply unsexy.',
                    'The practical detail exposes insecurity, over-planning, or competence.',
                    'The moment becomes funnier but not ruined.',
                ],
                'Practicality interrupts erotic performance without killing consent, warmth, or desire.',
                ['[COMEDY] practical interruption', '[COMEDY] bad timing', '[COMEDY] competence as intimacy'],
                '[COMEDY] smooth intent',
                '[COMEDY] practical interruption',
                'Risk of becoming generic logistics unless the practical detail exposes character or pressure.',
            ],
        ];
        $stmt = db()->prepare(
            'INSERT IGNORE INTO exchange_recipe_templates (id, slug, title, label, category, ui_prefix, tone_intensity, scene_modes_json, use_for, beats_json, required_pivot, comedy_engine_json, default_a_act, default_b_response, risk_notes, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        foreach ($templates as $template) {
            $stmt->execute([
                $template[0],
                $template[1],
                $template[2],
                $template[3],
                $template[4],
                $template[5],
                $template[6],
                self::jsonOrText($template[7]),
                $template[8],
                self::jsonOrText($template[9]),
                $template[10],
                self::jsonOrText($template[11]),
                $template[12],
                $template[13],
                $template[14],
            ]);
        }
    }

    public static function createChangeBatch(string $label, string $createdBy = 'user', ?string $sourceLabel = null, ?string $notes = null): int
    {
        self::ensureRevisionTables();
        $stmt = db()->prepare('INSERT INTO change_batches (label, created_by, source_label, notes) VALUES (?, ?, ?, ?)');
        $stmt->execute([$label, $createdBy, $sourceLabel, $notes]);
        return (int)db()->lastInsertId();
    }

    public static function snapshotRecord(string $table, int $id): ?array
    {
        self::assertRevisionTable($table);
        $record = row('SELECT * FROM ' . $table . ' WHERE id = ?', [$id]);
        return $record ? self::restorableSnapshot($table, $record) : null;
    }

    public static function logRevision(string $table, int $id, string $action, ?array $oldSnapshot, ?array $newSnapshot, string $createdBy = 'user', ?string $sourceLabel = null, ?int $batchId = null, ?string $notes = null): ?int
    {
        self::ensureRevisionTables();
        self::assertRevisionTable($table);
        $oldSnapshot = $oldSnapshot ? self::restorableSnapshot($table, $oldSnapshot) : null;
        $newSnapshot = $newSnapshot ? self::restorableSnapshot($table, $newSnapshot) : null;
        if ($oldSnapshot !== null && $newSnapshot !== null && self::canonicalJson($oldSnapshot) === self::canonicalJson($newSnapshot)) {
            return null;
        }
        $label = self::revisionLabel($table, $newSnapshot ?: $oldSnapshot);
        $stmt = db()->prepare(
            'INSERT INTO record_revisions (batch_id, entity_table, entity_id, entity_label, action, old_snapshot, new_snapshot, created_by, source_label, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $batchId,
            $table,
            $id,
            $label,
            $action,
            $oldSnapshot !== null ? self::canonicalJson($oldSnapshot) : null,
            $newSnapshot !== null ? self::canonicalJson($newSnapshot) : null,
            $createdBy,
            $sourceLabel,
            $notes,
        ]);
        return (int)db()->lastInsertId();
    }

    public static function recentRecordRevisions(int $limit = 80): array
    {
        self::ensureRevisionTables();
        return rows(
            'SELECT rr.*, cb.label AS batch_label
             FROM record_revisions rr
             LEFT JOIN change_batches cb ON cb.id = rr.batch_id
             ORDER BY rr.created_at DESC, rr.id DESC
             LIMIT ' . (int)$limit
        );
    }

    public static function getRecordRevision(int $revisionId): ?array
    {
        self::ensureRevisionTables();
        return row('SELECT * FROM record_revisions WHERE id = ?', [$revisionId]);
    }

    public static function restoreRevision(int $revisionId, string $createdBy = 'web-ui', ?string $notes = null): int
    {
        $revision = self::getRecordRevision($revisionId);
        if (!$revision) {
            throw new RuntimeException('Revision not found.');
        }
        $table = (string)$revision['entity_table'];
        self::assertRevisionTable($table);
        $snapshot = json_decode((string)$revision['new_snapshot'], true);
        if (!is_array($snapshot) || !$snapshot) {
            throw new RuntimeException('This revision does not have a restorable snapshot.');
        }
        $id = (int)$revision['entity_id'];
        $before = self::snapshotRecord($table, $id);
        $columns = self::REVISION_COLUMNS[$table];
        $values = [];
        foreach ($columns as $column) {
            $values[$column] = $snapshot[$column] ?? null;
        }
        $batchId = self::createChangeBatch('Restored ' . self::revisionLabel($table, $snapshot), $createdBy, 'restore', $notes);
        $deactivatedRules = [];
        if ($table === 'rule_sets' && !empty($values['is_active'])) {
            foreach (rows('SELECT id FROM rule_sets WHERE is_active = 1 AND id <> ?', [$id]) as $rule) {
                $ruleId = (int)$rule['id'];
                $deactivatedRules[$ruleId] = self::snapshotRecord('rule_sets', $ruleId);
            }
            execute_sql('UPDATE rule_sets SET is_active = 0 WHERE id <> ?', [$id]);
        }

        if ($before) {
            $set = implode(', ', array_map(fn($column) => $column . ' = ?', array_keys($values)));
            execute_sql('UPDATE ' . $table . ' SET ' . $set . ' WHERE id = ?', array_merge(array_values($values), [$id]));
        } else {
            $insertColumns = array_merge(['id'], array_keys($values));
            $placeholders = implode(', ', array_fill(0, count($insertColumns), '?'));
            execute_sql('INSERT INTO ' . $table . ' (' . implode(', ', $insertColumns) . ') VALUES (' . $placeholders . ')', array_merge([$id], array_values($values)));
        }

        foreach ($deactivatedRules as $ruleId => $ruleBefore) {
            self::logRevision('rule_sets', $ruleId, 'update', $ruleBefore, self::snapshotRecord('rule_sets', $ruleId), $createdBy, 'restore', $batchId, 'Made inactive by restored active rule set.');
        }
        $after = self::snapshotRecord($table, $id);
        self::logRevision($table, $id, 'restore', $before, $after, $createdBy, 'restore', $batchId, 'Restored from revision #' . $revisionId);
        return $id;
    }

    public static function getAllScenes(): array
    {
        self::ensureSceneOrderColumn();
        return rows('SELECT * FROM scenes ORDER BY sort_order ASC, COALESCE(act_number, 99), COALESCE(scene_number, 999), title, id');
    }

    public static function nextSceneSortOrder(): int
    {
        self::ensureSceneOrderColumn();
        $row = row('SELECT MAX(sort_order) AS max_sort_order FROM scenes');
        return max(1, (int)($row['max_sort_order'] ?? 0) + 1);
    }

    public static function moveScene(int $sceneId, string $direction, string $createdBy = 'web-ui', ?string $sourceLabel = null): ?array
    {
        self::ensureSceneOrderColumn();
        self::ensureRevisionTables();

        $scenes = self::getAllScenes();
        $currentIndex = null;
        foreach ($scenes as $index => $scene) {
            if ((int)$scene['id'] === $sceneId) {
                $currentIndex = $index;
                break;
            }
        }
        if ($currentIndex === null) {
            return null;
        }

        $neighborIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
        if (!isset($scenes[$neighborIndex])) {
            return $scenes[$currentIndex];
        }

        $currentScene = $scenes[$currentIndex];
        $neighborScene = $scenes[$neighborIndex];
        $beforeCurrent = self::snapshotRecord('scenes', (int)$currentScene['id']);
        $beforeNeighbor = self::snapshotRecord('scenes', (int)$neighborScene['id']);
        $batchId = self::createChangeBatch(
            'Scene reorder',
            $createdBy,
            $sourceLabel,
            'Moved scene "' . (string)$currentScene['title'] . '" ' . ($direction === 'up' ? 'up' : 'down') . '.'
        );

        $pdo = db();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE scenes SET sort_order = ? WHERE id = ?');
            $stmt->execute([(int)$neighborScene['sort_order'], (int)$currentScene['id']]);
            $stmt->execute([(int)$currentScene['sort_order'], (int)$neighborScene['id']]);
            self::logRevision('scenes', (int)$currentScene['id'], 'update', $beforeCurrent, self::snapshotRecord('scenes', (int)$currentScene['id']), $createdBy, $sourceLabel, $batchId, 'Updated scene sort order.');
            self::logRevision('scenes', (int)$neighborScene['id'], 'update', $beforeNeighbor, self::snapshotRecord('scenes', (int)$neighborScene['id']), $createdBy, $sourceLabel, $batchId, 'Updated scene sort order.');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return self::findScene($sceneId);
    }

    public static function getAllCharacters(): array
    {
        return rows('SELECT * FROM characters ORDER BY name');
    }

    public static function getAllRecipes(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM recipes ' . ($activeOnly ? 'WHERE is_active = 1 ' : '') . 'ORDER BY title';
        return rows($sql);
    }

    public static function getActiveRuleSet(): ?array
    {
        return row('SELECT * FROM rule_sets WHERE is_active = 1 AND status IN ("active", "locked") ORDER BY id DESC LIMIT 1');
    }

    public static function getRuleSets(): array
    {
        return rows('SELECT * FROM rule_sets ORDER BY is_active DESC, created_at DESC');
    }

    public static function getCurrentSceneId(): ?int
    {
        $id = setting('active_scene_id');
        return $id ? (int)$id : null;
    }

    public static function setCurrentSceneId(int $sceneId): void
    {
        set_setting('active_scene_id', (string)$sceneId);
    }

    public static function findScene(int $sceneId): ?array
    {
        return row('SELECT * FROM scenes WHERE id = ?', [$sceneId]);
    }

    public static function findRecipeBySlugOrId(string|int|null $recipe): ?array
    {
        if ($recipe === null || $recipe === '') {
            return null;
        }
        if (is_numeric((string)$recipe)) {
            return row('SELECT * FROM recipes WHERE id = ?', [(int)$recipe]);
        }
        return row('SELECT * FROM recipes WHERE slug = ?', [(string)$recipe]);
    }

    public static function sceneCharacters(int $sceneId): array
    {
        return rows(
            'SELECT c.*, sc.role_label, sc.scene_want, sc.tactic, sc.leverage_notes, sc.risk_notes, sc.current_state AS scene_current_state
             FROM scene_characters sc
             JOIN characters c ON c.id = sc.character_id
             WHERE sc.scene_id = ?
             ORDER BY sc.id',
            [$sceneId]
        );
    }

    public static function latestDialogueLines(int $sceneId, int $limit = 40): array
    {
        $version = row('SELECT * FROM dialogue_versions WHERE scene_id = ? ORDER BY is_current DESC, created_at DESC, id DESC LIMIT 1', [$sceneId]);
        if (!$version) {
            return [];
        }
        $lines = rows('SELECT * FROM dialogue_lines WHERE dialogue_version_id = ? ORDER BY line_order ASC LIMIT ' . (int)$limit, [(int)$version['id']]);
        return [
            'version' => $version,
            'lines' => $lines,
        ];
    }

    public static function recentDialogueVersions(int $limit = 20): array
    {
        return rows(
            'SELECT dv.*, s.title AS scene_title, r.title AS recipe_title
             FROM dialogue_versions dv
             JOIN scenes s ON s.id = dv.scene_id
             LEFT JOIN recipes r ON r.id = dv.recipe_id
             ORDER BY dv.created_at DESC
             LIMIT ' . (int)$limit
        );
    }

    public static function getVersionWithLines(int $versionId): ?array
    {
        $version = row(
            'SELECT dv.*, s.title AS scene_title, r.title AS recipe_title
             FROM dialogue_versions dv
             JOIN scenes s ON s.id = dv.scene_id
             LEFT JOIN recipes r ON r.id = dv.recipe_id
             WHERE dv.id = ?',
            [$versionId]
        );
        if (!$version) {
            return null;
        }
        $version['lines'] = rows('SELECT * FROM dialogue_lines WHERE dialogue_version_id = ? ORDER BY line_order ASC', [$versionId]);
        return $version;
    }

    public static function contextItems(?int $sceneId = null, ?int $characterId = null, int $limit = 30): array
    {
        $params = [];
        $where = ['status IN ("active", "locked", "scene_specific", "arc_future", "experimental")'];
        if ($sceneId !== null) {
            $where[] = '(scene_id IS NULL OR scene_id = ?)';
            $params[] = $sceneId;
        }
        if ($characterId !== null) {
            $where[] = '(character_id IS NULL OR character_id = ?)';
            $params[] = $characterId;
        }
        return rows(
            'SELECT * FROM context_items WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(status,"locked","active","scene_specific","arc_future","experimental"), updated_at DESC LIMIT ' . (int)$limit,
            $params
        );
    }

    public static function allContextItems(int $limit = 100): array
    {
        return rows('SELECT ci.*, s.title AS scene_title, c.name AS character_name FROM context_items ci LEFT JOIN scenes s ON s.id = ci.scene_id LEFT JOIN characters c ON c.id = ci.character_id ORDER BY ci.updated_at DESC LIMIT ' . (int)$limit);
    }

    public static function contextItemTypes(): array
    {
        $types = self::DEFAULT_CONTEXT_ITEM_TYPES;
        foreach (rows('SELECT DISTINCT item_type FROM context_items WHERE item_type IS NOT NULL AND item_type <> "" ORDER BY item_type') as $row) {
            $type = trim((string)$row['item_type']);
            if ($type !== '' && !in_array($type, $types, true)) {
                $types[] = $type;
            }
        }
        return $types;
    }

    public static function canonItems(?int $sceneId = null, array $characterNames = [], int $limit = 40, bool $includeArchived = false): array
    {
        $params = [];
        $statuses = $includeArchived
            ? '"active", "locked", "scene_specific", "arc_future", "experimental", "deprecated", "contradiction"'
            : '"active", "locked", "scene_specific", "arc_future", "experimental", "contradiction"';
        $parts = ['status IN (' . $statuses . ')'];
        if ($sceneId !== null) {
            $parts[] = '(scene_id IS NULL OR scene_id = ?)';
            $params[] = $sceneId;
        }
        if ($characterNames) {
            $placeholders = implode(',', array_fill(0, count($characterNames), '?'));
            $parts[] = '(entity_name IS NULL OR entity_name IN (' . $placeholders . '))';
            $params = array_merge($params, $characterNames);
        }
        return rows(
            'SELECT * FROM canon_items WHERE ' . implode(' AND ', $parts) . ' ORDER BY FIELD(status,"locked","active","scene_specific","arc_future","experimental","deprecated","contradiction"), priority ASC, updated_at DESC LIMIT ' . (int)$limit,
            $params
        );
    }

    public static function recipePreviews(int $sceneId, int $limit = 30): array
    {
        return rows(
            'SELECT rp.*, r.title AS recipe_title
             FROM recipe_previews rp
             LEFT JOIN recipes r ON r.id = rp.recipe_id
             WHERE rp.scene_id = ?
             ORDER BY rp.created_at DESC
             LIMIT ' . (int)$limit,
            [$sceneId]
        );
    }

    public static function getExchangeRecipeTemplates(bool $activeOnly = true): array
    {
        self::ensureExchangeTables();
        $sql = 'SELECT * FROM exchange_recipe_templates ' . ($activeOnly ? 'WHERE is_active = 1 ' : '') . 'ORDER BY category, title';
        return rows($sql);
    }

    public static function findExchangeRecipeTemplateBySlugOrId(string|int|null $template): ?array
    {
        self::ensureExchangeTables();
        if ($template === null || $template === '') {
            return null;
        }
        if (is_numeric((string)$template)) {
            return row('SELECT * FROM exchange_recipe_templates WHERE id = ?', [(int)$template]);
        }
        return row('SELECT * FROM exchange_recipe_templates WHERE slug = ?', [(string)$template]);
    }

    public static function currentExchangePlan(int $sceneId): ?array
    {
        self::ensureExchangeTables();
        return row(
            'SELECT sep.*, r.title AS parent_scene_recipe_title, r.slug AS parent_scene_recipe_slug
             FROM scene_exchange_plans sep
             LEFT JOIN recipes r ON r.id = sep.parent_scene_recipe_id
             WHERE sep.scene_id = ?
             ORDER BY sep.is_current DESC, sep.created_at DESC, sep.id DESC
             LIMIT 1',
            [$sceneId]
        );
    }

    public static function exchangePlanWithExchanges(int $planId): ?array
    {
        self::ensureExchangeTables();
        $plan = row(
            'SELECT sep.*, r.title AS parent_scene_recipe_title, r.slug AS parent_scene_recipe_slug
             FROM scene_exchange_plans sep
             LEFT JOIN recipes r ON r.id = sep.parent_scene_recipe_id
             WHERE sep.id = ?',
            [$planId]
        );
        if (!$plan) {
            return null;
        }
        $plan['exchanges'] = rows('SELECT * FROM scene_exchanges WHERE plan_id = ? ORDER BY exchange_order ASC, id ASC', [$planId]);
        return $plan;
    }

    public static function findExchangeById(int $exchangeId): ?array
    {
        self::ensureExchangeTables();
        return row(
            'SELECT se.*, sep.parent_scene_recipe_id, sep.label AS plan_label, sep.is_current AS plan_is_current
             FROM scene_exchanges se
             JOIN scene_exchange_plans sep ON sep.id = se.plan_id
             WHERE se.id = ?',
            [$exchangeId]
        );
    }

    public static function findExchangeBySceneOrder(int $sceneId, int $exchangeOrder): ?array
    {
        self::ensureExchangeTables();
        return row(
            'SELECT se.*, sep.parent_scene_recipe_id, sep.label AS plan_label, sep.is_current AS plan_is_current
             FROM scene_exchanges se
             JOIN scene_exchange_plans sep ON sep.id = se.plan_id
             WHERE se.scene_id = ? AND se.exchange_order = ?
             ORDER BY sep.is_current DESC, sep.created_at DESC, sep.id DESC
             LIMIT 1',
            [$sceneId, $exchangeOrder]
        );
    }

    public static function exchangeRecipeForExchange(int $exchangeId): ?array
    {
        self::ensureExchangeTables();
        return row(
            'SELECT ser.*, r.title AS parent_scene_recipe_title, r.slug AS parent_scene_recipe_slug, ert.title AS template_title, ert.slug AS template_slug
             FROM scene_exchange_recipes ser
             LEFT JOIN recipes r ON r.id = ser.parent_scene_recipe_id
             LEFT JOIN exchange_recipe_templates ert ON ert.id = ser.template_id
             WHERE ser.exchange_id = ?
             ORDER BY ser.is_current DESC, ser.created_at DESC, ser.id DESC
             LIMIT 1',
            [$exchangeId]
        );
    }

    public static function exchangeBeats(int $exchangeId, bool $activeOnly = true): array
    {
        self::ensureExchangeTables();
        $sql = 'SELECT * FROM scene_exchange_beats WHERE exchange_id = ?';
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        return rows($sql . ' ORDER BY is_active DESC, beat_order ASC, id ASC', [$exchangeId]);
    }

    private static function beatList(mixed $value): array
    {
        if (is_string($value)) {
            $trimmed = trim($value);
            $decoded = $trimmed !== '' ? json_decode($trimmed, true) : [];
            $value = is_array($decoded) ? $decoded : preg_split('/\r?\n/', $trimmed);
        }
        if (!is_array($value)) {
            return [];
        }
        $beats = [];
        foreach ($value as $beat) {
            if (is_array($beat)) {
                $beat = $beat['adapted_beat'] ?? $beat['label'] ?? $beat['beat'] ?? $beat['text'] ?? '';
            }
            $text = trim((string)$beat);
            if ($text !== '') {
                $beats[] = $text;
            }
        }
        return $beats;
    }

    private static function exchangeBeatKey(): string
    {
        return 'beat_' . bin2hex(random_bytes(16));
    }

    private static function mirrorExchangeTailoredBeats(int $exchangeId): void
    {
        $beats = rows('SELECT adapted_beat FROM scene_exchange_beats WHERE exchange_id = ? AND is_active = 1 ORDER BY beat_order, id', [$exchangeId]);
        $values = array_map(static fn(array $beat): string => trim((string)($beat['adapted_beat'] ?? '')), $beats);
        $recipe = row('SELECT id FROM scene_exchange_recipes WHERE exchange_id = ? ORDER BY is_current DESC, created_at DESC, id DESC LIMIT 1', [$exchangeId]);
        if ($recipe) {
            execute_sql('UPDATE scene_exchange_recipes SET tailored_beats = ? WHERE id = ?', [json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (int)$recipe['id']]);
        }
    }

    public static function saveExchangeBeats(int $exchangeId, array $beats, string $createdBy = 'web-ui', bool $archiveMissing = false): array
    {
        self::ensureExchangeTables();
        if (!self::findExchangeById($exchangeId)) {
            throw new RuntimeException('Exchange not found.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $existingRows = rows('SELECT * FROM scene_exchange_beats WHERE exchange_id = ? FOR UPDATE', [$exchangeId]);
            $byId = [];
            $byKey = [];
            foreach ($existingRows as $existing) {
                $byId[(int)$existing['id']] = $existing;
                $byKey[(string)$existing['beat_key']] = $existing;
            }
            execute_sql('UPDATE scene_exchange_beats SET beat_order = -id WHERE exchange_id = ? AND is_active = 1', [$exchangeId]);
            $seen = [];
            $order = 1;
            foreach ($beats as $beat) {
                if (!is_array($beat)) {
                    continue;
                }
                $id = (int)($beat['id'] ?? $beat['exchange_beat_id'] ?? 0);
                $key = trim((string)($beat['beat_key'] ?? ''));
                $existing = $id > 0 ? ($byId[$id] ?? null) : ($key !== '' ? ($byKey[$key] ?? null) : null);
                if ($existing && !empty($beat['row_version']) && (int)$beat['row_version'] !== (int)$existing['row_version']) {
                    throw new RuntimeException('This beat changed in another tab. Reload before saving.');
                }
                if (!empty($beat['archive']) || (array_key_exists('is_active', $beat) && empty($beat['is_active']))) {
                    if ($existing) {
                        execute_sql('UPDATE scene_exchange_beats SET beat_order=NULL, is_active=0, row_version=row_version+1 WHERE id=?', [(int)$existing['id']]);
                        $seen[(int)$existing['id']] = true;
                    }
                    continue;
                }
                $slot = strtoupper(trim((string)($beat['speaker_slot'] ?? '')));
                $slot = in_array($slot, ['A', 'B', 'C', 'D'], true) ? $slot : null;
                $recipeBeat = trim((string)($beat['recipe_beat'] ?? ''));
                $adaptedBeat = trim((string)($beat['adapted_beat'] ?? $beat['beat'] ?? $beat['beat_label'] ?? ''));
                $sourceRecipeId = (int)($beat['source_exchange_recipe_id'] ?? 0);
                $sourceRecipeId = $sourceRecipeId > 0 ? $sourceRecipeId : null;
                if ($existing) {
                    execute_sql('UPDATE scene_exchange_beats SET source_exchange_recipe_id=?, source_beat_order=?, beat_order=?, speaker_slot=?, recipe_beat=?, adapted_beat=?, row_version=row_version+1, is_active=1 WHERE id=?', [$sourceRecipeId, (int)($beat['source_beat_order'] ?? $order), $order, $slot, $recipeBeat !== '' ? $recipeBeat : null, $adaptedBeat !== '' ? $adaptedBeat : null, (int)$existing['id']]);
                    $seen[(int)$existing['id']] = true;
                } else {
                    $stmt = $pdo->prepare('INSERT INTO scene_exchange_beats (beat_key, exchange_id, source_exchange_recipe_id, source_beat_order, beat_order, speaker_slot, recipe_beat, adapted_beat, created_by) VALUES (?,?,?,?,?,?,?,?,?)');
                    $stmt->execute([$key !== '' ? $key : self::exchangeBeatKey(), $exchangeId, $sourceRecipeId, (int)($beat['source_beat_order'] ?? $order), $order, $slot, $recipeBeat !== '' ? $recipeBeat : null, $adaptedBeat !== '' ? $adaptedBeat : null, $createdBy]);
                    $seen[(int)$pdo->lastInsertId()] = true;
                }
                $order++;
            }
            foreach ($existingRows as $existing) {
                if (isset($seen[(int)$existing['id']])) {
                    continue;
                }
                if ($archiveMissing) {
                    execute_sql('UPDATE scene_exchange_beats SET beat_order=NULL, is_active=0, row_version=row_version+1 WHERE id=?', [(int)$existing['id']]);
                } elseif (!empty($existing['is_active'])) {
                    execute_sql('UPDATE scene_exchange_beats SET beat_order=?, row_version=row_version+1 WHERE id=?', [$order++, (int)$existing['id']]);
                }
            }
            self::mirrorExchangeTailoredBeats($exchangeId);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return self::exchangeBeats($exchangeId);
    }

    private static function syncExchangeRecipeBeats(int $exchangeId, int $recipeId, mixed $sourceValue, mixed $tailoredValue, string $createdBy): void
    {
        $source = self::beatList($sourceValue);
        $tailored = self::beatList($tailoredValue);
        $count = max(count($source), count($tailored));
        if ($count === 0) {
            return;
        }
        $existing = self::exchangeBeats($exchangeId);
        $beats = [];
        for ($i = 0; $i < $count; $i++) {
            $row = $existing[$i] ?? [];
            $text = $tailored[$i] ?? $source[$i] ?? (string)($row['adapted_beat'] ?? '');
            $slot = preg_match('/^([A-D])\b[\s:.-]*/i', $text, $match) ? strtoupper($match[1]) : ($row['speaker_slot'] ?? null);
            $beats[] = ['id' => $row['id'] ?? null, 'beat_key' => $row['beat_key'] ?? null, 'row_version' => $row['row_version'] ?? null, 'source_exchange_recipe_id' => $recipeId, 'source_beat_order' => $i + 1, 'speaker_slot' => $slot, 'recipe_beat' => $source[$i] ?? '', 'adapted_beat' => $text];
        }
        self::saveExchangeBeats($exchangeId, $beats, $createdBy, false);
    }

    public static function backfillExchangeBeats(): void
    {
        static $ran = false;
        if ($ran) {
            return;
        }
        $ran = true;
        $exchanges = rows('SELECT se.id FROM scene_exchanges se LEFT JOIN scene_exchange_beats seb ON seb.exchange_id=se.id WHERE seb.id IS NULL GROUP BY se.id');
        foreach ($exchanges as $exchange) {
            $exchangeId = (int)$exchange['id'];
            $recipe = self::exchangeRecipeForExchange($exchangeId);
            $dialogue = self::latestExchangeDialogue($exchangeId, 200);
            $source = self::beatList($recipe['beats_json'] ?? []);
            $tailored = self::beatList($recipe['tailored_beats'] ?? []);
            $lines = is_array($dialogue['lines'] ?? null) ? $dialogue['lines'] : [];
            $count = max(count($source), count($tailored), count($lines));
            $beats = [];
            for ($i = 0; $i < $count; $i++) {
                $fallback = trim((string)($lines[$i]['beat_label'] ?? ''));
                $beats[] = ['source_exchange_recipe_id' => $recipe['id'] ?? null, 'source_beat_order' => $i + 1, 'recipe_beat' => $source[$i] ?? '', 'adapted_beat' => $tailored[$i] ?? ($fallback !== '' ? $fallback : ($source[$i] ?? ''))];
            }
            if ($beats) {
                $saved = self::saveExchangeBeats($exchangeId, $beats, 'migration', false);
                foreach ($lines as $i => $line) {
                    if (isset($saved[$i]['id'], $line['id'])) {
                        execute_sql('UPDATE exchange_dialogue_lines SET exchange_beat_id=? WHERE id=?', [(int)$saved[$i]['id'], (int)$line['id']]);
                    }
                }
            }
        }
    }

    public static function exchangeRecipeListMap(array $exchangeIds): array
    {
        self::ensureExchangeTables();
        $ids = array_values(array_filter(array_map('intval', $exchangeIds)));
        if (!$ids) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = rows(
            'SELECT ser.*, r.title AS parent_scene_recipe_title, r.slug AS parent_scene_recipe_slug, ert.title AS template_title, ert.slug AS template_slug
             FROM scene_exchange_recipes ser
             LEFT JOIN recipes r ON r.id = ser.parent_scene_recipe_id
             LEFT JOIN exchange_recipe_templates ert ON ert.id = ser.template_id
             WHERE ser.exchange_id IN (' . $placeholders . ')
             ORDER BY ser.exchange_id ASC, ser.is_current DESC, ser.created_at DESC, ser.id DESC',
            $ids
        );
        $map = [];
        foreach ($rows as $recipe) {
            $exchangeId = (int)$recipe['exchange_id'];
            $map[$exchangeId][] = $recipe;
        }
        return $map;
    }

    public static function findExchangeRecipeById(int $recipeId): ?array
    {
        self::ensureExchangeTables();
        return row(
            'SELECT ser.*, r.title AS parent_scene_recipe_title, r.slug AS parent_scene_recipe_slug, ert.title AS template_title, ert.slug AS template_slug
             FROM scene_exchange_recipes ser
             LEFT JOIN recipes r ON r.id = ser.parent_scene_recipe_id
             LEFT JOIN exchange_recipe_templates ert ON ert.id = ser.template_id
             WHERE ser.id = ?',
            [$recipeId]
        );
    }

    public static function setCurrentExchangeRecipe(int $exchangeId, int $recipeId, string $createdBy = 'web-ui'): void
    {
        self::ensureExchangeTables();
        self::ensureRevisionTables();
        $exchange = self::findExchangeById($exchangeId);
        if (!$exchange) {
            throw new RuntimeException('Exchange not found.');
        }
        $recipe = self::findExchangeRecipeById($recipeId);
        if (!$recipe || (int)$recipe['exchange_id'] !== $exchangeId) {
            throw new RuntimeException('Exchange recipe not found for this exchange.');
        }

        $affectedRows = rows(
            'SELECT id FROM scene_exchange_recipes WHERE exchange_id = ? AND (is_current = 1 OR id = ?) ORDER BY id ASC',
            [$exchangeId, $recipeId]
        );
        $beforeSnapshots = [];
        foreach ($affectedRows as $affectedRow) {
            $affectedId = (int)$affectedRow['id'];
            $beforeSnapshots[$affectedId] = self::snapshotRecord('scene_exchange_recipes', $affectedId);
        }

        $pdo = db();
        $batchId = self::createChangeBatch('Set current exchange recipe', $createdBy, 'sister-script', 'Promoted an existing exchange recipe to current from the sister-site script page.');
        try {
            $pdo->beginTransaction();
            $clearStmt = $pdo->prepare('UPDATE scene_exchange_recipes SET is_current = 0 WHERE exchange_id = ?');
            $clearStmt->execute([$exchangeId]);
            $setStmt = $pdo->prepare('UPDATE scene_exchange_recipes SET is_current = 1 WHERE id = ? AND exchange_id = ?');
            $setStmt->execute([$recipeId, $exchangeId]);

            foreach (array_keys($beforeSnapshots) as $affectedId) {
                self::logRevision(
                    'scene_exchange_recipes',
                    (int)$affectedId,
                    'update',
                    $beforeSnapshots[(int)$affectedId],
                    self::snapshotRecord('scene_exchange_recipes', (int)$affectedId),
                    $createdBy,
                    'sister-script',
                    $batchId,
                    'Updated current exchange recipe selection.'
                );
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function exchangeVariables(int $exchangeId, int $limit = 20): array
    {
        self::ensureExchangeTables();
        return rows(
            'SELECT * FROM exchange_variables
             WHERE exchange_id = ?
             ORDER BY FIELD(status,"locked","active","scene_specific","arc_future","experimental","deprecated","contradiction"), updated_at DESC
             LIMIT ' . (int)$limit,
            [$exchangeId]
        );
    }

    public static function latestExchangeDialogue(int $exchangeId, int $limit = 40): array
    {
        self::ensureExchangeTables();
        $version = row('SELECT * FROM exchange_dialogue_versions WHERE exchange_id = ? ORDER BY is_current DESC, created_at DESC, id DESC LIMIT 1', [$exchangeId]);
        if (!$version) {
            return [];
        }
        $lines = rows(
            'SELECT edl.*, edlk.line_key, seb.beat_key
             FROM exchange_dialogue_lines edl
             LEFT JOIN exchange_dialogue_line_keys edlk ON edlk.exchange_dialogue_line_id = edl.id
             LEFT JOIN scene_exchange_beats seb ON seb.id = edl.exchange_beat_id
             WHERE edl.exchange_dialogue_version_id = ?
             ORDER BY edl.line_order ASC
             LIMIT ' . (int)$limit,
            [(int)$version['id']]
        );
        return [
            'version' => $version,
            'lines' => $lines,
        ];
    }

    public static function getExchangeDialogueVersion(int $versionId): ?array
    {
        self::ensureExchangeTables();
        $version = row('SELECT * FROM exchange_dialogue_versions WHERE id = ?', [$versionId]);
        if (!$version) {
            return null;
        }
        $version['lines'] = rows(
            'SELECT edl.*, edlk.line_key, seb.beat_key
             FROM exchange_dialogue_lines edl
             LEFT JOIN exchange_dialogue_line_keys edlk ON edlk.exchange_dialogue_line_id = edl.id
             LEFT JOIN scene_exchange_beats seb ON seb.id = edl.exchange_beat_id
             WHERE edl.exchange_dialogue_version_id = ?
             ORDER BY edl.line_order ASC',
            [$versionId]
        );
        return $version;
    }

    public static function exchangeRecipeMap(array $exchangeIds): array
    {
        self::ensureExchangeTables();
        $ids = array_values(array_filter(array_map('intval', $exchangeIds)));
        if (!$ids) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = rows(
            'SELECT ser.*, r.title AS parent_scene_recipe_title, r.slug AS parent_scene_recipe_slug, ert.title AS template_title, ert.slug AS template_slug
             FROM scene_exchange_recipes ser
             LEFT JOIN recipes r ON r.id = ser.parent_scene_recipe_id
             LEFT JOIN exchange_recipe_templates ert ON ert.id = ser.template_id
             WHERE ser.exchange_id IN (' . $placeholders . ')
             ORDER BY ser.exchange_id ASC, ser.is_current DESC, ser.created_at DESC, ser.id DESC',
            $ids
        );
        $map = [];
        foreach ($rows as $recipe) {
            $exchangeId = (int)$recipe['exchange_id'];
            if (!isset($map[$exchangeId])) {
                $map[$exchangeId] = $recipe;
            }
        }
        return $map;
    }

    public static function exchangeDialogueMap(array $exchangeIds): array
    {
        self::ensureExchangeTables();
        $ids = array_values(array_filter(array_map('intval', $exchangeIds)));
        if (!$ids) {
            return [];
        }
        $map = [];
        foreach ($ids as $id) {
            $map[$id] = self::latestExchangeDialogue($id, 120);
        }
        return $map;
    }

    public static function saveExchangeRecipeTemplate(array $template, string $createdBy = 'web-ui'): int
    {
        self::ensureExchangeTables();
        $id = (int)($template['id'] ?? 0);
        $title = trim((string)($template['title'] ?? ''));
        if ($title === '') {
            throw new RuntimeException('Exchange recipe template title is required.');
        }
        $slug = trim((string)($template['slug'] ?? '')) ?: slugify($title);
        $slug = self::uniqueExchangeRecipeTemplateSlug($slug, $id > 0 ? $id : null);
        $before = $id > 0 ? self::snapshotRecord('exchange_recipe_templates', $id) : null;
        $params = [
            $slug,
            $title,
            trim((string)($template['label'] ?? $title)),
            trim((string)($template['category'] ?? 'exchange_recipe')),
            trim((string)($template['ui_prefix'] ?? '')),
            trim((string)($template['tone_intensity'] ?? '')),
            self::jsonField($template['scene_modes'] ?? $template['scene_modes_json'] ?? null),
            trim((string)($template['use_for'] ?? '')),
            self::jsonField($template['beats'] ?? $template['beats_json'] ?? null),
            trim((string)($template['required_pivot'] ?? '')),
            self::jsonField($template['comedy_engine'] ?? $template['comedy_engine_json'] ?? null),
            trim((string)($template['default_a_act'] ?? '')),
            trim((string)($template['default_b_response'] ?? '')),
            trim((string)($template['risk_notes'] ?? '')),
            !empty($template['is_active']) ? 1 : 0,
        ];
        if ($id > 0) {
            execute_sql('UPDATE exchange_recipe_templates SET slug=?, title=?, label=?, category=?, ui_prefix=?, tone_intensity=?, scene_modes_json=?, use_for=?, beats_json=?, required_pivot=?, comedy_engine_json=?, default_a_act=?, default_b_response=?, risk_notes=?, is_active=? WHERE id=?', array_merge($params, [$id]));
        } else {
            execute_sql('INSERT INTO exchange_recipe_templates (slug, title, label, category, ui_prefix, tone_intensity, scene_modes_json, use_for, beats_json, required_pivot, comedy_engine_json, default_a_act, default_b_response, risk_notes, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $params);
            $id = (int)db()->lastInsertId();
        }
        self::logRevision('exchange_recipe_templates', $id, $before ? 'update' : 'create', $before, self::snapshotRecord('exchange_recipe_templates', $id), $createdBy, 'exchange-template');
        return $id;
    }

    public static function searchExchangeRecipes(string $query = '', array $filters = [], int $limit = 150): array
    {
        self::ensureExchangeTables();
        $where = [];
        $params = [];

        $sceneId = (int)($filters['scene_id'] ?? 0);
        if ($sceneId > 0) {
            $where[] = 'se.scene_id = ?';
            $params[] = $sceneId;
        }

        $exchangeId = (int)($filters['exchange_id'] ?? 0);
        if ($exchangeId > 0) {
            $where[] = 'ser.exchange_id = ?';
            $params[] = $exchangeId;
        }

        $templateId = (int)($filters['template_id'] ?? 0);
        if ($templateId > 0) {
            $where[] = 'ser.template_id = ?';
            $params[] = $templateId;
        }

        $text = trim($query);
        if ($text !== '') {
            $like = '%' . $text . '%';
            $where[] = '(ser.label LIKE ? OR ser.category LIKE ? OR ser.relationship_to_scene_recipe LIKE ? OR ser.use_for LIKE ? OR ser.beats_json LIKE ? OR ser.required_pivot LIKE ? OR ser.tailored_beats LIKE ? OR ser.pressure_path LIKE ? OR ser.risk_notes LIKE ? OR se.label LIKE ? OR sc.title LIKE ? OR COALESCE(ert.title, "") LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like);
        }

        $sql = 'SELECT ser.*, se.scene_id, se.exchange_order, se.label AS exchange_label, sc.title AS scene_title, r.title AS parent_scene_recipe_title, r.slug AS parent_scene_recipe_slug, ert.title AS template_title, ert.slug AS template_slug
                FROM scene_exchange_recipes ser
                JOIN scene_exchanges se ON se.id = ser.exchange_id
                JOIN scenes sc ON sc.id = se.scene_id
                LEFT JOIN recipes r ON r.id = ser.parent_scene_recipe_id
                LEFT JOIN exchange_recipe_templates ert ON ert.id = ser.template_id';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY ser.is_current DESC, sc.position ASC, sc.id ASC, se.exchange_order ASC, ser.updated_at DESC, ser.id DESC LIMIT ' . max(1, (int)$limit);

        return rows($sql, $params);
    }

    public static function searchExchangeRecipeTemplates(string $query = '', array $filters = [], int $limit = 150): array
    {
        self::ensureExchangeTables();
        $where = [];
        $params = [];

        if (!empty($filters['active_only'])) {
            $where[] = 'is_active = 1';
        }

        $category = trim((string)($filters['category'] ?? ''));
        if ($category !== '') {
            $where[] = 'category = ?';
            $params[] = $category;
        }

        $text = trim($query);
        if ($text !== '') {
            $like = '%' . $text . '%';
            $where[] = '(title LIKE ? OR label LIKE ? OR slug LIKE ? OR category LIKE ? OR use_for LIKE ? OR beats_json LIKE ? OR required_pivot LIKE ? OR risk_notes LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like, $like);
        }

        $sql = 'SELECT * FROM exchange_recipe_templates';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY is_active DESC, category ASC, title ASC LIMIT ' . max(1, (int)$limit);

        return rows($sql, $params);
    }

    public static function saveSceneExchangePlan(int $sceneId, ?int $parentSceneRecipeId, string $label, array $exchanges, string $createdBy = 'user', ?string $notes = null, bool $makeCurrent = true, ?string $sourcePrompt = null): int
    {
        self::ensureExchangeTables();
        self::ensureRevisionTables();
        if (!self::findScene($sceneId)) {
            throw new RuntimeException('Scene not found.');
        }
        if (!$exchanges) {
            throw new RuntimeException('At least one exchange is required.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($makeCurrent) {
                execute_sql('UPDATE scene_exchange_plans SET is_current = 0 WHERE scene_id = ?', [$sceneId]);
            }
            $stmt = $pdo->prepare('INSERT INTO scene_exchange_plans (scene_id, parent_scene_recipe_id, label, notes, status, is_current, created_by, source_prompt) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $sceneId,
                $parentSceneRecipeId,
                trim($label) !== '' ? trim($label) : 'Exchange plan ' . gmdate('Y-m-d H:i'),
                $notes,
                'active',
                $makeCurrent ? 1 : 0,
                $createdBy,
                $sourcePrompt,
            ]);
            $planId = (int)$pdo->lastInsertId();
            $insert = $pdo->prepare(
                'INSERT INTO scene_exchanges (plan_id, scene_id, exchange_order, label, target_line_count, summary, local_pressure, emotional_core, entry_state, exit_state, required_pivot, evidence_object, public_witnesses, deadline, song_pressure, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $order = 1;
            $usedOrders = [];
            $insertedCount = 0;
            foreach ($exchanges as $exchange) {
                if (!is_array($exchange)) {
                    continue;
                }
                $exchangeOrder = isset($exchange['order']) ? (int)$exchange['order'] : (int)($exchange['exchange_order'] ?? $order);
                if ($exchangeOrder <= 0 || isset($usedOrders[$exchangeOrder])) {
                    while (isset($usedOrders[$order])) {
                        $order++;
                    }
                    $exchangeOrder = $order;
                }
                $usedOrders[$exchangeOrder] = true;
                $exchangeLabel = trim((string)($exchange['label'] ?? 'Exchange ' . $exchangeOrder));
                $insert->execute([
                    $planId,
                    $sceneId,
                    $exchangeOrder,
                    $exchangeLabel !== '' ? $exchangeLabel : 'Exchange ' . $exchangeOrder,
                    isset($exchange['target_line_count']) && $exchange['target_line_count'] !== '' ? (int)$exchange['target_line_count'] : null,
                    $exchange['summary'] ?? null,
                    $exchange['local_pressure'] ?? $exchange['pressure'] ?? null,
                    $exchange['emotional_core'] ?? null,
                    $exchange['entry_state'] ?? null,
                    $exchange['exit_state'] ?? null,
                    $exchange['required_pivot'] ?? $exchange['pivot'] ?? null,
                    $exchange['evidence_object'] ?? null,
                    $exchange['public_witnesses'] ?? $exchange['witnesses'] ?? null,
                    $exchange['deadline'] ?? null,
                    $exchange['song_pressure'] ?? null,
                    self::basicStatus((string)($exchange['status'] ?? 'active')),
                ]);
                $insertedCount++;
                $order++;
            }
            if ($insertedCount <= 0) {
                throw new RuntimeException('No valid exchanges were found.');
            }
            self::logRevision('scene_exchange_plans', $planId, 'create', null, self::snapshotRecord('scene_exchange_plans', $planId), $createdBy, 'exchange-plan');
            foreach (rows('SELECT id FROM scene_exchanges WHERE plan_id = ?', [$planId]) as $exchangeRow) {
                self::logRevision('scene_exchanges', (int)$exchangeRow['id'], 'create', null, self::snapshotRecord('scene_exchanges', (int)$exchangeRow['id']), $createdBy, 'exchange-plan');
            }
            $pdo->commit();
            return $planId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function updateSceneExchange(int $exchangeId, array $data, string $createdBy = 'web-ui'): int
    {
        self::ensureExchangeTables();
        $exchange = self::findExchangeById($exchangeId);
        if (!$exchange) {
            throw new RuntimeException('Exchange not found.');
        }
        $before = self::snapshotRecord('scene_exchanges', $exchangeId);
        $params = [
            isset($data['exchange_order']) && $data['exchange_order'] !== '' ? (int)$data['exchange_order'] : (int)$exchange['exchange_order'],
            trim((string)($data['label'] ?? $exchange['label'])) ?: 'Exchange ' . (string)$exchange['exchange_order'],
            isset($data['target_line_count']) && $data['target_line_count'] !== '' ? (int)$data['target_line_count'] : null,
            trim((string)($data['summary'] ?? '')),
            trim((string)($data['local_pressure'] ?? '')),
            trim((string)($data['emotional_core'] ?? '')),
            trim((string)($data['entry_state'] ?? '')),
            trim((string)($data['exit_state'] ?? '')),
            trim((string)($data['required_pivot'] ?? '')),
            trim((string)($data['evidence_object'] ?? '')),
            trim((string)($data['public_witnesses'] ?? '')),
            trim((string)($data['deadline'] ?? '')),
            trim((string)($data['song_pressure'] ?? '')),
            self::basicStatus((string)($data['status'] ?? 'active')),
            $exchangeId,
        ];
        execute_sql(
            'UPDATE scene_exchanges SET exchange_order=?, label=?, target_line_count=?, summary=?, local_pressure=?, emotional_core=?, entry_state=?, exit_state=?, required_pivot=?, evidence_object=?, public_witnesses=?, deadline=?, song_pressure=?, status=? WHERE id=?',
            $params
        );
        self::logRevision('scene_exchanges', $exchangeId, 'update', $before, self::snapshotRecord('scene_exchanges', $exchangeId), $createdBy, 'exchange-edit');
        return $exchangeId;
    }

    public static function saveExchangeRecipe(int $exchangeId, array $recipe, string $createdBy = 'gpt', bool $makeCurrent = true): int
    {
        self::ensureExchangeTables();
        $exchange = self::findExchangeById($exchangeId);
        if (!$exchange) {
            throw new RuntimeException('Exchange not found.');
        }
        $template = self::findExchangeRecipeTemplateBySlugOrId($recipe['template_id'] ?? $recipe['template_slug'] ?? null);
        $parentRecipe = null;
        if (!empty($recipe['parent_scene_recipe_id']) || !empty($recipe['parent_scene_recipe_slug'])) {
            $parentRecipe = self::findRecipeBySlugOrId($recipe['parent_scene_recipe_id'] ?? $recipe['parent_scene_recipe_slug']);
        }
        $parentRecipeId = $parentRecipe ? (int)$parentRecipe['id'] : ($exchange['parent_scene_recipe_id'] !== null ? (int)$exchange['parent_scene_recipe_id'] : null);
        if ($makeCurrent) {
            execute_sql('UPDATE scene_exchange_recipes SET is_current = 0 WHERE exchange_id = ?', [$exchangeId]);
        }
        $label = trim((string)($recipe['label'] ?? $recipe['title'] ?? ($template['label'] ?? $template['title'] ?? 'Exchange recipe')));
        $stmt = db()->prepare(
            'INSERT INTO scene_exchange_recipes (exchange_id, parent_scene_recipe_id, template_id, relationship_to_scene_recipe, label, category, ui_prefix, tone_intensity, scene_modes_json, use_for, beats_json, required_pivot, comedy_engine_json, default_a_act, default_b_response, tailored_beats, pressure_path, risk_notes, created_by, is_current)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $exchangeId,
            $parentRecipeId,
            $template ? (int)$template['id'] : null,
            self::exchangeRelationship((string)($recipe['relationship_to_scene_recipe'] ?? $recipe['relationship'] ?? 'intensifies')),
            $label !== '' ? $label : 'Exchange recipe',
            (string)($recipe['category'] ?? ($template['category'] ?? 'exchange_recipe')),
            (string)($recipe['ui_prefix'] ?? ($template['ui_prefix'] ?? '')),
            (string)($recipe['tone_intensity'] ?? ($template['tone_intensity'] ?? '')),
            self::jsonField($recipe['scene_modes'] ?? $recipe['scene_modes_json'] ?? ($template['scene_modes_json'] ?? null)),
            (string)($recipe['use_for'] ?? ($template['use_for'] ?? '')),
            self::jsonField($recipe['beats'] ?? $recipe['beats_json'] ?? ($template['beats_json'] ?? null)),
            (string)($recipe['required_pivot'] ?? ($template['required_pivot'] ?? '')),
            self::jsonField($recipe['comedy_engine'] ?? $recipe['comedy_engine_json'] ?? ($template['comedy_engine_json'] ?? null)),
            (string)($recipe['default_a_act'] ?? ($template['default_a_act'] ?? '')),
            (string)($recipe['default_b_response'] ?? ($template['default_b_response'] ?? '')),
            self::jsonOrText($recipe['tailored_beats'] ?? null),
            self::jsonOrText($recipe['pressure_path'] ?? null),
            self::jsonOrText($recipe['risk_notes'] ?? $recipe['risk'] ?? ($template['risk_notes'] ?? null)),
            $createdBy,
            $makeCurrent ? 1 : 0,
        ]);
        $id = (int)db()->lastInsertId();
        self::logRevision('scene_exchange_recipes', $id, 'create', null, self::snapshotRecord('scene_exchange_recipes', $id), $createdBy, 'exchange-recipe');
        self::syncExchangeRecipeBeats($exchangeId, $id, $recipe['beats'] ?? $recipe['beats_json'] ?? ($template['beats_json'] ?? null), $recipe['tailored_beats'] ?? null, $createdBy);
        return $id;
    }

    public static function updateExchangeRecipe(int $exchangeId, int $recipeId, array $recipe, string $createdBy = 'web-ui'): int
    {
        self::ensureExchangeTables();
        self::ensureRevisionTables();
        $exchange = self::findExchangeById($exchangeId);
        if (!$exchange) {
            throw new RuntimeException('Exchange not found.');
        }
        $existing = self::findExchangeRecipeById($recipeId);
        if (!$existing || (int)$existing['exchange_id'] !== $exchangeId) {
            throw new RuntimeException('Exchange recipe not found for this exchange.');
        }

        $parentRecipeId = $existing['parent_scene_recipe_id'] !== null ? (int)$existing['parent_scene_recipe_id'] : null;
        if (!empty($recipe['parent_scene_recipe_id']) || !empty($recipe['parent_scene_recipe_slug'])) {
            $parentRecipe = self::findRecipeBySlugOrId($recipe['parent_scene_recipe_id'] ?? $recipe['parent_scene_recipe_slug']);
            $parentRecipeId = $parentRecipe ? (int)$parentRecipe['id'] : $parentRecipeId;
        } elseif ($parentRecipeId === null && $exchange['parent_scene_recipe_id'] !== null) {
            $parentRecipeId = (int)$exchange['parent_scene_recipe_id'];
        }

        $label = trim((string)($recipe['label'] ?? $existing['label'] ?? 'Exchange recipe'));
        $before = self::snapshotRecord('scene_exchange_recipes', $recipeId);
        $stmt = db()->prepare(
            'UPDATE scene_exchange_recipes
             SET parent_scene_recipe_id = ?, relationship_to_scene_recipe = ?, label = ?, category = ?, ui_prefix = ?, tone_intensity = ?, scene_modes_json = ?, use_for = ?, beats_json = ?, required_pivot = ?, comedy_engine_json = ?, default_a_act = ?, default_b_response = ?, tailored_beats = ?, pressure_path = ?, risk_notes = ?
             WHERE id = ? AND exchange_id = ?'
        );
        $stmt->execute([
            $parentRecipeId,
            self::exchangeRelationship((string)($recipe['relationship_to_scene_recipe'] ?? $existing['relationship_to_scene_recipe'] ?? 'intensifies')),
            $label !== '' ? $label : 'Exchange recipe',
            (string)($recipe['category'] ?? $existing['category'] ?? 'exchange_recipe'),
            (string)($recipe['ui_prefix'] ?? $existing['ui_prefix'] ?? ''),
            (string)($recipe['tone_intensity'] ?? $existing['tone_intensity'] ?? ''),
            self::jsonField($recipe['scene_modes'] ?? $recipe['scene_modes_json'] ?? ($existing['scene_modes_json'] ?? null)),
            (string)($recipe['use_for'] ?? $existing['use_for'] ?? ''),
            self::jsonField($recipe['beats'] ?? $recipe['beats_json'] ?? ($existing['beats_json'] ?? null)),
            (string)($recipe['required_pivot'] ?? $existing['required_pivot'] ?? ''),
            self::jsonField($recipe['comedy_engine'] ?? $recipe['comedy_engine_json'] ?? ($existing['comedy_engine_json'] ?? null)),
            (string)($recipe['default_a_act'] ?? $existing['default_a_act'] ?? ''),
            (string)($recipe['default_b_response'] ?? $existing['default_b_response'] ?? ''),
            self::jsonOrText($recipe['tailored_beats'] ?? ($existing['tailored_beats'] ?? null)),
            self::jsonOrText($recipe['pressure_path'] ?? ($existing['pressure_path'] ?? null)),
            self::jsonOrText($recipe['risk_notes'] ?? $recipe['risk'] ?? ($existing['risk_notes'] ?? null)),
            $recipeId,
            $exchangeId,
        ]);
        self::logRevision('scene_exchange_recipes', $recipeId, 'update', $before, self::snapshotRecord('scene_exchange_recipes', $recipeId), $createdBy, 'exchange-recipe');
        self::syncExchangeRecipeBeats($exchangeId, $recipeId, $recipe['beats'] ?? $recipe['beats_json'] ?? ($existing['beats_json'] ?? null), $recipe['tailored_beats'] ?? ($existing['tailored_beats'] ?? null), $createdBy);
        return $recipeId;
    }

    public static function duplicateExchangeRecipe(int $recipeId, ?int $exchangeId = null, string $createdBy = 'web-ui', bool $makeCurrent = false): int
    {
        self::ensureExchangeTables();
        $existing = self::findExchangeRecipeById($recipeId);
        if (!$existing) {
            throw new RuntimeException('Exchange recipe not found.');
        }

        $targetExchangeId = $exchangeId !== null && $exchangeId > 0 ? $exchangeId : (int)$existing['exchange_id'];
        $targetExchange = self::findExchangeById($targetExchangeId);
        if (!$targetExchange) {
            throw new RuntimeException('Target exchange not found.');
        }

        return self::saveExchangeRecipe($targetExchangeId, [
            'template_id' => $existing['template_id'],
            'parent_scene_recipe_id' => $existing['parent_scene_recipe_id'],
            'relationship_to_scene_recipe' => $existing['relationship_to_scene_recipe'],
            'label' => self::duplicateTitle((string)$existing['label'], 'Exchange recipe'),
            'category' => $existing['category'],
            'ui_prefix' => $existing['ui_prefix'],
            'tone_intensity' => $existing['tone_intensity'],
            'scene_modes_json' => $existing['scene_modes_json'],
            'use_for' => $existing['use_for'],
            'beats_json' => $existing['beats_json'],
            'required_pivot' => $existing['required_pivot'],
            'comedy_engine_json' => $existing['comedy_engine_json'],
            'default_a_act' => $existing['default_a_act'],
            'default_b_response' => $existing['default_b_response'],
            'tailored_beats' => $existing['tailored_beats'],
            'pressure_path' => $existing['pressure_path'],
            'risk_notes' => $existing['risk_notes'],
        ], $createdBy, $makeCurrent);
    }

    public static function deleteExchangeRecipe(int $recipeId, string $createdBy = 'web-ui'): array
    {
        self::ensureExchangeTables();
        self::ensureRevisionTables();
        $existing = self::findExchangeRecipeById($recipeId);
        if (!$existing) {
            throw new RuntimeException('Exchange recipe not found.');
        }

        $before = self::snapshotRecord('scene_exchange_recipes', $recipeId);
        $replacement = null;
        $replacementBefore = null;
        if (!empty($existing['is_current'])) {
            $replacement = row(
                'SELECT id FROM scene_exchange_recipes WHERE exchange_id = ? AND id <> ? ORDER BY created_at DESC, id DESC LIMIT 1',
                [(int)$existing['exchange_id'], $recipeId]
            );
            if ($replacement) {
                $replacementBefore = self::snapshotRecord('scene_exchange_recipes', (int)$replacement['id']);
            }
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();
            $deleteStmt = $pdo->prepare('DELETE FROM scene_exchange_recipes WHERE id = ?');
            $deleteStmt->execute([$recipeId]);
            self::logRevision('scene_exchange_recipes', $recipeId, 'delete', $before, null, $createdBy, 'exchange-recipe');

            if ($replacement) {
                $setStmt = $pdo->prepare('UPDATE scene_exchange_recipes SET is_current = 1 WHERE id = ?');
                $setStmt->execute([(int)$replacement['id']]);
                self::logRevision(
                    'scene_exchange_recipes',
                    (int)$replacement['id'],
                    'update',
                    $replacementBefore,
                    self::snapshotRecord('scene_exchange_recipes', (int)$replacement['id']),
                    $createdBy,
                    'exchange-recipe',
                    null,
                    'Promoted newest remaining recipe after deleting the current recipe.'
                );
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return $existing;
    }

    public static function duplicateExchangeRecipeTemplate(int $templateId, string $createdBy = 'web-ui'): int
    {
        self::ensureExchangeTables();
        $existing = self::findExchangeRecipeTemplateBySlugOrId($templateId);
        if (!$existing) {
            throw new RuntimeException('Exchange recipe template not found.');
        }

        return self::saveExchangeRecipeTemplate([
            'title' => self::duplicateTitle((string)$existing['title'], 'Exchange recipe template'),
            'label' => self::duplicateTitle((string)($existing['label'] ?: $existing['title']), 'Exchange recipe template'),
            'category' => $existing['category'],
            'ui_prefix' => $existing['ui_prefix'],
            'tone_intensity' => $existing['tone_intensity'],
            'scene_modes_json' => $existing['scene_modes_json'],
            'use_for' => $existing['use_for'],
            'beats_json' => $existing['beats_json'],
            'required_pivot' => $existing['required_pivot'],
            'comedy_engine_json' => $existing['comedy_engine_json'],
            'default_a_act' => $existing['default_a_act'],
            'default_b_response' => $existing['default_b_response'],
            'risk_notes' => $existing['risk_notes'],
            'is_active' => $existing['is_active'],
        ], $createdBy);
    }

    public static function deleteExchangeRecipeTemplate(int $templateId, string $createdBy = 'web-ui'): array
    {
        self::ensureExchangeTables();
        self::ensureRevisionTables();
        $existing = self::findExchangeRecipeTemplateBySlugOrId($templateId);
        if (!$existing) {
            throw new RuntimeException('Exchange recipe template not found.');
        }

        $before = self::snapshotRecord('exchange_recipe_templates', $templateId);
        execute_sql('DELETE FROM exchange_recipe_templates WHERE id = ?', [$templateId]);
        self::logRevision('exchange_recipe_templates', $templateId, 'delete', $before, null, $createdBy, 'exchange-template');
        return $existing;
    }

    public static function saveExchangeDialogue(int $exchangeId, string $label, array $lines, string $createdBy = 'user', ?string $notes = null, bool $makeCurrent = true, ?string $sourcePrompt = null): int
    {
        self::ensureExchangeTables();
        $exchange = self::findExchangeById($exchangeId);
        if (!$exchange) {
            throw new RuntimeException('Exchange not found.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($makeCurrent) {
                execute_sql('UPDATE exchange_dialogue_versions SET is_current = 0 WHERE exchange_id = ?', [$exchangeId]);
                execute_sql('UPDATE exchange_dialogue_line_keys SET is_current = 0 WHERE exchange_id = ?', [$exchangeId]);
            }
            $stmt = $pdo->prepare('INSERT INTO exchange_dialogue_versions (exchange_id, scene_id, label, created_by, notes, source_prompt, is_current) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $exchangeId,
                (int)$exchange['scene_id'],
                trim($label) !== '' ? trim($label) : 'Exchange draft ' . gmdate('Y-m-d H:i'),
                $createdBy,
                $notes,
                $sourcePrompt,
                $makeCurrent ? 1 : 0,
            ]);
            $versionId = (int)$pdo->lastInsertId();
            $insert = $pdo->prepare('INSERT INTO exchange_dialogue_lines (exchange_dialogue_version_id, exchange_id, scene_id, line_order, speaker, body, stage_direction, is_locked, beat_label, pressure_shift, status_shift, evidence_used, exchange_beat_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $keyInsert = $pdo->prepare(
                'INSERT INTO exchange_dialogue_line_keys (line_key, exchange_id, scene_id, exchange_dialogue_version_id, exchange_dialogue_line_id, line_order, speaker, body, is_current)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $order = 1;
            $seenLineKeys = [];
            foreach ($lines as $line) {
                if (!is_array($line)) {
                    continue;
                }
                $body = trim((string)($line['line'] ?? $line['body'] ?? ''));
                if ($body === '') {
                    continue;
                }
                $lineOrder = (int)($line['order'] ?? $order);
                $speaker = self::normalizeDialogueSpeaker((string)($line['speaker'] ?? 'Unknown'));
                $lineKey = self::normalizeExchangeDialogueLineKey((string)($line['line_key'] ?? ''));
                if ($lineKey === '' || isset($seenLineKeys[$lineKey])) {
                    $lineKey = self::newExchangeDialogueLineKey();
                }
                $seenLineKeys[$lineKey] = true;
                $beatId = (int)($line['exchange_beat_id'] ?? $line['beat_id'] ?? 0);
                $beatKey = trim((string)($line['beat_key'] ?? ''));
                $beat = $beatId > 0 ? row('SELECT * FROM scene_exchange_beats WHERE id=? AND exchange_id=? LIMIT 1', [$beatId, $exchangeId]) : null;
                if (!$beat && $beatKey !== '') {
                    $beat = row('SELECT * FROM scene_exchange_beats WHERE beat_key=? AND exchange_id=? LIMIT 1', [$beatKey, $exchangeId]);
                }
                if (!$beat) {
                    $beat = row('SELECT * FROM scene_exchange_beats WHERE exchange_id=? AND is_active=1 AND beat_order=? LIMIT 1', [$exchangeId, $lineOrder]);
                }
                $beatText = trim((string)($line['beat'] ?? $line['beat_label'] ?? ''));
                if (!$beat) {
                    $beatInsert = $pdo->prepare('INSERT INTO scene_exchange_beats (beat_key, exchange_id, beat_order, speaker_slot, adapted_beat, created_by) VALUES (?,?,?,?,?,?)');
                    $beatInsert->execute([$beatKey !== '' ? $beatKey : self::exchangeBeatKey(), $exchangeId, $lineOrder, $line['speaker_slot'] ?? null, $beatText !== '' ? $beatText : null, $createdBy]);
                    $beatId = (int)$pdo->lastInsertId();
                } else {
                    $beatId = (int)$beat['id'];
                    if ($beatText !== '' && $beatText !== trim((string)($beat['adapted_beat'] ?? ''))) {
                        execute_sql('UPDATE scene_exchange_beats SET adapted_beat=?, row_version=row_version+1 WHERE id=?', [$beatText, $beatId]);
                    }
                }
                $beatLabel = $line['beat'] ?? $line['beat_label'] ?? null;
                $beatLabel = $beatLabel === null ? null : compact_text((string)$beatLabel, 190);
                $insert->execute([
                    $versionId,
                    $exchangeId,
                    (int)$exchange['scene_id'],
                    $lineOrder,
                    $speaker,
                    $body,
                    $line['stage_direction'] ?? null,
                    !empty($line['locked']) ? 1 : 0,
                    $beatLabel,
                    $line['pressure_shift'] ?? null,
                    $line['status_shift'] ?? null,
                    $line['evidence_used'] ?? null,
                    $beatId,
                ]);
                $lineId = (int)$pdo->lastInsertId();
                $keyInsert->execute([
                    $lineKey,
                    $exchangeId,
                    (int)$exchange['scene_id'],
                    $versionId,
                    $lineId,
                    $lineOrder,
                    $speaker,
                    $body,
                    $makeCurrent ? 1 : 0,
                ]);
                if (array_key_exists('alternate_original_body', $line) || array_key_exists('alternates', $line)) {
                    $originalBody = trim((string)($line['alternate_original_body'] ?? ''));
                    self::ensureExchangeLineOriginalOption($exchangeId, $lineKey, $originalBody !== '' ? $originalBody : $body, $createdBy);
                    if (isset($line['alternates']) && is_array($line['alternates'])) {
                        self::saveExchangeLineAlternates($exchangeId, $lineKey, $line['alternates'], $createdBy);
                    }
                }
                $order++;
            }
            self::mirrorExchangeTailoredBeats($exchangeId);
            $pdo->commit();
            return $versionId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function ensureExchangeDialogueLineKeys(int $versionId): void
    {
        self::ensureExchangeTables();
        $version = row('SELECT * FROM exchange_dialogue_versions WHERE id = ?', [$versionId]);
        if (!$version) {
            return;
        }
        $lines = rows(
            'SELECT edl.*
             FROM exchange_dialogue_lines edl
             LEFT JOIN exchange_dialogue_line_keys edlk ON edlk.exchange_dialogue_line_id = edl.id
             WHERE edl.exchange_dialogue_version_id = ? AND edlk.id IS NULL
             ORDER BY edl.line_order ASC, edl.id ASC',
            [$versionId]
        );
        if (!$lines) {
            return;
        }
        $insert = db()->prepare(
            'INSERT INTO exchange_dialogue_line_keys (line_key, exchange_id, scene_id, exchange_dialogue_version_id, exchange_dialogue_line_id, line_order, speaker, body, is_current)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($lines as $line) {
            $insert->execute([
                self::newExchangeDialogueLineKey(),
                (int)$line['exchange_id'],
                (int)$line['scene_id'],
                $versionId,
                (int)$line['id'],
                (int)$line['line_order'],
                (string)$line['speaker'],
                (string)$line['body'],
                !empty($version['is_current']) ? 1 : 0,
            ]);
        }
    }

    public static function exchangeLineAlternates(int $exchangeId, array $lineKeys): array
    {
        self::ensureExchangeTables();
        $keys = array_values(array_filter(array_map(fn($key) => self::normalizeExchangeDialogueLineKey((string)$key), $lineKeys)));
        if (!$keys) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $rows = rows(
            'SELECT *
             FROM exchange_dialogue_line_alternates
             WHERE exchange_id = ? AND is_active = 1 AND line_key IN (' . $placeholders . ')
             ORDER BY line_key ASC, FIELD(option_type, "original", "alternate"), sort_order ASC, id ASC',
            array_merge([$exchangeId], $keys)
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(string)$row['line_key']][] = $row;
        }
        return $map;
    }

    private static function ensureExchangeLineOriginalOption(int $exchangeId, string $lineKey, string $body, string $createdBy): void
    {
        $lineKey = self::normalizeExchangeDialogueLineKey($lineKey);
        $body = trim($body);
        if ($lineKey === '' || $body === '') {
            return;
        }
        $existing = row(
            'SELECT id FROM exchange_dialogue_line_alternates
             WHERE exchange_id = ? AND line_key = ? AND option_type = "original" AND is_active = 1
             ORDER BY id ASC
             LIMIT 1',
            [$exchangeId, $lineKey]
        );
        if ($existing) {
            return;
        }
        $stmt = db()->prepare(
            'INSERT INTO exchange_dialogue_line_alternates (exchange_id, line_key, option_type, label, body, sort_order, is_active, created_by)
             VALUES (?, ?, "original", ?, ?, 0, 1, ?)'
        );
        $stmt->execute([$exchangeId, $lineKey, 'Original line', $body, $createdBy]);
    }

    private static function saveExchangeLineAlternates(int $exchangeId, string $lineKey, array $alternates, string $createdBy): void
    {
        $lineKey = self::normalizeExchangeDialogueLineKey($lineKey);
        if ($lineKey === '') {
            return;
        }
        $update = db()->prepare(
            'UPDATE exchange_dialogue_line_alternates
             SET label = ?, body = ?, sort_order = ?, is_active = 1
             WHERE id = ? AND exchange_id = ? AND line_key = ? AND option_type = "alternate"'
        );
        $deactivate = db()->prepare(
            'UPDATE exchange_dialogue_line_alternates
             SET is_active = 0
             WHERE id = ? AND exchange_id = ? AND line_key = ? AND option_type = "alternate"'
        );
        $insert = db()->prepare(
            'INSERT INTO exchange_dialogue_line_alternates (exchange_id, line_key, option_type, label, body, sort_order, is_active, created_by)
             VALUES (?, ?, "alternate", ?, ?, ?, 1, ?)'
        );
        $sortOrder = 1;
        foreach ($alternates as $alternate) {
            if (!is_array($alternate)) {
                continue;
            }
            $id = (int)($alternate['id'] ?? 0);
            $deleted = !empty($alternate['delete']);
            $body = trim((string)($alternate['body'] ?? ''));
            $label = trim((string)($alternate['label'] ?? ''));
            if ($deleted || $body === '') {
                if ($id > 0) {
                    $deactivate->execute([$id, $exchangeId, $lineKey]);
                }
                continue;
            }
            if ($id > 0) {
                $update->execute([$label !== '' ? $label : null, $body, $sortOrder, $id, $exchangeId, $lineKey]);
            } else {
                $insert->execute([$exchangeId, $lineKey, $label !== '' ? $label : null, $body, $sortOrder, $createdBy]);
            }
            $sortOrder++;
        }
    }

    private static function normalizeExchangeDialogueLineKey(string $lineKey): string
    {
        $lineKey = trim($lineKey);
        if ($lineKey === '') {
            return '';
        }
        $lineKey = preg_replace('/[^A-Za-z0-9_-]/', '', $lineKey) ?? '';
        return mb_substr($lineKey, 0, 80);
    }

    private static function newExchangeDialogueLineKey(): string
    {
        return 'line_' . bin2hex(random_bytes(16));
    }

    public static function saveExchangeVariable(int $exchangeId, array $variable, string $createdBy = 'gpt'): int
    {
        self::ensureExchangeTables();
        if (!self::findExchangeById($exchangeId)) {
            throw new RuntimeException('Exchange not found.');
        }
        $key = trim((string)($variable['key'] ?? $variable['variable_key'] ?? ''));
        $value = trim((string)($variable['value'] ?? $variable['variable_value'] ?? ''));
        if ($key === '' || $value === '') {
            throw new RuntimeException('Exchange variable key and value are required.');
        }
        $stmt = db()->prepare('INSERT INTO exchange_variables (exchange_id, variable_type, variable_key, variable_value, status, source_label) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $exchangeId,
            trim((string)($variable['type'] ?? $variable['variable_type'] ?? 'note')),
            $key,
            $value,
            self::variableStatus((string)($variable['status'] ?? 'active')),
            (string)($variable['source_label'] ?? $createdBy),
        ]);
        $id = (int)db()->lastInsertId();
        self::logRevision('exchange_variables', $id, 'create', null, self::snapshotRecord('exchange_variables', $id), $createdBy, 'exchange-variable');
        return $id;
    }

    public static function compileExchangesToDialogue(int $sceneId, ?int $planId, string $label, string $createdBy = 'gpt', ?string $notes = null): int
    {
        self::ensureExchangeTables();
        $plan = $planId ? self::exchangePlanWithExchanges($planId) : self::currentExchangePlan($sceneId);
        if (!$plan) {
            throw new RuntimeException('Exchange plan not found.');
        }
        if ((int)$plan['scene_id'] !== $sceneId) {
            throw new RuntimeException('Exchange plan does not belong to this scene.');
        }
        $exchanges = $plan['exchanges'] ?? rows('SELECT * FROM scene_exchanges WHERE plan_id = ? ORDER BY exchange_order ASC', [(int)$plan['id']]);
        $lines = [];
        $order = 1;
        foreach ($exchanges as $exchange) {
            $dialogue = self::latestExchangeDialogue((int)$exchange['id'], 200);
            foreach (($dialogue['lines'] ?? []) as $line) {
                $lines[] = [
                    'order' => $order,
                    'speaker' => $line['speaker'],
                    'line' => $line['body'],
                    'stage_direction' => $line['stage_direction'],
                    'locked' => (bool)$line['is_locked'],
                    'beat_label' => $line['beat_label'] ?: 'Exchange ' . (string)$exchange['exchange_order'] . ': ' . (string)$exchange['label'],
                    'pressure_shift' => $line['pressure_shift'],
                    'status_shift' => $line['status_shift'],
                    'evidence_used' => $line['evidence_used'],
                    'exchange_beat_id' => $line['exchange_beat_id'] ?? null,
                    'exchange_id' => (int)$exchange['id'],
                    'exchange_order' => (int)$exchange['exchange_order'],
                    'exchange_label' => (string)$exchange['label'],
                ];
                $order++;
            }
        }
        if (!$lines) {
            throw new RuntimeException('No exchange dialogue lines found to compile.');
        }
        $compileNotes = trim((string)$notes);
        $compileNotes = ($compileNotes !== '' ? $compileNotes . "\n" : '') . 'Compiled from exchange plan #' . (int)$plan['id'] . ' (' . (string)$plan['label'] . ').';
        return self::saveDialogueVersion($sceneId, $plan['parent_scene_recipe_id'] !== null ? (int)$plan['parent_scene_recipe_id'] : null, $label, $lines, $createdBy, $compileNotes, true);
    }

    public static function buildExchangeWritingPacket(?int $exchangeId = null, ?int $sceneId = null, ?int $exchangeOrder = null, string $mode = 'thin'): array
    {
        self::ensureExchangeTables();
        $mode = in_array($mode, ['thin', 'normal', 'deep'], true) ? $mode : 'thin';
        $exchange = null;
        if ($exchangeId !== null && $exchangeId > 0) {
            $exchange = self::findExchangeById($exchangeId);
        } elseif ($sceneId !== null && $sceneId > 0 && $exchangeOrder !== null && $exchangeOrder > 0) {
            $exchange = self::findExchangeBySceneOrder($sceneId, $exchangeOrder);
        }
        if (!$exchange) {
            json_response(['ok' => false, 'error' => 'Exchange not found. Provide exchange_id or scene_id plus exchange_order.'], 404);
        }
        $sceneId = (int)$exchange['scene_id'];
        $budgetRaw = setting('exchange_context_budget_' . $mode);
        $budget = json_decode((string)$budgetRaw, true);
        if (!is_array($budget)) {
            $budget = ['scene_mode' => $mode, 'exchange_dialogue_lines' => 20, 'exchange_summaries' => 12, 'variables' => 8];
        }
        $sceneMode = in_array((string)($budget['scene_mode'] ?? $mode), ['thin', 'normal', 'deep'], true) ? (string)$budget['scene_mode'] : $mode;
        $scenePacket = self::buildWritingPacket($sceneId, $sceneMode);
        $scenePacket['recipes'] = [];
        unset($scenePacket['saved_recipe_previews']);
        $scenePacket['recipe_scope'] = [
            'scene_recipes_omitted' => true,
            'note' => 'This exchange packet omits scene-level recipe lists. Use saved_exchange_recipes for exchange micro-recipes and parent_scene_recipe only as macro scene context.',
        ];
        $plan = self::exchangePlanWithExchanges((int)$exchange['plan_id']);
        $parentRecipe = null;
        if ($plan && $plan['parent_scene_recipe_id'] !== null) {
            $parentRecipe = self::findRecipeBySlugOrId((int)$plan['parent_scene_recipe_id']);
            if ($parentRecipe) {
                $parentRecipe['abstract_beats'] = json_decode((string)$parentRecipe['abstract_beats_json'], true) ?: [];
                unset($parentRecipe['abstract_beats_json']);
            }
        }
        $allExchanges = $plan['exchanges'] ?? [];
        $summaries = [];
        foreach (array_slice($allExchanges, 0, (int)($budget['exchange_summaries'] ?? 12)) as $planExchange) {
            $summaries[] = [
                'id' => (int)$planExchange['id'],
                'order' => (int)$planExchange['exchange_order'],
                'label' => $planExchange['label'],
                'target_line_count' => $planExchange['target_line_count'] !== null ? (int)$planExchange['target_line_count'] : null,
                'summary' => compact_text($planExchange['summary'], 260),
                'local_pressure' => compact_text($planExchange['local_pressure'], 260),
                'emotional_core' => compact_text($planExchange['emotional_core'], 220),
                'required_pivot' => compact_text($planExchange['required_pivot'], 220),
                'status' => $planExchange['status'],
            ];
        }
        $previous = null;
        $next = null;
        foreach ($allExchanges as $index => $planExchange) {
            if ((int)$planExchange['id'] === (int)$exchange['id']) {
                $previous = $allExchanges[$index - 1] ?? null;
                $next = $allExchanges[$index + 1] ?? null;
                break;
            }
        }
        $dialogue = self::latestExchangeDialogue((int)$exchange['id'], (int)($budget['exchange_dialogue_lines'] ?? 20));
        $dialoguePacket = null;
        if ($dialogue) {
            $dialoguePacket = [
                'version' => [
                    'id' => (int)$dialogue['version']['id'],
                    'label' => $dialogue['version']['label'],
                    'created_at' => $dialogue['version']['created_at'],
                    'is_current' => (bool)$dialogue['version']['is_current'],
                ],
                'lines' => array_map(fn($line) => [
                    'id' => (int)$line['id'],
                    'order' => (int)$line['line_order'],
                    'speaker' => $line['speaker'],
                    'line' => $line['body'],
                    'stage_direction' => $line['stage_direction'],
                    'locked' => (bool)$line['is_locked'],
                    'beat' => $line['beat_label'],
                ], $dialogue['lines']),
            ];
        }
        $savedExchangeRecipes = array_map(
            fn(array $recipe) => self::exchangeRecipePacket($recipe),
            self::exchangeRecipeListMap([(int)$exchange['id']])[(int)$exchange['id']] ?? []
        );
        $exchangeRecipeTemplates = array_map(
            fn(array $template) => self::exchangeRecipeTemplatePacket($template),
            self::getExchangeRecipeTemplates(true)
        );
        $currentExchangeRecipe = null;
        foreach ($savedExchangeRecipes as $savedExchangeRecipe) {
            if (!empty($savedExchangeRecipe['is_current'])) {
                $currentExchangeRecipe = $savedExchangeRecipe;
                break;
            }
        }
        if ($currentExchangeRecipe === null) {
            $currentExchangeRecipe = $savedExchangeRecipes[0] ?? null;
        }
        return [
            'ok' => true,
            'packet_type' => 'exchange_writing_packet',
            'mode' => $mode,
            'generated_at' => gmdate('c'),
            'exchange_recipe_scope' => [
                'source_of_truth' => 'saved_exchange_recipes',
                'current_recipe_field' => 'focused_exchange_recipe',
                'template_field' => 'exchange_recipe_templates',
                'save_endpoint' => 'saveExchangeRecipes',
                'note' => 'Exchange recipes are saved micro-recipes for this focused exchange. When no saved exchange recipes exist yet, use exchange_recipe_templates as the exchange recipe database. Scene recipes and recipe previews are macro scene context, not the exchange recipe list.',
            ],
            'scene_packet' => $scenePacket,
            'parent_scene_recipe' => $parentRecipe,
            'exchange_plan' => $plan ? [
                'id' => (int)$plan['id'],
                'label' => $plan['label'],
                'status' => $plan['status'],
                'is_current' => (bool)$plan['is_current'],
                'notes' => compact_text($plan['notes'], 500),
            ] : null,
            'exchange_summaries' => $summaries,
            'focused_exchange' => self::exchangePacket($exchange),
            'focused_exchange_recipe' => $currentExchangeRecipe,
            'saved_exchange_recipes' => $savedExchangeRecipes,
            'focused_exchange_recipes' => $savedExchangeRecipes,
            'exchange_recipe_templates' => $exchangeRecipeTemplates,
            'exchange_variables' => array_map(fn($variable) => [
                'id' => (int)$variable['id'],
                'type' => $variable['variable_type'],
                'key' => $variable['variable_key'],
                'value' => compact_text($variable['variable_value'], 500),
                'status' => $variable['status'],
            ], self::exchangeVariables((int)$exchange['id'], (int)($budget['variables'] ?? 8))),
            'current_exchange_dialogue' => $dialoguePacket,
            'nearby_exchange_context' => [
                'previous' => $previous ? self::exchangePacket($previous) : null,
                'next' => $next ? self::exchangePacket($next) : null,
            ],
            'action_policy_hint' => 'The parent scene recipe remains the macro pressure engine. Generate in chat first. Save approved exchange dialogue with saveExchangeDialogue, not saveDialogueVersion. Compile exchanges into full scene dialogue only when the user explicitly asks.',
        ];
    }

    public static function buildWritingPacket(int $sceneId, string $mode = 'thin'): array
    {
        $mode = in_array($mode, ['thin', 'normal', 'deep'], true) ? $mode : 'thin';
        $scene = self::findScene($sceneId);
        if (!$scene) {
            json_response(['ok' => false, 'error' => 'Scene not found', 'scene_id' => $sceneId], 404);
        }

        $budgetRaw = setting('context_budget_' . $mode);
        $budget = json_decode((string)$budgetRaw, true);
        if (!is_array($budget)) {
            $budget = ['rules' => 6, 'canon' => 8, 'context' => 4, 'dialogue_lines' => 16, 'recipes' => 0];
        }

        $sceneCharacters = self::sceneCharacters($sceneId);
        $characterNames = array_values(array_map(fn($c) => $c['name'], $sceneCharacters));
        $characterPackets = [];
        foreach ($sceneCharacters as $character) {
            $characterPackets[$character['name']] = [
                'id' => (int)$character['id'],
                'slug' => $character['slug'],
                'role' => $character['role_label'],
                'core_identity' => compact_text($character['core_identity'], $mode === 'deep' ? 1400 : 450),
                'scene_want' => compact_text($character['scene_want'] ?: $character['current_want'], 350),
                'tactic' => compact_text($character['tactic'], 300),
                'current_state' => compact_text($character['scene_current_state'] ?: $character['current_state'], 350),
                'fear_or_risk' => compact_text($character['risk_notes'] ?: $character['current_fear'], 350),
                'voice_notes' => compact_text($character['voice_notes'], 350),
                'do_not_write' => compact_text($character['do_not_write'], 400),
                'status' => $character['status'],
            ];
        }

        $activeRule = self::getActiveRuleSet();
        $rulesText = $activeRule ? preg_split('/\r?\n|(?<=\.)\s+/', (string)$activeRule['rules_text']) : [];
        $rules = [];
        foreach ($rulesText ?: [] as $rule) {
            $rule = trim((string)$rule);
            if ($rule !== '') {
                $rules[] = $rule;
            }
            if (count($rules) >= (int)($budget['rules'] ?? 6)) {
                break;
            }
        }

        $canon = self::canonItems($sceneId, $characterNames, (int)($budget['canon'] ?? 8));
        $canonPacket = array_map(fn($item) => [
            'entity_type' => $item['entity_type'],
            'entity_name' => $item['entity_name'],
            'key' => $item['item_key'],
            'value' => compact_text($item['item_value'], 700),
            'status' => $item['status'],
            'priority' => (int)$item['priority'],
        ], $canon);

        $contextItems = self::contextItems($sceneId, null, (int)($budget['context'] ?? 4));
        $contextPacket = array_map(fn($item) => [
            'type' => $item['item_type'],
            'title' => $item['title'],
            'body' => compact_text($item['body'], 650),
            'status' => $item['status'],
            'tags' => $item['tags'],
        ], $contextItems);

        $dialogue = self::latestDialogueLines($sceneId, (int)($budget['dialogue_lines'] ?? 16));
        $dialoguePacket = null;
        if ($dialogue) {
            $dialoguePacket = [
                'version' => [
                    'id' => (int)$dialogue['version']['id'],
                    'label' => $dialogue['version']['label'],
                    'created_at' => $dialogue['version']['created_at'],
                    'is_current' => (bool)$dialogue['version']['is_current'],
                ],
                'lines' => array_map(fn($line) => [
                    'id' => (int)$line['id'],
                    'order' => (int)$line['line_order'],
                    'speaker' => $line['speaker'],
                    'line' => $line['body'],
                    'stage_direction' => $line['stage_direction'],
                    'locked' => (bool)$line['is_locked'],
                    'beat' => $line['beat_label'],
                ], $dialogue['lines']),
            ];
        }

        $recipes = [];
        if (($budget['recipes'] ?? 0) > 0) {
            $recipeRows = self::getAllRecipes(true);
            foreach (array_slice($recipeRows, 0, (int)$budget['recipes']) as $recipe) {
                $recipes[] = [
                    'id' => (int)$recipe['id'],
                    'slug' => $recipe['slug'],
                    'title' => $recipe['title'],
                    'category' => $recipe['category'],
                    'summary' => compact_text($recipe['summary'], 350),
                    'abstract_beats' => json_decode((string)$recipe['abstract_beats_json'], true) ?: [],
                    'risk' => compact_text($recipe['risk_notes'], 250),
                ];
            }
        }

        $packet = [
            'ok' => true,
            'packet_type' => 'writing_packet',
            'mode' => $mode,
            'generated_at' => gmdate('c'),
            'project' => [
                'name' => setting('site_name', 'NBB Dialogue Studio'),
                'base_url' => setting('base_url', ''),
            ],
            'scene' => [
                'id' => (int)$scene['id'],
                'slug' => $scene['slug'],
                'title' => $scene['title'],
                'act_number' => $scene['act_number'] !== null ? (int)$scene['act_number'] : null,
                'scene_number' => $scene['scene_number'],
                'location' => $scene['location'],
                'summary' => compact_text($scene['summary'], $mode === 'deep' ? 1200 : 500),
                'pressure' => compact_text($scene['pressure'], 600),
                'emotional_core' => compact_text($scene['emotional_core'], 500),
                'public_witnesses' => compact_text($scene['public_witnesses'], 400),
                'evidence_object' => $scene['evidence_object'],
                'deadline' => $scene['deadline'],
                'exit_state' => compact_text($scene['exit_state'], 450),
                'song_trigger' => compact_text($scene['song_trigger'], 450),
                'status' => $scene['status'],
            ],
            'active_rule_set' => $activeRule ? [
                'id' => (int)$activeRule['id'],
                'slug' => $activeRule['slug'],
                'title' => $activeRule['title'],
                'rules' => $rules,
            ] : null,
            'characters' => $characterPackets,
            'canon' => $canonPacket,
            'context' => $contextPacket,
            'current_dialogue' => $dialoguePacket,
            'recipes' => $recipes,
            'action_policy_hint' => 'Generate in chat first. Save only when the user asks to save/canonise/lock. For recipe previews, tailor each recipe to this scene, not abstract A/B placeholders.',
        ];

        if ($mode === 'deep') {
            $packet['saved_recipe_previews'] = self::recipePreviews($sceneId, 20);
        }

        return $packet;
    }

    public static function parseDialogueText(string $text): array
    {
        $lines = preg_split('/\r?\n/', trim($text)) ?: [];
        $parsed = [];
        $currentSpeaker = null;
        foreach ($lines as $raw) {
            $line = trim($raw);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^([A-Z][A-Z0-9 .\'\-]{1,60})\s*:\s*(.+)$/iu', $line, $m)) {
                $currentSpeaker = trim($m[1]);
                $parsed[] = ['speaker' => ucwords(strtolower($currentSpeaker)), 'line' => trim($m[2])];
                continue;
            }
            if (preg_match('/^([A-Z][A-Z0-9 .\'\-]{1,60})$/iu', $line, $m)) {
                $currentSpeaker = trim($m[1]);
                continue;
            }
            if ($currentSpeaker) {
                $parsed[] = ['speaker' => ucwords(strtolower($currentSpeaker)), 'line' => $line];
            } else {
                $parsed[] = ['speaker' => 'Unknown', 'line' => $line];
            }
        }
        return $parsed;
    }

    public static function saveDialogueVersion(int $sceneId, ?int $recipeId, string $label, array $lines, string $createdBy = 'user', ?string $notes = null, bool $makeCurrent = true, ?string $sourcePrompt = null): int
    {
        self::ensureDialogueExchangeColumns();
        if ($makeCurrent) {
            execute_sql('UPDATE dialogue_versions SET is_current = 0 WHERE scene_id = ?', [$sceneId]);
        }
        $stmt = db()->prepare('INSERT INTO dialogue_versions (scene_id, recipe_id, label, created_by, notes, source_prompt, is_current) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$sceneId, $recipeId, $label, $createdBy, $notes, $sourcePrompt, $makeCurrent ? 1 : 0]);
        $versionId = (int)db()->lastInsertId();
        $insert = db()->prepare('INSERT INTO dialogue_lines (dialogue_version_id, scene_id, line_order, speaker, body, stage_direction, is_locked, beat_label, pressure_shift, status_shift, evidence_used, exchange_id, exchange_order, exchange_label, exchange_beat_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $order = 1;
        foreach ($lines as $line) {
            $speaker = self::normalizeDialogueSpeaker((string)($line['speaker'] ?? 'Unknown'));
            $body = trim((string)($line['line'] ?? $line['body'] ?? ''));
            if ($body === '') {
                continue;
            }
            $insert->execute([
                $versionId,
                $sceneId,
                (int)($line['order'] ?? $order),
                $speaker,
                $body,
                $line['stage_direction'] ?? null,
                !empty($line['locked']) ? 1 : 0,
                isset($line['beat']) || isset($line['beat_label']) ? compact_text((string)($line['beat'] ?? $line['beat_label']), 190) : null,
                $line['pressure_shift'] ?? null,
                $line['status_shift'] ?? null,
                $line['evidence_used'] ?? null,
                isset($line['exchange_id']) && $line['exchange_id'] !== '' ? (int)$line['exchange_id'] : null,
                isset($line['exchange_order']) && $line['exchange_order'] !== '' ? (int)$line['exchange_order'] : null,
                isset($line['exchange_label']) && $line['exchange_label'] !== '' ? (string)$line['exchange_label'] : null,
                isset($line['exchange_beat_id']) && $line['exchange_beat_id'] !== '' ? (int)$line['exchange_beat_id'] : null,
            ]);
            $order++;
        }
        return $versionId;
    }

    private static function normalizeDialogueSpeaker(string $speaker): string
    {
        $speaker = trim($speaker) ?: 'Unknown';
        $normalized = strtolower(preg_replace('/[^a-z0-9]+/i', ' ', $speaker) ?? $speaker);
        $normalized = trim(preg_replace('/\s+/', ' ', $normalized) ?? $normalized);
        if (in_array($normalized, ['stage direction', 'stage directions', 'stage', 'direction', 'directions'], true)) {
            return 'Stage Directions';
        }
        return $speaker;
    }

    public static function saveRecipePreview(int $sceneId, array $preview): int
    {
        $recipeId = null;
        if (!empty($preview['recipe_id']) && is_numeric((string)$preview['recipe_id'])) {
            $recipeId = (int)$preview['recipe_id'];
        } elseif (!empty($preview['recipe_slug'])) {
            $recipe = self::findRecipeBySlugOrId((string)$preview['recipe_slug']);
            $recipeId = $recipe ? (int)$recipe['id'] : null;
        }
        $stmt = db()->prepare('INSERT INTO recipe_previews (scene_id, recipe_id, recipe_slug, label, fit_label, fit_score, tailored_beats, pressure_path, sample_exchange, best_use, risk_notes, song_potential, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $sceneId,
            $recipeId,
            $preview['recipe_slug'] ?? null,
            (string)($preview['label'] ?? $preview['recipe_title'] ?? 'Recipe preview'),
            (string)($preview['fit_label'] ?? $preview['fit'] ?? 'Medium'),
            isset($preview['fit_score']) ? (int)$preview['fit_score'] : null,
            self::jsonOrText($preview['tailored_beats'] ?? null),
            self::jsonOrText($preview['pressure_path'] ?? null),
            self::jsonOrText($preview['sample_exchange'] ?? null),
            self::jsonOrText($preview['best_use'] ?? null),
            self::jsonOrText($preview['risk'] ?? $preview['risk_notes'] ?? null),
            (string)($preview['song_potential'] ?? ''),
            (string)($preview['created_by'] ?? 'gpt'),
        ]);
        $id = (int)db()->lastInsertId();
        self::logRevision('recipe_previews', $id, 'create', null, self::snapshotRecord('recipe_previews', $id), (string)($preview['created_by'] ?? 'gpt'), 'save-recipe-preview');
        return $id;
    }

    private static function jsonOrText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }
        return (string)$value;
    }

    private static function jsonField(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_array($value)) {
            return self::jsonOrText($value);
        }
        $text = trim((string)$value);
        if ($text === '') {
            return null;
        }
        if (($text[0] === '[' || $text[0] === '{') && json_decode($text, true) !== null) {
            return $text;
        }
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $text) ?: [])));
        return self::jsonOrText($lines ?: [$text]);
    }

    private static function basicStatus(string $status): string
    {
        return in_array($status, ['active', 'experimental', 'deprecated', 'locked'], true) ? $status : 'active';
    }

    private static function uniqueExchangeRecipeTemplateSlug(string $slug, ?int $ignoreId = null): string
    {
        $baseSlug = slugify($slug) ?: 'exchange-recipe-template';
        $candidate = $baseSlug;
        $counter = 2;
        while ($existing = row('SELECT id FROM exchange_recipe_templates WHERE slug = ?', [$candidate])) {
            if ($ignoreId !== null && (int)$existing['id'] === $ignoreId) {
                return $candidate;
            }
            $candidate = $baseSlug . '-' . $counter;
            $counter++;
        }
        return $candidate;
    }

    private static function duplicateTitle(string $value, string $fallback): string
    {
        $base = trim($value) !== '' ? trim($value) : $fallback;
        return preg_match('/\s+\(Copy(?:\s+\d+)?\)$/', $base) ? $base . ' 2' : $base . ' (Copy)';
    }

    private static function variableStatus(string $status): string
    {
        $allowed = ['active', 'experimental', 'deprecated', 'locked', 'scene_specific', 'arc_future', 'contradiction'];
        return in_array($status, $allowed, true) ? $status : 'active';
    }

    private static function exchangeRelationship(string $relationship): string
    {
        $allowed = ['starts', 'intensifies', 'complicates', 'reverses', 'delays', 'fulfills', 'transitions'];
        return in_array($relationship, $allowed, true) ? $relationship : 'intensifies';
    }

    private static function exchangePacket(array $exchange): array
    {
        return [
            'id' => (int)$exchange['id'],
            'plan_id' => (int)$exchange['plan_id'],
            'scene_id' => (int)$exchange['scene_id'],
            'order' => (int)$exchange['exchange_order'],
            'label' => $exchange['label'],
            'target_line_count' => $exchange['target_line_count'] !== null ? (int)$exchange['target_line_count'] : null,
            'summary' => compact_text($exchange['summary'], 500),
            'local_pressure' => compact_text($exchange['local_pressure'], 600),
            'emotional_core' => compact_text($exchange['emotional_core'], 500),
            'entry_state' => compact_text($exchange['entry_state'], 450),
            'exit_state' => compact_text($exchange['exit_state'], 450),
            'required_pivot' => compact_text($exchange['required_pivot'], 400),
            'evidence_object' => $exchange['evidence_object'],
            'public_witnesses' => compact_text($exchange['public_witnesses'], 350),
            'deadline' => $exchange['deadline'],
            'song_pressure' => compact_text($exchange['song_pressure'], 350),
            'status' => $exchange['status'],
        ];
    }

    private static function exchangeRecipePacket(?array $recipe): ?array
    {
        if (!$recipe) {
            return null;
        }
        return [
            'id' => (int)$recipe['id'],
            'exchange_id' => (int)$recipe['exchange_id'],
            'parent_scene_recipe_id' => $recipe['parent_scene_recipe_id'] !== null ? (int)$recipe['parent_scene_recipe_id'] : null,
            'parent_scene_recipe_title' => $recipe['parent_scene_recipe_title'] ?? null,
            'parent_scene_recipe_slug' => $recipe['parent_scene_recipe_slug'] ?? null,
            'template_id' => $recipe['template_id'] !== null ? (int)$recipe['template_id'] : null,
            'template_title' => $recipe['template_title'] ?? null,
            'template_slug' => $recipe['template_slug'] ?? null,
            'relationship_to_scene_recipe' => $recipe['relationship_to_scene_recipe'],
            'label' => $recipe['label'],
            'category' => $recipe['category'],
            'ui_prefix' => $recipe['ui_prefix'],
            'tone_intensity' => $recipe['tone_intensity'],
            'scene_modes' => json_decode((string)$recipe['scene_modes_json'], true) ?: [],
            'use_for' => compact_text($recipe['use_for'], 500),
            'beats' => json_decode((string)$recipe['beats_json'], true) ?: [],
            'required_pivot' => compact_text($recipe['required_pivot'], 400),
            'comedy_engine' => json_decode((string)$recipe['comedy_engine_json'], true) ?: [],
            'default_a_act' => $recipe['default_a_act'],
            'default_b_response' => $recipe['default_b_response'],
            'tailored_beats' => json_decode((string)$recipe['tailored_beats'], true) ?: $recipe['tailored_beats'],
            'pressure_path' => json_decode((string)$recipe['pressure_path'], true) ?: $recipe['pressure_path'],
            'risk_notes' => compact_text($recipe['risk_notes'], 450),
            'created_by' => $recipe['created_by'],
            'is_current' => (bool)$recipe['is_current'],
        ];
    }

    private static function exchangeRecipeTemplatePacket(array $template): array
    {
        return [
            'id' => (int)$template['id'],
            'slug' => $template['slug'],
            'title' => $template['title'],
            'label' => $template['label'],
            'category' => $template['category'],
            'ui_prefix' => $template['ui_prefix'],
            'tone_intensity' => $template['tone_intensity'],
            'scene_modes' => json_decode((string)$template['scene_modes_json'], true) ?: [],
            'use_for' => compact_text($template['use_for'], 500),
            'beats' => json_decode((string)$template['beats_json'], true) ?: [],
            'required_pivot' => compact_text($template['required_pivot'], 400),
            'comedy_engine' => json_decode((string)$template['comedy_engine_json'], true) ?: [],
            'default_a_act' => $template['default_a_act'],
            'default_b_response' => $template['default_b_response'],
            'risk_notes' => compact_text($template['risk_notes'], 350),
        ];
    }

    private static function promptBuilderPresetPacket(array $preset): array
    {
        $config = json_decode((string)($preset['config_json'] ?? '{}'), true);
        return [
            'id' => (int)$preset['id'],
            'name' => (string)$preset['name'],
            'description' => (string)($preset['description'] ?? ''),
            'config' => is_array($config) ? $config : [],
            'is_archived' => (bool)$preset['is_archived'],
            'created_by' => (string)($preset['created_by'] ?? ''),
            'created_at' => (string)($preset['created_at'] ?? ''),
            'updated_at' => (string)($preset['updated_at'] ?? ''),
        ];
    }

    private static function assertRevisionTable(string $table): void
    {
        if (!array_key_exists($table, self::REVISION_COLUMNS)) {
            throw new RuntimeException('Revision history is not enabled for table: ' . $table);
        }
    }

    private static function restorableSnapshot(string $table, array $record): array
    {
        self::assertRevisionTable($table);
        $snapshot = [];
        foreach (self::REVISION_COLUMNS[$table] as $column) {
            $snapshot[$column] = $record[$column] ?? null;
        }
        return $snapshot;
    }

    private static function canonicalJson(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?: '{}';
    }

    private static function revisionLabel(string $table, ?array $snapshot): string
    {
        if (!$snapshot) {
            return $table;
        }
        foreach (['title', 'name', 'label', 'slug', 'item_key'] as $key) {
            if (!empty($snapshot[$key])) {
                return (string)$snapshot[$key];
            }
        }
        if ($table === 'scene_characters') {
            return 'Scene ' . (string)($snapshot['scene_id'] ?? '?') . ' / Character ' . (string)($snapshot['character_id'] ?? '?');
        }
        return $table;
    }
    public static function ensureSongTables(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        self::ensureRevisionTables();
        execute_sql(
            'CREATE TABLE IF NOT EXISTS songs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(190) NOT NULL UNIQUE,
                title VARCHAR(190) NOT NULL,
                status ENUM("active","experimental","deprecated","locked","archived") NOT NULL DEFAULT "active",
                song_type VARCHAR(80) NULL,
                dramatic_function LONGTEXT NULL,
                summary LONGTEXT NULL,
                hook VARCHAR(255) NULL,
                style_notes LONGTEXT NULL,
                key_signature VARCHAR(40) NULL,
                tempo VARCHAR(80) NULL,
                meter VARCHAR(40) NULL,
                chord_notes LONGTEXT NULL,
                motif_notes LONGTEXT NULL,
                reprise_of_song_id INT NULL,
                per_song_instructions LONGTEXT NULL,
                created_by VARCHAR(80) DEFAULT "user",
                source_label VARCHAR(190) NULL,
                current_version_id INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_songs_status (status),
                INDEX idx_songs_slug (slug),
                INDEX idx_songs_title (title),
                CONSTRAINT fk_songs_reprise FOREIGN KEY (reprise_of_song_id) REFERENCES songs(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS song_scene_blocks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                scene_id INT NOT NULL,
                song_id INT NOT NULL,
                block_order INT NOT NULL DEFAULT 100,
                label VARCHAR(190) NULL,
                placement_note LONGTEXT NULL,
                status ENUM("active","experimental","deprecated","locked","archived") NOT NULL DEFAULT "active",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_song_scene_block_song_scene (scene_id, song_id),
                INDEX idx_song_scene_blocks_scene (scene_id, block_order),
                INDEX idx_song_scene_blocks_song (song_id),
                CONSTRAINT fk_song_scene_blocks_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE,
                CONSTRAINT fk_song_scene_blocks_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS song_plans (
                id INT AUTO_INCREMENT PRIMARY KEY,
                song_id INT NOT NULL,
                scene_id INT NULL,
                plan_version INT NOT NULL DEFAULT 1,
                title VARCHAR(190) NOT NULL,
                premise LONGTEXT NULL,
                dramatic_function LONGTEXT NULL,
                structure_json LONGTEXT NULL,
                singers_json LONGTEXT NULL,
                rhyme_strategy LONGTEXT NULL,
                chord_strategy LONGTEXT NULL,
                notes LONGTEXT NULL,
                source_prompt LONGTEXT NULL,
                created_by VARCHAR(80) DEFAULT "user",
                is_current TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_song_plans_song (song_id, is_current),
                INDEX idx_song_plans_scene (scene_id),
                CONSTRAINT fk_song_plans_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE,
                CONSTRAINT fk_song_plans_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS song_versions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                song_id INT NOT NULL,
                scene_id INT NULL,
                label VARCHAR(190) NOT NULL,
                created_by VARCHAR(80) DEFAULT "user",
                source_prompt LONGTEXT NULL,
                notes LONGTEXT NULL,
                is_current TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_song_versions_song (song_id, is_current),
                INDEX idx_song_versions_scene (scene_id, created_at),
                CONSTRAINT fk_song_versions_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE,
                CONSTRAINT fk_song_versions_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS song_lines (
                id INT AUTO_INCREMENT PRIMARY KEY,
                song_version_id INT NOT NULL,
                song_id INT NOT NULL,
                scene_id INT NULL,
                line_order INT NOT NULL,
                line_key VARCHAR(80) NOT NULL,
                row_type ENUM("marker","lyric","chord","note") NOT NULL DEFAULT "lyric",
                section_label VARCHAR(190) NULL,
                singer VARCHAR(190) NULL,
                chord_text VARCHAR(255) NULL,
                lyric_text LONGTEXT NULL,
                marker_text VARCHAR(190) NULL,
                notes LONGTEXT NULL,
                syllable_count INT NULL,
                rhyme_label VARCHAR(80) NULL,
                is_locked TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_song_lines_version (song_version_id, line_order),
                INDEX idx_song_lines_song (song_id, line_order),
                INDEX idx_song_lines_key (song_id, line_key),
                INDEX idx_song_lines_locked (is_locked),
                CONSTRAINT fk_song_lines_version FOREIGN KEY (song_version_id) REFERENCES song_versions(id) ON DELETE CASCADE,
                CONSTRAINT fk_song_lines_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE,
                CONSTRAINT fk_song_lines_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS song_line_keys (
                id INT AUTO_INCREMENT PRIMARY KEY,
                line_key VARCHAR(80) NOT NULL,
                song_id INT NOT NULL,
                scene_id INT NULL,
                song_version_id INT NOT NULL,
                song_line_id INT NOT NULL,
                line_order INT NOT NULL,
                row_type VARCHAR(40) NOT NULL DEFAULT "lyric",
                singer VARCHAR(190) NULL,
                lyric_text LONGTEXT NULL,
                is_current TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_song_line_key_line (song_line_id),
                UNIQUE KEY uq_song_line_key_version (song_version_id, line_key),
                INDEX idx_song_line_keys_key (song_id, line_key),
                INDEX idx_song_line_keys_song_current (song_id, is_current, line_order),
                CONSTRAINT fk_song_line_keys_line FOREIGN KEY (song_line_id) REFERENCES song_lines(id) ON DELETE CASCADE,
                CONSTRAINT fk_song_line_keys_version FOREIGN KEY (song_version_id) REFERENCES song_versions(id) ON DELETE CASCADE,
                CONSTRAINT fk_song_line_keys_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE,
                CONSTRAINT fk_song_line_keys_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS song_line_alternates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                song_id INT NOT NULL,
                line_key VARCHAR(80) NOT NULL,
                option_type ENUM("original","alternate") NOT NULL DEFAULT "alternate",
                label VARCHAR(190) NULL,
                lyric_text LONGTEXT NOT NULL,
                chord_text VARCHAR(255) NULL,
                notes LONGTEXT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_by VARCHAR(80) DEFAULT "user",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_song_line_alternates_line (song_id, line_key, is_active, sort_order),
                INDEX idx_song_line_alternates_type (option_type, is_active),
                CONSTRAINT fk_song_line_alternates_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS song_rhyme_palettes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(190) NOT NULL UNIQUE,
                title VARCHAR(190) NOT NULL,
                palette_text LONGTEXT NOT NULL,
                category VARCHAR(120) DEFAULT "songwriting",
                source_notes LONGTEXT NULL,
                sort_order INT NOT NULL DEFAULT 100,
                is_system TINYINT(1) NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_by VARCHAR(80) DEFAULT "user",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_song_rhyme_palettes_active (is_active, sort_order),
                INDEX idx_song_rhyme_palettes_slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS song_recipe_templates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(190) NOT NULL UNIQUE,
                title VARCHAR(190) NOT NULL,
                label VARCHAR(255) NULL,
                category VARCHAR(120) DEFAULT "song_lyric_recipe",
                use_for LONGTEXT NULL,
                structure_json LONGTEXT NULL,
                beats_json LONGTEXT NULL,
                rhyme_guidance LONGTEXT NULL,
                chord_guidance LONGTEXT NULL,
                dramatic_use LONGTEXT NULL,
                risk_notes LONGTEXT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_song_recipe_templates_active (is_active),
                INDEX idx_song_recipe_templates_slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS song_recipes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                song_id INT NOT NULL,
                template_id INT NULL,
                label VARCHAR(255) NOT NULL,
                category VARCHAR(120) DEFAULT "song_lyric_recipe",
                use_for LONGTEXT NULL,
                structure_json LONGTEXT NULL,
                beats_json LONGTEXT NULL,
                rhyme_guidance LONGTEXT NULL,
                chord_guidance LONGTEXT NULL,
                dramatic_use LONGTEXT NULL,
                tailored_notes LONGTEXT NULL,
                risk_notes LONGTEXT NULL,
                created_by VARCHAR(80) DEFAULT "gpt",
                is_current TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_song_recipes_song (song_id, is_current),
                INDEX idx_song_recipes_template (template_id),
                CONSTRAINT fk_song_recipes_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE,
                CONSTRAINT fk_song_recipes_template FOREIGN KEY (template_id) REFERENCES song_recipe_templates(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS song_audio_files (
                id INT AUTO_INCREMENT PRIMARY KEY,
                song_id INT NOT NULL,
                storage_path VARCHAR(255) NOT NULL,
                original_filename VARCHAR(255) NOT NULL,
                mime_type VARCHAR(120) NULL,
                file_size_bytes INT NULL,
                duration_seconds DECIMAL(10,2) NULL,
                label VARCHAR(190) NULL,
                notes LONGTEXT NULL,
                intended_use VARCHAR(190) NULL,
                sort_order INT NOT NULL DEFAULT 0,
                status ENUM("active","reference","scratch","archived") NOT NULL DEFAULT "active",
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_by VARCHAR(80) DEFAULT "user",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_song_audio_files_song (song_id, is_active, sort_order),
                CONSTRAINT fk_song_audio_files_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        self::seedDefaultSongRhymePalettes();
        self::seedDefaultSongRecipeTemplates();
        $ensured = true;
    }

    private static function seedDefaultSongRhymePalettes(): void
    {
        $palettes = [
            [
                'broadway-clean-couplets',
                'Broadway clean couplets',
                "Pattern: AABB or xA xA end rhymes.\nUse perfect rhyme for the clearest emotional buttons.\nUse slant rhyme inside setup lines so the verse still sounds conversational.\nKeep the title or hook word on a strong beat.\nBest for: readable exposition, vows, declarations, and scene-ending buttons.",
                'musical_theatre',
                'Synthesized from exact/perfect rhyme, imperfect rhyme, and end-rhyme practice.',
                10,
            ],
            [
                'want-song-lift',
                'Want-song lift',
                "Pattern: ABCB in verses, then AABB or repeated hook rhyme in the chorus.\nLet the first lines speak plainly; make the last line of each phrase rhyme.\nTighten rhymes as the want becomes clearer.\nUse brighter vowel sounds on the chorus hook.\nBest for: I-want songs, self-revelation, and upward emotional motion.",
                'musical_theatre',
                'Uses end rhyme, repeated hook rhyme, and vowel color.',
                20,
            ],
            [
                'argument-duet-mirror',
                'Argument duet mirror',
                "Pattern: ABAB or mirrored couplets by speaker.\nGive each singer a rhyme family, then let the other singer steal or twist it.\nUse slant rhyme when the argument is unresolved; use exact rhyme when someone lands a point.\nRepeat syntax with changed subtext.\nBest for: duets, negotiations, reversals, and public/private contradiction.",
                'musical_theatre',
                'Combines alternating rhyme schemes with slant/exact rhyme contrast.',
                30,
            ],
            [
                'comic-patter-ladder',
                'Comic patter ladder',
                "Pattern: dense internal rhyme plus short AABB end rhymes.\nStack internal echoes before the line ending.\nUse multisyllable rhymes for speed and surprise.\nEscalate examples from normal to impossible.\nBest for: list songs, status comedy, public embarrassment, and fast reversals.",
                'comedy',
                'Grounded in internal rhyme and multisyllabic comic lyric practice.',
                40,
            ],
            [
                'chorus-crowd-anthem',
                'Chorus crowd anthem',
                "Pattern: repeated hook line with AAAA, xAAA, or call-and-response rhyme.\nFavor simple open vowel rhymes the ensemble can sing clearly.\nUse exact rhyme on the hook, slant rhyme on supporting lines.\nKeep consonants crisp for group diction.\nBest for: patrons, ensemble judgment, rally moments, and communal pressure.",
                'ensemble',
                'Uses end rhyme, refrain structure, assonance, and consonance.',
                50,
            ],
            [
                'bittersweet-slant',
                'Bittersweet slant',
                "Pattern: ABCB or loose couplets with near rhyme.\nMatch vowels or final consonants instead of forcing perfect rhyme.\nLet one imperfect rhyme stay unresolved until the emotional turn.\nUse softer consonants and longer vowels.\nBest for: regret, tenderness, denial, dread, and morally complicated longing.",
                'dramatic',
                'Based on imperfect rhyme, assonance, and consonance.',
                60,
            ],
            [
                'reprise-callback',
                'Reprise callback',
                "Pattern: reuse the earlier song's rhyme sounds, then change the final rhyme.\nKeep two familiar rhyme anchors so the audience remembers the first song.\nBreak the expected rhyme at the moment the character has changed.\nQuote the old hook only when its meaning has turned.\nBest for: reprises, callbacks, reversals, and changed vows.",
                'structure',
                'Uses repeated rhyme sounds and controlled variation.',
                70,
            ],
            [
                'turn-button-release',
                'Turn-and-button release',
                "Pattern: loose setup lines, then one tight perfect-rhyme couplet.\nAvoid heavy rhyme until the decision or joke lands.\nUse internal rhyme to accelerate into the turn.\nMake the final word playable, singable, and specific.\nBest for: late-scene turns, blackout buttons, hard choices, and comic snaps.",
                'dramatic',
                'Combines internal rhyme, loose slant setup, and exact-rhyme buttoning.',
                80,
            ],
        ];
        $stmt = db()->prepare(
            'INSERT IGNORE INTO song_rhyme_palettes (slug, title, palette_text, category, source_notes, sort_order, is_system, is_active, created_by)
             VALUES (?, ?, ?, ?, ?, ?, 1, 1, "system")'
        );
        foreach ($palettes as $palette) {
            $stmt->execute($palette);
        }
    }

    private static function seedDefaultSongRecipeTemplates(): void
    {
        $templates = [
            ['i_want_song', 'I Want Song', '[SONG] I Want Song', 'musical_theatre', 'Early number that names a character desire, dissatisfaction, or impossible pull.', ['verse', 'pre-chorus', 'chorus'], ['Name the ordinary world', 'Let the want break through', 'Raise the impossible cost', 'Land on a singable thesis/hook'], 'Use clear desire language, playable verbs, and a hook that can recur as motive.', 'Simple tonic/subdominant/dominant language is fine; prioritize singability over clever harmony.', 'Establishes the motor that the plot will test.', 'Risk: announcing desire without conflict or dramatic pressure.'],
            ['pressure_duet', 'Pressure Duet', '[SONG] Pressure Duet', 'musical_theatre', 'Two characters sing competing wants while the scene pressure tightens.', ['verse A', 'verse B', 'counterpoint', 'shared hook'], ['A states the public version of the want', 'B exposes the private contradiction', 'Both repeat the hook with different meaning', 'The final line changes the negotiation'], 'Use mirrored phrases, slant rhyme, and repeated syntax with changed subtext.', 'Optional alternating chord color between singers; keep sections easy to parse.', 'Turns dialogue conflict into musical argument.', 'Risk: duet becomes two monologues instead of pressure exchange.'],
            ['comic_list_song', 'Comic List Song', '[SONG] Comic List Song', 'comedy', 'Fast escalating list song driven by status, logistics, or public embarrassment.', ['setup', 'list build', 'turn', 'button'], ['Set a precise comic rule', 'Escalate examples by consequence', 'Break the rule once', 'End with a clean button or reversal'], 'Use internal rhyme, clean stresses, and list items that reveal character.', 'Rhythmic patter works best with stable harmonic support.', 'Converts farce mechanics into a repeatable comic engine.', 'Risk: clever list without story movement.'],
        ];
        $stmt = db()->prepare(
            'INSERT IGNORE INTO song_recipe_templates (slug, title, label, category, use_for, structure_json, beats_json, rhyme_guidance, chord_guidance, dramatic_use, risk_notes, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        foreach ($templates as $template) {
            $stmt->execute([
                $template[0], $template[1], $template[2], $template[3], $template[4],
                self::jsonOrText($template[5]), self::jsonOrText($template[6]), $template[7], $template[8], $template[9], $template[10],
            ]);
        }
    }

    public static function getAllSongs(bool $includeArchived = false): array
    {
        self::ensureSongTables();
        $where = $includeArchived ? '' : 'WHERE s.status <> "archived" ';
        return rows(
            'SELECT s.*, COUNT(DISTINCT ssb.scene_id) AS assigned_scene_count
             FROM songs s
             LEFT JOIN song_scene_blocks ssb ON ssb.song_id = s.id AND ssb.status <> "archived"
             ' . $where . '
             GROUP BY s.id
             ORDER BY s.updated_at DESC, s.title ASC'
        );
    }

    public static function getSongRhymePalettes(bool $includeInactive = false): array
    {
        self::ensureSongTables();
        $where = $includeInactive ? '' : 'WHERE is_active = 1 ';
        return rows(
            'SELECT * FROM song_rhyme_palettes ' . $where . 'ORDER BY sort_order ASC, title ASC, id ASC'
        );
    }

    public static function findSongRhymePalette(int $paletteId): ?array
    {
        self::ensureSongTables();
        if ($paletteId <= 0) {
            return null;
        }

        return row('SELECT * FROM song_rhyme_palettes WHERE id = ?', [$paletteId]);
    }

    public static function saveSongRhymePalette(array $data, string $createdBy = 'web-ui'): int
    {
        self::ensureSongTables();
        self::ensureRevisionTables();
        $paletteText = trim((string)($data['palette_text'] ?? $data['rhyme_palette'] ?? ''));
        if ($paletteText === '') {
            throw new RuntimeException('Rhyme palette text is required.');
        }

        $id = (int)($data['id'] ?? $data['palette_id'] ?? 0);
        $title = trim((string)($data['title'] ?? $data['palette_title'] ?? ''));
        if ($title === '') {
            $paletteLines = preg_split('/\r?\n/', $paletteText) ?: [];
            $firstLine = trim((string)($paletteLines[0] ?? ''));
            $title = $firstLine !== '' ? mb_substr($firstLine, 0, 80) : 'Custom rhyme palette';
        }

        $baseSlug = slugify($title) ?: 'rhyme-palette';
        $slug = $baseSlug;
        $counter = 2;
        while ($existing = row('SELECT id FROM song_rhyme_palettes WHERE slug = ?', [$slug])) {
            if ((int)$existing['id'] === $id) {
                break;
            }
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        $before = $id > 0 ? self::snapshotRecord('song_rhyme_palettes', $id) : null;
        $existing = $id > 0 ? row('SELECT * FROM song_rhyme_palettes WHERE id = ?', [$id]) : null;
        $isSystem = $existing ? (int)$existing['is_system'] : (int)($data['is_system'] ?? 0);
        $isActive = array_key_exists('is_active', $data) ? (int)!empty($data['is_active']) : 1;
        $values = [
            $slug,
            $title,
            $paletteText,
            trim((string)($data['category'] ?? 'songwriting')) ?: 'songwriting',
            trim((string)($data['source_notes'] ?? '')) ?: null,
            (int)($data['sort_order'] ?? ($existing['sort_order'] ?? 100)),
            $isSystem,
            $isActive,
            $createdBy,
        ];

        if ($existing) {
            $stmt = db()->prepare('UPDATE song_rhyme_palettes SET slug=?, title=?, palette_text=?, category=?, source_notes=?, sort_order=?, is_system=?, is_active=?, created_by=? WHERE id=?');
            $stmt->execute(array_merge($values, [$id]));
        } else {
            $stmt = db()->prepare('INSERT INTO song_rhyme_palettes (slug, title, palette_text, category, source_notes, sort_order, is_system, is_active, created_by) VALUES (?,?,?,?,?,?,?,?,?)');
            $stmt->execute($values);
            $id = (int)db()->lastInsertId();
        }

        self::logRevision('song_rhyme_palettes', $id, $before ? 'update' : 'create', $before, self::snapshotRecord('song_rhyme_palettes', $id), $createdBy, 'song-rhyme-palette');
        return $id;
    }

    public static function deleteSongRhymePalette(int $paletteId, string $createdBy = 'web-ui'): void
    {
        self::ensureSongTables();
        self::ensureRevisionTables();
        if ($paletteId <= 0) {
            throw new RuntimeException('Choose a rhyme palette to delete.');
        }

        $existing = row('SELECT id FROM song_rhyme_palettes WHERE id = ?', [$paletteId]);
        if (!$existing) {
            throw new RuntimeException('Rhyme palette not found.');
        }

        $before = self::snapshotRecord('song_rhyme_palettes', $paletteId);
        execute_sql('UPDATE song_rhyme_palettes SET is_active = 0, created_by = ? WHERE id = ?', [$createdBy, $paletteId]);
        self::logRevision('song_rhyme_palettes', $paletteId, 'update', $before, self::snapshotRecord('song_rhyme_palettes', $paletteId), $createdBy, 'song-rhyme-palette', null, 'Soft-deleted rhyme palette from chooser.');
    }

    public static function findSongBySlugTitleOrId(string|int|null $selector): ?array
    {
        self::ensureSongTables();
        if ($selector === null || $selector === '') {
            return null;
        }
        if (is_numeric((string)$selector)) {
            return row('SELECT * FROM songs WHERE id = ?', [(int)$selector]);
        }
        $value = trim((string)$selector);
        $song = row('SELECT * FROM songs WHERE slug = ? OR title = ? ORDER BY FIELD(status,"active","locked","experimental","deprecated","archived"), id DESC LIMIT 1', [$value, $value]);
        if ($song) {
            return $song;
        }
        return row('SELECT * FROM songs WHERE title LIKE ? ORDER BY FIELD(status,"active","locked","experimental","deprecated","archived"), updated_at DESC LIMIT 1', ['%' . $value . '%']);
    }

    public static function saveSong(array $data, string $createdBy = 'web-ui'): int
    {
        self::ensureSongTables();
        self::ensureRevisionTables();
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            throw new RuntimeException('Song title is required.');
        }
        $slug = trim((string)($data['slug'] ?? '')) ?: slugify($title);
        $existing = row('SELECT id FROM songs WHERE slug = ?', [$slug]);
        $songId = $existing ? (int)$existing['id'] : (int)($data['song_id'] ?? $data['id'] ?? 0);
        $before = $songId > 0 ? self::snapshotRecord('songs', $songId) : null;
        $status = self::songStatus((string)($data['status'] ?? 'active'));
        $reprise = self::findSongBySlugTitleOrId($data['reprise_of_song_id'] ?? $data['reprise_of'] ?? null);
        $values = [
            $slug,
            $title,
            $status,
            trim((string)($data['song_type'] ?? '')) ?: null,
            trim((string)($data['dramatic_function'] ?? $data['song_function'] ?? '')),
            trim((string)($data['summary'] ?? $data['central_want'] ?? $data['song_moment'] ?? '')),
            trim((string)($data['hook'] ?? $data['hook_phrase'] ?? '')),
            trim((string)($data['style_notes'] ?? $data['musical_style'] ?? '')),
            trim((string)($data['key_signature'] ?? $data['key'] ?? '')),
            trim((string)($data['tempo'] ?? $data['tempo_feel'] ?? '')),
            trim((string)($data['meter'] ?? '')),
            trim((string)($data['chord_notes'] ?? $data['chord_language'] ?? '')),
            trim((string)($data['motif_notes'] ?? $data['rhyme_palette'] ?? '')),
            $reprise ? (int)$reprise['id'] : null,
            trim((string)($data['per_song_instructions'] ?? $data['song_instructions'] ?? '')),
            $createdBy,
            trim((string)($data['source_label'] ?? '')) ?: null,
        ];
        if ($songId > 0 && row('SELECT id FROM songs WHERE id = ?', [$songId])) {
            $stmt = db()->prepare('UPDATE songs SET slug=?, title=?, status=?, song_type=?, dramatic_function=?, summary=?, hook=?, style_notes=?, key_signature=?, tempo=?, meter=?, chord_notes=?, motif_notes=?, reprise_of_song_id=?, per_song_instructions=?, created_by=?, source_label=? WHERE id=?');
            $stmt->execute(array_merge($values, [$songId]));
        } else {
            $stmt = db()->prepare('INSERT INTO songs (slug, title, status, song_type, dramatic_function, summary, hook, style_notes, key_signature, tempo, meter, chord_notes, motif_notes, reprise_of_song_id, per_song_instructions, created_by, source_label) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title), status=VALUES(status), song_type=VALUES(song_type), dramatic_function=VALUES(dramatic_function), summary=VALUES(summary), hook=VALUES(hook), style_notes=VALUES(style_notes), key_signature=VALUES(key_signature), tempo=VALUES(tempo), meter=VALUES(meter), chord_notes=VALUES(chord_notes), motif_notes=VALUES(motif_notes), reprise_of_song_id=VALUES(reprise_of_song_id), per_song_instructions=VALUES(per_song_instructions), source_label=VALUES(source_label)');
            $stmt->execute($values);
            $songId = (int)db()->lastInsertId();
            if ($songId <= 0) {
                $songId = (int)(row('SELECT id FROM songs WHERE slug = ?', [$slug])['id'] ?? 0);
            }
        }
        if ($songId > 0) {
            self::logRevision('songs', $songId, $before ? 'update' : 'create', $before, self::snapshotRecord('songs', $songId), $createdBy, 'song');
        }
        return $songId;
    }

    public static function deleteSongFully(int $songId, string $createdBy = 'web-ui'): array
    {
        self::ensureSongTables();
        self::ensureRevisionTables();
        if ($songId <= 0) {
            throw new RuntimeException('Choose a song to delete.');
        }

        $song = row('SELECT * FROM songs WHERE id = ?', [$songId]);
        if (!$song) {
            throw new RuntimeException('Song not found.');
        }

        $pdo = db();
        $counts = [];
        try {
            $pdo->beginTransaction();
            $batchId = self::createChangeBatch(
                'Deleted song: ' . (string) ($song['title'] ?? ('#' . $songId)),
                $createdBy,
                'song-delete',
                'Deleted song and all direct song references from sister-site song setup.'
            );
            self::logRevision('songs', $songId, 'delete', $song, null, $createdBy, 'song-delete', $batchId, 'Deleted song and direct dependent records.');

            $dependentDeletes = [
                'song_line_keys' => 'DELETE FROM song_line_keys WHERE song_id = ?',
                'song_line_alternates' => 'DELETE FROM song_line_alternates WHERE song_id = ?',
                'song_lines' => 'DELETE FROM song_lines WHERE song_id = ?',
                'song_versions' => 'DELETE FROM song_versions WHERE song_id = ?',
                'song_plans' => 'DELETE FROM song_plans WHERE song_id = ?',
                'song_recipes' => 'DELETE FROM song_recipes WHERE song_id = ?',
                'song_audio_files' => 'DELETE FROM song_audio_files WHERE song_id = ?',
                'song_scene_blocks' => 'DELETE FROM song_scene_blocks WHERE song_id = ?',
            ];

            foreach ($dependentDeletes as $table => $sql) {
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$songId]);
                $counts[$table] = $stmt->rowCount();
            }

            $stmt = $pdo->prepare('UPDATE songs SET reprise_of_song_id = NULL WHERE reprise_of_song_id = ?');
            $stmt->execute([$songId]);
            $counts['songs_reprise_links_cleared'] = $stmt->rowCount();

            $stmt = $pdo->prepare('DELETE FROM songs WHERE id = ?');
            $stmt->execute([$songId]);
            $counts['songs'] = $stmt->rowCount();

            if ($counts['songs'] !== 1) {
                throw new RuntimeException('Song delete did not complete.');
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        return $counts;
    }

    public static function saveSongPlan(int $songId, array $plan, string $createdBy = 'gpt-v2', bool $makeCurrent = true): int
    {
        self::ensureSongTables();
        if (!self::findSongBySlugTitleOrId($songId)) {
            throw new RuntimeException('Song not found.');
        }
        $sceneId = isset($plan['scene_id']) && (int)$plan['scene_id'] > 0 ? (int)$plan['scene_id'] : null;
        $next = (int)(row('SELECT MAX(plan_version) AS max_version FROM song_plans WHERE song_id = ?', [$songId])['max_version'] ?? 0) + 1;
        if ($makeCurrent) {
            execute_sql('UPDATE song_plans SET is_current = 0 WHERE song_id = ?', [$songId]);
        }
        $stmt = db()->prepare('INSERT INTO song_plans (song_id, scene_id, plan_version, title, premise, dramatic_function, structure_json, singers_json, rhyme_strategy, chord_strategy, notes, source_prompt, created_by, is_current) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $structure = self::normalizeSongPlanStructure($plan['structure'] ?? $plan['sections'] ?? $plan['section_map'] ?? []);
        $singers = $plan['singers'] ?? $plan['characters'] ?? [];
        $planNotes = trim((string)($plan['notes'] ?? ''));
        $approvalStatus = trim((string)($plan['approval_status'] ?? ''));
        if ($approvalStatus !== '') {
            $planNotes = self::appendSongPlanNote($planNotes, 'Approval status', $approvalStatus);
        }
        foreach (['motif_plan' => 'Motif plan', 'character_turn' => 'Character turn'] as $noteKey => $noteLabel) {
            $noteValue = trim((string)($plan[$noteKey] ?? ''));
            if ($noteValue !== '') {
                $planNotes = self::appendSongPlanNote($planNotes, $noteLabel, $noteValue);
            }
        }
        $stmt->execute([
            $songId,
            $sceneId,
            $next,
            trim((string)($plan['title'] ?? $plan['plan_title'] ?? 'Song plan v' . $next)),
            trim((string)($plan['premise'] ?? $plan['summary'] ?? $plan['brainstorm_notes'] ?? $plan['song_moment'] ?? '')),
            trim((string)($plan['dramatic_function'] ?? $plan['song_function'] ?? $plan['song_moment'] ?? '')),
            self::jsonOrText($structure),
            self::jsonOrText($singers),
            trim((string)($plan['rhyme_strategy'] ?? $plan['rhyme_plan'] ?? '')),
            trim((string)($plan['chord_strategy'] ?? $plan['chord_notes'] ?? $plan['chord_plan'] ?? '')),
            $planNotes,
            trim((string)($plan['source_prompt'] ?? '')),
            $createdBy,
            $makeCurrent ? 1 : 0,
        ]);
        $id = (int)db()->lastInsertId();
        self::logRevision('song_plans', $id, 'create', null, self::snapshotRecord('song_plans', $id), $createdBy, 'song-plan');
        return $id;
    }

    public static function currentSongPlan(int $songId): ?array
    {
        self::ensureSongTables();
        return row('SELECT * FROM song_plans WHERE song_id = ? ORDER BY is_current DESC, plan_version DESC, id DESC LIMIT 1', [$songId]);
    }

    // LOCKED_SONG_LINE_CHANGED is enforced by GPT v2 before saving a new lyric version when locked rows differ.
    public static function saveSongLyrics(int $songId, array|string $lines, string $label, string $createdBy = 'gpt-v2', ?int $sceneId = null, ?string $notes = null, bool $makeCurrent = true, ?string $sourcePrompt = null): int
    {
        self::ensureSongTables();
        $song = self::findSongBySlugTitleOrId($songId);
        if (!$song) {
            throw new RuntimeException('Song not found.');
        }
        $normalized = is_string($lines) ? self::parseSongText($lines) : self::normalizeSongLines($lines);
        if (!$normalized) {
            throw new RuntimeException('No song lyric lines found.');
        }
        $pdo = db();
        try {
            $pdo->beginTransaction();
            if ($makeCurrent) {
                execute_sql('UPDATE song_versions SET is_current = 0 WHERE song_id = ?', [$songId]);
                execute_sql('UPDATE song_line_keys SET is_current = 0 WHERE song_id = ?', [$songId]);
            }
            $stmt = $pdo->prepare('INSERT INTO song_versions (song_id, scene_id, label, created_by, source_prompt, notes, is_current) VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$songId, $sceneId, $label, $createdBy, $sourcePrompt, $notes, $makeCurrent ? 1 : 0]);
            $versionId = (int)$pdo->lastInsertId();
            $lineInsert = $pdo->prepare('INSERT INTO song_lines (song_version_id, song_id, scene_id, line_order, line_key, row_type, section_label, singer, chord_text, lyric_text, marker_text, notes, syllable_count, rhyme_label, is_locked) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $keyInsert = $pdo->prepare('INSERT INTO song_line_keys (line_key, song_id, scene_id, song_version_id, song_line_id, line_order, row_type, singer, lyric_text, is_current) VALUES (?,?,?,?,?,?,?,?,?,?)');
            $order = 1;
            $seen = [];
            foreach ($normalized as $line) {
                $lineKey = self::normalizeSongLineKey((string)($line['line_key'] ?? ''));
                if ($lineKey === '' || isset($seen[$lineKey])) {
                    $lineKey = self::newSongLineKey();
                }
                $seen[$lineKey] = true;
                $rowType = self::songRowType((string)($line['row_type'] ?? 'lyric'));
                $lineOrder = (int)($line['order'] ?? $order);
                $lineInsert->execute([
                    $versionId,
                    $songId,
                    $sceneId,
                    $lineOrder,
                    $lineKey,
                    $rowType,
                    trim((string)($line['section_label'] ?? '')) ?: null,
                    trim((string)($line['singer'] ?? $line['speaker'] ?? '')) ?: null,
                    trim((string)($line['chord_text'] ?? $line['chords'] ?? '')) ?: null,
                    trim((string)($line['lyric_text'] ?? $line['line'] ?? $line['body'] ?? '')),
                    trim((string)($line['marker_text'] ?? $line['marker'] ?? '')) ?: null,
                    trim((string)($line['notes'] ?? '')) ?: null,
                    isset($line['syllable_count']) && $line['syllable_count'] !== '' ? (int)$line['syllable_count'] : null,
                    trim((string)($line['rhyme_label'] ?? '')) ?: null,
                    !empty($line['locked']) || !empty($line['is_locked']) ? 1 : 0,
                ]);
                $lineId = (int)$pdo->lastInsertId();
                $keyInsert->execute([
                    $lineKey,
                    $songId,
                    $sceneId,
                    $versionId,
                    $lineId,
                    $lineOrder,
                    $rowType,
                    trim((string)($line['singer'] ?? $line['speaker'] ?? '')) ?: null,
                    trim((string)($line['lyric_text'] ?? $line['line'] ?? $line['body'] ?? '')),
                    $makeCurrent ? 1 : 0,
                ]);
                if (array_key_exists('alternate_original_body', $line) || array_key_exists('alternates', $line)) {
                    $original = trim((string)($line['alternate_original_body'] ?? '')) ?: trim((string)($line['lyric_text'] ?? $line['line'] ?? $line['body'] ?? ''));
                    self::ensureSongLineOriginalOption($songId, $lineKey, $original, (string)($line['chord_text'] ?? ''), $createdBy);
                    if (isset($line['alternates']) && is_array($line['alternates'])) {
                        self::saveSongLineAlternates($songId, $lineKey, $line['alternates'], $createdBy);
                    }
                }
                $order++;
            }
            if ($makeCurrent) {
                execute_sql('UPDATE songs SET current_version_id = ? WHERE id = ?', [$versionId, $songId]);
            }
            self::logRevision('song_versions', $versionId, 'create', null, self::snapshotRecord('song_versions', $versionId), $createdBy, 'song-lyrics');
            $pdo->commit();
            return $versionId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function latestSongVersion(int $songId, int $limit = 300): array
    {
        self::ensureSongTables();
        $version = row('SELECT * FROM song_versions WHERE song_id = ? ORDER BY is_current DESC, created_at DESC, id DESC LIMIT 1', [$songId]);
        if (!$version) {
            return [];
        }
        self::ensureSongLineKeys((int)$version['id']);
        $lines = rows('SELECT * FROM song_lines WHERE song_version_id = ? ORDER BY line_order ASC, id ASC LIMIT ' . (int)$limit, [(int)$version['id']]);
        return ['version' => $version, 'lines' => $lines];
    }

    public static function songVersions(int $songId, int $limit = 30): array
    {
        self::ensureSongTables();
        return rows('SELECT * FROM song_versions WHERE song_id = ? ORDER BY is_current DESC, created_at DESC, id DESC LIMIT ' . (int)$limit, [$songId]);
    }

    public static function getSongVersion(int $versionId): ?array
    {
        self::ensureSongTables();
        $version = row('SELECT * FROM song_versions WHERE id = ?', [$versionId]);
        if (!$version) {
            return null;
        }
        self::ensureSongLineKeys($versionId);
        $version['lines'] = rows('SELECT * FROM song_lines WHERE song_version_id = ? ORDER BY line_order ASC, id ASC', [$versionId]);
        return $version;
    }

    public static function setCurrentSongVersion(int $songId, int $versionId, string $createdBy = 'web-ui'): void
    {
        self::ensureSongTables();
        $version = row('SELECT * FROM song_versions WHERE id = ? AND song_id = ?', [$versionId, $songId]);
        if (!$version) {
            throw new RuntimeException('Song version not found.');
        }
        $beforeSong = self::snapshotRecord('songs', $songId);
        execute_sql('UPDATE song_versions SET is_current = 0 WHERE song_id = ?', [$songId]);
        execute_sql('UPDATE song_versions SET is_current = 1 WHERE id = ?', [$versionId]);
        execute_sql('UPDATE song_line_keys SET is_current = 0 WHERE song_id = ?', [$songId]);
        execute_sql('UPDATE song_line_keys SET is_current = 1 WHERE song_version_id = ?', [$versionId]);
        execute_sql('UPDATE songs SET current_version_id = ? WHERE id = ?', [$versionId, $songId]);
        self::logRevision('songs', $songId, 'update', $beforeSong, self::snapshotRecord('songs', $songId), $createdBy, 'song-version', null, 'Set current song version.');
    }

    public static function ensureSongLineKeys(int $versionId): void
    {
        self::ensureSongTables();
        $version = row('SELECT * FROM song_versions WHERE id = ?', [$versionId]);
        if (!$version) {
            return;
        }
        $lines = rows('SELECT sl.* FROM song_lines sl LEFT JOIN song_line_keys slk ON slk.song_line_id = sl.id WHERE sl.song_version_id = ? AND slk.id IS NULL ORDER BY sl.line_order ASC, sl.id ASC', [$versionId]);
        if (!$lines) {
            return;
        }
        $insert = db()->prepare('INSERT INTO song_line_keys (line_key, song_id, scene_id, song_version_id, song_line_id, line_order, row_type, singer, lyric_text, is_current) VALUES (?,?,?,?,?,?,?,?,?,?)');
        foreach ($lines as $line) {
            $lineKey = self::normalizeSongLineKey((string)$line['line_key']) ?: self::newSongLineKey();
            $insert->execute([$lineKey, (int)$line['song_id'], $line['scene_id'] !== null ? (int)$line['scene_id'] : null, $versionId, (int)$line['id'], (int)$line['line_order'], (string)$line['row_type'], $line['singer'], $line['lyric_text'], !empty($version['is_current']) ? 1 : 0]);
        }
    }

    public static function songLineAlternates(int $songId, array $lineKeys): array
    {
        self::ensureSongTables();
        $keys = array_values(array_filter(array_map(fn($key) => self::normalizeSongLineKey((string)$key), $lineKeys)));
        if (!$keys) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $rows = rows('SELECT * FROM song_line_alternates WHERE song_id = ? AND is_active = 1 AND line_key IN (' . $placeholders . ') ORDER BY line_key ASC, FIELD(option_type,"original","alternate"), sort_order ASC, id ASC', array_merge([$songId], $keys));
        $map = [];
        foreach ($rows as $row) {
            $map[(string)$row['line_key']][] = $row;
        }
        return $map;
    }

    public static function saveSongLineAlternate(int $songId, string $lineKey, array $alternate, string $createdBy = 'gpt-v2'): int
    {
        self::ensureSongTables();
        $lineKey = self::normalizeSongLineKey($lineKey);
        $lyric = trim((string)($alternate['lyric_text'] ?? $alternate['alternate_text'] ?? $alternate['line'] ?? $alternate['body'] ?? ''));
        if ($lineKey === '' || $lyric === '') {
            throw new RuntimeException('Line key and alternate lyric are required.');
        }
        $id = (int)($alternate['id'] ?? 0);
        $before = $id > 0 ? self::snapshotRecord('song_line_alternates', $id) : null;
        if ($id > 0 && row('SELECT id FROM song_line_alternates WHERE id = ? AND song_id = ?', [$id, $songId])) {
            $stmt = db()->prepare('UPDATE song_line_alternates SET label=?, lyric_text=?, chord_text=?, notes=?, sort_order=?, is_active=? WHERE id=? AND song_id=?');
            $stmt->execute([
                trim((string)($alternate['label'] ?? '')) ?: null,
                $lyric,
                trim((string)($alternate['chord_text'] ?? $alternate['alternate_chord_text'] ?? $alternate['chords'] ?? '')) ?: null,
                trim((string)($alternate['notes'] ?? '')) ?: null,
                (int)($alternate['sort_order'] ?? 1),
                empty($alternate['delete']) ? 1 : 0,
                $id,
                $songId,
            ]);
        } else {
            $stmt = db()->prepare('INSERT INTO song_line_alternates (song_id, line_key, option_type, label, lyric_text, chord_text, notes, sort_order, is_active, created_by) VALUES (?, ?, "alternate", ?, ?, ?, ?, ?, 1, ?)');
            $stmt->execute([$songId, $lineKey, trim((string)($alternate['label'] ?? '')) ?: null, $lyric, trim((string)($alternate['chord_text'] ?? $alternate['alternate_chord_text'] ?? $alternate['chords'] ?? '')) ?: null, trim((string)($alternate['notes'] ?? '')) ?: null, (int)($alternate['sort_order'] ?? 1), $createdBy]);
            $id = (int)db()->lastInsertId();
        }
        self::logRevision('song_line_alternates', $id, $before ? 'update' : 'create', $before, self::snapshotRecord('song_line_alternates', $id), $createdBy, 'song-line-alternate');
        return $id;
    }

    private static function ensureSongLineOriginalOption(int $songId, string $lineKey, string $lyric, string $chordText, string $createdBy): void
    {
        $lineKey = self::normalizeSongLineKey($lineKey);
        $lyric = trim($lyric);
        if ($lineKey === '' || $lyric === '') {
            return;
        }
        $existing = row('SELECT id FROM song_line_alternates WHERE song_id = ? AND line_key = ? AND option_type = "original" AND is_active = 1 ORDER BY id ASC LIMIT 1', [$songId, $lineKey]);
        if ($existing) {
            return;
        }
        $stmt = db()->prepare('INSERT INTO song_line_alternates (song_id, line_key, option_type, label, lyric_text, chord_text, sort_order, is_active, created_by) VALUES (?, ?, "original", ?, ?, ?, 0, 1, ?)');
        $stmt->execute([$songId, $lineKey, 'Original line', $lyric, trim($chordText) ?: null, $createdBy]);
    }

    private static function saveSongLineAlternates(int $songId, string $lineKey, array $alternates, string $createdBy): void
    {
        $sort = 1;
        foreach ($alternates as $alternate) {
            if (!is_array($alternate)) {
                continue;
            }
            $alternate['sort_order'] = $sort;
            self::saveSongLineAlternate($songId, $lineKey, $alternate, $createdBy);
            if (empty($alternate['delete']) && trim((string)($alternate['lyric_text'] ?? $alternate['line'] ?? $alternate['body'] ?? '')) !== '') {
                $sort++;
            }
        }
    }

    public static function setSongLineLock(int $lineId, bool $locked, string $createdBy = 'gpt-v2'): array
    {
        self::ensureSongTables();
        $line = row('SELECT * FROM song_lines WHERE id = ?', [$lineId]);
        if (!$line) {
            throw new RuntimeException('Song line not found.');
        }
        $before = self::snapshotRecord('song_lines', $lineId);
        execute_sql('UPDATE song_lines SET is_locked = ? WHERE id = ?', [$locked ? 1 : 0, $lineId]);
        self::logRevision('song_lines', $lineId, 'update', $before, self::snapshotRecord('song_lines', $lineId), $createdBy, 'song-line-lock');
        return row('SELECT * FROM song_lines WHERE id = ?', [$lineId]) ?: [];
    }

    public static function setSongLineLockByKey(int $songId, string $lineKey, bool $locked, string $createdBy = 'gpt-v2'): array
    {
        self::ensureSongTables();
        $line = row('SELECT * FROM song_lines WHERE song_id = ? AND line_key = ? ORDER BY song_version_id DESC, id DESC LIMIT 1', [$songId, self::normalizeSongLineKey($lineKey)]);
        if (!$line) {
            throw new RuntimeException('Song line not found.');
        }
        return self::setSongLineLock((int)$line['id'], $locked, $createdBy);
    }

    public static function getSongRecipeTemplates(bool $activeOnly = true): array
    {
        self::ensureSongTables();
        $sql = 'SELECT * FROM song_recipe_templates ' . ($activeOnly ? 'WHERE is_active = 1 ' : '') . 'ORDER BY category, title';
        return rows($sql);
    }

    public static function findSongRecipeTemplateBySlugOrId(string|int|null $template): ?array
    {
        self::ensureSongTables();
        if ($template === null || $template === '') {
            return null;
        }
        if (is_numeric((string)$template)) {
            return row('SELECT * FROM song_recipe_templates WHERE id = ?', [(int)$template]);
        }
        return row('SELECT * FROM song_recipe_templates WHERE slug = ?', [(string)$template]);
    }

    public static function saveSongRecipeTemplate(array $template, string $createdBy = 'gpt-v2'): int
    {
        self::ensureSongTables();
        $title = trim((string)($template['title'] ?? $template['label'] ?? ''));
        if ($title === '') {
            throw new RuntimeException('Song recipe template title is required.');
        }
        $slug = trim((string)($template['slug'] ?? '')) ?: slugify($title);
        $existing = row('SELECT id FROM song_recipe_templates WHERE slug = ?', [$slug]);
        $id = $existing ? (int)$existing['id'] : 0;
        $before = $id > 0 ? self::snapshotRecord('song_recipe_templates', $id) : null;
        $values = [
            $slug,
            $title,
            trim((string)($template['label'] ?? $title)),
            trim((string)($template['category'] ?? 'song_lyric_recipe')),
            trim((string)($template['use_for'] ?? '')),
            self::jsonOrText($template['structure'] ?? $template['structure_json'] ?? []),
            self::jsonOrText($template['beats'] ?? $template['beats_json'] ?? []),
            trim((string)($template['rhyme_guidance'] ?? '')),
            trim((string)($template['chord_guidance'] ?? '')),
            trim((string)($template['dramatic_use'] ?? '')),
            trim((string)($template['risk_notes'] ?? '')),
            !array_key_exists('is_active', $template) || !empty($template['is_active']) ? 1 : 0,
        ];
        $stmt = db()->prepare('INSERT INTO song_recipe_templates (slug,title,label,category,use_for,structure_json,beats_json,rhyme_guidance,chord_guidance,dramatic_use,risk_notes,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title), label=VALUES(label), category=VALUES(category), use_for=VALUES(use_for), structure_json=VALUES(structure_json), beats_json=VALUES(beats_json), rhyme_guidance=VALUES(rhyme_guidance), chord_guidance=VALUES(chord_guidance), dramatic_use=VALUES(dramatic_use), risk_notes=VALUES(risk_notes), is_active=VALUES(is_active)');
        $stmt->execute($values);
        if ($id <= 0) {
            $id = (int)(row('SELECT id FROM song_recipe_templates WHERE slug = ?', [$slug])['id'] ?? 0);
        }
        self::logRevision('song_recipe_templates', $id, $before ? 'update' : 'create', $before, self::snapshotRecord('song_recipe_templates', $id), $createdBy, 'song-recipe-template');
        return $id;
    }

    public static function saveSongRecipe(int $songId, array $recipe, string $createdBy = 'gpt-v2', bool $makeCurrent = true): int
    {
        self::ensureSongTables();
        if ($makeCurrent) {
            execute_sql('UPDATE song_recipes SET is_current = 0 WHERE song_id = ?', [$songId]);
        }
        $template = self::findSongRecipeTemplateBySlugOrId($recipe['template_id'] ?? $recipe['template_slug'] ?? null);
        $label = trim((string)($recipe['label'] ?? $recipe['title'] ?? ($template['title'] ?? 'Song lyric recipe')));
        $stmt = db()->prepare('INSERT INTO song_recipes (song_id, template_id, label, category, use_for, structure_json, beats_json, rhyme_guidance, chord_guidance, dramatic_use, tailored_notes, risk_notes, created_by, is_current) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $songId,
            $template ? (int)$template['id'] : null,
            $label,
            trim((string)($recipe['category'] ?? ($template['category'] ?? 'song_lyric_recipe'))),
            trim((string)($recipe['use_for'] ?? ($template['use_for'] ?? ''))),
            self::jsonOrText($recipe['structure'] ?? $recipe['structure_json'] ?? json_decode((string)($template['structure_json'] ?? '[]'), true) ?: []),
            self::jsonOrText($recipe['beats'] ?? $recipe['beats_json'] ?? json_decode((string)($template['beats_json'] ?? '[]'), true) ?: []),
            trim((string)($recipe['rhyme_guidance'] ?? ($template['rhyme_guidance'] ?? ''))),
            trim((string)($recipe['chord_guidance'] ?? ($template['chord_guidance'] ?? ''))),
            trim((string)($recipe['dramatic_use'] ?? ($template['dramatic_use'] ?? ''))),
            trim((string)($recipe['tailored_notes'] ?? $recipe['notes'] ?? '')),
            trim((string)($recipe['risk_notes'] ?? ($template['risk_notes'] ?? ''))),
            $createdBy,
            $makeCurrent ? 1 : 0,
        ]);
        $id = (int)db()->lastInsertId();
        self::logRevision('song_recipes', $id, 'create', null, self::snapshotRecord('song_recipes', $id), $createdBy, 'song-recipe');
        return $id;
    }

    public static function songRecipes(int $songId): array
    {
        self::ensureSongTables();
        return rows('SELECT sr.*, srt.title AS template_title, srt.slug AS template_slug FROM song_recipes sr LEFT JOIN song_recipe_templates srt ON srt.id = sr.template_id WHERE sr.song_id = ? ORDER BY sr.is_current DESC, sr.created_at DESC, sr.id DESC', [$songId]);
    }

    public static function songAudioFiles(int $songId, bool $includeArchived = false): array
    {
        self::ensureSongTables();
        $where = $includeArchived ? 'song_id = ?' : 'song_id = ? AND is_active = 1 AND status <> "archived"';
        return rows('SELECT * FROM song_audio_files WHERE ' . $where . ' ORDER BY sort_order ASC, created_at DESC, id DESC', [$songId]);
    }

    public static function saveSongAudioFile(int $songId, array $file, string $createdBy = 'web-ui'): int
    {
        self::ensureSongTables();
        $storagePath = trim((string)($file['storage_path'] ?? ''));
        $original = trim((string)($file['original_filename'] ?? ''));
        if ($storagePath === '' || $original === '') {
            throw new RuntimeException('Audio storage path and original filename are required.');
        }
        $stmt = db()->prepare('INSERT INTO song_audio_files (song_id, storage_path, original_filename, mime_type, file_size_bytes, duration_seconds, label, notes, intended_use, sort_order, status, is_active, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $songId,
            $storagePath,
            $original,
            trim((string)($file['mime_type'] ?? '')) ?: null,
            isset($file['file_size_bytes']) ? (int)$file['file_size_bytes'] : null,
            isset($file['duration_seconds']) && $file['duration_seconds'] !== '' ? (float)$file['duration_seconds'] : null,
            trim((string)($file['label'] ?? '')) ?: null,
            trim((string)($file['notes'] ?? '')) ?: null,
            trim((string)($file['intended_use'] ?? '')) ?: null,
            (int)($file['sort_order'] ?? 0),
            self::songAudioStatus((string)($file['status'] ?? 'active')),
            empty($file['is_active']) && array_key_exists('is_active', $file) ? 0 : 1,
            $createdBy,
        ]);
        $id = (int)db()->lastInsertId();
        self::logRevision('song_audio_files', $id, 'create', null, self::snapshotRecord('song_audio_files', $id), $createdBy, 'song-audio');
        return $id;
    }

    public static function updateSongAudioFile(int $audioId, array $data, string $createdBy = 'web-ui'): int
    {
        self::ensureSongTables();
        $audio = row('SELECT * FROM song_audio_files WHERE id = ?', [$audioId]);
        if (!$audio) {
            throw new RuntimeException('Audio file not found.');
        }
        $before = self::snapshotRecord('song_audio_files', $audioId);
        $stmt = db()->prepare('UPDATE song_audio_files SET label=?, notes=?, intended_use=?, sort_order=?, status=?, is_active=? WHERE id=?');
        $stmt->execute([
            trim((string)($data['label'] ?? $audio['label'] ?? '')) ?: null,
            trim((string)($data['notes'] ?? $audio['notes'] ?? '')) ?: null,
            trim((string)($data['intended_use'] ?? $audio['intended_use'] ?? '')) ?: null,
            (int)($data['sort_order'] ?? $audio['sort_order'] ?? 0),
            self::songAudioStatus((string)($data['status'] ?? $audio['status'] ?? 'active')),
            empty($data['is_active']) && array_key_exists('is_active', $data) ? 0 : 1,
            $audioId,
        ]);
        self::logRevision('song_audio_files', $audioId, 'update', $before, self::snapshotRecord('song_audio_files', $audioId), $createdBy, 'song-audio');
        return $audioId;
    }

    public static function archiveSongAudioFile(int $audioId, string $createdBy = 'web-ui'): int
    {
        self::ensureSongTables();
        $audio = row('SELECT * FROM song_audio_files WHERE id = ?', [$audioId]);
        if (!$audio) {
            throw new RuntimeException('Audio file not found.');
        }
        $before = self::snapshotRecord('song_audio_files', $audioId);
        execute_sql('UPDATE song_audio_files SET status = "archived", is_active = 0 WHERE id = ?', [$audioId]);
        self::logRevision('song_audio_files', $audioId, 'update', $before, self::snapshotRecord('song_audio_files', $audioId), $createdBy, 'song-audio', null, 'Archived audio metadata without deleting the file.');
        return $audioId;
    }

    public static function assignSongToScene(int $songId, int $sceneId, array $data = [], string $createdBy = 'web-ui'): int
    {
        self::ensureSongTables();
        if (!self::findScene($sceneId)) {
            throw new RuntimeException('Scene not found.');
        }
        if (!self::findSongBySlugTitleOrId($songId)) {
            throw new RuntimeException('Song not found.');
        }
        $existing = row('SELECT id FROM song_scene_blocks WHERE song_id = ? AND scene_id = ?', [$songId, $sceneId]);
        $blockId = $existing ? (int)$existing['id'] : 0;
        $before = $blockId > 0 ? self::snapshotRecord('song_scene_blocks', $blockId) : null;
        $order = isset($data['block_order']) && (int)$data['block_order'] > 0 ? (int)$data['block_order'] : 0;
        if ($order <= 0 && isset($data['after_exchange_id']) && (int)$data['after_exchange_id'] > 0) {
            $afterExchange = row('SELECT exchange_order FROM scene_exchanges WHERE id = ? AND scene_id = ?', [(int)$data['after_exchange_id'], $sceneId]);
            if ($afterExchange) {
                $order = ((int)$afterExchange['exchange_order'] * 100) + 50;
            }
        }
        if ($order <= 0) {
            $order = self::nextSongBlockOrder($sceneId);
        }
        if ($blockId > 0) {
            $stmt = db()->prepare('UPDATE song_scene_blocks SET block_order=?, label=?, placement_note=?, status=? WHERE id=?');
            $stmt->execute([$order, trim((string)($data['label'] ?? '')) ?: null, trim((string)($data['placement_note'] ?? '')) ?: null, self::songStatus((string)($data['status'] ?? 'active')), $blockId]);
        } else {
            $stmt = db()->prepare('INSERT INTO song_scene_blocks (scene_id, song_id, block_order, label, placement_note, status) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$sceneId, $songId, $order, trim((string)($data['label'] ?? '')) ?: null, trim((string)($data['placement_note'] ?? '')) ?: null, self::songStatus((string)($data['status'] ?? 'active'))]);
            $blockId = (int)db()->lastInsertId();
        }
        self::logRevision('song_scene_blocks', $blockId, $before ? 'update' : 'create', $before, self::snapshotRecord('song_scene_blocks', $blockId), $createdBy, 'song-scene-block');
        return $blockId;
    }

    public static function songBlocksForScene(int $sceneId): array
    {
        self::ensureSongTables();
        return rows('SELECT ssb.*, s.title AS song_title, s.slug AS song_slug, s.song_type, s.dramatic_function, s.hook, s.status AS song_status, s.current_version_id FROM song_scene_blocks ssb JOIN songs s ON s.id = ssb.song_id WHERE ssb.scene_id = ? AND ssb.status <> "archived" ORDER BY ssb.block_order ASC, ssb.id ASC', [$sceneId]);
    }

    public static function sceneScriptBlocks(int $sceneId, ?array $exchanges = null): array
    {
        self::ensureSongTables();
        if ($exchanges === null) {
            $plan = self::currentExchangePlan($sceneId);
            $exchanges = $plan ? (self::exchangePlanWithExchanges((int)$plan['id'])['exchanges'] ?? []) : [];
        }
        $items = [];
        foreach ($exchanges as $exchange) {
            $items[] = ['type' => 'exchange', 'sort_key' => (int)$exchange['exchange_order'] * 100, 'exchange' => $exchange];
        }
        foreach (self::songBlocksForScene($sceneId) as $block) {
            $items[] = ['type' => 'song', 'sort_key' => (int)$block['block_order'], 'song_block' => $block];
        }
        usort($items, fn(array $a, array $b) => [$a['sort_key'], $a['type'] === 'song' ? 1 : 0] <=> [$b['sort_key'], $b['type'] === 'song' ? 1 : 0]);
        return $items;
    }

    public static function moveSongBlock(int $blockId, string $direction, string $createdBy = 'web-ui'): array
    {
        self::ensureSongTables();
        $block = row('SELECT * FROM song_scene_blocks WHERE id = ?', [$blockId]);
        if (!$block) {
            throw new RuntimeException('Song scene block not found.');
        }
        $items = self::sceneScriptBlocks((int)$block['scene_id']);
        $index = null;
        foreach ($items as $i => $item) {
            if (($item['type'] ?? '') === 'song' && (int)$item['song_block']['id'] === $blockId) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            throw new RuntimeException('Song scene block is not visible in this scene.');
        }
        $target = $direction === 'up' ? $index - 1 : $index + 1;
        if (!isset($items[$target])) {
            return row('SELECT ssb.*, s.title AS song_title FROM song_scene_blocks ssb JOIN songs s ON s.id = ssb.song_id WHERE ssb.id = ?', [$blockId]) ?: $block;
        }
        $moved = $items[$index];
        array_splice($items, $index, 1);
        array_splice($items, $target, 0, [$moved]);
        self::renumberSongBlocksFromItems((int)$block['scene_id'], $items, $createdBy);
        return row('SELECT ssb.*, s.title AS song_title FROM song_scene_blocks ssb JOIN songs s ON s.id = ssb.song_id WHERE ssb.id = ?', [$blockId]) ?: $block;
    }

    private static function renumberSongBlocksFromItems(int $sceneId, array $items, string $createdBy): void
    {
        $gapSongs = [];
        $prevExchangeOrder = 0;
        $batchId = self::createChangeBatch('Song scene block reorder', $createdBy, 'song-script', 'Moved a song between scene script blocks.');
        $assignGap = function (array $songs, int $prev, ?int $next) use ($batchId, $createdBy): void {
            $count = count($songs);
            if ($count === 0) {
                return;
            }
            if ($next !== null && $next > $prev) {
                $step = max(1, (int)floor(($next - $prev) / ($count + 1)));
                for ($i = 0; $i < $count; $i++) {
                    $newOrder = $prev + ($step * ($i + 1));
                    $id = (int)$songs[$i]['song_block']['id'];
                    $before = self::snapshotRecord('song_scene_blocks', $id);
                    execute_sql('UPDATE song_scene_blocks SET block_order = ? WHERE id = ?', [$newOrder, $id]);
                    self::logRevision('song_scene_blocks', $id, 'update', $before, self::snapshotRecord('song_scene_blocks', $id), $createdBy, 'song-script', $batchId, 'Moved song block.');
                }
                return;
            }
            for ($i = 0; $i < $count; $i++) {
                $newOrder = $prev + (($i + 1) * 100);
                $id = (int)$songs[$i]['song_block']['id'];
                $before = self::snapshotRecord('song_scene_blocks', $id);
                execute_sql('UPDATE song_scene_blocks SET block_order = ? WHERE id = ?', [$newOrder, $id]);
                self::logRevision('song_scene_blocks', $id, 'update', $before, self::snapshotRecord('song_scene_blocks', $id), $createdBy, 'song-script', $batchId, 'Moved song block.');
            }
        };
        foreach ($items as $item) {
            if (($item['type'] ?? '') === 'song') {
                $gapSongs[] = $item;
                continue;
            }
            $nextExchangeOrder = (int)$item['sort_key'];
            $assignGap($gapSongs, $prevExchangeOrder, $nextExchangeOrder);
            $gapSongs = [];
            $prevExchangeOrder = $nextExchangeOrder;
        }
        $assignGap($gapSongs, $prevExchangeOrder, null);
    }

    private static function nextSongBlockOrder(int $sceneId): int
    {
        $exchangeMax = row('SELECT MAX(exchange_order) AS max_order FROM scene_exchanges WHERE scene_id = ?', [$sceneId]);
        $songMax = row('SELECT MAX(block_order) AS max_order FROM song_scene_blocks WHERE scene_id = ?', [$sceneId]);
        return max((int)($exchangeMax['max_order'] ?? 0) * 100, (int)($songMax['max_order'] ?? 0)) + 100;
    }

    public static function buildSongPacket(int $songId, string $mode = 'thin', ?int $sceneId = null): array
    {
        self::ensureSongTables();
        $song = self::findSongBySlugTitleOrId($songId);
        if (!$song) {
            throw new RuntimeException('Song not found.');
        }
        $assigned = rows('SELECT ssb.*, sc.title AS scene_title, sc.slug AS scene_slug FROM song_scene_blocks ssb JOIN scenes sc ON sc.id = ssb.scene_id WHERE ssb.song_id = ? AND ssb.status <> "archived" ORDER BY ssb.block_order ASC', [$songId]);
        if ($sceneId === null && $assigned) {
            $sceneId = (int)$assigned[0]['scene_id'];
        }
        $version = self::latestSongVersion($songId, $mode === 'deep' ? 600 : 300);
        $lineKeys = array_values(array_filter(array_map(fn($line) => (string)($line['line_key'] ?? ''), $version['lines'] ?? [])));
        $alternates = $lineKeys ? self::songLineAlternates($songId, $lineKeys) : [];
        $scenePacket = $sceneId ? self::buildWritingPacket($sceneId, $mode === 'deep' ? 'normal' : 'thin') : null;
        if ($scenePacket) {
            $scenePacket['recipes'] = [];
            unset($scenePacket['saved_recipe_previews']);
            $scenePacket['song_packet_note'] = 'Scene packet is included as song-writing context only. Scene recipes are not song lyric recipes.';
        }
        return [
            'packet_type' => 'song_writing_packet',
            'mode' => $mode,
            'generated_at' => gmdate('c'),
            'song_recipe_scope' => [
                'source_of_truth' => 'song_recipe_templates and song_recipes',
                'template_field' => 'song_recipe_templates',
                'saved_recipe_field' => 'song_recipes',
                'save_operations' => ['song.recipe_template.save', 'song.recipe.save'],
                'note' => 'Song lyric recipes are stored separately from scene recipes and exchange recipes. Do not use recipe.list or exchange.recipe_templates.list for song lyric recipes.',
            ],
            'song' => self::songPacket($song),
            'assigned_scenes' => array_map(fn($row) => [
                'scene_id' => (int)$row['scene_id'],
                'scene_title' => (string)$row['scene_title'],
                'block_id' => (int)$row['id'],
                'block_order' => (int)$row['block_order'],
                'label' => $row['label'],
                'placement_note' => $row['placement_note'],
            ], $assigned),
            'scene_packet' => $scenePacket,
            'current_plan' => self::songPlanPacket(self::currentSongPlan($songId)),
            'versions' => array_map(fn($songVersion) => [
                'id' => (int)$songVersion['id'],
                'label' => (string)$songVersion['label'],
                'created_at' => (string)$songVersion['created_at'],
                'is_current' => (bool)$songVersion['is_current'],
                'notes' => compact_text($songVersion['notes'] ?? '', 300),
            ], self::songVersions($songId, 30)),
            'current_version' => empty($version) ? null : [
                'id' => (int)$version['version']['id'],
                'label' => (string)$version['version']['label'],
                'created_at' => (string)$version['version']['created_at'],
                'line_count' => count($version['lines']),
                'lines' => array_map(fn($line) => self::songLinePacket($line, $alternates[(string)$line['line_key']] ?? []), $version['lines']),
            ],
            'audio_files' => array_map(fn($audio) => self::songAudioPacket($audio), self::songAudioFiles($songId)),
            'song_recipes' => array_map(fn($recipe) => self::songRecipePacket($recipe), self::songRecipes($songId)),
            'song_recipe_templates' => array_map(fn($template) => self::songRecipeTemplatePacket($template), self::getSongRecipeTemplates(true)),
            'action_policy_hint' => 'Use locked lyric lines exactly as returned. Regenerate unlocked lines only. Save approved lyrics with song.lyrics.save, line locks with song.line_lock.save, alternates with song.line_alternate.save, and song lyric recipe templates with song.recipe_template.save.',
        ];
    }

    public static function buildSongScenePacket(int $sceneId, string $mode = 'thin'): array
    {
        self::ensureSongTables();
        $scene = self::findScene($sceneId);
        if (!$scene) {
            throw new RuntimeException('Scene not found.');
        }
        $plan = self::currentExchangePlan($sceneId);
        $exchangePlan = $plan ? self::exchangePlanWithExchanges((int)$plan['id']) : null;
        $exchanges = is_array($exchangePlan['exchanges'] ?? null) ? $exchangePlan['exchanges'] : [];
        return [
            'packet_type' => 'song_scene_packet',
            'scene' => [
                'id' => (int)$scene['id'],
                'slug' => (string)$scene['slug'],
                'title' => (string)$scene['title'],
                'summary' => compact_text($scene['summary'], 700),
                'song_trigger' => compact_text($scene['song_trigger'], 500),
            ],
            'script_blocks' => self::sceneScriptBlocks($sceneId, $exchanges),
            'songs' => array_map(fn($block) => self::songPacket(row('SELECT * FROM songs WHERE id = ?', [(int)$block['song_id']]) ?: []), self::songBlocksForScene($sceneId)),
            'exchange_plan' => $exchangePlan ? [
                'id' => (int)$exchangePlan['id'],
                'label' => (string)$exchangePlan['label'],
                'exchange_count' => count($exchanges),
            ] : null,
            'song_recipe_templates' => array_map(fn($template) => self::songRecipeTemplatePacket($template), self::getSongRecipeTemplates(true)),
            'action_policy_hint' => 'Use this packet to decide where a song belongs between exchanges. Save placement with song.scene.assign or song.block.move after approval.',
        ];
    }

    public static function parseSongText(string $text): array
    {
        $lines = [];
        $section = '';
        $singer = '';
        $order = 1;
        foreach (preg_split('/\r?\n/', $text) ?: [] as $raw) {
            $line = trim($raw);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^\[([^\]]+)\]$/', $line, $match)) {
                $label = trim($match[1]);
                $isSection = preg_match('/\b(verse|chorus|pre[- ]?chorus|bridge|intro|outro|tag|reprise|finale|button)\b/i', $label) === 1;
                if ($isSection) {
                    $section = $label;
                } else {
                    $singer = $label;
                }
                $lines[] = ['order' => $order++, 'row_type' => 'marker', 'section_label' => $isSection ? $label : $section, 'singer' => $isSection ? null : $label, 'marker_text' => '[' . $label . ']', 'lyric_text' => '', 'locked' => false];
                continue;
            }
            $lines[] = ['order' => $order++, 'row_type' => 'lyric', 'section_label' => $section, 'singer' => $singer, 'lyric_text' => $line, 'locked' => false];
        }
        return $lines;
    }

    public static function parseSongQuickEditText(string $text): array
    {
        $lines = [];
        $warnings = [];
        $section = '';
        $singer = '';
        $pendingSinger = '';
        $pendingSingerHadLyric = false;
        $sawBlank = false;
        $order = 1;

        foreach (preg_split('/\r?\n/', $text) ?: [] as $lineNumber => $raw) {
            $line = trim($raw);
            if ($line === '') {
                $sawBlank = true;
                continue;
            }

            if (preg_match('/^\[([^\]]+)\]$/', $line, $match) === 1) {
                $label = self::normalizeSongQuickEditLabel((string)$match[1]);
                if (self::isSongQuickEditSectionLabel($label)) {
                    if ($pendingSinger !== '' && !$pendingSingerHadLyric) {
                        $warnings[] = 'Singer [' . $pendingSinger . '] has no lyric lines before the next marker.';
                    }
                    $section = $label;
                    $singer = '';
                    $pendingSinger = '';
                    $pendingSingerHadLyric = false;
                    $lines[] = [
                        'order' => $order++,
                        'row_type' => 'marker',
                        'section_label' => $section,
                        'singer' => null,
                        'marker_text' => '[' . $label . ']',
                        'lyric_text' => '',
                        'locked' => false,
                    ];
                    continue;
                }

                if (self::isSongQuickEditSingerLabel($label)) {
                    if ($pendingSinger !== '' && !$pendingSingerHadLyric) {
                        $warnings[] = 'Singer [' . $pendingSinger . '] has no lyric lines before the next marker.';
                    }
                    $singer = $label;
                    $pendingSinger = $label;
                    $pendingSingerHadLyric = false;
                    continue;
                }

                if (!self::isSongQuickEditNoteLabel($label)) {
                    $warnings[] = 'Line ' . ((int)$lineNumber + 1) . ' bracket marker was treated as a note: [' . $label . '].';
                }
                $lines[] = [
                    'order' => $order++,
                    'row_type' => 'note',
                    'section_label' => $section,
                    'singer' => $singer !== '' ? $singer : null,
                    'marker_text' => '[' . $label . ']',
                    'lyric_text' => '',
                    'locked' => false,
                ];
                continue;
            }

            $lines[] = [
                'order' => $order++,
                'row_type' => 'lyric',
                'section_label' => $section,
                'singer' => $singer,
                'marker_text' => '',
                'lyric_text' => $line,
                'locked' => false,
            ];
            if ($pendingSinger !== '') {
                $pendingSingerHadLyric = true;
            }
        }

        if ($pendingSinger !== '' && !$pendingSingerHadLyric) {
            $warnings[] = 'Singer [' . $pendingSinger . '] has no lyric lines after it.';
        }
        if ($sawBlank) {
            $warnings[] = 'Blank lines are used for readability and will be normalized on save.';
        }

        return [
            'lines' => self::normalizeSongLines($lines),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    public static function songQuickEditTextFromLines(array $lines): string
    {
        $output = [];
        $lastSinger = '';
        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }

            $rowType = self::songRowType((string)($line['row_type'] ?? 'lyric'));
            $marker = trim((string)($line['marker_text'] ?? ''));
            $label = self::normalizeSongQuickEditLabel(trim($marker, "[] \t\n\r\0\x0B"));
            $body = trim((string)($line['lyric_text'] ?? $line['body'] ?? ''));
            $singer = self::normalizeSongQuickEditLabel((string)($line['singer'] ?? ''));

            if ($marker !== '' && $rowType === 'marker' && self::isSongQuickEditSectionLabel($label)) {
                self::songQuickEditAppendBlockLine($output, '[' . $label . ']');
                $lastSinger = '';
                continue;
            }

            if ($marker !== '' && $rowType === 'marker' && $singer !== '' && self::songQuickEditLabelToken($label) === self::songQuickEditLabelToken($singer)) {
                if (self::songQuickEditLabelToken($lastSinger) !== self::songQuickEditLabelToken($singer)) {
                    self::songQuickEditAppendBlockLine($output, '[' . $singer . ']');
                    $lastSinger = $singer;
                }
                continue;
            }

            if ($marker !== '' && ($rowType === 'note' || $rowType === 'marker')) {
                self::songQuickEditAppendBlockLine($output, '[' . $label . ']');
                continue;
            }

            if ($body === '') {
                continue;
            }

            if ($singer !== '' && self::songQuickEditLabelToken($lastSinger) !== self::songQuickEditLabelToken($singer)) {
                self::songQuickEditAppendBlockLine($output, '[' . $singer . ']');
                $lastSinger = $singer;
            }
            $output[] = $body;
        }

        return trim(implode("\n", $output));
    }

    public static function reconcileSongQuickEditLines(array $parsedLines, array $sourceLines): array
    {
        $sourceLines = array_values(array_filter($sourceLines, 'is_array'));
        $reconciled = [];
        $used = [];

        foreach (array_values($parsedLines) as $index => $line) {
            if (!is_array($line)) {
                continue;
            }

            $matchIndex = null;
            if (isset($sourceLines[$index]) && self::songQuickEditLineSignature($line) === self::songQuickEditLineSignature($sourceLines[$index])) {
                $matchIndex = $index;
            }

            if ($matchIndex === null) {
                foreach ($sourceLines as $sourceIndex => $sourceLine) {
                    if (isset($used[$sourceIndex])) {
                        continue;
                    }
                    if (self::songQuickEditLineSignature($line) === self::songQuickEditLineSignature($sourceLine)) {
                        $matchIndex = $sourceIndex;
                        break;
                    }
                }
            }

            if ($matchIndex === null && self::songRowType((string)($line['row_type'] ?? 'lyric')) === 'lyric') {
                $bestDistance = PHP_INT_MAX;
                foreach ($sourceLines as $sourceIndex => $sourceLine) {
                    if (isset($used[$sourceIndex]) || self::songRowType((string)($sourceLine['row_type'] ?? 'lyric')) !== 'lyric') {
                        continue;
                    }
                    if (self::songQuickEditContextSignature($line) !== self::songQuickEditContextSignature($sourceLine)) {
                        continue;
                    }
                    $distance = abs($index - $sourceIndex);
                    if ($distance <= 3 && $distance < $bestDistance) {
                        $matchIndex = $sourceIndex;
                        $bestDistance = $distance;
                    }
                }
            }

            if ($matchIndex !== null && isset($sourceLines[$matchIndex])) {
                $used[$matchIndex] = true;
                $line = self::mergeSongQuickEditSourceLine($line, $sourceLines[$matchIndex]);
            }

            $line['order'] = count($reconciled) + 1;
            $reconciled[] = $line;
        }

        return self::normalizeSongLines($reconciled);
    }

    public static function songQuickEditPreviewHash(array $lines, int $sourceVersionId): string
    {
        $canonical = array_map(static fn(array $line): array => [
            'row_type' => (string)($line['row_type'] ?? ''),
            'section_label' => trim((string)($line['section_label'] ?? '')),
            'singer' => trim((string)($line['singer'] ?? '')),
            'marker_text' => trim((string)($line['marker_text'] ?? '')),
            'lyric_text' => trim((string)($line['lyric_text'] ?? $line['body'] ?? '')),
        ], array_values(array_filter($lines, 'is_array')));

        return hash('sha256', (string)$sourceVersionId . ':' . json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public static function normalizeSongLines(array $lines): array
    {
        $normalized = [];
        $order = 1;
        foreach ($lines as $line) {
            if (!is_array($line) || !empty($line['delete'])) {
                continue;
            }
            $requestedRowType = strtolower(trim((string)($line['row_type'] ?? 'lyric')));
            $rowType = self::songRowType($requestedRowType);
            $lyric = trim((string)($line['lyric_text'] ?? $line['line'] ?? $line['body'] ?? ''));
            $marker = trim((string)($line['marker_text'] ?? $line['marker'] ?? ''));
            $chord = trim((string)($line['chord_text'] ?? $line['chords'] ?? ''));
            $singer = trim((string)($line['singer'] ?? $line['speaker'] ?? ''));
            if ($requestedRowType === 'singer') {
                $markerName = trim($singer !== '' ? $singer : $lyric);
                if ($marker === '' && $markerName !== '') {
                    $marker = str_starts_with($markerName, '[') ? $markerName : '[' . trim($markerName, '[]') . ']';
                }
                $lyric = '';
            }
            if ($rowType === 'lyric' && $lyric === '') {
                continue;
            }
            if ($rowType === 'marker' && $marker === '' && $lyric !== '') {
                $marker = $lyric;
                $lyric = '';
            }
            if ($rowType === 'marker' && $marker === '') {
                continue;
            }
            $line['order'] = (int)($line['order'] ?? $order);
            $line['row_type'] = $rowType;
            $line['lyric_text'] = $lyric;
            $line['marker_text'] = $marker;
            $line['chord_text'] = $chord;
            $normalized[] = $line;
            $order++;
        }
        return $normalized;
    }

    private static function normalizeSongQuickEditLabel(string $label): string
    {
        $label = trim($label);
        $label = preg_replace('/\s+/', ' ', $label) ?? $label;
        return $label;
    }

    private static function isSongQuickEditSectionLabel(string $label): bool
    {
        $token = self::songQuickEditLabelToken($label);
        return preg_match('/^(INTRO|VERSE[0-9]*|PRECHORUS[0-9]*|CHORUS[0-9]*|POSTCHORUS[0-9]*|BRIDGE[0-9]*|OUTRO|TAG|REPRISE[0-9]*|FINALE|BUTTON)$/', $token) === 1;
    }

    private static function isSongQuickEditSingerLabel(string $label): bool
    {
        $trimmed = trim($label);
        if ($trimmed === '' || self::isSongQuickEditNoteLabel($trimmed)) {
            return false;
        }
        if (preg_match('/[a-z]/', $trimmed) === 1) {
            return false;
        }
        if (str_word_count(str_replace(['&', '+', '/', '-'], ' ', $trimmed)) > 6) {
            return false;
        }
        return preg_match('/^[A-Z0-9 .&,+\'\/-]+$/', $trimmed) === 1;
    }

    private static function isSongQuickEditNoteLabel(string $label): bool
    {
        return preg_match('/\b(ORCHESTRA|GUITAR|SOLO|INSTRUMENTAL|MUSIC|MUSICAL|DANCE|VAMP|BREAK|UNDERSCORE|BAND|PIANO|DRUM|DRUMS|STRINGS|BRASS|WOODWIND|LEAD)\b/i', $label) === 1;
    }

    private static function songQuickEditLabelToken(string $label): string
    {
        $label = trim($label);
        if (preg_match('/^\[([^\]]+)\]$/', $label, $match) === 1) {
            $label = trim((string)$match[1]);
        }
        return preg_replace('/[^A-Z0-9]+/', '', strtoupper($label)) ?? '';
    }

    private static function songQuickEditAppendBlockLine(array &$output, string $line): void
    {
        if ($output !== [] && end($output) !== '') {
            $output[] = '';
        }
        $output[] = $line;
    }

    private static function songQuickEditLineSignature(array $line): string
    {
        $rowType = self::songRowType((string)($line['row_type'] ?? 'lyric'));
        if ($rowType === 'marker') {
            return 'marker:' . self::songQuickEditLabelToken((string)($line['marker_text'] ?? ''));
        }
        if ($rowType === 'note') {
            return 'note:' . self::songQuickEditContextSignature($line) . ':' . self::songQuickEditLabelToken((string)($line['marker_text'] ?? ''));
        }
        return 'lyric:' . self::songQuickEditContextSignature($line) . ':' . self::songQuickEditBodyToken((string)($line['lyric_text'] ?? $line['body'] ?? ''));
    }

    private static function songQuickEditContextSignature(array $line): string
    {
        return self::songQuickEditLabelToken((string)($line['section_label'] ?? '')) . ':' . self::songQuickEditLabelToken((string)($line['singer'] ?? ''));
    }

    private static function songQuickEditBodyToken(string $body): string
    {
        $body = preg_replace('/\s+/', ' ', trim($body)) ?? '';
        return mb_strtolower($body);
    }

    private static function mergeSongQuickEditSourceLine(array $line, array $sourceLine): array
    {
        $lineKey = self::normalizeSongLineKey((string)($sourceLine['line_key'] ?? ''));
        if ($lineKey !== '') {
            $line['line_key'] = $lineKey;
        }
        if (!empty($sourceLine['locked']) || !empty($sourceLine['is_locked'])) {
            $line['locked'] = true;
        }
        foreach (['chord_text', 'notes', 'syllable_count', 'rhyme_label'] as $field) {
            if (!array_key_exists($field, $line) || trim((string)($line[$field] ?? '')) === '') {
                $line[$field] = $sourceLine[$field] ?? null;
            }
        }
        return $line;
    }

    private static function songPacket(array $song): array
    {
        if (!$song) {
            return [];
        }
        return [
            'id' => (int)$song['id'],
            'slug' => (string)$song['slug'],
            'title' => (string)$song['title'],
            'status' => (string)$song['status'],
            'song_type' => $song['song_type'],
            'dramatic_function' => compact_text($song['dramatic_function'] ?? '', 700),
            'summary' => compact_text($song['summary'] ?? '', 700),
            'hook' => $song['hook'],
            'style_notes' => compact_text($song['style_notes'] ?? '', 700),
            'key_signature' => $song['key_signature'],
            'tempo' => $song['tempo'],
            'meter' => $song['meter'],
            'chord_notes' => compact_text($song['chord_notes'] ?? '', 500),
            'motif_notes' => compact_text($song['motif_notes'] ?? '', 500),
            'per_song_instructions' => compact_text($song['per_song_instructions'] ?? '', 1200),
            'current_version_id' => $song['current_version_id'] !== null ? (int)$song['current_version_id'] : null,
        ];
    }

    private static function songPlanPacket(?array $plan): ?array
    {
        if (!$plan) {
            return null;
        }
        $structure = self::songPlanDecodedField($plan['structure_json'] ?? null);
        $singers = self::songPlanDecodedField($plan['singers_json'] ?? null);
        $notes = (string)($plan['notes'] ?? '');
        $noteFields = self::songPlanNoteFields($notes);
        $premise = compact_text($plan['premise'] ?? '', 700);
        $dramaticFunction = compact_text($plan['dramatic_function'] ?? '', 700);
        return [
            'id' => (int)$plan['id'],
            'song_id' => (int)$plan['song_id'],
            'scene_id' => $plan['scene_id'] !== null ? (int)$plan['scene_id'] : null,
            'plan_version' => (int)$plan['plan_version'],
            'title' => (string)$plan['title'],
            'plan_title' => (string)$plan['title'],
            'premise' => $premise,
            'brainstorm_notes' => $premise,
            'dramatic_function' => $dramaticFunction,
            'song_moment' => $dramaticFunction !== '' ? $dramaticFunction : $premise,
            'structure' => $structure,
            'section_map' => compact_text(self::songPlanTextField($structure, 'section_map'), 1200),
            'singers' => is_array($singers) ? $singers : [],
            'rhyme_strategy' => compact_text($plan['rhyme_strategy'] ?? '', 500),
            'rhyme_plan' => compact_text($plan['rhyme_strategy'] ?? '', 500),
            'chord_strategy' => compact_text($plan['chord_strategy'] ?? '', 500),
            'chord_plan' => compact_text($plan['chord_strategy'] ?? '', 500),
            'notes' => compact_text($plan['notes'] ?? '', 700),
            'motif_plan' => compact_text($noteFields['Motif plan'] ?? '', 500),
            'character_turn' => compact_text($noteFields['Character turn'] ?? '', 500),
            'approval_status' => compact_text($noteFields['Approval status'] ?? 'draft', 120),
            'is_current' => (bool)$plan['is_current'],
        ];
    }

    private static function normalizeSongPlanStructure(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return [];
        }
        $decoded = json_decode($trimmed, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }
        return ['section_map' => $trimmed];
    }

    private static function appendSongPlanNote(string $notes, string $label, string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return $notes;
        }
        return $notes . ($notes !== '' ? "\n\n" : '') . $label . ":\n" . $value;
    }

    private static function songPlanDecodedField(mixed $value): mixed
    {
        $text = trim((string)($value ?? ''));
        if ($text === '') {
            return [];
        }
        $decoded = json_decode($text, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }
        return $text;
    }

    private static function songPlanTextField(mixed $value, string $preferredKey): string
    {
        if (is_string($value)) {
            return $value;
        }
        if (is_array($value)) {
            $preferred = $value[$preferredKey] ?? null;
            if (is_scalar($preferred)) {
                return (string)$preferred;
            }
            return self::jsonOrText($value) ?? '';
        }
        return '';
    }

    /**
     * @return array<string,string>
     */
    private static function songPlanNoteFields(string $notes): array
    {
        $fields = [];
        if (trim($notes) === '') {
            return $fields;
        }
        if (preg_match_all('/(?:^|\n\n)(Approval status|Motif plan|Character turn):\s*\n?(.+?)(?=\n\n(?:Approval status|Motif plan|Character turn):|\z)/s', $notes, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $fields[$match[1]] = trim($match[2]);
            }
        }
        return $fields;
    }

    private static function songLinePacket(array $line, array $alternates = []): array
    {
        return [
            'id' => (int)$line['id'],
            'order' => (int)$line['line_order'],
            'line_key' => (string)$line['line_key'],
            'row_type' => (string)$line['row_type'],
            'section_label' => $line['section_label'],
            'singer' => $line['singer'],
            'chord_text' => $line['chord_text'],
            'lyric_text' => $line['lyric_text'],
            'marker_text' => $line['marker_text'],
            'notes' => $line['notes'],
            'syllable_count' => $line['syllable_count'] !== null ? (int)$line['syllable_count'] : null,
            'rhyme_label' => $line['rhyme_label'],
            'locked' => (bool)$line['is_locked'],
            'alternates' => array_map(fn($alt) => [
                'id' => (int)$alt['id'],
                'option_type' => (string)$alt['option_type'],
                'label' => $alt['label'],
                'lyric_text' => $alt['lyric_text'],
                'chord_text' => $alt['chord_text'],
                'notes' => $alt['notes'],
                'sort_order' => (int)$alt['sort_order'],
            ], $alternates),
        ];
    }

    private static function songRecipeTemplatePacket(array $template): array
    {
        return [
            'id' => (int)$template['id'],
            'slug' => (string)$template['slug'],
            'title' => (string)$template['title'],
            'label' => $template['label'],
            'category' => $template['category'],
            'use_for' => compact_text($template['use_for'] ?? '', 600),
            'structure' => json_decode((string)($template['structure_json'] ?? ''), true) ?: [],
            'beats' => json_decode((string)($template['beats_json'] ?? ''), true) ?: [],
            'rhyme_guidance' => compact_text($template['rhyme_guidance'] ?? '', 500),
            'chord_guidance' => compact_text($template['chord_guidance'] ?? '', 500),
            'dramatic_use' => compact_text($template['dramatic_use'] ?? '', 500),
            'risk_notes' => compact_text($template['risk_notes'] ?? '', 350),
        ];
    }

    private static function songRecipePacket(array $recipe): array
    {
        return [
            'id' => (int)$recipe['id'],
            'song_id' => (int)$recipe['song_id'],
            'template_id' => $recipe['template_id'] !== null ? (int)$recipe['template_id'] : null,
            'template_title' => $recipe['template_title'] ?? null,
            'template_slug' => $recipe['template_slug'] ?? null,
            'label' => (string)$recipe['label'],
            'category' => (string)$recipe['category'],
            'use_for' => compact_text($recipe['use_for'] ?? '', 500),
            'structure' => json_decode((string)($recipe['structure_json'] ?? ''), true) ?: [],
            'beats' => json_decode((string)($recipe['beats_json'] ?? ''), true) ?: [],
            'rhyme_guidance' => compact_text($recipe['rhyme_guidance'] ?? '', 500),
            'chord_guidance' => compact_text($recipe['chord_guidance'] ?? '', 500),
            'dramatic_use' => compact_text($recipe['dramatic_use'] ?? '', 500),
            'tailored_notes' => compact_text($recipe['tailored_notes'] ?? '', 500),
            'risk_notes' => compact_text($recipe['risk_notes'] ?? '', 350),
            'is_current' => (bool)$recipe['is_current'],
        ];
    }

    private static function songAudioPacket(array $audio): array
    {
        return [
            'id' => (int)$audio['id'],
            'song_id' => (int)$audio['song_id'],
            'storage_path' => (string)$audio['storage_path'],
            'original_filename' => (string)$audio['original_filename'],
            'mime_type' => $audio['mime_type'],
            'file_size_bytes' => $audio['file_size_bytes'] !== null ? (int)$audio['file_size_bytes'] : null,
            'duration_seconds' => $audio['duration_seconds'] !== null ? (float)$audio['duration_seconds'] : null,
            'label' => $audio['label'],
            'notes' => compact_text($audio['notes'] ?? '', 500),
            'intended_use' => $audio['intended_use'],
            'sort_order' => (int)$audio['sort_order'],
            'status' => (string)$audio['status'],
            'is_active' => (bool)$audio['is_active'],
        ];
    }

    private static function normalizeSongLineKey(string $lineKey): string
    {
        $lineKey = trim($lineKey);
        if ($lineKey === '') {
            return '';
        }
        $lineKey = preg_replace('/[^A-Za-z0-9_-]/', '', $lineKey) ?? '';
        return mb_substr($lineKey, 0, 80);
    }

    private static function newSongLineKey(): string
    {
        return 'song_line_' . bin2hex(random_bytes(16));
    }

    private static function songRowType(string $type): string
    {
        $type = strtolower(trim($type));
        if ($type === 'singer') {
            return 'marker';
        }
        if (in_array($type, ['stage_direction', 'stage-direction', 'direction'], true)) {
            return 'note';
        }
        return in_array($type, ['marker', 'lyric', 'chord', 'note'], true) ? $type : 'lyric';
    }

    private static function songStatus(string $status): string
    {
        return in_array($status, ['active', 'experimental', 'deprecated', 'locked', 'archived'], true) ? $status : 'active';
    }

    private static function songAudioStatus(string $status): string
    {
        return in_array($status, ['active', 'reference', 'scratch', 'archived'], true) ? $status : 'active';
    }

}
