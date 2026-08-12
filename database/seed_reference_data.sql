USE payroll;

INSERT INTO roles (role_name, role_code) VALUES
('System Administrator', 'SYS_ADMIN'),
('HR Officer', 'HR_OFFICER'),
('Payroll Officer', 'PAYROLL_OFFICER'),
('Payroll Supervisor', 'PAYROLL_SUPERVISOR'),
('Finance Officer', 'FINANCE_OFFICER'),
('Management Approver', 'MANAGEMENT_APPROVER'),
('Internal Auditor', 'INTERNAL_AUDITOR'),
('Staff Self Service', 'STAFF_SELF_SERVICE')
ON DUPLICATE KEY UPDATE role_name = VALUES(role_name);

INSERT INTO permissions (permission_name, permission_code, module_code) VALUES
('View Employees', 'HR_EMPLOYEE_VIEW', 'HR'),
('Create Employees', 'HR_EMPLOYEE_CREATE', 'HR'),
('Edit Employees', 'HR_EMPLOYEE_EDIT', 'HR'),
('Maintain Statutory Setup', 'PAY_SETUP_MANAGE', 'PAY'),
('View Payroll Workspace', 'PAY_WORKSPACE_VIEW', 'PAY'),
('Open Payroll Period', 'PAY_PERIOD_OPEN', 'PAY'),
('Process Payroll', 'PAY_PROCESS', 'PAY'),
('Approve Payroll', 'PAY_APPROVE', 'PAY'),
('Post Payroll', 'PAY_POST', 'PAY'),
('Maintain Chart of Accounts', 'FIN_ACCOUNT_MANAGE', 'FIN'),
('Maintain Banks', 'FIN_BANK_MANAGE', 'FIN'),
('Maintain Posting Rules', 'FIN_RULE_MANAGE', 'FIN'),
('View Journals', 'FIN_JOURNAL_VIEW', 'FIN'),
('View Audit Trail', 'AUDIT_VIEW', 'AUD'),
('Management Payroll Approval', 'MGT_PAYROLL_APPROVE', 'MGT'),
('View Own Dashboard', 'SELF_DASHBOARD_VIEW', 'SELF'),
('View Own Payslips', 'SELF_PAYSLIP_VIEW', 'SELF')
ON DUPLICATE KEY UPDATE permission_name = VALUES(permission_name);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
INNER JOIN permissions p ON p.permission_code IN (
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
    'SELF_PAYSLIP_VIEW'
)
WHERE r.role_code = 'SYS_ADMIN'
ON DUPLICATE KEY UPDATE role_id = role_id;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
INNER JOIN permissions p ON p.permission_code IN (
    'HR_EMPLOYEE_VIEW',
    'HR_EMPLOYEE_CREATE',
    'HR_EMPLOYEE_EDIT',
    'PAY_WORKSPACE_VIEW'
)
WHERE r.role_code = 'HR_OFFICER'
ON DUPLICATE KEY UPDATE role_id = role_id;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
INNER JOIN permissions p ON p.permission_code IN (
    'HR_EMPLOYEE_VIEW',
    'PAY_SETUP_MANAGE',
    'PAY_WORKSPACE_VIEW',
    'PAY_PERIOD_OPEN',
    'PAY_PROCESS'
)
WHERE r.role_code = 'PAYROLL_OFFICER'
ON DUPLICATE KEY UPDATE role_id = role_id;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
INNER JOIN permissions p ON p.permission_code IN (
    'HR_EMPLOYEE_VIEW',
    'PAY_WORKSPACE_VIEW',
    'PAY_APPROVE'
)
WHERE r.role_code = 'PAYROLL_SUPERVISOR'
ON DUPLICATE KEY UPDATE role_id = role_id;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
INNER JOIN permissions p ON p.permission_code IN (
    'PAY_WORKSPACE_VIEW',
    'PAY_POST',
    'FIN_ACCOUNT_MANAGE',
    'FIN_BANK_MANAGE',
    'FIN_RULE_MANAGE',
    'FIN_JOURNAL_VIEW'
)
WHERE r.role_code = 'FINANCE_OFFICER'
ON DUPLICATE KEY UPDATE role_id = role_id;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
INNER JOIN permissions p ON p.permission_code IN (
    'PAY_WORKSPACE_VIEW',
    'MGT_PAYROLL_APPROVE'
)
WHERE r.role_code = 'MANAGEMENT_APPROVER'
ON DUPLICATE KEY UPDATE role_id = role_id;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
INNER JOIN permissions p ON p.permission_code IN (
    'PAY_WORKSPACE_VIEW',
    'FIN_JOURNAL_VIEW',
    'AUDIT_VIEW'
)
WHERE r.role_code = 'INTERNAL_AUDITOR'
ON DUPLICATE KEY UPDATE role_id = role_id;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
INNER JOIN permissions p ON p.permission_code IN (
    'SELF_DASHBOARD_VIEW',
    'SELF_PAYSLIP_VIEW'
)
WHERE r.role_code = 'STAFF_SELF_SERVICE'
ON DUPLICATE KEY UPDATE role_id = role_id;

