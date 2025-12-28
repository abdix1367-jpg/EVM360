<?php
require_once __DIR__ . '/../../app/core/auth.php';
require_once __DIR__ . '/../../app/core/view.php';
require_once __DIR__ . '/../../app/core/db.php';
require_once __DIR__ . '/../../app/core/csrf.php';
require_login(); require_role(['admin']);

$err = null;

function level_fa(string $l): string { return $l==='manager' ? 'مدیر' : 'کارشناس'; }

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();
  $action = $_POST['action'] ?? '';

  if ($action==='add') {
    $username = trim($_POST['username'] ?? '');
    $full = trim($_POST['full_name'] ?? '');
    $level = $_POST['level'] ?? 'expert';
    $manager_id = (int)($_POST['manager_id'] ?? 0);
    $is_active = (int)($_POST['is_active'] ?? 1);

    if ($username==='') $err='نام کاربری الزامی است';
    if (!$err) {
      $mid = $manager_id>0 ? $manager_id : null;

      // رمز پیش‌فرض 123
      $hash = password_hash("123", PASSWORD_DEFAULT);

      db()->prepare("INSERT INTO users(username, full_name, role, level, manager_id, password_hash, is_active, created_at)
                     VALUES(?, ?, 'employee', ?, ?, ?, ?, NOW())")
        ->execute([$username, $full, $level, $mid, $hash, $is_active]);
    }
  }

  if ($action==='update') {
    $id = (int)($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $full = trim($_POST['full_name'] ?? '');
    $level = $_POST['level'] ?? 'expert';
    $manager_id = (int)($_POST['manager_id'] ?? 0);
    $is_active = (int)($_POST['is_active'] ?? 1);
    $newpass = trim($_POST['new_password'] ?? '');

    if ($id>0) {
      // جلوگیری از ویرایش ادمین
      $chk = db()->prepare("SELECT role FROM users WHERE id=?");
      $chk->execute([$id]);
      if (($chk->fetch()['role'] ?? '') === 'admin') $err='ادمین قابل ویرایش نیست';
      else {
        $mid = $manager_id>0 ? $manager_id : null;

        db()->prepare("UPDATE users SET username=?, full_name=?, level=?, manager_id=?, is_active=? WHERE id=? AND role='employee'")
          ->execute([$username,$full,$level,$mid,$is_active,$id]);

        if ($newpass !== '') {
          db()->prepare("UPDATE users SET password_hash=? WHERE id=? AND role='employee'")
            ->execute([password_hash($newpass,PASSWORD_DEFAULT), $id]);
        }
      }
    }
  }

  if ($action==='delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id>0) {
      $chk = db()->prepare("SELECT role FROM users WHERE id=?");
      $chk->execute([$id]);
      if (($chk->fetch()['role'] ?? '') === 'admin') $err='ادمین حذف نمی‌شود';
      else {
        $c1 = db()->prepare("SELECT COUNT(*) c FROM assignments WHERE evaluator_id=? OR evaluatee_id=?");
        $c1->execute([$id,$id]);
        $hasAssign = (int)$c1->fetch()['c'];

        if ($hasAssign>0) $err='این کاربر دارای داده است و حذف نمی‌شود';
        else db()->prepare("DELETE FROM users WHERE id=? AND role='employee'")->execute([$id]);
      }
    }
  }
}

$users = db()->query("SELECT id, username, full_name, level, manager_id, is_active FROM users WHERE role='employee' ORDER BY id DESC")->fetchAll();
$managersList = db()->query("SELECT id, full_name, username FROM users WHERE role='employee' AND is_active=1 ORDER BY full_name")->fetchAll();

function mgr_name($manager_id, $users): string {
  if (!$manager_id) return '—';
  foreach($users as $u) if ((int)$u['id']===(int)$manager_id) return ($u['full_name'] ?: $u['username']);
  return '—';
}

ob_start(); ?>

<style>
/* ===== Pastel / Minimal UI - فقط ظاهر ===== */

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

/* کارت داخلی (افزودن) */
.card.p-3.mb-3{
  border: 1px solid rgba(0,0,0,.06) !important;
  border-radius: 18px !important;
  box-shadow: 0 10px 24px rgba(0,0,0,.05) !important;
  background: rgba(255,255,255,.86) !important;
}

/* تیترها */
.card.p-4 > .fw-bold.mb-3{ font-size: 1.15rem; }
.fw-bold{ letter-spacing:.2px; }

/* ورودی‌ها */
.form-control, .form-select{
  border-radius: 14px !important;
  border: 1px solid rgba(0,0,0,.12) !important;
  background: rgba(255,255,255,.94) !important;
  box-shadow: none !important;
}
.form-control::placeholder{ color: rgba(102,112,133,.85); }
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
.btn-outline-primary{
  border-color: rgba(99,102,241,.35) !important;
  color: rgba(67,56,202,.98) !important;
  background: rgba(99,102,241,.06) !important;
}
.btn-outline-primary:hover{ background: rgba(99,102,241,.10) !important; }

.btn-outline-danger{
  border-color: rgba(244,63,94,.35) !important;
  color: rgba(190,18,60,.98) !important;
  background: rgba(244,63,94,.06) !important;
}
.btn-outline-danger:hover{ background: rgba(244,63,94,.10) !important; }

