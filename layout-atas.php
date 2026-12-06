<?php
$active_page = $active_page ?? "dashboard";
$page_title  = $page_title ?? "Sistem Peminjaman Alat";
$id_user     = (int) $_SESSION["id_user"];

$stmt_unread = $conn->prepare("SELECT COUNT(*) AS total FROM notifikasi WHERE id_user = ? AND status_baca = 'belum_dibaca'");
$stmt_unread->bind_param("i", $id_user);
$stmt_unread->execute();
$unread_count = (int) ($stmt_unread->get_result()->fetch_assoc()["total"] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> - SIP-LAB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <!-- Sidebar -->
        <aside class="col-12 col-md-3 col-lg-2 bg-white border-end d-flex flex-column justify-content-between p-3">
            <div>
                <a href="dashboard.php" class="d-flex align-items-center gap-2 text-decoration-none text-dark mb-4 px-2">
                    <span class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center p-2">
                        <i class="bi bi-book fs-5"></i>
                    </span>
                    <div>
                        <div class="fw-bold lh-1">PRO YOU</div>
                        <small class="text-secondary">EDUCATION</small>
                    </div>
                </a>

                <div class="text-uppercase text-secondary fw-semibold small px-2 mb-2">Ruang Siswa</div>
                <ul class="nav nav-pills flex-column gap-1">
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link d-flex align-items-center gap-2 <?= $active_page === 'dashboard' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <i class="bi bi-house-door"></i> Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="daftar-alat.php" class="nav-link d-flex align-items-center gap-2 <?= $active_page === 'daftar-alat' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <i class="bi bi-grid"></i> Daftar Alat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="detail-alat.php" class="nav-link d-flex align-items-center gap-2 <?= $active_page === 'detail-alat' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <i class="bi bi-calendar-event"></i> Jadwal Alat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="peminjaman-saya.php#riwayat" class="nav-link d-flex align-items-center gap-2 <?= $active_page === 'riwayat' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <i class="bi bi-clock-history"></i> Riwayat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="dashboard.php#notifikasi" class="nav-link d-flex align-items-center justify-content-between <?= $active_page === 'notifikasi' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <span><i class="bi bi-bell me-2"></i>Notifikasi</span>
                            <?php if ($unread_count > 0): ?>
                                <span class="badge rounded-pill text-bg-primary"><?= $unread_count ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="peminjaman-saya.php" class="nav-link d-flex align-items-center gap-2 <?= $active_page === 'peminjaman-saya' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <i class="bi bi-arrow-repeat"></i> Status Peminjaman
                        </a>
                    </li>
                </ul>
            </div>

            <div class="pt-3 border-top mt-4">
                <a href="logout.php" class="nav-link text-secondary d-flex align-items-center gap-2 px-2">
                    <i class="bi bi-box-arrow-left"></i> Keluar
                </a>
                <div class="small text-secondary px-2 mt-3">SMP Pro You Education</div>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="col-12 col-md-9 col-lg-10 d-flex flex-column">
            <!-- Topbar -->
            <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">Sistem Peminjaman Alat</h6>
                <div class="d-flex align-items-center gap-3">
                    <a href="dashboard.php#notifikasi" class="text-secondary position-relative text-decoration-none">
                        <i class="bi bi-bell fs-5"></i>
                        <?php if ($unread_count > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary"><?= $unread_count ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="d-flex align-items-center gap-2">
                        <span class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center p-2">
                            <i class="bi bi-person"></i>
                        </span>
                        <div class="lh-sm">
                            <div class="fw-semibold small"><?= e($_SESSION["nama"]) ?></div>
                            <div class="text-secondary small">Siswa &bull; <?= e($_SESSION["kelas"]) ?></div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="p-4 flex-grow-1">
