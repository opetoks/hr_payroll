<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect(default_home_path());
}
$returnTo = trim((string) query_string('return', ''));

header('Location: ' . url() . ($returnTo !== '' ? '?return=' . rawurlencode($returnTo) : ''));
exit;
