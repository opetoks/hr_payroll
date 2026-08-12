<?php

declare(strict_types=1);

function url(string $path = ''): string
{
    $trimmed = ltrim($path, '/');
    return $trimmed === '' ? APP_BASE_URL : APP_BASE_URL . '/' . $trimmed;
}

function asset(string $path): string
{
    return url($path);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(float $amount): string
{
    return '₦' . number_format($amount, 2);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = array(
        'type' => $type,
        'message' => $message,
    );
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_POST[$key] ?? $default;
}

function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function is_post(): bool
{
    return request_method() === 'POST';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): bool
{
    $token = $_POST['_token'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function db_select(string $sql, array $params = array()): array
{
    $db = database_connection();
    if (!$db) {
        return array();
    }

    $db->query($sql);
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }

    return $db->resultSet();
}

function db_select_one(string $sql, array $params = array()): array|false
{
    $db = database_connection();
    if (!$db) {
        return false;
    }

    $db->query($sql);
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }

    return $db->single();
}

function db_execute(string $sql, array $params = array()): bool
{
    $db = database_connection();
    if (!$db) {
        return false;
    }

    $db->query($sql);
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }

    return $db->execute();
}

function db_value(string $sql, array $params = array(), string $column = 'value'): mixed
{
    $row = db_select_one($sql, $params);
    if (!$row) {
        return null;
    }

    return $row[$column] ?? reset($row);
}

function db_available(): bool
{
    return database_connection() !== null;
}

function table_exists(string $table): bool
{
    if (!db_available()) {
        return false;
    }

    try {
        return (int) db_value(
            'SELECT COUNT(*) AS value
             FROM information_schema.tables
             WHERE table_schema = :table_schema
               AND table_name = :table_name',
            array(
                ':table_schema' => DB_NAME,
                ':table_name' => $table,
            )
        ) > 0;
    } catch (Throwable) {
        return false;
    }
}

function table_count(string $table): int
{
    $db = database_connection();
    if (!$db) {
        return 0;
    }

    try {
        $db->query("SELECT COUNT(*) AS aggregate_count FROM {$table}");
        $result = $db->single();

        return (int) ($result['aggregate_count'] ?? 0);
    } catch (Throwable) {
        return 0;
    }
}

function checkbox_value(string $name): int
{
    return isset($_POST[$name]) ? 1 : 0;
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function query_string(string $key, mixed $default = null): mixed
{
    return $_GET[$key] ?? $default;
}

function integer_query_string(string $key, int $default = 0): int
{
    return (int) ($_GET[$key] ?? $default);
}

function status_badge_class(string $status): string
{
    $normalized = strtoupper($status);

    return match ($normalized) {
        'OPEN', 'APPROVED', 'POSTED', 'PAID', 'ACTIVE', 'CONNECTED', 'CALCULATED' => 'good',
        'UNDER_REVIEW', 'PROCESSING', 'HALF_PENSIONABLE' => 'warn',
        default => 'neutral',
    };
}

function admin_key_is_configured(): bool
{
    return trim(PAYROLL_ADMIN_KEY) !== '';
}

function is_admin_session(): bool
{
    return !empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function grant_admin_session(): void
{
    $_SESSION['is_admin'] = true;
}

function revoke_admin_session(): void
{
    unset($_SESSION['is_admin']);
}

function current_internal_path(): string
{
    $phpSelf = str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? ''));
    $basePrefix = trim(APP_BASE_URL, '/');
    $relativePath = ltrim($phpSelf, '/');

    if ($basePrefix !== '' && str_starts_with($relativePath, $basePrefix . '/')) {
        $relativePath = substr($relativePath, strlen($basePrefix) + 1);
    }

    return $relativePath === '' ? 'index.php' : $relativePath;
}

function current_internal_path_with_query(): string
{
    $relativePath = current_internal_path();
    $queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');

    return $queryString !== '' ? $relativePath . '?' . $queryString : $relativePath;
}

function require_admin_session(): void
{
    if (is_admin_session()) {
        return;
    }

    $return = rawurlencode(current_internal_path_with_query());
    header('Location: ' . url('admin/access.php?return=' . $return));
    exit;
}

