<?php
$active_page = $active_page ?? "dashboard";
$page_title  = $page_title ?? "Dashboard Pengelola";

$res_pending = $conn->query("SELECT COUNT(*) AS total FROM peminjaman WHERE status_peminjaman = 'menunggu'");
$pending_count = $res_pending ? (int) ($res_pending->fetch_assoc()["total"] ?? 0) : 0;

function renderPagination($page, $total_pages, $total_rows, $per_page, $label_satuan = "data", $extra_params = []) {
    $start = $total_rows > 0 ? (($page - 1) * $per_page) + 1 : 0;
    $end   = min($total_rows, $page * $per_page);

    $buildUrl = function ($target_page) use ($extra_params) {
        $params = array_merge($extra_params, ["page" => $target_page]);
        return "?" . http_build_query($params);
    };
    ?>
    <div class="d-flex justify-content-between align-items-center px-3 py-3 border-top bg-white rounded-bottom-4">
        <div class="text-secondary small">
            <?php if ($total_rows > 0): ?>
                Menampilkan <?= $start ?>&ndash;<?= $end ?> dari <?= $total_rows ?> <?= e($label_satuan) ?>
            <?php else: ?>
                Menampilkan 0 <?= e($label_satuan) ?>
            <?php endif; ?>
        </div>
        <?php if ($total_pages > 1 || $total_rows > 0): ?>
            <nav aria-label="Navigasi halaman">
                <ul class="pagination pagination-sm mb-0 gap-1">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link rounded-2" href="<?= $page > 1 ? e($buildUrl($page - 1)) : '#' ?>" aria-label="Sebelumnya">&lsaquo;</a>
                    </li>
                    <?php for ($i = 1; $i <= max(1, $total_pages); $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link rounded-2" href="<?= e($buildUrl($i)) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= max(1, $total_pages) ? 'disabled' : '' ?>">
                        <a class="page-link rounded-2" href="<?= $page < $total_pages ? e($buildUrl($page + 1)) : '#' ?>" aria-label="Berikutnya">&rsaquo;</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> - SIP-LAB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        .table-row-link {
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .table-row-active td {
            background-color: #eef4ff !important;
        }
    </style>
</head>
<body class="bg-light">
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <!-- Sidebar Pengelola -->
        <aside class="col-12 col-md-3 col-lg-2 bg-white border-end d-flex flex-column justify-content-between p-3">
            <div>
                <a href="pengelola-dashboard.php" class="d-flex align-items-center gap-2 text-decoration-none text-dark mb-4 px-2">
                    <span class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center p-2">
                        <i class="bi bi-book fs-5"></i>
                    </span>
                    <div>
                        <div class="fw-bold lh-1">PRO YOU</div>
                        <small class="text-secondary">EDUCATION</small>
                    </div>
                </a>

                <div class="text-uppercase text-secondary fw-semibold small px-2 mb-2">Ruang Pengelola</div>
                <ul class="nav nav-pills flex-column gap-1">
                    <li class="nav-item">
                        <a href="pengelola-dashboard.php" class="nav-link d-flex align-items-center gap-2 <?= $active_page === 'dashboard' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <i class="bi bi-grid"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="pengelola-alat.php" class="nav-link d-flex align-items-center gap-2 <?= $active_page === 'alat' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <i class="bi bi-book"></i> Kelola Alat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="pengelola-pengajuan.php" class="nav-link d-flex align-items-center justify-content-between <?= $active_page === 'pengajuan' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <span><i class="bi bi-file-earmark-text me-2"></i>Periksa Pengajuan</span>
                            <?php if ($pending_count > 0): ?>
                                <span class="badge rounded-pill text-bg-primary"><?= $pending_count ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="pengelola-peminjaman.php" class="nav-link d-flex align-items-center gap-2 <?= $active_page === 'peminjaman' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <i class="bi bi-clock-history"></i> Kelola Peminjaman
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="pengelola-pengembalian.php" class="nav-link d-flex align-items-center gap-2 <?= $active_page === 'pengembalian' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <i class="bi bi-arrow-return-left"></i> Catat Pengembalian
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="pengelola-jadwal.php" class="nav-link d-flex align-items-center gap-2 <?= $active_page === 'jadwal' ? 'active bg-primary-subtle text-primary fw-semibold' : 'text-secondary' ?>">
                            <i class="bi bi-calendar-event"></i> Kelola Jadwal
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
                    <a href="pengelola-pengajuan.php" class="text-secondary position-relative text-decoration-none" title="Pengajuan Menunggu">
                        <i class="bi bi-bell fs-5"></i>
                        <?php if ($pending_count > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary"><?= $pending_count ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="d-flex align-items-center gap-2">
                        <span class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center p-2">
                            <i class="bi bi-person"></i>
                        </span>
                        <div class="lh-sm">
                            <div class="fw-semibold small"><?= e($_SESSION["nama"]) ?></div>
                            <div class="text-secondary small"><?= e($_SESSION["jabatan"] ?? "Pengelola alat") ?></div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="p-4 flex-grow-1">
