<?php
require_once __DIR__ . '/../bootstrap.php';

require_login();
require_role(['admin']);

function period_badge(string $s): array {
  return match($s) {
    'default' => ['پیش‌فرض','secondary'],
    'open' => ['باز','primary'],
    'closed' => ['بسته','success'],
    default => ['—','secondary']
  };
}

// KPI ها
$totalUsers   = (int)db()->query("SELECT COUNT(*) c FROM users WHERE role='employee'")->fetch()['c'];
$activeUsers  = (int)db()->query("SELECT COUNT(*) c FROM users WHERE role='employee' AND is_active=1")->fetch()['c'];

$totalPeriods = (int)db()->query("SELECT COUNT(*) c FROM periods")->fetch()['c'];
$openPeriods  = (int)db()->query("SELECT COUNT(*) c FROM periods WHERE status='open'")->fetch()['c'];
$closedPeriods= (int)db()->query("SELECT COUNT(*) c FROM periods WHERE status='closed'")->fetch()['c'];
$defaultPeriods= (int)db()->query("SELECT COUNT(*) c FROM periods WHERE status='default'")->fetch()['c'];

// آخرین دوره‌ها
$latestPeriods = db()->query("SELECT * FROM periods ORDER BY id DESC LIMIT 8")->fetchAll();

// تکمیل ارزیابی‌ها (در کل، برای نمایش خوشگل)
$respTotal = (int)db()->query("SELECT COUNT(*) c FROM responses")->fetch()['c'];
$respSubmitted = (int)db()->query("SELECT COUNT(*) c FROM responses WHERE status='submitted'")->fetch()['c'];
$completion = ($respTotal > 0) ? (int)round(($respSubmitted / $respTotal) * 100) : 0;