function ensure_access_control_tables(): void
{
    static $checked = false;

    if ($checked || !db_available()) {
        return;
    }

    $checked = true;

    if (!table_exists('users') || !table_exists('roles') || !table_exists('permissions') || !table_exists('user_roles')) {
        return;
    }

    $db = database_connection();
    if (!$db) {
        return;
    }

    try {
        $db->query(
            'CREATE TABLE IF NOT EXISTS role_permissions (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                role_id INT UNSIGNED NOT NULL,
                permission_id INT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_role_permission (role_id, permission_id),
                CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles (id),
                CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions (id)
            ) ENGINE=InnoDB'
        );
        $db->execute();

        $db->query(
            'CREATE TABLE IF NOT EXISTS user_employee_links (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                employee_id INT UNSIGNED NOT NULL,
                linked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_user_employee_link_user (user_id),
                UNIQUE KEY uniq_user_employee_link_employee (employee_id),
                CONSTRAINT fk_user_employee_links_user FOREIGN KEY (user_id) REFERENCES users (id),
                CONSTRAINT fk_user_employee_links_employee FOREIGN KEY (employee_id) REFERENCES employees (id)
            ) ENGINE=InnoDB'
        );
        $db->execute();
    } catch (Throwable) {
        return;
    }

    if (!table_exists('role_permissions')) {
        return;
    }

    foreach (default_role_permission_map() as $roleCode => $permissionCodes) {
        $roleId = db_value(
            'SELECT id AS value
             FROM roles
             WHERE role_code = :role_code
             LIMIT 1',
            array(':role_code' => $roleCode)
        );

        if ($roleId === null) {
            continue;
        }

        foreach ($permissionCodes as $permissionCode) {
            $permissionId = db_value(
                'SELECT id AS value
                 FROM permissions
                 WHERE permission_code = :permission_code
                 LIMIT 1',
                array(':permission_code' => $permissionCode)
            );

            if ($permissionId === null) {
                continue;
            }

            db_execute(
                'INSERT INTO role_permissions (role_id, permission_id, created_at)
                 VALUES (:role_id, :permission_id, NOW())
                 ON DUPLICATE KEY UPDATE role_id = role_id',
                array(
                    ':role_id' => (int) $roleId,
                    ':permission_id' => (int) $permissionId,
                )
            );
        }
    }
}

function auth_system_ready(): bool
{
    return db_available() && table_exists('users') && table_exists('roles') && table_exists('user_roles');
}

function has_any_user_accounts(): bool
{
    return auth_system_ready() && table_count('users') > 0;
}

function is_authenticated(): bool
{
    return current_user_id() !== null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset(
        $GLOBALS['payroll_current_user_cache'],
        $GLOBALS['payroll_current_user_role_codes_cache'],
        $GLOBALS['payroll_current_user_permission_codes_cache']
    );
}

function logout_user(): void
{
    unset($_SESSION['user_id']);
    unset(
        $GLOBALS['payroll_current_user_cache'],
        $GLOBALS['payroll_current_user_role_codes_cache'],
        $GLOBALS['payroll_current_user_permission_codes_cache']
    );
}

function current_user(): ?array
{
    if (array_key_exists('payroll_current_user_cache', $GLOBALS)) {
        return $GLOBALS['payroll_current_user_cache'];
    }

    $userId = current_user_id();
    if ($userId === null || !auth_system_ready()) {
        $GLOBALS['payroll_current_user_cache'] = null;

        return null;
    }

    $user = db_select_one(
        'SELECT *
         FROM users
         WHERE id = :id
           AND is_active = 1
         LIMIT 1',
        array(':id' => $userId)
    );

    if (!$user) {
        logout_user();
        $GLOBALS['payroll_current_user_cache'] = null;

        return null;
    }

    $GLOBALS['payroll_current_user_cache'] = $user;

    return $user;
}

function current_user_name(): string
{
    $user = current_user();

    return $user ? (string) ($user['full_name'] ?? $user['username'] ?? '') : 'Guest';
}

function current_user_role_codes(): array
{
    if (array_key_exists('payroll_current_user_role_codes_cache', $GLOBALS)) {
        return $GLOBALS['payroll_current_user_role_codes_cache'];
    }

    $userId = current_user_id();
    if ($userId === null || !auth_system_ready()) {
        $GLOBALS['payroll_current_user_role_codes_cache'] = array();

        return array();
    }

    $rows = db_select(
        'SELECT r.role_code
         FROM user_roles ur
         INNER JOIN roles r ON r.id = ur.role_id
         WHERE ur.user_id = :user_id',
        array(':user_id' => $userId)
    );

    $roleCodes = array();
    foreach ($rows as $row) {
        $roleCodes[] = (string) $row['role_code'];
    }

    $GLOBALS['payroll_current_user_role_codes_cache'] = $roleCodes;

    return $roleCodes;
}

