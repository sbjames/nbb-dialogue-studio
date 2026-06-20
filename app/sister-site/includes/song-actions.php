<?php

declare(strict_types=1);

function sister_song_status(string $status): string
{
    return match ($status) {
        'created' => 'Song saved.',
        'lyrics' => 'Song lyric version saved.',
        'plan' => 'Song plan saved.',
        'assigned' => 'Song assigned to the scene.',
        'moved' => 'Song moved in the scene.',
        'alternate' => 'Alternate lyric saved.',
        'locked' => 'Song line lock updated.',
        'audio_uploaded' => 'Audio attachment uploaded.',
        'audio_updated' => 'Audio attachment metadata updated.',
        'audio_archived' => 'Audio attachment archived.',
        'version' => 'Current song version updated.',
        'setup_saved' => 'Song setup saved.',
        'palette_saved' => 'Rhyme palette saved.',
        'palette_deleted' => 'Rhyme palette removed from the chooser.',
        'song_deleted' => 'Song deleted and removed from song placements.',
        default => '',
    };
}

function sister_song_audio_status(string $status): string
{
    return sister_song_status($status);
}

function sister_song_redirect(int $songId = 0, int $sceneId = 0, string $status = 'created'): void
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

    header('Location: songs.php' . ($query ? '?' . http_build_query($query) : ''));
    exit;
}

function sister_song_audio_upload_error(int $error): string
{
    return match ($error) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The audio file is larger than the server allows.',
        UPLOAD_ERR_PARTIAL => 'The audio file only uploaded partially.',
        UPLOAD_ERR_NO_TMP_DIR => 'The server is missing a temporary upload directory.',
        UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded audio file.',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the audio upload.',
        default => 'The audio file could not be uploaded.',
    };
}

function sister_song_upload_files(int $songId, array $files, array $post): int
{
    if ($songId <= 0 || empty($files['name'])) {
        return 0;
    }

    $allowedExtensions = ['mp3', 'wav', 'm4a', 'aac', 'ogg', 'flac', 'webm'];
    $allowedMimePrefixes = ['audio/'];
    $allowedMimes = [
        'application/ogg',
        'video/webm',
        'application/octet-stream',
    ];

    $uploadRoot = dirname(__DIR__, 2) . '/uploads/song-audio/' . $songId;
    if (!is_dir($uploadRoot) && !mkdir($uploadRoot, 0775, true) && !is_dir($uploadRoot)) {
        throw new RuntimeException('Could not create song audio upload directory.');
    }

    $count = is_array($files['name']) ? count($files['name']) : 1;
    $saved = 0;
    for ($i = 0; $i < $count; $i++) {
        $name = is_array($files['name']) ? (string) $files['name'][$i] : (string) $files['name'];
        $tmpName = is_array($files['tmp_name']) ? (string) $files['tmp_name'][$i] : (string) $files['tmp_name'];
        $error = is_array($files['error']) ? (int) $files['error'][$i] : (int) $files['error'];
        $size = is_array($files['size']) ? (int) $files['size'][$i] : (int) $files['size'];

        if ($error === UPLOAD_ERR_NO_FILE || $name === '') {
            continue;
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(sister_song_audio_upload_error($error));
        }
        if (!is_uploaded_file($tmpName)) {
            throw new RuntimeException('The uploaded audio file was not accepted by PHP.');
        }

        $extension = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            throw new RuntimeException('Unsupported audio extension. Allowed: ' . implode(', ', $allowedExtensions) . '.');
        }

        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = (string) finfo_file($finfo, $tmpName);
                finfo_close($finfo);
            }
        }
        if ($mime !== '') {
            $mimeOk = in_array($mime, $allowedMimes, true);
            foreach ($allowedMimePrefixes as $prefix) {
                if (str_starts_with($mime, $prefix)) {
                    $mimeOk = true;
                    break;
                }
            }
            if (!$mimeOk) {
                throw new RuntimeException('Unsupported audio MIME type: ' . $mime);
            }
        }

        $safeName = bin2hex(random_bytes(16)) . '.' . $extension;
        $target = $uploadRoot . '/' . $safeName;
        if (!move_uploaded_file($tmpName, $target)) {
            throw new RuntimeException('Could not move the uploaded audio file.');
        }

        $relative = 'uploads/song-audio/' . $songId . '/' . $safeName;
        Repository::saveSongAudioFile($songId, [
            'label' => trim((string) ($post['audio_label'] ?? '')) ?: pathinfo($name, PATHINFO_FILENAME),
            'notes' => trim((string) ($post['audio_notes'] ?? '')),
            'intended_use' => trim((string) ($post['audio_intended_use'] ?? '')),
            'original_filename' => $name,
            'stored_filename' => $safeName,
            'storage_path' => $relative,
            'public_url' => '/' . $relative,
            'mime_type' => $mime,
            'file_size_bytes' => $size,
            'duration_seconds' => null,
            'sort_order' => (int) ($post['audio_sort_order'] ?? 0),
            'is_active' => 1,
        ], 'web-ui');
        $saved++;
    }

    return $saved;
}