INSERT INTO employment_types (type_name, type_code) VALUES
('Permanent', 'PERMANENT'),
('Contract', 'CONTRACT'),
('Temporary', 'TEMPORARY'),
('Seconded', 'SECONDMENT'),
('Transferred', 'TRANSFER'),
('Part-Time', 'PART_TIME'),
('Casual', 'CASUAL'),
('Intern', 'INTERN')
ON DUPLICATE KEY UPDATE type_name = VALUES(type_name);

INSERT INTO employment_statuses (status_name, status_code) VALUES
('Active', 'ACTIVE'),
('On Leave', 'ON_LEAVE'),
('Suspended', 'SUSPENDED'),
('Terminated', 'TERMINATED'),
('Retired', 'RETIRED')
ON DUPLICATE KEY UPDATE status_name = VALUES(status_name);

INSERT INTO payroll_components (
    component_name,
    component_code,
    component_type,
    calculation_method,
    taxable,
    pensionable,
    hmo_applicable,
    employee_component,
    employer_component
) VALUES
('Basic Salary', 'BASIC', 'EARNING', 'FIXED_AMOUNT', 1, 1, 0, 1, 0),
('Housing Allowance', 'HOUSING', 'EARNING', 'FIXED_AMOUNT', 1, 1, 0, 1, 0),
('Transport Allowance', 'TRANSPORT', 'EARNING', 'FIXED_AMOUNT', 1, 1, 0, 1, 0),
('Pension Employee', 'PENSION_EMP', 'DEDUCTION', 'PERCENTAGE', 0, 0, 0, 1, 0),
('PAYE Tax', 'PAYE', 'DEDUCTION', 'TABLE', 0, 0, 0, 1, 0),
('HMO Employee', 'HMO_EMP', 'DEDUCTION', 'FIXED_AMOUNT', 0, 0, 1, 1, 0)
ON DUPLICATE KEY UPDATE component_name = VALUES(component_name);

INSERT INTO chart_of_accounts (
    account_code,
    account_name,
    account_type,
    account_group,
    normal_balance,
    notes,
    is_bank_account
) VALUES
('1000', 'Payroll Disbursement Bank', 'ASSET', 'Current Assets', 'DEBIT', 'Primary payroll settlement bank account.', 1),
('2100', 'PAYE Tax Payable', 'LIABILITY', 'Statutory Liabilities', 'CREDIT', 'PAYE tax liability from payroll.', 0),
('2110', 'Pension Payable', 'LIABILITY', 'Statutory Liabilities', 'CREDIT', 'Employee and employer pension liability.', 0),
('2120', 'HMO Payable', 'LIABILITY', 'Other Liabilities', 'CREDIT', 'Employee HMO deductions pending remittance.', 0),
('5000', 'Salary Expense', 'EXPENSE', 'Personnel Cost', 'DEBIT', 'Gross salary expense.', 0),
('5010', 'Employer Pension Expense', 'EXPENSE', 'Personnel Cost', 'DEBIT', 'Employer pension contribution expense.', 0)
ON DUPLICATE KEY UPDATE
    account_name = VALUES(account_name),
    account_type = VALUES(account_type),
    account_group = VALUES(account_group),
    normal_balance = VALUES(normal_balance),
    notes = VALUES(notes),
    is_bank_account = VALUES(is_bank_account);

