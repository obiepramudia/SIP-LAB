<?php
require_once "auth.php";
wajibSiswa();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: peminjaman-saya.php");
    exit;
}

$id_user = (int) $_SESSION["id_user"];
$id_alat = (int) ($_POST["id_alat"] ?? 0);
$jumlah  = (int) ($_POST["jumlah"] ?? 0);
$id_jadwal = (int) ($_POST["id_jadwal"] ?? 0);
$tanggal_peminjaman = trim($_POST["tanggal_peminjaman"] ?? "");
$waktu_mulai        = trim($_POST["waktu_mulai"] ?? "");
$waktu_selesai      = trim($_POST["waktu_selesai"] ?? "");

function kembali($pesan) {
    $_SESSION["pesan"] = $pesan;
    header("Location: peminjaman-saya.php");
    exit;
}

if ($id_alat <= 0 || $jumlah <= 0) {
    kembali("Data peminjaman tidak valid.");
}

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare("SELECT jumlah, status FROM alat WHERE id_alat = ? FOR UPDATE");
    $stmt->bind_param("i", $id_alat);
    $stmt->execute();
    $alat = $stmt->get_result()->fetch_assoc();

    if (!$alat || $alat["status"] !== "tersedia" || $jumlah > (int)$alat["jumlah"]) {
        throw new Exception("Alat tidak tersedia atau stok tidak mencukupi.");
    }

    if ($id_jadwal > 0) {
        $stmt = $conn->prepare("SELECT tanggal, status FROM jadwal WHERE id_jadwal = ? FOR UPDATE");
        $stmt->bind_param("i", $id_jadwal);
        $stmt->execute();
        $jadwal = $stmt->get_result()->fetch_assoc();
        if (!$jadwal || $jadwal["status"] !== "tersedia" || $jadwal["tanggal"] < date("Y-m-d")) {
            throw new Exception("Jadwal tidak tersedia.");
        }
        $tanggal_peminjaman = $jadwal["tanggal"];
    } else {
        if ($tanggal_peminjaman === "" || $waktu_mulai === "" || $waktu_selesai === "") {
            throw new Exception("Tanggal dan waktu peminjaman wajib diisi.");
        }
        if ($waktu_selesai <= $waktu_mulai) {
            throw new Exception("Waktu selesai harus lebih besar dari waktu mulai.");
        }
        $stmt_j = $conn->prepare("INSERT INTO jadwal (tanggal, waktu_mulai, waktu_selesai, status) VALUES (?, ?, ?, 'digunakan')");
        $stmt_j->bind_param("sss", $tanggal_peminjaman, $waktu_mulai, $waktu_selesai);
        $stmt_j->execute();
        $id_jadwal = $conn->insert_id;
    }

    $stmt = $conn->prepare("
        INSERT INTO peminjaman (id_user, id_jadwal, tanggal_peminjaman, status_peminjaman)
        VALUES (?, ?, ?, 'menunggu')
    ");
    $stmt->bind_param("iis", $id_user, $id_jadwal, $tanggal_peminjaman);
    $stmt->execute();
    $id_peminjaman = $conn->insert_id;

    $stmt = $conn->prepare("INSERT INTO detail_peminjaman (id_peminjaman, id_alat, jumlah) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $id_peminjaman, $id_alat, $jumlah);
    $stmt->execute();

    $pesan = "Pengajuan peminjaman alat berhasil dibuat.";
    $stmt = $conn->prepare("INSERT INTO notifikasi (id_user, pesan, status_baca) VALUES (?, ?, 'belum_dibaca')");
    $stmt->bind_param("is", $id_user, $pesan);
    $stmt->execute();

    $conn->commit();
    kembali("Pengajuan berhasil! Silakan tunggu persetujuan pengelola.");
} catch (Throwable $e) {
    $conn->rollback();
    kembali("Pengajuan gagal: " . $e->getMessage());
}
?>
