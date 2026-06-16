-- Exchange Recipes feature migration.
-- Hostinger-safe and repeatable: no CREATE DATABASE, DROP DATABASE, GRANT, DEFINER, TRIGGER, or PROCEDURE statements.

SET NAMES utf8mb4;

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

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('exchange_context_budget_thin', '{"scene_mode":"thin","exchange_dialogue_lines":20,"exchange_summaries":12,"variables":8}'),
('exchange_context_budget_normal', '{"scene_mode":"normal","exchange_dialogue_lines":40,"exchange_summaries":20,"variables":14}'),
('exchange_context_budget_deep', '{"scene_mode":"deep","exchange_dialogue_lines":80,"exchange_summaries":40,"variables":30}');

INSERT IGNORE INTO exchange_recipe_templates (id, slug, title, label, category, ui_prefix, tone_intensity, scene_modes_json, use_for, beats_json, required_pivot, comedy_engine_json, default_a_act, default_b_response, risk_notes, is_active) VALUES
(1, 'comedy__flirtatious_comment_literal_misread', 'Flirtatious Comment → Literal Misread → Awkward Clarification', '[COMEDY] Flirtatious Comment → Literal Misread → Awkward Clarification → Honest Permission', 'comedy', '[COMEDY]', 'low', '["[COMEDY] awkward flirting","[COMEDY] accidental honesty","[COMEDY] consent check"]', 'Comic sexual tension, double meanings, awkward flirting, accidental honesty.', '["A makes a flirtatious or suggestive comment.","B misreads it too literally, too innocently, or too intensely.","A clarifies, but the clarification makes the wording more awkward.","B reveals they were not offended, only surprised or amused.","Both recalibrate with a joke, invitation, or boundary."]', 'The misunderstanding becomes permission to be more honest or more playful.', '["[COMEDY] misunderstanding","[COMEDY] bad wording","[COMEDY] desire translated badly"]', '[COMEDY] tease', '[COMEDY] misreads', 'Must keep consent and character dignity clear; do not let awkwardness become shame.', 1),
(2, 'comedy__smooth_intent_practical_interruption', 'Smooth Intent → Practical Interruption → Awkward Logistics', '[COMEDY] Smooth Intent → Practical Interruption → Awkward Logistics → Intimacy Survives', 'comedy', '[COMEDY]', 'low', '["[COMEDY] awkward logistics","[COMEDY] flirtation","[COMEDY] consent check"]', 'Sex-positive comedy where practical details interrupt erotic confidence.', '["A tries to create a smooth, sexy, or romantic moment.","B interrupts with a practical question or logistical concern.","A tries to stay sexy while answering something deeply unsexy.","The practical detail exposes insecurity, over-planning, or competence.","The moment becomes funnier but not ruined."]', 'Practicality interrupts erotic performance without killing consent, warmth, or desire.', '["[COMEDY] practical interruption","[COMEDY] bad timing","[COMEDY] competence as intimacy"]', '[COMEDY] smooth intent', '[COMEDY] practical interruption', 'Risk of becoming generic logistics unless the practical detail exposes character or pressure.', 1);
