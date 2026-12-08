<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit('CLI only');
require __DIR__.'/config/Database.php';
$root=dirname(__DIR__);
$ok=true;
foreach(['pdo_mysql','fileinfo','iconv','session'] as $ext){$loaded=extension_loaded($ext);echo ($loaded?'PASS':'FAIL')." PHP extension $ext\n";$ok=$ok&&$loaded;}
$w=is_writable($root.'/storage');echo ($w?'PASS':'FAIL')." private storage writable\n";$ok=$ok&&$w;
try{$db=Database::connect();echo "PASS database connection\n";$existing=$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);foreach(['users','placements','daily_logs','reports','audit_logs','milestones','milestone_assignments','milestone_submissions','api_rate_limits','security_logs'] as $t){$found=in_array($t,$existing,true);echo ($found?'PASS':'FAIL')." table $t\n";$ok=$ok&&$found;}$admin=(int)$db->query("SELECT COUNT(*) FROM users WHERE role='admin' AND active=1")->fetchColumn()>0;echo ($admin?'PASS':'FAIL')." active administrator\n";$ok=$ok&&$admin;}catch(Throwable $e){echo 'FAIL database: '.$e->getMessage().PHP_EOL;$ok=false;}
$autoload=$root.'/vendor/autoload.php';if(is_file($autoload))require_once $autoload;echo class_exists('FPDF')?"PASS FPDF installed\n":"NOTE FPDF not installed; bundled PDF fallback available. Run composer install for the library engine.\n";
exit($ok?0:1);
