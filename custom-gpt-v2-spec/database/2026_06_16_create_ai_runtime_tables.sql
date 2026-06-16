CREATE TABLE ai_gpt_profiles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gpt_key VARCHAR(100) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  static_instruction_version VARCHAR(50) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE ai_instruction_fragments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gpt_profile_id BIGINT UNSIGNED NOT NULL,
  instruction_key VARCHAR(150) NOT NULL,
  title VARCHAR(255) NOT NULL,
  instruction_type ENUM('global','routing','task','style','format','tool_policy','safety','output') NOT NULL,
  body MEDIUMTEXT NOT NULL,
  priority INT NOT NULL DEFAULT 100,
  always_include TINYINT(1) NOT NULL DEFAULT 0,
  scope_type VARCHAR(100) NULL,
  scope_id VARCHAR(100) NULL,
  tags JSON NULL,
  effective_from DATETIME NULL,
  effective_to DATETIME NULL,
  version INT NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ai_instruction_key_version (gpt_profile_id, instruction_key, version),
  INDEX idx_ai_instruction_lookup (gpt_profile_id, instruction_key, is_active, priority),
  INDEX idx_ai_instruction_scope (scope_type, scope_id),
  CONSTRAINT fk_ai_instruction_profile FOREIGN KEY (gpt_profile_id) REFERENCES ai_gpt_profiles(id)
);

CREATE TABLE ai_modules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_key VARCHAR(120) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  version VARCHAR(50) NOT NULL DEFAULT '1.0.0',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE ai_operations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_id BIGINT UNSIGNED NOT NULL,
  operation_key VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  when_to_use TEXT NOT NULL,
  handler_class VARCHAR(255) NOT NULL,
  argument_schema JSON NOT NULL,
  result_schema JSON NULL,
  required_instruction_keys JSON NULL,
  required_context_bundle_key VARCHAR(160) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 1,
  is_write TINYINT(1) NOT NULL DEFAULT 0,
  is_destructive TINYINT(1) NOT NULL DEFAULT 0,
  confirmation_policy ENUM('none','before_write','before_destructive','always') NOT NULL DEFAULT 'none',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ai_operations_module (module_id, is_active),
  CONSTRAINT fk_ai_operations_module FOREIGN KEY (module_id) REFERENCES ai_modules(id)
);

CREATE TABLE ai_intent_rules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gpt_profile_id BIGINT UNSIGNED NOT NULL,
  intent_key VARCHAR(160) NOT NULL,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  classifier_hint TEXT NOT NULL,
  example_phrases JSON NULL,
  required_instruction_keys JSON NULL,
  required_context_bundle_key VARCHAR(160) NULL,
  allowed_operation_keys JSON NULL,
  default_operation_key VARCHAR(160) NULL,
  priority INT NOT NULL DEFAULT 100,
  allow_broad_context TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ai_intent_profile_key (gpt_profile_id, intent_key),
  INDEX idx_ai_intent_lookup (gpt_profile_id, is_active, priority),
  CONSTRAINT fk_ai_intent_profile FOREIGN KEY (gpt_profile_id) REFERENCES ai_gpt_profiles(id)
);

CREATE TABLE ai_context_bundles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bundle_key VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  instruction_keys JSON NOT NULL,
  context_source_keys JSON NOT NULL,
  selection_policy JSON NOT NULL,
  max_tokens INT NOT NULL DEFAULT 3000,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE ai_context_fragments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fragment_key VARCHAR(180) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  source_type ENUM('manual','scene','character','relationship','canon','continuity','note') NOT NULL DEFAULT 'manual',
  scope_type VARCHAR(100) NULL,
  scope_id VARCHAR(100) NULL,
  tags JSON NULL,
  priority INT NOT NULL DEFAULT 100,
  token_estimate INT NOT NULL DEFAULT 0,
  effective_from DATETIME NULL,
  effective_to DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ai_context_scope (scope_type, scope_id, is_active, priority),
  INDEX idx_ai_context_source (source_type, is_active, priority)
);

CREATE TABLE ai_request_plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id CHAR(36) NOT NULL UNIQUE,
  gpt_key VARCHAR(100) NOT NULL,
  user_request MEDIUMTEXT NOT NULL,
  detected_intent_key VARCHAR(160) NULL,
  confidence DECIMAL(5,4) NULL,
  extracted_selectors JSON NULL,
  required_instruction_keys JSON NULL,
  required_context_bundle_key VARCHAR(160) NULL,
  allowed_operation_keys JSON NULL,
  planner_response JSON NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ai_request_plans_gpt (gpt_key, created_at),
  INDEX idx_ai_request_plans_intent (detected_intent_key, created_at)
);

