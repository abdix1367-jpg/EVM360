<?php
require_once __DIR__ . '/../app/core/auth.php';
require_once __DIR__ . '/../app/core/view.php';
require_once __DIR__ . '/../app/core/db.php';
require_once __DIR__ . '/../app/core/csrf.php';
require_login();
$u = current_user();

$assignment_id = (int)($_GET['assignment_id'] ?? 0);
if (!$assignment_id) { http_response_code(400); die("bad request"); }

$as = db()->prepare("
  SELECT a.*, p.title AS period_title, p.status AS period_status,
         u2.full_name AS evaluatee_name
  FROM assignments a
  JOIN periods p ON p.id=a.period_id
  JOIN users u2 ON u2.id=a.evaluatee_id
  WHERE a.id=? AND a.evaluator_id=?
  LIMIT 1
");
$as->execute([$assignment_id, $u['id']]);
$assignment = $as->fetch();
if (!$assignment) { http_response_code(404); die("not found"); }

$period_id = (int)$assignment['period_id'];

$respStmt = db()->prepare("SELECT * FROM responses WHERE assignment_id=? AND period_id=? LIMIT 1");
$respStmt->execute([$assignment_id, $period_id]);
$response = $respStmt->fetch();

$status = $response['status'] ?? null;
$isLocked = ($status === 'submitted') || ($assignment['period_status'] === 'closed');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  if ($isLocked) { http_response_code(403); die("locked"); }

  $action = $_POST['action'] ?? 'save';
  $comment = trim($_POST['comment'] ?? '');

  if (!$response) {
    $ins = db()->prepare("INSERT INTO responses(period_id, assignment_id, status, comment, created_at, updated_at) VALUES(?,?,?,?,NOW(),NOW())");
    $ins->execute([$period_id, $assignment_id, 'draft', $comment]);
    $rid = (int)db()->lastInsertId();
  } else {
    $rid = (int)$response['id'];
    db()->prepare("UPDATE responses SET comment=?, updated_at=NOW() WHERE id=?")->execute([$comment, $rid]);
  }

  // پاک و درج مجدد آیتم‌ها (برای ذخیره موقت هم)
  db()->prepare("DELETE FROM response_items WHERE response_id=?")->execute([$rid]);

  $scores = $_POST['score'] ?? []; // فقط برای likert
  $notes  = $_POST['note'] ?? [];  // هم برای likert و هم برای تشریحی

  // سوالات دوره
  $q = db()->prepare("SELECT id, q_type FROM questions WHERE period_id=?");
  $q->execute([$period_id]);
  $qs = $q->fetchAll();

  $insItem = db()->prepare("INSERT INTO response_items(response_id, question_id, score, note) VALUES(?,?,?,?)");

  foreach ($qs as $qq) {
    $qid = (int)$qq['id'];
    $qt  = $qq['q_type'];

    if ($qt === 'likert') {
      $s = isset($scores[$qid]) ? (int)$scores[$qid] : 3;
      if ($s < 1 || $s > 5) $s = 3;
      $n = trim($notes[$qid] ?? '');
      $insItem->execute([$rid, $qid, $s, $n]);
    } else {
      // descriptive
      $n = trim($notes[$qid] ?? '');
      $insItem->execute([$rid, $qid, null, $n]);
    }
  }

  if ($action === 'submit') {
    db()->prepare("UPDATE responses SET status='submitted', submitted_at=NOW(), updated_at=NOW() WHERE id=?")->execute([$rid]);
  } else {
    db()->prepare("UPDATE responses SET status='draft', updated_at=NOW() WHERE id=?")->execute([$rid]);
  }

  redirect('/public/dashboard.php');
}

$q = db()->prepare("SELECT * FROM questions WHERE period_id=? ORDER BY category, sort_order, id");
$q->execute([$period_id]);
$questions = $q->fetchAll();

