<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "koneksi.php";

function wajibSiswa() {
    if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "siswa") {
        header("Location: index.php");
        exit;
    }
}

function wajibPengelola() {
    if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "pengelola") {
        header("Location: index.php");
        exit;
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function formatKodePeminjaman($id_peminjaman, $tanggal = null) {
    $tahun = $tanggal ? date("Y", strtotime((string)$tanggal)) : date("Y");
    return "PJM-" . $tahun . "-" . str_pad((string)$id_peminjaman, 4, "0", STR_PAD_LEFT);
}

function formatTanggalIndo($tanggal) {
    if (!$tanggal) {
        return "-";
    }
    $bulan = [
        1 => "Jan", 2 => "Feb", 3 => "Mar", 4 => "Apr",
        5 => "Mei", 6 => "Jun", 7 => "Jul", 8 => "Agu",
        9 => "Sep", 10 => "Okt", 11 => "Nov", 12 => "Des"
    ];
    $ts = strtotime((string)$tanggal);
    return date("d", $ts) . " " . ($bulan[(int)date("n", $ts)] ?? date("M", $ts)) . " " . date("Y", $ts);
}

function formatTanggalPanjang($tanggal) {
    if (!$tanggal) {
        return "-";
    }
    $bulan = [
        1 => "Januari", 2 => "Februari", 3 => "Maret", 4 => "April",
        5 => "Mei", 6 => "Juni", 7 => "Juli", 8 => "Agustus",
        9 => "September", 10 => "Oktober", 11 => "November", 12 => "Desember"
    ];
    $ts = strtotime((string)$tanggal);
    return (int)date("d", $ts) . " " . ($bulan[(int)date("n", $ts)] ?? date("F", $ts)) . " " . date("Y", $ts);
}

function badgeStatusPeminjaman($status) {
    return match ($status) {
        "menunggu"        => ["bg-warning-subtle text-warning", "Menunggu"],
        "disetujui"       => ["bg-success-subtle text-success", "Disetujui"],
        "ditolak"         => ["bg-danger-subtle text-danger", "Ditolak"],
        "sedang_dipinjam" => ["bg-warning-subtle text-warning", "Sedang Dipinjam"],
        "selesai"         => ["bg-primary-subtle text-primary", "Selesai"],
        default           => ["bg-secondary-subtle text-secondary", (string)$status],
    };
}

function badgeStatusAlat($status) {
    return match ($status) {
        "tersedia"        => ["bg-success-subtle text-success", "Tersedia"],
        "sedang_dipinjam" => ["bg-warning-subtle text-warning", "Sedang Dipinjam"],
        "tidak_tersedia"  => ["bg-danger-subtle text-danger", "Tidak Tersedia"],
        default           => ["bg-secondary-subtle text-secondary", (string)$status],
    };
}

function labelKondisi($kondisi) {
    return ucwords(str_replace("_", " ", (string)$kondisi));
}
?>
