<?php
require_once __DIR__ . '/../core/db.php';

/**
 * تبدیل امتیاز لیکرت 1..5 به امتیاز سوال (0..points)
 * اینجا 1 => 20% و 5 => 100% (امتیاز/5)
 */
function likert_points(int $score, int $points): float {
  if ($points <= 0) return 0.0;
  if ($score < 1) $score = 1;
  if ($score > 5) $score = 5;
  return ($score / 5.0) * $points;
}

/**
 * محاسبه نمره 0..100 برای یک فرد در یک دوره
 * - فقط سوالات likert امتیازدهی می‌شوند
 * - سوالات descriptive در محاسبه نمی‌آیند
 * - ابتدا در هر دسته درصد 0..100 محاسبه می‌شود، سپس:
 *   1) وزن ارزیاب‌ها اعمال می‌شود (برای هر دسته)
 *   2) وزن دسته‌ها اعمال می‌شود (نمره نهایی)
 */
function compute_person_score(int $period_id, int $person_id): array {
  // وزن دسته‌ها
  $w = db()->prepare("SELECT category, weight FROM period_category_weights WHERE period_id=?");
  $w->execute([$period_id]);
  $catw = ['behavior'=>0.33, 'competency'=>0.33, 'performance'=>0.34];
  foreach ($w->fetchAll() as $row) $catw[$row['category']] = (float)$row['weight'];

  // وزن ارزیاب‌ها (بدون مشتری)
  $ew = db()->prepare("SELECT relation_type, weight FROM period_evaluator_weights WHERE period_id=?");
  $ew->execute([$period_id]);
  $relw = ['self'=>0.10, 'manager'=>0.40, 'peer'=>0.25, 'subordinate'=>0.25];
  foreach ($ew->fetchAll() as $row) $relw[$row['relation_type']] = (float)$row['weight'];

  /**
   * برای هر relation_type و category:
   * achieved_points = SUM( (score/5)*points )
   * total_points = SUM(points)
   * percent = achieved_points / total_points * 100
   */
  $stmt = db()->prepare("
    SELECT q.category, a.relation_type,
           SUM( (ri.score / 5.0) * q.points ) AS achieved_points,
           SUM( q.points ) AS total_points
    FROM responses r
    JOIN assignments a ON a.id=r.assignment_id
    JOIN response_items ri ON ri.response_id=r.id
    JOIN questions q ON q.id=ri.question_id
    WHERE r.period_id=? AND a.evaluatee_id=? AND r.status='submitted'
      AND q.q_type='likert'
    GROUP BY q.category, a.relation_type
  ");
  $stmt->execute([$period_id, $person_id]);
  $rows = $stmt->fetchAll();

  $cat_rel_percent = []; // [cat][rel] => percent
  foreach ($rows as $r) {
    $cat = $r['category'];
    $rel = $r['relation_type'];
    $ach = (float)$r['achieved_points'];
    $tot = (float)$r['total_points'];
    if ($tot <= 0) continue;
    $cat_rel_percent[$cat][$rel] = ($ach / $tot) * 100.0;
  }

  // تجمیع هر دسته با وزن ارزیاب‌ها
  $cat_final = ['behavior'=>null,'competency'=>null,'performance'=>null];
  foreach (['behavior','competency','performance'] as $cat) {
    if (empty($cat_rel_percent[$cat])) continue;

    $num = 0.0; $den = 0.0;
    foreach ($cat_rel_percent[$cat] as $rel=>$percent) {
      $wt = $relw[$rel] ?? 0.0;
      if ($wt <= 0) continue;
      $num += $percent * $wt;
      $den += $wt;
    }
    if ($den > 0) $cat_final[$cat] = $num / $den;
  }

  // نمره نهایی با وزن دسته‌ها (0..100)
  $final = 0.0; $den = 0.0;
  foreach (['behavior','competency','performance'] as $cat) {
    if ($cat_final[$cat] === null) continue;
    $wc = (float)($catw[$cat] ?? 0.0);
    if ($wc <= 0) continue;
    $final += $cat_final[$cat] * $wc;
    $den += $wc;
  }
  $final_score = ($den > 0) ? ($final / $den) : null;

  // شکاف خود/دیگران (برحسب درصد کلی 0..100)
  $self_stmt = db()->prepare("
    SELECT
      SUM( (ri.score / 5.0) * q.points ) AS achieved_points,
      SUM( q.points ) AS total_points
    FROM responses r
    JOIN assignments a ON a.id=r.assignment_id
    JOIN response_items ri ON ri.response_id=r.id
    JOIN questions q ON q.id=ri.question_id
    WHERE r.period_id=? AND a.evaluatee_id=? AND a.relation_type='self' AND r.status='submitted'
      AND q.q_type='likert'
  ");
  $self_stmt->execute([$period_id, $person_id]);
  $selfRow = $self_stmt->fetch();
  $self = null;
  if ($selfRow && (float)$selfRow['total_points'] > 0) {
    $self = ((float)$selfRow['achieved_points'] / (float)$selfRow['total_points']) * 100.0;
  }

  $oth_stmt = db()->prepare("
    SELECT
      SUM( (ri.score / 5.0) * q.points ) AS achieved_points,
      SUM( q.points ) AS total_points
    FROM responses r
    JOIN assignments a ON a.id=r.assignment_id
    JOIN response_items ri ON ri.response_id=r.id
    JOIN questions q ON q.id=ri.question_id
    WHERE r.period_id=? AND a.evaluatee_id=? AND a.relation_type<>'self' AND r.status='submitted'
      AND q.q_type='likert'
  ");
  $oth_stmt->execute([$period_id, $person_id]);
  $othRow = $oth_stmt->fetch();
  $others = null;
  if ($othRow && (float)$othRow['total_points'] > 0) {
    $others = ((float)$othRow['achieved_points'] / (float)$othRow['total_points']) * 100.0;
  }

  $gap = (is_numeric($self) && is_numeric($others)) ? ((float)$self - (float)$others) : null;

  return [
    'final_score' => $final_score,
    'cats' => $cat_final,
    'gap_self_vs_others' => $gap,
  ];
}

function recompute_period_scores(int $period_id): void {
  $people = db()->prepare("SELECT DISTINCT evaluatee_id FROM assignments WHERE period_id=?");
  $people->execute([$period_id]);

  foreach ($people->fetchAll() as $p) {
    $pid = (int)$p['evaluatee_id'];
    $res = compute_person_score($period_id, $pid);

    $stmt = db()->prepare("
      INSERT INTO period_scores(period_id, user_id, final_score, behavior_score, competency_score, performance_score, gap_self_vs_others, computed_at)
      VALUES(?,?,?,?,?,?,?,NOW())
      ON DUPLICATE KEY UPDATE
        final_score=VALUES(final_score),
        behavior_score=VALUES(behavior_score),
        competency_score=VALUES(competency_score),
        performance_score=VALUES(performance_score),
        gap_self_vs_others=VALUES(gap_self_vs_others),
        computed_at=NOW()
    ");
    $stmt->execute([
      $period_id, $pid,
      $res['final_score'],
      $res['cats']['behavior'],
      $res['cats']['competency'],
      $res['cats']['performance'],
      $res['gap_self_vs_others']
    ]);
  }
}
