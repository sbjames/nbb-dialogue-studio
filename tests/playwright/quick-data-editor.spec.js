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
    $previousActiveRuleIds = array_map("intval", array_column(rows("SELECT id FROM rule_sets WHERE is_active = 1"), "id"));
    execute_sql("UPDATE rule_sets SET is_active = 0 WHERE is_active = 1");
    $styleTitle = "Browser writing style " . $stamp;
    execute_sql("INSERT INTO rule_sets (slug, title, rules_text, status, is_active) VALUES (?, ?, ?, 'active', 1)", ["browser-writing-style-" . $stamp, $styleTitle, "Original browser writing rules."]);
    execute_sql(
      "INSERT INTO scenes (slug, title, sort_order, act_number, scene_number, summary, pressure, emotional_core, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
      ["quick-editor-ui-" . $stamp, "Quick Editor UI " . $stamp, Repository::nextSceneSortOrder(), 9, 3, "Visible scene summary", "Visible pressure " . $stamp, "Visible emotional core", "active"]
    );
    $sceneId = (int)db()->lastInsertId();
    Repository::saveSceneExchangePlan($sceneId, null, "Quick Editor UI plan", [["order" => 1, "label" => "Visible exchange", "summary" => "Visible exchange summary"]], "playwright", "Visible plan notes", true);
    execute_sql("INSERT INTO canon_items (entity_type, entity_name, item_key, item_value, status, source_label, priority) VALUES (?, ?, ?, ?, 'active', ?, ?)", ["character", "Alicia", "browser_secret_" . $stamp, "Original browser canon value", "playwright", 2]);
    $canonId = (int)db()->lastInsertId();
    execute_sql("INSERT INTO context_items (item_type, title, body, status, tags, scene_id, source_label) VALUES (?, ?, ?, 'active', ?, ?, ?)", ["callback", "Browser bible note " . $stamp, "Original browser bible body", "envelope,callback", $sceneId, "playwright"]);
    $contextId = (int)db()->lastInsertId();
    echo json_encode(["scene_id" => $sceneId, "pressure" => "Visible pressure " . $stamp, "style_title" => $styleTitle, "canon_id" => $canonId, "context_id" => $contextId, "previous_active_rule_ids" => $previousActiveRuleIds]);
  `));
}

function scenePressure(sceneId) {
  return php(`require "app/src/bootstrap.php"; echo (string)(row("SELECT pressure FROM scenes WHERE id = ?", [${Number(sceneId)}])["pressure"] ?? "");`);
}

let fixtureData = null;

test.afterEach(() => {
  if (!fixtureData) return;
  php(`
    require "app/src/bootstrap.php";
    execute_sql("DELETE FROM context_items WHERE id = ?", [${Number(fixtureData.context_id)}]);
    execute_sql("DELETE FROM canon_items WHERE id = ?", [${Number(fixtureData.canon_id)}]);
    execute_sql("DELETE FROM scenes WHERE id = ?", [${Number(fixtureData.scene_id)}]);
    execute_sql("DELETE FROM rule_sets WHERE title = ?", [${JSON.stringify(fixtureData.style_title)}]);
    foreach (${JSON.stringify(fixtureData.previous_active_rule_ids)} as $ruleSetId) { execute_sql("UPDATE rule_sets SET is_active = 1 WHERE id = ?", [(int)$ruleSetId]); }
  `);
  fixtureData = null;
});

test('style and bible context can be edited, selected, and previewed on desktop and mobile', async ({ page }) => {
  const data = fixture();
  fixtureData = data;
  const updatedPressure = `Fast updated pressure ${Date.now()}`;
  const updatedRules = `Updated browser writing rules ${Date.now()}.`;
  const updatedBibleBody = `Updated browser bible body ${Date.now()}.`;
  const consoleErrors = [];
  page.on('console', (message) => {
    if (message.type() === 'error') consoleErrors.push(message.text());
  });

  await login(page);
  await page.setViewportSize({ width: 1366, height: 900 });
  await page.goto(`/sister-site/quick-data-editor.php?scene_id=${data.scene_id}`);
  await expect(page.getByRole('heading', { name: 'Quick Data Editor' })).toBeVisible();
  await expect(page.locator('[data-quick-binding]')).toContainText('Quick Editor UI');

  const styleLeaf = page.locator('[data-path="scene.writing_style.active_rule_set.rules_text"]');
  await expect(styleLeaf.locator('.quick-tree-value')).toHaveText('Original browser writing rules.');
  await styleLeaf.getByRole('button', { name: 'Edit Writing rules' }).click();
  await styleLeaf.locator('.quick-tree-control').fill(updatedRules);
  await styleLeaf.getByRole('button', { name: 'Save field' }).click();
  await expect(page.locator('[data-quick-status]')).toContainText('Writing rules saved');
  await expect(styleLeaf.locator('.quick-tree-value')).toHaveText(updatedRules);

  await page.locator('[data-path="scene.bible.canon.*"] .quick-tree-branch-label').click();
  await page.locator(`[data-path="scene.bible.canon.${data.canon_id}"] .quick-tree-branch-label`).click();
  await expect(page.locator(`[data-path="scene.bible.canon.${data.canon_id}.item_value"] .quick-tree-value`)).toHaveText('Original browser canon value');
  await page.locator('[data-path="scene.bible.context_items.*"] .quick-tree-branch-label').click();
  await page.locator(`[data-path="scene.bible.context_items.${data.context_id}"] .quick-tree-branch-label`).click();
  const bibleBodyLeaf = page.locator(`[data-path="scene.bible.context_items.${data.context_id}.body"]`);
  await expect(bibleBodyLeaf.locator('.quick-tree-value')).toHaveText('Original browser bible body');
  await bibleBodyLeaf.getByRole('button', { name: 'Edit Bible item body' }).click();
  await bibleBodyLeaf.locator('.quick-tree-control').fill(updatedBibleBody);
  await bibleBodyLeaf.getByRole('button', { name: 'Save field' }).click();
  await expect(page.locator('[data-quick-status]')).toContainText('Bible item body saved');
  await expect(bibleBodyLeaf.locator('.quick-tree-value')).toHaveText(updatedBibleBody);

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

  await page.goto(`/sister-site/context-presets.php?scene_id=${data.scene_id}`);
  await expect(page.getByRole('heading', { name: 'Context Presets' })).toBeVisible();
  await page.locator('[data-context-search]').fill('Writing rules');
  const writingRuleRow = page.locator('.context-tree-row').filter({ has: page.getByRole('button', { name: 'Writing rules', exact: true }) });
  await writingRuleRow.locator('input[type="checkbox"]').check();
  await expect(page.locator('[data-context-packet]')).toContainText(updatedRules);
  await page.getByRole('button', { name: 'Clear' }).click();
  await page.locator('[data-context-search]').fill(String(data.context_id));
  const bibleBodyRow = page.locator('.context-tree-row').filter({ has: page.getByRole('button', { name: 'Bible item body', exact: true }) });
  await bibleBodyRow.locator('input[type="checkbox"]').check();
  await expect(page.locator('[data-context-packet]')).toContainText(updatedBibleBody);

  await page.goto(`/sister-site/quick-data-editor.php?scene_id=${data.scene_id}`);
  await expect(page.locator('[data-quick-status]')).toContainText('Live values ready');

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
