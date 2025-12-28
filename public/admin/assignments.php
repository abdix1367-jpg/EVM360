<?php
require_once __DIR__ . '/../../app/core/auth.php';
require_once __DIR__ . '/../../app/core/view.php';
require_once __DIR__ . '/../../app/core/db.php';
require_once __DIR__ . '/../../app/core/csrf.php';
require_login(); require_role(['admin']);

$pid = (int)($_GET['period_id'] ?? 0);
if(!$pid) die("period_id required");

$p = db()->prepare("SELECT * FROM periods WHERE id=?"); $p->execute([$pid]); $period=$p->fetch();
if(!$period) die("period not found");

$users = db()->query("SELECT id, full_name, username, role FROM users WHERE is_active=1 ORDER BY full_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();
  $action = $_POST['action'] ?? '';
  if ($action==='add') {
    $evaluator=(int)($_POST['evaluator_id']??0);
    $evaluatee=(int)($_POST['evaluatee_id']??0);
    $type=$_POST['relation_type'] ?? 'peer';
    if($evaluator && $evaluatee) {
      // avoid duplicates
      db()->prepare("INSERT IGNORE INTO assignments(period_id, evaluator_id, evaluatee_id, relation_type, created_at) VALUES(?,?,?,?,NOW())")
        ->execute([$pid,$evaluator,$evaluatee,$type]);
    }
  }
  if ($action==='delete') {
    $aid=(int)($_POST['aid']??0);
    if($aid) {
      // if response submitted/draft exists, prevent deletion
      $has = db()->prepare("SELECT COUNT(*) c FROM responses WHERE assignment_id=?");
      $has->execute([$aid]);
      if ((int)$has->fetch()['c']===0) {
        db()->prepare("DELETE FROM assignments WHERE id=? AND period_id=?")->execute([$aid,$pid]);
      }
    }
  }
  redirect('/public/admin/assignments.php?period_id='.$pid);
}

$assigns = db()->prepare("
  SELECT a.*, ev.full_name AS evaluator_name, ee.full_name AS evaluatee_name
  FROM assignments a
  JOIN users ev ON ev.id=a.evaluator_id
  JOIN users ee ON ee.id=a.evaluatee_id
  WHERE a.period_id=?
  ORDER BY a.id DESC
");
$assigns->execute([$pid]); $assigns=$assigns->fetchAll();

ob_start(); ?>
<div class="card p-4">
  <div class="d-flex justify-content-between align-items-center">
    <div>
      <h6 class="fw-bold mb-1">تخصیص‌ها: <?= e($period['title']) ?></h6>
      <div class="muted">ارزیابی‌ها در کارتابل کاربران نمایش داده می‌شود.</div>
    </div>
    <a class="btn btn-outline-secondary" href="period_edit.php?id=<?= (int)$pid ?>">بازگشت</a>
  </div>
  <hr>

  <form method="post" class="row g-2">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <div class="col-md-4">
      <label class="form-label">ارزیاب</label>
      <select class="form-select" name="evaluator_id" required>
        <?php foreach($users as $u): ?>
          <option value="<?= (int)$u['id'] ?>"><?= e($u['full_name'] ?: $u['username']) ?> (<?= e($u['role']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">ارزیابی‌شونده</label>
      <select class="form-select" name="evaluatee_id" required>
        <?php foreach($users as $u): ?>
          <option value="<?= (int)$u['id'] ?>"><?= e($u['full_name'] ?: $u['username']) ?> (<?= e($u['role']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label">نوع</label>
      <select class="form-select" name="relation_type">
        <option value="self">self</option>
        <option value="manager">manager</option>
        <option value="peer" selected>peer</option>
        <option value="subordinate">subordinate</option>
        <option value="customer">customer</option>
      </select>
    </div>
    <div class="col-md-2 d-flex align-items-end">
      <button class="btn btn-primary w-100">افزودن</button>
    </div>
  </form>

  <div class="table-responsive mt-3">
    <table class="table align-middle">
      <thead><tr><th>ارزیاب</th><th>ارزیابی‌شونده</th><th>نوع</th><th></th></tr></thead>
      <tbody>
        <?php foreach($assigns as $a): ?>
          <tr>
            <td><?= e($a['evaluator_name']) ?></td>
            <td><?= e($a['evaluatee_name']) ?></td>
            <td><?= e($a['relation_type']) ?></td>
            <td>
              <form method="post" onsubmit="return confirm('حذف شود؟');">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="aid" value="<?= (int)$a['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">حذف</button>
              </form>
              <div class="small-note">اگر پاسخی ثبت شده باشد حذف نمی‌شود.</div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if(empty($assigns)): ?>
          <tr><td colspan="4" class="muted">تخصیصی ثبت نشده است.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content=ob_get_clean(); $title="Assignments";
include __DIR__ . '/../_layout.php';
