<?php
require_once __DIR__ . '/../src/bootstrap.php';
if (!is_installed()) {
    header('Location: ../install/');
    exit;
}
require_admin();

$siteName = setting('site_name', 'NBB Dialogue Studio');

$newbiePath = [
    [
        'title' => '1. Choose the active scene',
        'where' => 'Control Panel -> Write',
        'why' => 'The active scene is the default scene the Custom GPT reads when you ask for writing, recipe previews, continuity, or exchange work.',
        'example' => 'Set "Birthday Pressure" as active before asking the GPT to write that scene.',
        'prompt' => 'Use the active scene. Tell me the title, pressure, main characters, evidence object, deadline, and current saved dialogue before we write.',
    ],
    [
        'title' => '2. Fill the scene and character facts',
        'where' => 'Control Panel -> Scenes, Characters, and Living Bible',
        'why' => 'The GPT can only write from the live packet. Add pressure, wants, fears, voice notes, rules, canon, callbacks, and banned patterns before expecting precise output.',
        'example' => 'Add Rex as "dignity fighter" and put his current scene want in the scene-character state.',
        'prompt' => 'Review the active scene packet. What important scene, character, canon, or rule fields are missing before writing?',
    ],
    [
        'title' => '3. Preview recipes before drafting',
        'where' => 'Control Panel -> Recipe Lens',
        'why' => 'Recipe Lens shows how every pressure recipe would actually play in this specific scene, so you can pick the best engine instead of guessing.',
        'example' => 'Compare a false choice recipe against an evidence trap recipe before drafting Rex and Victor.',
        'prompt' => 'Use the active scene. Generate a Scene-Tailored Recipe Preview for every active recipe. For each recipe include fit, tailored beats with actual character names, pressure path, 3-5 line mini-dialogue, best use, risk, and song potential. After showing the list, ask whether to save the previews.',
    ],
    [
        'title' => '4. Draft in chat, then save only what you accept',
        'where' => 'Custom GPT chat and Control Panel -> Dialogue',
        'why' => 'The GPT should generate first and save only after you explicitly approve. Saves are additive, so accepted drafts become versions instead of destructive overwrites.',
        'example' => 'Ask for 12 lines, punch up twice, then save the version you actually want.',
        'prompt' => 'Use Recipe 2 from the preview and generate a full 14-line dialogue exchange for the active scene. Keep it playable and sharp. Do not save yet.',
    ],
    [
        'title' => '5. Lock good lines and iterate safely',
        'where' => 'Control Panel -> Dialogue or Exchange Script',
        'why' => 'Locked lines tell the GPT and the site which lines must stay exact while weaker lines can change.',
        'example' => 'Lock the one perfect Rex line, then ask the GPT to punch up the surrounding lines.',
        'prompt' => 'Punch up only the unlocked weak lines in the active scene. Keep locked lines exactly. Preserve the current pressure engine. Do not save yet.',
    ],
    [
        'title' => '6. Use exchanges when a scene is too large',
        'where' => 'Control Panel -> Exchanges and Exchange Script',
        'why' => 'Exchange planning breaks a full scene into smaller pressure turns. The parent scene recipe stays the macro engine while each exchange gets a local micro-recipe.',
        'example' => 'Plan five exchanges, write exchange 2 only, save it, then compile all accepted exchanges into one full scene draft.',
        'prompt' => 'Use the active scene. Generate a scene exchange plan under the best parent scene recipe. For each exchange include order, label, target line count, local pressure, emotional core, required pivot, entry state, exit state, and relationship to the parent scene recipe. Show the plan first and ask whether to save it.',
    ],
];

$concepts = [
    [
        'term' => 'Active scene',
        'meaning' => 'The scene currently selected for normal GPT writing requests.',
        'example' => 'If Celeste at the Piano is active, "write dialogue" means write for that scene unless you specify another scene.',
    ],
    [
        'term' => 'Writing packet',
        'meaning' => 'A compact bundle of scene, character, canon, rule, recipe, dialogue, and exchange data sent to the GPT through Actions.',
        'example' => 'Thin mode is for ordinary drafting; normal mode is for Recipe Lens and exchange planning; deep mode is for continuity and canon review.',
    ],
    [
        'term' => 'Recipe',
        'meaning' => 'A stored pressure pattern that gives dialogue a mechanism, not just a tone.',
        'example' => 'A false choice recipe can make Victor seem generous while removing every dignified option from Rex.',
    ],
    [
        'term' => 'Recipe Lens',
        'meaning' => 'A preview workflow that tailors every active recipe to the current scene before you choose one.',
        'example' => 'The same recipe might be strong for a public embarrassment scene and weak for a private apology scene.',
    ],
    [
        'term' => 'Exchange',
        'meaning' => 'A focused pressure turn inside a larger scene.',
        'example' => 'Exchange 2 might be "the card confirms the detail" with a six-line target and a required pivot from denial to guilt.',
    ],
    [
        'term' => 'Parent scene recipe',
        'meaning' => 'The macro pressure engine for the full scene. Exchange recipes must serve it.',
        'example' => 'The scene can use "Offer Refusal Evidence Trap" while exchange 3 uses a smaller "Practical Interruption" micro-recipe.',
    ],
    [
        'term' => 'Canon variable',
        'meaning' => 'A key-value story fact with status and priority.',
        'example' => 'entity=Rex, key=private_want, value=Rex wants control of the spectacle.',
    ],
    [
        'term' => 'Context item',
        'meaning' => 'Flexible living-bible text such as callbacks, motifs, pressure debts, banned patterns, world rules, image references, or design notes.',
        'example' => 'A banned pattern can tell the GPT never to write jokes where objects judge the room.',
    ],
    [
        'term' => 'Locked line',
        'meaning' => 'A dialogue line that should stay exact during rewrites and punch-up.',
        'example' => 'Lock line 5 if it is perfect and ask the GPT to rewrite only the unlocked lines around it.',
    ],
    [
        'term' => 'Runtime instruction',
        'meaning' => 'A database-stored GPT v2 rule that can be attached to writing tasks without rebuilding the Custom GPT.',
        'example' => 'A rule called writing.dialogue.pacing can be attached to Dialogue writing and Rules summary.',
    ],
];

