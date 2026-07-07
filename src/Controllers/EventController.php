<?php

class EventController {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function detail($event_id) {
        if (!$event_id) {
            header("Location: index.php"); 
            exit();
        }

        $event_id = intval($event_id);

        $stmt = $this->conn->prepare("SELECT * FROM events WHERE event_id = ?");
        $stmt->execute([$event_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            echo "Event tidak ditemukan.";
            exit();
        }

        $tanggal = date('d F Y', strtotime($row['tanggal']));
        $waktu = date('H:i', strtotime($row['waktu']));
        $harga = "Rp " . number_format($row['harga'], 0, ',', '.');

        $gambar_db = $row['gambar'];
        $path_gambar = "assets/images/" . $gambar_db;

        if (!empty($gambar_db) && file_exists($path_gambar)) {
            $img_src = $path_gambar;
        } else {
            $img_src = "https://source.unsplash.com/1200x600/?concert,event&sig=" . $row['event_id'];
        }

        if (isset($_SESSION['user_id'])) {
            $back_link = "dashboard.php";
        } else {
            $back_link = "index.php";
        }

        // Render view
        require_once __DIR__ . '/../Views/detail.php';
    }

    public function checkout() {
        // 1. Cek Login
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
            header("Location: login.php");
            exit;
        }

        // 2. Validasi URL
        if (!isset($_GET['event_id']) || !isset($_GET['jumlah'])) {
            header("Location: index.php");
            exit;
        }

        $event_id = $_GET['event_id'];
        $jumlah = (int)$_GET['jumlah'];

        // 3. Ambil Data Event
        $stmt = $this->conn->prepare("SELECT * FROM events WHERE event_id = ?");
        $stmt->execute([$event_id]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$event) { 
            echo "Event tidak valid"; 
            exit; 
        }

        // Logika Gambar
        $gambar_db = $event['gambar'];
        $path_gambar = "assets/images/" . $gambar_db;

        if (!empty($gambar_db) && file_exists($path_gambar)) {
            $img_src = $path_gambar;
        } else {
            $img_src = "https://via.placeholder.com/150x150?text=No+Image";
        }

        // Hitung Harga
        $total_harga = $event['harga'] * $jumlah;
        $biaya_admin = 5000; 
        $grand_total = $total_harga + $biaya_admin;

        // Render view
        require_once __DIR__ . '/../Views/checkout.php';
    }
}
