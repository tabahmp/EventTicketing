<?php
session_start();
require_once 'config/koneksi.php';
require_once 'src/Controllers/TicketController.php';

$controller = new TicketController($conn);
$controller->konfirmasiBayar();