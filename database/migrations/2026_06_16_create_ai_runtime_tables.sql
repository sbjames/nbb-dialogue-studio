-- Custom GPT v2 modular runtime tables.
-- Hostinger-safe: no CREATE DATABASE, DROP DATABASE, GRANT, DEFINER, TRIGGER, or PROCEDURE statements.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS ai_gpt_profiles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gpt_key VARCHAR(100) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  static_instruction_version VARCHAR(50) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_instruction_fragments (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_modules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_key VARCHAR(120) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  version VARCHAR(50) NOT NULL DEFAULT '1.0.0',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_operations (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_intent_rules (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_context_bundles (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_context_fragments (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_request_plans (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_tool_call_logs (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_feedback (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id CHAR(36) NULL,
  feedback_type ENUM('good','bad','bug','missing_context','wrong_tool','style_issue','other') NOT NULL,
  message TEXT NULL,
  payload JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ai_feedback_request (request_id),
  INDEX idx_ai_feedback_type (feedback_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO ai_gpt_profiles (gpt_key, name, description, static_instruction_version)
VALUES ('custom_gpt_v2', 'Custom GPT v2 Modular Runtime', 'New isolated modular GPT runtime for dynamic instructions and surgical PHP site context.', 'v1.0.0');

INSERT IGNORE INTO ai_modules (module_key, name, description) VALUES
('runtime', 'Runtime', 'Manifest, planning, context resolution, and audit tools.'),
('writing', 'Writing Packets', 'Current scene, selected scene, and exchange writing packet retrieval.'),
('dialogue', 'Dialogue', 'Dialogue generation, revision, retrieval, and saving.'),
('recipe', 'Recipe Lens', 'Recipe lookup, recipe detail, and scene-tailored recipe previews.'),
('exchange', 'Exchange Workflows', 'Exchange planning, focused exchange context, recipes, dialogue, variables, and compilation.'),
('story', 'Story Engine', 'Outline, scene-card, continuity, scene-order, and generation-brief tools.'),
('scene', 'Scene', 'Scene lookup and scene-specific context.'),
('character', 'Character', 'Character voice and relationship context.'),
('canon', 'Canon', 'Canon facts, continuity implications, and living bible context.'),
('context', 'Context Notes', 'Flexible text blobs such as callbacks, pressure debts, motifs, and song triggers.'),
('instructions', 'Instructions', 'Runtime instruction management.');

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'global.runtime.rules', 'Global Runtime Rules', 'global',
'Use only the context returned by the v2 runtime for site-specific facts. Live runtime data overrides memory, old assumptions, and chat guesses. Do not invent database records. If required context is missing, ask for the missing selector or call the correct v2 action. Use the smallest useful packet or context pack. Never request broad canon by default.',
10, 1, '["global","runtime"]', 2
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'writing.dialogue.core', 'Core Dialogue Writing Instructions', 'style',
'Write stage-playable musical dialogue. Every line should change pressure, status, evidence, embarrassment, playable reaction, song pressure, reversal, or exit state. Prefer short, speakable lines. Avoid decorative cleverness, generic banter, and jokes that do not alter the scene mechanism. Comedy should come from public pressure, status games, bad timing, evidence objects, social traps, precision becoming guilt, false choices, callbacks reversing power, and pressure rhythm. Keep consent, dignity, and public/private boundaries clear. Use only returned character and scene context.',
20, 0, '["writing","dialogue"]', 2
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'writing.adult_farce.boundaries', 'Adult Farce Boundaries', 'style',
'Do not moralise or sanitize adult subject matter. Do not treat sex-positive adult farce as inherently shameful. Keep consent, dignity, and public/private boundaries clear. If a joke turns on exposure, temptation, pressure, or embarrassment, keep it character-led, playable, and boundary-aware instead of making desire itself the punishment.',
21, 0, '["writing","adult","boundaries"]', 1
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'writing.character.defaults', 'Character And Canon Defaults', 'style',
'Use live runtime context and saved canon first. When the returned packet does not say otherwise: Rex is not prudish. He objects to public staging, manipulation, and loss of dignity. Victor frames pressure as generosity and cruelty as social fun. The Card is mechanical, commercial, literal, or pre-recorded unless canon says otherwise. Deprecated items stay deprecated unless the user asks to reconsider them.',
22, 0, '["writing","character","canon"]', 1
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'format.script.dialogue', 'Dialogue Script Format', 'format',
'Format dialogue as a clean script excerpt with speaker labels. Use action beats only where useful. Do not add explanatory notes unless requested. Ordinary dialogue format: heading with scene title and recipe/mode, then SPEAKER: lines, then a short best-next-action line. Focused exchange format: heading with scene title, exchange number, and exchange label, then SPEAKER: lines, then a short best-next-action line.',
30, 0, '["format","dialogue"]', 2
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'policy.save_confirmation', 'Save Confirmation Policy', 'tool_policy',
'Generate in chat first. Only save, update, store, commit, lock, canonise, canonize, compile, or otherwise write to the site after the user explicitly asks for that write. Praise, approval of direction, or requests to continue are not save permission. New implications are not canon automatically. If a rewrite implies a new story, character, continuity, or canon fact, say: This implies: [specific implication]. Save as active, experimental, arc_future, deprecated, locked, or ignore? For write operations, send confirmed=true only when the user has explicitly asked to save/write or has answered yes to a confirmation question.',
15, 0, '["tool","save"]', 2
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'policy.locked_lines', 'Locked Line Protection Policy', 'tool_policy',
'Locked dialogue lines are protected. Do not rewrite, remove, reorder, paraphrase, unlock, or overwrite any line returned with locked=true unless the user explicitly asks to unlock or change that exact locked line. When revising around locked lines, preserve the locked line speaker, text, and order exactly and write around it. If the requested change conflicts with a locked line, explain which locked line blocks the change and ask for explicit unlock/change approval.',
16, 0, '["tool","lock","dialogue"]', 1
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'workflow.action_routing', 'Action Routing Workflow', 'routing',
'Simple dialogue, line rewrite, punch-up, or scene continuation: planRequest, then getContextPack for dialogue.generate, or executeOperation writing.packet.current with mode thin when packet shape is needed. Story planning, outline, structure, scene-card, act order, story engine, or dramaturgy requests: use story.outline.get for the whole play, story.scene.packet.get for one scene, story.continuity.get for continuity, and story.scene_card.save, story.scene.move, or story.generation.save only after explicit approval. Requests to get, show, return, pull, or list the current saved dialogue for each exchange in the current scene: use exchange.dialogue.current_scene; do not use writing.packet.current alone and do not fall back to a scene dialogue version such as Exchange 1 Only. Recipe Lens or every-recipe preview: use writing.packet.current or writing.packet.scene with mode normal, then recipe.list if recipe details are missing, show previews first, save with recipe.previews.save only after approval. Exchange planning: use writing packet mode normal, choose the strongest parent scene recipe unless selected, show ordered exchanges first, save with exchange.plan.save only after approval. Exchange recipes for the current scene or current exchange plan: use exchange.dialogue.current_scene so all exchanges and the current plan are available; use exchange.packet.get only for one specific exchange. Treat saved_exchange_recipes as the saved exchange recipe list and current_exchange_recipe/focused_exchange_recipe as the current exchange micro-recipe. If no saved_exchange_recipes exist, use exchange.recipe_templates.list or exchange_recipe_templates for the actual exchange recipe database from exchange_recipe_templates. Do not use recipe.list for exchange recipes. Do not treat scene recipes, recipe previews, or parent_scene_recipe as exchange recipes. Show exchange recipes first and save with exchange.recipes.save only after approval. Focused exchange writing: use exchange.packet.get mode thin unless continuity requires normal or deep, write only that exchange, prefer focused_exchange_recipe/current_exchange_recipe as the local micro-recipe, and save approved exchange dialogue with exchange.dialogue.save, not dialogue.save. Continuity, contradictions, canon, callbacks, pressure debts, future payoff, or song structure: use story.continuity.get for story-wide review or writing packet mode deep for a dialogue-focused scene; save implications only after status approval.',
18, 0, '["workflow","routing"]', 5
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'workflow.punch_up', 'Punch-Up Workflow', 'task',
'For punch-up, line rewrite, or sharpening requests, preserve locked lines exactly. Only rewrite the requested speakers, exchange, or line ranges. Maintain the pressure engine. Make Rex sharper without making him prudish or passive. Make Victor charming, not cartoonishly cruel. Keep Card lines mechanical or commercial unless canon changes. Show the revision in chat first and save only after explicit approval.',
17, 0, '["workflow","punch_up","dialogue"]', 1
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'workflow.operation_map', 'Operation Map', 'tool_policy',
'Use these v2 operation keys through executeOperation. Put operation-specific arguments inside the executeOperation payload object, for example payload.scene_id and payload.scene_purpose for story.scene_card.save. Read operations: runtime.ping, runtime.diagnostics, writing.packet.current, writing.packet.scene, story.outline.get, story.scene.packet.get, story.continuity.get, story.generations.list, exchange.dialogue.current_scene, exchange.packet.get, exchange.recipe_templates.list, recipe.list, recipe.get, recipe.previews.get, scene.lookup, character.voice.lookup. Write operations after explicit approval only: story.scene_card.save for approved story-card field updates; story.scene.move for approved draft scene ordering changes; story.generation.save for approved story generation briefs or draft records; dialogue.save for approved scene dialogue; recipe.previews.save for approved recipe previews; exchange.plan.save for an approved exchange plan; exchange.recipes.save for approved exchange recipes; exchange.dialogue.save for approved focused exchange dialogue; exchange.variable.save for approved exchange variables; exchange.sequence.compile only when explicitly asked to compile exchanges into full scene dialogue; canon.item.save after the user chooses a canon status; context.text_blob.save for approved callbacks, pressure debts, banned patterns, song triggers, image refs, timeline events, motifs, or design notes; dialogue.line_lock.save only when explicitly requested; character.upsert, scene.upsert, and recipe.upsert only when explicitly requested.',
19, 0, '["workflow","operations"]', 5
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'format.recipe_lens', 'Recipe Lens Format', 'format',
'For Recipe Lens output, use the scene title. For each recipe include fit, best use, risk, song potential, tailored beats using actual scene facts, and a short mini-dialogue if useful. End by offering choices such as generate full dialogue from a selected recipe, combine recipes, revise previews, or save these previews. Do not save previews until the user explicitly asks.',
35, 0, '["format","recipe"]', 2
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'format.exchange_plan', 'Exchange Plan Format', 'format',
'For exchange plans, show parent scene recipe, then each exchange with order, label, target lines, relationship to parent recipe, local pressure, emotional core, entry state, exit state, and required pivot. End by offering to save the plan, generate exchange recipes, or revise the plan. Do not save until the user explicitly asks.',
36, 0, '["format","exchange"]', 2
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'format.exchange_recipes', 'Exchange Recipes Format', 'format',
'For Exchange Recipes output, show the parent scene recipe and the current exchange plan context. For each exchange include exchange order, label, relationship to parent recipe, local recipe engine, pressure mechanism, entry state, exit state, tailored beats, risk, and optional mini-dialogue. The relationship to parent recipe must use one of: starts, intensifies, complicates, reverses, delays, fulfills, transitions. End by offering to revise, write a selected exchange, or save the exchange recipes. Do not save until the user explicitly asks.',
37, 0, '["format","exchange","recipe"]', 1
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'workflow.exchange_dialogue_previews', 'Exchange Recipe Dialogue Preview Workflow', 'task',
'For exchange recipe dialogue previews, infer the active scene and current exchange plan when the user says next exchange, current exchange, exchange recipes, or preview. Use exchange.dialogue.current_scene first so all exchanges, saved dialogue, current plan, saved_exchange_recipes, current_exchange_recipe, and exchange_recipe_templates are available. Generate dialogue previews from saved_exchange_recipes/current_exchange_recipe when present; if none are saved, use exchange_recipe_templates or call exchange.recipe_templates.list for the actual exchange recipe database. Do not use scene recipes, recipe previews, recipe.list, or parent_scene_recipe as the exchange recipe list. If the user says next exchange, choose the next exchange with no current dialogue; if every exchange has dialogue, choose the exchange after the current or mentioned exchange; ask only if no exchange can be inferred from active scene, current plan, or user text. Generate a separate dialogue preview for each saved/current recipe attached to that exchange, or from selected exchange_recipe_templates when no saved recipe is attached. If no exchange_recipes are returned for that exchange, create 2-4 unsaved exchange recipe options first from the exchange plan, parent scene recipe, and format.exchange_recipes; treat missing saved_exchange_recipes the same way, using exchange_recipe_templates rather than scene recipes, then generate one dialogue preview for each option. Label each preview with exchange order, exchange label, recipe title/key, target line count, and whether the recipe is saved or unsaved. Keep the parent scene recipe relationship intact, respect target lines, preserve locked lines exactly, do not change existing saved dialogue, and do not save until explicit approval.',
38, 0, '["workflow","exchange","recipe","dialogue","preview"]', 2
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'workflow.story_engine', 'Story Engine Workflow', 'task',
'For story planning, first decide the smallest scope. Whole-play questions use story.outline.get. One-scene planning uses story.scene.packet.get. Continuity, setup/payoff, contradiction, character arc, motif, song-function, or act-structure review uses story.continuity.get. Work in chat first: diagnose, propose options, and name likely effects before saving. Use story.scene_card.save only for approved scene-card fields, story.scene.move only for approved draft-order moves, and story.generation.save only for approved generation briefs or draft records. Never invent scenes, cards, characters, beats, or saved generations that are not in the packet.',
39, 0, '["workflow","story","planning"]', 1
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_instruction_fragments
(gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, tags, version)
SELECT id, 'format.story_engine', 'Story Engine Output Format', 'format',
'For story-engine output, keep it skimmable and decision-oriented. Use headings such as Diagnosis, Recommended Move, Scene Card Patch, Continuity Effects, Song/Character Effects, and Save Options when relevant. For scene-card patches, list exact field names and proposed values. For scene moves, name the scene, destination act/neighbor scene, and continuity risk. For continuity reviews, separate confirmed facts from inferred risks. End with the smallest useful next action, not a broad menu.',
40, 0, '["format","story","planning"]', 1
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_context_bundles
(bundle_key, name, description, instruction_keys, context_source_keys, selection_policy, max_tokens)
VALUES (
  'dialogue.generation.context',
  'Dialogue Generation Context',
  'Minimal context needed to generate dialogue for a specific scene or character exchange.',
  '["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.punch_up","workflow.action_routing","workflow.operation_map","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.script.dialogue"]',
  '["scene.brief","character.voice","relationship.active","continuity.required"]',
  '{"require_exact_scene_when_available":true,"characters_only_from_scene_or_user_request":true,"include_deep_canon":false,"include_archived_notes":false}',
  3500
);

INSERT IGNORE INTO ai_context_bundles
(bundle_key, name, description, instruction_keys, context_source_keys, selection_policy, max_tokens)
VALUES
('runtime.workflow.context', 'Runtime Workflow Instructions', 'Instruction-only context for routing, save policy, and operation map.', '["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.action_routing","workflow.operation_map"]', '[]', '{"instruction_only":true}', 1800),
('dialogue.rules.context', 'Dialogue Writing Rules Context', 'Instruction-only context for the general dialogue writing rules used before scene-specific facts are added.', '["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.punch_up","workflow.action_routing","workflow.operation_map","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.script.dialogue"]', '[]', '{"instruction_only":true,"scene_selector_required":false}', 3200),
('recipe.lens.context', 'Recipe Lens Workflow Context', 'Instructions and scoped scene facts needed for Recipe Lens work.', '["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.action_routing","workflow.operation_map","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.recipe_lens"]', '["scene.brief","character.voice","continuity.required"]', '{"include_deep_canon":false,"include_archived_notes":false}', 3500),
('exchange.workflow.context', 'Exchange Workflow Context', 'Instructions and scoped scene facts needed for exchange planning, exchange recipes, and focused exchange writing.', '["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.punch_up","workflow.action_routing","workflow.operation_map","workflow.exchange_recipe_scope","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.script.dialogue","format.exchange_plan","format.exchange_recipes","workflow.exchange_dialogue_previews"]', '["scene.brief","character.voice","continuity.required"]', '{"include_deep_canon":false,"include_archived_notes":false}', 4200),
('continuity.review.context', 'Continuity Review Context', 'Instructions and scoped facts for canon, continuity, contradiction, callback, payoff, and song-structure review.', '["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.action_routing","workflow.operation_map","writing.character.defaults"]', '["scene.brief","character.voice","continuity.required"]', '{"include_deep_canon":false,"include_archived_notes":false}', 4500),
('story.planning.context', 'Story Planning Context', 'Instructions and scoped facts for story-engine outline, scene-card, continuity, scene move, and generation planning.', '["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.action_routing","workflow.operation_map","workflow.story_engine","format.story_engine","writing.character.defaults"]', '["scene.brief","character.voice","continuity.required"]', '{"include_outline":true,"include_story_card":true,"include_deep_canon":false,"include_archived_notes":false}', 5200);

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'story.outline', 'Story Outline',
'Use when the user asks to show, pull, inspect, plan, diagnose, or discuss the whole outline, scene order, act structure, or all scenes.',
'["story outline","show outline","pull the scenes","list scenes","scene order","act structure","whole story","story map"]',
'["global.runtime.rules","policy.save_confirmation","workflow.action_routing","workflow.operation_map","workflow.story_engine","format.story_engine"]',
NULL,
'["story.outline.get","story.scene.packet.get","story.continuity.get","story.scene.move"]',
'story.outline.get',
6
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'story.scene.plan', 'Story Scene Planning',
'Use when the user asks to create a new scene or pull, inspect, plan, update, revise, define, or discuss one scene story card, scene purpose, value shift, dramatic question, song function, or scene engine.',
'["create a new scene","add a scene","pull scene","open scene","scene card","plan this scene","define the scene engine","dramatic question","value shift","song function","update scene card"]',
'["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.action_routing","workflow.operation_map","workflow.story_engine","format.story_engine","writing.character.defaults"]',
'story.planning.context',
'["story.scene.packet.get","story.scene_card.save","story.generation.save","story.generations.list","canon.item.save","context.text_blob.save","scene.upsert"]',
'story.scene.packet.get',
7
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'story.scene.move', 'Move Story Scene',
'Use when the user asks to move, reorder, place, cut, restore, or change the act/order of a scene in the current story draft.',
'["move scene","reorder scene","put this scene before","put this scene after","move to act","cut this scene from the outline"]',
'["global.runtime.rules","policy.save_confirmation","workflow.action_routing","workflow.operation_map","workflow.story_engine","format.story_engine"]',
'story.planning.context',
'["story.outline.get","story.scene.move"]',
'story.scene.move',
9
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'story.continuity.review', 'Story Continuity Review',
'Use when the user asks for story continuity, setup/payoff, contradiction, character arc, motif, callback, act logic, song-function, or story-engine review across scenes.',
'["story continuity","setup payoff","setup/payoff","contradiction","character arc","motif","callback","act logic","song function","continuity review"]',
'["global.runtime.rules","policy.save_confirmation","workflow.action_routing","workflow.operation_map","workflow.story_engine","format.story_engine","writing.character.defaults"]',
'story.planning.context',
'["story.continuity.get","story.outline.get","story.scene.packet.get","canon.item.save","context.text_blob.save"]',
'story.continuity.get',
12
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'story.generation.manage', 'Story Generation Records',
'Use when the user asks to create, save, list, review, accept, reject, or archive story generation briefs or GPT story drafts.',
'["story generation","generation brief","save this story draft","save this scene-card draft","list generations","accepted story draft","archive generation"]',
'["global.runtime.rules","policy.save_confirmation","workflow.action_routing","workflow.operation_map","workflow.story_engine","format.story_engine"]',
'story.planning.context',
'["story.generations.list","story.generation.save","story.scene.packet.get"]',
'story.generations.list',
13
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, priority)
SELECT id, 'dialogue.generate', 'Generate Dialogue',
'Use when the user asks to write, draft, improve, rewrite, punch up, or generate dialogue for a scene, character exchange, or script excerpt.',
'["write dialogue","draft the scene","create an exchange","rewrite this conversation","punch up these lines"]',
'["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.punch_up","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.script.dialogue"]',
'dialogue.generation.context',
'["writing.packet.current","writing.packet.scene","exchange.packet.get","scene.lookup","character.voice.lookup","dialogue.save","exchange.dialogue.save"]',
10
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, priority)
SELECT id, 'dialogue.rules.read', 'Read Dialogue Writing Rules',
'Use when the user asks to show, explain, summarize, or list the writing rules or instructions used for dialogue generation without asking to draft dialogue.',
'["writing instructions","writing rules","dialogue rules","dialog rules","instructions you use when generating dialogue","rules you automatically use"]',
'["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.punch_up","workflow.action_routing","workflow.operation_map","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.script.dialogue"]',
'dialogue.rules.context',
'[]',
8
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'dialogue.save', 'Save Dialogue',
'Use when the user asks to save, store, update, commit, canonise, or keep an approved dialogue excerpt.',
'["save this dialogue","store this dialogue","commit the draft","save the scene"]',
'["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.operation_map"]',
'runtime.workflow.context',
'["dialogue.save"]',
'dialogue.save',
20
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'recipe.lens', 'Recipe Lens',
'Use when the user asks to preview recipes, compare recipes, run Recipe Lens, or see how every recipe plays in a scene.',
'["recipe lens","preview every recipe","every recipe","recipe previews","how each recipe plays out"]',
'["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.action_routing","workflow.operation_map","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.recipe_lens"]',
'recipe.lens.context',
'["writing.packet.current","writing.packet.scene","recipe.list","recipe.get","recipe.previews.get","recipe.previews.save"]',
'writing.packet.current',
30
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'exchange.dialogue.preview_recipes', 'Exchange Recipe Dialogue Previews',
'Use when the user asks to generate, write, draft, or preview dialogue variants for the next, current, or selected exchange from each exchange recipe.',
'["preview dialogue for each exchange recipe","dialogue for each exchange recipe","next exchange recipe dialogue","generate dialog for each exchange recipe","write previews for the next exchange","preview dialogue variants"]',
'["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.punch_up","workflow.action_routing","workflow.operation_map","workflow.exchange_recipe_scope","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.script.dialogue","format.exchange_recipes","workflow.exchange_dialogue_previews"]',
'exchange.workflow.context',
'["exchange.dialogue.current_scene","exchange.packet.get","exchange.recipe_templates.list","exchange.dialogue.save"]',
'exchange.dialogue.current_scene',
31
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'exchange.dialogue.read', 'Read Current Exchange Dialogue',
'Use when the user asks to get, show, return, pull, extract, or list the current saved dialogue or lines for each exchange in the current scene or current exchange plan.',
'["dialogue for the exchanges","get exchange dialogue","current saved dialogue for each exchange","show exchange dialogue","return exchange lines"]',
'["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.action_routing","workflow.operation_map","format.script.dialogue"]',
'runtime.workflow.context',
'["exchange.dialogue.current_scene","exchange.packet.get"]',
'exchange.dialogue.current_scene',
32
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'exchange.plan', 'Exchange Plan',
'Use when the user asks to break a scene into exchanges or create an ordered exchange plan.',
'["exchange plan","break the scene into exchanges","ordered exchanges","plan the scene as exchanges"]',
'["global.runtime.rules","policy.save_confirmation","workflow.action_routing","workflow.operation_map","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.exchange_plan"]',
'exchange.workflow.context',
'["writing.packet.current","recipe.list","exchange.plan.save"]',
'writing.packet.current',
35
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'exchange.recipes', 'Exchange Recipes',
'Use when the user asks to create, generate, tailor, show, or revise exchange recipes, micro-recipes, or recipes for each exchange in the current exchange plan.',
'["exchange recipes","recipes for each exchange","tailored exchange recipes","micro-recipes","generate exchange recipes"]',
'["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.action_routing","workflow.operation_map","workflow.exchange_recipe_scope","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.exchange_recipes"]',
'exchange.workflow.context',
'["exchange.dialogue.current_scene","exchange.packet.get","exchange.recipe_templates.list","exchange.recipes.save"]',
'exchange.dialogue.current_scene',
33
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'exchange.write', 'Focused Exchange Writing',
'Use when the user asks to work on, write, revise, punch up, or save one exchange.',
'["work on exchange","write exchange","focused exchange","exchange 2","save this exchange"]',
'["global.runtime.rules","policy.save_confirmation","policy.locked_lines","workflow.punch_up","workflow.action_routing","workflow.operation_map","writing.dialogue.core","writing.adult_farce.boundaries","writing.character.defaults","format.script.dialogue"]',
'exchange.workflow.context',
'["exchange.packet.get","exchange.dialogue.save","exchange.variable.save","exchange.sequence.compile"]',
'exchange.packet.get',
40
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_intent_rules
(gpt_profile_id, intent_key, name, classifier_hint, example_phrases, required_instruction_keys, required_context_bundle_key, allowed_operation_keys, default_operation_key, priority)
SELECT id, 'continuity.review', 'Continuity Review',
'Use when the user asks about canon, contradictions, continuity, callbacks, pressure debts, song structure, or future payoff.',
'["continuity","contradiction","canon","callback","pressure debt","song structure","future payoff"]',
'["global.runtime.rules","policy.save_confirmation","workflow.action_routing","workflow.operation_map","workflow.story_engine","format.story_engine","writing.character.defaults"]',
'continuity.review.context',
'["story.continuity.get","writing.packet.current","writing.packet.scene","canon.item.save","context.text_blob.save"]',
'story.continuity.get',
45
FROM ai_gpt_profiles WHERE gpt_key = 'custom_gpt_v2';

INSERT IGNORE INTO ai_operations
(module_id, operation_key, name, description, when_to_use, handler_class, argument_schema, is_read, is_write, confirmation_policy)
SELECT m.id, x.operation_key, x.name, x.description, x.when_to_use, x.handler_class, x.argument_schema, x.is_read, x.is_write, x.confirmation_policy
FROM (
  SELECT 'runtime' AS module_key, 'runtime.ping' AS operation_key, 'Ping Runtime' AS name, 'Return basic service status and active scene id.' AS description, 'Use to check whether the runtime is reachable.' AS when_to_use, 'App\\AiRuntime\\Operations\\RepositoryOperation' AS handler_class, '{"type":"object","properties":{}}' AS argument_schema, 1 AS is_read, 0 AS is_write, 'none' AS confirmation_policy
  UNION ALL SELECT 'runtime', 'runtime.diagnostics', 'Runtime Diagnostics', 'Return basic database counts and runtime settings.', 'Use for debugging runtime connectivity and setup.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{}}', 1, 0, 'none'
  UNION ALL SELECT 'writing', 'writing.packet.current', 'Get Current Writing Packet', 'Get the compact packet for the active scene.', 'Use for normal dialogue, recipe, exchange, continuity, and scene analysis work when the active scene is implied.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"mode":{"type":"string"}}}', 1, 0, 'none'
  UNION ALL SELECT 'writing', 'writing.packet.scene', 'Get Scene Writing Packet', 'Get the compact packet for a selected scene.', 'Use when the user gives a specific scene_id.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["scene_id"],"properties":{"scene_id":{"type":"integer"},"mode":{"type":"string"}}}', 1, 0, 'none'
  UNION ALL SELECT 'story', 'story.outline.get', 'Get Story Outline', 'Get the current story project, draft, ordered scene outline, and recent generation queue.', 'Use when the user asks to pull scenes, inspect the outline, discuss act structure, or choose a scene to plan.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"limit":{"type":"integer"}}}', 1, 0, 'none'
  UNION ALL SELECT 'story', 'story.scene.packet.get', 'Get Story Scene Packet', 'Get one scene story packet with scene card, characters, exchange summary, continuity, and generation history.', 'Use when the user asks to inspect, plan, revise, or chat about one scene story engine.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"scene_id":{"type":"integer"},"mode":{"type":"string"}}}', 1, 0, 'none'
  UNION ALL SELECT 'story', 'story.continuity.get', 'Get Story Continuity Packet', 'Get outline plus continuity facts, context notes, and an optional target scene packet.', 'Use for story continuity, setup/payoff, contradiction, character arc, motif, callback, act logic, and song-function review.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"scene_id":{"type":"integer"},"mode":{"type":"string"}}}', 1, 0, 'none'
  UNION ALL SELECT 'story', 'story.generations.list', 'List Story Generations', 'List saved story generation briefs and GPT drafts.', 'Use when the user asks to list, review, continue, accept, reject, or archive generation work.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"scene_id":{"type":"integer"},"limit":{"type":"integer"},"include_archived":{"type":"boolean"}}}', 1, 0, 'none'
  UNION ALL SELECT 'story', 'story.scene_card.save', 'Save Story Scene Card', 'Save approved scene story-card field updates.', 'Use only after showing proposed scene-card field changes and receiving explicit permission to save them.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["scene_id"],"properties":{"scene_id":{"type":"integer"},"scene_type":{"type":"string"},"structural_beat":{"type":"string"},"scene_purpose":{"type":"string"},"opposing_force":{"type":"string"},"dramatic_question":{"type":"string"},"thematic_question":{"type":"string"},"entry_state":{"type":"string"},"exit_state":{"type":"string"},"value_start":{"type":"string"},"value_end":{"type":"string"},"value_shift":{"type":"string"},"inciting_incident":{"type":"string"},"progressive_complication":{"type":"string"},"crisis_question":{"type":"string"},"climax_choice":{"type":"string"},"resolution":{"type":"string"},"objective":{"type":"string"},"obstacle":{"type":"string"},"stakes":{"type":"string"},"urgency":{"type":"string"},"pressure":{"type":"string"},"emotional_core":{"type":"string"},"public_witnesses":{"type":"string"},"evidence_object":{"type":"string"},"deadline":{"type":"string"},"song_trigger":{"type":"string"},"song_type":{"type":"string"},"song_function":{"type":"string"},"motifs_json":{"type":"string"},"setup_payoff_json":{"type":"string"},"gpt_brief":{"type":"string"},"notes":{"type":"string"},"status":{"type":"string"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'story', 'story.scene.move', 'Move Story Scene', 'Move one scene in the current draft order.', 'Use only after showing the proposed move and receiving explicit permission to save the order change.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["scene_id"],"properties":{"scene_id":{"type":"integer"},"before_scene_id":{"type":"integer"},"after_scene_id":{"type":"integer"},"act_number":{"type":"integer"},"section_label":{"type":"string"},"status":{"type":"string"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'story', 'story.generation.save', 'Save Story Generation', 'Create or update an approved story generation brief or GPT draft record.', 'Use only after the user asks to save, store, accept, reject, or archive a story-generation brief or draft.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"generation_id":{"type":"integer"},"scene_id":{"type":"integer"},"generation_scene_id":{"type":"integer"},"generation_type":{"type":"string"},"title":{"type":"string"},"brief":{"type":"string"},"output_text":{"type":"string"},"acceptance_notes":{"type":"string"},"status":{"type":"string"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'exchange', 'exchange.packet.get', 'Get Exchange Writing Packet', 'Get focused context for one scene exchange, including focused_exchange_recipe and saved_exchange_recipes.', 'Use for focused exchange writing, exchange recipes, and exchange punch-up. Use saved_exchange_recipes as the exchange recipe list; parent_scene_recipe is macro context only.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"exchange_id":{"type":"integer"},"scene_id":{"type":"integer"},"exchange_order":{"type":"integer"},"order":{"type":"integer"},"mode":{"type":"string"}}}', 1, 0, 'none'
  UNION ALL SELECT 'exchange', 'exchange.dialogue.current_scene', 'Get Current Scene Exchange Dialogue', 'Get the current exchange plan for a scene plus current saved dialogue for every exchange in order. Also includes saved_exchange_recipes and exchange_recipe_templates.', 'Use when the user asks for exchange dialogue, dialogue previews from exchange recipes, or saved exchange recipes for the current scene or current exchange plan. Use exchanges[].saved_exchange_recipes as the saved exchange recipe list and exchange_recipe_templates when none are saved.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"scene_id":{"type":"integer"}}}', 1, 0, 'none'
  UNION ALL SELECT 'exchange', 'exchange.recipe_templates.list', 'List Exchange Recipe Templates', 'List active exchange/dialogue recipe templates from exchange_recipe_templates.', 'Use when the user asks for exchange recipes, dialogue exchange recipes, or micro-recipes and no saved_exchange_recipes exist yet. Do not use recipe.list for exchange recipes.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{}}', 1, 0, 'none'
  UNION ALL SELECT 'recipe', 'recipe.list', 'List Active Recipes', 'List all active pressure/dialogue recipes.', 'Use for Recipe Lens, recipe selection, and recipe comparison.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{}}', 1, 0, 'none'
  UNION ALL SELECT 'recipe', 'recipe.get', 'Get Recipe Detail', 'Get one recipe by id or slug.', 'Use when recipe details are needed for a selected recipe.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"recipe_id":{"type":"integer"},"recipe_slug":{"type":"string"},"id":{"type":"string"}}}', 1, 0, 'none'
  UNION ALL SELECT 'recipe', 'recipe.previews.get', 'Get Saved Recipe Previews', 'Get saved recipe previews for a scene.', 'Use when the user asks for previously saved recipe previews.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"scene_id":{"type":"integer"}}}', 1, 0, 'none'
  UNION ALL SELECT 'recipe', 'recipe.previews.save', 'Save Recipe Previews', 'Save approved tailored recipe previews for a scene.', 'Use only after showing Recipe Lens previews and receiving user permission to save them.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["previews"],"properties":{"scene_id":{"type":"integer"},"previews":{"type":"array"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'exchange', 'exchange.plan.save', 'Save Exchange Plan', 'Save an approved ordered exchange plan for a scene.', 'Use only after showing the exchange plan and receiving user permission to save it.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["exchanges"],"properties":{"scene_id":{"type":"integer"},"parent_scene_recipe_id":{"type":"integer"},"parent_scene_recipe_slug":{"type":"string"},"label":{"type":"string"},"exchanges":{"type":"array"},"notes":{"type":"string"},"make_current":{"type":"boolean"},"source_prompt":{"type":"string"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'exchange', 'exchange.recipes.save', 'Save Exchange Recipes', 'Save approved tailored exchange recipes.', 'Use only after showing exchange recipes and receiving user permission to save them.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"recipes":{"type":"array"},"recipe":{"type":"object"},"exchange_id":{"type":"integer"},"scene_id":{"type":"integer"},"exchange_order":{"type":"integer"},"order":{"type":"integer"},"make_current":{"type":"boolean"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'exchange', 'exchange.dialogue.save', 'Save Exchange Dialogue', 'Save accepted dialogue for one exchange.', 'Use only after the user explicitly asks to save approved dialogue for one exchange.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"exchange_id":{"type":"integer"},"scene_id":{"type":"integer"},"exchange_order":{"type":"integer"},"order":{"type":"integer"},"label":{"type":"string"},"version_label":{"type":"string"},"lines":{"type":"array"},"dialogue_text":{"type":"string"},"notes":{"type":"string"},"make_current":{"type":"boolean"},"source_prompt":{"type":"string"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'exchange', 'exchange.variable.save', 'Save Exchange Variable', 'Save one exchange-scoped variable.', 'Use only after the user asks to save an exchange-scoped variable.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"exchange_id":{"type":"integer"},"scene_id":{"type":"integer"},"exchange_order":{"type":"integer"},"order":{"type":"integer"},"key":{"type":"string"},"variable_key":{"type":"string"},"value":{"type":"string"},"variable_value":{"type":"string"},"status":{"type":"string"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'exchange', 'exchange.sequence.compile', 'Compile Exchanges To Dialogue', 'Compile current exchange drafts into a full scene dialogue version.', 'Use only when the user explicitly asks to compile or save the exchange sequence as full scene dialogue.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","properties":{"scene_id":{"type":"integer"},"exchange_plan_id":{"type":"integer"},"plan_id":{"type":"integer"},"label":{"type":"string"},"version_label":{"type":"string"},"notes":{"type":"string"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'canon', 'canon.item.save', 'Save Canon Item', 'Save a canon variable or implication.', 'Use only when the user explicitly asks to save/canonise a fact or chooses active, experimental, deprecated, locked, scene_specific, arc_future, or contradiction.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["key","value"],"properties":{"key":{"type":"string"},"value":{"type":"string"},"status":{"type":"string"},"entity_type":{"type":"string"},"entity_id":{"type":"integer"},"entity_name":{"type":"string"},"scene_id":{"type":"integer"},"priority":{"type":"integer"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'context', 'context.text_blob.save', 'Save Text Blob', 'Save a flexible living-bible text item.', 'Use for callbacks, pressure debts, banned patterns, song triggers, image refs, timeline events, motifs, or design notes only after user approval.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["title","body"],"properties":{"title":{"type":"string"},"body":{"type":"string"},"type":{"type":"string"},"item_type":{"type":"string"},"status":{"type":"string"},"tags":{"type":"string"},"scene_id":{"type":"integer"},"character_id":{"type":"integer"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'dialogue', 'dialogue.line_lock.save', 'Save Line Lock', 'Lock or unlock a single dialogue line.', 'Use only when the user explicitly asks to lock or unlock a line.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["line_id","locked"],"properties":{"line_id":{"type":"integer"},"locked":{"type":"boolean"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'character', 'character.upsert', 'Upsert Character', 'Create or update a character record.', 'Use only when the user explicitly asks to save or update a character.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["name"],"properties":{"name":{"type":"string"},"slug":{"type":"string"},"archetype":{"type":"string"},"core_identity":{"type":"string"},"current_want":{"type":"string"},"current_fear":{"type":"string"},"current_state":{"type":"string"},"arc_notes":{"type":"string"},"voice_notes":{"type":"string"},"do_not_write":{"type":"string"},"status":{"type":"string"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'scene', 'scene.upsert', 'Upsert Scene', 'Create or update a scene record.', 'Use only when the user explicitly asks to save or update a scene.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["title"],"properties":{"title":{"type":"string"},"slug":{"type":"string"},"act_number":{"type":"integer"},"scene_number":{"type":"number"},"location":{"type":"string"},"summary":{"type":"string"},"pressure":{"type":"string"},"emotional_core":{"type":"string"},"public_witnesses":{"type":"string"},"evidence_object":{"type":"string"},"deadline":{"type":"string"},"exit_state":{"type":"string"},"song_trigger":{"type":"string"},"status":{"type":"string"},"make_active":{"type":"boolean"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'recipe', 'recipe.upsert', 'Upsert Recipe', 'Create or update a recipe.', 'Use only when the user explicitly asks to save or update a recipe.', 'App\\AiRuntime\\Operations\\RepositoryOperation', '{"type":"object","required":["title"],"properties":{"title":{"type":"string"},"slug":{"type":"string"},"category":{"type":"string"},"summary":{"type":"string"},"abstract_beats":{"type":"array"},"pressure_type":{"type":"string"},"fit_notes":{"type":"string"},"risk_notes":{"type":"string"},"is_active":{"type":"boolean"}}}', 0, 1, 'before_write'
  UNION ALL SELECT 'scene', 'scene.lookup', 'Scene Lookup', 'Look up one selected scene by id.', 'Use when the GPT needs the selected scene record before planning or saving.', 'App\\AiRuntime\\Operations\\SceneLookupOperation', '{"type":"object","required":["scene_id"],"properties":{"scene_id":{"type":"integer"}}}', 1, 0, 'none'
  UNION ALL SELECT 'character', 'character.voice.lookup', 'Character Voice Lookup', 'Look up voice context for selected characters, usually scoped to a scene.', 'Use when the GPT needs selected character voices without fetching all characters.', 'App\\AiRuntime\\Operations\\CharacterVoiceLookupOperation', '{"type":"object","properties":{"scene_id":{"type":"integer"},"characters":{"type":"array"}}}', 1, 0, 'none'
  UNION ALL SELECT 'dialogue', 'dialogue.save', 'Save Dialogue', 'Save an approved dialogue excerpt to the site.', 'Use only when the user explicitly asks to save, store, update, or commit generated dialogue.', 'App\\AiRuntime\\Operations\\DialogueSaveOperation', '{"type":"object","required":["scene_id","title","dialogue_text"],"properties":{"scene_id":{"type":"integer"},"title":{"type":"string"},"dialogue_text":{"type":"string"},"notes":{"type":"string"}}}', 0, 1, 'before_write'
) x
JOIN ai_modules m ON m.module_key = x.module_key;