CREATE TABLE ai_tool_call_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id CHAR(36) NULL,
  action_name VARCHAR(160) NOT NULL,
  operation_key VARCHAR(160) NULL,
  request_payload JSON NULL,
  response_payload JSON NULL,
  status_code INT NOT NULL DEFAULT 200,
  error_message TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ai_tool_logs_request (request_id),
  INDEX idx_ai_tool_logs_action (action_name, created_at)
);

CREATE TABLE ai_feedback (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id CHAR(36) NULL,
  feedback_type ENUM('good','bad','bug','missing_context','wrong_tool','style_issue','other') NOT NULL,
  message TEXT NULL,
  payload JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ai_feedback_request (request_id),
  INDEX idx_ai_feedback_type (feedback_type, created_at)
);

INSERT INTO ai_gpt_profiles (gpt_key, name, description, static_instruction_version)
VALUES (
  'custom_gpt_v2',
  'Custom GPT v2 Modular Runtime',
  'New isolated modular GPT runtime for dynamic instructions and surgical PHP site context.',
  'v1.0.0'
);

INSERT INTO ai_modules (module_key, name, description) VALUES
('runtime', 'Runtime', 'Manifest, planning, context resolution, and audit tools.'),
('dialogue', 'Dialogue', 'Dialogue generation, revision, retrieval, and saving.'),
('scene', 'Scene', 'Scene lookup and scene-specific context.'),
('character', 'Character', 'Character voice and relationship context.'),
('instructions', 'Instructions', 'Runtime instruction management.');

INSERT INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags)
SELECT id, 'global.runtime.rules', 'Global Runtime Rules', 'global',
'Use only the context returned by the v2 runtime for site-specific facts. Do not invent database records. If required context is missing, ask for the missing selector or call the correct v2 action.',
10, 1, JSON_ARRAY('global','runtime')
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags)
SELECT id, 'writing.dialogue.core', 'Core Dialogue Writing Instructions', 'style',
'When writing dialogue, prioritize character-specific voice, scene objective, subtext, continuity, and clean script formatting. Use only returned character and scene context. Do not import unrelated canon unless provided in the context pack.',
20, 0, JSON_ARRAY('writing','dialogue')
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags)
SELECT id, 'format.script.dialogue', 'Dialogue Script Format', 'format',
'Format dialogue as a clean script excerpt with speaker labels, action beats only where useful, and no explanatory notes unless requested.',
30, 0, JSON_ARRAY('format','dialogue')
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT INTO ai_context_bundles
(bundle_key, name, description, instruction_keys, context_source_keys, selection_policy, max_tokens)
VALUES (
  'dialogue.generation.context',
  'Dialogue Generation Context',
  'Minimal context needed to generate dialogue for a specific scene or character exchange.',
  JSON_ARRAY('global.runtime.rules','writing.dialogue.core','format.script.dialogue'),
  JSON_ARRAY('scene.brief','character.voice','relationship.active','continuity.required'),
  JSON_OBJECT(
    'require_exact_scene_when_available', true,
    'characters_only_from_scene_or_user_request', true,
    'include_deep_canon', false,
    'include_archived_notes', false
  ),
  3500
);

INSERT INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, priority)
SELECT id,
'dialogue.generate',
'Generate Dialogue',
'Use when the user asks to write, draft, improve, rewrite, or generate dialogue for a scene, character exchange, or script excerpt.',
JSON_ARRAY('write dialogue', 'draft the scene', 'create an exchange', 'rewrite this conversation'),
JSON_ARRAY('global.runtime.rules','writing.dialogue.core','format.script.dialogue'),
'dialogue.generation.context',
JSON_ARRAY('scene.lookup','character.voice.lookup','dialogue.save'),
10
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT INTO ai_operations
(module_id, operation_key, name, description, when_to_use, handler_class, argument_schema, is_read, is_write, confirmation_policy)
SELECT id, 'dialogue.save', 'Save Dialogue',
'Save an approved dialogue excerpt to the site.',
'Use only when the user explicitly asks to save, store, update, or commit generated dialogue.',
'App\\AiRuntime\\Operations\\DialogueSaveOperation',
JSON_OBJECT(
  'type', 'object',
  'required', JSON_ARRAY('scene_id','title','dialogue_text'),
  'properties', JSON_OBJECT(
    'scene_id', JSON_OBJECT('type','integer'),
    'title', JSON_OBJECT('type','string'),
    'dialogue_text', JSON_OBJECT('type','string'),
    'notes', JSON_OBJECT('type','string')
  )
),
0, 1, 'before_write'
FROM ai_modules WHERE module_key = 'dialogue';
