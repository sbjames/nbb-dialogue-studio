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
    execute_sql("INSERT INTO scenes (slug, title, act_number, scene_number, summary, status) VALUES (?,?,?,?,?,?)", ["beat-ui-" . $stamp, "Beat UI " . $stamp, 99, 1, "Beat architecture browser fixture", "active"]);
    $sceneId = (int)db()->lastInsertId();
    $planId = Repository::saveSceneExchangePlan($sceneId, null, "Beat UI plan", [["order" => 1, "label" => "Beat UI exchange"]], "playwright", null, true);
    $plan = Repository::exchangePlanWithExchanges($planId);
    $exchangeId = (int)$plan["exchanges"][0]["id"];
    $beats = Repository::saveExchangeBeats($exchangeId, [["speaker_slot" => "A", "adapted_beat" => "A makes the first offer"]], "playwright", true);
    Repository::saveExchangeDialogue($exchangeId, "Beat UI dialogue", [["order" => 1, "exchange_beat_id" => (int)$beats[0]["id"], "beat_key" => $beats[0]["beat_key"], "speaker" => "A", "beat_label" => $beats[0]["adapted_beat"], "line" => "Here is the offer."]], "playwright", null, true);
    echo json_encode(["scene_id" => $sceneId, "exchange_id" => $exchangeId, "beat_id" => (int)$beats[0]["id"]]);
  `));
}

function adaptedBeat(beatId) {
  return php(`require "app/src/bootstrap.php"; echo (string)(row("SELECT adapted_beat FROM scene_exchange_beats WHERE id=?", [${Number(beatId)}])["adapted_beat"] ?? "");`);
}

let fixtureSceneId = 0;

test.afterEach(() => {
  if (!fixtureSceneId) return;
  php(`require "app/src/bootstrap.php"; execute_sql("DELETE FROM scenes WHERE id=?", [${Number(fixtureSceneId)}]);`);
  fixtureSceneId = 0;
});

test('script beat modal saves and generator loads dynamic exchange rows', async ({ page }) => {
  const data = fixture();
  fixtureSceneId = data.scene_id;
  const changedBeat = `A makes a sharper offer ${Date.now()}`;

  await login(page);
  await page.goto(`/sister-site/script.php?scene_id=${data.scene_id}`);
  await expect(page.locator('.script-beat-chip')).toContainText('A makes the first offer');
  await page.locator('.script-beat-chip').click();
  await expect(page.locator('[data-line-alt-modal]')).toBeVisible();
  await page.locator('[data-line-beat-adapted]').fill(changedBeat);
  await page.locator('[data-save-line-beat]').click();
  await expect(page.locator('[data-line-beat-status]')).toContainText('Beat saved');
  await expect.poll(() => adaptedBeat(data.beat_id)).toBe(changedBeat);

  await page.goto('/sister-site/dialogue-generator.php');
  await page.locator('[data-dgen-scene]').selectOption(String(data.scene_id));
  await page.locator('[data-dgen-exchange]').selectOption(String(data.exchange_id));
  await expect(page.locator('[data-dgen-beat-row]')).toHaveCount(1);
  await expect(page.locator('[data-beat-adapted]')).toHaveValue(changedBeat);

  await page.locator('[data-dgen-add-beat]').click();
  await expect(page.locator('[data-dgen-beat-row]')).toHaveCount(2);
  await page.locator('[data-dgen-beat-row]').nth(1).locator('[data-beat-adapted]').fill('B rejects the sharper offer');
  await page.locator('[data-dgen-save-beats]').click();
  await expect(page.locator('[data-dgen-status]')).toContainText('Beat plan saved');
});
