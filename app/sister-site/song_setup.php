<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/song-actions.php';

sister_site_require_admin();
Repository::ensureSongTables();
Repository::ensureExchangeTables();

$sceneId = (int) ($_GET['scene_id'] ?? $_POST['scene_id'] ?? 0);
$songId = (int) ($_GET['song_id'] ?? $_POST['song_id'] ?? 0);
$error = '';

function song_setup_redirect(int $songId = 0, int $sceneId = 0, string $status = 'setup_saved'): void
{
    $query = [];
    if ($songId > 0) {
        $query['song_id'] = $songId;
    }
    if ($sceneId > 0) {
        $query['scene_id'] = $sceneId;
    }
    if ($status !== '') {
        $query['status'] = $status;
    }

    header('Location: song_setup.php' . ($query ? '?' . http_build_query($query) : ''));
    exit;
}

function song_setup_status_options(): array
{
    return [
        'active' => 'Active',
        'experimental' => 'Experimental',
        'locked' => 'Locked',
        'deprecated' => 'Deprecated',
        'archived' => 'Archived',
    ];
}

function song_setup_type_options(): array
{
    return [
        'I Want' => 'I Want',
        'Reprise' => 'Reprise',
        'Charm song' => 'Charm song',
        'Argument duet' => 'Argument duet',
        'Comic patter' => 'Comic patter',
        'Ensemble anthem' => 'Ensemble anthem',
        'Villain song' => 'Villain song',
        'Finale' => 'Finale',
    ];
}

function song_setup_option_selected(string $value, string $current): string
{
    return $value === $current ? ' selected' : '';
}

function song_setup_matching_palette_id(string $paletteText, array $palettes): int
{
    $needle = trim($paletteText);
    if ($needle === '') {
        return 0;
    }

    foreach ($palettes as $palette) {
        if (trim((string) ($palette['palette_text'] ?? '')) === $needle) {
            return (int) ($palette['id'] ?? 0);
        }
    }

    return 0;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();

        $action = (string) ($_POST['action'] ?? 'save_sister_song');
        $paletteSubmit = (string) ($_POST['palette_submit'] ?? '');
        if ($paletteSubmit === 'save') {
            $action = 'save_sister_rhyme_palette';
        } elseif ($paletteSubmit === 'delete') {
            $action = 'delete_sister_rhyme_palette';
        }

        if ($action === 'save_sister_rhyme_palette') {
            Repository::saveSongRhymePalette([
                'id' => (int) ($_POST['rhyme_palette_id'] ?? 0),
                'title' => trim((string) ($_POST['rhyme_palette_title'] ?? '')),
                'palette_text' => trim((string) ($_POST['rhyme_palette'] ?? '')),
                'category' => 'songwriting',
                'sort_order' => 100,
                'is_active' => 1,
            ], 'web-ui');
            song_setup_redirect($songId, $sceneId, 'palette_saved');
        }

        if ($action === 'delete_sister_rhyme_palette') {
            Repository::deleteSongRhymePalette((int) ($_POST['rhyme_palette_id'] ?? 0), 'web-ui');
            song_setup_redirect($songId, $sceneId, 'palette_deleted');
        }

        if ($action === 'delete_sister_song') {
            Repository::deleteSongFully($songId, 'web-ui');
            song_setup_redirect(0, 0, 'song_deleted');
        }

        if ($action === 'save_sister_song') {
            $songId = Repository::saveSong([
                'id' => $songId ?: null,
                'title' => trim((string) ($_POST['title'] ?? '')),
                'slug' => trim((string) ($_POST['slug'] ?? '')),
                'status' => trim((string) ($_POST['status'] ?? 'active')),
                'song_type' => trim((string) ($_POST['song_type'] ?? '')),
                'dramatic_function' => trim((string) ($_POST['dramatic_function'] ?? '')),
                'central_want' => trim((string) ($_POST['central_want'] ?? '')),
                'obstacle' => trim((string) ($_POST['obstacle'] ?? '')),
                'turning_point' => trim((string) ($_POST['turning_point'] ?? '')),
                'hook' => trim((string) ($_POST['hook_phrase'] ?? '')),
                'hook_phrase' => trim((string) ($_POST['hook_phrase'] ?? '')),
                'style_notes' => trim((string) ($_POST['musical_style'] ?? '')),
                'musical_style' => trim((string) ($_POST['musical_style'] ?? '')),
                'tempo' => trim((string) ($_POST['tempo_feel'] ?? '')),
                'tempo_feel' => trim((string) ($_POST['tempo_feel'] ?? '')),
                'motif_notes' => trim((string) ($_POST['rhyme_palette'] ?? '')),
                'rhyme_palette' => trim((string) ($_POST['rhyme_palette'] ?? '')),
                'chord_notes' => trim((string) ($_POST['chord_language'] ?? '')),
                'chord_language' => trim((string) ($_POST['chord_language'] ?? '')),
                'per_song_instructions' => trim((string) ($_POST['per_song_instructions'] ?? '')),
                'notes' => trim((string) ($_POST['notes'] ?? '')),
            ], 'web-ui');

            if ($sceneId > 0 && isset($_POST['assign_to_scene'])) {
                Repository::assignSongToScene($songId, $sceneId, [
                    'placement_note' => trim((string) ($_POST['placement_note'] ?? '')),
                    'after_exchange_id' => (int) ($_POST['after_exchange_id'] ?? 0),
                ], 'web-ui');
            }

            song_setup_redirect($songId, $sceneId, 'setup_saved');
        }
    }
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}

