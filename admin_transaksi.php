<?php
session_start();
require_once 'config/koneksi.php';
require_once 'src/Controllers/AdminController.php';

$controller = new AdminController($conn);
$controller->transaksi();