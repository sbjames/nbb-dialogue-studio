const { test, expect } = require('@playwright/test');

async function login(page) {
  await page.goto('/login.php');
  await page.locator('input[name="email"]').fill('admin');
  await page.locator('input[name="password"]').fill('admin123');
  await page.getByRole('button', { name: 'Log in' }).click();
  await expect(page).toHaveURL(/index\.php$/);
}

async function openPromptBuilder(page) {
  await login(page);
  await page.goto('/sister-site/prompt-builder.php');
  await expect(page.locator('[data-prompt-builder]')).toBeVisible();
}

test('builds an additive dynamic GPT v2 prompt on mobile', async ({ page }) => {
  await openPromptBuilder(page);

  await expect(page.getByRole('heading', { name: 'Prompt Builder' })).toBeVisible();
  await expect(page.locator('.prompt-builder-sticky')).toBeVisible();

  const blocks = page.locator('[data-prompt-block]');
  await expect(blocks).toHaveCount(1);

  const output = page.locator('[data-generated-prompt]');
  await expect(output).toHaveValue(/Use your normal Custom GPT v2 runtime flow/);
  await expect(output).toHaveValue(/getRuntimeManifest/);
  await expect(output).toHaveValue(/planRequest/);
  await expect(output).toHaveValue(/getContextPack/);
  await expect(output).toHaveValue(/None selected yet\./);
  await expect(output).not.toHaveValue(/executeOperation/);
  await expect(output).not.toHaveValue(/Do not use old \/api\/\*\.php Actions/);
  await expect(output).not.toHaveValue(/get-current-writing-packet\.php/);
  await expect(output).not.toHaveValue(/X-NBB-Action-Token/);

  const firstBlock = blocks.first();
  await expect(firstBlock.locator('[data-block-module]')).toHaveValue('');
  await expect(firstBlock.locator('[data-scene-field]')).toBeHidden();
  await expect(firstBlock.locator('[data-exchange-field]')).toBeHidden();
  await expect(firstBlock.locator('[data-character-field]')).toBeHidden();
  await expect(firstBlock.locator('[data-recipe-field]')).toBeHidden();
  await expect(firstBlock.locator('[data-preview-field]')).toBeHidden();
  await expect(firstBlock.locator('[data-objective-field]')).toBeHidden();

  await firstBlock.locator('[data-block-module]').selectOption('focused_exchange');
  await expect(firstBlock.locator('[data-scene-field]')).toBeVisible();
  await expect(firstBlock.locator('[data-exchange-field]')).toBeVisible();
  await expect(firstBlock.locator('[data-character-field]')).toBeHidden();
  await expect(firstBlock.locator('[data-recipe-field]')).toBeHidden();
  await expect(firstBlock.locator('[data-preview-field]')).toBeHidden();
  await expect(firstBlock.locator('[data-objective-field]')).toBeVisible();
  const sceneOptions = await firstBlock.locator('[data-block-scene] option').count();
  if (sceneOptions > 1) {
    await firstBlock.locator('[data-block-scene]').selectOption({ index: sceneOptions - 1 });
  }
  const selectedScene = await firstBlock.locator('[data-block-scene]').inputValue();
  await expect(firstBlock.locator('[data-block-exchange]')).toHaveValue('');
  await firstBlock.locator('[data-block-objective]').fill('Use this focused exchange as a reference before we talk through rewrites.');
  await expect(output).toHaveValue(/exchange\.packet\.get/);
  await expect(output).toHaveValue(new RegExp(`"scene_id":${selectedScene}`));
  await expect(output).toHaveValue(/Use this focused exchange as a reference before we talk through rewrites\./);

  await page.getByRole('button', { name: 'Add request' }).click();
  await expect(blocks).toHaveCount(2);

  const characterBlock = blocks.nth(1);
  await expect(characterBlock.locator('[data-block-module]')).toHaveValue('');
  await characterBlock.locator('[data-block-module]').selectOption('character_descriptions');
  await expect(characterBlock.locator('[data-scene-field]')).toBeVisible();
  await expect(characterBlock.locator('[data-character-field]')).toBeVisible();
  await expect(characterBlock.locator('[data-exchange-field]')).toBeHidden();
  await expect(characterBlock.locator('[data-recipe-field]')).toBeHidden();
  await expect(characterBlock.locator('[data-block-scene] option').first()).toHaveText('No scene scope');
  const characterOptions = await characterBlock.locator('[data-block-characters] option').count();
  if (characterOptions > 0) {
    await characterBlock.locator('[data-block-characters]').selectOption({ index: 0 });
  }
  await expect(output).toHaveValue(/character\.voice\.lookup/);

  await page.getByRole('button', { name: 'Add request' }).click();
  await expect(blocks).toHaveCount(3);

  const recipeBlock = blocks.nth(2);
  await recipeBlock.locator('[data-block-module]').selectOption('recipe_lens');
  await expect(recipeBlock.locator('[data-scene-field]')).toBeVisible();
  await expect(recipeBlock.locator('[data-recipe-field]')).toBeVisible();
  await expect(recipeBlock.locator('[data-character-field]')).toBeHidden();
  await expect(recipeBlock.locator('[data-preview-field]')).toBeHidden();
  const recipeOptions = await recipeBlock.locator('[data-block-recipe] option').count();
  if (recipeOptions > 1) {
    await recipeBlock.locator('[data-block-recipe]').selectOption({ index: 1 });
  }
  await expect(output).toHaveValue(/recipe\.list/);

  await recipeBlock.locator('[data-duplicate-this-block]').click();
  await expect(blocks).toHaveCount(4);

  await blocks.nth(3).locator('[data-move-block="up"]').click();
  await expect(output).toHaveValue(/Stacked requests:/);

  await blocks.nth(2).locator('[data-remove-block]').click();
  await expect(blocks).toHaveCount(3);
});

