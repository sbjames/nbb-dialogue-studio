<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

function sister_song_read(string $path): string
{
    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Could not read ' . $path);
    }
    return $contents;
}

function sister_song_assert_contains(string $haystack, string $needle, string $label): void
{
    if (!str_contains($haystack, $needle)) {
        fwrite(STDERR, "Missing {$label}: {$needle}\n");
        exit(1);
    }
}

$bootstrap = sister_song_read($root . '/app/sister-site/includes/bootstrap.php');
$songs = sister_song_read($root . '/app/sister-site/songs.php');
$songRecipes = sister_song_read($root . '/app/sister-site/song-recipes.php');
$songActions = sister_song_read($root . '/app/sister-site/includes/song-actions.php');
$script = sister_song_read($root . '/app/sister-site/script.php');
$css = sister_song_read($root . '/app/sister-site/assets/css/sister-site.css');

foreach (['songs.php', 'song-recipes.php'] as $href) {
    sister_song_assert_contains($bootstrap, $href, 'sister nav ' . $href);
}

foreach (['save_sister_song', 'save_sister_song_plan', 'save_sister_song_lyrics', 'save_sister_song_alternate', 'upload_sister_song_audio', 'archive_sister_song_audio', 'set_sister_song_version_current', 'data-lock-exchange-lines', 'line-alt-modal'] as $token) {
    sister_song_assert_contains($songs, $token, 'songs UI token ' . $token);
}

foreach (['save_sister_song_recipe_template', 'song_recipe_templates', 'Song Lyric Recipes'] as $token) {
    sister_song_assert_contains($songRecipes, $token, 'song recipe UI token ' . $token);
}

foreach (['mp3', 'wav', 'm4a', 'aac', 'ogg', 'flac', 'webm', 'move_uploaded_file', 'Repository::saveSongAudioFile'] as $token) {
    sister_song_assert_contains($songActions, $token, 'song audio upload token ' . $token);
}

foreach (['Repository::ensureSongTables', 'Repository::songBlocksForScene', 'move_sister_song_block', 'sister_script_render_song_block', 'songs.php?scene_id='] as $token) {
    sister_song_assert_contains($script, $token, 'script song placement token ' . $token);
}

foreach (['.song-editor-grid', '.song-line-row', '.song-block-card', '.song-audio-list'] as $token) {
    sister_song_assert_contains($css, $token, 'song CSS token ' . $token);
}

fwrite(STDOUT, "sister_song_ui_test passed\n");
