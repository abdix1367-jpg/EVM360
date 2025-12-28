<?php
require_once __DIR__ . '/../bootstrap.php';

require_login();
require_role(['admin']);

$periods = db()->query("SELECT id, title FROM periods WHERE status='closed' ORDER BY id DESC")->fetchAll();
$period_id = (int)($_GET['period_id'] ?? ($periods[0]['id'] ?? 0));

$period = null;
if ($period_id) {
  $st = db()->prepare("SELECT * FROM periods WHERE id=?");
  $st->execute([$period_id]);
  $period = $st->fetch();
}

$rows = [];
if ($period_id) {
  $q = db()->prepare("
    SELECT u.full_name, u.username,
           ps.final_score, ps.behavior_score, ps.competency_score, ps.performance_score, ps.gap_self_vs_others
    FROM period_scores ps
    JOIN users u ON u.id=ps.user_id
    WHERE ps.period_id=?
    ORDER BY ps.final_score DESC, u.full_name
  ");
  $q->execute([$period_id]);
  $rows = $q->fetchAll();
}

$fontUrl = base_url('/public/assets/fonts/BNazanin.ttf');

ob_start(); ?>

<style>
/* ===== Pastel / Minimal UI - فقط ظاهر (بدون تغییر منطق) ===== */
.card.p-4{
  border: 1px solid rgba(0,0,0,.06) !important;
  border-radius: 18px !important;
  box-shadow: 0 14px 34px rgba(0,0,0,.06) !important;
  background:
    radial-gradient(900px 260px at 85% 12%, rgba(173,216,230,.18), rgba(0,0,0,0)),
    radial-gradient(900px 260px at 10% 88%, rgba(255,182,193,.16), rgba(0,0,0,0)),
    radial-gradient(900px 260px at 25% 8%, rgba(221,214,254,.16), rgba(0,0,0,0)),
    #fff !important;
}

/* عنوان بالا */
.card.p-4 .fw-bold:first-child{
  font-size: 1.15rem;
  letter-spacing: .2px;
}

/* HR نرم */
hr{
  border-top: 1px dashed rgba(0,0,0,.16) !important;
  opacity: 1 !important;
}

/* ورودی/دراپ‌داون */
.form-control, .form-select{
  border-radius: 14px !important;
  border: 1px solid rgba(0,0,0,.12) !important;
  background: rgba(255,255,255,.92) !important;
  box-shadow: none !important;
}
.form-control:focus, .form-select:focus{
  border-color: rgba(99,102,241,.45) !important;
  box-shadow: 0 0 0 .18rem rgba(99,102,241,.12) !important;
}

/* دکمه‌ها */
.btn{
  border-radius: 14px !important;
  font-weight: 700;
  transition: transform .12s ease, box-shadow .12s ease, filter .12s ease;
}
.btn:hover{
  transform: translateY(-1px);
  box-shadow: 0 10px 22px rgba(0,0,0,.10);
  filter: brightness(1.01);
}
.btn:active{ transform: translateY(0px); }

.btn-primary{
  border: 0 !important;
  background: linear-gradient(90deg, rgba(99,102,241,.92), rgba(168,85,247,.82)) !important;
}
.btn-outline-secondary{
  border-color: rgba(71,84,103,.25) !important;
  color: rgba(71,84,103,.95) !important;
  background: rgba(71,84,103,.05) !important;
}
.btn-outline-secondary:hover{
  background: rgba(71,84,103,.08) !important;
}

/* جدول: شکیل و مینیمال */
.table-responsive{
  border-radius: 16px;
  overflow: hidden;
  border: 1px solid rgba(0,0,0,.06);
  background: rgba(255,255,255,.80);
}
.table{
  margin-bottom: 0 !important;
}
.table thead th{
  background: rgba(255,255,255,.92) !important;
  color: #344054 !important;
  font-weight: 800 !important;
  border-bottom: 1px solid rgba(0,0,0,.08) !important;
  padding: 12px 12px !important;
  white-space: nowrap;
}
.table tbody td{
  border-top: 1px solid rgba(0,0,0,.06) !important;
  padding: 12px 12px !important;
  vertical-align: middle;
}
.table tbody tr{
  transition: background .12s ease;
}
.table tbody tr:hover{
  background: rgba(173,216,230,.12) !important;
}

/* جدول border مثل bootstrap bordered خیلی خشنه → نرمش می‌کنیم */
.table-bordered > :not(caption) > * > *{
  border-color: rgba(0,0,0,.08) !important;
}

/* badge و متن کمکی */
.muted{ color:#667085 !important; }

/* وقتی پرینت می‌گیریم، این استایل‌ها دخالت نکنه */
@media print{
  .card.p-4{ box-shadow:none !important; background:#fff !important; }
  .table-responsive{ border:0 !important; }
}
</style>

<div class="card p-4">

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="fw-bold">گزارش دوره</div>

    <!-- مهم: type=button -->
    <button type="button" class="btn btn-primary no-print" onclick="printReport()">
      چاپ / ذخیره PDF
    </button>
  </div>

  <hr class="no-print">

  <form class="row g-2 no-print" method="get">
    <div class="col-md-9">
      <select class="form-select" name="period_id" onchange="this.form.submit()">
        <?php foreach($periods as $p): ?>
          <option value="<?= (int)$p['id'] ?>" <?= ((int)$p['id']===$period_id)?'selected':'' ?>>
            <?= e($p['title']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn btn-outline-secondary w-100">نمایش</button>
    </div>
  </form>

  <!-- این قسمت دقیقاً چیزی است که چاپ می‌شود -->
  <div id="printArea" class="mt-3">
    <div class="fw-bold">دوره: <?= e($period['title'] ?? '—') ?></div>

    <div class="table-responsive mt-3">
      <table class="table table-bordered align-middle">
        <thead>
          <tr>
            <th>نام</th>
            <th>نام کاربری</th>
            <th>نمره نهایی از ۱۰۰</th>
            <th>رفتاری</th>
            <th>شایستگی</th>
            <th>عملکردی</th>
            <th>شکاف خود/دیگران</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($rows as $r): ?>
            <tr>
              <td><?= e($r['full_name']) ?></td>
              <td><?= e($r['username']) ?></td>
              <td class="fw-bold"><?= $r['final_score']!==null ? number_format((float)$r['final_score'],2) : '—' ?></td>
              <td><?= $r['behavior_score']!==null ? number_format((float)$r['behavior_score'],2) : '—' ?></td>
              <td><?= $r['competency_score']!==null ? number_format((float)$r['competency_score'],2) : '—' ?></td>
              <td><?= $r['performance_score']!==null ? number_format((float)$r['performance_score'],2) : '—' ?></td>
              <td><?= $r['gap_self_vs_others']!==null ? number_format((float)$r['gap_self_vs_others'],2) : '—' ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if(empty($rows)): ?>
            <tr><td colspan="7" class="muted">—</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
function printReport(){
  // محتوای قابل چاپ
  const content = document.getElementById('printArea').innerHTML;

  // iframe مخفی
  let iframe = document.getElementById('print_iframe');
  if (!iframe) {
    iframe = document.createElement('iframe');
    iframe.id = 'print_iframe';
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);
  }

  const doc = iframe.contentWindow.document;

  doc.open();
  doc.write(`
    <!doctype html>
    <html lang="fa" dir="rtl">
    <head>
      <meta charset="utf-8">
      <title>چاپ گزارش</title>

      <style>
        @font-face {
          font-family: 'BNazanin';
          src: url('<?= e($fontUrl) ?>') format('truetype');
          font-weight: normal;
          font-style: normal;
        }

        body {
          font-family: 'BNazanin', Tahoma, Arial, sans-serif;
          font-size: 16px;
          line-height: 1.9;
          background: #fff;
          -webkit-print-color-adjust: exact;
          print-color-adjust: exact;
        }

        table { width:100%; border-collapse: collapse; }
        th, td { border:1px solid #333; padding:6px 8px; vertical-align: middle; }
        th { font-weight:700; }

        @page { margin: 12mm; }
        tr { page-break-inside: avoid; }
      </style>
    </head>
    <body>
      ${content}
    </body>
    </html>
  `);
  doc.close();

  // چاپ
  iframe.onload = function(){
    try {
      iframe.contentWindow.focus();
      iframe.contentWindow.print();
    } catch (e) {
      alert('چاپ توسط مرورگر مسدود شد. لطفاً از Ctrl+P استفاده کنید.');
    }
  };
}
</script>

<?php
$content=ob_get_clean();
$title="گزارش‌ها";
$tab='admin_reports';
include ROOT_PATH . '/public/_layout.php';
