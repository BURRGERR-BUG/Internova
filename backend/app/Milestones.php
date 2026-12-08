<?php
declare(strict_types=1);
final class Milestones {
    public function __construct(private Repository $r,private array $u,private string $root){}
    private function value(string $key,int $max,bool $required=true): string {
        $v=$_POST[$key]??'';if(!is_string($v))throw new HttpError(422,'Invalid '.$key);$v=trim($v);
        if(($required&&$v==='')||strlen($v)>$max)throw new HttpError(422,'Check '.$key.' (maximum '.$max.' bytes).');return $v;
    }
    private function id(string $key): int {$v=filter_var($_POST[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($v===false)throw new HttpError(422,'Invalid '.$key);return $v;}
    private function tx(callable $fn): mixed {$this->r->db->beginTransaction();try{$v=$fn();$this->r->db->commit();return $v;}catch(Throwable $e){if($this->r->db->inTransaction())$this->r->db->rollBack();throw $e;}}
    private function deadline(): string {$v=$this->value('due_date',10);$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)throw new HttpError(422,'Invalid deadline.');return $v;}
    public function list(): array {
        [$where,$p]=$this->r->scoped($this->u,'a');
        return $this->r->all("SELECT a.id,a.student_id,m.title,m.description,m.due_date,u.name,s.original_name,s.notes,s.grade,s.feedback,s.submitted_at,COALESCE(s.status,CASE WHEN m.due_date < ? THEN 'overdue' ELSE 'not submitted' END) AS status FROM milestone_assignments a JOIN milestones m ON m.id=a.milestone_id JOIN users u ON u.id=a.student_id LEFT JOIN milestone_submissions s ON s.assignment_id=a.id WHERE $where ORDER BY m.due_date,a.id",array_merge([date('Y-m-d')],$p));
    }
    private function assignment(int $id,bool $lock=false): array {
        [$where,$p]=$this->r->scoped($this->u,'a');$row=$this->r->one("SELECT a.*,m.title,m.due_date FROM milestone_assignments a JOIN milestones m ON m.id=a.milestone_id WHERE a.id=? AND $where".($lock?' FOR UPDATE':''),array_merge([$id],$p));if(!$row)throw new HttpError(404,'Milestone not found.');return $row;
    }
    private function file(): array {
        $f=$_FILES['report']??null;if(!is_array($f)||!is_string($f['name']??null)||!is_string($f['tmp_name']??null)||!is_int($f['size']??null)||($f['error']??null)!==UPLOAD_ERR_OK||$f['size']<5||$f['size']>5242880||!is_uploaded_file($f['tmp_name']))throw new HttpError(422,'Select a PDF up to 5 MB.');
        if(strtolower(pathinfo($f['name'],PATHINFO_EXTENSION))!=='pdf'||(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])!=='application/pdf'||file_get_contents($f['tmp_name'],false,null,0,5)!=='%PDF-')throw new HttpError(422,'Only valid PDF files are accepted.');
        $name=bin2hex(random_bytes(32)).'.pdf';if(!move_uploaded_file($f['tmp_name'],$this->root.'/storage/'.$name))throw new HttpError(500,'Could not store PDF.');return [$name,substr(basename($f['name']),0,255),$f['size']];
    }
    public function mutate(string $action): array {
        $actor=(int)$this->u['id'];$now=date('Y-m-d H:i:s');
        if($action==='milestone-create'){
            Middleware::requireRole($this->u,['mentor','admin']);$sid=$this->id('student_id');$title=$this->value('title',160);$desc=$this->value('description',3000);$due=$this->deadline();
            [$where,$p]=$this->r->scoped($this->u,'p');if(!$this->r->one("SELECT p.student_id FROM placements p JOIN users u ON u.id=p.student_id WHERE p.student_id=? AND u.active=1 AND $where",array_merge([$sid],$p)))throw new HttpError(403,'Student is not available to you.');
            $this->tx(function()use($actor,$sid,$title,$desc,$due){$this->r->run('INSERT INTO milestones(title,description,due_date,creator_id) VALUES(?,?,?,?)',[$title,$desc,$due,$actor]);$mid=(int)$this->r->db->lastInsertId();$this->r->run('INSERT INTO milestone_assignments(milestone_id,student_id) VALUES(?,?)',[$mid,$sid]);$this->r->audit($actor,'milestone-create','milestone:'.$mid,'Student '.$sid);});
        }elseif($action==='milestone-edit'){
            Middleware::requireRole($this->u,['admin']);$id=$this->id('id');$title=$this->value('title',160);$desc=$this->value('description',3000);$due=$this->deadline();$reason=$this->value('reason',500);
            $this->tx(function()use($id,$title,$desc,$due,$reason,$actor){$a=$this->assignment($id,true);$this->r->run('UPDATE milestones SET title=?,description=?,due_date=? WHERE id=?',[$title,$desc,$due,$a['milestone_id']]);$this->r->audit($actor,'milestone-edit','assignment:'.$id,$reason);});
        }elseif($action==='milestone-submit'){
            Middleware::requireRole($this->u,['student']);$id=$this->id('id');$this->assignment($id);$notes=$this->value('notes',3000,false);[$name,$original,$size]=$this->file();
            try{$old=$this->tx(function()use($id,$name,$original,$size,$notes,$now){$this->assignment($id,true);$s=$this->r->one('SELECT * FROM milestone_submissions WHERE assignment_id=? FOR UPDATE',[$id]);if($s&&$s['status']!=='rejected')throw new HttpError(409,'Only rejected submissions can be replaced.');if($s){$this->r->run("UPDATE milestone_submissions SET storage_name=?,original_name=?,size_bytes=?,notes=?,status='pending',grade=NULL,feedback='',reviewer_id=NULL,submitted_at=?,reviewed_at=NULL WHERE assignment_id=?",[$name,$original,$size,$notes,$now,$id]);}else{$this->r->run('INSERT INTO milestone_submissions(assignment_id,storage_name,original_name,size_bytes,notes,submitted_at) VALUES(?,?,?,?,?,?)',[$id,$name,$original,$size,$notes,$now]);}return $s['storage_name']??null;});}catch(Throwable $e){@unlink($this->root.'/storage/'.$name);throw $e;}
            if($old&&preg_match('/^[a-f0-9]{64}\.pdf$/D',$old))@unlink($this->root.'/storage/'.$old);
        }elseif($action==='milestone-review'){
            Middleware::requireRole($this->u,['mentor','admin']);$id=$this->id('id');$status=$this->value('status',10);if(!in_array($status,['approved','rejected'],true))throw new HttpError(422,'Invalid decision.');$feedback=$this->value('feedback',500);$grade=filter_var($_POST['grade']??null,FILTER_VALIDATE_FLOAT);if($grade===false||$grade<0||$grade>100)throw new HttpError(422,'Grade must be 0–100.');
            $this->tx(function()use($id,$status,$grade,$feedback,$actor,$now){$this->assignment($id,true);$s=$this->r->one('SELECT status FROM milestone_submissions WHERE assignment_id=? FOR UPDATE',[$id]);if(!$s||($s['status']!=='pending'&&$this->u['role']!=='admin'))throw new HttpError(409,'Only pending submissions may be reviewed by mentors.');$this->r->run('UPDATE milestone_submissions SET status=?,grade=?,feedback=?,reviewer_id=?,reviewed_at=? WHERE assignment_id=?',[$status,$grade,$feedback,$actor,$now,$id]);$this->r->audit($actor,'milestone-review','assignment:'.$id,$status.'; grade '.$grade);});
        }else throw new HttpError(404,'Unknown milestone action.');
        return ['message'=>'Milestone changes saved.'];
    }
    public function download(int $id): never {
        $this->assignment($id);$s=$this->r->one('SELECT storage_name FROM milestone_submissions WHERE assignment_id=?',[$id]);if(!$s||!preg_match('/^[a-f0-9]{64}\.pdf$/D',$s['storage_name']))throw new HttpError(404,'Submission not found.');$path=$this->root.'/storage/'.$s['storage_name'];if(!is_file($path))throw new HttpError(404,'File unavailable.');header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="milestone-'.$id.'.pdf"');header('Content-Length: '.filesize($path));readfile($path);exit;
    }
}
