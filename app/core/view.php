<?php
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function base_url(string $path=''): string {
  $cfg = require __DIR__ . '/../../config.php';
  $b = rtrim($cfg['app']['base_url'], '/');
  return $b . $path;
}

function redirect(string $path): void {
  header("Location: " . base_url($path));
  exit;
}
