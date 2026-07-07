<?php
session_start();
require_once 'config/koneksi.php';
require_once 'src/Controllers/DashboardController.php';

$controller = new DashboardController($conn);
$controller->index();