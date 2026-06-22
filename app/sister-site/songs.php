<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/song-actions.php';

sister_site_require_admin();
Repository::ensureExchangeTables();
Repository::ensureSongTables();

function sister_song_h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function sister_song_selected(array $row, int $selectedId): string
{
    return (int) ($row['id'] ?? 0) === $selectedId ? ' aria-current="page"' : '';
}

function sister_song_label_token(string $value): string
{
    $trimmed = trim($value);
    $unbracketed = preg_match('/^\[([^\]]+)\]$/', $trimmed, $matches) === 1 ? $matches[1] : $trimmed;
    return preg_replace('/[^A-Z0-9]+/', '', strtoupper($unbracketed)) ?? '';
}

function sister_song_bracket_marker_token(array $line): string
{
    $marker = trim((string) ($line['marker_text'] ?? ''));
    if (preg_match('/^\[([^\]]+)\]$/', $marker, $matches) !== 1) {
        return '';
    }

    return sister_song_label_token((string) $matches[1]);
}

function sister_song_singer_token(array $line): string
{
    return sister_song_label_token((string) ($line['singer'] ?? ''));
}

function sister_song_bracket_label(string $value): string
{
    $trimmed = trim($value);
    if (preg_match('/^\[([^\]]+)\]$/', $trimmed, $matches) === 1) {
        $trimmed = trim((string) $matches[1]);
    }

    return $trimmed !== '' ? '[' . strtoupper($trimmed) . ']' : '';
}

function sister_song_option_selected(string $value, string $current): string
{
    return $value === $current ? ' selected' : '';
}

function sister_song_version_label_options(array $versions, array $currentVersion): array
{
    $labels = [];
    $currentLabel = trim((string) ($currentVersion['label'] ?? 'Web UI draft'));
    if ($currentLabel === '') {
        $currentLabel = 'Web UI draft';
    }
    $labels[] = $currentLabel;
    foreach ($versions as $version) {
        $label = trim((string) ($version['version_label'] ?? $version['label'] ?? ''));
        if ($label !== '' && !in_array($label, $labels, true)) {
            $labels[] = $label;
        }
    }
    return $labels;
}

function sister_song_is_redundant_singer_marker(array $lines, int $index): bool
{
    $line = $lines[$index] ?? [];
    if (!is_array($line)) {
        return false;
    }

    $markerToken = sister_song_bracket_marker_token($line);
    if ($markerToken === '') {
        return false;
    }

    for ($nextIndex = $index + 1, $count = count($lines); $nextIndex < $count; $nextIndex++) {
        $nextLine = $lines[$nextIndex] ?? [];
        if (!is_array($nextLine)) {
            continue;
        }

        $nextSinger = sister_song_singer_token($nextLine);
        if ($nextSinger !== '') {
            return $markerToken === $nextSinger;
        }

        $nextBody = trim((string) ($nextLine['lyric_text'] ?? $nextLine['body'] ?? ''));
        $nextMarker = trim((string) ($nextLine['marker_text'] ?? ''));
        if ($nextBody !== '' || $nextMarker !== '') {
            return false;
        }
    }

    return false;
}

