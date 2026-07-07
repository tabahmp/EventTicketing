<?php

class AuthController {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function login() {
        if (isset($_SESSION['role'])) {
            if ($_SESSION['role'] === 'admin') {
                header("Location: admin.php");
            } elseif ($_SESSION['role'] === 'user') {
                header("Location: dashboard.php");
            }
            exit;
        }

        $error = "";

        if (isset($_POST['login'])) {
            $email = trim($_POST['email']);
            $password = trim($_POST['password']);

            if (!empty($email) && !empty($password)) {
                $stmt = $this->conn->prepare("SELECT admin_id, nama, password FROM admins WHERE email = ?");
                if ($stmt) {
                    $stmt->execute([$email]);
                    $result_admin = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($result_admin) {
                        $admin = $result_admin;

                        if ($password === $admin['password']) {
                            $_SESSION['admin_id'] = $admin['admin_id'];
                            $_SESSION['nama'] = $admin['nama'];
                            $_SESSION['email'] = $email;
                            $_SESSION['role'] = 'admin';

                            header("Location: admin.php");
                            exit;
                        } else {
                            $error = "Password salah!";
                        }
                    } else {
                        $stmt2 = $this->conn->prepare("SELECT user_id, nama, password FROM users WHERE email = ?");
                        $stmt2->execute([$email]);
                        $result_user = $stmt2->fetch(PDO::FETCH_ASSOC);

                        if ($result_user) {
                            $user = $result_user;

                            if ($password === $user['password']) {
                                $_SESSION['user_id'] = $user['user_id'];
                                $_SESSION['nama'] = $user['nama'];
                                $_SESSION['email'] = $email;
                                $_SESSION['role'] = 'user';

                                header("Location: dashboard.php");
                                exit;
                            } else {
                                $error = "Password salah!";
                            }
                        } else {
                            $error = "Email tidak ditemukan!";
                        }
                    }
                } else {
                    $error = "Terjadi kesalahan pada query database.";
                }
            } else {
                $error = "Semua kolom wajib diisi!";
            }
        }

        // Render View
        require_once __DIR__ . '/../Views/login.php';
    }

    public function register() {
        $popup = "";

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $nama = trim($_POST["nama"]);
            $email = trim($_POST["email"]);
            $pass = trim($_POST["password"]);

            if (!empty($nama) && !empty($email) && !empty($pass)) {
                $check = $this->conn->prepare("SELECT user_id FROM users WHERE email = ?");
                $check->execute([$email]);

                if ($check->rowCount() > 0) {
                    $popup = "email_exists";
                } else {
                    // Simpan password tanpa hash (sesuai kodingan awal)
                    $stmt = $this->conn->prepare("INSERT INTO users (nama, email, password) VALUES (?, ?, ?)");

                    if ($stmt->execute([$nama, $email, $pass])) {
                        $popup = "success";
                    } else {
                        $popup = "error";
                    }
                }
            }
        }

        // Render View
        require_once __DIR__ . '/../Views/register.php';
    }

    public function logout() {
        session_unset();
        session_destroy();
        header("Location: login.php");
        exit;
    }
}
