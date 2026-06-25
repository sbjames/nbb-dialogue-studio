const { execFileSync } = require('child_process');
const { expect, test } = require('@playwright/test');

const MODEL = process.env.AI_ASSIST_LM_STUDIO_MODEL || 'qwen3.5-9b-uncensored-hauhaucs-aggressive';
const BASE_URL = process.env.AI_ASSIST_LM_STUDIO_BASE_URL || 'http://127.0.0.1:1234/v1';
const EXECUTION = process.env.AI_ASSIST_LM_STUDIO_EXECUTION || 'browser_local';

function php(code) {
  return execFileSync('php', ['-r', code], { cwd: process.cwd(), encoding: 'utf8' });
}

async function login(page) {
  await page.goto('/login.php');
  await page.locator('input[name="email"]').fill('admin');
  await page.locator('input[name="password"]').fill('admin123');
  await page.getByRole('button', { name: 'Log in' }).click();
  await expect(page).toHaveURL(/index\.php$/);
}

async function selectByText(locator, text) {
  await expect.poll(async () => locator.locator('option').count()).toBeGreaterThan(0);
  await expect(locator).toContainText(text);
  const value = await locator.evaluate((select, needle) => {
    const option = Array.from(select.options).find((item) => item.textContent.includes(needle));
    return option ? option.value : '';
  }, text);
  expect(value).not.toBe('');
  await locator.selectOption(value);
}

function setupLiveFixture(stamp) {
  const code = `
    require "app/src/bootstrap.php";
    require "app/src/Repository.php";
    App\\AiAssist\\Database::ensureSchema();
    $stamp = ${Number(stamp)};
    $sceneTitle = "AI Assist LM Studio Scene " . $stamp;
    $charName = "AI Assist LM Studio Character " . $stamp;
    execute_sql("INSERT INTO scenes (slug, title, sort_order, summary, pressure, emotional_core, status) VALUES (?, ?, ?, ?, ?, ?, 'active')", ["ai-assist-lm-scene-" . $stamp, $sceneTitle, Repository::nextSceneSortOrder(), "LM Studio live scene summary " . $stamp, "LM Studio live pressure " . $stamp, "LM Studio core " . $stamp]);
    $sceneId = (int)db()->lastInsertId();
    Repository::setCurrentSceneId($sceneId);
    execute_sql("INSERT INTO characters (slug, name, core_identity, current_want, current_fear, current_state, voice_notes, do_not_write, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')", ["ai-assist-lm-character-" . $stamp, $charName, "Identity " . $stamp, "Original live want " . $stamp, "Fear " . $stamp, "State " . $stamp, "Voice " . $stamp, "Boundary " . $stamp]);
    $characterId = (int)db()->lastInsertId();
    execute_sql("INSERT INTO scene_characters (scene_id, character_id, role_label, scene_want, tactic, leverage_notes, risk_notes, current_state) VALUES (?, ?, 'lead', 'Scene want', 'Tactic', 'Leverage', 'Risk', 'Scene state')", [$sceneId, $characterId]);
    Repository::saveDialogueVersion($sceneId, null, "AI Assist LM Studio dialogue", [
      ["order" => 1, "speaker" => $charName, "line" => "I can still earn his trust before this falls apart."],
      ["order" => 2, "speaker" => $charName, "line" => "Do not make me say it in front of him."],
      ["order" => 3, "speaker" => "Stage Directions", "line" => "The room waits for the confession."],
    ], "playwright", "LM Studio fixture", true);
    $seedVersion = row("SELECT v.id FROM ai_assist_prompts p JOIN ai_assist_prompt_versions v ON v.prompt_id = p.id WHERE p.prompt_key = 'character_want_refiner' AND v.version_number = 1");
    if ($seedVersion) {
      execute_sql("UPDATE ai_assist_prompts SET current_version_id = ? WHERE prompt_key = 'character_want_refiner'", [(int)$seedVersion["id"]]);
    }
    execute_sql("UPDATE ai_assist_provider_profiles SET base_url = ?, model = ?, secret_ref = NULL, settings_json = ?, enabled = 1 WHERE provider_key = 'lm_studio_browser_local'", [${JSON.stringify(BASE_URL)}, ${JSON.stringify(MODEL)}, '{"temperature":0.2,"max_tokens":2048,"timeout_seconds":120}']);
    execute_sql("UPDATE ai_assist_provider_profiles SET base_url = ?, model = ?, secret_ref = NULL, settings_json = ?, enabled = 1 WHERE provider_key = 'openai_compatible_server'", [${JSON.stringify(BASE_URL)}, ${JSON.stringify(MODEL)}, '{"temperature":0.2,"max_tokens":2048,"timeout_seconds":120}']);
    echo json_encode(["scene_id" => $sceneId, "character_id" => $characterId, "character_name" => $charName], JSON_UNESCAPED_SLASHES);
  `;
  return JSON.parse(php(code));
}

