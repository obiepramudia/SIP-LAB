<?php
require_once "auth.php";
wajibPengelola();

$id_alat = (int) ($_GET["id"] ?? $_POST["id_alat"] ?? 0);
$is_edit = ($id_alat > 0);

$error = "";
$nama_alat = "";
$jumlah    = 1;
$kondisi   = "baik";
$status    = "tersedia";

$valid_kondisi = ["baik", "rusak_ringan", "rusak_berat"];
$valid_status  = ["tersedia", "sedang_dipinjam", "tidak_tersedia"];

if ($is_edit && $_SERVER["REQUEST_METHOD"] !== "POST") {
    $stmt = $conn->prepare("SELECT id_alat, nama_alat, jumlah, kondisi, status FROM alat WHERE id_alat = ? LIMIT 1");
    $stmt->bind_param("i", $id_alat);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        $_SESSION["flash_error"] = "Data alat tidak ditemukan.";
        header("Location: pengelola-alat.php");
        exit;
    }
    $nama_alat = $row["nama_alat"];
    $jumlah    = (int) $row["jumlah"];
    $kondisi   = $row["kondisi"];
    $status    = $row["status"];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama_alat = trim($_POST["nama_alat"] ?? "");
    $jumlah    = (int) ($_POST["jumlah"] ?? -1);
    $kondisi   = $_POST["kondisi"] ?? "baik";
    $status    = $_POST["status"] ?? "tersedia";

    if ($nama_alat === "") {
        $error = "Nama alat wajib diisi.";
    } elseif ($jumlah < 0) {
        $error = "Jumlah unit tidak valid.";
    } elseif (!in_array($kondisi, $valid_kondisi, true) || !in_array($status, $valid_status, true)) {
        $error = "Pilihan kondisi atau status tidak valid.";
    } else {
        if ($is_edit) {
            $stmt = $conn->prepare("UPDATE alat SET nama_alat = ?, jumlah = ?, kondisi = ?, status = ? WHERE id_alat = ?");
            $stmt->bind_param("sissi", $nama_alat, $jumlah, $kondisi, $status, $id_alat);
            $stmt->execute();
            $_SESSION["flash_success"] = "Data alat berhasil diperbarui.";
        } else {
            $stmt = $conn->prepare("INSERT INTO alat (nama_alat, jumlah, kondisi, status) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("siss", $nama_alat, $jumlah, $kondisi, $status);
            $stmt->execute();
            $_SESSION["flash_success"] = "Alat baru berhasil ditambahkan.";
        }
        header("Location: pengelola-alat.php");
        exit;
    }
}

$active_page = "alat";
$page_title  = "Tambah / Ubah Alat";
require_once "layout-pengelola-atas.php";
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Tambah / Ubah Alat</h3>
    <p class="text-secondary mb-0">Lengkapi informasi alat pembelajaran di bawah ini.</p>
</div>

<?php if ($error !== ""): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card border rounded-4 shadow-sm bg-white p-4">
    <form method="POST" action="pengelola-alat-form.php<?= $is_edit ? '?id=' . $id_alat : '' ?>">
        <?php if ($is_edit): ?>
            <input type="hidden" name="id_alat" value="<?= $id_alat ?>">
        <?php endif; ?>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6">
                <label for="nama_alat" class="form-label fw-semibold small">Nama alat</label>
                <input type="text" id="nama_alat" name="nama_alat" class="form-control bg-white"
                       placeholder="Contoh: Proyektor Epson EB-X06"
                       value="<?= e($nama_alat) ?>" required>
            </div>

            <div class="col-12 col-md-6">
                <label for="jumlah" class="form-label fw-semibold small">Jumlah</label>
                <input type="number" id="jumlah" name="jumlah" class="form-control bg-white"
                       min="0" value="<?= (int) $jumlah ?>" required>
            </div>

            <div class="col-12 col-md-6">
                <label for="kondisi" class="form-label fw-semibold small">Kondisi</label>
                <select id="kondisi" name="kondisi" class="form-select bg-white" required>
                    <option value="baik" <?= $kondisi === "baik" ? "selected" : "" ?>>Baik</option>
                    <option value="rusak_ringan" <?= $kondisi === "rusak_ringan" ? "selected" : "" ?>>Rusak Ringan</option>
                    <option value="rusak_berat" <?= $kondisi === "rusak_berat" ? "selected" : "" ?>>Rusak Berat</option>
                </select>
            </div>

            <div class="col-12 col-md-6">
                <label for="status" class="form-label fw-semibold small">Status</label>
                <select id="status" name="status" class="form-select bg-white" required>
                    <option value="tersedia" <?= $status === "tersedia" ? "selected" : "" ?>>Tersedia</option>
                    <option value="sedang_dipinjam" <?= $status === "sedang_dipinjam" ? "selected" : "" ?>>Sedang Dipinjam</option>
                    <option value="tidak_tersedia" <?= $status === "tidak_tersedia" ? "selected" : "" ?>>Tidak Tersedia</option>
                </select>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-5 fw-semibold">Simpan</button>
            <a href="pengelola-alat.php" class="btn btn-outline-secondary bg-white px-4">Batal</a>
        </div>
    </form>
</div>

<?php require_once "layout-pengelola-bawah.php"; ?>
