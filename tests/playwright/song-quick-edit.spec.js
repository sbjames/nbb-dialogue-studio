const { execFileSync } = require('child_process');
const { expect, test } = require('@playwright/test');

async function login(page) {
  await page.goto('/login.php');
  await page.locator('input[name="email"]').fill('admin');
  await page.locator('input[name="password"]').fill('admin123');
  await page.getByRole('button', { name: 'Log in' }).click();
  await expect(page).toHaveURL(/index\.php$/);
}

function songDbSnapshot(songId) {
  const code = `
    require "app/src/bootstrap.php";
    require "app/src/Repository.php";
    Repository::ensureSongTables();
    $songId = ${Number(songId)};
    $version = row("SELECT * FROM song_versions WHERE song_id = ? AND is_current = 1 ORDER BY id DESC LIMIT 1", [$songId]);
    $versions = rows("SELECT id FROM song_versions WHERE song_id = ? ORDER BY id ASC", [$songId]);
    $lines = $version ? rows("SELECT row_type, section_label, singer, marker_text, lyric_text FROM song_lines WHERE song_version_id = ? ORDER BY line_order ASC", [(int)$version["id"]]) : [];
    echo json_encode(["current_version_id" => $version ? (int)$version["id"] : 0, "version_count" => count($versions), "lines" => $lines], JSON_UNESCAPED_SLASHES);
  `;
  return JSON.parse(execFileSync('php', ['-r', code], {
    cwd: process.cwd(),
    encoding: 'utf8',
  }));
}

function songSetupDbSnapshot(songId, paletteTitle) {
  const code = `
    require "app/src/bootstrap.php";
    require "app/src/Repository.php";
    Repository::ensureSongTables();
    $songId = ${Number(songId)};
    $paletteTitle = ${JSON.stringify(paletteTitle)};
    $song = row("SELECT status, song_type, motif_notes FROM songs WHERE id = ?", [$songId]);
    $palette = row("SELECT title, palette_text, is_active FROM song_rhyme_palettes WHERE title = ? ORDER BY id DESC LIMIT 1", [$paletteTitle]);
    echo json_encode(["song" => $song, "palette" => $palette], JSON_UNESCAPED_SLASHES);
  `;
  return JSON.parse(execFileSync('php', ['-r', code], {
    cwd: process.cwd(),
    encoding: 'utf8',
  }));
}

function prepareSongDeleteFixtures(songId, stamp) {
  const code = `
    require "app/src/bootstrap.php";
    require "app/src/Repository.php";
    Repository::ensureExchangeTables();
    Repository::ensureSongTables();
    $songId = ${Number(songId)};
    $stamp = ${Number(stamp)};
    $scene = row("SELECT id FROM scenes ORDER BY id ASC LIMIT 1");
    if ($scene) {
      Repository::assignSongToScene($songId, (int)$scene["id"], ["placement_note" => "delete coverage"], "playwright");
    }
    Repository::saveSongPlan($songId, ["plan_title" => "Delete coverage plan", "song_moment" => "Delete coverage"], "playwright");
    Repository::saveSongRecipe($songId, ["label" => "Delete coverage recipe", "tailored_notes" => "Delete coverage"], "playwright");
    Repository::saveSongAudioFile($songId, [
      "storage_path" => "uploads/song-audio/delete-coverage-" . $stamp . ".mp3",
      "original_filename" => "delete-coverage.mp3",
      "mime_type" => "audio/mpeg",
      "file_size_bytes" => 10,
      "label" => "Delete coverage audio",
    ], "playwright");
    $line = row("SELECT line_key FROM song_lines WHERE song_id = ? AND row_type = 'lyric' ORDER BY id ASC LIMIT 1", [$songId]);
    if ($line) {
      Repository::saveSongLineAlternate($songId, (string)$line["line_key"], ["alternate_text" => "Delete coverage alternate"], "playwright");
    }
    Repository::saveSong([
      "title" => "PW Reprise Ref " . $stamp,
      "slug" => "pw-reprise-ref-" . $stamp,
      "status" => "active",
      "reprise_of_song_id" => $songId,
    ], "playwright");
  `;
  execFileSync('php', ['-r', code], {
    cwd: process.cwd(),
    encoding: 'utf8',
  });
}

