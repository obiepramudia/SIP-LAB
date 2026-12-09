<?php
require_once "auth.php";
wajibPengelola();

if (isset($_GET["selesai"])) {
    unset($_SESSION["pengembalian_konfirmasi"]);
    header("Location: pengelola-pengembalian.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_peminjaman    = (int) ($_POST["id_peminjaman"] ?? 0);
    $tanggal_kembali  = trim($_POST["tanggal_kembali"] ?? "");
    $kondisi_kembali  = $_POST["kondisi_kembali"] ?? "baik";
    $valid_kondisi    = ["baik", "rusak_ringan", "rusak_berat"];

    if ($id_peminjaman <= 0 || $tanggal_kembali === "" || !in_array($kondisi_kembali, $valid_kondisi, true)) {
        $_SESSION["flash_error"] = "Data pengembalian tidak lengkap atau tidak valid.";
        header("Location: pengelola-pengembalian.php" . ($id_peminjaman > 0 ? "?id=" . $id_peminjaman : ""));
        exit;
    }

    try {
        $conn->begin_transaction();

        $stmt = $conn->prepare("
            SELECT id_peminjaman, id_user, id_jadwal, tanggal_pengajuan
            FROM peminjaman
            WHERE id_peminjaman = ?
              AND status_peminjaman IN ('sedang_dipinjam', 'disetujui')
            FOR UPDATE
        ");
        $stmt->bind_param("i", $id_peminjaman);
        $stmt->execute();
        $peminjaman = $stmt->get_result()->fetch_assoc();

        if (!$peminjaman) {
            throw new Exception("Peminjaman aktif tidak ditemukan atau sudah dikembalikan.");
        }

        $stmt_cek = $conn->prepare("SELECT id_pengembalian FROM pengembalian WHERE id_peminjaman = ? LIMIT 1");
        $stmt_cek->bind_param("i", $id_peminjaman);
        $stmt_cek->execute();
        if ($stmt_cek->get_result()->fetch_assoc()) {
            throw new Exception("Pengembalian untuk peminjaman ini sudah pernah dicatat.");
        }

        $tgl_waktu = $tanggal_kembali . " " . date("H:i:s");
        $stmt_ins = $conn->prepare("
            INSERT INTO pengembalian (id_peminjaman, tanggal_pengembalian, kondisi_kembali)
            VALUES (?, ?, ?)
        ");
        $stmt_ins->bind_param("iss", $id_peminjaman, $tgl_waktu, $kondisi_kembali);
        $stmt_ins->execute();

        $stmt_upd = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'selesai' WHERE id_peminjaman = ?");
        $stmt_upd->bind_param("i", $id_peminjaman);
        $stmt_upd->execute();

        $stmt_cnt_alat = $conn->prepare("SELECT id_alat FROM detail_peminjaman WHERE id_peminjaman = ?");
        $stmt_cnt_alat->bind_param("i", $id_peminjaman);
        $stmt_cnt_alat->execute();
        $res_alat_det = $stmt_cnt_alat->get_result();
        $jumlah_jenis = 0;
        while ($ad = $res_alat_det->fetch_assoc()) {
            $jumlah_jenis++;
            if ($kondisi_kembali !== "baik") {
                $stmt_ka = $conn->prepare("UPDATE alat SET kondisi = ? WHERE id_alat = ?");
                $id_al = (int) $ad["id_alat"];
                $stmt_ka->bind_param("si", $kondisi_kembali, $id_al);
                $stmt_ka->execute();
            }
        }

        $id_jadwal = (int) $peminjaman["id_jadwal"];
        if ($id_jadwal > 0) {
            $stmt_cek_j = $conn->prepare("
                SELECT COUNT(*) AS aktif
                FROM peminjaman
                WHERE id_jadwal = ? AND id_peminjaman <> ?
                  AND status_peminjaman IN ('menunggu', 'disetujui', 'sedang_dipinjam')
            ");
            $stmt_cek_j->bind_param("ii", $id_jadwal, $id_peminjaman);
            $stmt_cek_j->execute();
            $masih_aktif = (int) ($stmt_cek_j->get_result()->fetch_assoc()["aktif"] ?? 0);
            if ($masih_aktif === 0) {
                $stmt_j = $conn->prepare("UPDATE jadwal SET status = 'tersedia' WHERE id_jadwal = ?");
                $stmt_j->bind_param("i", $id_jadwal);
                $stmt_j->execute();
            }
        }

        $kode = formatKodePeminjaman($peminjaman["id_peminjaman"], $peminjaman["tanggal_pengajuan"]);
        $kondisi_lbl = strtolower(labelKondisi($kondisi_kembali));
        $pesan_notif = "Pengembalian alat untuk peminjaman " . $kode . " telah dicatat dalam kondisi " . $kondisi_lbl . ".";
        $stmt_n = $conn->prepare("INSERT INTO notifikasi (id_user, pesan, status_baca) VALUES (?, ?, 'belum_dibaca')");
        $id_pemohon = (int) $peminjaman["id_user"];
        $stmt_n->bind_param("is", $id_pemohon, $pesan_notif);
        $stmt_n->execute();

        $conn->commit();

        $_SESSION["pengembalian_konfirmasi"] = [
            "kode"    => $kode,
            "jenis"   => $jumlah_jenis,
            "kondisi" => $kondisi_lbl,
        ];
    } catch (Throwable $e) {
        $conn->rollback();
        $_SESSION["flash_error"] = "Gagal mencatat pengembalian: " . $e->getMessage();
    }

    header("Location: pengelola-pengembalian.php");
    exit;
}

$active_page = "pengembalian";
$page_title  = "Catat Pengembalian";
require_once "layout-pengelola-atas.php";

$res_aktif = $conn->query("
    SELECT p.id_peminjaman, p.tanggal_pengajuan, p.tanggal_peminjaman, p.status_peminjaman,
           COALESCE(s.nama_siswa, g.nama_guru, u.nama) AS nama_peminjam
    FROM peminjaman p
    JOIN users u ON u.id_user = p.id_user
    LEFT JOIN siswa s ON s.id_user = u.id_user
    LEFT JOIN guru g ON g.id_user = u.id_user
    LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
    WHERE p.status_peminjaman IN ('sedang_dipinjam', 'disetujui')
      AND pg.id_pengembalian IS NULL
    ORDER BY (p.status_peminjaman = 'sedang_dipinjam') DESC, p.id_peminjaman DESC
");

$daftar_aktif = [];
while ($r = $res_aktif->fetch_assoc()) {
    $daftar_aktif[] = $r;
}

$selected_id = (int) ($_GET["id"] ?? 0);
$selected = null;
foreach ($daftar_aktif as $item) {
    if ((int) $item["id_peminjaman"] === $selected_id) {
        $selected = $item;
        break;
    }
}
if (!$selected && count($daftar_aktif) > 0) {
    $selected = $daftar_aktif[0];
}

$daftar_alat = [];
if ($selected) {
    $sel_id = (int) $selected["id_peminjaman"];
    $stmt_det = $conn->prepare("
        SELECT a.nama_alat, dp.jumlah
        FROM detail_peminjaman dp
        JOIN alat a ON a.id_alat = dp.id_alat
        WHERE dp.id_peminjaman = ?
        ORDER BY a.nama_alat ASC
    ");
    $stmt_det->bind_param("i", $sel_id);
    $stmt_det->execute();
    $res_det = $stmt_det->get_result();
    while ($d = $res_det->fetch_assoc()) {
        $daftar_alat[] = $d;
    }
}

$konfirmasi = $_SESSION["pengembalian_konfirmasi"] ?? null;
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Catat Pengembalian</h3>
    <p class="text-secondary mb-0">Catat alat yang dikembalikan dan periksa kondisinya.</p>
</div>

<?php if (!empty($_SESSION["flash_error"])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= e($_SESSION["flash_error"]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php unset($_SESSION["flash_error"]); ?>
<?php endif; ?>

<div class="row g-4 align-items-start">
    <div class="col-12 col-lg-8">
        <div class="mb-4">
            <label for="pilih_peminjaman" class="form-label fw-semibold small">Pilih peminjaman aktif</label>
            <select id="pilih_peminjaman" class="form-select bg-white"
                    onchange="if (this.value) window.location='pengelola-pengembalian.php?id=' + this.value;"
                    <?= count($daftar_aktif) === 0 ? "disabled" : "" ?>>
                <?php if (count($daftar_aktif) === 0): ?>
                    <option value="">Tidak ada peminjaman aktif</option>
                <?php else: ?>
                    <?php foreach ($daftar_aktif as $akt): ?>
                        <?php
                            $kode = formatKodePeminjaman($akt["id_peminjaman"], $akt["tanggal_pengajuan"]);
                            $lbl_status = $akt["status_peminjaman"] === "disetujui" ? " (Disetujui)" : "";
                        ?>
                        <option value="<?= (int) $akt["id_peminjaman"] ?>" <?= ($selected && (int) $selected["id_peminjaman"] === (int) $akt["id_peminjaman"]) ? "selected" : "" ?>>
                            <?= e($kode . " — " . $akt["nama_peminjam"] . $lbl_status) ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <h6 class="fw-bold mb-3">Daftar alat</h6>
        <div class="card border rounded-4 shadow-sm bg-white overflow-hidden mb-4">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="px-3 py-3 text-secondary small fw-semibold">Nama alat</th>
                            <th class="px-3 py-3 text-secondary small fw-semibold text-end">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$selected): ?>
                            <tr>
                                <td colspan="2" class="text-center text-secondary py-4">
                                    Tidak ada peminjaman aktif yang perlu dikembalikan.
                                </td>
                            </tr>
                        <?php elseif (count($daftar_alat) === 0): ?>
                            <tr>
                                <td colspan="2" class="text-center text-secondary py-4">
                                    Belum ada detail alat pada peminjaman ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar_alat as $al): ?>
                                <tr>
                                    <td class="px-3 py-3 fw-semibold"><?= e($al["nama_alat"]) ?></td>
                                    <td class="px-3 py-3 text-secondary text-end"><?= (int) $al["jumlah"] ?> unit</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($selected): ?>
            <form method="POST" action="pengelola-pengembalian.php">
                <input type="hidden" name="id_peminjaman" value="<?= (int) $selected["id_peminjaman"] ?>">
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <label for="tanggal_kembali" class="form-label fw-semibold small">Tanggal kembali</label>
                        <input type="date" id="tanggal_kembali" name="tanggal_kembali" class="form-control bg-white"
                               value="<?= date("Y-m-d") ?>" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="kondisi_kembali" class="form-label fw-semibold small">Kondisi alat</label>
                        <select id="kondisi_kembali" name="kondisi_kembali" class="form-select bg-white" required>
                            <option value="baik">Baik</option>
                            <option value="rusak_ringan">Rusak Ringan</option>
                            <option value="rusak_berat">Rusak Berat</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">Simpan Pengembalian</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Konfirmasi -->
    <div class="col-12 col-lg-4">
        <?php if ($konfirmasi): ?>
            <div class="card border border-success-subtle rounded-4 shadow-sm bg-white p-4">
                <h6 class="fw-bold mb-4">Konfirmasi</h6>
                <div class="text-center py-3">
                    <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle p-3 mb-3">
                        <i class="bi bi-check-lg fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-success mb-2">Pengembalian tercatat</h5>
                    <p class="text-secondary small mb-4">
                        <?= (int) $konfirmasi["jenis"] ?> jenis alat (<?= e($konfirmasi["kode"]) ?>) telah diterima dalam kondisi <?= e($konfirmasi["kondisi"]) ?>.
                    </p>
                    <a href="pengelola-pengembalian.php?selesai=1" class="btn btn-outline-secondary bg-white px-5 fw-semibold">Selesai</a>
                </div>
            </div>
        <?php else: ?>
            <div class="card border rounded-4 shadow-sm bg-white p-4">
                <h6 class="fw-bold mb-2">Konfirmasi</h6>
                <p class="text-secondary small mb-0">
                    Pilih peminjaman aktif, periksa kelengkapan dan kondisi alat, lalu klik <strong>Simpan Pengembalian</strong>.
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once "layout-pengelola-bawah.php"; ?>
