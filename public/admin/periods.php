<?php
require_once __DIR__ . '/../../app/core/auth.php';
require_once __DIR__ . '/../../app/core/view.php';
require_once __DIR__ . '/../../app/core/db.php';
require_once __DIR__ . '/../../app/core/csrf.php';

require_login(); require_role(['admin']);

$err = null;

function period_badge(string $s): array {
  return match($s) {
    'default' => ['پیش‌فرض','secondary'],
    'open' => ['باز','primary'],
    'closed' => ['بسته','success'],
    default => ['—','secondary']
  };
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();
  $action = $_POST['action'] ?? '';

  if ($action==='create') {
    $title = trim($_POST['title'] ?? '');
    if ($title==='') $err = 'عنوان دوره الزامی است';
    if (!$err) {
      db()->prepare("INSERT INTO periods(title, status, created_at) VALUES(?, 'default', NOW())")->execute([$title]);
      $pid = (int)db()->lastInsertId();

      db()->prepare("INSERT INTO period_category_weights(period_id, category, weight) VALUES(?,?,?)")->execute([$pid,'behavior',0.33]);
      db()->prepare("INSERT INTO period_category_weights(period_id, category, weight) VALUES(?,?,?)")->execute([$pid,'competency',0.33]);
      db()->prepare("INSERT INTO period_category_weights(period_id, category, weight) VALUES(?,?,?)")->execute([$pid,'performance',0.34]);

      $defaults = [['self',0.10],['manager',0.40],['peer',0.25],['subordinate',0.25]];
      $st = db()->prepare("INSERT INTO period_evaluator_weights(period_id, relation_type, weight) VALUES(?,?,?)");
      foreach($defaults as [$rt,$w]) $st->execute([$pid,$rt,$w]);
    }
  }

  if ($action==='update') {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    if ($id>0) {
      $p = db()->prepare("SELECT status FROM periods WHERE id=?");
      $p->execute([$id]);
      $st = $p->fetch()['status'] ?? null;

      if ($st === 'open') $err = 'در زمان باز بودن دوره، ویرایش مجاز نیست';
      else db()->prepare("UPDATE periods SET title=? WHERE id=?")->execute([$title,$id]);
    }
  }

  if ($action==='delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id>0) {
      $p = db()->prepare("SELECT status FROM periods WHERE id=?");
      $p->execute([$id]);
      $st = $p->fetch()['status'] ?? null;

      if ($st === 'open') $err = 'در زمان باز بودن دوره، حذف مجاز نیست';
      else {
        $has = db()->prepare("SELECT COUNT(*) c FROM assignments WHERE period_id=?");
        $has->execute([$id]);
        if ((int)$has->fetch()['c'] > 0) $err = 'این دوره دارای داده است و حذف نمی‌شود';
        else db()->prepare("DELETE FROM periods WHERE id=?")->execute([$id]);
      }
    }
  }
}

$periods = db()->query("SELECT * FROM periods ORDER BY id DESC")->fetchAll();

ob_start(); ?>

<style>
/* ===== Pastel UI (بدون تغییر ساختار) ===== */

/* کارت اصلی */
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

/* تیترها */
.fw-bold{
  letter-spacing: .2px;
}
.card.p-4 > .fw-bold.mb-3{
  font-size: 1.15rem;
}

/* فرم بالا (ایجاد دوره) */
form.row.g-2{
  background: rgba(255,255,255,.75);
  border: 1px solid rgba(0,0,0,.06);
  border-radius: 16px;
  padding: 10px;
}

/* ورودی‌ها */
.form-control, .form-select{
  border-radius: 14px !important;
  border: 1px solid rgba(0,0,0,.12) !important;
  background: rgba(255,255,255,.92) !important;
}
.form-control::placeholder{
  color: rgba(102,112,133,.85);
}
.form-control:focus, .form-select:focus{
  border-color: rgba(99,102,241,.45) !important;
  box-shadow: 0 0 0 .18rem rgba(99,102,241,.12) !important;
}

/* دکمه‌ها شکیل */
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
.btn:active{
  transform: translateY(0px);
}

