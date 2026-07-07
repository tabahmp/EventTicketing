<?php

class AdminController {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    private function checkAdmin() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: login.php");
            exit;
        }
    }

    public function index() {
        $this->checkAdmin();

        // HITUNG NOTIFIKASI TRANSAKSI BARU (status paid)
        $notif_transaksi = 0;
        $qNotif = $this->conn->query("SELECT COUNT(*) AS total FROM tickets WHERE status = 'paid'");
        if ($qNotif) {
            $dataNotif = $qNotif->fetch(PDO::FETCH_ASSOC);
            $notif_transaksi = (int)$dataNotif['total'];
        }

        // Ambil data lama jika mode Edit
        $edit_mode = false;
        $data_edit = [];
        if (isset($_GET['edit'])) {
            $edit_mode = true;
            $id_edit = $_GET['edit'];
            $stmt = $this->conn->prepare("SELECT * FROM events WHERE event_id = ?");
            $stmt->execute([$id_edit]);
            $data_edit = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        // Simpan Data 
        if (isset($_POST['simpan'])) {
            $nama_event = $_POST['nama_event'];
            $tanggal    = $_POST['tanggal'];
            $waktu      = $_POST['waktu'];
            $lokasi     = $_POST['lokasi'];
            $harga      = $_POST['harga'];
            $deskripsi  = $_POST['deskripsi'];
            $kategori   = $_POST['kategori'];
            $kuota      = $_POST['kuota']; 

            // UPLOAD GAMBAR
            $gambar_db = ""; 
            if (!empty($_FILES['gambar']['name'])) {
                $nama_file = $_FILES['gambar']['name'];
                $tmp_file  = $_FILES['gambar']['tmp_name'];
                $ext       = pathinfo($nama_file, PATHINFO_EXTENSION);
                $nama_baru = uniqid() . "." . $ext; 
                $folder    = "assets/images/";

                if (!is_dir($folder)) {
                    mkdir($folder, 0777, true);
                }

                if (move_uploaded_file($tmp_file, $folder . $nama_baru)) {
                    $gambar_db = $nama_baru;
                } else {
                    echo "<script>alert('Gagal upload gambar!');</script>";
                }
            } else {
                if ($edit_mode) {
                    $gambar_db = $_POST['gambar_lama'];
                }
            }

            if (isset($_POST['event_id']) && $_POST['event_id'] != "") {
                // UPDATE DATA
                $id = $_POST['event_id'];
                
                $stmt = $this->conn->prepare("UPDATE events SET nama_event=?, tanggal=?, waktu=?, lokasi=?, harga=?, deskripsi=?, kategori=?, kuota=?, gambar=? WHERE event_id=?");
                $stmt->execute([$nama_event, $tanggal, $waktu, $lokasi, $harga, $deskripsi, $kategori, $kuota, $gambar_db, $id]);
            } else {
                // INSERT DATA BARU
                $stmt = $this->conn->prepare("INSERT INTO events (nama_event, tanggal, waktu, lokasi, harga, deskripsi, kategori, kuota, gambar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nama_event, $tanggal, $waktu, $lokasi, $harga, $deskripsi, $kategori, $kuota, $gambar_db]);
            }
            
            echo "<script>alert('Data berhasil disimpan!'); window.location.href='admin.php';</script>";
            exit;
        }

        // Hapus Event
        if (isset($_GET['hapus'])) {
            $id = intval($_GET['hapus']);
            $q = $this->conn->prepare("SELECT gambar FROM events WHERE event_id = ?");
            $q->execute([$id]);
            $img = $q->fetch(PDO::FETCH_ASSOC);
            if ($img && $img['gambar'] && file_exists("assets/images/" . $img['gambar'])) {
                unlink("assets/images/" . $img['gambar']);
            }

            $this->conn->prepare("DELETE FROM events WHERE event_id = ?")->execute([$id]);
            header("Location: admin.php");
            exit;
        }

        // Ambil Daftar Event
        $result = $this->conn->query("SELECT * FROM events ORDER BY event_id DESC");
        $events_list = $result->fetchAll(PDO::FETCH_ASSOC);

        // Render view
        require_once __DIR__ . '/../Views/admin/kelola_event.php';
    }

    public function transaksi() {
        $this->checkAdmin();

        // Set Timezone
        date_default_timezone_set('Asia/Jakarta');
        $sekarang = date('Y-m-d H:i:s');

        // --- BAGIAN 1: LOGIKA HAPUS DATA ---
        if (isset($_GET['hapus_id'])) {
            $id_hapus = intval($_GET['hapus_id']);

            // Cek dulu datanya
            $cek_stmt = $this->conn->prepare("SELECT t.status, CONCAT(e.tanggal::text, ' ', e.waktu::text) as waktu_event 
                          FROM tickets t 
                          JOIN events e ON t.event_id = e.event_id 
                          WHERE t.ticket_id = ?");
            $cek_stmt->execute([$id_hapus]);
            
            if ($cek_stmt->rowCount() > 0) {
                $data_cek = $cek_stmt->fetch(PDO::FETCH_ASSOC);
                $is_expired = ($sekarang > $data_cek['waktu_event']);

                if ($data_cek['status'] == 'rejected' || $data_cek['status'] == 'confirmed' || $is_expired) {
                    // Hapus Payment Log dulu
                    $this->conn->prepare("DELETE FROM payment_logs WHERE ticket_id = ?")->execute([$id_hapus]);
                    
                    // Hapus Tiket
                    $stmt = $this->conn->prepare("DELETE FROM tickets WHERE ticket_id = ?");
                    
                    if ($stmt->execute([$id_hapus])) {
                        $_SESSION['flash_message'] = "Data riwayat transaksi berhasil dihapus.";
                        $_SESSION['flash_type'] = "success";
                    } else {
                        $_SESSION['flash_message'] = "Gagal menghapus data.";
                        $_SESSION['flash_type'] = "error";
                    }
                } else {
                    $_SESSION['flash_message'] = "Data yang sedang diproses (Paid/Pending) tidak boleh dihapus.";
                    $_SESSION['flash_type'] = "error";
                }
            }
            header("Location: admin_transaksi.php");
            exit;
        }

        // --- BAGIAN 2: LOGIKA UPDATE STATUS ---
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['ticket_id'])) {
            $id = intval($_POST['ticket_id']);
            $action = $_POST['action'];
            $status_baru = '';

            if ($action === 'terima') $status_baru = 'confirmed';
            elseif ($action === 'tolak') $status_baru = 'rejected';

            if ($status_baru) {
                $stmt = $this->conn->prepare("UPDATE tickets SET status = ? WHERE ticket_id = ?");
                $stmt->execute([$status_baru, $id]);
                
                $_SESSION['flash_message'] = "Status berhasil diperbarui.";
                $_SESSION['flash_type'] = "success";
            }
            header("Location: admin_transaksi.php");
            exit;
        }

        // --- BAGIAN 3: QUERY DATA ---
        $query = "SELECT t.*, u.nama as nama_user, e.nama_event, e.tanggal, e.waktu, p.waktu_bayar, p.bukti_pembayaran 
                  FROM tickets t 
                  JOIN users u ON t.user_id = u.user_id 
                  JOIN events e ON t.event_id = e.event_id
                  LEFT JOIN payment_logs p ON t.ticket_id = p.ticket_id
                  ORDER BY CASE t.status WHEN 'paid' THEN 1 WHEN 'pending' THEN 2 WHEN 'confirmed' THEN 3 WHEN 'rejected' THEN 4 ELSE 5 END, t.tanggal_beli DESC";

        $result_stmt = $this->conn->query($query);
        $all_rows = $result_stmt->fetchAll(PDO::FETCH_ASSOC);
        $total_rows = count($all_rows);

        // Render view
        require_once __DIR__ . '/../Views/admin/transaksi.php';
    }
}
