<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$db = getDB();
$filename = 'resort_backup_' . date('Y-m-d_His') . '.sql';

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');

$tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

echo "-- DavaoResorts Database Backup\n";
echo "-- Generated: " . date('Y-m-d H:i:s') . "\n";
echo "-- Database: " . DB_NAME . "\n\n";
echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

foreach ($tables as $table) {
    // Table structure
    $create = $db->query("SHOW CREATE TABLE `{$table}`")->fetch();
    echo "DROP TABLE IF EXISTS `{$table}`;\n";
    echo $create['Create Table'] . ";\n\n";

    // Table data
    $rows = $db->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($rows)) {
        $cols = '`' . implode('`, `', array_keys($rows[0])) . '`';
        echo "INSERT INTO `{$table}` ({$cols}) VALUES\n";
        $vals = [];
        foreach ($rows as $row) {
            $escaped = array_map(function($v) use ($db) {
                if ($v === null) return 'NULL';
                return "'" . addslashes($v) . "'";
            }, $row);
            $vals[] = '(' . implode(', ', $escaped) . ')';
        }
        echo implode(",\n", $vals) . ";\n\n";
    }
}

echo "SET FOREIGN_KEY_CHECKS=1;\n";
exit;
