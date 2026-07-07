<?php
session_start();
require_once 'config/koneksi.php';
require_once 'src/Controllers/EventController.php';

$controller = new EventController($conn);
$id = isset($_GET['id']) ? $_GET['id'] : null;
$controller->detail($id);