$error = '';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();

        $action = (string) ($_POST['action'] ?? '');
        $songId = (int) ($_POST['song_id'] ?? 0);
        $sceneId = (int) ($_POST['scene_id'] ?? 0);
        if ($action === 'save_sister_song_plan' && $songId > 0) {
            Repository::saveSongPlan($songId, [
                'title' => trim((string) ($_POST['plan_title'] ?? 'Working song plan')),
                'plan_title' => trim((string) ($_POST['plan_title'] ?? 'Working song plan')),
                'brainstorm_notes' => trim((string) ($_POST['brainstorm_notes'] ?? '')),
                'song_moment' => trim((string) ($_POST['song_moment'] ?? '')),
                'section_map' => trim((string) ($_POST['section_map'] ?? '')),
                'structure' => trim((string) ($_POST['section_map'] ?? '')),
                'rhyme_plan' => trim((string) ($_POST['rhyme_plan'] ?? '')),
                'rhyme_strategy' => trim((string) ($_POST['rhyme_plan'] ?? '')),
                'motif_plan' => trim((string) ($_POST['motif_plan'] ?? '')),
                'character_turn' => trim((string) ($_POST['character_turn'] ?? '')),
                'approval_status' => trim((string) ($_POST['approval_status'] ?? 'draft')),
            ], 'web-ui');
            sister_song_redirect($songId, $sceneId, 'plan');
        }

        if ($action === 'save_sister_song_lyrics' && $songId > 0) {
            $lines = [];
            $postedLines = is_array($_POST['lines'] ?? null) ? $_POST['lines'] : [];
            foreach ($postedLines as $index => $line) {
                if (!is_array($line)) {
                    continue;
                }
                $body = trim((string) ($line['body'] ?? $line['lyric_text'] ?? ''));
                $markerText = trim((string) ($line['marker_text'] ?? ''));
                $singer = trim((string) ($line['singer'] ?? ''));
                $rowType = trim((string) ($line['row_type'] ?? 'lyric')) ?: 'lyric';
                if ($body === '' && $markerText === '' && $singer === '') {
                    continue;
                }
                $lines[] = [
                    'line_key' => trim((string) ($line['line_key'] ?? '')),
                    'row_type' => $rowType,
                    'section_label' => trim((string) ($line['section_label'] ?? '')),
                    'singer' => $singer,
                    'chord_text' => trim((string) ($line['chord_text'] ?? '')),
                    'lyric_text' => $body,
                    'marker_text' => $markerText,
                    'sort_order' => $index + 1,
                    'locked' => isset($line['locked']) ? 1 : 0,
                    'alternate_texts' => trim((string) ($line['alternate_texts'] ?? '')),
                ];
                if (trim((string) ($line['alternate_texts'] ?? '')) !== '') {
                    $lines[array_key_last($lines)]['alternate_original_body'] = $body;
                    $lines[array_key_last($lines)]['alternates'] = array_map(
                        static fn(string $text): array => ['alternate_text' => trim($text), 'label' => 'Alternate'],
                        array_values(array_filter(preg_split('/\r?\n/', trim((string) $line['alternate_texts'])) ?: [], static fn(string $text): bool => trim($text) !== ''))
                    );
                }
            }
            $lyricsInput = $lines ?: trim((string) ($_POST['lyrics_text'] ?? ''));
            Repository::saveSongLyrics(
                $songId,
                $lyricsInput,
                trim((string) ($_POST['version_label'] ?? 'Web UI draft')),
                'web-ui',
                $sceneId > 0 ? $sceneId : null,
                trim((string) ($_POST['version_notes'] ?? '')) ?: null,
                true,
                'Saved from sister-site song editor'
            );
            sister_song_redirect($songId, $sceneId, 'lyrics');
        }

        if ($action === 'save_sister_song_alternate' && $songId > 0) {
            Repository::saveSongLineAlternate($songId, trim((string) ($_POST['line_key'] ?? '')), [
                'lyric_text' => trim((string) ($_POST['alternate_text'] ?? '')),
                'alternate_text' => trim((string) ($_POST['alternate_text'] ?? '')),
                'chord_text' => trim((string) ($_POST['alternate_chord_text'] ?? '')),
                'alternate_chord_text' => trim((string) ($_POST['alternate_chord_text'] ?? '')),
                'label' => trim((string) ($_POST['alternate_label'] ?? 'Alternate')),
                'notes' => trim((string) ($_POST['alternate_notes'] ?? '')),
            ], 'web-ui');
            sister_song_redirect($songId, $sceneId, 'alternate');
        }

        if ($action === 'save_sister_song_line_lock' && $songId > 0) {
            Repository::setSongLineLockByKey($songId, trim((string) ($_POST['line_key'] ?? '')), isset($_POST['locked']), 'web-ui');
            sister_song_redirect($songId, $sceneId, 'locked');
        }

        if ($action === 'set_sister_song_version_current' && $songId > 0) {
            Repository::setCurrentSongVersion($songId, (int) ($_POST['version_id'] ?? 0), 'web-ui');
            sister_song_redirect($songId, $sceneId, 'version');
        }

        if ($action === 'assign_sister_song_scene' && $songId > 0 && $sceneId > 0) {
            Repository::assignSongToScene($songId, $sceneId, [
                'placement_note' => trim((string) ($_POST['placement_note'] ?? '')),
                'after_exchange_id' => (int) ($_POST['after_exchange_id'] ?? 0),
            ], 'web-ui');
            sister_song_redirect($songId, $sceneId, 'assigned');
        }

        if ($action === 'move_sister_song_block') {
            Repository::moveSongBlock((int) ($_POST['song_scene_block_id'] ?? 0), (string) ($_POST['direction'] ?? 'down'), 'web-ui');
            sister_song_redirect($songId, $sceneId, 'moved');
        }

        if ($action === 'upload_sister_song_audio' && $songId > 0) {
            sister_song_upload_files($songId, $_FILES['audio_files'] ?? [], $_POST);
            sister_song_redirect($songId, $sceneId, 'audio_uploaded');
        }

        if ($action === 'update_sister_song_audio' && $songId > 0) {
            Repository::updateSongAudioFile((int) ($_POST['audio_file_id'] ?? 0), [
                'label' => trim((string) ($_POST['audio_label'] ?? '')),
                'notes' => trim((string) ($_POST['audio_notes'] ?? '')),
                'intended_use' => trim((string) ($_POST['audio_intended_use'] ?? '')),
                'sort_order' => (int) ($_POST['audio_sort_order'] ?? 0),
                'is_active' => isset($_POST['audio_is_active']) ? 1 : 0,
            ], 'web-ui');
            sister_song_redirect($songId, $sceneId, 'audio_updated');
        }

        if ($action === 'archive_sister_song_audio' && $songId > 0) {
            Repository::archiveSongAudioFile((int) ($_POST['audio_file_id'] ?? 0), 'web-ui');
            sister_song_redirect($songId, $sceneId, 'audio_archived');
        }
    }
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}

