
<?php
require_once "auth.php";
wajibSiswa();

$active_page = "daftar-alat";
$page_title  = "Daftar Alat";
require_once "layout-atas.php";

$q = trim($_GET["q"] ?? "");

if ($q !== "") {
    $like = "%" . $q . "%";
    $stmt = $conn->prepare("SELECT id_alat, nama_alat, jumlah, kondisi, status FROM alat WHERE nama_alat LIKE ? ORDER BY nama_alat ASC");
    $stmt->bind_param("s", $like);
} else {
    $stmt = $conn->prepare("SELECT id_alat, nama_alat, jumlah, kondisi, status FROM alat ORDER BY nama_alat ASC");
}

$stmt->execute();
$res_alat = $stmt->get_result();

// Pemetaan gambar berdasarkan nama alat
$gambar_alat = [
    "smart tv" => "smart-tv.jpg",
    "proyektor portabel" => "proyektor.jpg",
    "laptop" => "laptop.jpg",
    "kabel rol" => "kabel-rol.jpg"
];
?>

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h3 class="fw-bold mb-1">Daftar Alat</h3>
        <p class="text-secondary mb-0">
            Temukan dan pinjam alat yang kamu butuhkan.
        </p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary bg-white">
        Kembali
    </a>
</div>

<form method="GET" action="daftar-alat.php" class="row g-2 mb-4">
    <div class="col">
        <div class="input-group">
            <span class="input-group-text bg-white text-secondary">
                <i class="bi bi-search"></i>
            </span>
            <input
                type="text"
                class="form-control bg-white"
                name="q"
                placeholder="Cari nama alat pembelajaran..."
                value="<?= e($q) ?>"
            >
        </div>
    </div>

    <div class="col-auto">
        <button type="submit" class="btn btn-primary px-4 fw-semibold">
            Cari
        </button>
    </div>
</form>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">

    <?php if ($res_alat->num_rows === 0): ?>

        <div class="col-12">
            <div class="card border rounded-4 p-5 bg-white text-center text-secondary">
                Alat tidak ditemukan.
            </div>
        </div>

    <?php else: ?>

        <?php while ($alat = $res_alat->fetch_assoc()): ?>

            <?php
                // Menentukan gambar berdasarkan nama alat
                $nama_alat_key = strtolower(trim($alat["nama_alat"]));
                $file_gambar = $gambar_alat[$nama_alat_key] ?? null;

                // Menentukan status alat
                $badge_class = "text-bg-secondary";
                $status_label = $alat["status"];

                if ($alat["status"] === "tersedia") {
                    $badge_class = "bg-success-subtle text-success";
                    $status_label = "Tersedia";
                } elseif ($alat["status"] === "sedang_dipinjam") {
                    $badge_class = "bg-warning-subtle text-warning";
                    $status_label = "Sedang Dipinjam";
                } elseif ($alat["status"] === "tidak_tersedia") {
                    $badge_class = "bg-danger-subtle text-danger";
                    $status_label = "Tidak Tersedia";
                }

                $kondisi_label = ucwords(
                    str_replace("_", " ", $alat["kondisi"])
                );
            ?>

            <div class="col">
                <div class="card border rounded-4 shadow-sm h-100 bg-white">

                    <!-- Gambar Alat -->
                    <div class="bg-light rounded-top-4 border-bottom overflow-hidden">

                        <?php if ($file_gambar): ?>

                            <img
                                src="assets/images/alat/<?= e($file_gambar) ?>"
                                alt="<?= e($alat["nama_alat"]) ?>"
                                class="w-100"
                                style="height: 200px; object-fit: contain;"
                            >

                        <?php else: ?>

                            <div
                                class="d-flex align-items-center justify-content-center"
                                style="height: 200px;"
                            >
                                <i class="bi bi-box-seam text-secondary display-4"></i>
                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- Informasi Alat -->
                    <div class="card-body d-flex flex-column justify-content-between">

                        <div class="mb-3">
                            <h6 class="fw-bold mb-1">
                                <?= e($alat["nama_alat"]) ?>
                            </h6>

                            <p class="text-secondary small mb-0">
                                Kondisi: <?= e($kondisi_label) ?>
                                &bull;
                                <?= (int) $alat["jumlah"] ?> unit tersedia
                            </p>
                        </div>

                        <!-- Status dan Detail -->
                        <div class="d-flex justify-content-between align-items-center">

                            <span class="badge rounded-pill <?= $badge_class ?> px-3 py-2">
                                <?= e($status_label) ?>
                            </span>

                            <a
                                href="detail-alat.php?id=<?= (int) $alat["id_alat"] ?>"
                                class="text-primary fw-semibold small text-decoration-none"
                            >
                                Lihat Detail
                            </a>

                        </div>

                    </div>
                </div>
            </div>

        <?php endwhile; ?>

    <?php endif; ?>

</div>

<?php
require_once "layout-bawah.php";
?>
