<?php
// membuat database sqlite sementara dari data/schema.sql (khusus untuk pengujian otomatis)
// di komputer sendiri tetap pakai MySQL, file ini tidak dipakai
$sql = file_get_contents(__DIR__ . '/../data/schema.sql');
$sql = str_replace('INT AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
$sql = str_replace(') ENGINE=InnoDB;', ');', $sql);
$pdo = new PDO('sqlite:' . getenv('DB_PATH'));
$pdo->exec($sql);
echo "Database uji dibuat.\n";
