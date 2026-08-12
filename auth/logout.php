<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

logout_user();
revoke_admin_session();
set_flash('success', 'You have been logged out.');
redirect('auth/login.php');
