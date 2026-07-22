const { expect, test } = require('@playwright/test');

async function login(page) {
  await page.goto('/login.php');
  await page.locator('input[name="email"]').fill('admin');
  await page.locator('input[name="password"]').fill('admin123');
  await page.getByRole('button', { name: 'Log in' }).click();
  await expect(page).toHaveURL(/index\.php$/);
}

test('dynamic context tree supports parent selection, cherry-picks, search, and responsive preview', async ({ page }) => {
  const consoleErrors = [];
  page.on('console', (message) => {
    if (message.type() === 'error') consoleErrors.push(message.text());
  });

  await login(page);
  await page.setViewportSize({ width: 1366, height: 900 });
  await page.goto('/sister-site/context-presets.php');
  await expect(page.getByRole('heading', { name: 'Context Presets' })).toBeVisible();
  await expect(page.locator('[data-context-tree] [role="treeitem"]').first()).toBeVisible();
  await expect(page.locator('[data-context-binding]')).toContainText('Bound to current scene');

  const rootRow = page.locator('[data-context-tree] [role="treeitem"]').first().locator('.context-tree-row');
  const rootCheckbox = rootRow.locator('input[type="checkbox"]');
  await rootCheckbox.check();
  await expect(page.locator('[data-context-selection-count]')).not.toContainText('0 of');

  const sceneTitleRow = page.locator('.context-tree-row').filter({ has: page.getByRole('button', { name: 'Scene title', exact: true }) });
  await sceneTitleRow.locator('input[type="checkbox"]').uncheck();
  await expect(rootCheckbox).toHaveJSProperty('indeterminate', true);

  await page.locator('[data-context-search]').fill('pressure');
  await expect(page.locator('[data-context-tree]')).toContainText(/pressure/i);
  await expect(page.locator('[data-context-tree]')).not.toContainText('Song trigger');
  await page.locator('[data-context-search]').fill('');

  await page.getByRole('button', { name: 'Collapse all' }).click();
  await expect(page.locator('[data-context-tree] [role="treeitem"]')).toHaveCount(1);
  await page.getByRole('button', { name: 'Expand selected' }).click();
  await expect(page.locator('[data-context-tree] [role="treeitem"]')).not.toHaveCount(1);

  await page.locator('[data-context-line-limit]').fill('3');
  await page.locator('[data-context-line-limit]').press('Tab');
  await expect(page.locator('[data-context-packet]')).toContainText('line_limit_per_exchange');
  await expect(page.locator('[data-context-stats]')).toContainText('Fields');
  await expect(page.locator('.context-packet-panel')).toHaveCSS('position', 'sticky');

  await page.setViewportSize({ width: 390, height: 844 });
  const columns = await page.locator('.context-builder-grid').evaluate((element) => getComputedStyle(element).gridTemplateColumns.split(' ').length);
  expect(columns).toBe(1);
  await expect(page.locator('[data-context-tree]')).toBeVisible();
  await expect(page.locator('[data-context-packet]')).toBeVisible();
  expect(consoleErrors).toEqual([]);
});
