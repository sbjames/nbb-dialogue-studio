const { execFileSync } = require('child_process');
const http = require('http');
const { expect, test } = require('@playwright/test');

function php(code) {
  return execFileSync('php', ['-r', code], { cwd: process.cwd(), encoding: 'utf8' });
}

function setupFixtures(stamp) {
  const code = `
    require "app/src/bootstrap.php";
    require "app/src/Repository.php";
    App\\AiAssist\\Database::ensureSchema();
    Repository::ensureExchangeTables();
    $stamp = ${Number(stamp)};
    $sceneTitle = "AI Assist PW Scene " . $stamp;
    $charName = "AI Assist Character " . $stamp;
    execute_sql("INSERT INTO scenes (slug, title, sort_order, summary, pressure, emotional_core, status) VALUES (?, ?, ?, ?, ?, ?, 'active')", ["ai-assist-pw-scene-" . $stamp, $sceneTitle, Repository::nextSceneSortOrder(), "Scene summary " . $stamp, "Scene pressure " . $stamp, "Core " . $stamp]);
    $sceneId = (int)db()->lastInsertId();
    Repository::setCurrentSceneId($sceneId);
    execute_sql("INSERT INTO characters (slug, name, core_identity, current_want, current_fear, current_state, voice_notes, do_not_write, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')", ["ai-assist-character-" . $stamp, $charName, "Identity " . $stamp, "Original want " . $stamp, "Fear " . $stamp, "State " . $stamp, "Voice " . $stamp, "Boundary " . $stamp]);
    $characterId = (int)db()->lastInsertId();
    execute_sql("INSERT INTO scene_characters (scene_id, character_id, role_label, scene_want, tactic, leverage_notes, risk_notes, current_state) VALUES (?, ?, 'lead', 'Scene want', 'Tactic', 'Leverage', 'Risk', 'Scene state')", [$sceneId, $characterId]);
    Repository::saveDialogueVersion($sceneId, null, "AI Assist dialogue fixture", [
      ["order" => 1, "speaker" => $charName, "line" => "Previous line " . $stamp],
      ["order" => 2, "speaker" => $charName, "line" => "Current line " . $stamp],
      ["order" => 3, "speaker" => "Stage Directions", "line" => "Next line " . $stamp],
    ], "playwright", "AI Assist fixture", true);
    $planId = Repository::saveSceneExchangePlan($sceneId, null, "AI Assist exchange plan " . $stamp, [["order" => 1, "label" => "Pressure exchange", "target_line_count" => 3, "local_pressure" => "Exchange pressure " . $stamp, "summary" => "Exchange summary"]], "playwright", "fixture", true, null);
    $exchange = row("SELECT id FROM scene_exchanges WHERE plan_id = ? ORDER BY id ASC LIMIT 1", [$planId]);
    $exchangeId = $exchange ? (int)$exchange["id"] : 0;
    if ($exchange) {
      Repository::saveExchangeRecipe((int)$exchange["id"], ["label" => "Exchange recipe " . $stamp, "use_for" => "Use for browser-local test", "beats" => "Beat one\\nBeat two", "required_pivot" => "Pivot", "tailored_beats" => "Tailored", "pressure_path" => "Pressure path", "risk_notes" => "Risk"], "playwright", true);
      Repository::saveExchangeVariable((int)$exchange["id"], ["variable_type" => "note", "variable_key" => "pivot_phrase", "variable_value" => "Stub must see this variable", "status" => "active"], "playwright");
    }
    execute_sql("UPDATE ai_assist_provider_profiles SET enabled = 1, is_default = 0 WHERE provider_key IN ('openai_compatible_server','lm_studio_browser_local')");
    execute_sql("UPDATE ai_assist_provider_profiles SET base_url = 'http://127.0.0.1:48733/v1', model = 'server-stub-model', secret_ref = NULL, enabled = 1 WHERE provider_key = 'openai_compatible_server'");
    execute_sql("UPDATE ai_assist_provider_profiles SET base_url = 'http://127.0.0.1:48734/v1', model = 'qwen3.5-9b-uncensored-hauhaucs-aggressive', enabled = 1 WHERE provider_key = 'lm_studio_browser_local'");
    echo json_encode(["scene_id" => $sceneId, "character_id" => $characterId, "character_name" => $charName, "exchange_id" => $exchangeId], JSON_UNESCAPED_SLASHES);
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

function exchangeFields(exchangeId) {
  return JSON.parse(php(`
    require "app/src/bootstrap.php";
    $row = row("SELECT summary, local_pressure FROM scene_exchanges WHERE id = ?", [${Number(exchangeId)}]);
    echo json_encode($row ?: [], JSON_UNESCAPED_SLASHES);
  `));
}

function latestExchangeBatchRuns(exchangeId) {
  return JSON.parse(php(`
    require "app/src/bootstrap.php";
    $rows = rows("SELECT field_key, status, accepted_action, selected_result_index, goal FROM ai_assist_runs WHERE entity_id = ? AND field_key IN ('exchange.summary','exchange.pressure') ORDER BY id DESC LIMIT 4", [${Number(exchangeId)}]);
    echo json_encode($rows, JSON_UNESCAPED_SLASHES);
  `));
}

function createStub(port, label, captures) {
  const server = http.createServer((req, res) => {
    res.setHeader('Access-Control-Allow-Origin', '*');
    res.setHeader('Access-Control-Allow-Headers', 'content-type, authorization');
    res.setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    if (req.method === 'OPTIONS') {
      res.writeHead(204);
      res.end();
      return;
    }
    if (req.url === '/v1/models') {
      res.writeHead(200, { 'Content-Type': 'application/json' });
      res.end(JSON.stringify({ data: label === 'local'
        ? [{ id: 'qwen3.5-9b-uncensored-hauhaucs-aggressive' }, { id: 'local-alt-model' }]
        : [{ id: 'server-stub-model' }, { id: 'server-alt-model' }] }));
      return;
    }
    if (req.url === '/v1/chat/completions' && req.method === 'POST') {
      let body = '';
      req.on('data', (chunk) => { body += chunk; });
      req.on('end', () => {
        const parsed = JSON.parse(body || '{}');
        captures.push(parsed);
        const joined = JSON.stringify(parsed.messages || []);
        const content = label === 'local'
          ? `1. Browser-local option saw ${joined.includes('Current line') ? 'nearby dialogue' : 'missing dialogue'}\n2. Browser-local option saw ${joined.includes('Scene pressure') ? 'scene pressure' : 'missing pressure'}\n3. Browser-local option saw ${joined.includes('Exchange recipe') ? 'exchange recipe' : 'missing recipe'}`
          : `Server stub replacement saw ${joined.includes('UNSAVED WANT') ? 'UNSAVED WANT' : 'missing field'} and ${joined.includes('goal brother') ? 'goal brother' : 'missing goal'}`;
        res.writeHead(200, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify({ id: `${label}-stub`, model: parsed.model, choices: [{ message: { role: 'assistant', content } }], usage: { prompt_tokens: 123, completion_tokens: 45 } }));
      });
      return;
    }
    res.writeHead(404, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify({ error: 'not found' }));
  });
  return new Promise((resolve) => server.listen(port, '127.0.0.1', () => resolve(server)));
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

test.describe('AI Assist', () => {
  let serverStub;
  let localStub;
  let providerSnapshot;
  const serverCaptures = [];
  const localCaptures = [];

  test.beforeAll(async () => {
    providerSnapshot = php(`
      require "app/src/bootstrap.php";
      App\\AiAssist\\Database::ensureSchema();
      echo json_encode(rows("SELECT provider_key, base_url, model, secret_ref, settings_json, enabled, is_default FROM ai_assist_provider_profiles ORDER BY id"), JSON_UNESCAPED_SLASHES);
    `);
    serverStub = await createStub(48733, 'server', serverCaptures);
    localStub = await createStub(48734, 'local', localCaptures);
  });

  test.afterAll(async () => {
    await new Promise((resolve) => serverStub.close(resolve));
    await new Promise((resolve) => localStub.close(resolve));
    if (providerSnapshot) {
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
    }
  });

  test('character want, prompt version, and dialogue browser-local cycles', async ({ page }, testInfo) => {
    test.setTimeout(120000);
    const fixture = setupFixtures(Date.now());
    const consoleErrors = [];
    page.on('console', (message) => {
      if (message.type() === 'error') consoleErrors.push(message.text());
    });

    const unauthenticated = await page.request.post('/api/ai-assist/compile.php', { data: {} });
    expect(unauthenticated.status()).toBe(401);

    await login(page);
    const csrfRejected = await page.request.post('/api/ai-assist/compile.php', { data: { field_key: 'character.want' } });
    expect(csrfRejected.status()).toBe(403);

    await page.goto('/index.php#characters');
    const csrfToken = await page.evaluate(() => window.NBB_AI_ASSIST?.csrfToken || '');
    expect(csrfToken).not.toBe('');
    const unknownField = await page.request.post('/api/ai-assist/bootstrap.php?field_key=not.registered', {
      headers: { 'X-CSRF-Token': csrfToken },
      data: { csrf_token: csrfToken },
    });
    expect(unknownField.status()).toBe(400);

    const characterDetails = page.locator(`details.item-detail:has(input[name="id"][value="${fixture.character_id}"])`);
    await characterDetails.evaluate((details) => { details.open = true; });
    const want = characterDetails.locator('[data-testid="character-current-want"]');
    await want.fill('UNSAVED WANT before normal save');
    expect(characterWant(fixture.character_id)).toContain('Original want');

    await characterDetails.locator('[data-ai-field-key="character.want"]').click({ force: true });
    await expect(page.locator('[data-ai-assist-modal]')).toBeVisible();
    await selectByText(page.locator('[data-ai-assist-prompt]'), 'Character Want Refiner');
    await selectByText(page.locator('[data-ai-assist-provider]'), 'OpenAI-compatible server profile');
    await page.locator('[data-ai-assist-goal]').fill('goal brother');
    await page.locator('[data-ai-assist-preview]').click({ force: true });
    await expect(page.locator('[data-ai-assist-compiled]')).toContainText('UNSAVED WANT before normal save');
    await page.screenshot({ path: testInfo.outputPath('ai-assist-character-preview.png'), fullPage: true });
    await page.locator('[data-ai-assist-generate]').click({ force: true });
    await expect(page.locator('[data-ai-assist-results]')).toContainText('Server stub replacement saw UNSAVED WANT');
    await page.screenshot({ path: testInfo.outputPath('ai-assist-character-result.png'), fullPage: true });

    await page.locator('[data-ai-assist-results]').getByRole('button', { name: 'Replace' }).click({ force: true });
    await expect(want).toHaveValue(/Server stub replacement/);
    await expect(page.locator('[data-ai-assist-modal]')).toBeHidden();
    expect(characterWant(fixture.character_id)).toContain('Original want');
    await characterDetails.getByRole('button', { name: 'Save character' }).click({ force: true });
    await expect(page).toHaveURL(/#characters$/);
    await page.reload();
    await page.goto('/index.php#characters');
    await characterDetails.evaluate((details) => { details.open = true; });
    await expect(want).toHaveValue(/Server stub replacement/);

    const batchTriggerCount = await characterDetails.locator('[data-ai-batch-trigger]').count();
    expect(batchTriggerCount).toBeGreaterThan(0);
    await characterDetails.locator('[data-ai-batch-trigger]').first().click({ force: true });
    await expect(page.locator('[data-ai-batch-modal]')).toBeVisible();
    await expect(page.locator('[data-ai-batch-title]')).toContainText(fixture.character_name);
    await selectByText(page.locator('[data-ai-batch-provider]'), 'Deterministic server stub');
    await page.locator('[data-ai-batch-goal]').fill('Batch refine the want and state without saving yet.');
    await page.evaluate(() => {
      document.querySelectorAll('[data-ai-batch-field]').forEach((input) => {
        const text = input.closest('label')?.textContent || '';
        input.checked = text.includes('Character current want') || text.includes('Character current state');
      });
    });
    await expect.poll(async () => page.locator('[data-ai-batch-field]:checked').count()).toBe(2);
    await page.locator('[data-ai-batch-generate]').click({ force: true });
    await expect(page.locator('[data-ai-batch-status]')).toContainText('Batch complete', { timeout: 30000 });
    await expect(page.locator('[data-ai-batch-result]')).toHaveCount(2);
    await expect(want).toHaveValue(/AI Assist character\.want/);
    const stateField = characterDetails.locator('textarea[name="current_state"]');
    await expect(stateField).toHaveValue(/AI Assist character\.state/);
    expect(characterFields(fixture.character_id).current_state).toContain('State');
    const batchRuns = latestCharacterBatchRuns(fixture.character_id);
    expect(batchRuns.slice(0, 2).map((run) => run.accepted_action)).toEqual(['replace', 'replace']);
    expect(batchRuns.slice(0, 2).map((run) => Number(run.selected_result_index))).toEqual([0, 0]);
    await page.locator('[data-ai-batch-close]').first().click({ force: true });
    const batchWant = await want.inputValue();
    const batchState = await stateField.inputValue();
    await characterDetails.getByRole('button', { name: 'Save character' }).click({ force: true });
    await expect(page).toHaveURL(/#characters$/);
    expect(characterFields(fixture.character_id)).toMatchObject({ current_want: batchWant, current_state: batchState });
    await page.reload();
    await page.goto('/index.php#characters');
    await characterDetails.evaluate((details) => { details.open = true; });
    await expect(want).toHaveValue(batchWant);
    await expect(stateField).toHaveValue(batchState);

    await characterDetails.locator('[data-ai-field-key="character.want"]').click({ force: true });
    await selectByText(page.locator('[data-ai-assist-prompt]'), 'Character Want Refiner');
    const oldVersion = await page.locator('[data-ai-assist-version]').inputValue();
    await page.locator('[data-ai-assist-user-template]').fill('Versioned template {{field_value}} {{goal}} {{context_block}}');
    await page.locator('[data-ai-assist-change-note]').fill('Playwright immutable version');
    await page.locator('[data-ai-assist-save-version]').click({ force: true });
    await expect(page.locator('[data-ai-assist-status]')).toContainText('Saved prompt version');
    await expect(page.locator('[data-ai-assist-version]')).not.toHaveValue(oldVersion);
    await page.screenshot({ path: testInfo.outputPath('ai-assist-prompt-version.png'), fullPage: true });
    await page.keyboard.press('Escape');

    await page.goto('/index.php#write');
    await page.locator('[data-ai-field-key="exchange.plan_outline"]').click({ force: true });
    await expect(page.locator('[data-ai-assist-modal]')).toBeVisible();
    await selectByText(page.locator('[data-ai-assist-prompt]'), 'Exchange Plan Outliner');
    await selectByText(page.locator('[data-ai-assist-provider]'), 'LM Studio browser-local');
    await selectByText(page.locator('[data-ai-assist-model]'), 'local-alt-model');
    await page.locator('[data-ai-assist-preview]').click({ force: true });
    await expect(page.locator('[data-ai-assist-compiled]')).toContainText('Field: Exchange plan outline');
    await expect(page.locator('[data-ai-assist-compiled]')).not.toContainText('No exchange is selected');
    await page.locator('[data-ai-assist-generate]').click({ force: true });
    await expect(page.locator('[data-ai-assist-results]')).toContainText('Browser-local option');
    await page.locator('[data-ai-assist-results]').getByRole('button', { name: 'Replace' }).first().click({ force: true });
    const exchangeOutline = page.locator('[data-ai-field-key="exchange.plan_outline"]').locator('xpath=ancestor::label[1]').locator('textarea');
    await expect(exchangeOutline).toHaveValue(/Browser-local option/);
    await expect(page.locator('[data-ai-assist-modal]')).toBeHidden();

    await page.goto('/index.php#exchanges');
    const exchangeForm = page.locator(`form:has(input[name="exchange_id"][value="${fixture.exchange_id}"])`).first();
    await expect(exchangeForm).toBeVisible();
    const exchangeBatchCount = await exchangeForm.locator('[data-ai-batch-trigger]').count();
    expect(exchangeBatchCount).toBeGreaterThan(0);
    await exchangeForm.locator('[data-ai-batch-trigger]').first().click({ force: true });
    await expect(page.locator('[data-ai-batch-modal]')).toBeVisible();
    await selectByText(page.locator('[data-ai-batch-provider]'), 'Deterministic server stub');
    await page.locator('[data-ai-batch-goal]').fill('Batch refine exchange summary and local pressure.');
    await page.evaluate(() => {
      document.querySelectorAll('[data-ai-batch-field]').forEach((input) => {
        const text = input.closest('label')?.textContent || '';
        input.checked = text.includes('Exchange summary') || text.includes('Exchange pressure');
      });
    });
    await expect.poll(async () => page.locator('[data-ai-batch-field]:checked').count()).toBe(2);
    await page.locator('[data-ai-batch-generate]').click({ force: true });
    await expect(page.locator('[data-ai-batch-status]')).toContainText('Batch complete', { timeout: 30000 });
    await expect(page.locator('[data-ai-batch-result]')).toHaveCount(2);
    const exchangeSummary = exchangeForm.locator('textarea[name="summary"]');
    const exchangePressure = exchangeForm.locator('textarea[name="local_pressure"]');
    await expect(exchangeSummary).toHaveValue(/AI Assist exchange\.summary/);
    await expect(exchangePressure).toHaveValue(/AI Assist exchange\.pressure/);
    expect(exchangeFields(fixture.exchange_id).summary).toContain('Exchange summary');
    const exchangeRuns = latestExchangeBatchRuns(fixture.exchange_id);
    expect(exchangeRuns.slice(0, 2).map((run) => run.accepted_action)).toEqual(['replace', 'replace']);
    expect(exchangeRuns.slice(0, 2).map((run) => Number(run.selected_result_index))).toEqual([0, 0]);
    await page.locator('[data-ai-batch-close]').first().click({ force: true });
    const savedExchangeSummary = await exchangeSummary.inputValue();
    const savedExchangePressure = await exchangePressure.inputValue();
    await exchangeForm.getByRole('button', { name: 'Save exchange fields' }).click({ force: true });
    await expect(page).toHaveURL(new RegExp(`#exchange-${fixture.exchange_id}$`));
    expect(exchangeFields(fixture.exchange_id)).toMatchObject({ summary: savedExchangeSummary, local_pressure: savedExchangePressure });

    await page.goto('/index.php#dialogue');
    const secondLine = page.locator('#dialogue [data-dialogue-row]').nth(1);
    await secondLine.locator('[data-ai-field-key="dialogue.text"]').click({ force: true });
    await selectByText(page.locator('[data-ai-assist-prompt]'), 'Dialogue Alternatives');
    await selectByText(page.locator('[data-ai-assist-provider]'), 'LM Studio browser-local');
    await selectByText(page.locator('[data-ai-assist-model]'), 'local-alt-model');
    await page.locator('[data-ai-assist-goal]').fill('browser local goal');
    await page.locator('[data-ai-assist-preview]').click({ force: true });
    await expect.poll(async () => {
      const compiled = await page.locator('[data-ai-assist-compiled]').textContent();
      const status = await page.locator('[data-ai-assist-status]').textContent();
      return compiled || status || '';
    }, { timeout: 15000 }).toContain('Current line');
    await page.locator('[data-ai-assist-generate]').click({ force: true });
    await expect(page.locator('[data-ai-assist-results]')).toContainText('Browser-local option');
    await page.screenshot({ path: testInfo.outputPath('ai-assist-dialogue-local.png'), fullPage: true });
    await secondLine.locator('.script-line-text').fill('Changed after generation');
    page.once('dialog', async (dialog) => {
      expect(dialog.message()).toContain('field changed since generation started');
      await dialog.accept();
    });
    await page.locator('[data-ai-assist-results]').getByRole('button', { name: 'Replace' }).first().click({ force: true });
    await expect(secondLine.locator('.script-line-text')).toHaveValue(/Browser-local option/);
    await expect(page.locator('[data-ai-assist-modal]')).toBeHidden();
    await page.locator('#dialogue .script-editor-card').getByRole('button', { name: 'Save edited dialogue' }).click();
    await expect(page).toHaveURL(/#dialogue$/);
    const latest = latestDialogue(fixture.scene_id);
    expect(JSON.stringify(latest)).toContain('Browser-local option');
    expect(JSON.stringify(serverCaptures)).toContain('UNSAVED WANT before normal save');
    expect(JSON.stringify(localCaptures)).toContain('"model":"local-alt-model"');
    expect(JSON.stringify(localCaptures)).toContain('Scene pressure');
    expect(JSON.stringify(localCaptures)).toContain('Exchange recipe');
    expect(consoleErrors).toEqual([]);
  });
});
