<?php

$host = getenv('DB_HOST') ?: "db.seufwkortmywrvkuyglj.supabase.co";
$port = getenv('DB_PORT') ?: "5432";
$user = getenv('DB_USER') ?: "postgres";
// PERHATIAN: Masukkan password database Supabase Anda di bawah ini
$pass = getenv('DB_PASS') ?: "tabahmuhamad2"; 
$db   = getenv('DB_NAME') ?: "postgres"; 

$dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=require";

try {
    $conn = new PDO($dsn, $user, $pass);
    // Set error mode to exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>