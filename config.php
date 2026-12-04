<?php
// config.php : the ONLY file that knows where the database is
date_default_timezone_set('Europe/Istanbul');

$local = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);

$host = $local ? 'localhost' : 'sqlXXX.infinityfree.com'; // MySQL host name
$name = $local ? 'quizdb'    : 'if0_XXXXXXXX_quizdb';     // database name
$user = $local ? 'root'      : 'if0_XXXXXXXX';            // MySQL username
$pass = $local ? ''          : '***';                     // replace *** with host password only on the host

$pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);