$featureGuides = [
    [
        'id' => 'active-scene',
        'category' => 'Start',
        'title' => 'Write Dashboard and Active Scene',
        'where' => 'Control Panel -> Write',
        'explanation' => 'Use this section to pick the scene the GPT should treat as current, edit the active scene fields, and copy high-value daily prompts.',
        'example' => 'Set a scene active, fill in pressure, emotional core, public witnesses, evidence object, deadline, exit state, and song trigger, then ask the GPT to write from that live context.',
        'prompt' => 'Write a sharp 10-line exchange for the active scene. Use the best pressure recipe automatically. Do not save yet.',
    ],
    [
        'id' => 'scene-fields',
        'category' => 'Setup',
        'title' => 'Scene Records',
        'where' => 'Control Panel -> Scenes or Write -> Edit active scene',
        'explanation' => 'Scene records define the pressure container: title, act, scene number, location, summary, pressure, emotional core, public witnesses, evidence object, deadline, exit state, song trigger, and status.',
        'example' => 'Pressure: "Victor turns the birthday gift into public proof that Rex has already accepted." Evidence object: "the pre-written card." Deadline: "the song starts after the toast."',
        'prompt' => 'Create or update a scene called [SCENE TITLE]. Pressure: [PRESSURE]. Emotional core: [CORE]. Evidence object: [OBJECT]. Deadline: [DEADLINE]. Save it as active.',
    ],
    [
        'id' => 'characters',
        'category' => 'Setup',
        'title' => 'Character Profiles',
        'where' => 'Control Panel -> Characters',
        'explanation' => 'Character profiles store identity, current wants, fears, state, arc notes, voice notes, and do-not-write boundaries. These are the defaults the GPT should respect.',
        'example' => 'Rex: sincere and articulate, wants dignity, fears public staging, voice is precise under pressure, do not write him as prudish or passive.',
        'prompt' => 'Save or update the character [NAME]. Core identity: [IDENTITY]. Current want: [WANT]. Current fear: [FEAR]. Voice notes: [VOICE]. Do not write: [BOUNDARY].',
    ],
    [
        'id' => 'scene-character-state',
        'category' => 'Setup',
        'title' => 'Scene-Character State',
        'where' => 'Control Panel -> Scenes -> Assign character to scene',
        'explanation' => 'This connects a character to one scene with a role, scene want, tactic, leverage, risk, and current state. It lets the same character behave differently in different scenes.',
        'example' => 'Victor can be "pressure source" in one scene, with the tactic "make cruelty look generous," while being defensive in another.',
        'prompt' => 'For the active scene, set [CHARACTER] as [ROLE]. Scene want: [WANT]. Tactic: [TACTIC]. Leverage: [LEVERAGE]. Risk: [RISK]. Current state: [STATE].',
    ],
    [
        'id' => 'living-bible',
        'category' => 'Bible',
        'title' => 'Living Bible Context Items',
        'where' => 'Control Panel -> Living Bible',
        'explanation' => 'Use context items for evolving information that is not a neat key-value fact: notes, pressure debts, callbacks, song triggers, banned patterns, motifs, relationships, timeline events, image references, design notes, and world rules.',
        'example' => 'Type: callback. Title: "Card wording returns." Body: "The exact phrase on the card should return later as a status reversal." Tags: card,callback,act1.',
        'prompt' => 'Save this as a [TYPE] context item for [SCENE OR GLOBAL]: [TEXT]. Status: active. Tags: [TAGS].',
    ],
    [
        'id' => 'canon',
        'category' => 'Bible',
        'title' => 'Canon Variables',
        'where' => 'Control Panel -> Living Bible -> Canon variable',
        'explanation' => 'Canon variables are durable facts with entity type, entity name, key, value, status, priority, and optional scene scope. Use them for facts the GPT should treat as real.',
        'example' => 'Entity type: character. Entity name: Rex. Variable key: private_want. Value: Rex wants control of the spectacle, not just escape. Status: arc_future.',
        'prompt' => 'This is canon: [FACT]. Save it for [ENTITY] as [active, experimental, deprecated, locked, scene_specific, arc_future, or contradiction].',
    ],
    [
        'id' => 'statuses',
        'category' => 'Bible',
        'title' => 'Statuses',
        'where' => 'Scenes, Characters, Bible, Rules, Exchanges',
        'explanation' => 'Statuses tell the GPT how strongly to treat an item. Active is current truth. Experimental is provisional. Deprecated is old and should not be used by default. Locked is authoritative. Scene-specific applies only to one scene. Arc-future is true later. Contradiction marks a conflict to resolve.',
        'example' => 'Store "Rex later enjoys controlling the spectacle" as arc_future instead of active if the current act has not reached that point.',
        'prompt' => 'This implies: [IMPLICATION]. Save as active, experimental, arc_future, deprecated, locked, scene_specific, contradiction, or ignore?',
    ],
    [
        'id' => 'recipes',
        'category' => 'Recipes',
        'title' => 'Pressure Recipes',
        'where' => 'Control Panel -> Recipes',
        'explanation' => 'Recipes are reusable dialogue-pressure patterns. Each recipe has a title, category, summary, abstract beats, pressure type, fit notes, risk notes, and active flag.',
        'example' => 'A recipe can define beats such as public offer, dignified refusal, evidence object reappears, refusal becomes guilt, and social exit closes.',
        'prompt' => 'Create a recipe called [TITLE]. Category: dialogue_pressure. Summary: [SUMMARY]. Abstract beats: [BEATS]. Pressure type: [TYPE]. Fit notes: [FIT]. Risk notes: [RISK].',
    ],
    [
        'id' => 'recipe-lens',
        'category' => 'Recipes',
        'title' => 'Recipe Lens',
        'where' => 'Control Panel -> Recipe Lens and Custom GPT',
        'explanation' => 'Recipe Lens asks the GPT to preview every active recipe against the current scene with fit, tailored beats, pressure path, mini-dialogue, risk, best use, and song potential.',
        'example' => 'Instead of asking "what recipe is best," preview all recipes and choose the one whose risk and pressure path fit the scene.',
        'prompt' => 'Preview every major recipe for the active scene. Tailor each one to the actual characters, object, pressure, current wants, and risks. Show fit, tailored beats, mini-dialogue, best use, risk, and song potential.',
    ],
    [
        'id' => 'saved-previews',
        'category' => 'Recipes',
        'title' => 'Saved Recipe Previews',
        'where' => 'Control Panel -> Recipe Lens',
        'explanation' => 'Saved previews let you keep the useful Recipe Lens results attached to the scene so you can return later without re-running the full comparison.',
        'example' => 'Save the previews after a strong comparison, then later ask the GPT to retrieve the saved previews before drafting.',
        'prompt' => 'Save those recipe previews for the active scene.',
    ],
    [
        'id' => 'dialogue-paste',
        'category' => 'Dialogue',
        'title' => 'Paste Dialogue Version',
        'where' => 'Control Panel -> Dialogue',
        'explanation' => 'Paste accepted dialogue in SPEAKER: line format, choose the scene and recipe if known, add a version label and notes, and save it as the current dialogue version.',
        'example' => "VICTOR: It is a gift, Rex.\nREX: A gift does not usually need witnesses.",
        'prompt' => 'Save this as [VERSION LABEL]. Use the active scene and the selected recipe if known.',
    ],
    [
        'id' => 'dialogue-editor',
        'category' => 'Dialogue',
        'title' => 'Current Dialogue Editor',
        'where' => 'Control Panel -> Dialogue -> Current dialogue for active scene',
        'explanation' => 'Edit the current dialogue version line by line. You can change speakers, add lines above or below, delete lines, mark stage directions, lock lines, show exchange groups, and save a new version label.',
        'example' => 'Add a stage direction between two Rex lines, lock the strongest Victor line, then save a new manual edit version.',
        'prompt' => 'Read the current saved dialogue for the active scene. Suggest only line-level edits that preserve locked lines exactly. Do not save yet.',
    ],
    [
        'id' => 'line-locks',
        'category' => 'Dialogue',
        'title' => 'Line Locks',
        'where' => 'Control Panel -> Dialogue, Exchange Script, or Custom GPT',
        'explanation' => 'Line locks protect exact wording. Use them when a line is approved and should survive future rewrites or punch-up.',
        'example' => 'Lock lines 2 and 5, then ask for a Rex-only punch-up of the remaining lines.',
        'prompt' => 'Lock lines [LINE NUMBERS]. Then punch up only the unlocked lines. Keep locked lines exactly.',
    ],
    [
        'id' => 'stage-directions',
        'category' => 'Dialogue',
        'title' => 'Stage Directions',
        'where' => 'Dialogue editors',
        'explanation' => 'Choose Stage Directions as the speaker when a line is action, beat, or staging rather than spoken dialogue. The editor displays those lines differently.',
        'example' => 'Stage Directions: Rex notices the printed signature before Victor says anything.',
        'prompt' => 'Add sparse stage directions only where they change pressure or clarify playable action. Keep spoken dialogue dominant.',
    ],
    [
        'id' => 'exchange-plans',
        'category' => 'Exchanges',
        'title' => 'Scene Exchange Plans',
        'where' => 'Control Panel -> Exchanges',
        'explanation' => 'An exchange plan breaks a scene into ordered pressure turns. Each exchange stores label, target line count, local pressure, emotional core, entry state, exit state, required pivot, evidence, witnesses, deadline, song pressure, and status.',
        'example' => 'Exchange 1 starts the public trap. Exchange 2 makes the evidence object confirm too much. Exchange 3 reverses status.',
        'prompt' => 'Use the active scene. Choose the strongest scene-level recipe, then generate an ordered exchange plan for the full scene. Each exchange needs order, label, target line count, local pressure, emotional core, required pivot, entry state, exit state, and how it serves the parent scene recipe. Show it first; do not save until I approve.',
    ],
    [
        'id' => 'exchange-fields',
        'category' => 'Exchanges',
        'title' => 'Exchange Fields',
        'where' => 'Control Panel -> Exchanges -> Exchange fields',
        'explanation' => 'Exchange fields are the focused context for one pressure turn. Keep them specific so the GPT can write only that exchange without drifting into the rest of the scene.',
        'example' => 'Local pressure: "The card proves Rex knew the party would be public." Required pivot: "Rex denies too precisely and makes himself look guilty."',
        'prompt' => 'Revise exchange [NUMBER] only. Tighten local pressure, emotional core, entry state, exit state, and required pivot. Keep the parent scene recipe unchanged.',
    ],
    [
        'id' => 'exchange-recipe-templates',
        'category' => 'Exchanges',
        'title' => 'Exchange Recipe Templates',
        'where' => 'Control Panel -> Exchanges -> Add exchange recipe template',
        'explanation' => 'Templates are reusable micro-recipes for smaller exchange turns. They can fill label, use-for text, beats, required pivot, comedy engine, default A act, default B response, and risk notes.',
        'example' => 'Template: "Smooth Intent -> Practical Interruption" for a character who tries to keep social grace while reality interrupts the performance.',
        'prompt' => 'Create an exchange recipe template called [TITLE]. Use for: [USE]. Beats: [BEATS]. Required pivot: [PIVOT]. Risk notes: [RISK].',
    ],
    [
        'id' => 'exchange-recipes',
        'category' => 'Exchanges',
        'title' => 'Tailored Exchange Recipes',
        'where' => 'Control Panel -> Exchanges -> Exchange recipe',
        'explanation' => 'A tailored exchange recipe is the local beat pattern for one exchange. It must say how it serves the parent scene recipe: starts, intensifies, complicates, reverses, delays, fulfills, or transitions.',
        'example' => 'Exchange 2 may "complicate" the parent recipe by making Victor seem helpful while the evidence object traps Rex.',
        'prompt' => 'Use the active scene and current exchange plan. Generate tailored exchange recipes for every exchange. Each exchange recipe must name how it serves the parent scene recipe: starts, intensifies, complicates, reverses, delays, fulfills, or transitions. Show them first and ask whether to save.',
    ],
    [
        'id' => 'exchange-variables',
        'category' => 'Exchanges',
        'title' => 'Exchange Variables',
        'where' => 'Control Panel -> Exchanges -> Variables',
        'explanation' => 'Exchange variables store local notes for one exchange: pivot phrases, callbacks, banned patterns, pressure debts, private truths, or local writing constraints.',
        'example' => 'Key: pivot_phrase. Value: "A gift does not usually need witnesses." Status: locked.',
        'prompt' => 'Save this as an exchange variable for exchange [NUMBER]. Type: [TYPE]. Key: [KEY]. Value: [VALUE]. Status: [STATUS].',
    ],
    [
        'id' => 'exchange-dialogue',
        'category' => 'Exchanges',
        'title' => 'Exchange Dialogue',
        'where' => 'Control Panel -> Exchanges -> Exchange dialogue',
        'explanation' => 'Write and save dialogue for one exchange without replacing the whole scene. This is the safest way to build a large scene in pieces.',
        'example' => 'Write only exchange 2 at a six-line target, save it as "Exchange 2 draft A," then move to exchange 3.',
        'prompt' => 'Work on exchange [NUMBER] of the active scene. Get the exchange writing packet, keep the parent scene recipe intact, and write only that exchange at its target line count. Do not save until I approve.',
    ],
    [
        'id' => 'exchange-script',
        'category' => 'Exchanges',
        'title' => 'Exchange Script Page',
        'where' => 'Exchange Script',
        'explanation' => 'This page shows a plan rail and editable script cards for every exchange. It is designed for line-by-line exchange drafting, version labels, locks, stage directions, add/delete controls, and alternate line options.',
        'example' => 'Open Exchange Script, edit exchange 3, add two alternate versions of a Rex line, choose the best one, and save exchange 3.',
        'prompt' => 'Show me the current saved dialogue for every exchange in the active scene, in exchange order. Then recommend which exchange needs the next rewrite.',
    ],
    [
        'id' => 'line-alternates',
        'category' => 'Exchanges',
        'title' => 'Alternate Lines',
        'where' => 'Exchange Script -> line alternate button',
        'explanation' => 'Alternate lines let you keep several possible versions of one line while choosing which body is active in the script.',
        'example' => 'Keep a sharper Rex alternate and a softer Rex alternate, then select the one that best preserves the pressure turn.',
        'prompt' => 'Give me three alternate versions of line [NUMBER]. One sharper, one more wounded, and one more publicly controlled. Do not save yet.',
    ],
    [
        'id' => 'compile-exchanges',
        'category' => 'Exchanges',
        'title' => 'Compile Exchanges to Full Scene Dialogue',
        'where' => 'Control Panel -> Exchanges -> Current exchange plan',
        'explanation' => 'Compiling gathers the current saved exchange drafts into one normal scene dialogue version. Use this only after the exchange sequence is ready to become the full scene draft.',
        'example' => 'After exchanges 1-5 are saved, compile them as "Full scene from exchange draft 2026-06-16."',
        'prompt' => 'Compile the current saved exchange drafts into a full scene dialogue version called [VERSION LABEL].',
    ],
    [
        'id' => 'history',
        'category' => 'Admin',
        'title' => 'Version History and Restore',
        'where' => 'Control Panel -> History',
        'explanation' => 'History tracks non-dialogue changes such as scenes, characters, recipes, rules, canon, context, recipe previews, and exchange metadata. You can inspect snapshots and restore a previous saved version.',
        'example' => 'Restore an older recipe if a later edit made its pressure beats too vague. The restore itself is logged as a new revision.',
        'prompt' => 'Before I change [ITEM], summarize what would change and what existing version I should keep as the fallback.',
    ],
    [
        'id' => 'rules',
        'category' => 'Admin',
        'title' => 'Rule Sets',
        'where' => 'Control Panel -> Rules',
        'explanation' => 'Rule sets store versioned style and writing rules. Mark one active when it should guide current GPT writing.',
        'example' => 'A style rule set might say every line should change pressure, status, evidence, or playable reaction.',
        'prompt' => 'Save a new rule set called [TITLE]. Rules: [RULES]. Make it active.',
    ],
    [
        'id' => 'gpt-setup',
        'category' => 'GPT',
        'title' => 'Custom GPT Setup',
        'where' => 'Control Panel -> GPT Setup plus GPT Builder',
        'explanation' => 'The production GPT uses a Cloudflare Worker in front of the Hostinger PHP app. The old stable Action schema uses X-NBB-Action-Token. The site shows the base URL, health check, active packet URL, OpenAPI file, and GPT instructions file.',
        'example' => 'In GPT Builder, paste the Worker OpenAPI schema and configure API Key -> Custom with header name X-NBB-Action-Token.',
        'prompt' => 'Run the action health check. Then get the current writing packet in normal mode and tell me the active scene title.',
    ],
    [
        'id' => 'gpt-v2-runtime',
        'category' => 'GPT',
        'title' => 'GPT v2 Runtime Instructions',
        'where' => 'GPT v2 Runtime',
        'explanation' => 'The v2 runtime stores dynamic instruction fragments in the database. You can create a rule, attach it to task targets, preview the context a prompt would receive, and rotate the v2 action key.',
        'example' => 'Create writing.dialogue.pacing, attach it to Dialogue writing and Rules summary, then preview "Write dialogue for scene 1" to confirm the rule appears.',
        'prompt' => 'In GPT v2 Preview Runtime Context, test this prompt: Write dialogue for scene 1. Confirm that the planner returns dialogue.generate and includes the dialogue writing rules.',
    ],
    [
        'id' => 'runtime-attachments',
        'category' => 'GPT',
        'title' => 'Runtime Rule Attachments',
        'where' => 'GPT v2 Runtime -> Attach this rule automatically',
        'explanation' => 'Attachments decide which prompts receive a runtime instruction. Dialogue writing, Rules summary, Exchange work, Recipe Lens, Continuity review, and Tool workflow map rules to the correct context bundles and planner intents.',
        'example' => 'A save-policy instruction belongs on Tool workflow. A recipe comparison rule belongs on Recipe Lens. A line-pacing rule belongs on Dialogue writing.',
        'prompt' => 'Create a new runtime rule for [BEHAVIOR]. Attach it to [TASK TARGETS]. Then preview a prompt that should receive it.',
    ],
    [
        'id' => 'sister-site',
        'category' => 'Admin',
        'title' => 'Sister Site',
        'where' => 'Sister Site',
        'explanation' => 'The Sister Site is a separate PHP area for future musical-editing pages. It uses the same login while keeping the original Dialogue Studio and GPT Action contracts stable.',
        'example' => 'A future songs page can live in the Sister Site without changing existing GPT read endpoints.',
        'prompt' => 'Create a sister-site page for editing [ELEMENT], add it to the menu, use the existing login, and keep the GPT Action contract untouched.',
    ],
    [
        'id' => 'api-contract',
        'category' => 'GPT',
        'title' => 'Stable GPT Action Contract',
        'where' => 'Custom GPT Actions and /api/',
        'explanation' => 'The GPT reads and writes through stable PHP endpoints. Internal UI features must not rename, reshape, block, or replace those endpoints. No endpoint accepts raw SQL.',
        'example' => 'The GPT must always be able to read GET /api/get-current-writing-packet.php and GET /api/get-writing-packet.php with the same response meaning.',
        'prompt' => 'Use the existing Action endpoints only. Do not ask for raw SQL. If a save is needed, ask for confirmation and use the approved save operation.',
    ],
];

