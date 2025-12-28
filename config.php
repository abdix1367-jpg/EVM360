<?php
// config.php - XAMPP READY
return [
  'db' => [
    'host' => 'localhost',
    'name' => 'hr360',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4',
  ],
  'app' => [
    // اگر پروژه داخل htdocs/hr360_php هست
    'base_url' => '/hr360_php',

    // اگر مستقیم داخل htdocs هست، اینو بذار:
    // 'base_url' => '',

    'session_name' => 'HR360SESS',
  ],
];
