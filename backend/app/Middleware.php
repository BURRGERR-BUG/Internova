<?php
declare(strict_types=1);
final class HttpError extends RuntimeException { public function __construct(public int $status,string $message){parent::__construct($message);} }
final class Middleware {
    public static function start(): void { ini_set('session.use_strict_mode','1'); session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','path'=>'/']); session_start(); $_SESSION['csrf']??=bin2hex(random_bytes(32)); }
    public static function user(Repository $repo): ?array { if(!isset($_SESSION['uid']))return null; $u=$repo->one('SELECT id,name,email,role,active FROM users WHERE id=? AND active=1',[$_SESSION['uid']]); if(!$u)unset($_SESSION['uid']); return $u; }
    public static function requireRole(?array $u,array $roles): array { if(!$u)throw new HttpError(401,'Please log in.'); if(!in_array($u['role'],$roles,true))throw new HttpError(403,'You do not have permission.'); return $u; }
    public static function csrf(): void { $token=$_SERVER['HTTP_X_CSRF_TOKEN']??$_POST['csrf']??''; if(!is_string($token)||!hash_equals($_SESSION['csrf'],$token))throw new HttpError(403,'Invalid security token. Refresh and retry.'); }
    public static function logAdministrativeAction(RateLimiter $limiter,?array $u,string $path): void {
        if(($u['role']??'')!=='admin')return;
        try{$limiter->log($u,'admin-action',$path);}catch(Throwable $e){error_log('Administrative security log: '.$e->getMessage());}
    }
}
