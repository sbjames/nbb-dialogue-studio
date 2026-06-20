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

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();

        $songId = Repository::saveSong([
            'id' => $songId ?: null,
            'title' => trim((string) ($_POST['title'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'status' => trim((string) ($_POST['status'] ?? 'draft')),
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

        sister_song_redirect($songId, $sceneId, 'setup_saved');
    }
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}

$song = null;
try {
    $song = $songId > 0 ? Repository::findSongBySlugTitleOrId((string) $songId) : null;
} catch (Throwable $exception) {
    $error = trim($error . ' ' . $exception->getMessage());
}

function song_setup_value(?array $song, string $key, string $fallback = ''): string
{
    return h((string) ($song[$key] ?? $fallback));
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
      <?php if ($error !== ''): ?><div class="alert danger"><?= h($error) ?></div><?php endif; ?>
      <form method="post" class="stacked-form">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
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
            <input name="status" value="<?= song_setup_value($song, 'status', 'draft') ?>">
          </label>
          <label class="field">Song type
            <input name="song_type" value="<?= song_setup_value($song, 'song_type') ?>" placeholder="I Want, reprise, charm song">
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
          <label class="field">Rhyme palette
            <textarea name="rhyme_palette" rows="3"><?= song_setup_value($song, 'motif_notes', (string) ($song['rhyme_palette'] ?? '')) ?></textarea>
          </label>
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
    </section>
  </main>
<?php sister_site_page_end(); ?>
