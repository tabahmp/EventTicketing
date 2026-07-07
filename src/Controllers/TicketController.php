<?php

class TicketController {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function prosesBeli() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            // Ambil data dari form checkout
            $user_id = $_SESSION['user_id'];
            $event_id = $_POST['event_id'];
            $jumlah = $_POST['jumlah'];
            $total_harga = $_POST['total_bayar'];
            $status = 'pending'; 

            // Insert ke Tabel Tickets
            $stmt = $this->conn->prepare("INSERT INTO tickets (user_id, event_id, jumlah, total_harga, status) VALUES (?, ?, ?, ?, ?)");

            if ($stmt->execute([$user_id, $event_id, $jumlah, $total_harga, $status])) {
                $ticket_id = $this->conn->lastInsertId();

                // Kurangi Kuota Event
                $this->conn->prepare("UPDATE events SET kuota = kuota - ? WHERE event_id = ?")->execute([$jumlah, $event_id]);

                // Ke halaman Pembayaran
                header("Location: pembayaran.php?id=" . $ticket_id);
                exit;
            } else {
                echo "Error: Gagal menyimpan tiket.";
                exit;
            }
        } else {
            header("Location: index.php");
            exit;
        }
    }

    public function pembayaran() {
        // 1. CEK LOGIN 
        if (!isset($_SESSION['user_id']) && !isset($_SESSION['role'])) {
            header("Location: login.php");
            exit;
        }

        // 2. Cek ID Tiket
        if (!isset($_GET['id'])) { 
            header("Location: index.php"); 
            exit; 
        }
        $ticket_id = $_GET['id'];

        // 3. Ambil Detail Tiket
        $query = "SELECT t.*, e.nama_event FROM tickets t 
                  JOIN events e ON t.event_id = e.event_id 
                  WHERE t.ticket_id = ?";
        $q = $this->conn->prepare($query);
        $q->execute([$ticket_id]);
        $data = $q->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            echo "Tiket tidak ditemukan.";
            exit;
        }

        if (isset($_POST['upload'])) {
            $nama_file   = $_FILES['bukti']['name'];
            $tmp_name    = $_FILES['bukti']['tmp_name'];
            
            $target_dir = "uploads/";
            if (!is_dir($target_dir)) { 
                mkdir($target_dir, 0777, true); 
            }

            $ekstensiValid = ['jpg', 'jpeg', 'png'];
            $ekstensiFile  = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

            if (!in_array($ekstensiFile, $ekstensiValid)) {
                echo "<script>alert('Format file harus JPG atau PNG!');</script>";
            } else {
                $nama_baru = uniqid() . '.' . $ekstensiFile;
                $target_file = $target_dir . $nama_baru;

                if (move_uploaded_file($tmp_name, $target_file)) {
                    $cek = $this->conn->prepare("SELECT * FROM payment_logs WHERE ticket_id = ?");
                    $cek->execute([$ticket_id]);
                    
                    if ($cek->rowCount() > 0) {
                        // UPDATE
                        $stmt = $this->conn->prepare("UPDATE payment_logs SET bukti_pembayaran = ?, waktu_bayar = NOW() WHERE ticket_id = ?");
                        $stmt->execute([$nama_baru, $ticket_id]);
                    } else {
                        // INSERT
                        $stmt = $this->conn->prepare("INSERT INTO payment_logs (ticket_id, jumlah_bayar, waktu_bayar, bukti_pembayaran) VALUES (?, ?, NOW(), ?)");
                        $stmt->execute([$ticket_id, $data['total_harga'], $nama_baru]);
                    }

                    if ($stmt->rowCount() > 0) {
                        $this->conn->prepare("UPDATE tickets SET status = 'paid' WHERE ticket_id = ?")->execute([$ticket_id]);
                        
                        echo "<script>
                                alert('Berhasil! Bukti pembayaran terkirim.'); 
                                window.location.href='tiket_saya.php'; 
                              </script>";
                        exit;
                    } else {
                        echo "<script>alert('Gagal update database.');</script>";
                    }
                } else {
                    echo "<script>alert('Gagal Upload File.');</script>";
                }
            }
        }

        // Render view
        require_once __DIR__ . '/../Views/pembayaran.php';
    }

    public function konfirmasiBayar() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $ticket_id = $_POST['ticket_id'];
            
            $this->conn->prepare("UPDATE tickets SET status = 'paid' WHERE ticket_id = ?")->execute([$ticket_id]);

            $cek = $this->conn->prepare("SELECT total_harga FROM tickets WHERE ticket_id = ?");
            $cek->execute([$ticket_id]);
            $row = $cek->fetch(PDO::FETCH_ASSOC);
            $nominal = $row['total_harga'];
            
            $metode = "Transfer Bank"; 
            
            $stmt = $this->conn->prepare("INSERT INTO payment_logs (ticket_id, metode, nominal) VALUES (?, ?, ?)");
            $stmt->execute([$ticket_id, $metode, $nominal]);

            echo "<script>
                    alert('Pembayaran berhasil dikonfirmasi! Menunggu verifikasi admin.');
                    window.location.href='tiket_saya.php';
                  </script>";
            exit;
        } else {
            header("Location: dashboard.php");
            exit;
        }
    }

    public function tiketSaya() {
        if (!isset($_SESSION['user_id'])) { 
            header("Location: login.php"); 
            exit; 
        }
        $user_id = $_SESSION['user_id'];

        date_default_timezone_set('Asia/Jakarta');

        // Ambil tiket + info event + GAMBAR 
        $query = "SELECT t.*, e.nama_event, e.tanggal, e.waktu, e.lokasi, e.gambar 
                  FROM tickets t 
                  JOIN events e ON t.event_id = e.event_id 
                  WHERE t.user_id = ? 
                  ORDER BY t.tanggal_beli DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$user_id]);
        $all_tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $ticket_count = count($all_tickets);

        // Render view
        require_once __DIR__ . '/../Views/tiket_saya.php';
    }

    public function eTicket() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: login.php");
            exit;
        }

        if (!isset($_GET['id'])) {
            echo "Tiket tidak ditemukan.";
            exit;
        }

        $ticket_id = $_GET['id'];
        $user_id = $_SESSION['user_id'];

        $query = "SELECT t.*, e.nama_event, e.tanggal, e.waktu, e.lokasi, u.nama as nama_user, u.email
                  FROM tickets t 
                  JOIN events e ON t.event_id = e.event_id
                  JOIN users u ON t.user_id = u.user_id
                  WHERE t.ticket_id = ? AND t.user_id = ? AND t.status = 'confirmed'";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([$ticket_id, $user_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            echo "<div style='text-align:center; padding:50px;'>
                    <h2>Akses Ditolak</h2>
                    <p>Tiket tidak ditemukan atau belum terverifikasi.</p>
                    <a href='tiket_saya.php'>Kembali</a>
                  </div>";
            exit;
        }

        // Render view
        require_once __DIR__ . '/../Views/eticket.php';
    }
}