.btn-sm{
  border-radius: 12px !important;
  padding: .32rem .62rem !important;
}

/* جدول */
.table-responsive{
  border-radius: 16px;
  overflow: hidden;
  border: 1px solid rgba(0,0,0,.06);
  background: rgba(255,255,255,.80);
}
.table{ margin-bottom: 0 !important; }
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
.table tbody tr{ transition: background .12s ease; }
.table tbody tr:hover{ background: rgba(173,216,230,.12) !important; }

/* اکشن‌ها در جدول */
.table td.text-end{ white-space: nowrap; }
.table td.text-end .btn, .table td.text-end form{ margin-right: 6px; }

/* badge */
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
</style>

<div class="card p-4">
  <div class="fw-bold mb-3">تعریف کاربران</div>

  <?php if($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

  <div class="card p-3 mb-3">
    <div class="fw-bold mb-2">افزودن کاربر جدید (رمز پیش‌فرض: 123)</div>
    <form method="post" class="row g-2">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add">

      <div class="col-md-3"><input class="form-control" name="full_name" placeholder="نام و نام خانوادگی"></div>
      <div class="col-md-3"><input class="form-control" name="username" placeholder="نام کاربری" required></div>

      <div class="col-md-2">
        <select class="form-select" name="level">
          <option value="expert">کارشناس</option>
          <option value="manager">مدیر</option>
        </select>
      </div>

      <div class="col-md-2">
        <select class="form-select" name="manager_id">
          <option value="0">مدیر مستقیم</option>
          <?php foreach($managersList as $m): ?>
            <option value="<?= (int)$m['id'] ?>"><?= e($m['full_name'] ?: $m['username']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-2">
        <select class="form-select" name="is_active">
          <option value="1">فعال</option>
          <option value="0">غیرفعال</option>
        </select>
      </div>

      <div class="col-12"><button class="btn btn-primary w-100">افزودن</button></div>
    </form>
  </div>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>نام</th><th>نام کاربری</th><th>سطح شغل</th><th>مدیر مستقیم</th><th>وضعیت</th><th class="text-end"></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($users as $urow):
        $badge = $urow['is_active'] ? ['فعال','success'] : ['غیرفعال','secondary'];
      ?>
        <tr>
          <td><?= e($urow['full_name']) ?></td>
          <td><?= e($urow['username']) ?></td>
          <td><?= e(level_fa($urow['level'])) ?></td>
          <td><?= e(mgr_name($urow['manager_id'], $users)) ?></td>
          <td><span class="badge badge-status text-bg-<?= e($badge[1]) ?>"><?= e($badge[0]) ?></span></td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-primary" type="button"
              onclick="fillEdit(<?= (int)$urow['id'] ?>,'<?= e($urow['username'] ?? '') ?>','<?= e($urow['full_name'] ?? '') ?>','<?= e($urow['level']) ?>',<?= (int)($urow['manager_id'] ?? 0) ?>,<?= (int)$urow['is_active'] ?>)">
              ویرایش
            </button>

            <form method="post" style="display:inline" onsubmit="return confirm('حذف شود؟');">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$urow['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if(empty($users)): ?><tr><td colspan="6" class="muted">—</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <hr>

<div class="fw-bold mb-2">ویرایش کاربر</div>
<form method="post" class="row g-2" id="editForm">
  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="update">
  <input type="hidden" name="id" id="eid" value="0">

  <!-- همه فیلدها در یک ردیف -->
  <div class="col-lg-2 col-md-3"><input class="form-control" name="full_name" id="efull" placeholder="نام و نام خانوادگی"></div>

  <div class="col-lg-2 col-md-3"><input class="form-control" name="username" id="euser" placeholder="نام کاربری" required></div>

  <div class="col-lg-2 col-md-2">
    <select class="form-select" name="level" id="elevel">
      <option value="expert">کارشناس</option>
      <option value="manager">مدیر</option>
    </select>
  </div>

  <div class="col-lg-3 col-md-4">
    <select class="form-select" name="manager_id" id="emanager">
      <option value="0">مدیر مستقیم</option>
      <?php foreach($managersList as $m): ?>
        <option value="<?= (int)$m['id'] ?>"><?= e($m['full_name'] ?: $m['username']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="col-lg-1 col-md-2">
    <select class="form-select" name="is_active" id="eactive">
      <option value="1">فعال</option>
      <option value="0">غیرفعال</option>
    </select>
  </div>

  <div class="col-lg-2 col-md-3"><input class="form-control" name="new_password" placeholder="رمز جدید (اختیاری)"></div>

  <div class="col-12"><button class="btn btn-primary w-100">ذخیره</button></div>
</form>


  <script>
    function fillEdit(id, username, full, level, managerId, active){
      document.getElementById('eid').value = id;
      document.getElementById('euser').value = username;
      document.getElementById('efull').value = full;
      document.getElementById('elevel').value = level;
      document.getElementById('emanager').value = managerId;
      document.getElementById('eactive').value = active;
      window.scrollTo({ top: document.getElementById('editForm').offsetTop - 80, behavior:'smooth' });
    }
  </script>
</div>
<?php
$content=ob_get_clean();
$title="کاربران";
$tab='admin_users';
include __DIR__ . '/../_layout.php';