function characterWant(characterId) {
  return JSON.parse(php(`
    require "app/src/bootstrap.php";
    $row = row("SELECT current_want FROM characters WHERE id = ?", [${Number(characterId)}]);
    echo json_encode($row, JSON_UNESCAPED_SLASHES);
  `)).current_want;
}

function characterFields(characterId) {
  return JSON.parse(php(`
    require "app/src/bootstrap.php";
    $row = row("SELECT current_want, current_state FROM characters WHERE id = ?", [${Number(characterId)}]);
    echo json_encode($row ?: [], JSON_UNESCAPED_SLASHES);
  `));
}

function latestCharacterBatchRuns(characterId) {
  return JSON.parse(php(`
    require "app/src/bootstrap.php";
    $rows = rows("SELECT field_key, status, accepted_action, selected_result_index, goal FROM ai_assist_runs WHERE entity_id = ? AND field_key IN ('character.want','character.state') ORDER BY id DESC LIMIT 4", [${Number(characterId)}]);
    echo json_encode($rows, JSON_UNESCAPED_SLASHES);
  `));
}

function latestDialogue(sceneId) {
  return JSON.parse(php(`
    require "app/src/bootstrap.php";
    require "app/src/Repository.php";
    $latest = Repository::latestDialogueLines(${Number(sceneId)}, 20);
    echo json_encode($latest, JSON_UNESCAPED_SLASHES);
  `));
}

