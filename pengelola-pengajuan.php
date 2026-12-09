<?php
require_once "auth.php";
wajibPengelola();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_peminjaman = (int) ($_POST["id_peminjaman"] ?? 0);
    $aksi          = $_POST["aksi"] ?? "";

    if ($id_peminjaman <= 0 || !in_array($aksi, ["setujui", "tolak"], true)) {
        $_SESSION["flash_error"] = "Permintaan tidak valid.";
        header("Location: pengelola-pengajuan.php");
        exit;
    }

    try {
        $conn->begin_transaction();

        $stmt = $conn->prepare("
            SELECT p.id_peminjaman, p.id_user, p.id_jadwal, p.tanggal_peminjaman, p.tanggal_pengajuan,
                   j.tanggal AS jadwal_tanggal, j.waktu_mulai, j.waktu_selesai
            FROM peminjaman p
            LEFT JOIN jadwal j ON j.id_jadwal = p.id_jadwal
            WHERE p.id_peminjaman = ? AND p.status_peminjaman = 'menunggu'
            FOR UPDATE
        ");
        $stmt->bind_param("i", $id_peminjaman);
        $stmt->execute();
        $pengajuan = $stmt->get_result()->fetch_assoc();

        if (!$pengajuan) {
            throw new Exception("Pengajuan tidak ditemukan atau sudah diproses.");
        }

        $kode = formatKodePeminjaman($pengajuan["id_peminjaman"], $pengajuan["tanggal_pengajuan"]);
        $id_pemohon = (int) $pengajuan["id_user"];
        $id_jadwal  = (int) $pengajuan["id_jadwal"];

        if ($aksi === "setujui") {
            $stmt_items = $conn->prepare("
                SELECT dp.id_alat, dp.jumlah
                FROM detail_peminjaman dp
                WHERE dp.id_peminjaman = ?
            ");
            $stmt_items->bind_param("i", $id_peminjaman);
            $stmt_items->execute();
            $res_items = $stmt_items->get_result();

            while ($item = $res_items->fetch_assoc()) {
                $id_alat_item = (int) $item["id_alat"];
                $qty_minta    = (int) $item["jumlah"];

                $stmt_alat = $conn->prepare("SELECT nama_alat, jumlah, status FROM alat WHERE id_alat = ? FOR UPDATE");
                $stmt_alat->bind_param("i", $id_alat_item);
                $stmt_alat->execute();
                $alat = $stmt_alat->get_result()->fetch_assoc();

                if (!$alat || $alat["status"] !== "tersedia") {
                    $nama_err = $alat ? $alat["nama_alat"] : ("ID #" . $id_alat_item);
                    throw new Exception("Alat " . $nama_err . " sedang tidak tersedia.");
                }

                $unit_terpakai = 0;
                if (!empty($pengajuan["waktu_mulai"]) && !empty($pengajuan["waktu_selesai"])) {
                    $tgl_cek = $pengajuan["jadwal_tanggal"] ?: $pengajuan["tanggal_peminjaman"];
                    $stmt_ov = $conn->prepare("
                        SELECT COALESCE(SUM(dp2.jumlah), 0) AS terpakai
                        FROM peminjaman p2
                        JOIN jadwal j2 ON j2.id_jadwal = p2.id_jadwal
                        JOIN detail_peminjaman dp2 ON dp2.id_peminjaman = p2.id_peminjaman
                        WHERE dp2.id_alat = ?
                          AND p2.id_peminjaman <> ?
                          AND p2.status_peminjaman IN ('disetujui', 'sedang_dipinjam')
                          AND j2.tanggal = ?
                          AND (j2.waktu_mulai < ? AND j2.waktu_selesai > ?)
                    ");
                    $stmt_ov->bind_param(
                        "iisss",
                        $id_alat_item,
                        $id_peminjaman,
                        $tgl_cek,
                        $pengajuan["waktu_selesai"],
                        $pengajuan["waktu_mulai"]
                    );
                    $stmt_ov->execute();
                    $unit_terpakai = (int) ($stmt_ov->get_result()->fetch_assoc()["terpakai"] ?? 0);
                }

                $sisa = (int) $alat["jumlah"] - $unit_terpakai;
                if ($qty_minta > $sisa) {
                    throw new Exception("Stok " . $alat["nama_alat"] . " tersisa " . max(0, $sisa) . " unit pada jadwal tersebut.");
                }
            }

            $stmt_upd = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'disetujui' WHERE id_peminjaman = ?");
            $stmt_upd->bind_param("i", $id_peminjaman);
            $stmt_upd->execute();

            if ($id_jadwal > 0) {
                $stmt_j = $conn->prepare("UPDATE jadwal SET status = 'digunakan' WHERE id_jadwal = ?");
                $stmt_j->bind_param("i", $id_jadwal);
                $stmt_j->execute();
            }

            $pesan_notif = "Pengajuan peminjaman " . $kode . " telah disetujui oleh pengelola.";
            $stmt_n = $conn->prepare("INSERT INTO notifikasi (id_user, pesan, status_baca) VALUES (?, ?, 'belum_dibaca')");
            $stmt_n->bind_param("is", $id_pemohon, $pesan_notif);
            $stmt_n->execute();

            $_SESSION["flash_success"] = "Pengajuan " . $kode . " berhasil disetujui.";
        } else {
            $stmt_upd = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'ditolak' WHERE id_peminjaman = ?");
            $stmt_upd->bind_param("i", $id_peminjaman);
            $stmt_upd->execute();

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

            $pesan_notif = "Pengajuan peminjaman " . $kode . " ditolak oleh pengelola.";
            $stmt_n = $conn->prepare("INSERT INTO notifikasi (id_user, pesan, status_baca) VALUES (?, ?, 'belum_dibaca')");
            $stmt_n->bind_param("is", $id_pemohon, $pesan_notif);
            $stmt_n->execute();

            $_SESSION["flash_success"] = "Pengajuan " . $kode . " telah ditolak.";
        }

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        $_SESSION["flash_error"] = "Gagal memproses pengajuan: " . $e->getMessage();
    }

    header("Location: pengelola-pengajuan.php");
    exit;
}

$active_page = "pengajuan";
$page_title  = "Periksa Pengajuan";
require_once "layout-pengelola-atas.php";

$per_page = 6;
$page = max(1, (int) ($_GET["page"] ?? 1));

$res_cnt = $conn->query("SELECT COUNT(*) AS total FROM peminjaman WHERE status_peminjaman = 'menunggu'");
$total_rows = (int) ($res_cnt ? ($res_cnt->fetch_assoc()["total"] ?? 0) : 0);
$total_pages = max(1, (int) ceil($total_rows / $per_page));
if ($page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $per_page;

$stmt = $conn->prepare("
    SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengajuan, p.status_peminjaman,
           j.waktu_mulai, j.waktu_selesai,
           COALESCE(s.nama_siswa, g.nama_guru, u.nama) AS nama_peminjam,
           COALESCE(s.kelas, g.mata_pelajaran, 'Pengguna') AS info_kelas,
           COALESCE(GROUP_CONCAT(a.nama_alat ORDER BY a.nama_alat SEPARATOR ', '), '-') AS daftar_alat,
           COALESCE(SUM(dp.jumlah), 0) AS total_unit
    FROM peminjaman p
    JOIN users u ON u.id_user = p.id_user
    LEFT JOIN siswa s ON s.id_user = u.id_user
    LEFT JOIN guru g ON g.id_user = u.id_user
    LEFT JOIN jadwal j ON j.id_jadwal = p.id_jadwal
    LEFT JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    LEFT JOIN alat a ON a.id_alat = dp.id_alat
    WHERE p.status_peminjaman = 'menunggu'
    GROUP BY p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengajuan, p.status_peminjaman,
             j.waktu_mulai, j.waktu_selesai, nama_peminjam, info_kelas
    ORDER BY p.id_peminjaman DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $per_page, $offset);
$stmt->execute();
$res_list = $stmt->get_result();

$daftar_pengajuan = [];
while ($r = $res_list->fetch_assoc()) {
    $daftar_pengajuan[] = $r;
}

$selected_id = (int) ($_GET["id"] ?? 0);
$selected = null;
foreach ($daftar_pengajuan as $item) {
    if ((int) $item["id_peminjaman"] === $selected_id) {
        $selected = $item;
        break;
    }
}
if (!$selected && $selected_id > 0) {
    $stmt_one = $conn->prepare("
        SELECT p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengajuan, p.status_peminjaman,
               j.waktu_mulai, j.waktu_selesai,
               COALESCE(s.nama_siswa, g.nama_guru, u.nama) AS nama_peminjam,
               COALESCE(s.kelas, g.mata_pelajaran, 'Pengguna') AS info_kelas,
               COALESCE(GROUP_CONCAT(a.nama_alat ORDER BY a.nama_alat SEPARATOR ', '), '-') AS daftar_alat,
               COALESCE(SUM(dp.jumlah), 0) AS total_unit
        FROM peminjaman p
        JOIN users u ON u.id_user = p.id_user
        LEFT JOIN siswa s ON s.id_user = u.id_user
        LEFT JOIN guru g ON g.id_user = u.id_user
        LEFT JOIN jadwal j ON j.id_jadwal = p.id_jadwal
        LEFT JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
        LEFT JOIN alat a ON a.id_alat = dp.id_alat
        WHERE p.id_peminjaman = ? AND p.status_peminjaman = 'menunggu'
        GROUP BY p.id_peminjaman, p.tanggal_peminjaman, p.tanggal_pengajuan, p.status_peminjaman,
                 j.waktu_mulai, j.waktu_selesai, nama_peminjam, info_kelas
        LIMIT 1
    ");
    $stmt_one->bind_param("i", $selected_id);
    $stmt_one->execute();
    $selected = $stmt_one->get_result()->fetch_assoc();
}
if (!$selected && count($daftar_pengajuan) > 0) {
    $selected = $daftar_pengajuan[0];
}

$detail_items = [];
if ($selected) {
    $stmt_det = $conn->prepare("
        SELECT a.nama_alat, dp.jumlah
        FROM detail_peminjaman dp
        JOIN alat a ON a.id_alat = dp.id_alat
        WHERE dp.id_peminjaman = ?
        ORDER BY a.nama_alat ASC
    ");
    $sel_id = (int) $selected["id_peminjaman"];
    $stmt_det->bind_param("i", $sel_id);
    $stmt_det->execute();
    $res_det = $stmt_det->get_result();
    while ($d = $res_det->fetch_assoc()) {
        $detail_items[] = $d;
    }
}
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Periksa Pengajuan</h3>
    <p class="text-secondary mb-0">Tinjau detail pengajuan sebelum memberikan persetujuan.</p>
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

<div class="row g-4 align-items-start">
    <!-- Daftar Pengajuan -->
    <div class="col-12 col-lg-7">
        <div class="card border rounded-4 shadow-sm bg-white overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="px-3 py-3 text-secondary small fw-semibold">Nama siswa</th>
                            <th class="px-3 py-3 text-secondary small fw-semibold">Kelas</th>
                            <th class="px-3 py-3 text-secondary small fw-semibold">Alat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($daftar_pengajuan) === 0): ?>
                            <tr>
                                <td colspan="3" class="text-center text-secondary py-5">
                                    Tidak ada pengajuan menunggu persetujuan.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar_pengajuan as $row): ?>
                                <?php $is_active = $selected && ((int) $selected["id_peminjaman"] === (int) $row["id_peminjaman"]); ?>
                                <tr class="table-row-link <?= $is_active ? 'table-row-active' : '' ?>"
                                    onclick="window.location='?page=<?= $page ?>&id=<?= (int) $row['id_peminjaman'] ?>'">
                                    <td class="px-3 py-3 fw-semibold"><?= e($row["nama_peminjam"]) ?></td>
                                    <td class="px-3 py-3 text-secondary"><?= e($row["info_kelas"]) ?></td>
                                    <td class="px-3 py-3 text-secondary"><?= e($row["daftar_alat"]) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php renderPagination($page, $total_pages, $total_rows, $per_page, "data"); ?>
        </div>
    </div>

    <!-- Detail Pengajuan -->
    <div class="col-12 col-lg-5">
        <div class="card border rounded-4 shadow-sm bg-white p-4">
            <?php if (!$selected): ?>
                <div class="text-center text-secondary py-5">
                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                    Pilih pengajuan di sebelah kiri untuk melihat detailnya.
                </div>
            <?php else: ?>
                <?php
                    $kode_sel = formatKodePeminjaman($selected["id_peminjaman"], $selected["tanggal_pengajuan"]);
                    [$b_cls, $b_lbl] = badgeStatusPeminjaman($selected["status_peminjaman"]);
                    $waktu_str = (!empty($selected["waktu_mulai"]) && !empty($selected["waktu_selesai"]))
                        ? str_replace(":", ".", substr($selected["waktu_mulai"], 0, 5)) . "–" . str_replace(":", ".", substr($selected["waktu_selesai"], 0, 5)) . " WIB"
                        : "-";
                ?>
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="fw-bold mb-1">Detail Pengajuan</h5>
                        <div class="text-secondary small"><?= e($kode_sel) ?></div>
                    </div>
                    <span class="badge rounded-pill <?= $b_cls ?> px-3 py-2"><?= e($b_lbl) ?></span>
                </div>

                <hr class="my-3">

                <div class="mb-3">
                    <div class="text-secondary small">Nama peminjam</div>
                    <div class="fw-semibold"><?= e($selected["nama_peminjam"]) ?> &bull; <?= e($selected["info_kelas"]) ?></div>
                </div>

                <div class="mb-3">
                    <div class="text-secondary small">Alat</div>
                    <?php if (count($detail_items) > 0): ?>
                        <?php foreach ($detail_items as $di): ?>
                            <div class="fw-semibold"><?= e($di["nama_alat"]) ?> (<?= (int) $di["jumlah"] ?> unit)</div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="fw-semibold text-secondary">-</div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <div class="text-secondary small">Tanggal pinjam / kembali</div>
                    <div class="fw-semibold"><?= e(formatTanggalPanjang($selected["tanggal_peminjaman"])) ?></div>
                </div>

                <div class="mb-3">
                    <div class="text-secondary small">Waktu penggunaan</div>
                    <div class="fw-semibold"><?= e($waktu_str) ?></div>
                </div>

                <div class="mb-3">
                    <div class="text-secondary small">Total jumlah</div>
                    <div class="fw-semibold"><?= (int) $selected["total_unit"] ?> unit</div>
                </div>

                <div class="mb-4">
                    <div class="text-secondary small">Waktu pengajuan</div>
                    <div class="text-dark small">
                        Diajukan pada <?= e(date("d M Y, H:i", strtotime($selected["tanggal_pengajuan"]))) ?> WIB
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <form method="POST" action="pengelola-pengajuan.php">
                            <input type="hidden" name="id_peminjaman" value="<?= (int) $selected["id_peminjaman"] ?>">
                            <input type="hidden" name="aksi" value="setujui">
                            <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">Setujui</button>
                        </form>
                    </div>
                    <div class="col-6">
                        <form method="POST" action="pengelola-pengajuan.php" onsubmit="return confirm('Tolak pengajuan ini?');">
                            <input type="hidden" name="id_peminjaman" value="<?= (int) $selected["id_peminjaman"] ?>">
                            <input type="hidden" name="aksi" value="tolak">
                            <button type="submit" class="btn btn-outline-danger w-100 fw-semibold py-2">Tolak</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once "layout-pengelola-bawah.php"; ?>
