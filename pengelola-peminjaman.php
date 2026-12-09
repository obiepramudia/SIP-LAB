<?php
require_once "auth.php";
wajibPengelola();

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "mulai_pinjam") {
    $id_peminjaman = (int) ($_POST["id_peminjaman"] ?? 0);
    if ($id_peminjaman > 0) {
        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare("
                SELECT id_peminjaman, id_user, tanggal_pengajuan
                FROM peminjaman
                WHERE id_peminjaman = ? AND status_peminjaman = 'disetujui'
                FOR UPDATE
            ");
            $stmt->bind_param("i", $id_peminjaman);
            $stmt->execute();
            $p = $stmt->get_result()->fetch_assoc();
            if (!$p) {
                throw new Exception("Peminjaman tidak ditemukan atau statusnya bukan Disetujui.");
            }

            $stmt_u = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'sedang_dipinjam' WHERE id_peminjaman = ?");
            $stmt_u->bind_param("i", $id_peminjaman);
            $stmt_u->execute();

            $kode = formatKodePeminjaman($p["id_peminjaman"], $p["tanggal_pengajuan"]);
            $pesan = "Alat untuk peminjaman " . $kode . " telah diserahkan dan sedang dipinjam.";
            $stmt_n = $conn->prepare("INSERT INTO notifikasi (id_user, pesan, status_baca) VALUES (?, ?, 'belum_dibaca')");
            $id_u = (int) $p["id_user"];
            $stmt_n->bind_param("is", $id_u, $pesan);
            $stmt_n->execute();

            $conn->commit();
            $_SESSION["flash_success"] = "Status peminjaman " . $kode . " diperbarui menjadi Sedang Dipinjam.";
        } catch (Throwable $e) {
            $conn->rollback();
            $_SESSION["flash_error"] = "Gagal memperbarui status: " . $e->getMessage();
        }
    }
    $redir_status = urlencode($_POST["filter_status"] ?? "");
    header("Location: pengelola-peminjaman.php?id=" . $id_peminjaman . ($redir_status !== "" ? "&status=" . $redir_status : ""));
    exit;
}

$active_page = "peminjaman";
$page_title  = "Kelola Peminjaman";
require_once "layout-pengelola-atas.php";

$valid_status = ["menunggu", "disetujui", "sedang_dipinjam", "selesai", "ditolak"];
$filter_status = $_GET["status"] ?? "";
if (!in_array($filter_status, $valid_status, true)) {
    $filter_status = "";
}

$per_page = 6;
$page = max(1, (int) ($_GET["page"] ?? 1));

if ($filter_status !== "") {
    $stmt_cnt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman WHERE status_peminjaman = ?");
    $stmt_cnt->bind_param("s", $filter_status);
} else {
    $stmt_cnt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman");
}
$stmt_cnt->execute();
$total_rows = (int) ($stmt_cnt->get_result()->fetch_assoc()["total"] ?? 0);
$total_pages = max(1, (int) ceil($total_rows / $per_page));
if ($page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $per_page;

$sql_list = "
    SELECT p.id_peminjaman, p.tanggal_pengajuan, p.tanggal_peminjaman, p.status_peminjaman,
           pg.tanggal_pengembalian,
           COALESCE(s.nama_siswa, g.nama_guru, u.nama) AS nama_peminjam
    FROM peminjaman p
    JOIN users u ON u.id_user = p.id_user
    LEFT JOIN siswa s ON s.id_user = u.id_user
    LEFT JOIN guru g ON g.id_user = u.id_user
    LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
";
if ($filter_status !== "") {
    $sql_list .= " WHERE p.status_peminjaman = ? ORDER BY p.id_peminjaman DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql_list);
    $stmt->bind_param("sii", $filter_status, $per_page, $offset);
} else {
    $sql_list .= " ORDER BY p.id_peminjaman DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql_list);
    $stmt->bind_param("ii", $per_page, $offset);
}
$stmt->execute();
$res_list = $stmt->get_result();

$rows = [];
while ($r = $res_list->fetch_assoc()) {
    $rows[] = $r;
}

$selected_id = (int) ($_GET["id"] ?? 0);
$selected = null;
foreach ($rows as $r) {
    if ((int) $r["id_peminjaman"] === $selected_id) {
        $selected = $r;
        break;
    }
}
if (!$selected && count($rows) > 0) {
    $selected = $rows[0];
}

$detail_alat = [];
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
        $detail_alat[] = $d;
    }
}

$extra_params = $filter_status !== "" ? ["status" => $filter_status] : [];
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Kelola Peminjaman</h3>
    <p class="text-secondary mb-0">Pantau seluruh peminjaman dan detail alat yang digunakan.</p>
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

