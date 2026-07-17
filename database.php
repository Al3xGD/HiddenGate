<?php
require_once __DIR__ . '/config.php';

function db_init() {
    $db = getDb();
    if (!$db) die("No DB connection");
    $db->query("CREATE TABLE IF NOT EXISTS agents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(64) NOT NULL UNIQUE,
        hostname VARCHAR(128) NOT NULL DEFAULT '',
        username VARCHAR(64) NOT NULL DEFAULT '',
        ip_address VARCHAR(45) NOT NULL DEFAULT '',
        os_info VARCHAR(256) NOT NULL DEFAULT '',
        status VARCHAR(20) NOT NULL DEFAULT 'connected',
        last_checkin DATETIME DEFAULT NULL,
        created DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS commands (
        id INT AUTO_INCREMENT PRIMARY KEY,
        agent_id INT NOT NULL,
        command TEXT NOT NULL,
        type VARCHAR(32) NOT NULL DEFAULT 'cmd',
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        response TEXT DEFAULT NULL,
        created DATETIME DEFAULT CURRENT_TIMESTAMP,
        responded DATETIME DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS agent_files (
        id INT AUTO_INCREMENT PRIMARY KEY,
        agent_id INT NOT NULL,
        file_name VARCHAR(256) NOT NULL,
        file_size BIGINT DEFAULT 0,
        content LONGBLOB DEFAULT NULL,
        uploaded DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

    return $db;
}

function db_get_agents() {
    $db = getDb();
    return $db->query("SELECT * FROM agents ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
}

function db_add_agent($name) {
    $db = getDb();
    $name = $db->real_escape_string($name);
    $res = $db->query("SELECT COUNT(*) as c FROM agents WHERE name='$name'");
    if (!$res) return false;
    $row = $res->fetch_assoc();
    if ($row && $row['c'] > 0) return false;

    $host = $db->real_escape_string($_GET['host'] ?? '');
    $user = $db->real_escape_string($_GET['user'] ?? '');
    $ip = $db->real_escape_string($_GET['ip'] ?? '');
    $os = $db->real_escape_string($_GET['os'] ?? '');

    $db->query("INSERT INTO agents (name, hostname, username, ip_address, os_info, last_checkin) VALUES ('$name', '$host', '$user', '$ip', '$os', NOW())");

    return $db->insert_id;
}

function db_get_agent_by_name($name) {
    return getDb()->query("SELECT * FROM agents WHERE name='$name'")->fetch_assoc();
}

function db_get_agent_by_id($id) {
    return getDb()->query("SELECT * FROM agents WHERE id=$id")->fetch_assoc();
}

function db_get_pending_commands($agent_id) {
    return getDb()->query("SELECT id, type, command FROM commands WHERE agent_id=$agent_id AND status='pending' ORDER BY id LIMIT 1")->fetch_assoc();
}

function db_complete_command($cmd_id, $response) {
    $db = getDb();
    $resp = $db->escape_string($response);
    return $db->query("UPDATE commands SET status='completed', response='$resp', responded=NOW() WHERE id=$cmd_id");
}

function db_add_command($agent_id, $command, $type = 'cmd') {
    $db = getDb();
    $cmd = $db->escape_string($command);
    return $db->query("INSERT INTO commands (agent_id, command, type) VALUES ($agent_id, '$cmd', '$type')") ? $db->insert_id : 0;
}
