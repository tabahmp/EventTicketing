<?php

class DashboardController {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function index() {
        // Cek apakah user sudah login
        if (!isset($_SESSION['user_id'])) {
            header("Location: login.php");
            exit;
        }

        $kategori_pilihan = isset($_GET['kategori']) ? $_GET['kategori'] : 'Semua';
        $kata_kunci     = isset($_GET['cari']) ? $_GET['cari'] : '';

        $sql = "SELECT * FROM events WHERE 1=1";
        $params = [];

        if ($kategori_pilihan != 'Semua') {
            $sql .= " AND kategori = ?";
            $params[] = $kategori_pilihan;
        }

        if (!empty($kata_kunci)) {
            $sql .= " AND (nama_event LIKE ? OR lokasi LIKE ?)";
            $params[] = "%$kata_kunci%";
            $params[] = "%$kata_kunci%";
        }

        $sql .= " ORDER BY tanggal ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $row_count = count($rows);

        // Render view
        require_once __DIR__ . '/../Views/dashboard.php';
    }
}
