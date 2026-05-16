<?php

function concerns_column_exists($conn, $column)
{
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'concerns' AND COLUMN_NAME = ?"
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('s', $column);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return isset($row['c']) && (int) $row['c'] > 0;
}

function ensure_concerns_schema($conn)
{
    $tableCheck = $conn->query("SHOW TABLES LIKE 'concerns'");
    if (!$tableCheck || $tableCheck->num_rows === 0) {
        return;
    }

    $alters = [
        'title' => "ALTER TABLE concerns ADD COLUMN title VARCHAR(150) NOT NULL DEFAULT 'Concern Report' AFTER user_id",
        'priority' => "ALTER TABLE concerns ADD COLUMN priority ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium' AFTER description",
        'is_anonymous' => "ALTER TABLE concerns ADD COLUMN is_anonymous TINYINT(1) NOT NULL DEFAULT 0 AFTER priority",
        'admin_response' => "ALTER TABLE concerns ADD COLUMN admin_response TEXT NULL AFTER status",
        'updated_at' => "ALTER TABLE concerns ADD COLUMN updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
        'is_ferpa' => "ALTER TABLE concerns ADD COLUMN is_ferpa TINYINT(1) NOT NULL DEFAULT 0 AFTER is_anonymous",
        'ferpa_stage' => "ALTER TABLE concerns ADD COLUMN ferpa_stage VARCHAR(50) NULL AFTER is_ferpa",
        'incident_date' => "ALTER TABLE concerns ADD COLUMN incident_date DATE NULL AFTER ferpa_stage",
        'alleged_violation' => "ALTER TABLE concerns ADD COLUMN alleged_violation VARCHAR(120) NULL AFTER incident_date",
        'records_involved' => "ALTER TABLE concerns ADD COLUMN records_involved TEXT NULL AFTER alleged_violation",
        'desired_remedy' => "ALTER TABLE concerns ADD COLUMN desired_remedy TEXT NULL AFTER records_involved",
    ];

    foreach ($alters as $column => $sql) {
        if (!concerns_column_exists($conn, $column)) {
            @$conn->query($sql);
        }
    }
}