$promptGroups = [
    [
        'title' => 'Daily Writing',
        'prompts' => [
            [
                'name' => 'Quick active-scene draft',
                'use' => 'Start writing fast from the active scene.',
                'prompt' => 'Write a 10-line exchange for the active scene. Use the best recipe automatically. Do not save.',
            ],
            [
                'name' => 'Generate from selected recipe',
                'use' => 'Draft after you picked a Recipe Lens option.',
                'prompt' => 'Use Recipe [NUMBER] from the preview and generate a full [LINE COUNT]-line dialogue exchange. Keep it playable and sharp. Do not save yet.',
            ],
            [
                'name' => 'Combine recipes',
                'use' => 'Blend two useful pressure engines.',
                'prompt' => 'Combine Recipe [A] and Recipe [B]. Use Recipe [A] for [FUNCTION] and Recipe [B] for [FUNCTION]. [LINE COUNT] lines. Do not save.',
            ],
            [
                'name' => 'Punch up one speaker',
                'use' => 'Improve one character without disturbing the others.',
                'prompt' => 'Punch up [SPEAKER] only. Keep all other speakers as close as possible. Preserve locked lines exactly. Do not save yet.',
            ],
            [
                'name' => 'Save accepted scene dialogue',
                'use' => 'Store the approved draft as a new version.',
                'prompt' => 'Save this as [VERSION LABEL].',
            ],
        ],
    ],
    [
        'title' => 'Recipe Lens',
        'prompts' => [
            [
                'name' => 'Preview every recipe',
                'use' => 'Compare the full recipe library against the active scene.',
                'prompt' => 'Preview every major recipe for the active scene. Tailor each one to the actual characters, object, pressure, and current wants.',
            ],
            [
                'name' => 'Save previews',
                'use' => 'Keep the useful preview list attached to the scene.',
                'prompt' => 'Save these recipe previews for the active scene.',
            ],
            [
                'name' => 'Choose best recipe',
                'use' => 'Ask for a recommendation after reviewing previews.',
                'prompt' => 'From these previews, rank the top three recipes for the active scene. Explain the pressure advantage, the risk, and the best line target for each.',
            ],
        ],
    ],
    [
        'title' => 'Exchange Workflow',
        'prompts' => [
            [
                'name' => 'Plan exchanges',
                'use' => 'Break a full scene into smaller pressure turns.',
                'prompt' => 'Use the active scene. Generate a scene exchange plan under the best parent scene recipe. For each exchange include order, label, target line count, local pressure, emotional core, required pivot, entry state, exit state, and relationship to the parent scene recipe. Show the plan first and ask whether to save it.',
            ],
            [
                'name' => 'Generate exchange recipes',
                'use' => 'Give every exchange a micro-recipe.',
                'prompt' => 'Use the active scene and current exchange plan. Generate tailored exchange recipes for every exchange. Each exchange recipe must name how it serves the parent scene recipe: starts, intensifies, complicates, reverses, delays, fulfills, or transitions. Show them first and ask whether to save.',
            ],
            [
                'name' => 'Write one exchange',
                'use' => 'Draft only one pressure turn.',
                'prompt' => 'Work on exchange [NUMBER] of the active scene. Get the focused exchange writing packet, keep the parent scene recipe intact, and write only that exchange at its target line count. Do not save until I approve.',
            ],
            [
                'name' => 'Save one exchange',
                'use' => 'Store accepted focused exchange dialogue.',
                'prompt' => 'Save this as exchange [NUMBER] dialogue version [VERSION LABEL].',
            ],
            [
                'name' => 'Compile exchanges',
                'use' => 'Turn accepted exchange drafts into a full scene dialogue version.',
                'prompt' => 'Compile the current saved exchange drafts into a full scene dialogue version called [VERSION LABEL].',
            ],
        ],
    ],
    [
        'title' => 'Bible, Canon, and Rules',
        'prompts' => [
            [
                'name' => 'Save canon',
                'use' => 'Store an accepted story fact.',
                'prompt' => 'This is canon: [FACT]. Save it as [active, experimental, deprecated, locked, scene_specific, arc_future, or contradiction].',
            ],
            [
                'name' => 'Save banned pattern',
                'use' => 'Prevent a recurring bad habit.',
                'prompt' => 'Save this as a banned pattern: [PATTERN]. Status: active. Tags: [TAGS].',
            ],
            [
                'name' => 'Save callback',
                'use' => 'Capture a setup/payoff idea.',
                'prompt' => 'Save this as a callback: [CALLBACK]. It belongs to [SCENE OR GLOBAL]. Status: active.',
            ],
            [
                'name' => 'Continuity review',
                'use' => 'Ask for deep context before changing canon.',
                'prompt' => 'Use deep context. Check the active scene for contradictions, pressure debts, callbacks, future payoff, and song-structure opportunities. Do not save anything yet.',
            ],
        ],
    ],
    [
        'title' => 'Locks and Alternates',
        'prompts' => [
            [
                'name' => 'Lock lines',
                'use' => 'Protect approved wording.',
                'prompt' => 'Lock lines [LINE NUMBERS].',
            ],
            [
                'name' => 'Rewrite around locks',
                'use' => 'Improve weak areas safely.',
                'prompt' => 'Rewrite the current scene but keep all locked lines exact. Only improve lines that are not locked.',
            ],
            [
                'name' => 'Line alternates',
                'use' => 'Generate choices for one line.',
                'prompt' => 'Give me three alternate versions of line [NUMBER]: one sharper, one more vulnerable, and one more publicly controlled. Do not save yet.',
            ],
        ],
    ],
    [
        'title' => 'Setup and Testing',
        'prompts' => [
            [
                'name' => 'Old Action health check',
                'use' => 'Test the stable production GPT Action.',
                'prompt' => 'Run the action health check.',
            ],
            [
                'name' => 'Current packet test',
                'use' => 'Confirm the GPT can read live scene data.',
                'prompt' => 'Get the current writing packet in normal mode and tell me the active scene title.',
            ],
            [
                'name' => 'Exchange packet test',
                'use' => 'Confirm focused exchange routing works.',
                'prompt' => 'Work on exchange 2. Get the focused exchange packet and write only that exchange.',
            ],
            [
                'name' => 'GPT v2 runtime test',
                'use' => 'Confirm the new runtime planner and context resolver work.',
                'prompt' => 'Check runtime health, load the runtime manifest, then plan this request: Write dialogue for scene 1.',
            ],
        ],
    ],
];

