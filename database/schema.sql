CREATE DATABASE IF NOT EXISTS payroll CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE payroll;

CREATE TABLE IF NOT EXISTS roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(100) NOT NULL,
    role_code VARCHAR(50) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    permission_name VARCHAR(120) NOT NULL,
    permission_code VARCHAR(80) NOT NULL UNIQUE,
    module_code VARCHAR(20) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(150) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS system_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(120) NOT NULL UNIQUE,
    setting_value TEXT DEFAULT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    role_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_role (user_id, role_id),
    CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_permissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    permission_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_role_permission (role_id, permission_id),
    CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles (id),
    CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS chart_of_accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_code VARCHAR(50) NOT NULL UNIQUE,
    account_name VARCHAR(180) NOT NULL,
    account_type ENUM('ASSET', 'LIABILITY', 'EQUITY', 'INCOME', 'EXPENSE') NOT NULL,
    account_group VARCHAR(120) DEFAULT NULL,
    normal_balance ENUM('DEBIT', 'CREDIT') NOT NULL,
    parent_account_id INT UNSIGNED DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    is_bank_account TINYINT(1) NOT NULL DEFAULT 0,
    active_status TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_chart_of_accounts_parent FOREIGN KEY (parent_account_id) REFERENCES chart_of_accounts (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS company_banks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(150) NOT NULL,
    account_name VARCHAR(180) NOT NULL,
    account_number VARCHAR(50) NOT NULL,
    branch_name VARCHAR(150) DEFAULT NULL,
    sort_code VARCHAR(50) DEFAULT NULL,
    chart_account_id INT UNSIGNED NOT NULL,
    active_status TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_bank_account_number (account_number),
    CONSTRAINT fk_company_banks_chart_account FOREIGN KEY (chart_account_id) REFERENCES chart_of_accounts (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payroll_posting_rules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rule_code VARCHAR(80) NOT NULL UNIQUE,
    rule_name VARCHAR(180) NOT NULL,
    source_code VARCHAR(80) NOT NULL,
    entry_side ENUM('DEBIT', 'CREDIT') NOT NULL,
    chart_account_id INT UNSIGNED NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 1,
    active_status TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_payroll_posting_rules_account FOREIGN KEY (chart_account_id) REFERENCES chart_of_accounts (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employment_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(100) NOT NULL,
    type_code VARCHAR(50) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employment_statuses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    status_name VARCHAR(100) NOT NULL,
    status_code VARCHAR(50) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS organizations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_name VARCHAR(180) NOT NULL,
    organization_code VARCHAR(50) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS branches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id INT UNSIGNED DEFAULT NULL,
    branch_name VARCHAR(180) NOT NULL,
    branch_code VARCHAR(50) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_branches_organization FOREIGN KEY (organization_id) REFERENCES organizations (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS departments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id INT UNSIGNED DEFAULT NULL,
    department_name VARCHAR(180) NOT NULL,
    department_code VARCHAR(50) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_departments_branch FOREIGN KEY (branch_id) REFERENCES branches (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS units (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    department_id INT UNSIGNED DEFAULT NULL,
    unit_name VARCHAR(180) NOT NULL,
    unit_code VARCHAR(50) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_units_department FOREIGN KEY (department_id) REFERENCES departments (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS positions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    position_name VARCHAR(150) NOT NULL,
    position_code VARCHAR(50) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS grade_levels (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    grade_level_name VARCHAR(100) NOT NULL,
    grade_level_code VARCHAR(50) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS grade_steps (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    grade_level_id INT UNSIGNED NOT NULL,
    step_name VARCHAR(100) NOT NULL,
    step_code VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_grade_step (grade_level_id, step_code),
    CONSTRAINT fk_grade_steps_level FOREIGN KEY (grade_level_id) REFERENCES grade_levels (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employees (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_code VARCHAR(50) NOT NULL UNIQUE,
    staff_number VARCHAR(50) NOT NULL UNIQUE,
    surname VARCHAR(100) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    branch_id INT UNSIGNED DEFAULT NULL,
    department_id INT UNSIGNED DEFAULT NULL,
    unit_id INT UNSIGNED DEFAULT NULL,
    position_id INT UNSIGNED DEFAULT NULL,
    grade_level_id INT UNSIGNED DEFAULT NULL,
    grade_step_id INT UNSIGNED DEFAULT NULL,
    employment_type VARCHAR(50) NOT NULL,
    employee_status VARCHAR(50) NOT NULL DEFAULT 'ACTIVE',
    pension_classification VARCHAR(50) NOT NULL,
    pension_eligible TINYINT(1) NOT NULL DEFAULT 1,
    taxable TINYINT(1) NOT NULL DEFAULT 1,
    hmo_eligible TINYINT(1) NOT NULL DEFAULT 1,
    loan_eligible TINYINT(1) NOT NULL DEFAULT 1,
    advance_eligible TINYINT(1) NOT NULL DEFAULT 1,
    allowance_eligible TINYINT(1) NOT NULL DEFAULT 1,
    bonus_eligible TINYINT(1) NOT NULL DEFAULT 1,
    employment_date DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_employees_branch FOREIGN KEY (branch_id) REFERENCES branches (id),
    CONSTRAINT fk_employees_department FOREIGN KEY (department_id) REFERENCES departments (id),
    CONSTRAINT fk_employees_unit FOREIGN KEY (unit_id) REFERENCES units (id),
    CONSTRAINT fk_employees_position FOREIGN KEY (position_id) REFERENCES positions (id),
    CONSTRAINT fk_employees_grade_level FOREIGN KEY (grade_level_id) REFERENCES grade_levels (id),
    CONSTRAINT fk_employees_grade_step FOREIGN KEY (grade_step_id) REFERENCES grade_steps (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employee_salary_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id INT UNSIGNED NOT NULL,
    effective_from DATE NOT NULL,
    effective_to DATE DEFAULT NULL,
    amount DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    salary_structure_name VARCHAR(150) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_salary_history_employee_date (employee_id, effective_from),
    CONSTRAINT fk_employee_salary_history_employee FOREIGN KEY (employee_id) REFERENCES employees (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employee_salary_sources (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id INT UNSIGNED NOT NULL,
    source_type VARCHAR(40) NOT NULL,
    source_name VARCHAR(150) NOT NULL,
    amount DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    is_pensionable TINYINT(1) NOT NULL DEFAULT 1,
    is_taxable TINYINT(1) NOT NULL DEFAULT 1,
    effective_from DATE NOT NULL,
    effective_to DATE DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_salary_sources_employee_date (employee_id, effective_from),
    CONSTRAINT fk_salary_sources_employee FOREIGN KEY (employee_id) REFERENCES employees (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payroll_components (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    component_name VARCHAR(150) NOT NULL,
    component_code VARCHAR(50) NOT NULL UNIQUE,
    component_type ENUM('EARNING', 'DEDUCTION') NOT NULL,
    calculation_method ENUM('FIXED_AMOUNT', 'PERCENTAGE', 'FORMULA', 'TABLE', 'MANUAL') NOT NULL DEFAULT 'FIXED_AMOUNT',
    taxable TINYINT(1) NOT NULL DEFAULT 0,
    pensionable TINYINT(1) NOT NULL DEFAULT 0,
    hmo_applicable TINYINT(1) NOT NULL DEFAULT 0,
    employee_component TINYINT(1) NOT NULL DEFAULT 1,
    employer_component TINYINT(1) NOT NULL DEFAULT 0,
    active_status TINYINT(1) NOT NULL DEFAULT 1,
    effective_from DATE DEFAULT NULL,
    effective_to DATE DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pension_pfas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pfa_name VARCHAR(150) NOT NULL,
    pfa_code VARCHAR(50) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pension_schemes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    scheme_name VARCHAR(150) NOT NULL,
    scheme_code VARCHAR(50) NOT NULL UNIQUE,
    employee_rate DECIMAL(7, 4) NOT NULL DEFAULT 0.0000,
    employer_rate DECIMAL(7, 4) NOT NULL DEFAULT 0.0000,
    pensionable_basis VARCHAR(120) DEFAULT NULL,
    effective_from DATE NOT NULL,
    effective_to DATE DEFAULT NULL,
    active_status TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employee_pension (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id INT UNSIGNED NOT NULL,
    pension_scheme_id INT UNSIGNED NOT NULL,
    pfa_id INT UNSIGNED DEFAULT NULL,
    rsa_pin VARCHAR(100) DEFAULT NULL,
    effective_from DATE NOT NULL,
    effective_to DATE DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_employee_pension_employee_date (employee_id, effective_from),
    CONSTRAINT fk_employee_pension_employee FOREIGN KEY (employee_id) REFERENCES employees (id),
    CONSTRAINT fk_employee_pension_scheme FOREIGN KEY (pension_scheme_id) REFERENCES pension_schemes (id),
    CONSTRAINT fk_employee_pension_pfa FOREIGN KEY (pfa_id) REFERENCES pension_pfas (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tax_schemes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    scheme_name VARCHAR(150) NOT NULL,
    scheme_code VARCHAR(50) NOT NULL UNIQUE,
    calculation_method VARCHAR(80) NOT NULL DEFAULT 'BANDS',
    effective_from DATE NOT NULL,
    effective_to DATE DEFAULT NULL,
    active_status TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tax_bands (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tax_scheme_id INT UNSIGNED NOT NULL,
    band_min DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    band_max DECIMAL(14, 2) DEFAULT NULL,
    rate_percent DECIMAL(7, 4) NOT NULL DEFAULT 0.0000,
    sequence_no INT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_tax_bands_scheme FOREIGN KEY (tax_scheme_id) REFERENCES tax_schemes (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employee_tax_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id INT UNSIGNED NOT NULL,
    tax_scheme_id INT UNSIGNED NOT NULL,
    tax_identifier VARCHAR(100) DEFAULT NULL,
    tax_state VARCHAR(100) DEFAULT NULL,
    relief_amount DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    effective_from DATE NOT NULL,
    effective_to DATE DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_employee_tax_profile_employee FOREIGN KEY (employee_id) REFERENCES employees (id),
    CONSTRAINT fk_employee_tax_profile_scheme FOREIGN KEY (tax_scheme_id) REFERENCES tax_schemes (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hmo_providers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider_name VARCHAR(150) NOT NULL,
    provider_code VARCHAR(50) NOT NULL UNIQUE,
    active_status TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hmo_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider_id INT UNSIGNED NOT NULL,
    plan_name VARCHAR(150) NOT NULL,
    plan_code VARCHAR(50) NOT NULL UNIQUE,
    employee_contribution DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    employer_contribution DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    active_status TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hmo_plans_provider FOREIGN KEY (provider_id) REFERENCES hmo_providers (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employee_hmo (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id INT UNSIGNED NOT NULL,
    provider_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    membership_number VARCHAR(100) DEFAULT NULL,
    effective_from DATE NOT NULL,
    effective_to DATE DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_employee_hmo_employee FOREIGN KEY (employee_id) REFERENCES employees (id),
    CONSTRAINT fk_employee_hmo_provider FOREIGN KEY (provider_id) REFERENCES hmo_providers (id),
    CONSTRAINT fk_employee_hmo_plan FOREIGN KEY (plan_id) REFERENCES hmo_plans (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_employee_links (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    employee_id INT UNSIGNED NOT NULL,
    linked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_employee_link_user (user_id),
    UNIQUE KEY uniq_user_employee_link_employee (employee_id),
    CONSTRAINT fk_user_employee_links_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_user_employee_links_employee FOREIGN KEY (employee_id) REFERENCES employees (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payroll_periods (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    period_code VARCHAR(20) NOT NULL UNIQUE,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    pay_date DATE NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'OPEN',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payroll_runs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payroll_period_id INT UNSIGNED NOT NULL,
    run_number INT UNSIGNED NOT NULL DEFAULT 1,
    run_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(40) NOT NULL DEFAULT 'DRAFT',
    total_gross DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    total_deductions DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    total_net DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    total_employer_cost DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    created_by INT UNSIGNED DEFAULT NULL,
    approved_by INT UNSIGNED DEFAULT NULL,
    approved_at DATETIME DEFAULT NULL,
    posted_at DATETIME DEFAULT NULL,
    closed_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payroll_runs_period FOREIGN KEY (payroll_period_id) REFERENCES payroll_periods (id),
    CONSTRAINT fk_payroll_runs_created_by FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT fk_payroll_runs_approved_by FOREIGN KEY (approved_by) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payroll_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payroll_run_id INT UNSIGNED NOT NULL,
    employee_id INT UNSIGNED NOT NULL,
    basic_salary DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    gross_salary DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    total_earnings DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    total_deductions DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    pension_employee DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    pension_employer DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    tax_amount DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    hmo_amount DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    loan_amount DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    other_deductions DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    net_salary DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    employer_cost DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    status VARCHAR(40) NOT NULL DEFAULT 'CALCULATED',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_payroll_items_run_employee (payroll_run_id, employee_id),
    CONSTRAINT fk_payroll_items_run FOREIGN KEY (payroll_run_id) REFERENCES payroll_runs (id),
    CONSTRAINT fk_payroll_items_employee FOREIGN KEY (employee_id) REFERENCES employees (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payroll_item_details (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payroll_item_id INT UNSIGNED NOT NULL,
    component_id INT UNSIGNED DEFAULT NULL,
    component_type VARCHAR(40) NOT NULL,
    description VARCHAR(150) NOT NULL,
    quantity DECIMAL(12, 2) NOT NULL DEFAULT 1.00,
    rate DECIMAL(14, 4) NOT NULL DEFAULT 0.0000,
    amount DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    calculation_basis TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payroll_item_details_item FOREIGN KEY (payroll_item_id) REFERENCES payroll_items (id),
    CONSTRAINT fk_payroll_item_details_component FOREIGN KEY (component_id) REFERENCES payroll_components (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_batches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_code VARCHAR(80) NOT NULL UNIQUE,
    source_module VARCHAR(20) NOT NULL,
    source_reference VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    journal_date DATE NOT NULL,
    total_debit DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    total_credit DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    status VARCHAR(40) NOT NULL DEFAULT 'POSTED',
    created_by INT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_journal_source (source_module, source_reference),
    CONSTRAINT fk_journal_batches_created_by FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_entries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    journal_batch_id INT UNSIGNED NOT NULL,
    line_no INT UNSIGNED NOT NULL DEFAULT 1,
    chart_account_id INT UNSIGNED NOT NULL,
    entry_type ENUM('DEBIT', 'CREDIT') NOT NULL,
    amount DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    narration VARCHAR(255) DEFAULT NULL,
    payroll_run_id INT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_batch_line (journal_batch_id, line_no),
    CONSTRAINT fk_journal_entries_batch FOREIGN KEY (journal_batch_id) REFERENCES journal_batches (id),
    CONSTRAINT fk_journal_entries_account FOREIGN KEY (chart_account_id) REFERENCES chart_of_accounts (id),
    CONSTRAINT fk_journal_entries_payroll_run FOREIGN KEY (payroll_run_id) REFERENCES payroll_runs (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    module_code VARCHAR(20) NOT NULL,
    action_name VARCHAR(100) NOT NULL,
    reference_code VARCHAR(100) DEFAULT NULL,
    old_values_json JSON DEFAULT NULL,
    new_values_json JSON DEFAULT NULL,
    performed_by INT UNSIGNED DEFAULT NULL,
    performed_ip VARCHAR(45) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_module_date (module_code, created_at),
    CONSTRAINT fk_audit_logs_user FOREIGN KEY (performed_by) REFERENCES users (id)
) ENGINE=InnoDB;