INSERT INTO payroll_posting_rules (
    rule_code,
    rule_name,
    source_code,
    entry_side,
    chart_account_id,
    sort_order
)
SELECT 'PAY_GROSS_SALARY_DR', 'Gross Salary Expense', 'GROSS_SALARY', 'DEBIT', coa.id, 10
FROM chart_of_accounts coa
WHERE coa.account_code = '5000'
ON DUPLICATE KEY UPDATE
    rule_name = VALUES(rule_name),
    source_code = VALUES(source_code),
    entry_side = VALUES(entry_side),
    chart_account_id = VALUES(chart_account_id),
    sort_order = VALUES(sort_order);

INSERT INTO payroll_posting_rules (
    rule_code,
    rule_name,
    source_code,
    entry_side,
    chart_account_id,
    sort_order
)
SELECT 'PAY_PENSION_EMPLOYER_DR', 'Employer Pension Expense', 'PENSION_EMPLOYER', 'DEBIT', coa.id, 20
FROM chart_of_accounts coa
WHERE coa.account_code = '5010'
ON DUPLICATE KEY UPDATE
    rule_name = VALUES(rule_name),
    source_code = VALUES(source_code),
    entry_side = VALUES(entry_side),
    chart_account_id = VALUES(chart_account_id),
    sort_order = VALUES(sort_order);

INSERT INTO payroll_posting_rules (
    rule_code,
    rule_name,
    source_code,
    entry_side,
    chart_account_id,
    sort_order
)
SELECT 'PAY_NET_PAY_CR', 'Net Pay Bank Credit', 'NET_PAY', 'CREDIT', coa.id, 30
FROM chart_of_accounts coa
WHERE coa.account_code = '1000'
ON DUPLICATE KEY UPDATE
    rule_name = VALUES(rule_name),
    source_code = VALUES(source_code),
    entry_side = VALUES(entry_side),
    chart_account_id = VALUES(chart_account_id),
    sort_order = VALUES(sort_order);

INSERT INTO payroll_posting_rules (
    rule_code,
    rule_name,
    source_code,
    entry_side,
    chart_account_id,
    sort_order
)
SELECT 'PAY_PENSION_EMPLOYEE_CR', 'Employee Pension Payable', 'PENSION_EMPLOYEE', 'CREDIT', coa.id, 40
FROM chart_of_accounts coa
WHERE coa.account_code = '2110'
ON DUPLICATE KEY UPDATE
    rule_name = VALUES(rule_name),
    source_code = VALUES(source_code),
    entry_side = VALUES(entry_side),
    chart_account_id = VALUES(chart_account_id),
    sort_order = VALUES(sort_order);

INSERT INTO payroll_posting_rules (
    rule_code,
    rule_name,
    source_code,
    entry_side,
    chart_account_id,
    sort_order
)
SELECT 'PAY_PENSION_EMPLOYER_CR', 'Employer Pension Payable', 'PENSION_EMPLOYER', 'CREDIT', coa.id, 50
FROM chart_of_accounts coa
WHERE coa.account_code = '2110'
ON DUPLICATE KEY UPDATE
    rule_name = VALUES(rule_name),
    source_code = VALUES(source_code),
    entry_side = VALUES(entry_side),
    chart_account_id = VALUES(chart_account_id),
    sort_order = VALUES(sort_order);

