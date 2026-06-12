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
        header('Location: ../login.php');
        exit;
    }
}

function sister_site_pages(): array
{
    return [
        ['key' => 'home', 'label' => 'Sister Home', 'href' => 'index.php'],
    ];
}

function sister_site_document_title(string $pageTitle): string
{
    return $pageTitle . ' - Sister Site - ' . setting('site_name', 'NBB Dialogue Studio');
}
