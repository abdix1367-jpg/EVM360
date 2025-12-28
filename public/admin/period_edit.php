<?php
require_once __DIR__ . '/../../app/core/auth.php';
require_once __DIR__ . '/../../app/core/view.php';
require_once __DIR__ . '/../../app/core/db.php';
require_once __DIR__ . '/../../app/core/csrf.php';
require_once __DIR__ . '/../../app/services/scoring.php';

require_login();
require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);
if(!$id) die("bad request");

$p = db()->prepare("SELECT * FROM periods WHERE id=?");
$p->execute([$id]);
$period = $p->fetch();
if(!$period) die("not found");

$section = $_GET['section'] ?? 'settings';
$err = null;
$ok = null;

function status_badge(string $s): array {
  return match($s) {
    'default' => ['پیش‌فرض','secondary'],
    'open'    => ['باز','primary'],
    'closed'  => ['بسته','success'],
    default   => ['—','secondary']
  };
}
function sum_over_1(array $vals): bool {
  $sum = 0.0;
  foreach($vals as $v) $sum += (float)$v;
  return $sum > 1.0000001;
}
function rel_fa(string $r): string {
  return match($r) {
    'self' => 'خودارزیابی',
    'manager' => 'مدیر مستقیم',
    'peer' => 'همکار',
    'subordinate' => 'زیرمجموعه',
    default => '—'
  };
}
function generate_assignments_for_period(int $period_id): array {
  $users = db()->query("SELECT id, manager_id FROM users WHERE is_active=1 AND role='employee'")->fetchAll();
  $active = [];
  foreach($users as $u) $active[(int)$u['id']] = $u;

  $ins = db()->prepare("
    INSERT IGNORE INTO assignments(period_id, evaluator_id, evaluatee_id, relation_type, created_at)
    VALUES(?,?,?,?,NOW())
  ");

  $created = 0;

  foreach($active as $uid=>$u) {
    $ins->execute([$period_id, $uid, $uid, 'self']); $created += $ins->rowCount();

    $mid = (int)($u['manager_id'] ?? 0);
    if ($mid > 0 && isset($active[$mid])) {
      $ins->execute([$period_id, $mid, $uid, 'manager']); $created += $ins->rowCount();
    }

    $team = [];
    if ($mid > 0) {
      foreach($active as $oid=>$ou) {
        if ($oid === $uid) continue;
        if ((int)($ou['manager_id'] ?? 0) === $mid) $team[] = $oid;
      }
    }
    if (count($team) > 0) {
      shuffle($team);
      $pick = array_slice($team, 0, min(3, count($team)));
      foreach($pick as $peerId) {
        $ins->execute([$period_id, $peerId, $uid, 'peer']); $created += $ins->rowCount();
      }
    }
  }

  foreach($active as $uid=>$u) {
    $mid = (int)($u['manager_id'] ?? 0);
    if ($mid > 0 && isset($active[$mid])) {
      $ins->execute([$period_id, $uid, $mid, 'subordinate']); $created += $ins->rowCount();
    }
  }

  $count = db()->prepare("SELECT COUNT(*) c FROM assignments WHERE period_id=?");
  $count->execute([$period_id]);
  $total = (int)$count->fetch()['c'];

  return ['created_rows'=>$created, 'total'=>$total];
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();
  $action = $_POST['action'] ?? '';

  if ($action==='set_default') {
    db()->prepare("UPDATE periods SET status='default', closed_at=NULL WHERE id=?")->execute([$id]);
  }
  if ($action==='set_open') {
    db()->prepare("UPDATE periods SET status='open', closed_at=NULL WHERE id=?")->execute([$id]);
  }

  // ✅ اینجا: بعد از بستن، برو گزارش و print باز کن
  if ($action==='set_closed') {
    db()->prepare("UPDATE periods SET status='closed', closed_at=NOW() WHERE id=?")->execute([$id]);
    recompute_period_scores($id);
    redirect('/public/admin/reports.php?period_id='.$id.'&print=1');
  }

  if ($action==='save_weights') {
    $catVals = [
      'behavior' => (float)($_POST['catw']['behavior'] ?? 0),
      'competency' => (float)($_POST['catw']['competency'] ?? 0),
      'performance' => (float)($_POST['catw']['performance'] ?? 0),
    ];
    $relVals = [
      'self' => (float)($_POST['relw']['self'] ?? 0),
      'manager' => (float)($_POST['relw']['manager'] ?? 0),
      'peer' => (float)($_POST['relw']['peer'] ?? 0),
      'subordinate' => (float)($_POST['relw']['subordinate'] ?? 0),
    ];

    if (sum_over_1($catVals)) $err = 'جمع اوزان دسته‌ها نباید بیشتر از ۱ باشد';
    elseif (sum_over_1($relVals)) $err = 'جمع اوزان ارزیاب‌ها نباید بیشتر از ۱ باشد';
    else {
      foreach($catVals as $k=>$v) {
        db()->prepare("UPDATE period_category_weights SET weight=? WHERE period_id=? AND category=?")->execute([$v,$id,$k]);
      }
      foreach($relVals as $k=>$v) {
        db()->prepare("UPDATE period_evaluator_weights SET weight=? WHERE period_id=? AND relation_type=?")->execute([$v,$id,$k]);
      }
      $ok = 'تنظیمات ذخیره شد';
    }
  }

  if ($action==='generate_assignments') {
    if (($period['status'] ?? '') === 'closed') {
      $err = 'در حالت بسته امکان تولید تخصیص وجود ندارد';
    } else {
      $r = generate_assignments_for_period($id);
      $ok = "تخصیص‌ها تولید شد (ایجاد/تکراری: {$r['created_rows']} | مجموع: {$r['total']})";
      $section = 'assignments';
    }
  }

  // reload + redirect برای جلوگیری از resubmit
  redirect('/public/admin/period_edit.php?id='.$id.'&section='.$section);
}

$p->execute([$id]);
$period = $p->fetch();

$catsW = db()->prepare("SELECT category, weight FROM period_category_weights WHERE period_id=?");
$catsW->execute([$id]);
$catw=[]; foreach($catsW->fetchAll() as $r) $catw[$r['category']]=$r['weight'];

$relW = db()->prepare("SELECT relation_type, weight FROM period_evaluator_weights WHERE period_id=?");
$relW->execute([$id]);
$relw=[]; foreach($relW->fetchAll() as $r) $relw[$r['relation_type']]=$r['weight'];

$assigns = db()->prepare("
  SELECT a.*, ev.full_name AS evaluator_name, ee.full_name AS evaluatee_name
  FROM assignments a
  JOIN users ev ON ev.id=a.evaluator_id
  JOIN users ee ON ee.id=a.evaluatee_id
  WHERE a.period_id=?
  ORDER BY a.relation_type, a.id DESC
");
$assigns->execute([$id]);
$assigns = $assigns->fetchAll();

[$stxt,$sclr] = status_badge($period['status']);

ob_start(); ?>
<div class="card p-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <div class="fw-bold"><?= e($period['title']) ?></div>
      <span class="badge badge-status text-bg-<?= e($sclr) ?>"><?= e($stxt) ?></span>
    </div>

    <div class="d-flex gap-2">
      <form method="post" style="display:inline">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="btn btn-sm btn-outline-secondary" name="action" value="set_default">پیش‌فرض</button>
      </form>
      <form method="post" style="display:inline">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="btn btn-sm btn-primary" name="action" value="set_open">باز</button>
      </form>
      <form method="post" style="display:inline" onsubmit="return confirm('دوره بسته شود و گزارش باز شود؟');">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="btn btn-sm btn-success" name="action" value="set_closed">بسته</button>
      </form>
    </div>
  </div>

  <?php if($err): ?><div class="alert alert-danger mt-3"><?= e($err) ?></div><?php endif; ?>
  <?php if($ok): ?><div class="alert alert-success mt-3"><?= e($ok) ?></div><?php endif; ?>

  <hr>

  <ul class="nav nav-pills mb-3">
    <li class="nav-item">
      <a class="nav-link <?= $section==='settings'?'active':'' ?>" href="period_edit.php?id=<?= (int)$id ?>&section=settings">تنظیمات</a>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="questions.php?period_id=<?= (int)$id ?>">مدیریت سوالات</a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $section==='assignments'?'active':'' ?>" href="period_edit.php?id=<?= (int)$id ?>&section=assignments">تخصیص‌ها</a>
    </li>
  </ul>

  <?php if($section==='settings'): ?>
    <div class="fw-bold mb-2">تنظیمات</div>
    <div class="card p-3">
      <form method="post">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_weights">
        <div class="row g-2">
          <div class="col-md-4"><label class="form-label">رفتاری</label><input class="form-control" name="catw[behavior]" value="<?= e($catw['behavior'] ?? '0') ?>"></div>
          <div class="col-md-4"><label class="form-label">شایستگی</label><input class="form-control" name="catw[competency]" value="<?= e($catw['competency'] ?? '0') ?>"></div>
          <div class="col-md-4"><label class="form-label">عملکردی</label><input class="form-control" name="catw[performance]" value="<?= e($catw['performance'] ?? '0') ?>"></div>

          <div class="col-md-3"><label class="form-label">خودارزیابی</label><input class="form-control" name="relw[self]" value="<?= e($relw['self'] ?? '0') ?>"></div>
          <div class="col-md-3"><label class="form-label">مدیر مستقیم</label><input class="form-control" name="relw[manager]" value="<?= e($relw['manager'] ?? '0') ?>"></div>
          <div class="col-md-3"><label class="form-label">همکار</label><input class="form-control" name="relw[peer]" value="<?= e($relw['peer'] ?? '0') ?>"></div>
          <div class="col-md-3"><label class="form-label">زیرمجموعه</label><input class="form-control" name="relw[subordinate]" value="<?= e($relw['subordinate'] ?? '0') ?>"></div>

          <div class="col-12"><button class="btn btn-outline-primary w-100">ذخیره تنظیمات</button></div>
        </div>
      </form>
    </div>
  <?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
      <div class="fw-bold">تخصیص‌ها</div>
      <?php if(($period['status'] ?? '') !== 'closed'): ?>
        <form method="post" style="display:inline">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="btn btn-primary" name="action" value="generate_assignments">تولید خودکار تخصیص‌ها</button>
        </form>
      <?php endif; ?>
    </div>

    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>ارزیاب</th><th>ارزیابی‌شونده</th><th>نوع</th></tr></thead>
        <tbody>
        <?php foreach($assigns as $a): ?>
          <tr>
            <td><?= e($a['evaluator_name']) ?></td>
            <td><?= e($a['evaluatee_name']) ?></td>
            <td><?= e(rel_fa($a['relation_type'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if(empty($assigns)): ?><tr><td colspan="3" class="muted">—</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php
$content=ob_get_clean();
$title="دوره";
$tab='admin_periods';
include __DIR__ . '/../_layout.php';