function default_role_permission_map(): array
{
    return array(
        'SYS_ADMIN' => array(
            'HR_EMPLOYEE_VIEW',
            'HR_EMPLOYEE_CREATE',
            'HR_EMPLOYEE_EDIT',
            'PAY_SETUP_MANAGE',
            'PAY_WORKSPACE_VIEW',
            'PAY_PERIOD_OPEN',
            'PAY_PROCESS',
            'PAY_APPROVE',
            'PAY_POST',
            'FIN_ACCOUNT_MANAGE',
            'FIN_BANK_MANAGE',
            'FIN_RULE_MANAGE',
            'FIN_JOURNAL_VIEW',
            'AUDIT_VIEW',
            'MGT_PAYROLL_APPROVE',
            'SELF_DASHBOARD_VIEW',
            'SELF_PAYSLIP_VIEW',
        ),
        'HR_OFFICER' => array(
            'HR_EMPLOYEE_VIEW',
            'HR_EMPLOYEE_CREATE',
            'HR_EMPLOYEE_EDIT',
            'PAY_WORKSPACE_VIEW',
        ),
        'PAYROLL_OFFICER' => array(
            'HR_EMPLOYEE_VIEW',
            'PAY_SETUP_MANAGE',
            'PAY_WORKSPACE_VIEW',
            'PAY_PERIOD_OPEN',
            'PAY_PROCESS',
        ),
        'PAYROLL_SUPERVISOR' => array(
            'HR_EMPLOYEE_VIEW',
            'PAY_WORKSPACE_VIEW',
            'PAY_APPROVE',
        ),
        'FINANCE_OFFICER' => array(
            'PAY_WORKSPACE_VIEW',
            'PAY_POST',
            'FIN_ACCOUNT_MANAGE',
            'FIN_BANK_MANAGE',
            'FIN_RULE_MANAGE',
            'FIN_JOURNAL_VIEW',
        ),
        'MANAGEMENT_APPROVER' => array(
            'PAY_WORKSPACE_VIEW',
            'MGT_PAYROLL_APPROVE',
        ),
        'INTERNAL_AUDITOR' => array(
            'PAY_WORKSPACE_VIEW',
            'FIN_JOURNAL_VIEW',
            'AUDIT_VIEW',
        ),
        'STAFF_SELF_SERVICE' => array(
            'SELF_DASHBOARD_VIEW',
            'SELF_PAYSLIP_VIEW',
        ),
    );
}

function current_user_permission_codes(): array
{
    if (array_key_exists('payroll_current_user_permission_codes_cache', $GLOBALS)) {
        return $GLOBALS['payroll_current_user_permission_codes_cache'];
    }

    $permissionCodes = array();
    $roleCodes = current_user_role_codes();

    if (table_exists('role_permissions') && table_exists('permissions')) {
        $userId = current_user_id();
        if ($userId !== null) {
            $rows = db_select(
                'SELECT DISTINCT p.permission_code
                 FROM user_roles ur
                 INNER JOIN role_permissions rp ON rp.role_id = ur.role_id
                 INNER JOIN permissions p ON p.id = rp.permission_id
                 WHERE ur.user_id = :user_id',
                array(':user_id' => $userId)
            );

            foreach ($rows as $row) {
                $permissionCodes[] = (string) $row['permission_code'];
            }
        }
    }

    if (!$permissionCodes && $roleCodes) {
        $defaultMap = default_role_permission_map();
        foreach ($roleCodes as $roleCode) {
            foreach ($defaultMap[$roleCode] ?? array() as $permissionCode) {
                $permissionCodes[$permissionCode] = $permissionCode;
            }
        }
        $permissionCodes = array_values($permissionCodes);
    }

    $GLOBALS['payroll_current_user_permission_codes_cache'] = $permissionCodes;

    return $permissionCodes;
}

function user_has_role(string $roleCode): bool
{
    return in_array($roleCode, current_user_role_codes(), true);
}

function user_has_any_role(array $roleCodes): bool
{
    foreach ($roleCodes as $roleCode) {
        if (user_has_role((string) $roleCode)) {
            return true;
        }
    }

    return false;
}

function user_can(string $permissionCode): bool
{
    return is_system_admin_user() || in_array($permissionCode, current_user_permission_codes(), true);
}

