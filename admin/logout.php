<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

revoke_admin_session();
set_flash('success', 'Admin mode closed.');
redirect('admin/access.php');