test.describe('AI Assist LM Studio live', () => {
  test.skip(process.env.AI_ASSIST_LM_STUDIO_LIVE !== '1', 'Set AI_ASSIST_LM_STUDIO_LIVE=1 to run against real LM Studio.');
  let providerSnapshot;

  test.beforeAll(() => {
    providerSnapshot = php(`
      require "app/src/bootstrap.php";
      App\\AiAssist\\Database::ensureSchema();
      echo json_encode(rows("SELECT provider_key, base_url, model, secret_ref, settings_json, enabled, is_default FROM ai_assist_provider_profiles ORDER BY id"), JSON_UNESCAPED_SLASHES);
    `);
  });

  test.afterAll(() => {
    if (!providerSnapshot) return;
    php(`
      require "app/src/bootstrap.php";
      App\\AiAssist\\Database::ensureSchema();
      $rows = json_decode(${JSON.stringify(providerSnapshot)}, true);
      foreach ($rows as $provider) {
        execute_sql(
          "UPDATE ai_assist_provider_profiles SET base_url = ?, model = ?, secret_ref = ?, settings_json = ?, enabled = ?, is_default = ? WHERE provider_key = ?",
          [
            $provider["base_url"],
            $provider["model"],
            $provider["secret_ref"],
            $provider["settings_json"],
            (int)$provider["enabled"],
            (int)$provider["is_default"],
            $provider["provider_key"],
          ]
        );
      }
    `);
  });

  test('browser-local LM Studio generates applies saves and reloads', async ({ page }, testInfo) => {
    test.setTimeout(240000);
    const fixture = setupLiveFixture(Date.now());
    const errors = [];
    page.on('console', (message) => {
      if (message.type() === 'error') errors.push(message.text());
    });

    await login(page);
    await page.goto('/index.php#characters');
    const characterDetails = page.locator(`details.item-detail:has(input[name="id"][value="${fixture.character_id}"])`);
    await characterDetails.evaluate((details) => { details.open = true; });
    const want = characterDetails.locator('[data-testid="character-current-want"]');
    await want.fill('UNSAVED LIVE LM STUDIO WANT before normal save');
    expect(characterWant(fixture.character_id)).toContain('Original live want');

    await characterDetails.locator('[data-ai-field-key="character.want"]').click({ force: true });
    await expect(page.locator('[data-ai-assist-modal]')).toBeVisible();
    await selectByText(page.locator('[data-ai-assist-prompt]'), 'Character Want Refiner');
    await selectByText(page.locator('[data-ai-assist-provider]'), EXECUTION === 'server' ? 'OpenAI-compatible server profile' : 'LM Studio browser-local');
    await expect(page.locator('[data-ai-assist-model]')).toContainText(MODEL, { timeout: 15000 });
    await selectByText(page.locator('[data-ai-assist-model]'), MODEL);
    await page.locator('[data-ai-assist-goal]').fill('Make it active, specific, and one concise sentence. Return only replacement text.');
    await page.locator('[data-ai-assist-preview]').click({ force: true });
    await expect(page.locator('[data-ai-assist-compiled]')).toContainText('UNSAVED LIVE LM STUDIO WANT', { timeout: 15000 });
    await page.locator('[data-ai-assist-generate]').click({ force: true });
    await expect(page.locator('[data-ai-assist-result-text]').first()).not.toBeEmpty({ timeout: 90000 });
    await page.screenshot({ path: testInfo.outputPath('ai-assist-lm-studio-live-result.png'), fullPage: true });

    const resultText = (await page.locator('[data-ai-assist-result-text]').first().textContent()).trim();
    expect(resultText.length).toBeGreaterThan(5);
    await page.locator('[data-ai-assist-results]').getByRole('button', { name: 'Replace' }).first().click({ force: true });
    await expect(want).toHaveValue(resultText);
    await expect(page.locator('[data-ai-assist-modal]')).toBeHidden();
    expect(characterWant(fixture.character_id)).toContain('Original live want');

    await characterDetails.getByRole('button', { name: 'Save character' }).click({ force: true });
    await page.reload();
    await page.goto('/index.php#characters');
    await characterDetails.evaluate((details) => { details.open = true; });
    await expect(want).toHaveValue(resultText);

    await characterDetails.locator('[data-ai-batch-trigger]').first().click({ force: true });
    await expect(page.locator('[data-ai-batch-modal]')).toBeVisible();
    await selectByText(page.locator('[data-ai-batch-provider]'), EXECUTION === 'server' ? 'OpenAI-compatible server profile' : 'LM Studio browser-local');
    await expect(page.locator('[data-ai-batch-model]')).toContainText(MODEL, { timeout: 15000 });
    await selectByText(page.locator('[data-ai-batch-model]'), MODEL);
    await page.locator('[data-ai-batch-goal]').fill('Refine the want and current state into concise playable text. Return replacement text only.');
    await page.evaluate(() => {
      document.querySelectorAll('[data-ai-batch-field]').forEach((input) => {
        const text = input.closest('label')?.textContent || '';
        input.checked = text.includes('Character current want') || text.includes('Character current state');
      });
    });
    await expect.poll(async () => page.locator('[data-ai-batch-field]:checked').count()).toBe(2);
    await page.locator('[data-ai-batch-generate]').click({ force: true });
    await expect(page.locator('[data-ai-batch-status]')).toContainText('Batch complete', { timeout: 180000 });
    await expect(page.locator('[data-ai-batch-result]')).toHaveCount(2);
    const state = characterDetails.locator('textarea[name="current_state"]');
    const batchWant = await want.inputValue();
    const batchState = await state.inputValue();
    expect(batchWant.length).toBeGreaterThan(5);
    expect(batchState.length).toBeGreaterThan(5);
    expect(characterFields(fixture.character_id).current_state).toContain('State');
    const batchRuns = latestCharacterBatchRuns(fixture.character_id);
    expect(batchRuns.slice(0, 2).map((run) => run.accepted_action)).toEqual(['replace', 'replace']);
    expect(batchRuns.slice(0, 2).map((run) => Number(run.selected_result_index))).toEqual([0, 0]);

    await page.locator('[data-ai-batch-close]').first().click({ force: true });
    await characterDetails.getByRole('button', { name: 'Save character' }).click({ force: true });
    await page.reload();
    await page.goto('/index.php#characters');
    await characterDetails.evaluate((details) => { details.open = true; });
    await expect(want).toHaveValue(batchWant);
    await expect(state).toHaveValue(batchState);

    await page.goto('/index.php#dialogue');
    const secondLine = page.locator('#dialogue [data-dialogue-row]').nth(1);
    const lineText = secondLine.locator('.script-line-text');
    await expect(lineText).toHaveValue(/Do not make me say it/);
    await secondLine.locator('[data-ai-field-key="dialogue.text"]').click({ force: true });
    await expect(page.locator('[data-ai-assist-modal]')).toBeVisible();
    await selectByText(page.locator('[data-ai-assist-prompt]'), 'Dialogue Alternatives');
    await selectByText(page.locator('[data-ai-assist-provider]'), EXECUTION === 'server' ? 'OpenAI-compatible server profile' : 'LM Studio browser-local');
    await expect(page.locator('[data-ai-assist-model]')).toContainText(MODEL, { timeout: 15000 });
    await selectByText(page.locator('[data-ai-assist-model]'), MODEL);
    await page.locator('[data-ai-assist-goal]').fill('Make this dialogue line sharper and playable. Return exactly three numbered alternatives, one line each.');
    await page.locator('[data-ai-assist-generate]').click({ force: true });
    await expect(page.locator('[data-ai-assist-result-text]').first()).not.toBeEmpty({ timeout: 90000 });
    const liveDialogue = (await page.locator('[data-ai-assist-result-text]').first().textContent()).trim();
    expect(liveDialogue.length).toBeGreaterThan(5);
    await page.locator('[data-ai-assist-results]').getByRole('button', { name: 'Replace' }).first().click({ force: true });
    await expect(page.locator('[data-ai-assist-modal]')).toBeHidden();
    await expect(lineText).toHaveValue(liveDialogue);
    await page.locator('#dialogue .script-editor-card').getByRole('button', { name: 'Save edited dialogue' }).click({ force: true });
    await page.reload();
    await page.goto('/index.php#dialogue');
    expect(JSON.stringify(latestDialogue(fixture.scene_id))).toContain(liveDialogue);
    expect(errors).toEqual([]);
  });
});
