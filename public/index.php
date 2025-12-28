<?php
require_once __DIR__ . '/../app/core/auth.php';
require_once __DIR__ . '/../app/core/view.php';

require_login();
$u = current_user();

if ($u && ($u['role'] ?? '') === 'admin') {
  redirect('/public/admin/index.php');
} else {
  redirect('/public/dashboard.php');
}
