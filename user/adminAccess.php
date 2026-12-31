<?php
/*
 * The admin logins in the README are public, so admin accounts are view-only
 * unless their email is listed in PRIVATE_ADMIN_EMAILS (comma-separated) in
 * Library/.env. If the setting is missing, every admin is view-only.
 * Requires db.php, which loads the .env file.
 */

const DEMO_ADMIN_MESSAGE = 'This is a demo account, so changes are turned off.';

function isDemoAdmin(): bool
{
    if (($_SESSION['role'] ?? '') !== 'admin') {
        return false;
    }

    $email = strtolower(trim((string) ($_SESSION['email'] ?? '')));
    $privateAdmins = array_map(
        'trim',
        explode(',', strtolower((string) ($_ENV['PRIVATE_ADMIN_EMAILS'] ?? '')))
    );

    return $email === '' || !in_array($email, $privateAdmins, true);
}

function demoAdminBanner(): string
{
    if (!isDemoAdmin()) {
        return '';
    }

    return '<p role="note" style="margin:0 0 18px;padding:12px 16px;border:1px solid rgba(107,154,255,.38);'
        . 'border-radius:12px;color:#dbe7ff;background:rgba(51,117,245,.11);font-size:var(--text-ui);line-height:1.6;">'
        . '<strong>Demo account:</strong> look around freely. Changes are turned off.</p>';
}