ob_start(); ?>
<style>
  /* فقط برای همین صفحه */
  .pastel-hero{
    background:
      radial-gradient(900px 380px at 80% 20%, rgba(255, 182, 193, .35), rgba(0,0,0,0)),
      radial-gradient(900px 380px at 20% 80%, rgba(173, 216, 230, .35), rgba(0,0,0,0)),
      radial-gradient(900px 380px at 10% 10%, rgba(221, 214, 254, .35), rgba(0,0,0,0)),
      linear-gradient(180deg, #ffffff 0%, #fbfbff 100%);
    border-radius: 18px;
    border: 1px solid rgba(0,0,0,.06);
  }
  .kpi-card{
    border-radius: 18px;
    border: 1px solid rgba(0,0,0,.06);
    box-shadow: 0 10px 26px rgba(0,0,0,.06);
    overflow:hidden;
  }
  .kpi-top{
    height: 10px;
    opacity: .9;
  }
  .kpi-num{
    font-size: 2rem;
    font-weight: 800;
    letter-spacing: .2px;
  }
  .kpi-label{ color:#667085; }
  .pill{
    border-radius: 999px;
    padding: .35rem .75rem;
    border: 1px solid rgba(0,0,0,.06);
    background: rgba(255,255,255,.75);
  }
  .quick-btn{
    border-radius: 16px;
    border: 1px solid rgba(0,0,0,.06);
    box-shadow: 0 10px 26px rgba(0,0,0,.05);
    transition: transform .12s ease, box-shadow .12s ease;
    text-decoration:none;
  }
  .quick-btn:hover{
    transform: translateY(-2px);
    box-shadow: 0 14px 32px rgba(0,0,0,.08);
  }
  .icon-badge{
    width: 44px; height: 44px;
    border-radius: 14px;
    display:flex; align-items:center; justify-content:center;
    border: 1px solid rgba(0,0,0,.06);
    background: rgba(255,255,255,.65);
  }
  .progress{
    height: 12px;
    border-radius: 999px;
    background: rgba(0,0,0,.06);
  }
  .progress-bar{
    border-radius: 999px;
  }
</style>

<div class="pastel-hero p-4 mb-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <div class="fw-bold" style="font-size:1.35rem;">داشبورد مدیریت</div>
      <div class="muted">نمای کلی وضعیت سامانه و دسترسی سریع</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <span class="pill">تکمیل فرم‌ها: <b><?= (int)$completion ?>%</b></span>
      <span class="pill">دوره‌های باز: <b><?= (int)$openPeriods ?></b></span>
      <span class="pill">کاربران فعال: <b><?= (int)$activeUsers ?></b></span>
    </div>
  </div>

  <div class="mt-3">
    <div class="progress">
      <div class="progress-bar" role="progressbar" style="width: <?= (int)$completion ?>%"></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- KPI cards -->
  <div class="col-md-3">
    <div class="kpi-card bg-white">
      <div class="kpi-top" style="background: linear-gradient(90deg, rgba(255, 99, 132, .55), rgba(255, 159, 64, .55));"></div>
      <div class="p-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="kpi-label">کل کاربران</div>
            <div class="kpi-num"><?= (int)$totalUsers ?></div>
          </div>
          <div class="icon-badge" style="background: rgba(255, 182, 193, .35);">
            <!-- user icon -->
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
              <path d="M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4Z" stroke="currentColor" stroke-width="2"/>
              <path d="M4 20a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
          </div>
        </div>
        <div class="muted">فعال: <?= (int)$activeUsers ?></div>
      </div>
    </div>
  </div>

  <div class="col-md-3">
    <div class="kpi-card bg-white">
      <div class="kpi-top" style="background: linear-gradient(90deg, rgba(54, 162, 235, .55), rgba(75, 192, 192, .55));"></div>
      <div class="p-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="kpi-label">کل دوره‌ها</div>
            <div class="kpi-num"><?= (int)$totalPeriods ?></div>
          </div>
          <div class="icon-badge" style="background: rgba(173, 216, 230, .35);">
            <!-- calendar icon -->
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
              <path d="M8 3v3M16 3v3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              <path d="M4 8h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              <path d="M6 6h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="2"/>
            </svg>
          </div>
        </div>
        <div class="muted">پیش‌فرض: <?= (int)$defaultPeriods ?> | بسته: <?= (int)$closedPeriods ?></div>
      </div>
    </div>
  </div>

  <div class="col-md-3">
    <div class="kpi-card bg-white">
      <div class="kpi-top" style="background: linear-gradient(90deg, rgba(153, 102, 255, .55), rgba(255, 205, 86, .55));"></div>
      <div class="p-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="kpi-label">دوره‌های باز</div>
            <div class="kpi-num"><?= (int)$openPeriods ?></div>
          </div>
          <div class="icon-badge" style="background: rgba(221, 214, 254, .45);">
            <!-- bolt icon -->
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
              <path d="M13 2 3 14h8l-1 8 10-12h-8l1-8Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
            </svg>
          </div>
        </div>
        <div class="muted">برای شروع ارزیابی‌ها</div>
      </div>
    </div>
  </div>

  <div class="col-md-3">
    <div class="kpi-card bg-white">
      <div class="kpi-top" style="background: linear-gradient(90deg, rgba(255, 159, 64, .55), rgba(255, 99, 132, .55));"></div>
      <div class="p-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="kpi-label">فرم‌های ثبت نهایی</div>
            <div class="kpi-num"><?= (int)$respSubmitted ?></div>
          </div>
          <div class="icon-badge" style="background: rgba(255, 205, 86, .35);">
            <!-- check icon -->
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
              <path d="M20 6 9 17l-5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </div>
        </div>
        <div class="muted">کل فرم‌ها: <?= (int)$respTotal ?></div>
      </div>
    </div>
  </div>

  <!-- Quick actions -->
  <div class="col-lg-5">
    <div class="card p-4">
      <div class="fw-bold mb-3">دسترسی سریع</div>

      <div class="row g-3">
        <div class="col-6">
          <a class="quick-btn d-block p-3 bg-white" href="<?= e(base_url('/public/admin/periods.php')) ?>">
            <div class="d-flex align-items-center gap-2">
              <div class="icon-badge" style="background: rgba(186, 230, 253, .55);">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                  <path d="M8 7h8M8 11h8M8 15h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <path d="M6 3h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="2"/>
                </svg>
              </div>
              <div>
                <div class="fw-bold">مدیریت دوره‌ها</div>
                <div class="muted">تعریف/باز/بسته</div>
              </div>
            </div>
          </a>
        </div>

        <div class="col-6">
          <a class="quick-btn d-block p-3 bg-white" href="<?= e(base_url('/public/admin/users.php')) ?>">
            <div class="d-flex align-items-center gap-2">
              <div class="icon-badge" style="background: rgba(187, 247, 208, .55);">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <path d="M9 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4Z" stroke="currentColor" stroke-width="2"/>
                  <path d="M22 21v-2a4 4 0 0 0-3-3.87" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
              </div>
              <div>
                <div class="fw-bold">کاربران</div>
                <div class="muted">تعریف و ساختار</div>
              </div>
            </div>
          </a>
        </div>

        <div class="col-6">
          <a class="quick-btn d-block p-3 bg-white" href="<?= e(base_url('/public/admin/reports.php')) ?>">
            <div class="d-flex align-items-center gap-2">
              <div class="icon-badge" style="background: rgba(254, 202, 202, .55);">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                  <path d="M4 19V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14" stroke="currentColor" stroke-width="2"/>
                  <path d="M4 19a2 2 0 0 0 2 2h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <path d="M8 7h8M8 11h8M8 15h5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
              </div>
              <div>
                <div class="fw-bold">گزارش‌ها</div>
                <div class="muted">چاپ/ذخیره PDF</div>
              </div>
            </div>
          </a>
        </div>

        <div class="col-6">
          <a class="quick-btn d-block p-3 bg-white" href="<?= e(base_url('/public/admin/periods.php')) ?>">
            <div class="d-flex align-items-center gap-2">
              <div class="icon-badge" style="background: rgba(233, 213, 255, .55);">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                  <path d="M12 20h9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                </svg>
              </div>
              <div>
                <div class="fw-bold">شروع سریع</div>
                <div class="muted">تعریف دوره جدید</div>
              </div>
            </div>
          </a>
        </div>
      </div>

      <div class="mt-3 muted">
        نکته: برای اجرای ارزیابی‌ها، دوره را «باز» کنید و تخصیص‌ها را تولید کنید.
      </div>
    </div>
  </div>

  <!-- Latest periods -->
  <div class="col-lg-7">
    <div class="card p-4">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="fw-bold">آخرین دوره‌ها</div>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('/public/admin/periods.php')) ?>">مشاهده همه</a>
      </div>

      <div class="table-responsive mt-3">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>عنوان</th>
              <th>وضعیت</th>
              <th class="text-end"></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach($latestPeriods as $p): [$t,$c]=period_badge($p['status']); ?>
            <tr>
              <td><?= e($p['title']) ?></td>
              <td><span class="badge badge-status text-bg-<?= e($c) ?>"><?= e($t) ?></span></td>
              <td class="text-end">
                <a class="btn btn-sm btn-primary" href="<?= e(base_url('/public/admin/period_edit.php?id='.(int)$p['id'].'&section=settings')) ?>">
                  ورود
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if(empty($latestPeriods)): ?>
            <tr><td colspan="3" class="muted">—</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<?php
$content=ob_get_clean();
$title="داشبورد مدیریت";
$tab='admin_dashboard';
include ROOT_PATH . '/public/_layout.php';
