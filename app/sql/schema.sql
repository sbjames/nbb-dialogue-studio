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
  INDEX idx_scenes_order (act_number, scene_number)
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
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_dialogue_lines_version (dialogue_version_id, line_order),
  INDEX idx_dialogue_lines_scene (scene_id, line_order),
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
