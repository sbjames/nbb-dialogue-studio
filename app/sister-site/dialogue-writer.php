<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/dialogue-generator-lib.php';

sister_site_require_admin();
dgen_ensure_schema();

$scenes = Repository::getAllScenes();
$characters = Repository::getAllCharacters();
$recipes = Repository::getAllRecipes();
$templates = rows('SELECT id, title, label, use_for, beats_json, required_pivot, risk_notes FROM exchange_recipe_templates WHERE is_active=1 ORDER BY title LIMIT 200');

$recipeOptions = [];
foreach ($recipes as $recipe) {
    $beats = json_decode((string)($recipe['abstract_beats_json'] ?? '[]'), true);
    $recipeOptions[] = [
        'key' => 'recipe:' . (int)$recipe['id'],
        'kind' => 'recipe',
        'id' => (int)$recipe['id'],
        'title' => (string)$recipe['title'],
        'summary' => (string)($recipe['summary'] ?? ''),
        'beats' => is_array($beats) ? array_values(array_map('strval', $beats)) : [],
    ];
}
foreach ($templates as $template) {
    $raw = json_decode((string)($template['beats_json'] ?? '[]'), true);
    $beats = [];
    foreach (is_array($raw) ? $raw : [] as $beat) {
        $text = is_array($beat) ? (string)($beat['label'] ?? $beat['beat'] ?? '') : (string)$beat;
        if (trim($text) !== '') {
            $beats[] = trim($text);
        }
    }
    $recipeOptions[] = [
        'key' => 'template:' . (int)$template['id'],
        'kind' => 'template',
        'id' => (int)$template['id'],
        'title' => (string)$template['title'],
        'summary' => (string)($template['use_for'] ?? ''),
        'beats' => $beats,
    ];
}
usort($recipeOptions, static fn(array $a, array $b): int => strcasecmp($a['title'], $b['title']));

$sceneCharacters = [];
foreach ($scenes as $scene) {
    $sceneId = (int)$scene['id'];
    $sceneCharacters[$sceneId] = array_map(static fn(array $row): array => [
        'character_id' => (int)($row['character_id'] ?? $row['id'] ?? 0),
        'name' => (string)($row['name'] ?? ''),
        'role_label' => (string)($row['role_label'] ?? ''),
        'scene_want' => (string)($row['scene_want'] ?? ''),
        'tactic' => (string)($row['tactic'] ?? ''),
        'leverage_notes' => (string)($row['leverage_notes'] ?? ''),
        'risk_notes' => (string)($row['risk_notes'] ?? ''),
        'current_state' => (string)($row['scene_current_state'] ?? $row['current_state'] ?? ''),
    ], Repository::sceneCharacters($sceneId));
}

$bootData = [
    'csrfToken' => csrf_token(),
    'draftApiUrl' => 'dialogue-generator-drafts-api.php',
    'activeSceneId' => Repository::getCurrentSceneId(),
    'scenes' => array_map(static fn(array $scene): array => [
        'id' => (int)$scene['id'],
        'slug' => (string)($scene['slug'] ?? ''),
        'title' => (string)$scene['title'],
        'act' => $scene['act_number'],
        'act_number' => $scene['act_number'],
        'scene_number' => $scene['scene_number'],
        'location' => (string)($scene['location'] ?? ''),
        'summary' => (string)($scene['summary'] ?? ''),
        'pressure' => (string)($scene['pressure'] ?? ''),
        'emotional_core' => (string)($scene['emotional_core'] ?? ''),
        'public_witnesses' => (string)($scene['public_witnesses'] ?? ''),
        'evidence_object' => (string)($scene['evidence_object'] ?? ''),
        'deadline' => (string)($scene['deadline'] ?? ''),
        'exit_state' => (string)($scene['exit_state'] ?? ''),
        'song_trigger' => (string)($scene['song_trigger'] ?? ''),
        'status' => (string)($scene['status'] ?? 'active'),
    ], $scenes),
    'characters' => array_map(static fn(array $character): array => [
        'id' => (int)$character['id'],
        'name' => (string)$character['name'],
        'voice' => trim(implode("\n", array_filter([
            !empty($character['archetype']) ? 'Archetype: ' . $character['archetype'] : '',
            !empty($character['voice_notes']) ? 'Voice: ' . $character['voice_notes'] : '',
            !empty($character['current_want']) ? 'Wants: ' . $character['current_want'] : '',
            !empty($character['current_fear']) ? 'Fears: ' . $character['current_fear'] : '',
            !empty($character['do_not_write']) ? 'Do not write: ' . $character['do_not_write'] : '',
        ]))),
    ], $characters),
    'sceneCharacters' => $sceneCharacters,
    'recipes' => $recipeOptions,
    'contextBlocks' => dgen_context_blocks(),
];

