<?php
$DB_HOST = '127.0.0.1';
$DB_PORT = 3306;
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'c2_server';

define('C2_PASS', 'Y0urC2P@ss!');
define('UPLOAD_DIR', __DIR__ . '/uploads');

function getDb() {
    static $db = null;
    if ($db !== null) return $db;
    global $DB_HOST, $DB_PORT, $DB_USER, $DB_PASS, $DB_NAME;

    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);
    if ($db->connect_error) {
        $tmp = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, null, $DB_PORT);
        if ($tmp->connect_error) {
            die("MySQL: " . $tmp->connect_error);
        }
        $tmp->query("CREATE DATABASE IF NOT EXISTS `$DB_NAME`");
        $tmp->close();
        $db = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);
        if ($db->connect_error) die("MySQL: " . $db->connect_error);
    }
    $db->set_charset('utf8mb4');
    return $db;
}
