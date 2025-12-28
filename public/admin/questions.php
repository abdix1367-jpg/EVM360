<?php
require_once __DIR__ . '/../../app/core/auth.php';
require_once __DIR__ . '/../../app/core/view.php';
require_once __DIR__ . '/../../app/core/db.php';
require_once __DIR__ . '/../../app/core/csrf.php';
require_login(); require_role(['admin']);

$pid = (int)($_GET['period_id'] ?? 0);
if(!$pid) die("bad request");

$p = db()->prepare("SELECT * FROM periods WHERE id=?");
$p->execute([$pid]);
$period = $p->fetch();
if(!$period) die("not found");

$err = null;
$ok  = null;

function cat_fa(string $c): string {
  return match($c) {
    'behavior' => 'رفتاری',
    'competency' => 'شایستگی',
    'performance' => 'عملکردی',
    default => '—'
  };
}

function total_points(int $pid, ?int $excludeId = null): int {
  if ($excludeId) {
    $st = db()->prepare("SELECT COALESCE(SUM(points),0) s FROM questions WHERE period_id=? AND q_type='likert' AND id<>?");
    $st->execute([$pid, $excludeId]);
    return (int)$st->fetch()['s'];
  }
  $st = db()->prepare("SELECT COALESCE(SUM(points),0) s FROM questions WHERE period_id=? AND q_type='likert'");
  $st->execute([$pid]);
  return (int)$st->fetch()['s'];
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();
  $action = $_POST['action'] ?? '';

  if ($action==='add') {
    $cat = $_POST['category'] ?? 'behavior';
    $qtype = $_POST['q_type'] ?? 'likert';
    $text = trim($_POST['text'] ?? '');
    $sort = (int)($_POST['sort_order'] ?? 0);
    $points = (int)($_POST['points'] ?? 0);

    if ($text==='') $err='متن سوال الزامی است';
    if ($qtype==='descriptive') $points=0;
    if ($qtype==='likert' && $points<=0) $err='امتیاز سوال باید بزرگتر از صفر باشد';

    if(!$err) {
      $sum = total_points($pid);
      if ($sum + ($qtype==='likert' ? $points : 0) > 100) $err='مجموع امتیاز سوالات نباید از ۱۰۰ بیشتر شود';
      else {
        db()->prepare("INSERT INTO questions(period_id, category, q_type, text, points, sort_order) VALUES(?,?,?,?,?,?)")
          ->execute([$pid,$cat,$qtype,$text,$points,$sort]);
        $ok = 'سوال اضافه شد';
      }
    }
  }

  if ($action==='update') {
    $qid = (int)($_POST['qid'] ?? 0);
    $cat = $_POST['category'] ?? 'behavior';
    $qtype = $_POST['q_type'] ?? 'likert';
    $text = trim($_POST['text'] ?? '');
    $sort = (int)($_POST['sort_order'] ?? 0);
    $points = (int)($_POST['points'] ?? 0);

    if ($text==='') $err='متن سوال الزامی است';
    if ($qtype==='descriptive') $points=0;
    if ($qtype==='likert' && $points<=0) $err='امتیاز سوال باید بزرگتر از صفر باشد';

    if(!$err && $qid>0) {
      $sumWithout = total_points($pid, $qid);
      if ($sumWithout + ($qtype==='likert' ? $points : 0) > 100) $err='مجموع امتیاز سوالات نباید از ۱۰۰ بیشتر شود';
      else {
        db()->prepare("UPDATE questions SET category=?, q_type=?, text=?, points=?, sort_order=? WHERE id=? AND period_id=?")
          ->execute([$cat,$qtype,$text,$points,$sort,$qid,$pid]);
        $ok = 'ویرایش ذخیره شد';
      }
    }
  }

  if ($action==='delete') {
    $qid = (int)($_POST['qid'] ?? 0);
    if ($qid) {
      $has = db()->prepare("SELECT COUNT(*) c FROM response_items WHERE question_id=?");
      $has->execute([$qid]);
      if ((int)$has->fetch()['c'] === 0) {
        db()->prepare("DELETE FROM questions WHERE id=? AND period_id=?")->execute([$qid,$pid]);
        $ok = 'حذف شد';
      } else {
        $err='این سوال دارای پاسخ است و حذف نمی‌شود';
      }
    }
  }
}

$qs = db()->prepare("SELECT * FROM questions WHERE period_id=? ORDER BY category, sort_order, id");
$qs->execute([$pid]);
$qs = $qs->fetchAll();

$total = total_points($pid);

