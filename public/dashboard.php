<?php
require_once __DIR__ . '/../app/core/auth.php';
require_once __DIR__ . '/../app/core/view.php';
require_once __DIR__ . '/../app/core/db.php';

require_login();
$u = current_user();

function badge_eval_status(?string $status): array {
  if ($status === 'submitted') return ['ثبت نهایی', 'success'];
  if ($status === 'draft') return ['ذخیره موقت', 'warning'];
  return ['در انتظار', 'secondary'];
}
function rel_fa(string $rel): string {
  return match($rel) {
    'self' => 'خودارزیابی',
    'manager' => 'مدیر مستقیم',
    'peer' => 'همکار',
    'subordinate' => 'زیرمجموعه',
    default => '—'
  };
}
function period_status_badge(string $s): array {
  return match($s) {
    'closed' => ['بسته','success'],
    'open' => ['باز','primary'],
    'default' => ['پیش‌فرض','secondary'],
    default => ['—','secondary']
  };
}

$stmt = db()->prepare("
  SELECT a.*,
         p.title AS period_title, p.status AS period_status,
         u2.full_name AS evaluatee_name,
         r.status AS response_status, r.updated_at AS response_updated_at
  FROM assignments a
  JOIN periods p ON p.id=a.period_id
  JOIN users u2 ON u2.id=a.evaluatee_id
  LEFT JOIN responses r ON r.assignment_id=a.id AND r.period_id=a.period_id
  WHERE a.evaluator_id=?
  ORDER BY p.id DESC, a.id DESC
");
$stmt->execute([$u['id']]);
$items = $stmt->fetchAll();

$scoreStmt = db()->prepare("
  SELECT ps.*, p.title AS period_title, p.status AS period_status, p.id AS period_id
  FROM period_scores ps
  JOIN periods p ON p.id=ps.period_id
  WHERE ps.user_id=?
  ORDER BY ps.period_id ASC
");
$scoreStmt->execute([$u['id']]);
$allScores = $scoreStmt->fetchAll();

$closedScores = array_values(array_filter($allScores, fn($x) => ($x['period_status'] ?? '') === 'closed'));

$trendLabels = [];
$trendValues = [];
foreach($closedScores as $s) {
  $trendLabels[] = $s['period_title'];
  $trendValues[] = $s['final_score'] !== null ? (float)$s['final_score'] : null;
}
$lastClosed = !empty($closedScores) ? $closedScores[count($closedScores)-1] : null;

// KPI
$kpi_total_tasks = count($items);
$kpi_submitted = 0; $kpi_pending = 0;
foreach($items as $it){
  $st = $it['response_status'] ?? null;
  if ($st === 'submitted') $kpi_submitted++;
  else if ($st !== 'draft') $kpi_pending++;
}
$kpi_closed_periods = count($closedScores);
$kpi_last_score = ($lastClosed && $lastClosed['final_score'] !== null) ? (float)$lastClosed['final_score'] : null;

ob_start(); ?>
<style>
  .soft-card{
    border-radius: 16px;
    border: 1px solid rgba(0,0,0,.06);
    box-shadow: 0 10px 22px rgba(0,0,0,.055);
    background:#fff;
  }
  .kpi-card{
    border-radius: 16px;
    border: 1px solid rgba(0,0,0,.06);
    box-shadow: 0 10px 22px rgba(0,0,0,.055);
    overflow:hidden;
    background:#fff;
  }
  .kpi-top{ height: 7px; opacity:.95; }
  .kpi-num{ font-size: 1.55rem; font-weight: 800; line-height:1.2; }
  .kpi-label{ color:#667085; }
  .mini-note{ color:#667085; font-size:.92rem; }
  .chart-wrap{
    background: rgba(255,255,255,.85);
    border-radius: 16px;
    border: 1px solid rgba(0,0,0,.06);
    padding: 10px;
  }
  .tight{ padding: 12px !important; } /* کاهش ارتفاع */
</style>

<div class="row g-3">
  <!-- KPI -->
  <div class="col-md-3">
    <div class="kpi-card">
      <div class="kpi-top" style="background: linear-gradient(90deg, rgba(255, 182, 193, .75), rgba(255, 205, 86, .65));"></div>
      <div class="tight">
        <div class="kpi-label">کارتابل</div>
        <div class="kpi-num"><?= (int)$kpi_total_tasks ?></div>
        <div class="mini-note">وظایف ارزیابی</div>
      </div>
    </div>
  </div>

  <div class="col-md-3">
    <div class="kpi-card">
      <div class="kpi-top" style="background: linear-gradient(90deg, rgba(187, 247, 208, .75), rgba(75, 192, 192, .65));"></div>
      <div class="tight">
        <div class="kpi-label">ثبت نهایی</div>
        <div class="kpi-num"><?= (int)$kpi_submitted ?></div>
        <div class="mini-note">ارسال‌شده</div>
      </div>
    </div>
  </div>

  <div class="col-md-3">
    <div class="kpi-card">
      <div class="kpi-top" style="background: linear-gradient(90deg, rgba(186, 230, 253, .75), rgba(153, 102, 255, .60));"></div>
      <div class="tight">
        <div class="kpi-label">دوره‌های بسته</div>
        <div class="kpi-num"><?= (int)$kpi_closed_periods ?></div>
        <div class="mini-note">نتیجه آماده</div>
      </div>
    </div>
  </div>

  <div class="col-md-3">
    <div class="kpi-card">
      <div class="kpi-top" style="background: linear-gradient(90deg, rgba(221, 214, 254, .75), rgba(173, 216, 230, .65));"></div>
      <div class="tight">
        <div class="kpi-label">آخرین نمره</div>
        <div class="kpi-num"><?= $kpi_last_score!==null ? number_format($kpi_last_score, 1) : '—' ?></div>
        <div class="mini-note">از ۱۰۰</div>
      </div>
    </div>
  </div>

  <!-- Charts -->
  <div class="col-lg-4">
    <div class="soft-card tight">
      <div class="fw-bold mb-2">روند نمره</div>
      <div class="chart-wrap">
        <?php if(count($closedScores) >= 2): ?>
          <canvas id="trendChart" height="190"></canvas>
        <?php else: ?>
          <div class="mini-note">حداقل دو دوره بسته لازم است.</div>
        <?php endif; ?>
      </div>
    </div>

    <div class="soft-card tight mt-3">
      <div class="fw-bold mb-2">تفکیک آخرین دوره بسته</div>
      <div class="chart-wrap">
        <?php if($lastClosed): ?>
          <div class="mini-note mb-2"><?= e($lastClosed['period_title']) ?></div>
          <canvas id="breakdownChart" height="190"></canvas>
        <?php else: ?>
          <div class="mini-note">هنوز دوره بسته‌ای وجود ندارد.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Worktray + Results -->
  <div class="col-lg-8">
    <div class="soft-card p-3 mb-3">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <div class="fw-bold">کارتابل ارزیابی‌ها</div>
        <div class="mini-note">نتایج بعد از بسته شدن دوره</div>
      </div>

      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>دوره</th><th>ارزیابی‌شونده</th><th>نوع</th><th>وضعیت</th><th>آخرین تغییر</th><th class="text-end"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($items as $it):
              $st = $it['response_status'] ?: null;
              [$txt,$clr] = badge_eval_status($st);
              [$pTxt,$pClr] = period_status_badge($it['period_status']);
            ?>
              <tr>
                <td>
                  <?= e($it['period_title']) ?>
                  <span class="badge badge-status text-bg-<?= e($pClr) ?> ms-2"><?= e($pTxt) ?></span>
                </td>
                <td><?= e($it['evaluatee_name']) ?></td>
                <td><?= e(rel_fa($it['relation_type'])) ?></td>
                <td><span class="badge badge-status text-bg-<?= e($clr) ?>"><?= e($txt) ?></span></td>
                <td class="mini-note"><?= e($it['response_updated_at'] ?? '—') ?></td>
                <td class="text-end">
                  <a class="btn btn-sm btn-primary" href="evaluate.php?assignment_id=<?= (int)$it['id'] ?>">مشاهده</a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if(empty($items)): ?>
              <tr><td colspan="6" class="mini-note">—</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="soft-card p-3">
      <div class="fw-bold mb-2">نتایج دوره‌های بسته</div>

      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>دوره</th><th>نمره نهایی</th><th>رفتاری</th><th>شایستگی</th><th>عملکردی</th><th>شکاف</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($closedScores as $s): ?>
              <tr>
                <td><?= e($s['period_title']) ?></td>
                <td class="fw-bold"><?= $s['final_score']!==null ? number_format((float)$s['final_score'], 2) : '—' ?></td>
                <td><?= $s['behavior_score']!==null ? number_format((float)$s['behavior_score'], 2) : '—' ?></td>
                <td><?= $s['competency_score']!==null ? number_format((float)$s['competency_score'], 2) : '—' ?></td>
                <td><?= $s['performance_score']!==null ? number_format((float)$s['performance_score'], 2) : '—' ?></td>
                <td><?= $s['gap_self_vs_others']!==null ? number_format((float)$s['gap_self_vs_others'], 2) : '—' ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if(empty($closedScores)): ?>
              <tr><td colspan="6" class="mini-note">—</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  const trendLabels = <?= json_encode($trendLabels, JSON_UNESCAPED_UNICODE) ?>;
  const trendValues = <?= json_encode($trendValues, JSON_UNESCAPED_UNICODE) ?>;

  <?php if(count($closedScores) >= 2): ?>
  new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: { labels: trendLabels, datasets: [{ label: 'نمره نهایی', data: trendValues, tension: 0.28, pointRadius: 3 }] },
    options: { responsive:true, plugins:{legend:{display:true}}, scales:{ y:{ suggestedMin:0, suggestedMax:100 } } }
  });
  <?php endif; ?>

  <?php if($lastClosed): ?>
  new Chart(document.getElementById('breakdownChart'), {
    type: 'bar',
    data: {
      labels: ['رفتاری','شایستگی','عملکردی'],
      datasets: [{
        label: 'نمره',
        data: [
          <?= $lastClosed['behavior_score']!==null ? (float)$lastClosed['behavior_score'] : 0 ?>,
          <?= $lastClosed['competency_score']!==null ? (float)$lastClosed['competency_score'] : 0 ?>,
          <?= $lastClosed['performance_score']!==null ? (float)$lastClosed['performance_score'] : 0 ?>
        ]
      }]
    },
    options: { responsive:true, plugins:{legend:{display:true}}, scales:{ y:{ suggestedMin:0, suggestedMax:100 } } }
  });
  <?php endif; ?>
</script>

<?php
$content = ob_get_clean();
$title = "داشبورد";
$tab = 'user_dashboard';
include __DIR__ . '/_layout.php';
