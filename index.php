<?php
session_start();
require_once 'config/koneksi.php';
require_once 'src/Controllers/HomeController.php';

$controller = new HomeController($conn);
$controller->index();