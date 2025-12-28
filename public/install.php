<?php
require_once __DIR__ . '/../app/core/db.php';

$sqlFile = __DIR__ . '/../database/install.sql';
if (!file_exists($sqlFile)) { die("install.sql not found"); }

try {
  $cfg = require __DIR__ . '/../config.php';
  $dbName = $cfg['db']['name'];

  $pdo = db_server();

  $pdo->exec("DROP DATABASE IF EXISTS `$dbName`;");
  $pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;");
  $pdo->exec("USE `$dbName`;");

  $sql = file_get_contents($sqlFile);
  $pdo->exec($sql);

  // ادمین
  $adminHash = password_hash("Admin@12345", PASSWORD_DEFAULT);
  $pdo->prepare("INSERT INTO users(username, full_name, role, level, manager_id, password_hash, is_active, created_at)
                 VALUES('admin','ادمین','admin','manager',NULL,?,1,NOW())")
      ->execute([$adminHash]);

  // دوره نمونه (پیش‌فرض)
  $pdo->prepare("INSERT INTO periods(title, status, created_at) VALUES('دوره نمونه','default',NOW())")->execute();
  $periodId = (int)$pdo->lastInsertId();

  // اوزان پیش‌فرض
  $pdo->prepare("INSERT INTO period_category_weights(period_id, category, weight) VALUES(?,?,?)")->execute([$periodId,'behavior',0.33]);
  $pdo->prepare("INSERT INTO period_category_weights(period_id, category, weight) VALUES(?,?,?)")->execute([$periodId,'competency',0.33]);
  $pdo->prepare("INSERT INTO period_category_weights(period_id, category, weight) VALUES(?,?,?)")->execute([$periodId,'performance',0.34]);

  $defaults = [['self',0.10],['manager',0.40],['peer',0.25],['subordinate',0.25]];
  $st = $pdo->prepare("INSERT INTO period_evaluator_weights(period_id, relation_type, weight) VALUES(?,?,?)");
  foreach($defaults as [$rt,$w]) $st->execute([$periodId,$rt,$w]);

  echo "نصب انجام شد";
} catch (Throwable $e) {
  echo "خطا: " . htmlspecialchars($e->getMessage());
}
