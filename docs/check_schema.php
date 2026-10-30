<?php
require 'config/database.php';
$db = db();

echo "--- REFERENCES TO USERS ---\n";
$stmt = $db->query("SELECT TABLE_NAME, COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA = 'puxirum_v2' AND REFERENCED_TABLE_NAME = 'users'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
