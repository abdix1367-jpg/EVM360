<?php
require_once __DIR__ . '/../../app/core/auth.php';
require_once __DIR__ . '/../../app/core/db.php';
require_once __DIR__ . '/../../app/lib/minipdf.php';
require_login(); require_role(['admin']);

$pid = (int)($_GET['period_id'] ?? 0);
if(!$pid) die("period_id required");

$p = db()->prepare("SELECT * FROM periods WHERE id=?"); $p->execute([$pid]); $period=$p->fetch();
if(!$period) die("period not found");

$st = db()->prepare("
  SELECT u.full_name, ps.final_score, ps.behavior_score, ps.competency_score, ps.performance_score
  FROM period_scores ps
  JOIN users u ON u.id=ps.user_id
  WHERE ps.period_id=?
  ORDER BY ps.final_score DESC
");
$st->execute([$pid]);
$rows = $st->fetchAll();

$pdf = new MiniPDF();
$pdf->AddPage();
$pdf->Text(40, 40, "HR360 Report - ".$period['title']);
$y = 70;
$pdf->Text(40, $y, "Name"); $pdf->Text(260, $y, "Final"); $pdf->Text(310, $y, "Beh"); $pdf->Text(350, $y, "Comp"); $pdf->Text(420, $y, "Perf");
$y += 20;
foreach($rows as $r){
  $name = $r['full_name'];
  $pdf->Text(40, $y, $name);
  $pdf->Text(260, $y, $r['final_score']===null?'-':number_format((float)$r['final_score'],2));
  $pdf->Text(310, $y, $r['behavior_score']===null?'-':number_format((float)$r['behavior_score'],2));
  $pdf->Text(350, $y, $r['competency_score']===null?'-':number_format((float)$r['competency_score'],2));
  $pdf->Text(420, $y, $r['performance_score']===null?'-':number_format((float)$r['performance_score'],2));
  $y += 18;
  if($y>800){ $pdf->AddPage(); $y=50; }
}

$out = $pdf->Output();
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="report_'.$pid.'.pdf"');
echo $out;
