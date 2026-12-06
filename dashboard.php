<?php
require_once "auth.php";
wajibSiswa();

$active_page = "dashboard";
$page_title  = "Beranda Siswa";
require_once "layout-atas.php";

$id_user = (int) $_SESSION["id_user"];

if (isset($_GET["baca_semua"])) {
    $stmt_read = $conn->prepare("UPDATE notifikasi SET status_baca = 'sudah_dibaca' WHERE id_user = ?");
    $stmt_read->bind_param("i", $id_user);
    $stmt_read->execute();
}

$limit = isset($_GET["semua_notif"]) ? 50 : 4;
$stmt_notif = $conn->prepare("SELECT id_notifikasi, pesan, waktu, status_baca FROM notifikasi WHERE id_user = ? ORDER BY waktu DESC LIMIT ?");
$stmt_notif->bind_param("ii", $id_user, $limit);
$stmt_notif->execute();
$res_notif = $stmt_notif->get_result();
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Beranda Siswa</h3>
    <p class="text-secondary mb-0">Akses alat pembelajaran untuk mendukung kegiatan belajarmu.</p>
</div>

<!-- 3 Kartu Aksi -->
<div class="row g-3 mb-5">
    <div class="col-12 col-md-4">
        <a href="daftar-alat.php" class="text-decoration-none text-dark">
            <div class="card border rounded-4 shadow-sm h-100 p-3 bg-white">
                <div class="card-body">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-3 p-2 mb-3">
                        <i class="bi bi-book fs-5"></i>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-1">Lihat Alat</h6>
                            <p class="text-secondary small mb-0">Jelajahi alat yang tersedia</p>
                        </div>
                        <i class="bi bi-arrow-right text-primary fs-5"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-12 col-md-4">
        <a href="form-booking.php" class="text-decoration-none text-dark">
            <div class="card border rounded-4 shadow-sm h-100 p-3 bg-white">
                <div class="card-body">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-3 p-2 mb-3">
                        <i class="bi bi-calendar-check fs-5"></i>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-1">Booking Alat</h6>
                            <p class="text-secondary small mb-0">Ajukan peminjaman alat</p>
                        </div>
                        <i class="bi bi-arrow-right text-primary fs-5"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-12 col-md-4">
        <a href="peminjaman-saya.php" class="text-decoration-none text-dark">
            <div class="card border rounded-4 shadow-sm h-100 p-3 bg-white">
                <div class="card-body">
                    <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-3 p-2 mb-3">
                        <i class="bi bi-clock-history fs-5"></i>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-1">Riwayat</h6>
                            <p class="text-secondary small mb-0">Pantau aktivitas peminjaman</p>
                        </div>
                        <i class="bi bi-arrow-right text-primary fs-5"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Notifikasi Terbaru -->
<div id="notifikasi" class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0">Notifikasi Terbaru</h5>
    <div class="d-flex gap-3">
        <a href="dashboard.php?baca_semua=1#notifikasi" class="small text-secondary text-decoration-none">Tandai dibaca</a>
        <a href="dashboard.php?semua_notif=1#notifikasi" class="small fw-semibold text-primary text-decoration-none">Lihat semua</a>
    </div>
</div>

<div class="d-flex flex-column gap-3">
    <?php if ($res_notif->num_rows === 0): ?>
        <div class="card border rounded-4 p-4 bg-white text-center text-secondary">
            Belum ada notifikasi.
        </div>
    <?php else: ?>
        <?php while ($notif = $res_notif->fetch_assoc()): ?>
            <?php
                $is_unread = ($notif["status_baca"] === "belum_dibaca");
                $waktu_fmt = date("d M Y, H:i", strtotime($notif["waktu"]));
            ?>
            <div class="card border rounded-4 shadow-sm bg-white p-3">
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rounded-3 p-2 d-inline-flex align-items-center justify-content-center <?= $is_unread ? 'bg-primary-subtle text-primary' : 'bg-light text-secondary' ?>">
                            <i class="bi bi-bell"></i>
                        </span>
                        <div>
                            <div class="fw-semibold"><?= e($notif["pesan"]) ?></div>
                            <div class="text-secondary small"><?= e($waktu_fmt) ?></div>
                        </div>
                    </div>
                    <?php if ($is_unread): ?>
                        <span class="badge rounded-pill text-bg-primary">Baru</span>
                    <?php else: ?>
                        <span class="text-secondary small">Dibaca</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

<?php require_once "layout-bawah.php"; ?>
