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
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_dialogue_lines_version (dialogue_version_id, line_order),
  INDEX idx_dialogue_lines_scene (scene_id, line_order),
  INDEX idx_dialogue_lines_exchange (exchange_id, exchange_order),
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
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_exchange_dialogue_lines_version (exchange_dialogue_version_id, line_order),
  INDEX idx_exchange_dialogue_lines_exchange (exchange_id, line_order),
  INDEX idx_exchange_dialogue_lines_locked (is_locked),
  CONSTRAINT fk_exchange_dialogue_lines_version FOREIGN KEY (exchange_dialogue_version_id) REFERENCES exchange_dialogue_versions(id) ON DELETE CASCADE,
  CONSTRAINT fk_exchange_dialogue_lines_exchange FOREIGN KEY (exchange_id) REFERENCES scene_exchanges(id) ON DELETE CASCADE,
  CONSTRAINT fk_exchange_dialogue_lines_scene FOREIGN KEY (scene_id) REFERENCES scenes(id) ON DELETE CASCADE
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
