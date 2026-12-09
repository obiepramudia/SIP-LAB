<?php
require_once "auth.php";
wajibPengelola();

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "hapus") {
    $id_jadwal = (int) ($_POST["id_jadwal"] ?? 0);
    if ($id_jadwal > 0) {
        $stmt_cek = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman WHERE id_jadwal = ?");
        $stmt_cek->bind_param("i", $id_jadwal);
        $stmt_cek->execute();
        $used = (int) ($stmt_cek->get_result()->fetch_assoc()["total"] ?? 0);

        if ($used > 0) {
            $_SESSION["flash_error"] = "Jadwal tidak dapat dihapus karena masih terhubung dengan data peminjaman.";
        } else {
            $stmt_del = $conn->prepare("DELETE FROM jadwal WHERE id_jadwal = ?");
            $stmt_del->bind_param("i", $id_jadwal);
            $stmt_del->execute();
            $_SESSION["flash_success"] = "Jadwal berhasil dihapus.";
        }
    }
    header("Location: pengelola-jadwal.php");
    exit;
}

$active_page = "jadwal";
$page_title  = "Kelola Jadwal";
require_once "layout-pengelola-atas.php";

$per_page = 6;
$page = max(1, (int) ($_GET["page"] ?? 1));

$res_cnt = $conn->query("SELECT COUNT(*) AS total FROM jadwal");
$total_rows = (int) ($res_cnt ? ($res_cnt->fetch_assoc()["total"] ?? 0) : 0);
$total_pages = max(1, (int) ceil($total_rows / $per_page));
if ($page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $per_page;

$stmt = $conn->prepare("
    SELECT j.id_jadwal, j.tanggal, j.waktu_mulai, j.waktu_selesai, j.status, j.keterangan,
           GROUP_CONCAT(DISTINCT a_ja.nama_alat ORDER BY a_ja.nama_alat SEPARATOR ', ') AS alat_jadwal,
           GROUP_CONCAT(DISTINCT a_p.nama_alat ORDER BY a_p.nama_alat SEPARATOR ', ') AS alat_pinjam
    FROM jadwal j
    LEFT JOIN jadwal_alat ja ON ja.id_jadwal = j.id_jadwal
    LEFT JOIN alat a_ja ON a_ja.id_alat = ja.id_alat
    LEFT JOIN peminjaman p ON p.id_jadwal = j.id_jadwal
        AND p.status_peminjaman IN ('menunggu', 'disetujui', 'sedang_dipinjam')
    LEFT JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    LEFT JOIN alat a_p ON a_p.id_alat = dp.id_alat
    GROUP BY j.id_jadwal, j.tanggal, j.waktu_mulai, j.waktu_selesai, j.status, j.keterangan
    ORDER BY j.tanggal DESC, j.waktu_mulai ASC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $per_page, $offset);
$stmt->execute();
$res_jadwal = $stmt->get_result();
?>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Kelola Jadwal</h3>
        <p class="text-secondary mb-0">Atur jadwal penggunaan alat agar kegiatan belajar tetap lancar.</p>
    </div>
    <a href="pengelola-jadwal-form.php" class="btn btn-primary px-4 fw-semibold">
        <i class="bi bi-plus-lg me-1"></i> Tambah
    </a>
</div>

<?php if (!empty($_SESSION["flash_success"])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= e($_SESSION["flash_success"]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php unset($_SESSION["flash_success"]); ?>
<?php endif; ?>

<?php if (!empty($_SESSION["flash_error"])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= e($_SESSION["flash_error"]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php unset($_SESSION["flash_error"]); ?>
<?php endif; ?>

<div class="card border rounded-4 shadow-sm bg-white overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Alat</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Tanggal</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Mulai</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Selesai</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Keterangan</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Status</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($res_jadwal->num_rows === 0): ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">
                            Belum ada data jadwal.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($j = $res_jadwal->fetch_assoc()): ?>
                        <?php
                            $is_tersedia = ($j["status"] === "tersedia");
                            $badge_cls = $is_tersedia ? "bg-success-subtle text-success" : "bg-warning-subtle text-warning";
                            $badge_lbl = $is_tersedia ? "Tersedia" : "Digunakan";
                            $alat_str = trim((string) ($j["alat_jadwal"] ?? ""));
                            if ($alat_str === "") {
                                $alat_str = trim((string) ($j["alat_pinjam"] ?? ""));
                            }
                            if ($alat_str === "") {
                                $alat_str = "Semua alat";
                            }
                            $ket_str = trim((string) ($j["keterangan"] ?? ""));
                            if ($ket_str === "") {
                                $ket_str = "-";
                            }
                        ?>
                        <tr>
                            <td class="px-3 py-3 fw-semibold"><?= e($alat_str) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= e(formatTanggalIndo($j["tanggal"])) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= e(str_replace(":", ".", substr($j["waktu_mulai"], 0, 5))) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= e(str_replace(":", ".", substr($j["waktu_selesai"], 0, 5))) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= e($ket_str) ?></td>
                            <td class="px-3 py-3">
                                <span class="badge rounded-pill <?= $badge_cls ?> px-3 py-2"><?= e($badge_lbl) ?></span>
                            </td>
                            <td class="px-3 py-3">
                                <div class="d-flex align-items-center gap-3">
                                    <a href="pengelola-jadwal-form.php?id=<?= (int) $j["id_jadwal"] ?>" class="text-primary fw-semibold small text-decoration-none">Ubah</a>
                                    <form method="POST" action="pengelola-jadwal.php" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus jadwal ini?');">
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="id_jadwal" value="<?= (int) $j["id_jadwal"] ?>">
                                        <button type="submit" class="btn btn-link p-0 text-danger fw-semibold small text-decoration-none">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php renderPagination($page, $total_pages, $total_rows, $per_page, "jadwal"); ?>
</div>

<?php require_once "layout-pengelola-bawah.php"; ?>