ob_start(); ?>
<div class="card p-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="fw-bold">دوره: <?= e($period['title']) ?></div>
  </div>

  <hr>

  <!-- تب‌های ثابت دوره (همیشه نمایش داده شوند) -->
  <ul class="nav nav-pills mb-3">
    <li class="nav-item">
      <a class="nav-link" href="period_edit.php?id=<?= (int)$pid ?>&section=settings">تنظیمات</a>
    </li>
    <li class="nav-item">
      <a class="nav-link active" href="questions.php?period_id=<?= (int)$pid ?>">مدیریت سوالات</a>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="period_edit.php?id=<?= (int)$pid ?>&section=assignments">تخصیص‌ها</a>
    </li>
  </ul>

  <?php if($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <?php if($ok): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>

  <div class="mb-3">
    <span class="badge text-bg-primary">مجموع امتیاز سوالات لیکرت: <?= (int)$total ?> از ۱۰۰</span>
  </div>

  <div class="card p-3 mb-3">
    <div class="fw-bold mb-2">افزودن سوال</div>
    <form method="post" class="row g-2">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add">

      <div class="col-md-2">
        <select class="form-select" name="category">
          <option value="behavior">رفتاری</option>
          <option value="competency">شایستگی</option>
          <option value="performance">عملکردی</option>
        </select>
      </div>

      <div class="col-md-2">
        <select class="form-select" name="q_type" id="add_qtype" onchange="toggleAddPoints()">
          <option value="likert">لیکرت ۵ گزینه‌ای</option>
          <option value="descriptive">تشریحی</option>
        </select>
      </div>

      <div class="col-md-6">
        <input class="form-control" name="text" placeholder="متن سوال" required>
      </div>

      <!-- ✅ باکس اضافی (sort_order) از دید کاربر حذف شد، ولی برای بهم نریختن کد hidden نگه‌داشته شد -->
      <div class="col-md-1" style="display:none;">
        <input class="form-control" name="sort_order" type="hidden" value="0">
      </div>

      <div class="col-md-1" id="add_points_wrap">
        <input class="form-control" name="points" id="add_points" type="number" value="5" min="0" title="امتیاز سوال">
      </div>

      <div class="col-md-12">
        <button class="btn btn-primary w-100">افزودن</button>
      </div>
    </form>
  </div>

  <script>
    function toggleAddPoints(){
      var t = document.getElementById('add_qtype').value;
      var w = document.getElementById('add_points_wrap');
      if(t === 'descriptive'){ w.style.display='none'; document.getElementById('add_points').value=0; }
      else { w.style.display='block'; if(parseInt(document.getElementById('add_points').value,10)===0) document.getElementById('add_points').value=5; }
    }
    toggleAddPoints();

    function startEdit(id){
      document.getElementById('view_'+id).style.display='none';
      document.getElementById('edit_'+id).style.display='';
      toggleRowPoints(id);
    }
    function cancelEdit(id){
      document.getElementById('edit_'+id).style.display='none';
      document.getElementById('view_'+id).style.display='';
    }
    function toggleRowPoints(id){
      var sel = document.getElementById('etype_'+id);
      var wrap = document.getElementById('epwrap_'+id);
      var pts = document.getElementById('epoints_'+id);
      if(sel.value === 'descriptive'){ wrap.style.display='none'; pts.value=0; }
      else { wrap.style.display=''; }
    }
  </script>

  <div class="fw-bold mb-2">لیست سوالات</div>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>دسته</th>
          <th>نوع</th>
          <th>سوال</th>
          <th>امتیاز</th>
          <th class="text-end"></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($qs as $q):
        $qid = (int)$q['id'];
      ?>
        <!-- حالت نمایش -->
        <tr id="view_<?= $qid ?>">
          <td><?= e(cat_fa($q['category'])) ?></td>
          <td><?= e($q['q_type']==='descriptive' ? 'تشریحی' : 'لیکرت') ?></td>
          <td><?= e($q['text']) ?></td>
          <td><?= (int)$q['points'] ?></td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-primary" type="button" onclick="startEdit(<?= $qid ?>)">ویرایش</button>

            <form method="post" style="display:inline" onsubmit="return confirm('حذف شود؟');">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="qid" value="<?= $qid ?>">
              <button class="btn btn-sm btn-outline-danger">حذف</button>
            </form>
          </td>
        </tr>

        <!-- حالت ویرایش (همانجا) -->
        <tr id="edit_<?= $qid ?>" style="display:none;">
          <td colspan="5">
            <form method="post" class="row g-2 align-items-center">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="qid" value="<?= $qid ?>">

              <div class="col-md-2">
                <select class="form-select" name="category">
                  <option value="behavior" <?= $q['category']==='behavior'?'selected':'' ?>>رفتاری</option>
                  <option value="competency" <?= $q['category']==='competency'?'selected':'' ?>>شایستگی</option>
                  <option value="performance" <?= $q['category']==='performance'?'selected':'' ?>>عملکردی</option>
                </select>
              </div>

              <div class="col-md-2">
                <select class="form-select" name="q_type" id="etype_<?= $qid ?>" onchange="toggleRowPoints(<?= $qid ?>)">
                  <option value="likert" <?= $q['q_type']==='likert'?'selected':'' ?>>لیکرت</option>
                  <option value="descriptive" <?= $q['q_type']==='descriptive'?'selected':'' ?>>تشریحی</option>
                </select>
              </div>

              <div class="col-md-6">
                <input class="form-control" name="text" value="<?= e($q['text']) ?>" required>
              </div>

              <!-- ✅ باکس اضافی (sort_order) از دید کاربر حذف شد، ولی hidden نگه‌داشته شد تا ساختار کد نریزد -->
              <div class="col-md-1" style="display:none;">
                <input class="form-control" name="sort_order" type="hidden" value="<?= (int)$q['sort_order'] ?>">
              </div>

              <div class="col-md-1" id="epwrap_<?= $qid ?>">
                <input class="form-control" name="points" id="epoints_<?= $qid ?>" type="number" value="<?= (int)$q['points'] ?>" min="0" title="امتیاز سوال">
              </div>

              <div class="col-12 d-flex gap-2">
                <button class="btn btn-success">ذخیره</button>
                <button class="btn btn-outline-secondary" type="button" onclick="cancelEdit(<?= $qid ?>)">انصراف</button>
              </div>
            </form>
            <script>toggleRowPoints(<?= $qid ?>);</script>
          </td>
        </tr>
      <?php endforeach; ?>

      <?php if(empty($qs)): ?>
        <tr><td colspan="5" class="muted">—</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content=ob_get_clean();
$title="سوالات";
$tab='admin_periods';
include __DIR__ . '/../_layout.php';
