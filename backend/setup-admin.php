<?php
if(PHP_SAPI!=='cli')exit;
require 'config.php';
if(count($argv)!==3||!filter_var($argv[1],FILTER_VALIDATE_EMAIL)||strlen($argv[2])<12)exit("Usage: php backend/setup-admin.php email password-min-12\n");
$s=$pdo->prepare("INSERT INTO users(nama,email,password,role) VALUES('Administrator',?,?,'admin')");
$s->execute([$argv[1],password_hash($argv[2],PASSWORD_DEFAULT)]);
echo "Admin dibuat\n";
