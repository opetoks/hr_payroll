<?php

declare(strict_types=1);

function audit_log(string $module, string $action, ?string $reference = null, array $oldValues = array(), array $newValues = array()): void
{
    $db = database_connection();
    if (!$db) {
        return;
    }

    try {
        $db->query(
            'INSERT INTO audit_logs (
                module_code,
                action_name,
                reference_code,
                old_values_json,
                new_values_json,
                performed_by,
                performed_ip,
                created_at
            ) VALUES (
                :module_code,
                :action_name,
                :reference_code,
                :old_values_json,
                :new_values_json,
                :performed_by,
                :performed_ip,
                NOW()
            )'
        );
        $db->bind(':module_code', $module);
        $db->bind(':action_name', $action);
        $db->bind(':reference_code', $reference);
        $db->bind(':old_values_json', $oldValues ? json_encode($oldValues, JSON_THROW_ON_ERROR) : null);
        $db->bind(':new_values_json', $newValues ? json_encode($newValues, JSON_THROW_ON_ERROR) : null);
        $db->bind(':performed_by', current_user_id());
        $db->bind(':performed_ip', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $db->execute();
    } catch (Throwable) {
        // Audit logging should never break core payroll data entry.
    }
}
