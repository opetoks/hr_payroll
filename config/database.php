<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/config/Database.php';

function database_connection(): ?Database
{
    static $database = null;
    static $booted = false;

    if ($booted) {
        return $database;
    }

    $booted = true;
    $database = new Database(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if (!$database->isConnected()) {
        $database = null;
    }

    return $database;
}
