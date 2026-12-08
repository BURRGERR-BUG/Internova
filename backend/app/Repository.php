<?php
declare(strict_types=1);
final class Repository {
    public function __construct(public PDO $db) {}
    public function all(string $sql, array $params=[]): array { $s=$this->db->prepare($sql); $s->execute($params); return $s->fetchAll(); }
    public function one(string $sql,array $params=[]): ?array { return $this->all($sql,$params)[0]??null; }
    public function run(string $sql,array $params=[]): void { $s=$this->db->prepare($sql); $s->execute($params); }
    public function audit(int $actor,string $action,string $target,string $details=''): void { $this->run('INSERT INTO audit_logs(actor_id,action,target,details,ip_address) VALUES(?,?,?,?,?)',[$actor,$action,$target,substr($details,0,500),$_SERVER['REMOTE_ADDR']??'CLI']); }
    public function scoped(array $u,string $alias='l'): array {
        return match($u['role']) {'student'=>["$alias.student_id = ?",[$u['id']]],'mentor'=>["$alias.student_id IN (SELECT student_id FROM placements WHERE mentor_id=?)",[$u['id']]],default=>['1=1',[]]};
    }
    public function logs(array $u): array { [$where,$p]=$this->scoped($u); return $this->all("SELECT l.*,u.name,COALESCE(TIMESTAMPDIFF(MINUTE,l.clock_in,l.clock_out),0) AS minutes FROM daily_logs l JOIN users u ON u.id=l.student_id WHERE $where ORDER BY l.work_date DESC,l.id DESC",$p); }
    public function reports(array $u): array { [$where,$p]=$this->scoped($u,'r'); return $this->all("SELECT r.id,r.student_id,r.week_start,r.title,r.original_name,r.status,r.grade,r.feedback,u.name FROM reports r JOIN users u ON u.id=r.student_id WHERE $where ORDER BY r.week_start DESC",$p); }
    public function students(array $u,string $search='',string $risk='',int $mentor=0): array {
        [$where,$p]=$this->scoped($u,'p');
        if($search!==''){$where.=' AND (u.name LIKE ? OR p.agency LIKE ? OR u.email LIKE ?)';$term='%'.$search.'%';array_push($p,$term,$term,$term);}
        if($mentor>0){$where.=' AND p.mentor_id=?';$p[]=$mentor;}
        $rows=$this->all("SELECT p.*,u.name,u.email,u.active,m.name mentor_name,COALESCE(t.approved,0) approved_minutes,COALESCE(t.pending,0) pending_minutes FROM placements p JOIN users u ON u.id=p.student_id LEFT JOIN users m ON m.id=p.mentor_id LEFT JOIN (SELECT student_id,SUM(CASE WHEN status='approved' THEN TIMESTAMPDIFF(MINUTE,clock_in,clock_out) ELSE 0 END) approved,SUM(CASE WHEN status='pending' THEN TIMESTAMPDIFF(MINUTE,clock_in,clock_out) ELSE 0 END) pending FROM daily_logs GROUP BY student_id) t ON t.student_id=p.student_id WHERE $where ORDER BY u.name",$p);
        foreach($rows as &$r){ $r['percent']=min(100,round(100*(int)$r['approved_minutes']/max(1,(int)$r['required_hours']*60),1)); $r['risk']='Not scheduled'; if($r['percent']>=100)$r['risk']='Completed'; elseif($r['start_date']&&$r['end_date']){ $start=strtotime($r['start_date']);$end=strtotime($r['end_date']);$now=strtotime(date('Y-m-d')); $expected=100*max(0,min(1,($now-$start)/max(86400,$end-$start))); $r['risk']=($now >= $end || $expected-$r['percent']>15)?'At risk':'On track'; } } unset($r); return $risk===''?$rows:array_values(array_filter($rows,fn($r)=>$r['risk']===$risk));
    }
}
