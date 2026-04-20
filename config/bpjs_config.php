<?php
// API BPJS Config
$cons_id     = "14494";
$secret_key  = "6tXBDE443B";
$user_key    = "f9874c7a2cb354f832927ebdf95f6843";
$base_url    = "https://apijkn.bpjs-kesehatan.go.id/pcare-rest/";
$auth_user   = "Dedi.kristina";
$auth_pass   = "SintLucia@123";
$kd_aplikasi = "095";

// Database SIMRS Config
$db_host = "localhost";
$db_user = "root";
$db_pass = "s1ntluc14";
$db_name = "sik";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Koneksi Database Gagal: " . $conn->connect_error);
}