$troubleshooting = [
    [
        'problem' => 'The GPT writes the wrong scene.',
        'fix' => 'Set the active scene in Control Panel -> Write, then ask the GPT to read the current writing packet and confirm the scene title.',
        'prompt' => 'Get the current writing packet in normal mode and tell me the active scene title before writing.',
    ],
    [
        'problem' => 'The GPT overwrites or saves too soon.',
        'fix' => 'Use prompts that say "Do not save yet" until you approve the output. Saves should happen only after explicit save, keep, accept, lock, store, or compile language.',
        'prompt' => 'Generate in chat only. Do not save, store, canonise, lock, or compile anything until I explicitly approve.',
    ],
    [
        'problem' => 'Dialogue ignores a perfect line.',
        'fix' => 'Lock the line in the editor or ask the GPT to lock it, then request a rewrite that preserves locked lines exactly.',
        'prompt' => 'Keep locked lines exact. Rewrite only the unlocked lines that are weak.',
    ],
    [
        'problem' => 'Recipe Lens feels abstract.',
        'fix' => 'Ask for actual character names, evidence object, public witnesses, current wants, tailored beats, and mini-dialogue.',
        'prompt' => 'Redo the Recipe Lens. Avoid abstract Character A / Character B language. Use the active scene names, object, pressure, wants, and witnesses.',
    ],
    [
        'problem' => 'An exchange draft drifts into the whole scene.',
        'fix' => 'Use a focused exchange packet and state the exchange number, target line count, parent scene recipe, and no full-scene save.',
        'prompt' => 'Write only exchange [NUMBER]. Do not write earlier or later exchanges. Respect the target line count. Do not save yet.',
    ],
    [
        'problem' => 'The GPT cannot reach the site.',
        'fix' => 'Run the health check. For production, the Custom GPT should call the Cloudflare Worker, not direct Hostinger, and use the configured Action header.',
        'prompt' => 'Run the action health check. If it fails, tell me whether it looks like authentication, Worker URL, or site availability.',
    ],
];

