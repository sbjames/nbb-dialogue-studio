const { execFileSync } = require('child_process');
const { expect, test } = require('@playwright/test');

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

function sceneSummary(sceneId) {
  return JSON.parse(php(`
    require "app/src/bootstrap.php";
    $row = row("SELECT summary FROM scenes WHERE id = ?", [${Number(sceneId)}]);
    echo json_encode($row ?: [], JSON_UNESCAPED_SLASHES);
  `)).summary || '';
}

function sceneFields(sceneId) {
  return JSON.parse(php(`
    require "app/src/bootstrap.php";
    $row = row("SELECT summary, pressure FROM scenes WHERE id = ?", [${Number(sceneId)}]);
    echo json_encode($row ?: [], JSON_UNESCAPED_SLASHES);
  `));
}

function latestSceneBatchRuns(sceneId) {
  return JSON.parse(php(`
    require "app/src/bootstrap.php";
    $rows = rows("SELECT field_key, status, accepted_action, selected_result_index, goal FROM ai_assist_runs WHERE entity_id = ? AND field_key IN ('scene.summary','scene.pressure') ORDER BY id DESC LIMIT 4", [${Number(sceneId)}]);
    echo json_encode($rows, JSON_UNESCAPED_SLASHES);
  `));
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

test.describe('AI Assist sister site', () => {
  test('scene setup text boxes generate apply save and reload', async ({ page }) => {
    test.setTimeout(60000);
    const stamp = Date.now();
    const title = `Sister AI Assist Scene ${stamp}`;
    const unsavedSummary = `UNSAVED SISTER SCENE SUMMARY ${stamp}`;
    const consoleErrors = [];
    page.on('console', (message) => {
      if (message.type() === 'error') consoleErrors.push(message.text());
    });

    php(`
      require "app/src/bootstrap.php";
      App\\AiAssist\\Database::ensureSchema();
      execute_sql("UPDATE ai_assist_provider_profiles SET enabled = 1, is_default = CASE WHEN provider_key = 'ai_assist_mock_server' THEN 1 ELSE 0 END WHERE provider_key IN ('ai_assist_mock_server','openai_compatible_server','lm_studio_browser_local')");
    `);

    await login(page);
    await page.goto('/sister-site/scene-setup.php');
    await expect(page.locator('[data-ai-assist-modal]')).toBeAttached();
    await expect(page.locator('[data-testid="sister-ai-assist-scene-summary"]')).toBeVisible();
    await expect(page.locator('[data-testid="sister-ai-assist-scene-pressure"]')).toBeVisible();

    await page.locator('input[name="title"]').fill(title);
    await page.locator('textarea[name="summary"]').fill(unsavedSummary);
    await page.locator('[data-testid="sister-ai-assist-scene-summary"]').click();
    await expect(page.locator('[data-ai-assist-modal]')).toBeVisible();
    await expect(page.locator('[data-ai-assist-status]')).toContainText(`Current unsaved value loaded (${unsavedSummary.length} chars)`);

    await page.locator('[data-ai-assist-goal]').fill('Make this sister-site scene summary concrete and concise.');
    await page.locator('[data-ai-assist-preview]').click();
    await expect(page.locator('[data-ai-assist-compiled]')).toContainText(unsavedSummary);

    await page.locator('[data-ai-assist-generate]').click();
    await expect(page.locator('[data-ai-assist-results]')).toContainText('[AI Assist scene.summary]');
    const resultText = (await page.locator('[data-ai-assist-result-text]').first().textContent()).trim();
    expect(resultText).toContain(unsavedSummary);

    await page.locator('[data-ai-assist-results]').getByRole('button', { name: 'Replace' }).click();
    await expect(page.locator('[data-ai-assist-modal]')).toBeHidden();
    await expect(page.locator('textarea[name="summary"]')).toHaveValue(resultText);

    await page.getByRole('button', { name: 'Save scene' }).click();
    await expect(page).toHaveURL(/scene-setup\.php\?scene_id=\d+$/);
    const sceneId = Number(new URL(page.url()).searchParams.get('scene_id'));
    expect(sceneId).toBeGreaterThan(0);
    expect(sceneSummary(sceneId)).toBe(resultText);

    await page.reload();
    await expect(page.locator('textarea[name="summary"]')).toHaveValue(resultText);

    const pressureSection = page.locator('.scene-setup-section').filter({ hasText: 'Pressure engine' });
    await expect(pressureSection).toHaveCount(1);
    await pressureSection.locator('[data-ai-batch-trigger]').click();
    await expect(page.locator('[data-ai-batch-modal]')).toBeVisible();
    await expect(page.locator('[data-ai-batch-title]')).toContainText('Pressure engine');
    await expect(page.locator('[data-ai-batch-field]')).toHaveCount(5);
    await expect(page.locator('[data-ai-batch-config-field]')).toContainText('Summary (scene.summary)');
    await expect(page.locator('[data-ai-batch-prompt]')).not.toHaveValue('');
    await expect(page.locator('[data-ai-batch-version]')).not.toHaveValue('');
    await expect(page.locator('[data-ai-batch-context-variables]')).toContainText('Field Value');
    await expect(page.locator('[data-ai-batch-placeholders]')).toContainText('{{field_value}}');
    await page.locator('[data-ai-batch-ad-hoc]').fill('Use the section-specific prompt builder controls.');
    await page.locator('[data-ai-batch-preview]').click();
    await expect(page.locator('[data-ai-batch-compiled]')).toContainText('Use the section-specific prompt builder controls.');
    await expect(page.locator('[data-ai-batch-compiled]')).toContainText(resultText);
    await page.locator('[data-ai-batch-field]').nth(2).uncheck();
    await page.locator('[data-ai-batch-field]').nth(3).uncheck();
    await page.locator('[data-ai-batch-field]').nth(4).uncheck();
    await selectByText(page.locator('[data-ai-batch-provider]'), 'Deterministic server stub');
    await page.locator('[data-ai-batch-goal]').fill('Batch-generate summary and pressure from the sister-site section.');
    await page.locator('[data-ai-batch-generate]').click();
    await expect(page.locator('[data-ai-batch-status]')).toContainText('Batch complete', { timeout: 30000 });
    await expect(page.locator('[data-ai-batch-result]')).toHaveCount(2);
    await expect(page.locator('[data-ai-batch-history]')).toContainText('Scene Summary - Dramatic Spine');
    const batchResultCards = page.locator('[data-ai-batch-result]');
    await batchResultCards.nth(0).getByRole('button', { name: 'Replace' }).first().click();
    await batchResultCards.nth(1).getByRole('button', { name: 'Replace' }).first().click();
    const batchSummary = await page.locator('textarea[name="summary"]').inputValue();
    const batchPressure = await page.locator('textarea[name="pressure"]').inputValue();
    expect(batchSummary).toContain('[AI Assist scene.summary]');
    expect(batchPressure).toContain('[AI Assist scene.pressure]');
    expect(sceneFields(sceneId).summary).toBe(resultText);

    await expect.poll(() => latestSceneBatchRuns(sceneId).slice(0, 2).map((run) => run.accepted_action)).toEqual(['replace', 'replace']);
    await expect.poll(() => latestSceneBatchRuns(sceneId).slice(0, 2).map((run) => Number(run.selected_result_index))).toEqual([0, 0]);

    await page.locator('[data-ai-batch-close]').first().click();
    await page.getByRole('button', { name: 'Save scene' }).click();
    await expect(page).toHaveURL(/scene-setup\.php\?scene_id=\d+$/);
    expect(sceneFields(sceneId)).toMatchObject({ summary: batchSummary, pressure: batchPressure });
    await page.reload();
    await expect(page.locator('textarea[name="summary"]')).toHaveValue(batchSummary);
    await expect(page.locator('textarea[name="pressure"]')).toHaveValue(batchPressure);
    expect(consoleErrors).toEqual([]);
  });
});
