<?php
require_once __DIR__ . '/db.php';

function start_session(): void {
  // اگر سشن قبلاً استارت شده، هیچ کاری نکن
  if (session_status() === PHP_SESSION_ACTIVE) {
    return;
  }

  // فقط وقتی سشن هنوز شروع نشده، اسم سشن رو ست کن
  $cfg = require __DIR__ . '/../../config.php';
  if (!headers_sent()) {
    session_name($cfg['app']['session_name']);
  }

  session_start();
}

function current_user(): ?array {
  start_session();
  return $_SESSION['user'] ?? null;
}

function require_login(): void {
  if (!current_user()) {
    header("Location: login.php");
    exit;
  }
}

function require_role(array $roles): void {
  $u = current_user();
  if (!$u || !in_array($u['role'], $roles, true)) {
    http_response_code(403);
    echo "403 Forbidden";
    exit;
  }
}

function login(string $username, string $password): bool {
  start_session();

  $stmt = db()->prepare(
    "SELECT id, username, full_name, role, password_hash, is_active
     FROM users
     WHERE username=? LIMIT 1"
  );
  $stmt->execute([$username]);
  $u = $stmt->fetch();

  if (!$u || !$u['is_active']) return false;
  if (!password_verify($password, $u['password_hash'])) return false;

  // جلوگیری از Session Fixation
  session_regenerate_id(true);

  $_SESSION['user'] = [
    'id' => (int)$u['id'],
    'username' => $u['username'],
    'full_name' => $u['full_name'],
    'role' => $u['role'],
  ];

  return true;
}

function logout(): void {
  start_session();

  $_SESSION = [];

  if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
      session_name(),
      '',
      time() - 42000,
      $params["path"],
      $params["domain"],
      $params["secure"],
      $params["httponly"]
    );
  }

  session_destroy();
}
