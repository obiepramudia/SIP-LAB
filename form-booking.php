<?php
require_once "auth.php";
wajibSiswa();

$active_page = "daftar-alat";
$page_title  = "Form Booking";
require_once "layout-atas.php";

$id_alat = (int) ($_GET["id"] ?? 0);
if ($id_alat <= 0) {
    $res_first = $conn->query("SELECT id_alat FROM alat WHERE status != 'tidak_tersedia' ORDER BY id_alat ASC LIMIT 1");
    $first = $res_first->fetch_assoc();
    $id_alat = (int) ($first["id_alat"] ?? 0);
}

$stmt_alat = $conn->prepare("SELECT id_alat, nama_alat, jumlah, kondisi, status FROM alat WHERE id_alat = ? LIMIT 1");
$stmt_alat->bind_param("i", $id_alat);
$stmt_alat->execute();
$alat = $stmt_alat->get_result()->fetch_assoc();

$val_tanggal = $_GET["tanggal"] ?? date("Y-m-d");
$val_mulai   = $_GET["waktu_mulai"] ?? "08:00";
$val_selesai = $_GET["waktu_selesai"] ?? "10:00";
?>

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h3 class="fw-bold mb-1">Form Booking</h3>
        <p class="text-secondary mb-0">Lengkapi informasi berikut untuk mengajukan peminjaman alat.</p>
    </div>
    <a href="daftar-alat.php" class="btn btn-outline-secondary bg-white">Kembali</a>
</div>

<?php if (!empty($_SESSION["pesan"])): ?>
    <div class="alert alert-warning"><?= e($_SESSION["pesan"]) ?></div>
    <?php unset($_SESSION["pesan"]); ?>
<?php endif; ?>

<?php if (!$alat): ?>
    <div class="alert alert-warning">Alat tidak ditemukan.</div>
<?php else: ?>
    <div class="card border rounded-4 bg-white shadow-sm p-3 mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-light rounded-3 p-3 text-secondary">
                    <i class="bi bi-box-seam fs-4"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1"><?= e($alat["nama_alat"]) ?></h6>
                    <div class="text-secondary small">
                        ID #<?= (int) $alat["id_alat"] ?> &bull; Kondisi <?= e(ucwords(str_replace("_", " ", $alat["kondisi"]))) ?> &bull; <?= (int) $alat["jumlah"] ?> unit tersedia
                    </div>
                </div>
            </div>
            <span class="badge rounded-pill bg-success-subtle text-success px-3 py-2">
                <?= e(ucwords(str_replace("_", " ", $alat["status"]))) ?>
            </span>
        </div>
    </div>

    <form method="POST" action="proses-peminjaman.php">
        <input type="hidden" name="id_alat" value="<?= (int) $alat["id_alat"] ?>">

        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold small">Tanggal pinjam</label>
                <input type="date" name="tanggal_peminjaman" class="form-control bg-white" value="<?= e($val_tanggal) ?>" required>
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label fw-semibold small">Waktu mulai</label>
                <input type="time" name="waktu_mulai" class="form-control bg-white" value="<?= e($val_mulai) ?>" required>
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label fw-semibold small">Waktu selesai</label>
                <input type="time" name="waktu_selesai" class="form-control bg-white" value="<?= e($val_selesai) ?>" required>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6">
                <label class="form-label fw-semibold small">Jumlah</label>
                <select name="jumlah" class="form-select bg-white" required>
                    <?php for ($i = 1; $i <= (int) $alat["jumlah"]; $i++): ?>
                        <option value="<?= $i ?>"><?= $i ?></option>
                    <?php endfor; ?>
                </select>
                <div class="form-text">Maksimal <?= (int) $alat["jumlah"] ?> unit sesuai ketersediaan alat.</div>
            </div>
        </div>

        <p class="text-secondary small mb-3">Pastikan data dan jadwal peminjaman sudah sesuai sebelum mengajukan.</p>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4 fw-semibold">Ajukan</button>
            <a href="daftar-alat.php" class="btn btn-outline-secondary bg-white px-4">Batal</a>
        </div>
    </form>
<?php endif; ?>

<?php require_once "layout-bawah.php"; ?>
