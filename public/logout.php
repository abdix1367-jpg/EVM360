<?php
require_once __DIR__ . '/../app/core/auth.php';
require_once __DIR__ . '/../app/core/view.php';
logout();
redirect('/public/login.php');