function songDeleteDbSnapshot(songId) {
  const code = `
    require "app/src/bootstrap.php";
    require "app/src/Repository.php";
    Repository::ensureSongTables();
    $songId = ${Number(songId)};
    $tables = ["songs", "song_scene_blocks", "song_plans", "song_versions", "song_lines", "song_line_keys", "song_line_alternates", "song_recipes", "song_audio_files"];
    $counts = [];
    foreach ($tables as $table) {
      $column = $table === "songs" ? "id" : "song_id";
      $counts[$table] = (int)(row("SELECT COUNT(*) AS count_rows FROM " . $table . " WHERE " . $column . " = ?", [$songId])["count_rows"] ?? 0);
    }
    $counts["reprise_links"] = (int)(row("SELECT COUNT(*) AS count_rows FROM songs WHERE reprise_of_song_id = ?", [$songId])["count_rows"] ?? 0);
    $counts["delete_revisions"] = (int)(row("SELECT COUNT(*) AS count_rows FROM record_revisions WHERE entity_table = 'songs' AND entity_id = ? AND action = 'delete'", [$songId])["count_rows"] ?? 0);
    echo json_encode($counts, JSON_UNESCAPED_SLASHES);
  `;
  return JSON.parse(execFileSync('php', ['-r', code], {
    cwd: process.cwd(),
    encoding: 'utf8',
  }));
}

const sampleLyrics = `[Verse 1]
[VICTOR]
There was magic in the air and all I did was stop and stare
The very first time I laid eyes on you

[Chorus]
[ENSAMBLE]
Yes you had me from the start

[Verse 2]
[FULL ORCHESTRA WITH LEAD GUITAR SOLO]
[VICTOR]
There was magic in your eyes when I took you by surprise`;

