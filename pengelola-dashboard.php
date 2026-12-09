<?php
require_once "auth.php";
wajibPengelola();

$active_page = "dashboard";
$page_title  = "Dashboard Pengelola";
require_once "layout-pengelola-atas.php";

$res_alat = $conn->query("SELECT COALESCE(SUM(jumlah), 0) AS total_unit, COUNT(*) AS total_jenis FROM alat");
$stat_alat = $res_alat ? $res_alat->fetch_assoc() : ["total_unit" => 0, "total_jenis" => 0];

$res_wait = $conn->query("SELECT COUNT(*) AS total FROM peminjaman WHERE status_peminjaman = 'menunggu'");
$stat_wait = (int) ($res_wait ? ($res_wait->fetch_assoc()["total"] ?? 0) : 0);

$res_pinjam = $conn->query("
    SELECT COALESCE(SUM(dp.jumlah), 0) AS total
    FROM peminjaman p
    JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    WHERE p.status_peminjaman = 'sedang_dipinjam'
");
$stat_pinjam = (int) ($res_pinjam ? ($res_pinjam->fetch_assoc()["total"] ?? 0) : 0);

$res_kembali = $conn->query("
    SELECT COUNT(*) AS total
    FROM peminjaman
    WHERE status_peminjaman IN ('sedang_dipinjam', 'disetujui')
      AND tanggal_peminjaman <= CURDATE()
");
$stat_kembali = (int) ($res_kembali ? ($res_kembali->fetch_assoc()["total"] ?? 0) : 0);

$per_page = 5;
$page = max(1, (int) ($_GET["page"] ?? 1));

$res_cnt = $conn->query("SELECT COUNT(*) AS total FROM peminjaman WHERE status_peminjaman = 'menunggu'");
$total_rows = (int) ($res_cnt ? ($res_cnt->fetch_assoc()["total"] ?? 0) : 0);
$total_pages = max(1, (int) ceil($total_rows / $per_page));
if ($page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $per_page;

$stmt = $conn->prepare("
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.status_peminjaman,
           COALESCE(s.nama_siswa, g.nama_guru, u.nama) AS nama_peminjam,
           COALESCE(s.kelas, g.mata_pelajaran, 'Pengguna') AS info_kelas,
           COALESCE(GROUP_CONCAT(a.nama_alat ORDER BY a.nama_alat SEPARATOR ', '), '-') AS daftar_alat
    FROM peminjaman p
    JOIN users u ON u.id_user = p.id_user
    LEFT JOIN siswa s ON s.id_user = u.id_user
    LEFT JOIN guru g ON g.id_user = u.id_user
    LEFT JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    LEFT JOIN alat a ON a.id_alat = dp.id_alat
    WHERE p.status_peminjaman = 'menunggu'
    GROUP BY p.id_peminjaman, p.tanggal_peminjaman, p.status_peminjaman, nama_peminjam, info_kelas
    ORDER BY p.id_peminjaman DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $per_page, $offset);
$stmt->execute();
$res_pengajuan = $stmt->get_result();
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Dashboard Pengelola</h3>
    <p class="text-secondary mb-0">Ringkasan aktivitas peminjaman alat pembelajaran sekolah.</p>
</div>

<!-- 4 Kartu Statistik -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border rounded-4 shadow-sm h-100 bg-white p-3">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-medium">Total Alat</span>
                <span class="bg-primary-subtle text-primary rounded-3 p-2 d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-box-seam"></i>
                </span>
            </div>
            <h2 class="fw-bold mb-1"><?= (int) $stat_alat["total_unit"] ?></h2>
            <div class="text-secondary small"><?= (int) $stat_alat["total_jenis"] ?> jenis alat pembelajaran</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border rounded-4 shadow-sm h-100 bg-white p-3">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-medium">Pengajuan Menunggu</span>
                <span class="bg-warning-subtle text-warning rounded-3 p-2 d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-clipboard-check"></i>
                </span>
            </div>
            <h2 class="fw-bold mb-1"><?= $stat_wait ?></h2>
            <div class="text-secondary small">Perlu ditinjau pengelola</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border rounded-4 shadow-sm h-100 bg-white p-3">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-medium">Sedang Dipinjam</span>
                <span class="bg-primary-subtle text-primary rounded-3 p-2 d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-clock"></i>
                </span>
            </div>
            <h2 class="fw-bold mb-1"><?= $stat_pinjam ?></h2>
            <div class="text-secondary small">Unit sedang digunakan</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border rounded-4 shadow-sm h-100 bg-white p-3">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-secondary small fw-medium">Perlu Dikembalikan</span>
                <span class="bg-danger-subtle text-danger rounded-3 p-2 d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-arrow-return-left"></i>
                </span>
            </div>
            <h2 class="fw-bold mb-1"><?= $stat_kembali ?></h2>
            <div class="text-secondary small">Jatuh tempo hari ini</div>
        </div>
    </div>
</div>

<!-- Pengajuan Terbaru -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0">Pengajuan Terbaru</h5>
    <a href="pengelola-pengajuan.php" class="small fw-semibold text-primary text-decoration-none">Lihat semua pengajuan</a>
</div>

<div class="card border rounded-4 shadow-sm bg-white overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Nama siswa</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Kelas</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Alat</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Tanggal</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($res_pengajuan->num_rows === 0): ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-4">
                            Belum ada pengajuan yang menunggu persetujuan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($row = $res_pengajuan->fetch_assoc()): ?>
                        <?php [$b_cls, $b_lbl] = badgeStatusPeminjaman($row["status_peminjaman"]); ?>
                        <tr class="table-row-link" onclick="window.location='pengelola-pengajuan.php?id=<?= (int) $row['id_peminjaman'] ?>'">
                            <td class="px-3 py-3 fw-semibold"><?= e($row["nama_peminjam"]) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= e($row["info_kelas"]) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= e($row["daftar_alat"]) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= e(formatTanggalIndo($row["tanggal_peminjaman"])) ?></td>
                            <td class="px-3 py-3">
                                <span class="badge rounded-pill <?= $b_cls ?> px-3 py-2"><?= e($b_lbl) ?></span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php renderPagination($page, $total_pages, $total_rows, $per_page, "data"); ?>
</div>

<?php require_once "layout-pengelola-bawah.php"; ?>
