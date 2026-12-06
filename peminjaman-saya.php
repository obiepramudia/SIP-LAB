<?php
require_once "auth.php";
wajibSiswa();

$active_page = "peminjaman-saya";
$page_title  = "Status Peminjaman";
require_once "layout-atas.php";

$id_user = (int) $_SESSION["id_user"];

$sql = "SELECT p.id_peminjaman, p.tanggal_peminjaman, p.status_peminjaman,
               j.waktu_mulai, j.waktu_selesai,
               GROUP_CONCAT(CONCAT(a.nama_alat, ' (', dp.jumlah, ' unit)') SEPARATOR ', ') AS daftar_alat
        FROM peminjaman p
        JOIN jadwal j ON j.id_jadwal = p.id_jadwal
        JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
        JOIN alat a ON a.id_alat = dp.id_alat
        WHERE p.id_user = ?
        GROUP BY p.id_peminjaman, p.tanggal_peminjaman, p.status_peminjaman, j.waktu_mulai, j.waktu_selesai
        ORDER BY p.id_peminjaman DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($r = $res->fetch_assoc()) {
    $rows[] = $r;
}
$utama = $rows[0] ?? null;
$lainnya = array_slice($rows, 1);

function badge_status($status) {
    return match ($status) {
        "menunggu"        => ["bg-warning-subtle text-warning", "Menunggu"],
        "disetujui"       => ["bg-success-subtle text-success", "Disetujui"],
        "ditolak"         => ["bg-danger-subtle text-danger", "Ditolak"],
        "sedang_dipinjam" => ["bg-info-subtle text-info", "Sedang Dipinjam"],
        "selesai"         => ["bg-primary-subtle text-primary", "Selesai"],
        default           => ["bg-secondary-subtle text-secondary", $status],
    };
}
?>

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h3 class="fw-bold mb-1">Status Peminjaman</h3>
        <p class="text-secondary mb-0">Pantau perkembangan pengajuan peminjamanmu.</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary bg-white">Kembali</a>
</div>

<?php if (!empty($_SESSION["pesan"])): ?>
    <div class="alert alert-info"><?= e($_SESSION["pesan"]) ?></div>
    <?php unset($_SESSION["pesan"]); ?>
<?php endif; ?>

<?php if (!$utama): ?>
    <div class="card border rounded-4 p-5 bg-white text-center text-secondary">
        Belum ada riwayat peminjaman alat.
    </div>
<?php else: ?>
    <?php [$utama_badge, $utama_label] = badge_status($utama["status_peminjaman"]); ?>
    <div class="card border rounded-4 shadow-sm bg-white p-3 mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-light rounded-3 p-4 text-secondary">
                        <i class="bi bi-box-seam fs-2"></i>
                    </div>
                    <div>
                        <div class="text-secondary small">PJM-<?= str_pad((string) $utama["id_peminjaman"], 4, "0", STR_PAD_LEFT) ?></div>
                        <h5 class="fw-bold mb-1"><?= e($utama["daftar_alat"]) ?></h5>
                        <div class="text-secondary small mb-2">
                            <?= e(date("d M Y", strtotime($utama["tanggal_peminjaman"]))) ?> &bull;
                            <?= e(substr($utama["waktu_mulai"], 0, 5)) ?>&ndash;<?= e(substr($utama["waktu_selesai"], 0, 5)) ?>
                        </div>
                        <div class="text-secondary small">Status saat ini: <?= e($utama_label) ?>.</div>
                    </div>
                </div>

                <div class="d-flex flex-column align-items-end justify-content-between gap-3">
                    <span class="badge rounded-pill <?= $utama_badge ?> px-3 py-2"><?= e($utama_label) ?></span>
                    <?php if ($utama["status_peminjaman"] === "menunggu"): ?>
                        <div class="d-flex gap-2">
                            <a href="edit-peminjaman.php?id=<?= (int) $utama["id_peminjaman"] ?>" class="btn btn-outline-primary px-4">Edit</a>
                            <form method="POST" action="proses-batal-peminjaman.php">
                                <input type="hidden" name="id_peminjaman" value="<?= (int) $utama["id_peminjaman"] ?>">
                                <button type="submit" class="btn btn-outline-secondary px-4">Batalkan</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-primary border-0 rounded-3 small mb-5">
        <i class="bi bi-clock me-1"></i> Kamu akan menerima notifikasi setelah pengelola memproses pengajuan.
    </div>

    <?php if (count($lainnya) > 0): ?>
        <h6 id="riwayat" class="fw-bold mb-3">Status lainnya</h6>
        <div class="row row-cols-1 row-cols-md-3 g-3">
            <?php foreach ($lainnya as $item): ?>
                <?php [$b_cls, $b_lbl] = badge_status($item["status_peminjaman"]); ?>
                <div class="col">
                    <div class="card border rounded-4 shadow-sm bg-white p-2 h-100">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="mb-3">
                                <h6 class="fw-bold mb-1"><?= e($item["daftar_alat"]) ?></h6>
                                <div class="text-secondary small">PJM-<?= str_pad((string) $item["id_peminjaman"], 4, "0", STR_PAD_LEFT) ?></div>
                                <div class="text-secondary small">
                                    <?= e(date("d M Y", strtotime($item["tanggal_peminjaman"]))) ?> &bull;
                                    <?= e(substr($item["waktu_mulai"], 0, 5)) ?>&ndash;<?= e(substr($item["waktu_selesai"], 0, 5)) ?>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge rounded-pill <?= $b_cls ?> px-3 py-2"><?= e($b_lbl) ?></span>
                                <?php if ($item["status_peminjaman"] === "menunggu"): ?>
                                    <a href="edit-peminjaman.php?id=<?= (int) $item["id_peminjaman"] ?>" class="small fw-semibold text-primary text-decoration-none">Edit</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once "layout-bawah.php"; ?>