function is_system_admin_user(): bool
{
    return is_admin_session() || user_has_role('SYS_ADMIN');
}

function require_system_admin_user(): void
{
    if (is_system_admin_user()) {
        return;
    }

    set_flash('error', 'You do not have permission to access that administration page.');
    redirect('');
}

function require_permission(string $permissionCode, string $message = 'You do not have permission to access that page.'): void
{
    if (user_can($permissionCode)) {
        return;
    }

    set_flash('error', $message);
    redirect(default_home_path());
}

function default_home_path(): string
{
    if (user_can('SELF_DASHBOARD_VIEW') && !user_can('PAY_WORKSPACE_VIEW') && !is_system_admin_user()) {
        return 'staff/index.php';
    }

    return 'dashboard.php';
}

function authenticate_user_credentials(string $username, string $password): array|false
{
    if (!has_any_user_accounts()) {
        return false;
    }

    $user = db_select_one(
        'SELECT *
         FROM users
         WHERE username = :username
           AND is_active = 1
         LIMIT 1',
        array(':username' => $username)
    );

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return false;
    }

    return $user;
}

function require_login(): void
{
    if (!has_any_user_accounts()) {
        return;
    }

    if (current_user() !== null) {
        return;
    }

    $return = rawurlencode(current_internal_path_with_query());
    header('Location: ' . url('auth/login.php?return=' . $return));
    exit;
}

function is_public_route(): bool
{
    return in_array(
        current_internal_path(),
        array(
            'index.php',
            'admin/access.php',
            'auth/login.php',
            'auth/logout.php',
            'database/install.php',
        ),
        true
    );
}

function enforce_application_access(): void
{
    if (!is_public_route()) {
        require_login();
    }
}

function fetch_roles(): array
{
    if (!table_exists('roles')) {
        return array();
    }

    return db_select('SELECT * FROM roles ORDER BY role_name ASC');
}

function create_user_account(string $fullName, string $username, string $password, ?string $email, int $roleId, bool $isActive = true): int
{
    $db = database_connection();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    $db->query(
        'INSERT INTO users (
            full_name,
            username,
            email,
            password_hash,
            is_active,
            created_at
        ) VALUES (
            :full_name,
            :username,
            :email,
            :password_hash,
            :is_active,
            NOW()
        )'
    );
    $db->bind(':full_name', $fullName);
    $db->bind(':username', $username);
    $db->bind(':email', $email ?: null);
    $db->bind(':password_hash', password_hash($password, PASSWORD_DEFAULT));
    $db->bind(':is_active', $isActive ? 1 : 0);
    $db->execute();

    $userId = (int) $db->lastInsertId();

    $db->query(
        'INSERT INTO user_roles (
            user_id,
            role_id,
            created_at
        ) VALUES (
            :user_id,
            :role_id,
            NOW()
        )'
    );
    $db->bind(':user_id', $userId);
    $db->bind(':role_id', $roleId);
    $db->execute();

    return $userId;
}

function link_user_to_employee(int $userId, int $employeeId): bool
{
    if (!table_exists('user_employee_links')) {
        return false;
    }

    return db_execute(
        'INSERT INTO user_employee_links (
            user_id,
            employee_id,
            linked_at
        ) VALUES (
            :user_id,
            :employee_id,
            NOW()
        )
        ON DUPLICATE KEY UPDATE employee_id = VALUES(employee_id), linked_at = NOW()',
        array(
            ':user_id' => $userId,
            ':employee_id' => $employeeId,
        )
    );
}

function linked_employee_id_for_user(?int $userId = null): ?int
{
    $targetUserId = $userId ?? current_user_id();
    if ($targetUserId === null || !table_exists('user_employee_links')) {
        return null;
    }

    $employeeId = db_value(
        'SELECT employee_id AS value
         FROM user_employee_links
         WHERE user_id = :user_id
         LIMIT 1',
        array(':user_id' => $targetUserId)
    );

    return $employeeId !== null ? (int) $employeeId : null;
}

function current_user_employee(): array|false
{
    $employeeId = linked_employee_id_for_user();
    if ($employeeId === null) {
        return false;
    }

    return db_select_one(
        'SELECT *
         FROM employees
         WHERE id = :id
         LIMIT 1',
        array(':id' => $employeeId)
    );
}