test('quick lyric editor previews before saving and persists parsed song lines', async ({ page }) => {
  await login(page);

  const stamp = Date.now();
  await page.goto('/sister-site/song_setup.php');
  await page.locator('input[name="title"]').fill(`PW Quick Lyrics ${stamp}`);
  await page.locator('select[name="status"]').selectOption('active');
  await page.locator('select[name="song_type"]').selectOption('I Want');
  await page.getByRole('button', { name: 'Save song setup' }).click();
  await expect(page).toHaveURL(/song_setup\.php\?song_id=\d+/);
  const songId = Number(new URL(page.url()).searchParams.get('song_id'));
  expect(songId).toBeGreaterThan(0);

  await page.locator('input[name="rhyme_palette_title"]').fill(`PW Palette ${stamp}`);
  await page.locator('textarea[name="rhyme_palette"]').fill('ten / again / hand / command');
  await page.getByRole('button', { name: 'Save palette' }).click();
  await expect(page.locator('.alert.success')).toContainText('Rhyme palette saved.');
  await expect(page.locator('[data-rhyme-palette-select]')).toContainText(`PW Palette ${stamp}`);
  await page.locator('[data-rhyme-palette-select]').selectOption({ label: `PW Palette ${stamp}` });
  await expect(page.locator('textarea[name="rhyme_palette"]')).toHaveValue('ten / again / hand / command');
  await page.getByRole('button', { name: 'Save song setup' }).click();
  await expect(page.locator('.alert.success')).toContainText('Song setup saved.');
  const setupSave = songSetupDbSnapshot(songId, `PW Palette ${stamp}`);
  expect(setupSave.song.status).toBe('active');
  expect(setupSave.song.song_type).toBe('I Want');
  expect(setupSave.song.motif_notes).toBe('ten / again / hand / command');
  expect(setupSave.palette.palette_text).toBe('ten / again / hand / command');
  expect(Number(setupSave.palette.is_active)).toBe(1);

  await page.goto(`/sister-site/songs.php?song_id=${songId}`);
  await expect(page.getByRole('link', { name: 'Quick edit' })).toBeVisible();
  await expect(page.locator('[data-rhyme-palette-editor]')).toHaveCount(0);
  await page.getByRole('link', { name: 'Quick edit' }).click();
  await expect(page).toHaveURL(new RegExp(`song-quick-edit\\.php\\?song_id=${songId}`));
  await expect(page.locator('[data-song-quick-textarea]')).toBeVisible();
  await expect(page.locator('select[name="version_label"]')).toBeVisible();
  await expect(page.getByRole('button', { name: 'Save new current version' })).toHaveCount(0);
  await expectPreviewBelowEditor(page);

  await page.locator('#sister-sidebar-toggle').click();
  await expect(page.locator('#sister-site-sidebar')).toHaveAttribute('aria-hidden', 'false');
  await page.keyboard.press('Escape');

  await page.locator('[data-song-quick-textarea]').fill(sampleLyrics);
  await page.getByRole('button', { name: 'Preview' }).click();
  await expect(page.locator('[data-song-quick-preview]')).toBeVisible();
  await expect(page.locator('[data-song-quick-preview]')).toContainText('[Verse 1]');
  await expect(page.locator('[data-song-quick-preview]')).toContainText('[VICTOR]');
  await expect(page.locator('[data-song-quick-preview]')).toContainText('[FULL ORCHESTRA WITH LEAD GUITAR SOLO]');
  await expect(page.getByRole('button', { name: 'Save new current version' })).toBeVisible();
  await expectPreviewBelowEditor(page);
  await page.locator('select[name="version_label"]').selectOption('Quick lyric edit');

  await page.getByRole('button', { name: 'Save new current version' }).click();
  await expect(page.locator('.notice.success')).toContainText('Quick lyric version saved.');

  const firstSave = songDbSnapshot(songId);
  expect(firstSave.version_count).toBe(1);
  expect(firstSave.lines.map((line) => line.row_type)).toEqual(['marker', 'lyric', 'lyric', 'marker', 'lyric', 'marker', 'note', 'lyric']);
  expect(firstSave.lines[1].singer).toBe('VICTOR');
  expect(firstSave.lines[4].singer).toBe('ENSAMBLE');
  expect(firstSave.lines[6].marker_text).toBe('[FULL ORCHESTRA WITH LEAD GUITAR SOLO]');

  await page.reload();
  await expect(page.locator('[data-song-quick-textarea]')).toHaveValue(/There was magic in the air/);
  await expect(page.locator('[data-song-quick-textarea]')).toHaveValue(/\[FULL ORCHESTRA WITH LEAD GUITAR SOLO\]/);

  await page.locator('[data-song-quick-textarea]').fill(sampleLyrics.replace('The very first time I laid eyes on you\n', ''));
  await page.getByRole('button', { name: 'Preview' }).click();
  await expectPreviewBelowEditor(page);
  await page.getByRole('button', { name: 'Save new current version' }).click();
  await expect(page.locator('.notice.success')).toContainText('Quick lyric version saved.');

  const secondSave = songDbSnapshot(songId);
  expect(secondSave.version_count).toBe(2);
  expect(secondSave.lines.some((line) => line.lyric_text === 'The very first time I laid eyes on you')).toBe(false);
  expect(secondSave.lines.map((line) => line.row_type)).toEqual(['marker', 'lyric', 'marker', 'lyric', 'marker', 'note', 'lyric']);

  await page.goto(`/sister-site/songs.php?song_id=${songId}`);
  await expect(page.locator('[data-song-lines] input[value="[FULL ORCHESTRA WITH LEAD GUITAR SOLO]"]')).toBeVisible();
  await expect(page.locator('[data-song-lines] input[value="There was magic in your eyes when I took you by surprise"]')).toBeVisible();

  prepareSongDeleteFixtures(songId, stamp);
  const beforeDelete = songDeleteDbSnapshot(songId);
  expect(beforeDelete.songs).toBe(1);
  expect(beforeDelete.song_versions).toBeGreaterThan(0);
  expect(beforeDelete.song_lines).toBeGreaterThan(0);
  expect(beforeDelete.song_line_keys).toBeGreaterThan(0);
  expect(beforeDelete.song_line_alternates).toBeGreaterThan(0);
  expect(beforeDelete.song_plans).toBeGreaterThan(0);
  expect(beforeDelete.song_recipes).toBeGreaterThan(0);
  expect(beforeDelete.song_audio_files).toBeGreaterThan(0);
  expect(beforeDelete.reprise_links).toBeGreaterThan(0);

  const dialogs = [];
  page.on('dialog', async (dialog) => {
    dialogs.push(dialog.message());
    await dialog.accept();
  });
  await page.goto(`/sister-site/song_setup.php?song_id=${songId}`);
  await page.getByText('Danger zone').click();
  await page.locator('[data-delete-song-form]').getByRole('button', { name: 'Delete song' }).click();
  await expect(page).toHaveURL(/song_setup\.php\?status=song_deleted$/);
  await expect(page.locator('.alert.success')).toContainText('Song deleted and removed from song placements.');
  expect(dialogs).toHaveLength(2);
  expect(dialogs[0]).toContain('Delete "PW Quick Lyrics');
  expect(dialogs[1]).toContain('Final confirmation');

  const afterDelete = songDeleteDbSnapshot(songId);
  expect(afterDelete).toMatchObject({
    songs: 0,
    song_scene_blocks: 0,
    song_plans: 0,
    song_versions: 0,
    song_lines: 0,
    song_line_keys: 0,
    song_line_alternates: 0,
    song_recipes: 0,
    song_audio_files: 0,
    reprise_links: 0,
  });
  expect(afterDelete.delete_revisions).toBeGreaterThan(0);
});

async function expectPreviewBelowEditor(page) {
  const positions = await page.evaluate(() => {
    const editor = document.querySelector('.song-quick-editor-card');
    const preview = document.querySelector('.song-quick-preview-card');
    if (!editor || !preview) return null;
    const editorRect = editor.getBoundingClientRect();
    const previewRect = preview.getBoundingClientRect();
    return {
      editorBottom: editorRect.bottom,
      previewTop: previewRect.top,
      previewLeft: previewRect.left,
      editorLeft: editorRect.left,
    };
  });

  expect(positions).not.toBeNull();
  expect(positions.previewTop).toBeGreaterThanOrEqual(positions.editorBottom - 1);
  expect(Math.abs(positions.previewLeft - positions.editorLeft)).toBeLessThanOrEqual(2);
}
