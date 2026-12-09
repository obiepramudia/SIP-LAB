<?php
require_once "auth.php";
wajibSiswa();

$active_page = "detail-alat";
$page_title  = "Detail Alat dan Jadwal";
require_once "layout-atas.php";

$id_alat = (int) ($_GET["id"] ?? 0);
if ($id_alat <= 0) {
    $res_first = $conn->query("SELECT id_alat FROM alat ORDER BY id_alat ASC LIMIT 1");
    $first = $res_first ? $res_first->fetch_assoc() : null;
    $id_alat = (int) ($first["id_alat"] ?? 0);
}

$stmt = $conn->prepare("SELECT id_alat, nama_alat, jumlah, kondisi, status FROM alat WHERE id_alat = ? LIMIT 1");
$stmt->bind_param("i", $id_alat);
$stmt->execute();
$alat = $stmt->get_result()->fetch_assoc();
// Pemetaan gambar berdasarkan nama alat
$gambar_alat = [
    "smart tv" => "smart-tv.jpg",
    "proyektor portabel" => "proyektor.jpg",
    "laptop" => "laptop.jpg",
    "kabel rol" => "kabel-rol.jpg"
];

$nama_alat_key = strtolower(trim($alat["nama_alat"] ?? ""));
$file_gambar = $gambar_alat[$nama_alat_key] ?? "default.jpg";

// Ambil daftar waktu mulai & waktu selesai langsung dari tabel jadwal
$opsi_waktu = [];
$res_opsi = $conn->query("SELECT DISTINCT waktu_mulai, waktu_selesai FROM jadwal ORDER BY waktu_mulai ASC, waktu_selesai ASC");
if ($res_opsi) {
    while ($w = $res_opsi->fetch_assoc()) {
        $opsi_waktu[] = $w;
    }
}

$tanggal     = $_GET["tanggal"] ?? date("Y-m-d");
$waktu_pilih = $_GET["waktu"] ?? "";
$cek_dikirim = isset($_GET["cek"]);

$waktu_mulai   = "";
$waktu_selesai = "";
if ($waktu_pilih !== "" && str_contains($waktu_pilih, "|")) {
    [$waktu_mulai, $waktu_selesai] = explode("|", $waktu_pilih, 2);
}

$jadwal_row            = null;
$bentrok_list          = [];
$unit_dipinjam_bentrok = 0;
$sisa_unit             = 0;
$tersedia_untuk_booking = false;
$alasan_tidak_tersedia = "";

