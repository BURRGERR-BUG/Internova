<?php
declare(strict_types=1);
final class ReportGenerator {
    public function __construct(private Repository $r,private array $u,private string $root){}
    private function clean(mixed $v): string {return preg_replace('/[\x00-\x1F\x7F]+/u',' ',(string)$v)??'';}
    public function lines(string $type,int $sid=0): array {
        $students=$this->r->students($this->u);
        if($sid){$students=array_values(array_filter($students,fn($s)=>(int)$s['student_id']===$sid));if(!$students)throw new HttpError(404,'Student not found.');}
        if(!in_array($type,['summary','dtr','weekly','evaluations'],true))throw new HttpError(404,'Unknown report type.');
        $allowed=array_column($students,'student_id');
        $lines=['INTERNOVA | '.strtoupper($type==='dtr'?'Daily time record':$type),'Generated: '.date('Y-m-d H:i:s').' (Philippine time)',''];
        foreach($students as $s){$lines[]=$this->clean($s['name']).' | '.$this->clean($s['agency']?:'Unassigned');$lines[]='Approved: '.number_format((int)$s['approved_minutes']/60,2).' / '.$s['required_hours'].' h | '.$s['percent'].'% | '.$s['risk'];$lines[]='';}
        if($type==='dtr')foreach($this->r->logs($this->u) as $l){if(!in_array($l['student_id'],$allowed))continue;$lines[]=$this->clean($l['name']).' | '.$l['work_date'].' | '.substr($l['clock_in'],11,5).' - '.($l['clock_out']?substr($l['clock_out'],11,5):'open').' | '.number_format((int)$l['minutes']/60,2).' h | '.$l['status'];$lines[]='Tasks: '.$this->clean($l['tasks']);$lines[]='';}
        if(in_array($type,['weekly','evaluations'],true))foreach($this->r->reports($this->u) as $r){if(!in_array($r['student_id'],$allowed))continue;$lines[]=$this->clean($r['name']).' | '.$r['week_start'].' | '.$this->clean($r['title']);$lines[]='Status: '.$r['status'].' | Grade: '.($r['grade']??'Not graded');$lines[]='Feedback: '.$this->clean($r['feedback']);$lines[]='';}
        if($type==='evaluations')foreach((new Milestones($this->r,$this->u,$this->root))->list() as $m){if(!in_array($m['student_id'],$allowed))continue;$lines[]=$this->clean($m['name']).' | Milestone: '.$this->clean($m['title']).' | '.$m['status'].' | Grade: '.($m['grade']??'Not graded');$lines[]='Feedback: '.$this->clean($m['feedback']);$lines[]='';}
        if(!$students)$lines[]='No records available.';return $lines;
    }
    public function download(string $type,int $sid=0): never {
        $lines=$this->lines($type,$sid);$autoload=$this->root.'/vendor/autoload.php';if(is_file($autoload))require_once $autoload;
        if(class_exists('FPDF')){
            $pdf=new FPDF('P','mm','A4');$pdf->SetAutoPageBreak(true,15);$pdf->AddPage();$pdf->SetTextColor(30,27,75);$pdf->SetFont('Arial','B',15);$pdf->MultiCell(0,8,self::latin(array_shift($lines)));$pdf->SetFont('Arial','',10);foreach($lines as $line)$pdf->MultiCell(0,5,self::latin($line));$bytes=$pdf->Output('S');
        }else{$bytes=self::basicPdf($lines);}
        header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="internova-'.$type.'.pdf"');header('Content-Length: '.strlen($bytes));echo $bytes;exit;
    }
    private static function latin(string $v): string {return iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$v)?:($v==='0'?'0':'');}
    // Dependency-free fallback for local demos. Install FPDF for the recommended library engine.
    public static function basicPdf(array $lines): string {
        $wrapped=[];foreach($lines as $line)foreach(explode("\n",wordwrap(self::latin((string)$line),88,"\n",true)) as $part)$wrapped[]=$part;
        $pages=array_chunk($wrapped?:['Internova'],48);$objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>'];$kids=[];
        foreach($pages as $i=>$page){$pid=4+$i*2;$cid=$pid+1;$kids[]="$pid 0 R";$stream="BT /F1 10 Tf 14 TL 0.118 0.106 0.294 rg 42 790 Td\n";foreach($page as $line){$safe=strtr($line,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']);$stream.="($safe) Tj T*\n";}$stream.="ET\n";$objects[$pid]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents $cid 0 R >>";$objects[$cid]='<< /Length '.strlen($stream).">>\nstream\n".$stream.'endstream';}
        $objects[2]='<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);$pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offsets=[0];foreach($objects as $id=>$obj){$offsets[$id]=strlen($pdf);$pdf.="$id 0 obj\n$obj\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 ".count($offsets)."\n0000000000 65535 f \n";for($i=1;$i<count($offsets);$i++)$pdf.=sprintf("%010d 00000 n \n",$offsets[$i]);return $pdf.'trailer << /Size '.count($offsets)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}