<form method="GET" action="pengelola-peminjaman.php" class="row g-2 align-items-end mb-4">
    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
        <label for="status" class="form-label text-secondary small mb-1">Filter status</label>
        <select name="status" id="status" class="form-select bg-white" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="menunggu" <?= $filter_status === "menunggu" ? "selected" : "" ?>>Menunggu</option>
            <option value="disetujui" <?= $filter_status === "disetujui" ? "selected" : "" ?>>Disetujui</option>
            <option value="sedang_dipinjam" <?= $filter_status === "sedang_dipinjam" ? "selected" : "" ?>>Sedang Dipinjam</option>
            <option value="selesai" <?= $filter_status === "selesai" ? "selected" : "" ?>>Selesai</option>
            <option value="ditolak" <?= $filter_status === "ditolak" ? "selected" : "" ?>>Ditolak</option>
        </select>
    </div>
</form>

<div class="card border rounded-4 shadow-sm bg-white overflow-hidden mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="px-3 py-3 text-secondary small fw-semibold">ID</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Nama siswa</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Tgl pinjam</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Tgl kembali</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) === 0): ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-4">
                            Belum ada data peminjaman.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <?php
                            $kode = formatKodePeminjaman($row["id_peminjaman"], $row["tanggal_pengajuan"]);
                            [$b_cls, $b_lbl] = badgeStatusPeminjaman($row["status_peminjaman"]);
                            $is_active = $selected && ((int) $selected["id_peminjaman"] === (int) $row["id_peminjaman"]);
                            $tgl_kembali = $row["tanggal_pengembalian"] ?: $row["tanggal_peminjaman"];
                            $row_url = "?page=" . $page . ($filter_status !== "" ? "&status=" . urlencode($filter_status) : "") . "&id=" . (int) $row["id_peminjaman"];
                        ?>
                        <tr class="table-row-link <?= $is_active ? 'table-row-active' : '' ?>"
                            onclick="window.location='<?= e($row_url) ?>'">
                            <td class="px-3 py-3 fw-semibold"><?= e($kode) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= e($row["nama_peminjam"]) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= e(formatTanggalIndo($row["tanggal_peminjaman"])) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= e(formatTanggalIndo($tgl_kembali)) ?></td>
                            <td class="px-3 py-3">
                                <span class="badge rounded-pill <?= $b_cls ?> px-3 py-2"><?= e($b_lbl) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php renderPagination($page, $total_pages, $total_rows, $per_page, "data", $extra_params); ?>
</div>

<?php if ($selected): ?>
    <?php $sel_kode = formatKodePeminjaman($selected["id_peminjaman"], $selected["tanggal_pengajuan"]); ?>
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Detail Alat Dipinjam</h5>
            <div class="text-secondary small"><?= e($sel_kode) ?> &bull; <?= e($selected["nama_peminjam"]) ?></div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($selected["status_peminjaman"] === "menunggu"): ?>
                <a href="pengelola-pengajuan.php?id=<?= (int) $selected["id_peminjaman"] ?>" class="btn btn-sm btn-primary fw-semibold px-3">
                    Tinjau Pengajuan
                </a>
            <?php elseif ($selected["status_peminjaman"] === "disetujui"): ?>
                <form method="POST" action="pengelola-peminjaman.php" class="d-inline">
                    <input type="hidden" name="aksi" value="mulai_pinjam">
                    <input type="hidden" name="id_peminjaman" value="<?= (int) $selected["id_peminjaman"] ?>">
                    <input type="hidden" name="filter_status" value="<?= e($filter_status) ?>">
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">Serahkan Alat</button>
                </form>
                <a href="pengelola-pengembalian.php?id=<?= (int) $selected["id_peminjaman"] ?>" class="btn btn-sm btn-outline-secondary bg-white fw-semibold px-3">
                    Catat Pengembalian
                </a>
            <?php elseif ($selected["status_peminjaman"] === "sedang_dipinjam"): ?>
                <a href="pengelola-pengembalian.php?id=<?= (int) $selected["id_peminjaman"] ?>" class="btn btn-sm btn-primary fw-semibold px-3">
                    Catat Pengembalian
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border rounded-4 shadow-sm bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="px-3 py-3 text-secondary small fw-semibold">Nama alat</th>
                        <th class="px-3 py-3 text-secondary small fw-semibold text-end">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($detail_alat) === 0): ?>
                        <tr>
                            <td colspan="2" class="text-center text-secondary py-4">
                                Belum ada detail alat untuk peminjaman ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($detail_alat as $item): ?>
                            <tr>
                                <td class="px-3 py-3 fw-semibold"><?= e($item["nama_alat"]) ?></td>
                                <td class="px-3 py-3 text-secondary text-end"><?= (int) $item["jumlah"] ?> unit</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once "layout-pengelola-bawah.php"; ?>
