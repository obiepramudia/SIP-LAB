<?php
require_once "auth.php";
wajibPengelola();

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "hapus") {
    $id_alat = (int) ($_POST["id_alat"] ?? 0);
    if ($id_alat > 0) {
        $stmt_cek = $conn->prepare("SELECT COUNT(*) AS total FROM detail_peminjaman WHERE id_alat = ?");
        $stmt_cek->bind_param("i", $id_alat);
        $stmt_cek->execute();
        $used = (int) ($stmt_cek->get_result()->fetch_assoc()["total"] ?? 0);

        if ($used > 0) {
            $_SESSION["flash_error"] = "Alat tidak dapat dihapus karena masih tercatat pada data peminjaman.";
        } else {
            $stmt_del = $conn->prepare("DELETE FROM alat WHERE id_alat = ?");
            $stmt_del->bind_param("i", $id_alat);
            $stmt_del->execute();
            $_SESSION["flash_success"] = "Data alat berhasil dihapus.";
        }
    }
    header("Location: pengelola-alat.php");
    exit;
}

$active_page = "alat";
$page_title  = "Kelola Alat";
require_once "layout-pengelola-atas.php";

$q = trim($_GET["q"] ?? "");
$per_page = 6;
$page = max(1, (int) ($_GET["page"] ?? 1));

if ($q !== "") {
    $like = "%" . $q . "%";
    $stmt_cnt = $conn->prepare("SELECT COUNT(*) AS total FROM alat WHERE nama_alat LIKE ?");
    $stmt_cnt->bind_param("s", $like);
} else {
    $stmt_cnt = $conn->prepare("SELECT COUNT(*) AS total FROM alat");
}
$stmt_cnt->execute();
$total_rows = (int) ($stmt_cnt->get_result()->fetch_assoc()["total"] ?? 0);
$total_pages = max(1, (int) ceil($total_rows / $per_page));
if ($page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $per_page;

if ($q !== "") {
    $stmt = $conn->prepare("SELECT id_alat, nama_alat, jumlah, kondisi, status FROM alat WHERE nama_alat LIKE ? ORDER BY id_alat ASC LIMIT ? OFFSET ?");
    $stmt->bind_param("sii", $like, $per_page, $offset);
} else {
    $stmt = $conn->prepare("SELECT id_alat, nama_alat, jumlah, kondisi, status FROM alat ORDER BY id_alat ASC LIMIT ? OFFSET ?");
    $stmt->bind_param("ii", $per_page, $offset);
}
$stmt->execute();
$res_alat = $stmt->get_result();

$extra_params = $q !== "" ? ["q" => $q] : [];
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Kelola Alat</h3>
    <p class="text-secondary mb-0">Kelola inventaris dan ketersediaan alat pembelajaran.</p>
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

<form method="GET" action="pengelola-alat.php" class="row g-2 mb-4 align-items-center">
    <div class="col">
        <div class="input-group">
            <span class="input-group-text bg-white text-secondary">
                <i class="bi bi-search"></i>
            </span>
            <input
                type="text"
                class="form-control bg-white"
                name="q"
                placeholder="Cari nama alat..."
                value="<?= e($q) ?>"
            >
        </div>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-secondary bg-white px-4 fw-semibold">Cari</button>
    </div>
    <div class="col-auto">
        <a href="pengelola-alat-form.php" class="btn btn-primary px-4 fw-semibold">
            <i class="bi bi-plus-lg me-1"></i> Tambah
        </a>
    </div>
</form>

<div class="card border rounded-4 shadow-sm bg-white overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Nama alat</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Jumlah</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Kondisi</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Status</th>
                    <th class="px-3 py-3 text-secondary small fw-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($res_alat->num_rows === 0): ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-4">
                            Data alat tidak ditemukan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($alat = $res_alat->fetch_assoc()): ?>
                        <?php [$b_cls, $b_lbl] = badgeStatusAlat($alat["status"]); ?>
                        <tr>
                            <td class="px-3 py-3 fw-semibold"><?= e($alat["nama_alat"]) ?></td>
                            <td class="px-3 py-3 text-secondary"><?= (int) $alat["jumlah"] ?> unit</td>
                            <td class="px-3 py-3 text-secondary"><?= e(labelKondisi($alat["kondisi"])) ?></td>
                            <td class="px-3 py-3">
                                <span class="badge rounded-pill <?= $b_cls ?> px-3 py-2"><?= e($b_lbl) ?></span>
                            </td>
                            <td class="px-3 py-3">
                                <div class="d-flex align-items-center gap-3">
                                    <a href="pengelola-alat-form.php?id=<?= (int) $alat["id_alat"] ?>" class="text-primary fw-semibold small text-decoration-none">Ubah</a>
                                    <form method="POST" action="pengelola-alat.php" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus alat ini?');">
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="id_alat" value="<?= (int) $alat["id_alat"] ?>">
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
    <?php renderPagination($page, $total_pages, $total_rows, $per_page, "data", $extra_params); ?>
</div>

<?php require_once "layout-pengelola-bawah.php"; ?>
