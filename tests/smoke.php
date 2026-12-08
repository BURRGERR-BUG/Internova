<?php
declare(strict_types=1);
require __DIR__.'/../backend/app/Middleware.php';
require __DIR__.'/../backend/app/ReportGenerator.php';
function check(bool $value,string $label): void {if(!$value)throw new RuntimeException('FAIL '.$label);echo "PASS $label\n";}
try{Middleware::requireRole(null,['student']);throw new RuntimeException('Expected 401');}catch(HttpError $e){check($e->status===401,'anonymous role denied');}
try{Middleware::requireRole(['role'=>'student'],['admin']);throw new RuntimeException('Expected 403');}catch(HttpError $e){check($e->status===403,'student cannot access admin');}
check(Middleware::requireRole(['role'=>'admin'],['admin'])['role']==='admin','valid role accepted');
$_SESSION=['csrf'=>'test-token'];$_SERVER['HTTP_X_CSRF_TOKEN']='wrong';try{Middleware::csrf();throw new RuntimeException('Expected CSRF 403');}catch(HttpError $e){check($e->status===403,'invalid CSRF rejected');}
$_SERVER['HTTP_X_CSRF_TOKEN']='test-token';Middleware::csrf();check(true,'valid CSRF accepted');
$pdf=ReportGenerator::basicPdf(['Internova (test)', 'Escaped \\ value', ...array_fill(0,100,'Sample row')]);check(str_starts_with($pdf,'%PDF-1.4')&&str_contains($pdf,'/Count 3')&&str_ends_with($pdf,"%%EOF\n"),'multi-page PDF fallback');
$hash=password_hash('test-password-123',PASSWORD_BCRYPT);check(password_verify('test-password-123',$hash)&&!password_verify('wrong',$hash),'bcrypt round trip');
echo "Smoke checks complete. These do not connect to MySQL. See docs/TEST_PLAN.md.\n";
