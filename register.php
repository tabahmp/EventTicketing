<?php
session_start();
require_once 'config/koneksi.php';
require_once 'src/Controllers/AuthController.php';

$controller = new AuthController($conn);
$controller->register();
