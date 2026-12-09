<?php
require_once "auth.php";
wajibPengelola();

$id_jadwal = (int) ($_GET["id"] ?? $_POST["id_jadwal"] ?? 0);
$is_edit = ($id_jadwal > 0);

$error = "";
$tanggal       = date("Y-m-d");
$waktu_mulai   = "08:00";
$waktu_selesai = "10:00";
$status        = "tersedia";
$keterangan    = "";
$selected_alat = [];
$valid_status  = ["tersedia", "digunakan"];

$daftar_alat = [];
$res_alat = $conn->query("SELECT id_alat, nama_alat, jumlah, status FROM alat ORDER BY nama_alat ASC");
if ($res_alat) {
    while ($a = $res_alat->fetch_assoc()) {
        $daftar_alat[] = $a;
    }
}

if ($is_edit && $_SERVER["REQUEST_METHOD"] !== "POST") {
    $stmt = $conn->prepare("SELECT id_jadwal, tanggal, waktu_mulai, waktu_selesai, status, keterangan FROM jadwal WHERE id_jadwal = ? LIMIT 1");
    $stmt->bind_param("i", $id_jadwal);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        $_SESSION["flash_error"] = "Data jadwal tidak ditemukan.";
        header("Location: pengelola-jadwal.php");
        exit;
    }
    $tanggal       = $row["tanggal"];
    $waktu_mulai   = substr($row["waktu_mulai"], 0, 5);
    $waktu_selesai = substr($row["waktu_selesai"], 0, 5);
    $status        = $row["status"];
    $keterangan    = (string) ($row["keterangan"] ?? "");

    $stmt_ja = $conn->prepare("SELECT id_alat FROM jadwal_alat WHERE id_jadwal = ?");
    $stmt_ja->bind_param("i", $id_jadwal);
    $stmt_ja->execute();
    $res_ja = $stmt_ja->get_result();
    while ($ja = $res_ja->fetch_assoc()) {
        $selected_alat[] = (int) $ja["id_alat"];
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tanggal       = trim($_POST["tanggal"] ?? "");
    $waktu_mulai   = trim($_POST["waktu_mulai"] ?? "");
    $waktu_selesai = trim($_POST["waktu_selesai"] ?? "");
    $status        = $_POST["status"] ?? "tersedia";
    $keterangan    = trim($_POST["keterangan"] ?? "");
    $raw_alat      = $_POST["id_alat"] ?? [];
    if (!is_array($raw_alat)) {
        $raw_alat = [];
    }
    $selected_alat = array_values(array_unique(array_filter(array_map("intval", $raw_alat), fn($v) => $v > 0)));

    if (count($selected_alat) === 0) {
        $error = "Pilih minimal satu alat untuk jadwal ini.";
    } elseif ($tanggal === "" || $waktu_mulai === "" || $waktu_selesai === "") {
        $error = "Tanggal, waktu mulai, dan waktu selesai wajib diisi.";
    } elseif ($waktu_selesai <= $waktu_mulai) {
        $error = "Waktu selesai harus lebih besar dari waktu mulai.";
    } elseif (!in_array($status, $valid_status, true)) {
        $error = "Status jadwal tidak valid.";
    } else {
        $mulai_db   = strlen($waktu_mulai) === 5 ? $waktu_mulai . ":00" : $waktu_mulai;
        $selesai_db = strlen($waktu_selesai) === 5 ? $waktu_selesai . ":00" : $waktu_selesai;
        $ket_db     = $keterangan !== "" ? $keterangan : null;

        try {
            $conn->begin_transaction();

            if ($is_edit) {
                $stmt = $conn->prepare("UPDATE jadwal SET tanggal = ?, waktu_mulai = ?, waktu_selesai = ?, status = ?, keterangan = ? WHERE id_jadwal = ?");
                $stmt->bind_param("sssssi", $tanggal, $mulai_db, $selesai_db, $status, $ket_db, $id_jadwal);
                $stmt->execute();

                $stmt_del = $conn->prepare("DELETE FROM jadwal_alat WHERE id_jadwal = ?");
                $stmt_del->bind_param("i", $id_jadwal);
                $stmt_del->execute();
                $target_id = $id_jadwal;
                $msg_ok = "Jadwal berhasil diperbarui.";
            } else {
                $stmt = $conn->prepare("INSERT INTO jadwal (tanggal, waktu_mulai, waktu_selesai, status, keterangan) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $tanggal, $mulai_db, $selesai_db, $status, $ket_db);
                $stmt->execute();
                $target_id = $conn->insert_id;
                $msg_ok = "Jadwal baru berhasil ditambahkan.";
            }

            $stmt_ins_ja = $conn->prepare("INSERT INTO jadwal_alat (id_jadwal, id_alat) VALUES (?, ?)");
            foreach ($selected_alat as $id_a) {
                $stmt_ins_ja->bind_param("ii", $target_id, $id_a);
                $stmt_ins_ja->execute();
            }

            $conn->commit();
            $_SESSION["flash_success"] = $msg_ok;
            header("Location: pengelola-jadwal.php");
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            $error = "Gagal menyimpan jadwal: " . $e->getMessage();
        }
    }
}

$active_page = "jadwal";
$page_title  = "Tambah / Ubah Jadwal";
require_once "layout-pengelola-atas.php";
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Tambah / Ubah Jadwal</h3>
    <p class="text-secondary mb-0">Tentukan alat dan waktu penggunaan alat pembelajaran.</p>
</div>

<?php if ($error !== ""): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card border rounded-4 shadow-sm bg-white p-4">
    <form method="POST" action="pengelola-jadwal-form.php<?= $is_edit ? '?id=' . $id_jadwal : '' ?>">
        <?php if ($is_edit): ?>
            <input type="hidden" name="id_jadwal" value="<?= $id_jadwal ?>">
        <?php endif; ?>

        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label fw-semibold small mb-0">Pilih Alat (bisa lebih dari satu)</label>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" onclick="toggleAlat(true)">Pilih semua</button>
                    <span class="text-secondary small">&bull;</span>
                    <button type="button" class="btn btn-link btn-sm p-0 text-secondary text-decoration-none" onclick="toggleAlat(false)">Reset</button>
                </div>
            </div>
            <?php if (count($daftar_alat) === 0): ?>
                <div class="alert alert-warning mb-0">Belum ada data alat. Tambahkan alat terlebih dahulu di menu Kelola Alat.</div>
            <?php else: ?>
                <div class="row g-2">
                    <?php foreach ($daftar_alat as $alat): ?>
                        <?php
                            $id_a = (int) $alat["id_alat"];
                            $checked = in_array($id_a, $selected_alat, true);
                            [$b_cls, $b_lbl] = badgeStatusAlat($alat["status"]);
                        ?>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="border rounded-3 p-3 d-flex align-items-start gap-2 h-100 bg-light-subtle" style="cursor:pointer;">
                                <input class="form-check-input mt-1 alat-checkbox" type="checkbox" name="id_alat[]" value="<?= $id_a ?>" <?= $checked ? "checked" : "" ?>>
                                <span class="flex-grow-1">
                                    <span class="d-block fw-semibold small"><?= e($alat["nama_alat"]) ?></span>
                                    <span class="text-secondary small"><?= (int) $alat["jumlah"] ?> unit &bull; <?= e($b_lbl) ?></span>
                                </span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-md-6">
                <label for="tanggal" class="form-label fw-semibold small">Tanggal</label>
                <input type="date" id="tanggal" name="tanggal" class="form-control bg-white"
                       value="<?= e($tanggal) ?>" required>
            </div>

            <div class="col-12 col-md-6">
                <label for="status" class="form-label fw-semibold small">Status</label>
                <select id="status" name="status" class="form-select bg-white" required>
                    <option value="tersedia" <?= $status === "tersedia" ? "selected" : "" ?>>Tersedia</option>
                    <option value="digunakan" <?= $status === "digunakan" ? "selected" : "" ?>>Digunakan</option>
                </select>
            </div>

            <div class="col-12 col-md-6">
                <label for="waktu_mulai" class="form-label fw-semibold small">Waktu mulai</label>
                <input type="time" id="waktu_mulai" name="waktu_mulai" class="form-control bg-white"
                       value="<?= e($waktu_mulai) ?>" required>
            </div>

            <div class="col-12 col-md-6">
                <label for="waktu_selesai" class="form-label fw-semibold small">Waktu selesai</label>
                <input type="time" id="waktu_selesai" name="waktu_selesai" class="form-control bg-white"
                       value="<?= e($waktu_selesai) ?>" required>
            </div>
        </div>

        <div class="mb-4">
            <label for="keterangan" class="form-label fw-semibold small">Keterangan</label>
            <input type="text" id="keterangan" name="keterangan" class="form-control bg-white"
                   placeholder="Contoh: Presentasi kelompok · Kelas IX B"
                   value="<?= e($keterangan) ?>">
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-5 fw-semibold">Simpan</button>
            <a href="pengelola-jadwal.php" class="btn btn-outline-secondary bg-white px-4">Batal</a>
        </div>
    </form>
</div>

<script>
function toggleAlat(state) {
    document.querySelectorAll('.alat-checkbox').forEach(function (cb) {
        cb.checked = state;
    });
}
</script>

<?php require_once "layout-pengelola-bawah.php"; ?>