if ($alat && $cek_dikirim) {
    if ($waktu_mulai === "" || $waktu_selesai === "") {
        $alasan_tidak_tersedia = "Silakan pilih jadwal waktu yang tersedia di database.";
    } else {
        // Cek apakah jadwal pada tanggal & waktu tersebut ada di tabel jadwal (cocok dengan alat ini atau jadwal umum)
        $stmt_j = $conn->prepare("
            SELECT j.id_jadwal, j.tanggal, j.waktu_mulai, j.waktu_selesai, j.status
            FROM jadwal j
            LEFT JOIN jadwal_alat ja ON ja.id_jadwal = j.id_jadwal
            WHERE j.tanggal = ? AND j.waktu_mulai = ? AND j.waktu_selesai = ?
              AND (
                  ja.id_alat = ?
                  OR NOT EXISTS (SELECT 1 FROM jadwal_alat ja2 WHERE ja2.id_jadwal = j.id_jadwal)
              )
            ORDER BY (ja.id_alat IS NOT NULL) DESC, j.id_jadwal ASC
            LIMIT 1
        ");
        $stmt_j->bind_param("sssi", $tanggal, $waktu_mulai, $waktu_selesai, $id_alat);
        $stmt_j->execute();
        $jadwal_row = $stmt_j->get_result()->fetch_assoc();

        // Cek peminjaman aktif pada tanggal & rentang waktu tersebut untuk alat ini
        $stmt_bentrok = $conn->prepare("
            SELECT j.id_jadwal, j.tanggal, j.waktu_mulai, j.waktu_selesai, COALESCE(SUM(dp.jumlah), 0) AS total_unit
            FROM jadwal j
            JOIN peminjaman p ON p.id_jadwal = j.id_jadwal
            JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
            WHERE dp.id_alat = ?
              AND j.tanggal = ?
              AND p.status_peminjaman IN ('menunggu', 'disetujui', 'sedang_dipinjam')
              AND (j.waktu_mulai < ? AND j.waktu_selesai > ?)
            GROUP BY j.id_jadwal, j.tanggal, j.waktu_mulai, j.waktu_selesai
            ORDER BY j.waktu_mulai ASC
        ");
        $stmt_bentrok->bind_param("isss", $id_alat, $tanggal, $waktu_selesai, $waktu_mulai);
        $stmt_bentrok->execute();
        $res_bentrok = $stmt_bentrok->get_result();
        while ($row = $res_bentrok->fetch_assoc()) {
            $bentrok_list[] = $row;
            $unit_dipinjam_bentrok += (int) $row["total_unit"];
        }

        $sisa_unit = max(0, (int) $alat["jumlah"] - $unit_dipinjam_bentrok);

        if ($alat["status"] !== "tersedia") {
            $alasan_tidak_tersedia = "Status alat saat ini sedang tidak tersedia.";
        } elseif (!$jadwal_row) {
            $alasan_tidak_tersedia = "Jadwal untuk tanggal dan waktu tersebut belum tersedia di database.";
        } elseif ($jadwal_row["status"] !== "tersedia") {
            $alasan_tidak_tersedia = "Jadwal pada tanggal dan waktu tersebut sudah digunakan.";
        } elseif ($sisa_unit <= 0) {
            $alasan_tidak_tersedia = "Seluruh unit alat sudah dibooking pada jadwal tersebut.";
        } else {
            $tersedia_untuk_booking = true;
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h3 class="fw-bold mb-1">Detail Alat dan Jadwal</h3>
        <p class="text-secondary mb-0">Lihat informasi alat dan periksa jadwal ketersediaannya.</p>
    </div>
    <a href="daftar-alat.php" class="btn btn-outline-secondary bg-white">Kembali</a>
</div>

<?php if (!$alat): ?>
    <div class="alert alert-warning">Data alat tidak ditemukan.</div>
<?php else: ?>
    <div class="row g-4 mb-4 align-items-center">
        <div class="col-12 col-lg-5">
            <div class="card border rounded-4 bg-white shadow-sm">
                <div class="bg-light rounded-4 overflow-hidden m-3">
                    <img
                        src="assets/images/alat/<?= e($file_gambar) ?>"
                        alt="<?= e($alat["nama_alat"]) ?>"
                        class="w-100"
                        style="height: 300px; object-fit: contain;"
                    >
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="text-uppercase text-secondary small fw-semibold mb-1">
                ID ALAT #<?= (int) $alat["id_alat"] ?> / KONDISI <?= e(strtoupper(str_replace("_", " ", $alat["kondisi"]))) ?>
            </div>
            <h3 class="fw-bold mb-2"><?= e($alat["nama_alat"]) ?></h3>
            <p class="text-secondary mb-3">Total stok tersedia di laboratorium: <?= (int) $alat["jumlah"] ?> unit.</p>
            <div class="mb-4">
                <span class="badge rounded-pill <?= $alat["status"] === "tersedia" ? "bg-success-subtle text-success" : "bg-danger-subtle text-danger" ?> px-3 py-2">
                    <?= e(ucwords(str_replace("_", " ", $alat["status"]))) ?>
                </span>
            </div>

            <form method="GET" action="detail-alat.php" class="row g-3">
                <input type="hidden" name="id" value="<?= (int) $alat["id_alat"] ?>">
                <input type="hidden" name="cek" value="1">

                <div class="col-12 col-md-5">
                    <label class="form-label small fw-semibold">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control bg-white" value="<?= e($tanggal) ?>" required>
                </div>

                <div class="col-12 col-md-7">
                    <label class="form-label small fw-semibold">Waktu Mulai &ndash; Waktu Selesai</label>
                    <select name="waktu" class="form-select bg-white" required>
                        <option value="">-- Pilih Jadwal Waktu --</option>
                        <?php foreach ($opsi_waktu as $w): ?>
                            <?php
                                $val = $w["waktu_mulai"] . "|" . $w["waktu_selesai"];
                                $lbl = substr($w["waktu_mulai"], 0, 5) . " - " . substr($w["waktu_selesai"], 0, 5);
                            ?>
                            <option value="<?= e($val) ?>" <?= $waktu_pilih === $val ? "selected" : "" ?>>
                                <?= e($lbl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">Cek Ketersediaan</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($cek_dikirim): ?>
        <div class="row g-4">
            <?php if ($tersedia_untuk_booking): ?>
                <div class="col-12 col-md-6">
                    <div class="card border border-success rounded-4 bg-white p-3 h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="bg-success-subtle text-success rounded-3 p-2 d-inline-flex align-items-center justify-content-center">
                                    <i class="bi bi-check-lg"></i>
                                </span>
                                <h6 class="fw-bold text-success mb-0">Alat tersedia</h6>
                            </div>
                            <p class="text-secondary small mb-1"><?= $sisa_unit ?> unit dapat dipinjam pada jadwal pilihanmu.</p>
                            <p class="text-secondary small mb-3">
                                <?= e(date("d M Y", strtotime($tanggal))) ?> &bull;
                                <?= e(substr($waktu_mulai, 0, 5)) ?>&ndash;<?= e(substr($waktu_selesai, 0, 5)) ?>
                            </p>
                            <a href="form-booking.php?id=<?= (int) $alat["id_alat"] ?>&id_jadwal=<?= (int) $jadwal_row["id_jadwal"] ?>&tanggal=<?= urlencode($tanggal) ?>&waktu_mulai=<?= urlencode($waktu_mulai) ?>&waktu_selesai=<?= urlencode($waktu_selesai) ?>"
                               class="btn btn-primary fw-semibold px-4">
                                Booking Alat
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-12 col-md-6">
                    <div class="card border border-danger rounded-4 bg-white p-3 h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="bg-danger-subtle text-danger rounded-3 p-2 d-inline-flex align-items-center justify-content-center">
                                    <i class="bi bi-x-lg"></i>
                                </span>
                                <h6 class="fw-bold text-danger mb-0">Alat tidak tersedia</h6>
                            </div>
                            <p class="text-secondary small mb-2"><?= e($alasan_tidak_tersedia) ?></p>
                            <?php if (count($bentrok_list) > 0): ?>
                                <p class="text-secondary small mb-1">Jadwal yang sudah terisi pada tanggal ini:</p>
                                <ul class="list-unstyled small text-secondary mb-3">
                                    <?php foreach ($bentrok_list as $b): ?>
                                        <li>
                                            <?= e(date("d M Y", strtotime($b["tanggal"]))) ?> &bull;
                                            <?= e(substr($b["waktu_mulai"], 0, 5)) ?>&ndash;<?= e(substr($b["waktu_selesai"], 0, 5)) ?>
                                            (<?= (int) $b["total_unit"] ?> unit)
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <p class="text-secondary small mb-0">Pilih tanggal atau jadwal waktu lain yang tersedia.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once "layout-bawah.php"; ?>