function ensure_system_settings_table(): void
{
    static $checked = false;

    if ($checked || !db_available()) {
        return;
    }

    $checked = true;

    $db = database_connection();
    if (!$db) {
        return;
    }

    $db->query(
        'CREATE TABLE IF NOT EXISTS system_settings (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(120) NOT NULL UNIQUE,
            setting_value TEXT DEFAULT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB'
    );
    $db->execute();
}

function default_app_settings(): array
{
    return array(
        'company_name' => 'Your Company',
        'company_short_name' => 'Office ERP',
        'app_brand_title' => 'Payroll Core',
        'app_header_tagline' => 'Payroll Operations',
        'company_logo_path' => '',
        'company_email' => '',
        'company_phone' => '',
        'company_address' => '',
        'currency_symbol' => 'NGN ',
        'currency_code' => 'NGN',
    );
}

function ensure_default_system_settings(): void
{
    static $seeded = false;

    if ($seeded || !db_available()) {
        return;
    }

    $seeded = true;
    ensure_system_settings_table();

    $db = database_connection();
    if (!$db) {
        return;
    }

    foreach (default_app_settings() as $settingKey => $settingValue) {
        $db->query(
            'INSERT INTO system_settings (setting_key, setting_value)
             VALUES (:setting_key, :setting_value)
             ON DUPLICATE KEY UPDATE setting_value = setting_value'
        );
        $db->bind(':setting_key', $settingKey);
        $db->bind(':setting_value', $settingValue);
        $db->execute();
    }
}

function reset_app_settings_cache(): void
{
    $GLOBALS['payroll_app_settings_cache'] = null;
}

function app_settings(): array
{
    if (isset($GLOBALS['payroll_app_settings_cache']) && is_array($GLOBALS['payroll_app_settings_cache'])) {
        return $GLOBALS['payroll_app_settings_cache'];
    }

    $settings = default_app_settings();

    if (db_available()) {
        ensure_system_settings_table();
        ensure_default_system_settings();

        $rows = db_select('SELECT setting_key, setting_value FROM system_settings');
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
    }

    $GLOBALS['payroll_app_settings_cache'] = $settings;

    return $settings;
}

function app_setting(string $key, string $default = ''): string
{
    $settings = app_settings();

    return array_key_exists($key, $settings) ? (string) $settings[$key] : $default;
}

function branding_upload_relative_directory(): string
{
    return 'uploads/branding';
}

function branding_upload_absolute_directory(): string
{
    return BASE_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'branding';
}

function ensure_branding_upload_directory(): bool
{
    $directory = branding_upload_absolute_directory();

    if (is_dir($directory)) {
        return true;
    }

    return mkdir($directory, 0775, true);
}

function company_logo_url(): ?string
{
    $logoPath = trim(app_setting('company_logo_path'));

    if ($logoPath === '') {
        return null;
    }

    return url(str_replace('\\', '/', ltrim($logoPath, '/\\')));
}

function store_company_logo_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The logo upload failed. Please try again with a valid image file.');
    }

    if (!ensure_branding_upload_directory()) {
        throw new RuntimeException('The branding upload directory could not be prepared.');
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('The uploaded logo file is invalid.');
    }

    $imageInfo = @getimagesize($tmpName);
    if ($imageInfo === false) {
        throw new RuntimeException('Only image files can be used as the company logo.');
    }

    $mimeType = (string) ($imageInfo['mime'] ?? '');
    $allowedExtensions = array(
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
    );

    if (!isset($allowedExtensions[$mimeType])) {
        throw new RuntimeException('Use PNG, JPG, GIF, SVG, or WEBP for the company logo.');
    }

    $filename = 'company-logo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $allowedExtensions[$mimeType];
    $relativePath = branding_upload_relative_directory() . '/' . $filename;
    $absolutePath = BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

    if (!move_uploaded_file($tmpName, $absolutePath)) {
        throw new RuntimeException('The company logo could not be saved.');
    }

    return $relativePath;
}

function format_money(float $amount): string
{
    return app_setting('currency_symbol', 'NGN ') . number_format($amount, 2);
}

function set_app_setting(string $key, string $value): bool
{
    ensure_system_settings_table();

    $db = database_connection();
    if (!$db) {
        return false;
    }

    $db->query(
        'INSERT INTO system_settings (setting_key, setting_value)
         VALUES (:setting_key, :setting_value)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP'
    );
    $db->bind(':setting_key', $key);
    $db->bind(':setting_value', $value);

    $result = $db->execute();

    if ($result) {
        reset_app_settings_cache();
    }

    return $result;
}
