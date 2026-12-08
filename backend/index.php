<?php
declare(strict_types=1);
$root=dirname(__DIR__);$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$method=$_SERVER['REQUEST_METHOD'];
$assets=['/static/css/style.css'=>'text/css','/static/js/app.js'=>'application/javascript','/static/vendor/bootstrap.min.css'=>'text/css','/static/vendor/bootstrap.bundle.min.js'=>'application/javascript'];
if(isset($assets[$path])){header('Content-Type: '.$assets[$path]);header('X-Content-Type-Options: nosniff');readfile($root.$path);exit;}
require __DIR__.'/config/Database.php';require __DIR__.'/app/Repository.php';require __DIR__.'/app/Middleware.php';require __DIR__.'/app/Controller.php';require __DIR__.'/app/RateLimiter.php';require __DIR__.'/app/Milestones.php';require __DIR__.'/app/ReportGenerator.php';
function e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function jsonResponse(array $data,int $status=200): never {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_THROW_ON_ERROR);exit;}
$api=str_starts_with($path,'/api/');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: same-origin');header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");header('Cache-Control: no-store');
$limiter=null;$u=null;
try {
    Middleware::start();$r=new Repository(Database::connect());$u=Middleware::user($r);$c=new Controller($r,$u,$root);
    $limiter=new RateLimiter($r);
    if($api)$limiter->check($u,$path,$method);
    if(in_array($method,['POST','PUT','PATCH','DELETE'],true))Middleware::csrf();
    if($method==='GET'&&$path==='/api/students'){
        $who=Middleware::requireRole($u,['mentor','admin']);$q=$_GET['q']??'';$risk=$_GET['risk']??'';$mentor=filter_var($_GET['mentor']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        if(!is_string($q)||strlen($q)>190||!is_string($risk)||!in_array($risk,['','On track','At risk','Completed','Not scheduled'],true)||$mentor===false)throw new HttpError(422,'Invalid filter.');
        jsonResponse(['students'=>$r->students($who,trim($q),$risk,$mentor)]);
    }
    if($method==='GET'&&$path==='/api/milestones')jsonResponse(['milestones'=>(new Milestones($r,Middleware::requireRole($u,['student','mentor','admin']),$root))->list()]);
    if($method==='POST'&&preg_match('~^/api/(milestone-create|milestone-edit|milestone-submit|milestone-review)$~',$path,$m)){$result=(new Milestones($r,Middleware::requireRole($u,['student','mentor','admin']),$root))->mutate($m[1]);Middleware::logAdministrativeAction($limiter,$u,$path);jsonResponse($result);}
    if($method==='GET'&&preg_match('~^/milestone-files/(\d+)$~',$path,$m))(new Milestones($r,Middleware::requireRole($u,['student','mentor','admin']),$root))->download((int)$m[1]);
    if($method==='GET'&&preg_match('~^/pdf/(summary|dtr|weekly|evaluations)$~',$path,$m)){
        $who=Middleware::requireRole($u,['student','mentor','admin']);$sid=filter_var($_GET['student_id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($sid===false)throw new HttpError(422,'Invalid student.');(new ReportGenerator($r,$who,$root))->download($m[1],$sid);
    }
    if($method==='POST'&&preg_match('~^/api/(login|register|logout)$~',$path,$m))jsonResponse($c->auth($m[1]));
    if($method==='GET'&&$path==='/api/dashboard')jsonResponse($c->data());
    if($method==='POST'&&preg_match('~^/api/([a-z-]+)$~',$path,$m)){$result=$c->mutate($m[1]);Middleware::logAdministrativeAction($limiter,$u,$path);jsonResponse($result);}
    if($method==='GET'&&preg_match('~^/reports/(\d+)$~',$path,$m))$c->download((int)$m[1]);
    if($method==='GET'&&$path==='/export')$c->export();
    if($method!=='GET')throw new HttpError(405,'Method not allowed.');
    if($path==='/'){header('Location: '.($u?'/dashboard':'/login'));exit;}
    if(in_array($path,['/login','/register'],true)){if($u){header('Location: /dashboard');exit;}$register=$path==='/register';require $root.'/templates/auth.php';exit;}
    if($path==='/dashboard'){if(!$u){header('Location: /login');exit;}require $root.'/templates/dashboard.php';exit;}
    throw new HttpError(404,'Page not found.');
} catch(HttpError $ex){if($limiter&&in_array($ex->status,[401,403],true)){try{$limiter->log($u,$ex->status===401?'authentication-denied':'access-denied',$path);}catch(Throwable $logError){error_log($logError->getMessage());}}if($api)jsonResponse(['message'=>$ex->getMessage()],$ex->status);if($ex->status===401){header('Location: /login');exit;}http_response_code($ex->status);echo '<h1>'.e($ex->status).'</h1><p>'.e($ex->getMessage()).'</p><a href="/">Home</a>';}
catch(PDOException $ex){error_log($ex->getMessage());$duplicate=$ex->getCode()==='23000';$message=$duplicate?'This record or email already exists.':'Database operation failed. Check setup or server log.';if($api)jsonResponse(['message'=>$message],$duplicate?409:500);http_response_code(500);echo e($message);}
catch(Throwable $ex){error_log($ex->getMessage());if($api)jsonResponse(['message'=>'Server error. Check server log.'],500);http_response_code(500);echo 'Server setup error. Check the VS Code terminal and README.';}
