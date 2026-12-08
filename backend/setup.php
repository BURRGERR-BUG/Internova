<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit('CLI only');
require __DIR__.'/config/Database.php';require __DIR__.'/app/Repository.php';
try{$r=new Repository(Database::connect());$email=strtolower(trim($argv[1]??'admin@ojt.local'));if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Invalid email.');if($r->one('SELECT id FROM users WHERE email=?',[$email]))exit("Account exists; no password was changed.\n");$pw=bin2hex(random_bytes(6)).'!Aa';$r->run("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'admin')",['System Administrator',$email,password_hash($pw,PASSWORD_BCRYPT)]);echo "Administrator created.\nEmail: $email\nTemporary password: $pw\nSave it privately. Change it in the admin account editor.\n";}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
