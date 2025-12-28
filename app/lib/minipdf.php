<?php
// Minimal FPDF (subset) - enough for simple tables.
// NOTE: This is NOT full FPDF. For production, replace with official FPDF.
// Kept minimal for demo.
class MiniPDF {
  private array $objects = [];
  private string $buffer = '';
  private int $pages = 0;
  private array $pageContents = [];
  private float $w = 595.28; // A4
  private float $h = 841.89;
  public function AddPage(): void { $this->pages++; $this->pageContents[$this->pages]=''; }
  public function Text(float $x, float $y, string $txt): void {
    $txt = str_replace(['\\','(',')'], ['\\\\','\\(','\\)'], $txt);
    $this->pageContents[$this->pages] .= sprintf("BT /F1 12 Tf %.2f %.2f Td (%s) Tj ET\n", $x, $this->h-$y, $txt);
  }
  public function Output(): string {
    // Very minimal single-font PDF using built-in Helvetica
    $out = "%PDF-1.4\n";
    $offsets = [0];
    $addObj = function(string $s) use (&$out,&$offsets) {
      $offsets[] = strlen($out);
      $out .= $s . "\n";
    };
    $addObj("1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj");
    $kids = [];
    $pageObjStart = 3;
    $contentObjStart = 3 + $this->pages;
    // Pages object placeholder after pages built
    // Font object will be last
    // Build page objects and content objects
    for ($i=1;$i<=$this->pages;$i++){
      $kids[] = ($pageObjStart+$i-1) . " 0 R";
    }
    $addObj("2 0 obj << /Type /Pages /Kids [ ".implode(' ',$kids)." ] /Count ".$this->pages." /MediaBox [0 0 ".$this->w." ".$this->h."] >> endobj");
    // page objects
    for ($i=1;$i<=$this->pages;$i++){
      $contentRef = ($contentObjStart+$i-1)." 0 R";
      $addObj(($pageObjStart+$i-1)." 0 obj << /Type /Page /Parent 2 0 R /Resources << /Font << /F1 ".($contentObjStart+$this->pages)." 0 R >> >> /Contents ".$contentRef." >> endobj");
    }
    // content objects
    for ($i=1;$i<=$this->pages;$i++){
      $c = $this->pageContents[$i];
      $addObj(($contentObjStart+$i-1)." 0 obj << /Length ".strlen($c)." >> stream\n".$c."endstream endobj");
    }
    // Font object: Helvetica
    $addObj(($contentObjStart+$this->pages)." 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj");
    // xref
    $xrefPos = strlen($out);
    $out .= "xref\n0 ".(count($offsets))."\n";
    $out .= "0000000000 65535 f \n";
    for($i=1;$i<count($offsets);$i++){
      $out .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $out .= "trailer << /Size ".count($offsets)." /Root 1 0 R >>\nstartxref\n".$xrefPos."\n%%EOF";
    return $out;
  }
}