test('supports scene-specific context blocks instead of only the active scene', async ({ page }) => {
  await openPromptBuilder(page);

  const blocks = page.locator('[data-prompt-block]');
  const output = page.locator('[data-generated-prompt]');
  const firstBlock = blocks.first();

  await firstBlock.locator('[data-block-module]').selectOption('exchange_dialogue_reference');
  await expect(firstBlock.locator('[data-scene-field]')).toBeVisible();
  await expect(firstBlock.locator('[data-exchange-field]')).toBeHidden();
  const sceneOptions = await firstBlock.locator('[data-block-scene] option').count();
  if (sceneOptions > 1) {
    await firstBlock.locator('[data-block-scene]').selectOption({ index: sceneOptions - 1 });
  }
  const exchangeDialogueScene = await firstBlock.locator('[data-block-scene]').inputValue();
  await expect(output).toHaveValue(/exchange\.dialogue\.current_scene/);
  await expect(output).toHaveValue(new RegExp(`"scene_id":${exchangeDialogueScene}`));

  await page.getByRole('button', { name: 'Add request' }).click();
  const sceneBlock = blocks.nth(1);
  await sceneBlock.locator('[data-block-module]').selectOption('scene_lookup');
  await expect(sceneBlock.locator('[data-scene-field]')).toBeVisible();
  await expect(sceneBlock.locator('[data-exchange-field]')).toBeHidden();
  await expect(sceneBlock.locator('[data-character-field]')).toBeHidden();
  await expect(output).toHaveValue(/scene\.lookup/);
});

test('supports exchange plan recipe context for a selected scene', async ({ page }) => {
  await openPromptBuilder(page);

  const block = page.locator('[data-prompt-block]').first();
  const output = page.locator('[data-generated-prompt]');

  await block.locator('[data-block-module]').selectOption('exchange_plan_recipes');
  await expect(block.locator('[data-scene-field]')).toBeVisible();
  await expect(block.locator('[data-exchange-field]')).toBeHidden();
  await expect(block.locator('[data-character-field]')).toBeHidden();

  const sceneOptions = await block.locator('[data-block-scene] option').count();
  if (sceneOptions > 1) {
    await block.locator('[data-block-scene]').selectOption({ index: sceneOptions - 1 });
  }
  const selectedScene = await block.locator('[data-block-scene]').inputValue();

  await expect(output).toHaveValue(/Exchange plan recipes/);
  await expect(output).toHaveValue(/exchange\.dialogue\.current_scene/);
  await expect(output).toHaveValue(/current_exchange_recipe/);
  await expect(output).toHaveValue(/exchange_recipes/);
  await expect(output).toHaveValue(new RegExp(`"scene_id":${selectedScene}`));
});

test('saves updates and archives prompt builder presets', async ({ page }) => {
  await openPromptBuilder(page);

  const stamp = Date.now();
  const presetName = `PW prompt builder ${stamp}`;
  const updatedName = `${presetName} updated`;
  const blocks = page.locator('[data-prompt-block]');

  await blocks.first().locator('[data-block-module]').selectOption('scene_lookup');
  await expect(page.locator('[data-preset-config-input]')).toHaveValue(/scene_lookup/);
  await page.locator('[data-preset-name-input]').fill(presetName);
  await page.locator('[data-preset-description-input]').fill('Playwright prompt builder coverage');
  await page.getByRole('button', { name: 'Save new' }).click();

  await expect(page.locator('.alert.success')).toContainText('Preset saved.');
  await expect(page.locator('[data-preset-form-select]')).toContainText(presetName);
  await expect(page.locator('.prompt-builder-topbar [data-preset-load-select]')).toBeVisible();
  await expect(page.locator('.prompt-builder-sticky [data-preset-load-select]')).toHaveCount(0);
  const savedPresetValue = await page.locator('.prompt-builder-topbar [data-preset-load-select]').evaluate((select, name) => {
    const option = Array.from(select.options).find((item) => item.textContent === name);
    return option ? option.value : '';
  }, presetName);
  expect(savedPresetValue).not.toBe('');
  await page.locator('.prompt-builder-topbar [data-preset-load-select]').selectOption(savedPresetValue);
  await expect(page.locator('[data-preset-config-input]')).toHaveValue(/scene_lookup/);
  await expect(blocks.first().locator('[data-block-module]')).toHaveValue('scene_lookup');

  await page.locator('[data-preset-form-select]').selectOption({ label: presetName });
  await page.locator('[data-preset-name-input]').fill(updatedName);
  page.once('dialog', (dialog) => dialog.accept());
  await page.getByRole('button', { name: 'Update selected' }).click();

  await expect(page.locator('.alert.success')).toContainText('Preset updated.');
  await expect(page.locator('[data-preset-form-select]')).toContainText(updatedName);

  await page.locator('[data-preset-form-select]').selectOption({ label: updatedName });
  page.once('dialog', (dialog) => dialog.accept());
  await page.getByRole('button', { name: 'Archive selected' }).click();

  await expect(page.locator('.alert.success')).toContainText('Preset archived.');
  await expect(page.locator('[data-preset-form-select]')).not.toContainText(updatedName);
});
