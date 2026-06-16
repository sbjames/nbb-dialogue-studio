<?php
declare(strict_types=1);

function repo_root(): string
{
    return dirname(__DIR__, 2);
}

function read_repo_file(string $path): string
{
    $full = repo_root() . '/' . ltrim($path, '/');
    if (!is_file($full)) {
        fwrite(STDERR, "Missing file: {$path}\n");
        exit(1);
    }
    $text = file_get_contents($full);
    if ($text === false) {
        fwrite(STDERR, "Could not read file: {$path}\n");
        exit(1);
    }
    return $text;
}

function assert_contains(string $haystack, string $needle, string $message): void
{
    if (!str_contains($haystack, $needle)) {
        fwrite(STDERR, "Assertion failed: {$message}\nMissing: {$needle}\n");
        exit(1);
    }
}

function assert_not_contains(string $haystack, string $needle, string $message): void
{
    if (str_contains($haystack, $needle)) {
        fwrite(STDERR, "Assertion failed: {$message}\nUnexpected: {$needle}\n");
        exit(1);
    }
}

function pass(string $name): void
{
    echo "OK {$name}\n";
}