$songs = [];
$selectedSongId = (int) ($_GET['song_id'] ?? 0);
$sceneId = (int) ($_GET['scene_id'] ?? 0);
$selectedSong = null;
$packet = null;
try {
    $songs = Repository::getAllSongs();
    $selectedSong = $selectedSongId > 0 ? Repository::findSongBySlugTitleOrId((string) $selectedSongId) : ($songs[0] ?? null);
    $packet = $selectedSong ? Repository::buildSongPacket((int) $selectedSong['id'], 'normal', $sceneId > 0 ? $sceneId : null) : null;
} catch (Throwable $exception) {
    $error = trim($error . ' ' . $exception->getMessage());
}
$currentVersion = is_array($packet) ? ($packet['current_version'] ?? []) : [];
$lines = is_array($currentVersion) ? ($currentVersion['lines'] ?? []) : [];
$versions = is_array($packet) ? ($packet['versions'] ?? []) : [];
$plan = is_array($packet) ? ($packet['current_plan'] ?? []) : [];
$audioFiles = is_array($packet) ? ($packet['audio_files'] ?? []) : [];
$statusMessage = sister_song_status((string) ($_GET['status'] ?? ''));
$songStatuses = array_values(array_unique(array_filter(array_map(static fn(array $song): string => trim((string) ($song['status'] ?? '')), $songs))));
sort($songStatuses);
$currentSongStatus = (string) ($selectedSong['status'] ?? 'active');
$versionLabelOptions = sister_song_version_label_options($versions, $currentVersion);
?>
<?php sister_site_page_start('Songs', 'songs'); ?>
<main class="main sister-site-page song-workspace">
    <header class="sister-topbar">
        <div>
            <h1>Songs</h1>
        </div>
        <nav class="sister-nav sister-icon-nav" aria-label="Song workspace shortcuts">
            <button class="sister-nav-icon" type="button" data-open-song-library aria-label="Song library" title="Song library">
                <span aria-hidden="true">☰</span>
            </button>
            <a href="songs.php" aria-current="page" aria-label="Songs" title="Songs"><span aria-hidden="true">♪</span><span class="sr-only">Songs</span></a>
            <a href="song_setup.php<?= $selectedSong ? '?song_id=' . (int) $selectedSong['id'] . ($sceneId > 0 ? '&scene_id=' . $sceneId : '') : ($sceneId > 0 ? '?scene_id=' . $sceneId : '') ?>" aria-label="Song setup" title="Song setup"><span aria-hidden="true">⚙</span><span class="sr-only">Song Setup</span></a>
            <a href="song-recipes.php" aria-label="Song recipes" title="Song recipes"><span aria-hidden="true">☷</span><span class="sr-only">Song Recipes</span></a>
        </nav>
    </header>
    <section class="sister-shell song-editor-grid song-editor-single">
    <?php if ($statusMessage !== ''): ?><div class="notice success"><?= sister_song_h($statusMessage) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="notice danger"><?= sister_song_h($error) ?></div><?php endif; ?>

    <section class="song-main panel-card">
        <div class="song-title-focus">
            <div>
                <p class="eyebrow">Current song<?= $selectedSong ? ' · ' . sister_song_h($currentSongStatus) : '' ?></p>
                <h2><?= sister_song_h($selectedSong['title'] ?? 'Create or select a song') ?></h2>
            </div>
            <div class="toolbar">
                <a class="btn" href="song_setup.php<?= $selectedSong ? '?song_id=' . (int) $selectedSong['id'] . ($sceneId > 0 ? '&scene_id=' . $sceneId : '') : ($sceneId > 0 ? '?scene_id=' . $sceneId : '') ?>">Song setup</a>
            </div>
        </div>

        <?php if ($selectedSong): ?>
        <details class="song-card song-collapse song-placement-card">
            <summary class="song-collapse-summary"><span>Scene placement</span></summary>
            <form method="post" class="song-collapse-body stacked-form">
                <input type="hidden" name="csrf_token" value="<?= sister_song_h(csrf_token()) ?>">
                <input type="hidden" name="action" value="assign_sister_song_scene">
                <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
                <div class="form-grid three">
                    <label>Scene ID<input type="number" name="scene_id" min="1" value="<?= $sceneId > 0 ? $sceneId : '' ?>" placeholder="Scene id"></label>
                    <label>After exchange ID<input type="number" name="after_exchange_id" min="0" placeholder="Optional"></label>
                    <label>Placement note<input name="placement_note" placeholder="After VICTOR refuses, before blackout"></label>
                </div>
                <button class="btn secondary" type="submit">Assign song to scene</button>
            </form>
        </details>

        <details class="song-card song-collapse song-plan-card">
            <summary class="song-collapse-summary"><span>Brainstorm to song plan</span></summary>
            <form method="post" class="song-collapse-body stacked-form">
                <input type="hidden" name="csrf_token" value="<?= sister_song_h(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_sister_song_plan">
                <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
                <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
                <label>Plan title<input name="plan_title" value="<?= sister_song_h($plan['plan_title'] ?? 'Working song plan') ?>"></label>
                <label>Brainstorm notes<textarea name="brainstorm_notes" rows="4"><?= sister_song_h($plan['brainstorm_notes'] ?? '') ?></textarea></label>
                <div class="form-grid two">
                    <label>Song moment<textarea name="song_moment" rows="3"><?= sister_song_h($plan['song_moment'] ?? '') ?></textarea></label>
                    <label>Character turn<textarea name="character_turn" rows="3"><?= sister_song_h($plan['character_turn'] ?? '') ?></textarea></label>
                    <label>Section map<textarea name="section_map" rows="4" placeholder="[VERSE 1] VICTOR admits...&#10;[CHORUS] shared vow..."><?= sister_song_h($plan['section_map'] ?? '') ?></textarea></label>
                    <label>Rhyme plan<textarea name="rhyme_plan" rows="4"><?= sister_song_h($plan['rhyme_plan'] ?? '') ?></textarea></label>
                    <label>Motif plan<textarea name="motif_plan" rows="4"><?= sister_song_h($plan['motif_plan'] ?? '') ?></textarea></label>
                    <label>Approval status<input name="approval_status" value="<?= sister_song_h($plan['approval_status'] ?? 'draft') ?>"></label>
                </div>
                <button class="btn primary" type="submit">Save song plan</button>
            </form>
        </details>

        <form method="post" id="song-lyrics-form" class="song-card stacked-form song-lyrics-card" data-song-lyrics-form>
            <input type="hidden" name="csrf_token" value="<?= sister_song_h(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_sister_song_lyrics">
            <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
            <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
            <input type="hidden" name="based_on_version_id" value="<?= (int) ($currentVersion['id'] ?? 0) ?>">
            <div class="song-lines script-page song-script-page" data-song-lines>
                <?php $editableLines = $lines ?: [['row_type' => 'marker', 'marker_text' => '[VERSE 1]', 'lyric_text' => '', 'singer' => '', 'line_key' => '', 'locked' => 0], ['row_type' => 'singer', 'marker_text' => '', 'singer' => '[VICTOR]', 'lyric_text' => '', 'line_key' => '', 'locked' => 0], ['row_type' => 'lyric', 'marker_text' => '', 'singer' => '', 'lyric_text' => '', 'line_key' => '', 'locked' => 0]]; ?>
                <?php $lastDisplayedSingerToken = ''; ?>
                <?php foreach ($editableLines as $index => $line): ?>
                <?php
                    $rowType = trim((string) ($line['row_type'] ?? 'lyric')) ?: 'lyric';
                    $isRedundantSingerMarker = sister_song_is_redundant_singer_marker($editableLines, (int) $index);
                    $lineBody = trim((string) ($line['lyric_text'] ?? $line['body'] ?? ''));
                    $singerToken = sister_song_singer_token($line);
                    $singerCue = '';
                    if (!$isRedundantSingerMarker && $rowType === 'marker' && trim((string) ($line['marker_text'] ?? '')) !== '') {
                        $lastDisplayedSingerToken = '';
                    }
                    if (!$isRedundantSingerMarker && $rowType === 'lyric' && $lineBody !== '' && $singerToken !== '' && $singerToken !== $lastDisplayedSingerToken) {
                        $singerCue = sister_song_bracket_label((string) ($line['singer'] ?? ''));
                        $lastDisplayedSingerToken = $singerToken;
                    }
                    if (!$isRedundantSingerMarker && $rowType === 'singer' && $singerToken !== '' && $singerToken !== $lastDisplayedSingerToken) {
                        $singerCue = sister_song_bracket_label((string) ($line['singer'] ?? ''));
                        $lastDisplayedSingerToken = $singerToken;
                    }
                    $altTexts = '';
                    $alts = $line['alternates'] ?? [];
                    if (is_array($alts)) {
                        $altTexts = implode("\n", array_map(static fn($alt) => (string) ($alt['alternate_text'] ?? $alt['lyric_text'] ?? ''), $alts));
                    }
                ?>
                <div class="script-line song-line-row song-row-type-<?= sister_song_h($rowType) ?><?= $isRedundantSingerMarker ? ' is-redundant-singer-marker' : '' ?>" data-song-line-row data-row-type="<?= sister_song_h($rowType) ?>" data-line-key="<?= sister_song_h($line['line_key'] ?? '') ?>"<?= $isRedundantSingerMarker ? ' aria-hidden="true"' : '' ?>>
                    <input type="hidden" name="lines[<?= $index ?>][line_key]" value="<?= sister_song_h($line['line_key'] ?? '') ?>">
                    <div class="song-line-clean">
                        <label class="song-field song-field-marker" data-song-field="marker">
                            <span class="sr-only">Marker</span>
                            <input class="script-line-text" name="lines[<?= $index ?>][marker_text]" value="<?= sister_song_h($line['marker_text'] ?? '') ?>" placeholder="[VERSE 1]">
                        </label>
                        <div class="song-singer-cue" data-song-singer-cue><?= sister_song_h($singerCue) ?></div>
                        <label class="song-field song-field-body" data-song-field="body">
                            <span class="sr-only">Lyric line</span>
                            <input class="script-line-text song-line-body-input" type="text" name="lines[<?= $index ?>][body]" value="<?= sister_song_h($line['lyric_text'] ?? $line['body'] ?? '') ?>" aria-label="Lyric line">
                        </label>
                        <label class="script-lock" title="Keep this line locked">
                            <input type="checkbox" name="lines[<?= $index ?>][locked]" value="1"<?= !empty($line['locked']) ? ' checked' : '' ?>>
                            <span class="sr-only">Locked</span>
                        </label>
                    </div>
                    <details class="song-line-options">
                        <summary title="Line options" aria-label="Line options">⋯</summary>
                        <div class="song-line-meta">
                            <label>Type<select name="lines[<?= $index ?>][row_type]" data-song-line-type><option value="lyric"<?= $rowType === 'lyric' ? ' selected' : '' ?>>Lyric</option><option value="marker"<?= $rowType === 'marker' ? ' selected' : '' ?>>Marker</option><option value="singer"<?= $rowType === 'singer' ? ' selected' : '' ?>>Singer</option><option value="note"<?= $rowType === 'note' ? ' selected' : '' ?>>Note marker</option><option value="stage_direction"<?= $rowType === 'stage_direction' ? ' selected' : '' ?>>Stage direction</option></select></label>
                            <label class="song-field-singer" data-song-field="singer">Singer<input name="lines[<?= $index ?>][singer]" value="<?= sister_song_h($line['singer'] ?? '') ?>" placeholder="[CELESTE]"></label>
                            <label class="song-field-chords" data-song-field="chords">Chords<input name="lines[<?= $index ?>][chord_text]" value="<?= sister_song_h($line['chord_text'] ?? '') ?>" placeholder="C F G"></label>
                        </div>
                        <div class="song-line-control-row">
                            <button type="button" class="script-tool line-alt-tool" data-open-song-alternates title="Alternate lines" aria-label="Alternate lines">≋</button>
                            <button type="button" class="script-tool" data-add-song-line="above" title="Add line above" aria-label="Add line above">↑</button>
                            <button type="button" class="script-tool" data-add-song-line="below" title="Add line below" aria-label="Add line below">↓</button>
                            <button type="button" class="script-tool danger" data-delete-song-line title="Delete line" aria-label="Delete line">×</button>
                        </div>
                        <label class="song-alt-store">Alternates<textarea name="lines[<?= $index ?>][alternate_texts]" rows="2" data-song-alt-store><?= sister_song_h($altTexts) ?></textarea></label>
                    </details>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="song-lyric-toolbar">
                <button class="btn" type="button" data-song-lock-lines data-lock-exchange-lines>Lock all</button>
                <button class="btn" type="button" data-song-add-line>Add line</button>
                <a class="btn" href="song-quick-edit.php?song_id=<?= (int) $selectedSong['id'] ?><?= $sceneId > 0 ? '&scene_id=' . $sceneId : '' ?>">Quick edit</a>
                <button class="btn primary" type="submit">Save lyric version</button>
            </div>
            <template data-song-line-template>
                <div class="script-line song-line-row song-row-type-lyric" data-song-line-row data-row-type="lyric" data-line-key="">
                    <input type="hidden" name="lines[__INDEX__][line_key]" value="">
                    <div class="song-line-clean">
                        <label class="song-field song-field-marker" data-song-field="marker">
                            <span class="sr-only">Marker</span>
                            <input class="script-line-text" name="lines[__INDEX__][marker_text]" value="" placeholder="[VERSE 1]">
                        </label>
                        <div class="song-singer-cue" data-song-singer-cue></div>
                        <label class="song-field song-field-body" data-song-field="body">
                            <span class="sr-only">Lyric line</span>
                            <input class="script-line-text song-line-body-input" type="text" name="lines[__INDEX__][body]" value="" aria-label="Lyric line">
                        </label>
                        <label class="script-lock" title="Keep this line locked">
                            <input type="checkbox" name="lines[__INDEX__][locked]" value="1">
                            <span class="sr-only">Locked</span>
                        </label>
                    </div>
                    <details class="song-line-options">
                        <summary title="Line options" aria-label="Line options">⋯</summary>
                        <div class="song-line-meta">
                            <label>Type<select name="lines[__INDEX__][row_type]" data-song-line-type><option value="lyric" selected>Lyric</option><option value="marker">Marker</option><option value="singer">Singer</option><option value="note">Note marker</option><option value="stage_direction">Stage direction</option></select></label>
                            <label class="song-field-singer" data-song-field="singer">Singer<input name="lines[__INDEX__][singer]" value="" placeholder="[CELESTE]"></label>
                            <label class="song-field-chords" data-song-field="chords">Chords<input name="lines[__INDEX__][chord_text]" value="" placeholder="C F G"></label>
                        </div>
                        <div class="song-line-control-row">
                            <button type="button" class="script-tool line-alt-tool" data-open-song-alternates title="Alternate lines" aria-label="Alternate lines">≋</button>
                            <button type="button" class="script-tool" data-add-song-line="above" title="Add line above" aria-label="Add line above">↑</button>
                            <button type="button" class="script-tool" data-add-song-line="below" title="Add line below" aria-label="Add line below">↓</button>
                            <button type="button" class="script-tool danger" data-delete-song-line title="Delete line" aria-label="Delete line">×</button>
                        </div>
                        <label class="song-alt-store">Alternates<textarea name="lines[__INDEX__][alternate_texts]" rows="2" data-song-alt-store></textarea></label>
                    </details>
                </div>
            </template>
        </form>

        <details class="song-card song-collapse song-versions-card">
            <summary class="song-collapse-summary"><span>Versions</span></summary>
            <div class="song-collapse-body stacked-form">
                <div class="form-grid two">
                    <label>Save new version label
                        <select name="version_label" form="song-lyrics-form">
                            <?php foreach ($versionLabelOptions as $versionLabel): ?>
                                <option value="<?= sister_song_h($versionLabel) ?>"<?= sister_song_option_selected($versionLabel, (string) ($currentVersion['label'] ?? 'Web UI draft')) ?>><?= sister_song_h($versionLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Version notes
                        <input name="version_notes" form="song-lyrics-form" value="">
                    </label>
                </div>
                <label>Paste/append raw lyrics
                    <textarea name="lyrics_text" form="song-lyrics-form" rows="6" placeholder="[VERSE 1]&#10;[VICTOR]&#10;lyric line&#10;lyric line"></textarea>
                </label>
                <?php if ($versions): ?>
                <form method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= sister_song_h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="set_sister_song_version_current">
                    <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
                    <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
                    <label class="field">Current version
                        <select name="version_id">
                            <?php foreach ($versions as $version): ?>
                                <option value="<?= (int) $version['id'] ?>"<?= !empty($version['is_current']) ? ' selected' : '' ?>>
                                    <?= sister_song_h($version['version_label'] ?? 'Version') ?><?= !empty($version['is_current']) ? ' · current' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="btn ghost" type="submit">Make selected current</button>
                </form>
                <?php else: ?>
                    <p class="empty-state">Save a lyric version to make version history available.</p>
                <?php endif; ?>
            </div>
        </details>

        <details class="song-card song-collapse song-audio-list song-audio-card">
            <summary class="song-collapse-summary"><span>Audio attachments</span></summary>
            <form method="post" enctype="multipart/form-data" class="song-collapse-body stacked-form">
                <input type="hidden" name="csrf_token" value="<?= sister_song_h(csrf_token()) ?>">
                <input type="hidden" name="action" value="upload_sister_song_audio">
                <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
                <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
                <div class="form-grid two">
                    <label>Audio files<input type="file" name="audio_files[]" accept="audio/*,.mp3,.wav,.m4a,.aac,.ogg,.flac,.webm" multiple></label>
                    <label>Label<input name="audio_label" placeholder="Piano scratch, sung demo, groove reference"></label>
                    <label>Intended use<input name="audio_intended_use" placeholder="melody reference, tempo, cut option"></label>
                    <label>Sort order<input type="number" name="audio_sort_order" value="0"></label>
                </div>
                <label>Notes<textarea name="audio_notes" rows="3"></textarea></label>
                <button class="btn secondary" type="submit">Upload audio</button>
            </form>
            <?php foreach ($audioFiles as $audio): ?>
            <form method="post" class="song-audio-item stacked-form">
                <input type="hidden" name="csrf_token" value="<?= sister_song_h(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_sister_song_audio">
                <input type="hidden" name="song_id" value="<?= (int) $selectedSong['id'] ?>">
                <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
                <input type="hidden" name="audio_file_id" value="<?= (int) $audio['id'] ?>">
                <div class="form-grid four">
                    <label>Label<input name="audio_label" value="<?= sister_song_h($audio['label'] ?? '') ?>"></label>
                    <label>Use<input name="audio_intended_use" value="<?= sister_song_h($audio['intended_use'] ?? '') ?>"></label>
                    <label>Sort<input type="number" name="audio_sort_order" value="<?= (int) ($audio['sort_order'] ?? 0) ?>"></label>
                    <label class="checkbox-label"><input type="checkbox" name="audio_is_active" value="1"<?= !empty($audio['is_active']) ? ' checked' : '' ?>> Active</label>
                </div>
                <p class="muted"><?= sister_song_h($audio['original_filename'] ?? '') ?> · <?= sister_song_h($audio['mime_type'] ?? '') ?> · <?= (int) ($audio['file_size_bytes'] ?? 0) ?> bytes</p>
                <label>Notes<textarea name="audio_notes" rows="2"><?= sister_song_h($audio['notes'] ?? '') ?></textarea></label>
                <div class="form-actions">
                    <button class="btn ghost" type="submit">Save metadata</button>
                    <button class="btn danger" type="submit" name="action" value="archive_sister_song_audio">Archive</button>
                </div>
            </form>
            <?php endforeach; ?>
        </details>
        <?php endif; ?>
    </section>
    </section>
</main>

<div class="modal song-library-modal" data-song-library-modal role="dialog" aria-modal="true" aria-labelledby="song-library-title" hidden>
    <section class="modal-panel song-library panel-card">
        <header class="modal-header">
            <div>
                <p class="eyebrow">Song library</p>
                <h2 id="song-library-title">Choose a song</h2>
            </div>
            <button class="icon-btn danger" type="button" data-close-song-library aria-label="Close song library" title="Close">×</button>
        </header>
        <div class="modal-body song-library-body">
            <div class="song-library-actions">
                <a class="btn primary" href="song_setup.php<?= $sceneId > 0 ? '?scene_id=' . $sceneId : '' ?>">Create song</a>
                <span class="badge" data-song-filter-count><?= count($songs) ?> songs</span>
            </div>
            <form class="song-library-filter" data-song-library-filter>
                <label class="field">Search
                    <input type="search" name="song_search" placeholder="Name, tag, ID" autocomplete="off" data-song-filter-query>
                </label>
                <label class="field">Status
                    <select name="song_status" data-song-filter-status>
                        <option value="">Any status</option>
                        <?php foreach ($songStatuses as $status): ?>
                            <option value="<?= sister_song_h($status) ?>"><?= sister_song_h($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </form>
            <div class="song-list" data-song-list>
                <?php foreach ($songs as $song): ?>
                    <?php
                        $songIdForList = (int) ($song['id'] ?? 0);
                        $songSearchText = implode(' ', [
                            $songIdForList,
                            $song['title'] ?? '',
                            $song['song_type'] ?? '',
                            $song['status'] ?? '',
                            $song['hook'] ?? '',
                            $song['hook_phrase'] ?? '',
                            $song['central_want'] ?? '',
                            $song['dramatic_function'] ?? '',
                            $song['notes'] ?? '',
                            $song['tags'] ?? '',
                        ]);
                    ?>
                    <a class="song-list-item"
                       href="songs.php?song_id=<?= $songIdForList ?><?= $sceneId > 0 ? '&scene_id=' . $sceneId : '' ?>"
                       data-song-item
                       data-song-status="<?= sister_song_h($song['status'] ?? '') ?>"
                       data-song-search="<?= sister_song_h($songSearchText) ?>"<?= sister_song_selected($song, (int) ($selectedSong['id'] ?? 0)) ?>>
                        <strong><?= sister_song_h($song['title'] ?? 'Untitled song') ?></strong>
                        <span>#<?= $songIdForList ?> · <?= sister_song_h($song['song_type'] ?? 'song') ?> · <?= sister_song_h($song['status'] ?? 'active') ?></span>
                    </a>
                <?php endforeach; ?>
                <p class="empty-state is-hidden" data-song-filter-empty>No songs match.</p>
            </div>
        </div>
    </section>
</div>

<div class="line-alt-modal" data-song-alt-modal data-legacy-action-token="save_sister_song_alternate" hidden>
    <div class="line-alt-backdrop" data-close-song-alternates></div>
    <section class="line-alt-dialog" role="dialog" aria-modal="true" aria-labelledby="song-alt-title">
        <header class="line-alt-header">
            <div>
                <p class="eyebrow">Song lyric</p>
                <h2 id="song-alt-title">Alternate lines</h2>
            </div>
            <button type="button" class="script-tool danger" data-close-song-alternates aria-label="Close alternate lines">×</button>
        </header>
        <div class="line-alt-body">
            <div class="line-alt-original" data-song-alt-original></div>
            <div class="line-alt-list" data-song-alt-list></div>
            <button type="button" class="btn" data-add-song-alternate>Add alternate</button>
        </div>
        <footer class="line-alt-footer">
            <button type="button" class="btn primary" data-save-song-alternates>Done</button>
        </footer>
    </section>
</div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="../assets/js/app.js"></script>
<?php sister_site_page_end(); ?>
