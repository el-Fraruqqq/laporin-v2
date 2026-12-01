<?php
$pdo = new PDO(
    'mysql:host=localhost;dbname=laporin;charset=utf8mb4',
    getenv('DB_USER') ?: 'laporin_user',
    getenv('DB_PASS') ?: '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
