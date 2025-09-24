<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'penjualan_db';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Start session
session_start();
?>