INSERT INTO payroll_posting_rules (
    rule_code,
    rule_name,
    source_code,
    entry_side,
    chart_account_id,
    sort_order
)
SELECT 'PAY_PAYE_CR', 'PAYE Tax Payable', 'PAYE', 'CREDIT', coa.id, 60
FROM chart_of_accounts coa
WHERE coa.account_code = '2100'
ON DUPLICATE KEY UPDATE
    rule_name = VALUES(rule_name),
    source_code = VALUES(source_code),
    entry_side = VALUES(entry_side),
    chart_account_id = VALUES(chart_account_id),
    sort_order = VALUES(sort_order);

INSERT INTO payroll_posting_rules (
    rule_code,
    rule_name,
    source_code,
    entry_side,
    chart_account_id,
    sort_order
)
SELECT 'PAY_HMO_CR', 'HMO Payable', 'HMO', 'CREDIT', coa.id, 70
FROM chart_of_accounts coa
WHERE coa.account_code = '2120'
ON DUPLICATE KEY UPDATE
    rule_name = VALUES(rule_name),
    source_code = VALUES(source_code),
    entry_side = VALUES(entry_side),
    chart_account_id = VALUES(chart_account_id),
    sort_order = VALUES(sort_order);

INSERT INTO pension_pfas (pfa_name, pfa_code) VALUES
('Default PFA', 'DEFAULT_PFA')
ON DUPLICATE KEY UPDATE pfa_name = VALUES(pfa_name);

INSERT INTO pension_schemes (
    scheme_name,
    scheme_code,
    employee_rate,
    employer_rate,
    pensionable_basis,
    effective_from
) VALUES
('Contributory Pension Scheme', 'CPS_STANDARD', 8.0000, 10.0000, 'PENSIONABLE_EARNINGS', '2026-01-01')
ON DUPLICATE KEY UPDATE scheme_name = VALUES(scheme_name);

INSERT INTO tax_schemes (
    scheme_name,
    scheme_code,
    calculation_method,
    effective_from
) VALUES
('Default PAYE 2026', 'PAYE_2026', 'BANDS', '2026-01-01')
ON DUPLICATE KEY UPDATE scheme_name = VALUES(scheme_name);

INSERT INTO tax_bands (tax_scheme_id, band_min, band_max, rate_percent, sequence_no)
SELECT ts.id, 0.00, 300000.00, 7.0000, 1
FROM tax_schemes ts
WHERE ts.scheme_code = 'PAYE_2026'
AND NOT EXISTS (
    SELECT 1 FROM tax_bands tb WHERE tb.tax_scheme_id = ts.id AND tb.sequence_no = 1
);

INSERT INTO tax_bands (tax_scheme_id, band_min, band_max, rate_percent, sequence_no)
SELECT ts.id, 300000.00, 600000.00, 11.0000, 2
FROM tax_schemes ts
WHERE ts.scheme_code = 'PAYE_2026'
AND NOT EXISTS (
    SELECT 1 FROM tax_bands tb WHERE tb.tax_scheme_id = ts.id AND tb.sequence_no = 2
);

INSERT INTO tax_bands (tax_scheme_id, band_min, band_max, rate_percent, sequence_no)
SELECT ts.id, 600000.00, NULL, 15.0000, 3
FROM tax_schemes ts
WHERE ts.scheme_code = 'PAYE_2026'
AND NOT EXISTS (
    SELECT 1 FROM tax_bands tb WHERE tb.tax_scheme_id = ts.id AND tb.sequence_no = 3
);

INSERT INTO hmo_providers (provider_name, provider_code) VALUES
('Default HMO Provider', 'DEFAULT_HMO')
ON DUPLICATE KEY UPDATE provider_name = VALUES(provider_name);

INSERT INTO hmo_plans (
    provider_id,
    plan_name,
    plan_code,
    employee_contribution,
    employer_contribution
)
SELECT hp.id, 'Standard Plan', 'STANDARD_PLAN', 5000.00, 5000.00
FROM hmo_providers hp
WHERE hp.provider_code = 'DEFAULT_HMO'
AND NOT EXISTS (
    SELECT 1 FROM hmo_plans plan WHERE plan.plan_code = 'STANDARD_PLAN'
);
