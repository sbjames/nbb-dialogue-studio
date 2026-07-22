<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

function sister_site_require_admin(): void
{
    if (!is_installed()) {
        header('Location: ../install/');
        exit;
    }
    if (!is_admin_logged_in()) {
        $config = app_config();
        $remoteAddr = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $isLocalRequest = in_array($remoteAddr, ['127.0.0.1', '::1'], true);
        if (!empty($config['debug']) && $isLocalRequest) {
            $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '/sister-site/');
            $path = parse_url($requestUri, PHP_URL_PATH);
            $query = parse_url($requestUri, PHP_URL_QUERY);
            $target = is_string($path) && $path !== '' ? ltrim($path, '/') : 'sister-site/index.php';
            if (is_string($query) && $query !== '') {
                $target .= '?' . $query;
            }
            header('Location: ../dev-login.php?redirect=' . rawurlencode($target));
            exit;
        }
        header('Location: ../login.php');
        exit;
    }
}

function sister_site_pages(): array
{
    return [
        ['key' => 'home', 'label' => 'Sister Home', 'href' => 'index.php'],
        ['key' => 'scenes', 'label' => 'Scenes', 'href' => 'scenes.php'],
        ['key' => 'scene-setup', 'label' => 'Scene Setup', 'href' => 'scene-setup.php'],
        ['key' => 'story-generations', 'label' => 'Story Generations', 'href' => 'story-generations.php'],
        ['key' => 'brainstorming', 'label' => 'Brainstorming', 'href' => 'brainstorming.php'],
        ['key' => 'script', 'label' => 'Script', 'href' => 'script.php'],
        ['key' => 'dialogue-generator', 'label' => 'Dialogue Generator', 'href' => 'dialogue-generator.php'],
        ['key' => 'dialogue-writer', 'label' => 'Dialogue Writer', 'href' => 'dialogue-writer.php'],
        ['key' => 'context-presets', 'label' => 'Context Presets', 'href' => 'context-presets.php'],
        ['key' => 'quick-data-editor', 'label' => 'Quick Data Editor', 'href' => 'quick-data-editor.php'],
        ['key' => 'exchange-recipe-editor', 'label' => 'Exchange Recipes', 'href' => 'exchange-recipe-editor.php'],
        ['key' => 'songs', 'label' => 'Songs', 'href' => 'songs.php'],
        ['key' => 'song-quick-edit', 'label' => 'Quick Lyrics', 'href' => 'song-quick-edit.php'],
        ['key' => 'song-setup', 'label' => 'Song Setup', 'href' => 'song_setup.php'],
        ['key' => 'song-recipes', 'label' => 'Song Recipes', 'href' => 'song-recipes.php'],
        ['key' => 'prompt-builder', 'label' => 'Prompt Builder', 'href' => 'prompt-builder.php'],
    ];
}

function sister_site_document_title(string $pageTitle): string
{
    return $pageTitle . ' - Sister Site - ' . setting('site_name', 'NBB Dialogue Studio');
}

function sister_site_asset_url(string $relativePath): string
{
    $fullPath = __DIR__ . '/../' . ltrim($relativePath, '/');
    $version = is_file($fullPath) ? (string)filemtime($fullPath) : (string)time();
    return ltrim($relativePath, '/') . '?v=' . rawurlencode($version);
}
