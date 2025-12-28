<?php
require_once __DIR__ . '/../app/core/view.php';
require_once __DIR__ . '/../app/core/auth.php';
$u = current_user();
$fontUrl = base_url('/public/assets/fonts/BNazanin.ttf');

function is_active_tab(string $current, string $name): string {
  return $current === $name ? 'active' : '';
}

$tab = $tab ?? '';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($title ?? 'سامانه ارزیابی ۳۶۰') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">

  <style>
    @font-face {
      font-family:'BNazanin';
      src:url('<?= e($fontUrl) ?>') format('truetype');
      font-weight:normal;
      font-style:normal;
    }

    body{
      background:#f6f7f9;
      font-family:'BNazanin',Tahoma,Arial,sans-serif;
      font-size:16px;
      line-height:1.9;
      color:#344054;
    }

    /* ===== Container ===== */
    .container{ max-width:1200px; }

    /* ===== Navbar بالا ===== */
    .navbar{
      border-radius:18px;
      background:
        radial-gradient(800px 240px at 90% 20%, rgba(173,216,230,.25), transparent),
        radial-gradient(800px 240px at 10% 80%, rgba(255,182,193,.20), transparent),
        linear-gradient(180deg,#ffffff,#fbfbff);
      border:1px solid rgba(0,0,0,.06);
      box-shadow:0 10px 24px rgba(0,0,0,.05);
    }

    .navbar-brand{
      font-weight:800;
      font-size:1.15rem;
      letter-spacing:.3px;
    }

    /* ===== تب‌های بالا ===== */
    .top-tabs{
      gap:6px;
      flex-wrap:wrap;
    }

    .top-tabs .nav-link{
      border-radius:999px;
      padding:.42rem .85rem;
      font-weight:700;
      color:#475467;
      background:rgba(99,102,241,.06);
      border:1px solid rgba(99,102,241,.12);
      transition:all .15s ease;
    }

    .top-tabs .nav-link:hover{
      background:rgba(99,102,241,.12);
      transform:translateY(-1px);
    }

    .top-tabs .nav-link.active{
      color:#fff !important;
      border:0;
      background:linear-gradient(90deg, rgba(99,102,241,.95), rgba(168,85,247,.85));
      box-shadow:0 8px 18px rgba(99,102,241,.35);
    }

    /* ===== کارت‌ها ===== */
    .card{
      border:1px solid rgba(0,0,0,.06);
      border-radius:18px;
      box-shadow:0 14px 34px rgba(0,0,0,.06);
      background:#fff;
    }

    /* ===== دکمه‌ها ===== */
    .btn{
      border-radius:14px;
      font-weight:700;
      transition:all .12s ease;
    }

    .btn:hover{
      transform:translateY(-1px);
      box-shadow:0 10px 22px rgba(0,0,0,.10);
    }

    .btn-primary{
      border:0;
      background:linear-gradient(90deg, rgba(99,102,241,.95), rgba(168,85,247,.85));
    }

    .btn-outline-secondary{
      border-color:rgba(71,84,103,.25);
      background:rgba(71,84,103,.05);
      color:#475467;
    }

    /* ===== فرم‌ها ===== */
    .form-control, .form-select{
      border-radius:14px;
      border:1px solid rgba(0,0,0,.12);
      background:#fff;
    }

    .form-control:focus, .form-select:focus{
      border-color:rgba(99,102,241,.45);
      box-shadow:0 0 0 .18rem rgba(99,102,241,.12);
    }

    /* ===== Badge ===== */
    .badge-status{
      font-size:.85rem;
      padding:.4rem .75rem;
      border-radius:999px;
    }

    .muted{ color:#667085; }

    /* ===== Print ===== */
    @media print{
      @page{ margin:12mm; }

      html, body{
        background:#fff !important;
        font-family:'BNazanin',Tahoma,Arial,sans-serif !important;
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
      }

      .navbar, .top-tabs, .btn, a, form, .no-print{ display:none !important; }

      .card{
        box-shadow:none !important;
        border:1px solid #ddd !important;
      }

      table{ width:100%; border-collapse:collapse; }
      th, td{ border:1px solid #444; padding:6px 8px; }
      tr{ page-break-inside:avoid; }
    }
  </style>
</head>
<body>

<div class="container py-3">

  <!-- ===== Navbar ===== -->
  <nav class="navbar px-3 mb-3">
    <div class="container-fluid px-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
      <a class="navbar-brand" href="<?= e(base_url('/public/index.php')) ?>">سامانه ارزیابی ۳۶۰</a>

      <?php if($u): ?>
        <div class="d-flex align-items-center gap-2">
          <span class="muted">سلام <?= e($u['full_name']) ?></span>
          <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('/public/logout.php')) ?>">خروج</a>
        </div>
      <?php endif; ?>
    </div>
  </nav>

  <!-- ===== Tabs ===== -->
  <?php if($u): ?>
    <div class="card p-2 mb-4">
      <ul class="nav nav-pills top-tabs m-0">
        <?php if(($u['role'] ?? '') === 'admin'): ?>
          <li class="nav-item"><a class="nav-link <?= is_active_tab($tab,'admin_dashboard') ?>" href="<?= e(base_url('/public/admin/index.php')) ?>">داشبورد</a></li>
          <li class="nav-item"><a class="nav-link <?= is_active_tab($tab,'admin_periods') ?>" href="<?= e(base_url('/public/admin/periods.php')) ?>">دوره‌ها</a></li>
          <li class="nav-item"><a class="nav-link <?= is_active_tab($tab,'admin_users') ?>" href="<?= e(base_url('/public/admin/users.php')) ?>">کاربران</a></li>
          <li class="nav-item"><a class="nav-link <?= is_active_tab($tab,'admin_reports') ?>" href="<?= e(base_url('/public/admin/reports.php')) ?>">گزارش‌ها</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link <?= is_active_tab($tab,'user_dashboard') ?>" href="<?= e(base_url('/public/dashboard.php')) ?>">داشبورد</a></li>
          <li class="nav-item"><a class="nav-link <?= is_active_tab($tab,'user_profile') ?>" href="<?= e(base_url('/public/profile.php')) ?>">تغییر رمز</a></li>
        <?php endif; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?= $content ?? '' ?>

</div>
</body>
</html>