$items = [];
if ($response) {
  $it = db()->prepare("SELECT * FROM response_items WHERE response_id=?");
  $it->execute([(int)$response['id']]);
  foreach ($it->fetchAll() as $r) $items[(int)$r['question_id']] = $r;
}

$catNames = ['behavior'=>'رفتاری','competency'=>'شایستگی','performance'=>'عملکردی'];

ob_start(); ?>
<div class="card p-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <div class="fw-bold">فرم ارزیابی</div>
      <div class="muted">دوره: <?= e($assignment['period_title']) ?> | ارزیابی‌شونده: <?= e($assignment['evaluatee_name']) ?></div>
    </div>
    <a class="btn btn-outline-secondary" href="dashboard.php">بازگشت</a>
  </div>

  <hr>

  <?php if(empty($questions)): ?>
    <div class="muted">—</div>
  <?php else: ?>
    <form method="post">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

      <?php
        $byCat = [];
        foreach($questions as $qq) $byCat[$qq['category']][] = $qq;
      ?>

      <?php foreach(['behavior','competency','performance'] as $cat): ?>
        <?php if(empty($byCat[$cat])) continue; ?>
        <div class="mb-4">
          <div class="fw-bold mb-2"><?= e($catNames[$cat]) ?></div>

          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr>
                  <th style="width:45%">سوال</th>
                  <th style="width:20%">پاسخ</th>
                  <th>توضیح</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach($byCat[$cat] as $qq):
                $qid=(int)$qq['id'];
                $qt = $qq['q_type'];
                $val = isset($items[$qid]) ? $items[$qid]['score'] : 3;
                $note= isset($items[$qid]) ? ($items[$qid]['note'] ?? '') : '';
              ?>
                <tr>
                  <td>
                    <?= e($qq['text']) ?>
                    <?php if($qt==='likert'): ?>
                      <span class="badge text-bg-light ms-2">امتیاز: <?= (int)$qq['points'] ?></span>
                    <?php endif; ?>
                  </td>

                  <td>
                    <?php if($qt==='likert'): ?>
                      <select class="form-select" name="score[<?= $qid ?>]" <?= $isLocked?'disabled':'' ?>>
                        <option value="1" <?= ((int)$val===1)?'selected':'' ?>>۱</option>
                        <option value="2" <?= ((int)$val===2)?'selected':'' ?>>۲</option>
                        <option value="3" <?= ((int)$val===3)?'selected':'' ?>>۳</option>
                        <option value="4" <?= ((int)$val===4)?'selected':'' ?>>۴</option>
                        <option value="5" <?= ((int)$val===5)?'selected':'' ?>>۵</option>
                      </select>
                    <?php else: ?>
                      <span class="badge text-bg-secondary">تشریحی</span>
                    <?php endif; ?>
                  </td>

                  <td>
                    <?php if($qt==='likert'): ?>
                      <input class="form-control" name="note[<?= $qid ?>]" value="<?= e($note) ?>" <?= $isLocked?'disabled':'' ?>>
                    <?php else: ?>
                      <textarea class="form-control" name="note[<?= $qid ?>]" rows="2" <?= $isLocked?'disabled':'' ?>><?= e($note) ?></textarea>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endforeach; ?>

      <div class="mb-3">
        <label class="form-label">توضیح کلی</label>
        <textarea class="form-control" name="comment" rows="3" <?= $isLocked?'disabled':'' ?>><?= e($response['comment'] ?? '') ?></textarea>
      </div>

      <?php if(!$isLocked): ?>
        <div class="d-flex gap-2">
          <button class="btn btn-warning" name="action" value="save">ذخیره موقت</button>
          <button class="btn btn-success" name="action" value="submit" onclick="return confirm('پس از ثبت نهایی امکان تغییر وجود ندارد.');">ثبت نهایی</button>
        </div>
      <?php endif; ?>
    </form>
  <?php endif; ?>
</div>
<?php
$content=ob_get_clean();
$title="ارزیابی";
include __DIR__ . '/_layout.php';
