# SIP-LAB
### Sistem Informasi Peminjaman Alat Pembelajaran di Sekolah

SIP-LAB merupakan aplikasi berbasis web yang dikembangkan untuk membantu proses pengelolaan peminjaman alat pembelajaran di lingkungan sekolah. Sistem ini dirancang untuk mempermudah siswa dalam melihat ketersediaan alat dan mengajukan peminjaman, serta membantu pengelola dalam mengelola data alat, peminjaman, dan pengembalian.

Proyek ini dikembangkan sebagai bagian dari tugas perkuliahan matakuliah administrasi digital Program Studi Pendidikan Teknologi Informasi, Universitas Lampung.

## 📌 Fitur Utama

### 1. Siswa
- Login ke dalam sistem.
- Melihat halaman beranda.
- Melihat daftar alat pembelajaran.
- Melihat detail alat dan jadwal ketersediaan.
- Mengajukan peminjaman alat.
- Melihat status peminjaman.
- Melihat riwayat peminjaman.
- Menerima notifikasi terkait peminjaman.

### 2. Pengelola
- Login sebagai pengelola.
- Mengelola data alat pembelajaran.
- Mengelola data peminjaman.
- Mengelola proses pengembalian alat.
- Mengelola data pengguna.

## 🛠️ Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| HTML | Struktur halaman web |
| CSS | Mengatur tampilan antarmuka |
| JavaScript | Interaksi pada halaman web |
| PHP | Pemrosesan sistem |
| MySQL | Pengelolaan database |
| Bootstrap | Membantu pengembangan antarmuka |
| XAMPP | Server lokal untuk menjalankan aplikasi |
| Figma | Perancangan UI/UX |


## ⚙️ Instalasi dan Menjalankan Proyek

Ikuti langkah-langkah berikut untuk menjalankan SIP-LAB secara lokal.

### 1. Persiapan
Pastikan perangkat sudah memiliki:
- XAMPP
- Web browser
- Code editor, seperti Visual Studio Code

### 2. Clone Repository

Buka terminal dan jalankan perintah berikut:

```bash
git clone https://github.com/obiepramudia/SIP-LAB.git
```

### 3. Pindahkan Folder Proyek

Pindahkan folder `sip_lab` ke direktori:

```text
C:\xampp\htdocs\
```

### 4. Jalankan XAMPP

Aktifkan layanan:
- Apache
- MySQL

### 5. Konfigurasi Database

1. Buka `http://localhost/phpmyadmin`.
2. Buat database dengan nama `sip_lab`.
3. Import file database SQL proyek jika tersedia.
4. Periksa konfigurasi koneksi database pada file `koneksi.php`.

### 6. Jalankan Aplikasi

Buka browser dan akses:

```text
http://localhost/sip_lab/
```

## 🗄️ Database

Database SIP-LAB dirancang untuk mengelola beberapa data utama, yaitu:

- `users`
- `siswa`
- `guru`
- `pengelola`
- `alat`
- `jadwal`
- `peminjaman`
- `detail_peminjaman`
- `pengembalian`
- `notifikasi`

## 🎯 Tujuan Pengembangan

Pengembangan SIP-LAB bertujuan untuk:

1. Mempermudah siswa dalam mengajukan peminjaman alat pembelajaran.
2. Membantu pengelola memantau data dan status peminjaman.
3. Mempermudah pengelolaan data alat pembelajaran.
4. Mendukung proses administrasi peminjaman dan pengembalian alat di sekolah.

## 👨‍💻 Pengembang

**KELOMPOK 2**
**1. OBIE PRAMUDIA
  2. AZZA FAHMIATURROHMAH
  3. ANABELLA THALETY RIZKY
  4. RADITIA SAPUTRA**
  
Program Studi Pendidikan Teknologi Informasi  
Fakultas Keguruan dan Ilmu Pendidikan  
Universitas Lampung

---

<p align="center">
  **SIP-LAB | Sistem Informasi Peminjaman Alat Pembelajaran di Sekolah**
</p>