sister_site_page_start('Dialogue Writer', 'dialogue-writer');
?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
  <style>
    .dw-main{min-height:100vh;background:radial-gradient(1100px 460px at 50% -8%, rgba(58,157,140,.20), transparent 62%), #121212;color:#f3f1ea;font-family:ui-sans-serif,system-ui,-apple-system,'Segoe UI',sans-serif;padding:0 24px 130px;}
    .dw-main ::selection{background:#2f857733;}
    .dw-main input,.dw-main select,.dw-main textarea{box-sizing:border-box;}
    .dw-wrap{max-width:680px;margin:0 auto;display:flex;flex-direction:column;gap:40px;}
    .dw-head{padding:44px 2px 0;}
    .dw-eyebrow{margin:0 0 8px;font-size:11px;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:#7f9a92;}
    .dw-title{margin:0;font-family:'Source Serif 4',Georgia,serif;font-weight:700;font-size:36px;line-height:1.15;letter-spacing:-.01em;color:#faf8f2;}
    .dw-title-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
    .dw-title-btn{display:block;margin:0;padding:0;border:0;background:transparent;text-align:left;font:inherit;color:inherit;cursor:pointer;}
    .dw-title-btn:hover{color:#dfeee8;}
    .dw-active-badge{display:inline-flex;align-items:center;min-height:24px;padding:0 9px;border-radius:999px;border:1px solid rgba(127,208,187,.42);background:rgba(47,133,119,.18);color:#7fd0bb;font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;font-family:ui-sans-serif,system-ui,-apple-system,'Segoe UI',sans-serif;}
    .dw-title-picker{margin-top:12px;width:100%;min-height:42px;border:1px solid rgba(127,154,146,.45);border-radius:10px;background:#141416;color:#f3f1ea;font-size:15px;font-weight:700;padding:8px 12px;}
    .dw-bar{display:flex;align-items:center;justify-content:space-between;gap:10px;position:sticky;top:0;background:rgba(18,18,18,.82);backdrop-filter:blur(10px);border-bottom:1px solid rgba(255,255,255,.08);padding:14px 2px;margin:0 -2px -6px;z-index:20;flex-wrap:wrap;}
    .dw-scene-select{border:none;background:transparent;font-size:13px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#a8a49a;cursor:pointer;padding:2px 0;max-width:48%;}
    .dw-version-select{border:1px solid transparent;background:transparent;font-size:13px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#a8a49a;cursor:pointer;padding:4px 0;max-width:48%;}
    .dw-bar-actions{display:flex;align-items:center;gap:10px;margin-left:auto;}
    .dw-scene-editor{border:1px solid rgba(255,255,255,.09);border-radius:18px;padding:16px;background:#19191b;box-shadow:0 20px 44px -28px rgba(0,0,0,.7);display:flex;flex-direction:column;gap:14px;margin-top:-24px;}
    .dw-scene-editor-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;}
    .dw-scene-editor-head p{margin:0;font-size:12px;line-height:1.45;color:#8a8680;max-width:34rem;}
    .dw-scene-editor-grid{display:grid;grid-template-columns:1fr;gap:10px;}
    .dw-scene-field{display:flex;flex-direction:column;gap:5px;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#8a8680;}
    .dw-scene-field input,.dw-scene-field select,.dw-scene-field textarea{width:100%;border:1px solid rgba(255,255,255,.14);border-radius:9px;background:#141416;color:#f3f1ea;font:inherit;font-size:14px;font-weight:500;letter-spacing:normal;text-transform:none;padding:8px 10px;}
    .dw-scene-field textarea{resize:vertical;line-height:1.4;}
    .dw-scene-field.is-wide{grid-column:1/-1;}
    .dw-scene-field-row{display:flex;align-items:center;gap:7px;}
    .dw-scene-field-row input{flex:1;min-width:0;}
    .dw-scene-ai{width:34px;height:34px;flex:0 0 auto;display:inline-flex;align-items:center;justify-content:center;border-radius:9px;border:1px solid rgba(95,191,171,.35);background:rgba(95,191,171,.08);color:#7fd0bb;cursor:pointer;font-family:inherit;}
    .dw-scene-ai:hover{background:rgba(95,191,171,.15);border-color:rgba(127,208,187,.55);}
    .dw-scene-ai.is-below{align-self:flex-start;width:auto;min-height:32px;padding:0 10px;gap:6px;font-size:12px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;}
    .dw-scene-tabs{display:flex;gap:8px;flex-wrap:wrap;border-bottom:1px solid rgba(255,255,255,.08);padding-bottom:10px;}
    .dw-scene-tab{min-height:34px;padding:0 12px;border-radius:999px;border:1px solid rgba(255,255,255,.14);background:transparent;color:#a8a49a;font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;cursor:pointer;font-family:inherit;}
    .dw-scene-tab.is-active{background:rgba(95,191,171,.12);border-color:rgba(95,191,171,.4);color:#7fd0bb;}
    .dw-scene-character-list{display:flex;flex-direction:column;gap:12px;grid-column:1/-1;}
    .dw-scene-character-card{border:1px solid rgba(255,255,255,.1);border-radius:14px;padding:12px;background:#141416;display:flex;flex-direction:column;gap:10px;}
    .dw-scene-character-head{display:flex;align-items:center;gap:8px;justify-content:space-between;flex-wrap:wrap;}
    .dw-scene-character-head select{min-height:34px;flex:1;min-width:180px;border:1px solid rgba(255,255,255,.14);border-radius:8px;padding:6px 10px;font:inherit;background:#1b1b1d;color:#f3f1ea;}
    .dw-scene-character-grid{display:grid;grid-template-columns:1fr;gap:10px;}
    .dw-scene-editor-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding-top:2px;}
    @media (min-width: 42rem){.dw-scene-editor-grid,.dw-scene-character-grid{grid-template-columns:1fr 1fr;}.dw-scene-field.is-third{grid-column:auto;}.dw-scene-editor{padding:18px;}}
    .dw-pill{display:inline-flex;align-items:center;gap:7px;min-height:36px;padding:0 15px;border-radius:20px;border:1px solid rgba(255,255,255,.14);background:rgba(255,255,255,.04);color:#e9e6dd;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;font-family:inherit;}
    .dw-pill:hover{background:rgba(255,255,255,.09);}
    .dw-pill.is-open{background:rgba(255,255,255,.09);border-color:rgba(255,255,255,.28);}
    .dw-viewwrap{position:relative;}
    .dw-scrim{position:fixed;inset:0;z-index:29;}
    .dw-viewpanel{position:absolute;top:calc(100% + 8px);right:0;width:224px;background:#1b1b1d;border:1px solid rgba(255,255,255,.1);border-radius:12px;box-shadow:0 16px 40px rgba(0,0,0,.5);padding:14px;display:flex;flex-direction:column;gap:11px;z-index:30;}
    .dw-viewpanel-head{display:flex;align-items:center;justify-content:space-between;gap:8px;}
    .dw-viewpanel-head p{margin:0;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#7a776f;}
    .dw-linkbtn{background:transparent;border:0;padding:0;font-size:11px;font-weight:600;color:#5fbfab;cursor:pointer;font-family:inherit;}
    .dw-check{display:flex;align-items:center;gap:9px;font-size:13px;color:#e9e6dd;cursor:pointer;}
    .dw-check input{width:14px;height:14px;accent-color:#c98f36;cursor:pointer;margin:0;}
    .dw-check.dw-check-sep{border-top:1px solid rgba(255,255,255,.08);padding-top:11px;margin-top:11px;}
    .dw-exchanges{display:flex;flex-direction:column;}
    .dw-ex{display:flex;flex-direction:column;gap:2px;}
    .dw-ex-head{display:flex;align-items:center;justify-content:center;gap:8px;position:relative;}
    .dw-ex-head p{margin:0;font-size:11px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#6f6b62;cursor:pointer;}
    .dw-lockall{display:inline-flex;align-items:center;gap:5px;position:absolute;right:0;cursor:pointer;font-size:10px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#6f6b62;}
    .dw-lockall input{width:13px;height:13px;accent-color:#c98f36;cursor:pointer;margin:0;}
    .dw-card{border:1px solid rgba(255,255,255,.09);border-radius:18px;padding:22px;display:flex;flex-direction:column;gap:16px;background:#19191b;margin-bottom:12px;box-shadow:0 20px 44px -28px rgba(0,0,0,.7);}
    .dw-card-title{min-height:30px;border:none;border-bottom:1px solid transparent;padding:2px 0;font-family:'Source Serif 4',Georgia,serif;font-size:19px;font-weight:700;color:#faf8f2;background:transparent;width:100%;}
    .dw-card-title:focus{outline:none;border-bottom:1px solid rgba(255,255,255,.18);}
    .dw-divider{height:1px;background:rgba(255,255,255,.08);}
    .dw-card-toolbar{display:flex;flex-wrap:wrap;align-items:center;gap:2px;}
    .dw-ex-viewwrap{position:relative;display:inline-flex;}
    .dw-ex-viewpanel{position:absolute;top:calc(100% + 8px);right:0;z-index:35;width:220px;background:#1b1b1d;border:1px solid rgba(255,255,255,.12);border-radius:12px;box-shadow:0 16px 40px rgba(0,0,0,.5);padding:12px;display:flex;flex-direction:column;gap:10px;}
    .dw-ex-viewpanel p{margin:0;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#7a776f;}
    .dw-tbtn{display:inline-flex;align-items:center;gap:6px;min-height:32px;padding:0 10px;border-radius:8px;border:none;background:transparent;color:#e9e6dd;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;font-family:inherit;}
    .dw-tbtn:hover{background:rgba(255,255,255,.06);}
    .dw-tbtn.is-open{background:rgba(255,255,255,.07);color:#7fd0bb;}
    .dw-tbtn.ai{color:#7fd0bb;}
    .dw-tbtn.dw-right{margin-left:auto;}
    .dw-setup{display:flex;flex-direction:column;gap:10px;padding:16px;background:rgba(255,255,255,.035);border-radius:12px;}
    .dw-speakers{display:flex;gap:10px;flex-wrap:wrap;}
    .dw-speaker{display:flex;flex-direction:column;gap:4px;font-size:12px;font-weight:600;color:#a8a49a;flex:1;min-width:140px;}
    .dw-speaker-row{display:flex;gap:6px;align-items:center;}
    .dw-speaker select{min-height:34px;flex:1;min-width:0;border:1px solid rgba(255,255,255,.14);border-radius:8px;padding:6px 10px;font:inherit;background:#141416;color:#f3f1ea;}
    .dw-speaker-remove{width:34px;height:34px;padding:0;border-radius:8px;border:1px solid rgba(226,104,92,.3);background:transparent;color:#e2685c;cursor:pointer;font-size:14px;}
    .dw-addspeaker{align-self:flex-start;background:transparent;border:0;padding:0;font-size:13px;font-weight:600;color:#8a8680;cursor:pointer;font-family:inherit;}
    .dw-setup textarea{border:1px solid rgba(255,255,255,.14);border-radius:8px;padding:10px 12px;font:inherit;font-size:14px;resize:vertical;width:100%;background:#141416;color:#f3f1ea;}
    .dw-beat{border:1px solid rgba(255,255,255,.1);border-radius:14px;overflow:hidden;display:flex;flex-direction:column;cursor:pointer;background:#141416;box-shadow:none;}
    .dw-beat.is-selected{border-color:#2f8577;box-shadow:0 2px 14px rgba(47,133,119,.18);}
    .dw-beat-head{display:flex;align-items:center;gap:10px;padding:12px 16px;background:rgba(255,255,255,.03);border-bottom:1px solid rgba(255,255,255,.07);}
    .dw-beat-num{flex:0 0 auto;width:24px;height:24px;border-radius:50%;background:#2f8577;color:#fff;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;}
    .dw-beat-slot{border:1px solid rgba(255,255,255,.14);border-radius:8px;background:#141416;color:#f3f1ea;font-size:13px;font-weight:700;cursor:pointer;padding:6px 28px 6px 10px;}
    .dw-beat-slot option{background:#141416;color:#f3f1ea;}
    .dw-beat-lock{margin-left:auto;display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#8a8680;cursor:pointer;}
    .dw-beat-lock.is-locked{color:#c98f36;}
    .dw-beat-lock input{width:14px;height:14px;accent-color:#c98f36;cursor:pointer;margin:0;}
    .dw-beat-linewrap{padding:16px 16px 4px;display:flex;align-items:center;gap:8px;}
    .dw-beat-line{border:none;padding:0;font-family:'Source Serif 4',Georgia,serif;font-size:18px;line-height:1.5;resize:vertical;width:100%;flex:1;background:transparent;color:#f3f1ea;}
    .dw-beat-line:focus{outline:none;}
    .dw-cyc{flex:0 0 auto;width:26px;height:26px;padding:0;border-radius:6px;border:1px solid rgba(255,255,255,.14);background:transparent;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#e9e6dd;}
    .dw-beat-grid{margin:12px 16px 16px;padding:12px;background:rgba(255,255,255,.03);border-radius:10px;display:grid;grid-template-columns:1fr 1fr;gap:12px;}
    .dw-beat-grid.is-single{grid-template-columns:1fr;}
    .dw-beat-grid label{display:flex;flex-direction:column;gap:5px;font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#8a8680;}
    .dw-beat-grid textarea{border:1px solid rgba(255,255,255,.12);border-radius:8px;padding:7px 9px;font:inherit;font-size:13px;font-weight:400;text-transform:none;letter-spacing:normal;color:#f3f1ea;resize:vertical;width:100%;background:#1b1b1d;}
    .dw-beat-tools{display:flex;flex-direction:column;gap:8px;padding:14px 16px;background:rgba(255,255,255,.03);border-top:1px solid rgba(255,255,255,.07);}
    .dw-beat-tools-row{display:flex;flex-wrap:wrap;gap:8px;}
    .dw-icobtn{width:32px;height:32px;padding:0;border-radius:8px;border:1px solid rgba(255,255,255,.14);background:transparent;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#f3f1ea;}
    .dw-icobtn:disabled{color:#c2c1b9;cursor:default;}
    .dw-btn-solid{min-height:34px;padding:0 14px;border-radius:8px;border:none;background:#2f8577;color:#f3f1ea;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;}
    .dw-btn-teal{min-height:34px;padding:0 14px;border-radius:8px;border:1px solid rgba(95,191,171,.35);background:transparent;color:#7fd0bb;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:6px;}
    .dw-btn-teal.slim{padding:0 12px;}
    .dw-btn-danger{min-height:34px;padding:0 14px;border-radius:8px;border:1px solid rgba(226,104,92,.4);background:transparent;color:#e2685c;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;}
    .dw-dialog{cursor:pointer;background:#1a1a1a;border:1px solid rgba(255,255,255,.09);border-radius:18px;padding:12px 14px;box-shadow:0 22px 50px -30px rgba(0,0,0,.65);display:flex;flex-direction:column;gap:0;}
    .dw-genbar{display:flex;align-items:center;gap:8px;margin-bottom:8px;padding-bottom:8px;border-bottom:1px solid rgba(255,255,255,.08);}
    .dw-genbtn{min-height:32px;padding:0 12px;border-radius:8px;border:1px solid rgba(95,191,171,.35);background:transparent;color:#7fd0bb;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;font-family:inherit;}
    .dw-genbtn:hover{background:rgba(255,255,255,.06);}
    .dw-line{padding:4px 0;}
    .dw-line-row{display:flex;align-items:flex-start;gap:8px;}
    .dw-line-rail{flex:0 0 auto;display:flex;flex-direction:column;align-items:center;gap:4px;}
    .dw-avatar{width:28px;height:28px;border-radius:50%;background:var(--sc);color:#fff;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,.16);margin-top:1px;}
    .dw-line-cyc{flex:0 0 auto;width:26px;height:26px;padding:0;border-radius:6px;border:1px solid var(--bd);background:transparent;display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--sc);}
    .dw-line-main{flex:1;display:flex;flex-direction:column;row-gap:2px;column-gap:0;}
    .dw-line-meta{display:flex;align-items:center;gap:8px;justify-content:space-between;height:24px;min-height:0;line-height:1;}
    .dw-line-meta p{margin:0;font-size:11px;line-height:1;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--sc);}
    .dw-line-lock{display:inline-flex;align-items:center;cursor:pointer;}
    .dw-line-lock input{width:13px;height:13px;accent-color:#c98f36;cursor:pointer;margin:0;}
    .dw-bubble-row{display:flex;align-items:center;gap:6px;}
    .dw-bubble{cursor:pointer;background:var(--bb);border:1px solid var(--bd);border-radius:13px 13px 13px 4px;padding:7px 11px;max-width:min(100%, 34rem);flex-grow:0;overflow:visible;}
    .dw-bubble p{margin:0;font-family:Arial;font-size:16px;line-height:1.35;color:#f3f1ea;}
    .dw-stage{background:transparent;border:1px dashed rgba(255,255,255,.15);border-radius:13px 13px 13px 4px;padding:7px 11px;max-width:min(100%, 34rem);margin-top:4px;}
    .dw-stage p{margin:0;font-family:'Source Serif 4',Georgia,serif;font-size:14px;line-height:1.35;font-style:italic;color:#8a8680;}
    .dw-edit{padding:10px 2px 8px;display:flex;flex-direction:column;gap:10px;}
    .dw-edit-text{border:1px solid #e0d8c2;border-radius:8px;padding:10px 12px;font-family:'Source Serif 4',Georgia,serif;font-size:17px;resize:vertical;background:#fffdf7;width:100%;color:#1a1a1a;}
    .dw-edit-vers{display:flex;align-items:center;gap:6px;justify-content:center;}
    .dw-edit-vers span{font-size:11px;color:#8a8680;font-weight:600;}
    .dw-vbtn{width:28px;height:28px;padding:0;border-radius:6px;border:1px solid #e0d8c2;background:#fffdf7;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#57564f;}
    .dw-edit-tools{display:flex;flex-wrap:wrap;gap:6px;align-items:center;}
    .dw-ebtn{width:32px;height:32px;padding:0;border-radius:8px;border:1px solid #e0d8c2;background:#fffdf7;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#57564f;}
    .dw-ebtn.lock.is-locked{border-color:#e8c48c;background:#fdf3e4;color:#b17b25;}
    .dw-ebtn.regen{border-color:#cfe3df;color:#215c54;}
    .dw-ebtn.del{border-color:#f0d0d0;color:#a35a4f;}
    .dw-ebtn.more{color:#8a8680;margin-left:auto;}
    .dw-more{border:1px solid #e0d8c2;border-radius:10px;padding:14px;display:flex;flex-direction:column;gap:12px;background:#fdfaf2;}
    .dw-more-row{display:flex;gap:10px;flex-wrap:wrap;}
    .dw-more label{display:flex;flex-direction:column;gap:4px;font-size:12px;font-weight:600;color:#57564f;}
    .dw-more-row label{flex:1;min-width:140px;}
    .dw-more input,.dw-more select{min-height:34px;border:1px solid #e0d8c2;border-radius:8px;padding:6px 10px;font:inherit;background:#fff;color:#1a1a1a;}
    .dw-more textarea{border:1px solid #e0d8c2;border-radius:8px;padding:8px 10px;font:inherit;resize:vertical;width:100%;background:#fff;color:#1a1a1a;}
    .dw-more-actions{display:flex;flex-wrap:wrap;gap:6px;padding-top:2px;border-top:1px solid #e0d8c2;margin-top:2px;}
    .dw-more-ai{min-height:32px;padding:0 12px;border-radius:8px;border:1px solid #cfe3df;background:#fff;color:#215c54;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;}
    .dw-addline{align-self:flex-start;margin:10px 0 8px;background:transparent;border:0;padding:0;font-size:13px;font-weight:600;color:#a89f80;cursor:pointer;font-family:inherit;}
    .dw-addex{align-self:center;min-height:42px;padding:0 20px;border-radius:22px;border:1px solid rgba(255,255,255,.14);background:rgba(255,255,255,.04);color:#e9e6dd;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;}
    .dw-addex:hover{background:rgba(255,255,255,.09);}
    .dw-empty{margin:0;text-align:center;font-size:13px;color:#6f6b62;}
    .dw-toast{position:fixed;bottom:18px;left:50%;transform:translateX(-50%);z-index:60;max-width:min(560px,90vw);background:#1b1b1d;border:1px solid rgba(255,255,255,.14);border-radius:10px;padding:10px 16px;font-size:13px;color:#e9e6dd;box-shadow:0 16px 40px rgba(0,0,0,.5);}
    .dw-toast.bad{border-color:rgba(226,104,92,.5);color:#e2685c;}
    .dw-toast.ok{border-color:rgba(95,191,171,.5);color:#7fd0bb;}
    .dw-toast[hidden]{display:none;}
  </style>
  <main class="main dw-main">
    <div class="dw-wrap" data-dw-root></div>
    <div class="dw-toast" data-dw-toast hidden></div>

    <label class="dgen-ai-bridge" aria-hidden="true">
      AI workflow payload
      <textarea data-dw-ai-target></textarea>
      <button type="button" data-ai-assist-trigger data-dw-ai-trigger data-ai-field-key="exchange_draft.beats" data-ai-field-label="Exchange draft">AI Assist</button>
    </label>

    <div class="modal" data-dw-recipe-review hidden role="dialog" aria-modal="true" aria-labelledby="dw-recipe-review-title">
      <section class="modal-panel dgen-review-panel">
        <header class="modal-header">
          <h2 id="dw-recipe-review-title">Review generalized recipe</h2>
          <button type="button" class="btn ghost" data-dw-review-close>Close</button>
        </header>
        <div class="modal-body">
          <label class="field">Recipe title<input data-dw-generalized-title></label>
          <label class="field">Use for<textarea rows="2" data-dw-generalized-use></textarea></label>
          <div data-dw-generalized-beats></div>
        </div>
        <footer class="modal-footer">
          <button type="button" class="btn" data-dw-review-close>Cancel</button>
          <button type="button" class="btn primary" data-dw-save-generalized>Save reusable recipe</button>
        </footer>
      </section>
    </div>
  </main>
  <script>window.NBB_DGEN_DRAFTS = <?= json_encode($bootData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
  <script src="<?= h(sister_site_asset_url('assets/js/dialogue-writer.js')) ?>"></script>
<?php sister_site_page_end(); ?>
