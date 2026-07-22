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
    $stamp = (string)round(microtime(true) * 1000);
    execute_sql(
      "INSERT INTO scenes (slug, title, sort_order, act_number, scene_number, summary, pressure, emotional_core, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
      ["quick-editor-ui-" . $stamp, "Quick Editor UI " . $stamp, Repository::nextSceneSortOrder(), 9, 3, "Visible scene summary", "Visible pressure " . $stamp, "Visible emotional core", "active"]
    );
    $sceneId = (int)db()->lastInsertId();
    Repository::saveSceneExchangePlan($sceneId, null, "Quick Editor UI plan", [["order" => 1, "label" => "Visible exchange", "summary" => "Visible exchange summary"]], "playwright", "Visible plan notes", true);
    echo json_encode(["scene_id" => $sceneId, "pressure" => "Visible pressure " . $stamp]);
  `));
}

function scenePressure(sceneId) {
  return php(`require "app/src/bootstrap.php"; echo (string)(row("SELECT pressure FROM scenes WHERE id = ?", [${Number(sceneId)}])["pressure"] ?? "");`);
}

let fixtureSceneId = 0;

test.afterEach(() => {
  if (!fixtureSceneId) return;
  php(`require "app/src/bootstrap.php"; execute_sql("DELETE FROM scenes WHERE id = ?", [${Number(fixtureSceneId)}]);`);
  fixtureSceneId = 0;
});

test('Quick Data Editor shows live values and saves an inline field on desktop and mobile', async ({ page }) => {
  const data = fixture();
  fixtureSceneId = data.scene_id;
  const updatedPressure = `Fast updated pressure ${Date.now()}`;
  const consoleErrors = [];
  page.on('console', (message) => {
    if (message.type() === 'error') consoleErrors.push(message.text());
  });

  await login(page);
  await page.setViewportSize({ width: 1366, height: 900 });
  await page.goto(`/sister-site/quick-data-editor.php?scene_id=${data.scene_id}`);
  await expect(page.getByRole('heading', { name: 'Quick Data Editor' })).toBeVisible();
  await expect(page.locator('[data-quick-binding]')).toContainText('Quick Editor UI');

  const pressureLeaf = page.locator('[data-path="scene.pressure"]');
  await expect(pressureLeaf.locator('.quick-tree-value')).toHaveText(data.pressure);
  await pressureLeaf.getByRole('button', { name: 'Edit Scene pressure' }).click();
  await expect(page.locator('[data-quick-search]')).toBeDisabled();
  await pressureLeaf.locator('.quick-tree-control').fill(updatedPressure);
  await pressureLeaf.getByRole('button', { name: 'Save field' }).click();
  await expect(page.locator('[data-quick-status]')).toContainText('Scene pressure saved');
  await expect(pressureLeaf.locator('.quick-tree-value')).toHaveText(updatedPressure);
  await expect.poll(() => scenePressure(data.scene_id)).toBe(updatedPressure);
  await expect(page.locator('[data-quick-search]')).toBeEnabled();

  const derivedLeaf = page.locator('[data-path="scene.exchange_plan.parent_scene_recipe_title"]');
  await expect(derivedLeaf.getByRole('button', { name: 'Edit Parent scene recipe' })).toBeDisabled();
  await page.locator('[data-quick-search]').fill(updatedPressure);
  await expect(page.locator('[data-quick-tree]')).toContainText(updatedPressure);
  await expect(page.locator('[data-quick-tree]')).not.toContainText('Song trigger');
  await page.locator('[data-quick-search]').fill('');

  await page.locator('[data-quick-editable-only]').check();
  await expect(derivedLeaf).toHaveCount(0);
  await page.locator('[data-quick-editable-only]').uncheck();
  await page.getByRole('button', { name: 'Collapse all' }).click();
  await expect(page.locator('[data-quick-tree] [role="treeitem"]')).toHaveCount(1);
  await page.getByRole('button', { name: 'Expand all' }).click();
  await expect(page.locator('[data-path="scene.pressure"]')).toBeVisible();

  await page.setViewportSize({ width: 390, height: 844 });
  await expect(page.locator('[data-quick-scene]')).toBeVisible();
  await expect(page.locator('[data-path="scene.pressure"] .quick-tree-value')).toHaveText(updatedPressure);
  const editButtonBox = await page.locator('[data-path="scene.pressure"] .quick-tree-edit').boundingBox();
  expect(editButtonBox.height).toBeGreaterThanOrEqual(40);
  expect(consoleErrors).toEqual([]);
});
