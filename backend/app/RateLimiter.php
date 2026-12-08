<?php
declare(strict_types=1);
final class RateLimiter {
    public function __construct(private Repository $r) {}
    public function log(?array $user,string $action,string $path): void {
        $this->r->run('INSERT INTO security_logs(actor_id,action,route,ip_address) VALUES(?,?,?,?)',[$user['id']??null,$action,substr($path,0,160),substr($_SERVER['REMOTE_ADDR']??'CLI',0,45)]);
    }
    public function check(?array $user,string $path,string $method): void {
        $ip=$_SERVER['REMOTE_ADDR']??'unknown';
        $login=$method==='POST'&&$path==='/api/login';
        $register=$method==='POST'&&$path==='/api/register';
        // Independent limits: all API requests per user+IP; login/registration per IP across sessions.
        $this->bucket('api:'.$ip.':'.($user['id']??'guest'),120,60,$user,$path);
        if($login)$this->bucket('login:'.$ip,8,60,$user,$path);
        if($register)$this->bucket('register:'.$ip,10,3600,$user,$path);
        if(random_int(1,100)===1)$this->r->run('DELETE FROM api_rate_limits WHERE window_start < ?',[time()-7200]);
    }
    private function bucket(string $key,int $limit,int $seconds,?array $user,string $path): void {
        $now=time();$start=intdiv($now,$seconds)*$seconds;$key=hash('sha256',$key);
        $this->r->db->beginTransaction();
        try {
            $this->r->run('INSERT INTO api_rate_limits(bucket_key,window_start,hits) VALUES(?,?,0) ON DUPLICATE KEY UPDATE bucket_key=bucket_key',[$key,$start]);
            $row=$this->r->one('SELECT window_start,hits FROM api_rate_limits WHERE bucket_key=? FOR UPDATE',[$key]);
            $hits=(int)$row['window_start']===$start?(int)$row['hits']:0;
            $hits=min($limit+2,$hits+1);
            $this->r->run('UPDATE api_rate_limits SET window_start=?,hits=? WHERE bucket_key=?',[$start,$hits,$key]);
            $this->r->db->commit();
        } catch(Throwable $e){if($this->r->db->inTransaction())$this->r->db->rollBack();throw $e;}
        if($hits>$limit){if($hits===$limit+1)$this->log($user,'rate-limit',$path);header('Retry-After: '.max(1,$start+$seconds-time()));throw new HttpError(429,'Too many requests. Please try again later.');}
    }
}