$song = null;
$rhymePalettes = [];
try {
    $song = $songId > 0 ? Repository::findSongBySlugTitleOrId((string) $songId) : null;
    $rhymePalettes = Repository::getSongRhymePalettes();
} catch (Throwable $exception) {
    $error = trim($error . ' ' . $exception->getMessage());
}

function song_setup_value(?array $song, string $key, string $fallback = ''): string
{
    return h((string) ($song[$key] ?? $fallback));
}

$statusMessage = sister_song_status((string) ($_GET['status'] ?? ''));
$currentSongStatus = (string) ($song['status'] ?? 'active');
$currentSongType = (string) ($song['song_type'] ?? '');
$currentRhymePalette = (string) ($song['motif_notes'] ?? $song['rhyme_palette'] ?? '');
$matchedRhymePaletteId = song_setup_matching_palette_id($currentRhymePalette, $rhymePalettes);
$matchedRhymePaletteTitle = '';
foreach ($rhymePalettes as $palette) {
    if ((int) ($palette['id'] ?? 0) === $matchedRhymePaletteId) {
        $matchedRhymePaletteTitle = (string) ($palette['title'] ?? '');
        break;
    }
}

sister_site_page_start($song ? 'Song Setup' : 'Create Song', 'song-setup');
?>
  <main class="main">
    <section class="panel">
      <div class="section-header">
        <div>
          <p class="eyebrow">Song setup</p>
          <h1><?= $song ? h((string) ($song['title'] ?? 'Song setup')) : 'Create song' ?></h1>
        </div>
        <div class="toolbar">
          <a class="btn" href="songs.php<?= $songId > 0 ? '?song_id=' . $songId . ($sceneId > 0 ? '&scene_id=' . $sceneId : '') : ($sceneId > 0 ? '?scene_id=' . $sceneId : '') ?>">Back to songs</a>
        </div>
      </div>
      <?php if ($statusMessage !== ''): ?><div class="alert success"><?= h($statusMessage) ?></div><?php endif; ?>
      <?php if ($error !== ''): ?><div class="alert danger"><?= h($error) ?></div><?php endif; ?>
      <form method="post" class="stacked-form">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_sister_song">
        <input type="hidden" name="song_id" value="<?= (int) $songId ?>">
        <input type="hidden" name="scene_id" value="<?= (int) $sceneId ?>">
        <div class="form-grid two">
          <label class="field">Title
            <input name="title" required value="<?= song_setup_value($song, 'title') ?>" placeholder="A Want in the Dark">
          </label>
          <label class="field">Slug
            <input name="slug" value="<?= song_setup_value($song, 'slug') ?>" placeholder="auto if blank">
          </label>
          <label class="field">Status
            <select name="status">
              <?php foreach (song_setup_status_options() as $value => $label): ?>
                <option value="<?= h((string) $value) ?>"<?= song_setup_option_selected((string) $value, $currentSongStatus) ?>><?= h((string) $label) ?></option>
              <?php endforeach; ?>
              <?php if ($currentSongStatus !== '' && !array_key_exists($currentSongStatus, song_setup_status_options())): ?>
                <option value="<?= h($currentSongStatus) ?>" selected><?= h($currentSongStatus) ?></option>
              <?php endif; ?>
            </select>
          </label>
          <label class="field">Song type
            <select name="song_type">
              <option value="">Choose type</option>
              <?php foreach (song_setup_type_options() as $value => $label): ?>
                <option value="<?= h((string) $value) ?>"<?= song_setup_option_selected((string) $value, $currentSongType) ?>><?= h((string) $label) ?></option>
              <?php endforeach; ?>
              <?php if ($currentSongType !== '' && !array_key_exists($currentSongType, song_setup_type_options())): ?>
                <option value="<?= h($currentSongType) ?>" selected><?= h($currentSongType) ?></option>
              <?php endif; ?>
            </select>
          </label>
          <label class="field">Hook phrase
            <input name="hook_phrase" value="<?= song_setup_value($song, 'hook', (string) ($song['hook_phrase'] ?? '')) ?>">
          </label>
          <label class="field">Tempo feel
            <input name="tempo_feel" value="<?= song_setup_value($song, 'tempo', (string) ($song['tempo_feel'] ?? '')) ?>">
          </label>
          <label class="field">Central want
            <textarea name="central_want" rows="3"><?= song_setup_value($song, 'central_want') ?></textarea>
          </label>
          <label class="field">Obstacle
            <textarea name="obstacle" rows="3"><?= song_setup_value($song, 'obstacle') ?></textarea>
          </label>
          <label class="field">Turning point
            <textarea name="turning_point" rows="3"><?= song_setup_value($song, 'turning_point') ?></textarea>
          </label>
          <label class="field">Dramatic function
            <textarea name="dramatic_function" rows="3"><?= song_setup_value($song, 'dramatic_function') ?></textarea>
          </label>
          <label class="field">Musical style
            <textarea name="musical_style" rows="3"><?= song_setup_value($song, 'style_notes', (string) ($song['musical_style'] ?? '')) ?></textarea>
          </label>
          <div class="rhyme-palette-editor" data-rhyme-palette-editor>
            <input type="hidden" name="rhyme_palette_id" value="<?= (int) $matchedRhymePaletteId ?>" data-rhyme-palette-id>
            <label class="field">Rhyme palette
              <select data-rhyme-palette-select>
                <option value="">Custom palette</option>
                <?php foreach ($rhymePalettes as $palette): ?>
                  <?php $paletteId = (int) ($palette['id'] ?? 0); ?>
                  <option value="<?= $paletteId ?>"
                    data-palette-title="<?= h((string) ($palette['title'] ?? '')) ?>"
                    data-palette-text="<?= h((string) ($palette['palette_text'] ?? '')) ?>"
                    <?= $paletteId === $matchedRhymePaletteId ? ' selected' : '' ?>>
                    <?= h((string) ($palette['title'] ?? 'Untitled palette')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="field">Palette name
              <input name="rhyme_palette_title" value="<?= h($matchedRhymePaletteTitle) ?>" placeholder="Name this palette" data-rhyme-palette-title>
            </label>
            <label class="field rhyme-palette-text">Palette text
              <textarea name="rhyme_palette" rows="6" data-rhyme-palette-text><?= h($currentRhymePalette) ?></textarea>
            </label>
            <div class="rhyme-palette-actions">
              <button class="btn ghost" type="button" data-new-rhyme-palette>New palette</button>
              <button class="btn secondary" type="submit" name="palette_submit" value="save">Save palette</button>
              <button class="btn danger" type="submit" name="palette_submit" value="delete" data-delete-rhyme-palette>Delete palette</button>
            </div>
          </div>
          <label class="field">Chord language
            <textarea name="chord_language" rows="3"><?= song_setup_value($song, 'chord_notes', (string) ($song['chord_language'] ?? '')) ?></textarea>
          </label>
          <label class="field">Per-song GPT writing instructions
            <textarea name="per_song_instructions" rows="3"><?= song_setup_value($song, 'per_song_instructions') ?></textarea>
          </label>
        </div>
        <label class="field">Song notes
          <textarea name="notes" rows="4"><?= song_setup_value($song, 'notes') ?></textarea>
        </label>
        <?php if ($sceneId > 0): ?>
          <details class="song-inline-controls">
            <summary>Scene placement</summary>
            <label class="checkbox-label">
              <input type="checkbox" name="assign_to_scene" value="1">
              Assign to scene <?= (int) $sceneId ?>
            </label>
            <div class="form-grid two">
              <label class="field">After exchange ID
                <input type="number" name="after_exchange_id" min="0" placeholder="Optional">
              </label>
              <label class="field">Placement note
                <input name="placement_note" placeholder="After VICTOR refuses, before blackout">
              </label>
            </div>
          </details>
        <?php endif; ?>
        <div class="toolbar">
          <button class="btn primary" type="submit">Save song setup</button>
        </div>
      </form>
      <?php if ($song): ?>
        <details class="song-inline-controls">
          <summary>Danger zone</summary>
          <form method="post" class="stacked-form" data-delete-song-form data-delete-song-title="<?= h((string) ($song['title'] ?? 'this song')) ?>">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_sister_song">
            <input type="hidden" name="song_id" value="<?= (int) $songId ?>">
            <input type="hidden" name="scene_id" value="<?= (int) $sceneId ?>">
            <p class="muted">Deletes this song, lyric versions, lyric lines, line keys, alternates, recipes, plans, audio metadata, scene song placements, and reprise links to this song.</p>
            <button class="btn danger" type="submit">Delete song</button>
          </form>
        </details>
      <?php endif; ?>
    </section>
  </main>
<?php sister_site_page_end(); ?>
