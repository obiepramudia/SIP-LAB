<?php
require_once "auth.php";
wajibSiswa();

$active_page = "peminjaman-saya";
$page_title  = "Edit Peminjaman";
require_once "layout-atas.php";

$id_user       = (int) $_SESSION["id_user"];
$id_peminjaman = (int) ($_GET["id"] ?? 0);

$stmt = $conn->prepare("
    SELECT p.id_peminjaman, p.id_jadwal, p.tanggal_peminjaman, p.status_peminjaman,
           dp.id_alat, dp.jumlah
    FROM peminjaman p
    JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    WHERE p.id_peminjaman = ? AND p.id_user = ? AND p.status_peminjaman = 'menunggu'
    LIMIT 1
");
$stmt->bind_param("ii", $id_peminjaman, $id_user);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

$daftar_alat   = $conn->query("SELECT id_alat, nama_alat, jumlah FROM alat WHERE status = 'tersedia' ORDER BY nama_alat ASC");
$stmt_jadwal   = $conn->prepare("
    SELECT id_jadwal, tanggal, waktu_mulai, waktu_selesai, status
    FROM jadwal
    WHERE (status = 'tersedia' AND tanggal >= CURDATE()) OR id_jadwal = ?
    ORDER BY tanggal ASC, waktu_mulai ASC
");
$cur_jadwal = (int) ($data["id_jadwal"] ?? 0);
$stmt_jadwal->bind_param("i", $cur_jadwal);
$stmt_jadwal->execute();
$daftar_jadwal = $stmt_jadwal->get_result();
?>

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h3 class="fw-bold mb-1">Edit Jadwal Peminjaman</h3>
        <p class="text-secondary mb-0">Ubah jadwal, alat, atau jumlah unit selama pengajuan masih menunggu.</p>
    </div>
    <a href="peminjaman-saya.php" class="btn btn-outline-secondary bg-white">Kembali</a>
</div>

<?php if (!empty($_SESSION["pesan"])): ?>
    <div class="alert alert-warning"><?= e($_SESSION["pesan"]) ?></div>
    <?php unset($_SESSION["pesan"]); ?>
<?php endif; ?>

<?php if (!$data): ?>
    <div class="alert alert-warning">Pengajuan tidak ditemukan atau sudah tidak bisa diubah.</div>
<?php else: ?>
    <div class="card border rounded-4 shadow-sm bg-white p-4">
        <form method="POST" action="proses-update-peminjaman.php">
            <input type="hidden" name="id_peminjaman" value="<?= (int) $data["id_peminjaman"] ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold small">Alat</label>
                <select name="id_alat" class="form-select bg-white" required>
                    <?php while ($a = $daftar_alat->fetch_assoc()): ?>
                        <option value="<?= (int) $a["id_alat"] ?>" <?= (int) $a["id_alat"] === (int) $data["id_alat"] ? "selected" : "" ?>>
                            <?= e($a["nama_alat"]) ?> (Stok: <?= (int) $a["jumlah"] ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold small">Pilih Jadwal Baru</label>
                <select name="id_jadwal" class="form-select bg-white" required>
                    <?php while ($j = $daftar_jadwal->fetch_assoc()): ?>
                        <?php
                            $tgl_lbl = date("d M Y", strtotime($j["tanggal"]));
                            $jam_lbl = substr($j["waktu_mulai"], 0, 5) . " - " . substr($j["waktu_selesai"], 0, 5);
                        ?>
                        <option value="<?= (int) $j["id_jadwal"] ?>" <?= (int) $j["id_jadwal"] === (int) $data["id_jadwal"] ? "selected" : "" ?>>
                            <?= e($tgl_lbl . " | " . $jam_lbl) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold small">Jumlah Unit</label>
                <input type="number" name="jumlah" class="form-control bg-white" min="1" value="<?= (int) $data["jumlah"] ?>" required>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4 fw-semibold">Simpan Perubahan</button>
                <a href="peminjaman-saya.php" class="btn btn-outline-secondary bg-white px-4">Batal</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php require_once "layout-bawah.php"; ?>