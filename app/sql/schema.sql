-- NBB Dialogue Studio schema
-- Hostinger-safe: no CREATE DATABASE, DROP DATABASE, GRANT, DEFINER, TRIGGER, or PROCEDURE statements.
-- Import this into the MySQL database you create in Hostinger hPanel.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(120) DEFAULT 'Writer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(120) PRIMARY KEY,
  setting_value LONGTEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS story_projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(160) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  logline LONGTEXT NULL,
  controlling_idea LONGTEXT NULL,
  genre_notes LONGTEXT NULL,
  format VARCHAR(80) NOT NULL DEFAULT 'musical',
  default_draft_id INT NULL,
  status ENUM('active','archived') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_story_projects_status (status),
  INDEX idx_story_projects_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS story_drafts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  parent_draft_id INT NULL,
  slug VARCHAR(160) NOT NULL,
  title VARCHAR(190) NOT NULL,
  description LONGTEXT NULL,
  draft_kind ENUM('main','branch','snapshot','workshop','archive') NOT NULL DEFAULT 'main',
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('active','merged','abandoned','archived') NOT NULL DEFAULT 'active',
  created_from_change_set_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_story_drafts_project_slug (project_id, slug),
  INDEX idx_story_drafts_current (project_id, is_current, status),
  INDEX idx_story_drafts_parent (parent_draft_id),
  CONSTRAINT fk_story_drafts_project FOREIGN KEY (project_id) REFERENCES story_projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_story_drafts_parent FOREIGN KEY (parent_draft_id) REFERENCES story_drafts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS characters (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  archetype VARCHAR(190) NULL,
  core_identity LONGTEXT NULL,
  current_want LONGTEXT NULL,
  current_fear LONGTEXT NULL,
  current_state LONGTEXT NULL,
  arc_notes LONGTEXT NULL,
  voice_notes LONGTEXT NULL,
  do_not_write LONGTEXT NULL,
  status ENUM('active','experimental','deprecated','locked') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_characters_status (status),
  INDEX idx_characters_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scenes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  act_number INT NULL,
  scene_number DECIMAL(6,2) NULL,
  location VARCHAR(255) NULL,
  summary LONGTEXT NULL,
  pressure LONGTEXT NULL,
  emotional_core LONGTEXT NULL,
  public_witnesses LONGTEXT NULL,
  evidence_object VARCHAR(190) NULL,
  deadline VARCHAR(190) NULL,
  exit_state LONGTEXT NULL,
  song_trigger LONGTEXT NULL,
  active_rule_set_id INT NULL,
  status ENUM('active','experimental','deprecated','locked') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_scenes_status (status),
  INDEX idx_scenes_slug (slug),
  INDEX idx_scenes_sort_order (sort_order),
  INDEX idx_scenes_order (act_number, scene_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scene_order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  draft_id INT NOT NULL,
  scene_id INT NOT NULL,
  act_number INT NOT NULL DEFAULT 1,
  section_label VARCHAR(190) NULL,
  order_key VARCHAR(80) NOT NULL,
  display_scene_number VARCHAR(80) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('planned','drafting','locked','cut') NOT NULL DEFAULT 'planned',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_scene_order_draft_scene (draft_id, scene_id),
  INDEX idx_scene_order_items_list (draft_id, act_number, order_key),
  INDEX idx_scene_order_items_project (project_id, draft_id),
  CONSTRAINT fk_scene_order_items_project FOREIGN KEY (project_id) REFERENCES story_projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_scene_order_items_draft FOREIGN KEY (draft_id) REFERENCES story_drafts(id) ON DELETE CASCADE,
  CONSTRAINT fk_scene_order_items_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scene_story_cards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  draft_id INT NOT NULL,
  scene_id INT NOT NULL,
  card_version INT NOT NULL DEFAULT 1,
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  scene_type VARCHAR(60) NOT NULL DEFAULT 'book',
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
  status ENUM('seed','planned','drafting','review','locked','cut') NOT NULL DEFAULT 'planned',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS story_generations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  draft_id INT NOT NULL,
  scene_id INT NULL,
  generation_type VARCHAR(80) NOT NULL DEFAULT 'scene_card',
  title VARCHAR(190) NOT NULL,
  brief LONGTEXT NOT NULL,
  context_md LONGTEXT NULL,
  output_text LONGTEXT NULL,
  acceptance_notes LONGTEXT NULL,
  status ENUM('brief','ready_for_gpt','draft_received','accepted','rejected','archived') NOT NULL DEFAULT 'ready_for_gpt',
  created_by VARCHAR(80) DEFAULT 'web-ui',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_story_generations_project (project_id, draft_id, updated_at),
  INDEX idx_story_generations_scene (scene_id, status, updated_at),
  INDEX idx_story_generations_status (status),
  CONSTRAINT fk_story_generations_project FOREIGN KEY (project_id) REFERENCES story_projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_story_generations_draft FOREIGN KEY (draft_id) REFERENCES story_drafts(id) ON DELETE CASCADE,
  CONSTRAINT fk_story_generations_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS story_brainstorm_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  draft_id INT NOT NULL,
  scene_id INT NULL,
  character_id INT NULL,
  title VARCHAR(190) NOT NULL,
  intent_type VARCHAR(80) NOT NULL DEFAULT 'general',
  tags VARCHAR(255) NULL,
  status ENUM('active','paused','archived','locked') NOT NULL DEFAULT 'active',
  created_by VARCHAR(80) DEFAULT 'web-ui',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS story_brainstorm_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  version_number INT NOT NULL,
  raw_capture LONGTEXT NULL,
  organized_notes LONGTEXT NOT NULL,
  summary LONGTEXT NULL,
  open_questions LONGTEXT NULL,
  decisions_json LONGTEXT NULL,
  source_prompt LONGTEXT NULL,
  created_by VARCHAR(80) DEFAULT 'web-ui',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_story_brainstorm_versions_session_number (session_id, version_number),
  INDEX idx_story_brainstorm_versions_session (session_id, created_at),
  CONSTRAINT fk_story_brainstorm_versions_session FOREIGN KEY (session_id) REFERENCES story_brainstorm_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scene_characters (
  id INT AUTO_INCREMENT PRIMARY KEY,
  scene_id INT NOT NULL,
  character_id INT NOT NULL,
  role_label VARCHAR(120) NULL,
  scene_want LONGTEXT NULL,
  tactic LONGTEXT NULL,
  leverage_notes LONGTEXT NULL,
  risk_notes LONGTEXT NULL,
  current_state LONGTEXT NULL,
  UNIQUE KEY uniq_scene_character (scene_id, character_id),
  INDEX idx_scene_characters_scene (scene_id),
  INDEX idx_scene_characters_character (character_id),
  CONSTRAINT fk_scene_characters_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE,
  CONSTRAINT fk_scene_characters_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recipes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(160) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  category VARCHAR(120) DEFAULT 'dialogue_pressure',
  summary LONGTEXT NULL,
  abstract_beats_json LONGTEXT NULL,
  pressure_type VARCHAR(190) NULL,
  fit_notes LONGTEXT NULL,
  risk_notes LONGTEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_recipes_active (is_active),
  INDEX idx_recipes_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rule_sets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(160) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  rules_text LONGTEXT NOT NULL,
  status ENUM('active','experimental','deprecated','locked') NOT NULL DEFAULT 'active',
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_rule_sets_active (is_active, status),
  INDEX idx_rule_sets_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS canon_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(80) NOT NULL DEFAULT 'project',
  entity_id INT NULL,
  entity_name VARCHAR(190) NULL,
  item_key VARCHAR(190) NOT NULL,
  item_value LONGTEXT NOT NULL,
  status ENUM('active','experimental','deprecated','locked','scene_specific','arc_future','contradiction') NOT NULL DEFAULT 'active',
  scene_id INT NULL,
  source_label VARCHAR(190) NULL,
  priority TINYINT NOT NULL DEFAULT 5,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_canon_entity (entity_type, entity_name),
  INDEX idx_canon_status (status),
  INDEX idx_canon_scene (scene_id),
  INDEX idx_canon_priority (priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS context_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_type VARCHAR(80) NOT NULL DEFAULT 'note',
  title VARCHAR(190) NOT NULL,
  body LONGTEXT NOT NULL,
  status ENUM('active','experimental','deprecated','locked','scene_specific','arc_future','contradiction') NOT NULL DEFAULT 'active',
  tags VARCHAR(255) NULL,
  scene_id INT NULL,
  character_id INT NULL,
  source_label VARCHAR(190) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_context_type_status (item_type, status),
  INDEX idx_context_scene (scene_id),
  INDEX idx_context_character (character_id),
  INDEX idx_context_tags (tags)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dialogue_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  scene_id INT NOT NULL,
  recipe_id INT NULL,
  label VARCHAR(190) NOT NULL,
  output_mode VARCHAR(120) DEFAULT 'dialogue',
  created_by VARCHAR(80) DEFAULT 'user',
  source_prompt LONGTEXT NULL,
  notes LONGTEXT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_dialogue_versions_scene (scene_id, created_at),
  INDEX idx_dialogue_versions_current (scene_id, is_current),
  CONSTRAINT fk_dialogue_versions_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE,
  CONSTRAINT fk_dialogue_versions_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dialogue_lines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dialogue_version_id INT NOT NULL,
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
  exchange_id INT NULL,
  exchange_order INT NULL,
  exchange_label VARCHAR(190) NULL,
  exchange_beat_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_dialogue_lines_version (dialogue_version_id, line_order),
  INDEX idx_dialogue_lines_scene (scene_id, line_order),
  INDEX idx_dialogue_lines_exchange (exchange_id, exchange_order),
  INDEX idx_dialogue_lines_exchange_beat (exchange_beat_id),
  INDEX idx_dialogue_lines_locked (is_locked),
  CONSTRAINT fk_dialogue_lines_version FOREIGN KEY (dialogue_version_id) REFERENCES dialogue_versions(id) ON DELETE CASCADE,
  CONSTRAINT fk_dialogue_lines_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recipe_previews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  scene_id INT NOT NULL,
  recipe_id INT NULL,
  recipe_slug VARCHAR(160) NULL,
  label VARCHAR(190) NOT NULL,
  fit_label VARCHAR(80) DEFAULT 'Medium',
  fit_score TINYINT NULL,
  tailored_beats LONGTEXT NULL,
  pressure_path LONGTEXT NULL,
  sample_exchange LONGTEXT NULL,
  best_use LONGTEXT NULL,
  risk_notes LONGTEXT NULL,
  song_potential VARCHAR(190) NULL,
  created_by VARCHAR(80) DEFAULT 'gpt',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_recipe_previews_scene (scene_id, created_at),
  INDEX idx_recipe_previews_recipe (recipe_id),
  CONSTRAINT fk_recipe_previews_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE,
  CONSTRAINT fk_recipe_previews_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exchange_recipe_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  label VARCHAR(255) NULL,
  category VARCHAR(120) DEFAULT 'exchange_recipe',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scene_exchange_plans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  scene_id INT NOT NULL,
  parent_scene_recipe_id INT NULL,
  label VARCHAR(190) NOT NULL,
  notes LONGTEXT NULL,
  status ENUM('active','experimental','deprecated','locked') NOT NULL DEFAULT 'active',
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  created_by VARCHAR(80) DEFAULT 'user',
  source_prompt LONGTEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_scene_exchange_plans_scene (scene_id, is_current),
  INDEX idx_scene_exchange_plans_recipe (parent_scene_recipe_id),
  CONSTRAINT fk_scene_exchange_plans_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE,
  CONSTRAINT fk_scene_exchange_plans_recipe FOREIGN KEY (parent_scene_recipe_id) REFERENCES recipes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scene_exchanges (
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
  status ENUM('active','experimental','deprecated','locked') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_scene_exchanges_order (plan_id, exchange_order),
  INDEX idx_scene_exchanges_scene (scene_id, exchange_order),
  INDEX idx_scene_exchanges_plan (plan_id, exchange_order),
  CONSTRAINT fk_scene_exchanges_plan FOREIGN KEY (plan_id) REFERENCES scene_exchange_plans(id) ON DELETE CASCADE,
  CONSTRAINT fk_scene_exchanges_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scene_exchange_recipes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exchange_id INT NOT NULL,
  parent_scene_recipe_id INT NULL,
  template_id INT NULL,
  relationship_to_scene_recipe VARCHAR(80) DEFAULT 'intensifies',
  label VARCHAR(255) NOT NULL,
  category VARCHAR(120) DEFAULT 'exchange_recipe',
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
  created_by VARCHAR(80) DEFAULT 'gpt',
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_scene_exchange_recipes_exchange (exchange_id, is_current),
  INDEX idx_scene_exchange_recipes_parent (parent_scene_recipe_id),
  INDEX idx_scene_exchange_recipes_template (template_id),
  CONSTRAINT fk_scene_exchange_recipes_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE,
  CONSTRAINT fk_scene_exchange_recipes_parent FOREIGN KEY (parent_scene_recipe_id) REFERENCES recipes(id) ON DELETE SET NULL,
  CONSTRAINT fk_scene_exchange_recipes_template FOREIGN KEY (template_id) REFERENCES exchange_recipe_templates(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Canonical exchange-owned beat plan. Recipe JSON remains a compatibility projection.
CREATE TABLE IF NOT EXISTS scene_exchange_beats (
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
  created_by VARCHAR(80) DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_scene_exchange_beats_order (exchange_id, beat_order),
  INDEX idx_scene_exchange_beats_active (exchange_id, is_active, beat_order),
  INDEX idx_scene_exchange_beats_recipe (source_exchange_recipe_id),
  CONSTRAINT fk_scene_exchange_beats_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE,
  CONSTRAINT fk_scene_exchange_beats_recipe FOREIGN KEY (source_exchange_recipe_id) REFERENCES scene_exchange_recipes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exchange_dialogue_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exchange_id INT NOT NULL,
  scene_id INT NOT NULL,
  label VARCHAR(190) NOT NULL,
  created_by VARCHAR(80) DEFAULT 'user',
  source_prompt LONGTEXT NULL,
  notes LONGTEXT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_exchange_dialogue_versions_exchange (exchange_id, is_current),
  INDEX idx_exchange_dialogue_versions_scene (scene_id, created_at),
  CONSTRAINT fk_exchange_dialogue_versions_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE,
  CONSTRAINT fk_exchange_dialogue_versions_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exchange_dialogue_lines (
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
  exchange_beat_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_exchange_dialogue_lines_version (exchange_dialogue_version_id, line_order),
  INDEX idx_exchange_dialogue_lines_exchange (exchange_id, line_order),
  INDEX idx_exchange_dialogue_lines_locked (is_locked),
  UNIQUE KEY uniq_exchange_dialogue_line_beat (exchange_dialogue_version_id, exchange_beat_id),
  INDEX idx_exchange_dialogue_lines_beat (exchange_beat_id),
  CONSTRAINT fk_exchange_dialogue_lines_version FOREIGN KEY (exchange_dialogue_version_id) REFERENCES exchange_dialogue_versions(id) ON DELETE CASCADE,
  CONSTRAINT fk_exchange_dialogue_lines_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE,
  CONSTRAINT fk_exchange_dialogue_lines_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE,
  CONSTRAINT fk_exchange_dialogue_lines_beat FOREIGN KEY (exchange_beat_id) REFERENCES scene_exchange_beats(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exchange_dialogue_line_keys (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exchange_dialogue_line_alternates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exchange_id INT NOT NULL,
  line_key VARCHAR(80) NOT NULL,
  option_type ENUM('original','alternate') NOT NULL DEFAULT 'alternate',
  label VARCHAR(190) NULL,
  body LONGTEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by VARCHAR(80) DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_exchange_dialogue_line_alternates_line (exchange_id, line_key, is_active, sort_order),
  INDEX idx_exchange_dialogue_line_alternates_type (option_type, is_active),
  CONSTRAINT fk_exchange_dialogue_line_alternates_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exchange_variables (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exchange_id INT NOT NULL,
  variable_type VARCHAR(80) NOT NULL DEFAULT 'note',
  variable_key VARCHAR(190) NOT NULL,
  variable_value LONGTEXT NOT NULL,
  status ENUM('active','experimental','deprecated','locked','scene_specific','arc_future','contradiction') NOT NULL DEFAULT 'active',
  source_label VARCHAR(190) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_exchange_variables_exchange (exchange_id, status),
  INDEX idx_exchange_variables_key (variable_key),
  CONSTRAINT fk_exchange_variables_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS songs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  status ENUM('active','experimental','deprecated','locked','archived') NOT NULL DEFAULT 'active',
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
  created_by VARCHAR(80) DEFAULT 'user',
  source_label VARCHAR(190) NULL,
  current_version_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_songs_status (status),
  INDEX idx_songs_slug (slug),
  INDEX idx_songs_title (title),
  CONSTRAINT fk_songs_reprise FOREIGN KEY (reprise_of_song_id) REFERENCES songs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS song_scene_blocks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  scene_id INT NOT NULL,
  song_id INT NOT NULL,
  block_order INT NOT NULL DEFAULT 100,
  label VARCHAR(190) NULL,
  placement_note LONGTEXT NULL,
  status ENUM('active','experimental','deprecated','locked','archived') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_song_scene_block_song_scene (scene_id, song_id),
  INDEX idx_song_scene_blocks_scene (scene_id, block_order),
  INDEX idx_song_scene_blocks_song (song_id),
  CONSTRAINT fk_song_scene_blocks_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE,
  CONSTRAINT fk_song_scene_blocks_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS song_plans (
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
  created_by VARCHAR(80) DEFAULT 'user',
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_song_plans_song (song_id, is_current),
  INDEX idx_song_plans_scene (scene_id),
  CONSTRAINT fk_song_plans_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE,
  CONSTRAINT fk_song_plans_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS song_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  song_id INT NOT NULL,
  scene_id INT NULL,
  label VARCHAR(190) NOT NULL,
  created_by VARCHAR(80) DEFAULT 'user',
  source_prompt LONGTEXT NULL,
  notes LONGTEXT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_song_versions_song (song_id, is_current),
  INDEX idx_song_versions_scene (scene_id, created_at),
  CONSTRAINT fk_song_versions_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE,
  CONSTRAINT fk_song_versions_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS song_lines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  song_version_id INT NOT NULL,
  song_id INT NOT NULL,
  scene_id INT NULL,
  line_order INT NOT NULL,
  line_key VARCHAR(80) NOT NULL,
  row_type ENUM('marker','lyric','chord','note') NOT NULL DEFAULT 'lyric',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS song_line_keys (
  id INT AUTO_INCREMENT PRIMARY KEY,
  line_key VARCHAR(80) NOT NULL,
  song_id INT NOT NULL,
  scene_id INT NULL,
  song_version_id INT NOT NULL,
  song_line_id INT NOT NULL,
  line_order INT NOT NULL,
  row_type VARCHAR(40) NOT NULL DEFAULT 'lyric',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS song_line_alternates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  song_id INT NOT NULL,
  line_key VARCHAR(80) NOT NULL,
  option_type ENUM('original','alternate') NOT NULL DEFAULT 'alternate',
  label VARCHAR(190) NULL,
  lyric_text LONGTEXT NOT NULL,
  chord_text VARCHAR(255) NULL,
  notes LONGTEXT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by VARCHAR(80) DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_song_line_alternates_line (song_id, line_key, is_active, sort_order),
  INDEX idx_song_line_alternates_type (option_type, is_active),
  CONSTRAINT fk_song_line_alternates_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS song_rhyme_palettes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  palette_text LONGTEXT NOT NULL,
  category VARCHAR(120) DEFAULT 'songwriting',
  source_notes LONGTEXT NULL,
  sort_order INT NOT NULL DEFAULT 100,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by VARCHAR(80) DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_song_rhyme_palettes_active (is_active, sort_order),
  INDEX idx_song_rhyme_palettes_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS song_recipe_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  label VARCHAR(255) NULL,
  category VARCHAR(120) DEFAULT 'song_lyric_recipe',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS song_recipes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  song_id INT NOT NULL,
  template_id INT NULL,
  label VARCHAR(255) NOT NULL,
  category VARCHAR(120) DEFAULT 'song_lyric_recipe',
  use_for LONGTEXT NULL,
  structure_json LONGTEXT NULL,
  beats_json LONGTEXT NULL,
  rhyme_guidance LONGTEXT NULL,
  chord_guidance LONGTEXT NULL,
  dramatic_use LONGTEXT NULL,
  tailored_notes LONGTEXT NULL,
  risk_notes LONGTEXT NULL,
  created_by VARCHAR(80) DEFAULT 'gpt',
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_song_recipes_song (song_id, is_current),
  INDEX idx_song_recipes_template (template_id),
  CONSTRAINT fk_song_recipes_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE,
  CONSTRAINT fk_song_recipes_template FOREIGN KEY (template_id) REFERENCES song_recipe_templates(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS song_audio_files (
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
  status ENUM('active','reference','scratch','archived') NOT NULL DEFAULT 'active',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by VARCHAR(80) DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_song_audio_files_song (song_id, is_active, sort_order),
  CONSTRAINT fk_song_audio_files_song FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS prompt_builder_presets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  description LONGTEXT NULL,
  config_json LONGTEXT NOT NULL,
  is_archived TINYINT(1) NOT NULL DEFAULT 0,
  created_by VARCHAR(80) DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_prompt_builder_presets_archived (is_archived, updated_at),
  INDEX idx_prompt_builder_presets_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS change_batches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(190) NOT NULL,
  created_by VARCHAR(80) NOT NULL DEFAULT 'user',
  source_label VARCHAR(190) NULL,
  notes LONGTEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_change_batches_created (created_at),
  INDEX idx_change_batches_actor (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS record_revisions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  batch_id INT NULL,
  entity_table VARCHAR(80) NOT NULL,
  entity_id INT NOT NULL,
  entity_label VARCHAR(190) NULL,
  action VARCHAR(40) NOT NULL DEFAULT 'update',
  old_snapshot LONGTEXT NULL,
  new_snapshot LONGTEXT NULL,
  created_by VARCHAR(80) NOT NULL DEFAULT 'user',
  source_label VARCHAR(190) NULL,
  notes LONGTEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_record_revisions_entity (entity_table, entity_id, created_at),
  INDEX idx_record_revisions_created (created_at),
  INDEX idx_record_revisions_batch (batch_id),
  CONSTRAINT fk_record_revisions_batch FOREIGN KEY (batch_id) REFERENCES change_batches(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_prompts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prompt_key VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  description LONGTEXT NULL,
  intent_key VARCHAR(80) NOT NULL,
  output_mode VARCHAR(60) NOT NULL DEFAULT 'replacement_text',
  status ENUM('active','archived') NOT NULL DEFAULT 'active',
  current_version_id INT NULL,
  created_by VARCHAR(80) DEFAULT 'system',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ai_assist_prompts_intent (intent_key, status),
  INDEX idx_ai_assist_prompts_current_version (current_version_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_prompt_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prompt_id INT NOT NULL,
  version_number INT NOT NULL,
  system_template LONGTEXT NOT NULL,
  user_template LONGTEXT NOT NULL,
  output_contract LONGTEXT NOT NULL,
  model_params_json LONGTEXT NULL,
  change_note LONGTEXT NOT NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  checksum CHAR(64) NOT NULL,
  created_by VARCHAR(80) DEFAULT 'system',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ai_assist_prompt_versions_number (prompt_id, version_number),
  INDEX idx_ai_assist_prompt_versions_prompt (prompt_id, status),
  CONSTRAINT fk_ai_assist_prompt_versions_prompt FOREIGN KEY (prompt_id) REFERENCES ai_assist_prompts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_prompt_field_links (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prompt_id INT NOT NULL,
  field_key VARCHAR(160) NOT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 100,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ai_assist_prompt_field (prompt_id, field_key),
  INDEX idx_ai_assist_prompt_field_lookup (field_key, enabled, sort_order),
  CONSTRAINT fk_ai_assist_prompt_field_prompt FOREIGN KEY (prompt_id) REFERENCES ai_assist_prompts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_context_presets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  preset_key VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  description LONGTEXT NULL,
  field_key VARCHAR(160) NULL,
  status ENUM('active','archived') NOT NULL DEFAULT 'active',
  created_by VARCHAR(80) DEFAULT 'system',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ai_assist_context_presets_field (field_key, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_context_preset_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  context_preset_id INT NOT NULL,
  variable_key VARCHAR(160) NOT NULL,
  sort_order INT NOT NULL DEFAULT 100,
  required TINYINT(1) NOT NULL DEFAULT 0,
  options_json LONGTEXT NULL,
  UNIQUE KEY uq_ai_assist_context_preset_item (context_preset_id, variable_key),
  INDEX idx_ai_assist_context_preset_items_preset (context_preset_id, sort_order),
  CONSTRAINT fk_ai_assist_context_preset_items_preset FOREIGN KEY (context_preset_id) REFERENCES ai_assist_context_presets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_dynamic_context_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  template_key VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  description LONGTEXT NULL,
  template_type VARCHAR(80) NOT NULL DEFAULT 'exchange_packet',
  status ENUM('active','archived') NOT NULL DEFAULT 'active',
  current_version_number INT NOT NULL DEFAULT 1,
  created_by VARCHAR(80) DEFAULT 'system',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ai_assist_dynamic_context_templates_status (template_type, status, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_dynamic_context_template_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  template_id INT NOT NULL,
  version_number INT NOT NULL,
  config_json LONGTEXT NOT NULL,
  change_note VARCHAR(255) NULL,
  checksum CHAR(64) NOT NULL,
  created_by VARCHAR(80) DEFAULT 'system',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ai_assist_dynamic_context_template_version (template_id, version_number),
  INDEX idx_ai_assist_dynamic_context_template_versions_template (template_id, created_at),
  CONSTRAINT fk_ai_assist_dynamic_context_template_versions_template FOREIGN KEY (template_id) REFERENCES ai_assist_dynamic_context_templates(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_instruction_blocks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  instruction_key VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  body LONGTEXT NOT NULL,
  scope_type VARCHAR(80) NOT NULL DEFAULT 'global',
  scope_key VARCHAR(160) NULL,
  status ENUM('active','archived') NOT NULL DEFAULT 'active',
  sort_order INT NOT NULL DEFAULT 100,
  created_by VARCHAR(80) DEFAULT 'system',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ai_assist_instruction_scope (scope_type, scope_key, status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_prompt_instruction_links (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prompt_id INT NOT NULL,
  instruction_block_id INT NOT NULL,
  required TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 100,
  UNIQUE KEY uq_ai_assist_prompt_instruction (prompt_id, instruction_block_id),
  INDEX idx_ai_assist_prompt_instruction_prompt (prompt_id, sort_order),
  CONSTRAINT fk_ai_assist_prompt_instruction_prompt FOREIGN KEY (prompt_id) REFERENCES ai_assist_prompts(id) ON DELETE CASCADE,
  CONSTRAINT fk_ai_assist_prompt_instruction_block FOREIGN KEY (instruction_block_id) REFERENCES ai_assist_instruction_blocks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_provider_profiles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  provider_key VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  driver VARCHAR(80) NOT NULL DEFAULT 'openai_compatible',
  execution_mode ENUM('server','browser_local','mock') NOT NULL DEFAULT 'server',
  base_url VARCHAR(255) NULL,
  model VARCHAR(190) NOT NULL,
  secret_ref VARCHAR(160) NULL,
  settings_json LONGTEXT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ai_assist_provider_lookup (execution_mode, enabled, is_default)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_field_settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  field_key VARCHAR(160) NOT NULL UNIQUE,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  default_prompt_id INT NULL,
  default_context_preset_id INT NULL,
  default_provider_profile_id INT NULL,
  ui_settings_json LONGTEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ai_assist_field_settings_enabled (enabled),
  CONSTRAINT fk_ai_assist_field_default_prompt FOREIGN KEY (default_prompt_id) REFERENCES ai_assist_prompts(id) ON DELETE SET NULL,
  CONSTRAINT fk_ai_assist_field_default_context FOREIGN KEY (default_context_preset_id) REFERENCES ai_assist_context_presets(id) ON DELETE SET NULL,
  CONSTRAINT fk_ai_assist_field_default_provider FOREIGN KEY (default_provider_profile_id) REFERENCES ai_assist_provider_profiles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_runs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  request_uuid CHAR(36) NOT NULL UNIQUE,
  user_id INT NULL,
  field_key VARCHAR(160) NOT NULL,
  entity_type VARCHAR(80) NOT NULL,
  entity_id INT NULL,
  parent_context_json LONGTEXT NULL,
  prompt_id INT NOT NULL,
  prompt_version_id INT NOT NULL,
  context_preset_id INT NULL,
  provider_profile_id INT NOT NULL,
  output_mode VARCHAR(60) NOT NULL DEFAULT 'replacement_text',
  current_value_snapshot LONGTEXT NOT NULL,
  current_value_hash CHAR(64) NOT NULL,
  goal LONGTEXT NULL,
  ad_hoc_instruction LONGTEXT NULL,
  instruction_snapshot_json LONGTEXT NULL,
  context_snapshot_json LONGTEXT NULL,
  compiled_messages_json LONGTEXT NOT NULL,
  provider_request_json LONGTEXT NULL,
  provider_response_metadata_json LONGTEXT NULL,
  status ENUM('compiled','pending_local','running','succeeded','failed','cancelled') NOT NULL DEFAULT 'compiled',
  error_code VARCHAR(80) NULL,
  error_message LONGTEXT NULL,
  duration_ms INT NULL,
  input_tokens INT NULL,
  output_tokens INT NULL,
  accepted_action ENUM('replace','append','prepend','copy','rejected') NULL,
  selected_result_index INT NULL,
  accepted_at TIMESTAMP NULL,
  browser_local_nonce_hash CHAR(64) NULL,
  browser_local_expires_at TIMESTAMP NULL,
  browser_local_consumed_at TIMESTAMP NULL,
  started_at TIMESTAMP NULL,
  completed_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ai_assist_runs_field_status (field_key, status, created_at),
  INDEX idx_ai_assist_runs_entity (entity_type, entity_id, created_at),
  INDEX idx_ai_assist_runs_user_created (user_id, created_at),
  INDEX idx_ai_assist_runs_pending_local (status, browser_local_expires_at),
  CONSTRAINT fk_ai_assist_runs_prompt FOREIGN KEY (prompt_id) REFERENCES ai_assist_prompts(id),
  CONSTRAINT fk_ai_assist_runs_prompt_version FOREIGN KEY (prompt_version_id) REFERENCES ai_assist_prompt_versions(id),
  CONSTRAINT fk_ai_assist_runs_context_preset FOREIGN KEY (context_preset_id) REFERENCES ai_assist_context_presets(id) ON DELETE SET NULL,
  CONSTRAINT fk_ai_assist_runs_provider FOREIGN KEY (provider_profile_id) REFERENCES ai_assist_provider_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_assist_run_results (
  id INT AUTO_INCREMENT PRIMARY KEY,
  run_id INT NOT NULL,
  result_index INT NOT NULL,
  result_text LONGTEXT NOT NULL,
  result_metadata_json LONGTEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ai_assist_run_result (run_id, result_index),
  CONSTRAINT fk_ai_assist_run_results_run FOREIGN KEY (run_id) REFERENCES ai_assist_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dialogue Generator (local LLM, sister-site) — also created at runtime by dgen_ensure_schema()
CREATE TABLE IF NOT EXISTS dgen_prompt_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  type VARCHAR(60) NOT NULL DEFAULT 'single_exchange',
  body LONGTEXT NOT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_dgen_prompt_templates_type (type, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dgen_context_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  description LONGTEXT NULL,
  config_json LONGTEXT NOT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dgen_generations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  scene_id INT NULL,
  exchange_id INT NULL,
  draft_id INT NULL,
  operation_type VARCHAR(60) NULL,
  recipe_id INT NULL,
  prompt_template_id INT NULL,
  mode VARCHAR(40) NOT NULL DEFAULT 'single_exchange',
  source_mode VARCHAR(40) NOT NULL DEFAULT 'exchange_plan',
  request_json LONGTEXT NULL,
  response_json LONGTEXT NULL,
  raw_response LONGTEXT NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'generated',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_dgen_generations_scene (scene_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dgen_exchange_drafts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  draft_key VARCHAR(80) NOT NULL,
  scene_id INT NOT NULL,
  title VARCHAR(190) NOT NULL,
  source_recipe_id INT NULL,
  source_template_id INT NULL,
  recipe_snapshot_json LONGTEXT NULL,
  speaker_map_json LONGTEXT NULL,
  context_snapshot_json LONGTEXT NULL,
  user_instructions LONGTEXT NULL,
  object_context LONGTEXT NULL,
  workflow_status VARCHAR(40) NOT NULL DEFAULT 'draft',
  promoted_exchange_id INT NULL,
  row_version INT NOT NULL DEFAULT 1,
  is_archived TINYINT(1) NOT NULL DEFAULT 0,
  created_by VARCHAR(80) DEFAULT 'web-ui',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_dgen_exchange_drafts_key (draft_key),
  UNIQUE KEY uniq_dgen_exchange_drafts_exchange (promoted_exchange_id),
  INDEX idx_dgen_exchange_drafts_scene (scene_id, is_archived, updated_at),
  CONSTRAINT fk_dgen_exchange_drafts_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE,
  CONSTRAINT fk_dgen_exchange_drafts_recipe FOREIGN KEY (source_recipe_id) REFERENCES recipes(id) ON DELETE SET NULL,
  CONSTRAINT fk_dgen_exchange_drafts_template FOREIGN KEY (source_template_id) REFERENCES exchange_recipe_templates(id) ON DELETE SET NULL,
  CONSTRAINT fk_dgen_exchange_drafts_exchange FOREIGN KEY (promoted_exchange_id) REFERENCES scene_exchanges(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dgen_exchange_draft_beats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  draft_id INT NOT NULL,
  beat_key VARCHAR(80) NOT NULL,
  source_beat_order INT NULL,
  beat_order INT NULL,
  speaker_slot VARCHAR(4) NULL,
  original_beat LONGTEXT NULL,
  adapted_beat LONGTEXT NULL,
  original_beat_locked TINYINT(1) NOT NULL DEFAULT 0,
  adapted_beat_locked TINYINT(1) NOT NULL DEFAULT 0,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  row_version INT NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_dgen_draft_beats_key (beat_key),
  UNIQUE KEY uniq_dgen_draft_beats_order (draft_id, beat_order),
  INDEX idx_dgen_draft_beats_active (draft_id, is_active, beat_order),
  CONSTRAINT fk_dgen_draft_beats_draft FOREIGN KEY (draft_id) REFERENCES dgen_exchange_drafts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dgen_exchange_draft_lines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  draft_id INT NOT NULL,
  draft_beat_id INT NOT NULL,
  speaker_slot VARCHAR(4) NULL,
  speaker VARCHAR(190) NULL,
  body LONGTEXT NOT NULL,
  stage_direction LONGTEXT NULL,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(40) NOT NULL DEFAULT 'generated',
  row_version INT NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_dgen_draft_line_beat (draft_id, draft_beat_id),
  INDEX idx_dgen_draft_lines_draft (draft_id, draft_beat_id),
  CONSTRAINT fk_dgen_draft_lines_draft FOREIGN KEY (draft_id) REFERENCES dgen_exchange_drafts(id) ON DELETE CASCADE,
  CONSTRAINT fk_dgen_draft_lines_beat FOREIGN KEY (draft_beat_id) REFERENCES dgen_exchange_draft_beats(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dgen_exchange_draft_line_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  draft_line_id INT NOT NULL,
  generation_id INT NULL,
  version_number INT NOT NULL,
  speaker_slot VARCHAR(4) NULL,
  speaker VARCHAR(190) NULL,
  body LONGTEXT NOT NULL,
  stage_direction LONGTEXT NULL,
  source_type VARCHAR(40) NOT NULL DEFAULT 'generated',
  is_selected TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_dgen_draft_line_version (draft_line_id, version_number),
  INDEX idx_dgen_draft_line_versions_selected (draft_line_id, is_selected),
  CONSTRAINT fk_dgen_draft_line_versions_line FOREIGN KEY (draft_line_id) REFERENCES dgen_exchange_draft_lines(id) ON DELETE CASCADE,
  CONSTRAINT fk_dgen_draft_line_versions_generation FOREIGN KEY (generation_id) REFERENCES dgen_generations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dgen_exchange_draft_beat_field_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  draft_beat_id INT NOT NULL,
  field_key VARCHAR(32) NOT NULL,
  version_number INT NOT NULL,
  body LONGTEXT NOT NULL,
  source_type VARCHAR(40) NOT NULL DEFAULT 'manual',
  is_selected TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_dgen_beat_field_version (draft_beat_id, field_key, version_number),
  INDEX idx_dgen_beat_field_selected (draft_beat_id, field_key, is_selected),
  CONSTRAINT fk_dgen_beat_field_versions_beat FOREIGN KEY (draft_beat_id) REFERENCES dgen_exchange_draft_beats(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dgen_generation_lines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  generation_id INT NOT NULL,
  exchange_beat_id INT NULL,
  line_order INT NOT NULL DEFAULT 0,
  speaker_slot VARCHAR(4) NOT NULL DEFAULT 'A',
  speaker VARCHAR(190) NOT NULL DEFAULT '',
  beat VARCHAR(190) NULL,
  text LONGTEXT NOT NULL,
  action LONGTEXT NULL,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  is_accepted TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_dgen_generation_lines_gen (generation_id, line_order),
  INDEX idx_dgen_generation_lines_beat (exchange_beat_id),
  CONSTRAINT fk_dgen_generation_lines_gen FOREIGN KEY (generation_id) REFERENCES dgen_generations(id) ON DELETE CASCADE,
  CONSTRAINT fk_dgen_generation_lines_beat FOREIGN KEY (exchange_beat_id) REFERENCES scene_exchange_beats(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dgen_prompt_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prompt_template_id INT NOT NULL,
  version_number INT NOT NULL,
  body LONGTEXT NOT NULL,
  model_params_json LONGTEXT NULL,
  change_note VARCHAR(255) NULL,
  created_by VARCHAR(80) DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_dgen_prompt_version (prompt_template_id, version_number),
  INDEX idx_dgen_prompt_versions_template (prompt_template_id, created_at),
  CONSTRAINT fk_dgen_prompt_versions_template FOREIGN KEY (prompt_template_id) REFERENCES dgen_prompt_templates(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
