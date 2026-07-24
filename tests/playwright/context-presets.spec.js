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

function fixture() {
  return JSON.parse(php(`
    require "app/src/bootstrap.php";
    require_once "app/src/Repository.php";
    $stamp = (string)round(microtime(true) * 1000);
    execute_sql(
      "INSERT INTO scenes (slug, title, sort_order, summary, pressure, emotional_core, status) VALUES (?, ?, ?, ?, ?, ?, 'active')",
      ["context-window-ui-" . $stamp, "Context Window UI " . $stamp, Repository::nextSceneSortOrder(), "Window summary", "Window pressure", "Window core"]
    );
    $sceneId = (int)db()->lastInsertId();
    $planId = Repository::saveSceneExchangePlan($sceneId, null, "Context window plan", [
      ["order" => 1, "label" => "Opening exchange", "summary" => "Opening intent"],
      ["order" => 2, "label" => "Pressure exchange", "summary" => "Pressure intent"],
      ["order" => 3, "label" => "Focused exchange", "summary" => "Focused intent"],
      ["order" => 4, "label" => "Following exchange", "summary" => "Following intent"]
    ], "playwright", "Window plan notes", true);
    $exchanges = rows("SELECT id, exchange_order FROM scene_exchanges WHERE plan_id = ? ORDER BY exchange_order", [$planId]);
    foreach ($exchanges as $exchange) {
      $order = (int)$exchange["exchange_order"];
      Repository::saveExchangeBeats((int)$exchange["id"], [
        ["speaker_slot" => "A", "recipe_beat" => "Structural " . $order . ".1", "adapted_beat" => "Adapted " . $order . ".1"],
        ["speaker_slot" => "B", "recipe_beat" => "Structural " . $order . ".2", "adapted_beat" => "Adapted " . $order . ".2"]
      ], "playwright", true);
      Repository::saveExchangeDialogue((int)$exchange["id"], "Window dialogue " . $order, [
        ["order" => 1, "speaker" => "A", "line" => "Exchange " . $order . " line one"],
        ["order" => 2, "speaker" => "B", "line" => "Exchange " . $order . " line two"],
        ["order" => 3, "speaker" => "A", "line" => "Exchange " . $order . " line three"]
      ], "playwright", null, true);
    }
    echo json_encode(["scene_id" => $sceneId, "template_name" => "Exchange window UI " . $stamp]);
  `));
}

let fixtureData = null;

test.afterEach(() => {
  if (!fixtureData) return;
  php(`
    require "app/src/bootstrap.php";
    execute_sql("DELETE FROM ai_assist_dynamic_context_templates WHERE name = ?", [${JSON.stringify(fixtureData.template_name)}]);
    execute_sql("DELETE FROM scenes WHERE id = ?", [${Number(fixtureData.scene_id)}]);
  `);
  fixtureData = null;
});

test('generic context UI saves and previews a before/current/after exchange window', async ({ page }) => {
  fixtureData = fixture();
  const consoleErrors = [];
  page.on('console', (message) => {
    if (message.type() === 'error') consoleErrors.push(message.text());
  });

  await login(page);
  await page.setViewportSize({ width: 1366, height: 900 });
  await page.goto(`/sister-site/context-presets.php?scene_id=${fixtureData.scene_id}`);
  await expect(page.getByRole('heading', { name: 'Context Presets' })).toBeVisible();
  await expect(page.locator('[data-context-binding]')).toContainText('follows the focused exchange');
  await expect(page.locator('[data-context-window-settings]')).toBeVisible();

  await page.locator('[data-context-focus]').selectOption('3');
  await expect(page.locator('[data-context-binding]')).toContainText('Exchange 3');
  await page.locator('[data-context-window-count="before"]').fill('2');
  await page.locator('[data-context-window-count="before"]').press('Tab');
  await page.locator('[data-context-window-lines="before"]').fill('2');
  await page.locator('[data-context-window-lines="before"]').press('Tab');
  await page.locator('[data-context-window-lines="after"]').fill('1');
  await page.locator('[data-context-window-lines="after"]').press('Tab');

  await page.locator('[data-path="exchange_window.before.beats"] input[type="checkbox"]').check();
  await page.locator('[data-path="exchange_window.before.fields"] .context-disclosure').click();
  await page.locator('[data-path="exchange_window.before.fields.title"] input[type="checkbox"]').check();
  await page.locator('[data-path="exchange_window.before.dialogue.lines"] input[type="checkbox"]').check();
  await page.locator('[data-path="exchange_window.current.beats"] input[type="checkbox"]').check();
  await page.locator('[data-path="exchange_window.current.fields"] .context-disclosure').click();
  await page.locator('[data-path="exchange_window.current.fields.intent"] input[type="checkbox"]').check();
  await page.locator('[data-path="exchange_window.after.fields"] .context-disclosure').click();
  await page.locator('[data-path="exchange_window.after.fields.title"] input[type="checkbox"]').check();
  await page.locator('[data-path="exchange_window.after.dialogue.lines"] input[type="checkbox"]').check();

  await expect(page.locator('[data-context-packet]')).toContainText('focused_exchange_context_window');
  await expect(page.locator('[data-context-packet]')).toContainText('Exchange 2 line three');
  await expect(page.locator('[data-context-packet]')).not.toContainText('Exchange 2 line one');
  await expect(page.locator('[data-context-packet]')).toContainText('Exchange 4 line one');
  await expect(page.locator('[data-context-stats]')).toContainText('2 / 1 / 1');

  await page.locator('[data-context-name]').fill(fixtureData.template_name);
  await page.locator('[data-context-description]').fill('Reusable exchange continuity window');
  await page.locator('[data-context-save]').click();
  await expect(page.locator('[data-context-status]')).toContainText('version 1');

  await page.locator('[data-context-focus]').selectOption('2');
  await expect(page.locator('[data-context-binding]')).toContainText('Exchange 2');
  await expect(page.locator('[data-context-packet]')).toContainText('Exchange 1 line three');
  await expect(page.locator('[data-context-packet]')).toContainText('Exchange 3 line one');

  await page.locator('[data-context-search]').fill('adapted beat');
  await expect(page.locator('[data-context-tree]')).toContainText('Adapted beat');
  await expect(page.locator('[data-context-tree]')).not.toContainText('Stage direction');
  await page.locator('[data-context-search]').fill('');
  await page.getByRole('button', { name: 'Collapse all' }).click();
  await expect(page.locator('[data-context-tree] [role="treeitem"]')).toHaveCount(1);
  await page.getByRole('button', { name: 'Expand selected' }).click();
  await expect(page.locator('[data-context-tree] [role="treeitem"]')).not.toHaveCount(1);

  await page.setViewportSize({ width: 390, height: 844 });
  expect(await page.locator('.context-builder-grid').evaluate((element) => getComputedStyle(element).gridTemplateColumns.split(' ').length)).toBe(1);
  expect(await page.locator('.context-window-settings').evaluate((element) => getComputedStyle(element).gridTemplateColumns.split(' ').length)).toBe(1);
  await expect(page.locator('[data-context-tree]')).toBeVisible();
  await expect(page.locator('[data-context-packet]')).toBeVisible();
  expect(consoleErrors).toEqual([]);
});