/* دکمه‌ها رنگ پاستلی اما با کلاس‌های فعلی */
.btn-primary{
  border: 0 !important;
  background: linear-gradient(90deg, rgba(99,102,241,.92), rgba(168,85,247,.82)) !important;
}
.btn-outline-primary{
  border-color: rgba(99,102,241,.35) !important;
  color: rgba(67,56,202,.98) !important;
  background: rgba(99,102,241,.06) !important;
}
.btn-outline-primary:hover{
  background: rgba(99,102,241,.10) !important;
}
.btn-outline-danger{
  border-color: rgba(244,63,94,.35) !important;
  color: rgba(190,18,60,.98) !important;
  background: rgba(244,63,94,.06) !important;
}
.btn-outline-danger:hover{
  background: rgba(244,63,94,.10) !important;
}

/* سایز دکمه‌های کوچک تو جدول */
.btn-sm{
  border-radius: 12px !important;
  padding: .32rem .62rem !important;
}

/* جدول: مینیمال، لطیف، خوانا */
.table-responsive{
  border-radius: 16px;
  overflow: hidden;
  border: 1px solid rgba(0,0,0,.06);
  background: rgba(255,255,255,.78);
}
.table{
  margin-bottom: 0 !important;
}
.table thead th{
  background: rgba(255,255,255,.90) !important;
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

/* ردیف اکشن‌ها: فاصله و نظم بدون تغییر ساختار */
.table td.text-end{
  white-space: nowrap;
}
.table td.text-end .btn,
.table td.text-end form{
  margin-right: 6px;
}

/* badge های وضعیت: لطیف‌تر */
.badge.badge-status{
  border-radius: 999px !important;
  padding: .40rem .75rem !important;
  font-size: .86rem !important;
}

/* جداکننده */
hr{
  border-top: 1px dashed rgba(0,0,0,.16) !important;
  opacity: 1 !important;
}

/* فرم ویرایش پایین هم مثل فرم بالا */
#peditform.row.g-2{
  background: rgba(255,255,255,.75);
  border: 1px solid rgba(0,0,0,.06);
  border-radius: 16px;
  padding: 10px;
}
</style>

<div class="card p-4">
  <div class="fw-bold mb-3">مدیریت دوره‌ها</div>

  <?php if($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

  <form method="post" class="row g-2">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <div class="col-md-9"><input class="form-control" name="title" placeholder="عنوان دوره" required></div>
    <div class="col-md-3"><button class="btn btn-primary w-100">ایجاد دوره</button></div>
  </form>

  <div class="table-responsive mt-3">
    <table class="table align-middle">
      <thead><tr><th>عنوان</th><th>وضعیت</th><th class="text-end"></th></tr></thead>
      <tbody>
      <?php foreach($periods as $p): [$t,$c]=period_badge($p['status']); ?>
        <tr>
          <td><?= e($p['title']) ?></td>
          <td><span class="badge badge-status text-bg-<?= e($c) ?>"><?= e($t) ?></span></td>
          <td class="text-end">
            <a class="btn btn-sm btn-primary" href="period_edit.php?id=<?= (int)$p['id'] ?>">ورود</a>
            <button class="btn btn-sm btn-outline-primary" type="button"
              onclick="fillPeriodEdit(<?= (int)$p['id'] ?>,'<?= e($p['title']) ?>')">ویرایش</button>
            <form method="post" style="display:inline" onsubmit="return confirm('حذف شود؟');">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <hr>

  <div class="fw-bold mb-2">ویرایش دوره</div>
  <form method="post" class="row g-2" id="peditform">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id" id="pid" value="0">
    <div class="col-md-9"><input class="form-control" name="title" id="ptitle" placeholder="عنوان دوره"></div>
    <div class="col-md-3"><button class="btn btn-primary w-100">ذخیره</button></div>
  </form>

  <script>
    function fillPeriodEdit(id, title){
      document.getElementById('pid').value = id;
      document.getElementById('ptitle').value = title;
      window.scrollTo({ top: document.getElementById('peditform').offsetTop - 80, behavior: 'smooth' });
    }
  </script>
</div>
<?php
$content=ob_get_clean();
$title="دوره‌ها";
$tab='admin_periods';
include __DIR__ . '/../_layout.php';
