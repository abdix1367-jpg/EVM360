<?php
require_once __DIR__ . '/../app/core/auth.php';
require_once __DIR__ . '/../app/core/view.php';
require_once __DIR__ . '/../app/core/db.php';
require_once __DIR__ . '/../app/core/csrf.php';

require_login();
$u = current_user();

$err = null;
$ok = null;

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();
  $old = $_POST['old_password'] ?? '';
  $new = $_POST['new_password'] ?? '';
  $new2 = $_POST['new_password2'] ?? '';

  if ($new === '' || $new2 === '') $err = 'رمز جدید الزامی است';
  elseif ($new !== $new2) $err = 'رمز جدید با تکرار آن یکسان نیست';

  if (!$err) {
    $st = db()->prepare("SELECT password_hash FROM users WHERE id=? LIMIT 1");
    $st->execute([$u['id']]);
    $row = $st->fetch();

    if (!$row || !password_verify($old, $row['password_hash'])) {
      $err = 'رمز فعلی نادرست است';
    } else {
      db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT), $u['id']]);
      $ok = 'رمز عبور با موفقیت تغییر کرد';
    }
  }
}

ob_start(); ?>
<div class="card p-4">
  <div class="fw-bold mb-3">تغییر رمز عبور</div>

  <?php if($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <?php if($ok): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>

  <form method="post" class="row g-2">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="col-md-4">
      <label class="form-label">رمز فعلی</label>
      <input class="form-control" name="old_password" type="password" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">رمز جدید</label>
      <input class="form-control" name="new_password" type="password" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">تکرار رمز جدید</label>
      <input class="form-control" name="new_password2" type="password" required>
    </div>
    <div class="col-12">
      <button class="btn btn-primary w-100">ذخیره</button>
    </div>
  </form>
</div>
<?php
$content=ob_get_clean();
$title="تغییر رمز";
$tab='user_profile';
include __DIR__ . '/_layout.php';