$categories = array_values(array_unique(array_map(fn($guide) => (string)$guide['category'], $featureGuides)));
sort($categories);

function help_search_text(array $parts): string
{
    return strtolower(trim(preg_replace('/\s+/', ' ', implode(' ', array_filter(array_map('strval', $parts))))));
}

function help_prompt_button(string $prompt, string $label = 'Copy prompt'): string
{
    return '<button class="help-copy" type="button" data-help-copy="' . h($prompt) . '">' . h($label) . '</button>';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Help Center - <?= h($siteName) ?></title>
  <link rel="stylesheet" href="../assets/css/app.css">
  <link rel="stylesheet" href="../assets/css/help.css">
</head>
<body>
<div class="app-shell help-shell">
  <aside class="sidebar">
    <div class="brand">
      <span class="brand-mark">NBB</span>
      <div>
        <strong>Help Center</strong>
        <small><?= h($siteName) ?></small>
      </div>
    </div>
    <nav>
      <a href="../index.php#write">Control panel</a>
      <a href="#start">Start</a>
      <a href="#concepts">Concepts</a>
      <a href="#features">Features</a>
      <a href="#prompts">Prompts</a>
      <a href="#setup">GPT setup</a>
      <a href="#troubleshooting">Troubleshooting</a>
      <a href="../exchange-script.php">Exchange Script</a>
      <a href="../admin/ai-runtime/instructions.php">GPT v2 Runtime</a>
    </nav>
    <a class="logout" href="../logout.php">Log out</a>
  </aside>

  <main class="main help-main">
    <section class="help-hero" id="top">
      <div class="help-hero-copy">
        <p class="eyebrow">Professional help website</p>
        <h1><?= h($siteName) ?> Help Center</h1>
        <p>Learn the app from first login to advanced GPT exchange workflows. Search by feature, prompt, concept, or problem.</p>
      </div>
      <div class="help-search-card" role="search">
        <label for="help-search">Search the help site</label>
        <input id="help-search" type="search" placeholder="Try: lock lines, recipe lens, exchange 2, canon, GPT setup" data-help-search>
        <div class="help-result-line"><span data-help-count><?= count($featureGuides) ?></span> feature guides visible</div>
      </div>
    </section>

    <section class="help-section" aria-label="Filters">
      <div class="help-filter-bar">
        <button class="help-filter is-active" type="button" data-help-filter="all">All</button>
        <?php foreach ($categories as $category): ?>
          <button class="help-filter" type="button" data-help-filter="<?= h($category) ?>"><?= h($category) ?></button>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="help-section" id="start">
      <div class="help-section-header">
        <div>
          <p class="eyebrow">Start here</p>
          <h2>Newbie Path</h2>
          <p>Follow these six steps the first time you use the studio.</p>
        </div>
      </div>
      <div class="help-path">
        <?php foreach ($newbiePath as $step): ?>
          <article class="help-path-step" data-help-item data-category="Start" data-search="<?= h(help_search_text($step)) ?>">
            <h3><?= h($step['title']) ?></h3>
            <p class="help-where"><?= h($step['where']) ?></p>
            <p><?= h($step['why']) ?></p>
            <p><strong>Example:</strong> <?= h($step['example']) ?></p>
            <div class="prompt-panel">
              <div class="prompt-top">
                <strong>Prompt to use</strong>
                <?= help_prompt_button($step['prompt']) ?>
              </div>
              <pre><?= h($step['prompt']) ?></pre>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="help-section" id="concepts">
      <div class="help-section-header">
        <div>
          <p class="eyebrow">Plain-language map</p>
          <h2>Core Concepts</h2>
          <p>These terms show up everywhere in the app and in the GPT prompts.</p>
        </div>
      </div>
      <div class="concept-grid">
        <?php foreach ($concepts as $concept): ?>
          <article class="concept-card" data-help-item data-category="Start" data-search="<?= h(help_search_text($concept)) ?>">
            <h3><?= h($concept['term']) ?></h3>
            <p><?= h($concept['meaning']) ?></p>
            <p class="help-example"><strong>Example:</strong> <?= h($concept['example']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="help-section" id="features">
      <div class="help-section-header">
        <div>
          <p class="eyebrow">Every feature</p>
          <h2>Feature Guide</h2>
          <p>Each card explains what the feature does, where to find it, an example, and the prompt to use.</p>
        </div>
        <div class="help-section-actions">
          <button class="btn subtle" type="button" data-help-expand="open">Open all</button>
          <button class="btn subtle" type="button" data-help-expand="close">Close all</button>
        </div>
      </div>

      <div class="feature-grid" data-help-feature-list>
        <?php foreach ($featureGuides as $guide): ?>
          <?php
            $search = help_search_text([$guide['category'], $guide['title'], $guide['where'], $guide['explanation'], $guide['example'], $guide['prompt']]);
          ?>
          <article class="feature-card" id="<?= h($guide['id']) ?>" data-help-item data-category="<?= h($guide['category']) ?>" data-search="<?= h($search) ?>">
            <details>
              <summary>
                <span class="help-kicker"><?= h($guide['category']) ?></span>
                <span class="feature-title"><?= h($guide['title']) ?></span>
                <span class="help-where"><?= h($guide['where']) ?></span>
              </summary>
              <div class="feature-body">
                <p><?= h($guide['explanation']) ?></p>
                <p><strong>Example:</strong> <?= nl2br(h($guide['example'])) ?></p>
                <div class="prompt-panel">
                  <div class="prompt-top">
                    <strong>Prompt to use</strong>
                    <?= help_prompt_button($guide['prompt']) ?>
                  </div>
                  <pre><?= h($guide['prompt']) ?></pre>
                </div>
              </div>
            </details>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="empty-state help-empty" data-help-empty hidden>No matching help articles. Try a broader search term.</div>
    </section>

    <section class="help-section" id="prompts">
      <div class="help-section-header">
        <div>
          <p class="eyebrow">Copy and use</p>
          <h2>Prompt Library</h2>
          <p>Use these prompts as written, then replace bracketed placeholders with your scene, character, line, or version details.</p>
        </div>
      </div>
      <div class="prompt-library">
        <?php foreach ($promptGroups as $group): ?>
          <section class="prompt-group" data-help-item data-category="Start" data-search="<?= h(help_search_text([$group['title'], json_encode($group['prompts'])])) ?>">
            <h3><?= h($group['title']) ?></h3>
            <div class="prompt-grid">
              <?php foreach ($group['prompts'] as $prompt): ?>
                <article class="prompt-card">
                  <div class="prompt-card-top">
                    <div>
                      <h4><?= h($prompt['name']) ?></h4>
                      <p><?= h($prompt['use']) ?></p>
                    </div>
                    <?= help_prompt_button($prompt['prompt']) ?>
                  </div>
                  <pre><?= h($prompt['prompt']) ?></pre>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="help-section setup-section" id="setup">
      <div class="help-section-header">
        <div>
          <p class="eyebrow">Connection map</p>
          <h2>GPT Setup Guide</h2>
          <p>The app supports the stable production GPT Action surface and the newer GPT v2 runtime. Both go through the Cloudflare Worker in production.</p>
        </div>
      </div>
      <div class="setup-grid">
        <article class="setup-card" data-help-item data-category="GPT" data-search="old gpt action setup x nbb action token worker openapi health current writing packet">
          <h3>Stable production GPT Action</h3>
          <ol>
            <li>Use <code>gpt/GPT_INSTRUCTIONS.md</code> for GPT Builder instructions.</li>
            <li>Use <code>gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml</code> for the Action schema.</li>
            <li>Configure authentication as API Key -> Custom.</li>
            <li>Set the header name to <code>X-NBB-Action-Token</code>.</li>
            <li>Use the Cloudflare Worker URL, not direct Hostinger, for GPT Actions.</li>
          </ol>
          <div class="prompt-panel">
            <div class="prompt-top">
              <strong>Test prompt</strong>
              <?= help_prompt_button('Run the action health check. Then get the current writing packet in normal mode and tell me the active scene title.') ?>
            </div>
            <pre>Run the action health check. Then get the current writing packet in normal mode and tell me the active scene title.</pre>
          </div>
        </article>
        <article class="setup-card" data-help-item data-category="GPT" data-search="gpt v2 runtime setup x gpt v2 key manifest plan context execute feedback">
          <h3>GPT v2 runtime</h3>
          <ol>
            <li>Open <a href="../admin/ai-runtime/instructions.php">GPT v2 Runtime</a>.</li>
            <li>Confirm or generate the v2 action key.</li>
            <li>Use <code>custom-gpt-v2/gpt-builder-instructions.md</code>.</li>
            <li>Use <code>custom-gpt-v2/openapi.actions.yaml</code>.</li>
            <li>Configure the v2 header <code>X-GPT-V2-Key</code>.</li>
            <li>Preview runtime context before trusting a new rule.</li>
          </ol>
          <div class="prompt-panel">
            <div class="prompt-top">
              <strong>Test prompt</strong>
              <?= help_prompt_button('Check runtime health, load the runtime manifest, then plan this request: Write dialogue for scene 1.') ?>
            </div>
            <pre>Check runtime health, load the runtime manifest, then plan this request: Write dialogue for scene 1.</pre>
          </div>
        </article>
        <article class="setup-card" data-help-item data-category="GPT" data-search="api endpoints read write contract no raw sql stable action">
          <h3>Important contract rule</h3>
          <p>The Custom GPT Action endpoints are a stable contract. The GPT must keep using the existing paths, operation IDs, authentication behavior, accepted fields, response meanings, and writing packet shape.</p>
          <p>Most important reads:</p>
          <ul>
            <li><code>GET /api/get-current-writing-packet.php</code></li>
            <li><code>GET /api/get-writing-packet.php</code></li>
            <li><code>GET /api/get-exchange-writing-packet.php</code></li>
          </ul>
          <p>No GPT endpoint accepts raw SQL.</p>
        </article>
      </div>
    </section>

    <section class="help-section" id="troubleshooting">
      <div class="help-section-header">
        <div>
          <p class="eyebrow">When something feels off</p>
          <h2>Troubleshooting</h2>
          <p>Common problems, what to check, and the exact prompt to use.</p>
        </div>
      </div>
      <div class="trouble-list">
        <?php foreach ($troubleshooting as $item): ?>
          <article class="trouble-card" data-help-item data-category="Admin" data-search="<?= h(help_search_text($item)) ?>">
            <h3><?= h($item['problem']) ?></h3>
            <p><?= h($item['fix']) ?></p>
            <div class="prompt-panel">
              <div class="prompt-top">
                <strong>Prompt to use</strong>
                <?= help_prompt_button($item['prompt']) ?>
              </div>
              <pre><?= h($item['prompt']) ?></pre>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  </main>
</div>
<div class="toast" id="toast">Copied.</div>
<script src="../assets/js/help.js"></script>
</body>
</html>
