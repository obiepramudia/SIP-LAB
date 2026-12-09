<?php
session_start();
require_once "koneksi.php";

if (isset($_SESSION["id_user"], $_SESSION["role"])) {
    if ($_SESSION["role"] === "siswa") {
        header("Location: dashboard.php");
        exit;
    }
    if ($_SESSION["role"] === "pengelola") {
        header("Location: pengelola-dashboard.php");
        exit;
    }
}

$error = "";
$show_password = ($_POST["show_password"] ?? "0") === "1";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["toggle_password"])) {
        $show_password = !$show_password;
    } elseif (isset($_POST["login"])) {
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        if ($username === "" || $password === "") {
            $error = "Username dan password wajib diisi.";
        } else {
            $stmt = $conn->prepare("
                SELECT u.id_user, u.username, u.password, u.nama, u.role,
                       s.nama_siswa, s.kelas, p.nama_pengelola
                FROM users u
                LEFT JOIN siswa s ON u.id_user = s.id_user
                LEFT JOIN pengelola p ON u.id_user = p.id_user
                WHERE u.username = ?
                LIMIT 1
            ");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if ($user) {
                $passwordBenar =
                    password_verify($password, $user["password"]) ||
                    hash_equals((string)$user["password"], $password);

                if ($passwordBenar) {
                    if ($user["role"] === "siswa") {
                        session_regenerate_id(true);
                        $_SESSION["id_user"] = $user["id_user"];
                        $_SESSION["role"]    = $user["role"];
                        $_SESSION["nama"]    = $user["nama_siswa"] ?: $user["nama"];
                        $_SESSION["kelas"]   = $user["kelas"] ?: "-";

                        header("Location: dashboard.php");
                        exit;
                    } elseif ($user["role"] === "pengelola") {
                        session_regenerate_id(true);
                        $_SESSION["id_user"] = $user["id_user"];
                        $_SESSION["role"]    = $user["role"];
                        $_SESSION["nama"]    = $user["nama_pengelola"] ?: $user["nama"];
                        $_SESSION["jabatan"] = "Pengelola alat";

                        header("Location: pengelola-dashboard.php");
                        exit;
                    } else {
                        $error = "Akun dengan peran " . $user["role"] . " belum memiliki akses halaman.";
                    }
                } else {
                    $error = "Username atau password yang kamu masukkan salah.";
                }
            } else {
                $error = "Username atau password yang kamu masukkan salah.";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Pengguna - SIP-LAB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light min-vh-100 d-flex flex-column justify-content-center py-5">
    <main class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                <div class="card border shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-3 p-3 mb-3">
                            <i class="bi bi-book fs-4"></i>
                        </div>
                        <div class="text-primary fw-bold small text-uppercase mb-1">SMP Pro You Education</div>
                        <h3 class="fw-bold mb-1">Login Pengguna</h3>
                        <p class="text-secondary small mb-0">Pinjam alat dengan mudah, belajar lebih optimal.</p>
                    </div>

                    <?php if ($error !== ""): ?>
                        <div class="alert alert-danger py-2 small" role="alert">
                            <i class="bi bi-exclamation-circle me-1"></i> <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="index.php">
                        <input type="hidden" name="show_password" value="<?= $show_password ? '1' : '0' ?>">

                        <div class="mb-3">
                            <label for="username" class="form-label fw-semibold small">Username</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-secondary"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="username" name="username"
                                       placeholder="Masukkan username"
                                       value="<?= htmlspecialchars($_POST["username"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                                       autocomplete="username" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold small">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-secondary"><i class="bi bi-lock"></i></span>
                                <input type="<?= $show_password ? 'text' : 'password' ?>" class="form-control" id="password" name="password"
                                       placeholder="Masukkan password"
                                       value="<?= htmlspecialchars($_POST["password"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                                       autocomplete="current-password" required>
                                <button type="submit" name="toggle_password" value="1" formnovalidate class="btn btn-outline-secondary">
                                    <i class="bi <?= $show_password ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                                </button>
                            </div>
                        </div>

                        <div class="alert alert-light border text-secondary small d-flex align-items-start gap-2 mb-4" role="alert">
                            <i class="bi bi-info-circle mt-1"></i>
                            <div>
                                Gunakan akun yang diberikan oleh sekolah.<br>
                                Hubungi pengelola jika mengalami kendala.
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" name="login" value="1" class="btn btn-primary py-2 fw-semibold">Masuk</button>
                        </div>
                    </form>
                </div>

                <div class="text-center text-secondary small mt-4">
                    Sistem Informasi Peminjaman Alat Pembelajaran
                </div>
            </div>
        </div>
    </main>
</body>
</html>
