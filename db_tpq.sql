-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 18 Des 2026 pada 03.12
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tpq_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `agenda`
--

CREATE TABLE `agenda` (
  `id` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `tanggal` date NOT NULL,
  `waktu` varchar(30) DEFAULT NULL,
  `tempat` varchar(100) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `dibuat_oleh` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `agenda`
--

INSERT INTO `agenda` (`id`, `judul`, `tanggal`, `waktu`, `tempat`, `deskripsi`, `dibuat_oleh`, `created_at`) VALUES
(1, 'Mujahadah', '2026-11-28', '14.00', 'Tpq Al-ikhlas', '', 4, '2026-11-15 11:48:27'),
(2, 'khataman', '2026-12-06', '', 'Tpq Al-ikhlas', 'diharap kehadirannya kepada wali santri', 6, '2026-11-15 12:05:56'),
(3, 'khataman balita', '2027-02-15', '00:10', 'gedung baru', 'dimohon untuk bisa hadir', 4, '2026-12-17 17:11:30');

-- --------------------------------------------------------

--
-- Struktur dari tabel `galeri`
--

CREATE TABLE `galeri` (
  `id` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `file` varchar(255) NOT NULL,
  `dibuat_oleh` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `galeri`
--

INSERT INTO `galeri` (`id`, `judul`, `keterangan`, `file`, `dibuat_oleh`, `created_at`) VALUES
(1, 'mujahadah', 'pada tanggal 16 november 2026 di laksanakan mujahadah bersama wali santri', 'glr_6b241b12c4426.jpg', 4, '2026-11-15 12:01:13');

-- --------------------------------------------------------

--
-- Struktur dari tabel `halaman`
--

CREATE TABLE `halaman` (
  `id` int(11) NOT NULL,
  `kode` varchar(30) NOT NULL,
  `judul` varchar(100) NOT NULL,
  `isi` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `keterangan_foto` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `halaman`
--

INSERT INTO `halaman` (`id`, `kode`, `judul`, `isi`, `foto`, `keterangan_foto`) VALUES
(1, 'profil', 'Profil TPQ', 'Isi profil TPQ Al-Ikhlas. Ubah teks ini lewat dashboard admin.', NULL, NULL),
(2, 'sejarah', 'Sejarah TPQ', 'Mengenal Sejarah Metode Qiroati: Inovasi Belajar Al-Qur\'an di Indonesia\r\n\r\nMetode Qiroati, yang secara bahasa berarti \"bacaanku\", merupakan salah satu metode praktis belajar membaca Al-Qur\'an yang sangat populer di Indonesia. Metode ini dicetuskan oleh seorang ulama asal Semarang, Jawa Tengah, bernama K.H. Dachlan Salim Zarkasyi. Sejarah kelahirannya bermula pada tahun 1963, ketika beliau mengamati proses belajar mengaji anak-anak di lingkungan tempat tinggalnya yang masih menggunakan metode tradisional Baghdadi. Beliau menilai metode lama tersebut membutuhkan waktu yang sangat panjang dan belum tersusun secara sistematis, sehingga anak-anak kerap mengalami kesulitan untuk membaca Al-Qur\'an secara tartil dan sesuai kaidah ilmu tajwid.\r\nBerangkat dari keprihatinan tersebut, K.H. Dachlan Salim Zarkasyi mulai berinisiatif menyusun konsep dan buku panduan membaca Al-Qur\'an secara mandiri. Setelah melalui proses penyusunan yang tekun, pada tahun 1968 karya tersebut berhasil dirampungkan dalam bentuk 10 jilid buku panduan, yang seiring perkembangannya disederhanakan menjadi 6 hingga 5 jilid agar jauh lebih praktis. Sebelum disebarluaskan kepada masyarakat, metode ini telah melalui proses tashih (pengesahan) dan mendapatkan restu dari sejumlah ulama ahli Al-Qur\'an terkemuka pada masa itu, di antaranya K.H. Arwani Al-Hafidz, K.H. Turmudzi Taslim Al-Hafidz, dan K.H. Muin Wot Prau.\r\nDalam penerapannya, metode Qiroati membawa pembaruan besar melalui teknik pembacaan langsung tanpa dieja huruf demi huruf, dengan berpegang teguh pada prinsip Lancar, Tepat, Cepat, dan Benar. Selain itu, metode ini menerapkan standar mutu yang sangat ketat, di mana setiap calon pengajar wajib lulus uji bacaan (tashih) terlebih dahulu agar kualitas bacaan Al-Qur\'an murid tetap terjaga. Kehadiran metode Qiroati tidak hanya menjadi cikal bakal berdirinya lembaga Taman Pendidikan Al-Qur\'an (TPQ) di seluruh penjuru Indonesia, tetapi juga menjadi inspirasi utama lahirnya berbagai metode baca Al-Qur\'an praktis lainnya di Nusantara, salah satunya adalah metode Iqro.', 'h_6af9385dec6d4.jpg', 'KH. Dahlan Salim Zarkasy');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kelas`
--

CREATE TABLE `kelas` (
  `id` int(11) NOT NULL,
  `nama` varchar(50) NOT NULL,
  `id_ustazah` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `kelas`
--

INSERT INTO `kelas` (`id`, `nama`, `id_ustazah`, `created_at`) VALUES
(2, 'Jilid 1', NULL, '2026-12-07 11:43:47'),
(3, 'Jilid 2', NULL, '2026-12-07 11:43:47'),
(4, 'Jilid 3', NULL, '2026-12-07 11:43:47'),
(5, 'Jilid 4', NULL, '2026-12-07 11:43:47'),
(6, 'Jilid 5', NULL, '2026-12-07 11:43:47'),
(7, 'Jilid 6', NULL, '2026-12-07 11:43:47'),
(8, 'Al-Qur\'an', NULL, '2026-12-07 11:43:47'),
(9, 'Ghorib', 6, '2026-12-07 11:43:47'),
(10, 'Tajwid', 6, '2026-12-07 11:43:47');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kenaikan`
--

CREATE TABLE `kenaikan` (
  `id` int(11) NOT NULL,
  `id_santri` int(11) NOT NULL,
  `dari_kelas` int(11) DEFAULT NULL,
  `ke_kelas` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `hasil_tes` varchar(30) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `dibuat_oleh` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `kenaikan`
--

INSERT INTO `kenaikan` (`id`, `id_santri`, `dari_kelas`, `ke_kelas`, `tanggal`, `hasil_tes`, `catatan`, `dibuat_oleh`, `created_at`) VALUES
(1, 2, 8, 10, '2026-12-07', 'Lulus', 'alhadulilah', 4, '2026-12-07 11:51:56'),
(2, 4, 3, 4, '2026-12-08', 'Lulus', 'belajar lagi dirumah', 4, '2026-12-08 13:09:11');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kontak`
--

CREATE TABLE `kontak` (
  `id` int(11) NOT NULL,
  `alamat` text DEFAULT NULL,
  `whatsapp` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `jam_belajar` varchar(150) DEFAULT NULL,
  `peta` varchar(600) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `kontak`
--

INSERT INTO `kontak` (`id`, `alamat`, `whatsapp`, `email`, `jam_belajar`, `peta`) VALUES
(1, 'Jl. Lebeng Jalan Gunung Sari Raya, RT.04/RW.02, Gunungsari, Lebeng, Kec. Sumpiuh, Kabupaten Banyumas, Jawa Tengah', '62889', 'tpq-alikhlas@gmail.com', 'senin-sabtu : 07.00 - 17.00', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126553.65806203!2d109.20482874335937!3d-7.596536299999996!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e65470c88dd71ad%3A0x6a7c4a219ea6036d!2sTAMAN%20PENDIDIKAN%20AL%20QUR\'AN%20AL%20IKHLAS!5e0!3m2!1sid!2sid!4v1796169946931!5m2!1sid!2sid');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengajar`
--

CREATE TABLE `pengajar` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengajar`
--

INSERT INTO `pengajar` (`id`, `nama`, `jabatan`, `keterangan`, `foto`, `created_at`) VALUES
(1, 'uswatun', 'ustadzah', 'mengajar di kelas jilid 1 dan 2', 'pjr_6b241924b17e4.jpg', '2026-11-15 12:13:46'),
(2, 'nasikah', 'ustadzah', 'mengajarr di kelas jilid 5 dan al-quran', 'pjr_6b2418ff32264.jpg', '2026-11-16 07:04:20'),
(4, 'rani', 'ustadzah', 'mengajar di jilid 3 dan 4', 'pjr_6b24194955b1c.jpg', '2026-12-17 17:18:01'),
(5, 'ahmad', 'ustadz', 'mengajar di jilid tajwid', 'pjr_6b24198a3bace.jpg', '2026-12-17 17:19:06'),
(6, 'hamdan', 'ustadz', 'menagajar di kelas jilid ghorib', 'pjr_6b2419be1a68d.jpg', '2026-12-17 17:19:58');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengumuman`
--

CREATE TABLE `pengumuman` (
  `id` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `isi` text NOT NULL,
  `dibuat_oleh` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_kelas` int(11) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengumuman`
--

INSERT INTO `pengumuman` (`id`, `judul`, `isi`, `dibuat_oleh`, `created_at`, `id_kelas`, `foto`) VALUES
(1, 'mujahadah', 'mujahadah ruitinn setiap hari jumat diharapkan untukk semua wali santrii untukk bisa hadir', 4, '2026-11-22 01:56:58', NULL, NULL),
(2, 'libur', 'wwww', 4, '2026-12-10 12:15:56', 10, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `profil_tpq`
--

CREATE TABLE `profil_tpq` (
  `id` int(11) NOT NULL,
  `nama_tpq` varchar(150) NOT NULL,
  `alamat` text DEFAULT NULL,
  `sejarah` text DEFAULT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `profil_tpq`
--

INSERT INTO `profil_tpq` (`id`, `nama_tpq`, `alamat`, `sejarah`, `deskripsi`) VALUES
(1, 'TPQ Al Ikhlas', '', '', '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `profil_web`
--

CREATE TABLE `profil_web` (
  `id` int(11) NOT NULL,
  `nama_pimpinan` varchar(100) DEFAULT NULL,
  `jabatan_pimpinan` varchar(100) DEFAULT NULL,
  `sambutan` text DEFAULT NULL,
  `foto_pimpinan` varchar(255) DEFAULT NULL,
  `tentang` text DEFAULT NULL,
  `foto_tentang` varchar(255) DEFAULT NULL,
  `visi` text DEFAULT NULL,
  `misi` text DEFAULT NULL,
  `teks_kegiatan` text DEFAULT NULL,
  `foto_kegiatan` varchar(255) DEFAULT NULL,
  `tujuan` text DEFAULT NULL,
  `teks_santri` text DEFAULT NULL,
  `foto_santri` varchar(255) DEFAULT NULL,
  `nilai` text DEFAULT NULL,
  `tahun_berdiri` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `profil_web`
--

INSERT INTO `profil_web` (`id`, `nama_pimpinan`, `jabatan_pimpinan`, `sambutan`, `foto_pimpinan`, `tentang`, `foto_tentang`, `visi`, `misi`, `teks_kegiatan`, `foto_kegiatan`, `tujuan`, `teks_santri`, `foto_santri`, `nilai`, `tahun_berdiri`) VALUES
(1, 'muhammad', 'Kepala Tpq Al- Ikhlas', 'Assalamu’alaikum Warahmatullahi Wabarakatuh.\r\n\r\n\"Puji syukur ke hadirat Allah SWT, atas rahmat-Nya website resmi Tpq Al-ikhlas kini dapat hadir sebagai jendela informasi dan sarana silaturahmi bagi wali santri serta masyarakat luas.\r\nDi tengah pesatnya perkembangan zaman, kami berkomitmen untuk tidak hanya membimbing santri agar fasih membaca dan menulis Al-Qur\'an, tetapi juga membentuk karakter mereka menjadi generasi Qur\'ani yang cerdas dan berakhlakul karimah sejak dini.\r\nTerima kasih kepada seluruh orang tua atas kepercayaannya, serta para ustadz dan ustadzah atas dedikasi yang tiada henti. Semoga langkah kecil ini menjadi amal jariyah dan membawa keberkahan bagi kita semua.\"\r\n\r\nWassalamu’alaikum Warahmatullahi Wabarakatuh.', NULL, 'TPQ Al-Ikhlas merupakan salah satu Taman Pendidikan Al-Qur\'an yang berlokasi di Desa Lebeng, Kecamatan Sumpiuh, Kabupaten Banyumas, yang menyelenggarakan pembelajaran membaca Al-Qur\'an menggunakan metode Qiraati. Melalui metode ini, para santri dibimbing secara bertahap dan terstruktur agar mampu membaca Al-Qur\'an dengan baik, benar, dan sesuai dengan kaidah ilmu tajwid sejak usia dini. Selain berfokus pada kefasihan bacaan Al-Qur\'an, TPQ Al-Ikhlas Lebeng juga menanamkan nilai-nilai akhlakul karimah, hafalan doa harian, surat-surat pendek, serta pembiasaan ibadah praktis sebagai bekal pembentukan karakter islami bagi generasi muda di lingkungan sekitar.', NULL, 'Mewujudkan generasi Qur\'ani yang cinta Al-Qur\'an, memiliki akhlak mulia, serta mampu menerapkan nilai-nilai Islam dalam kehidupan sehari-hari.', 'Menanamkan kecintaan terhadap Al-Qur\'an sejak usia dini.\r\nMembimbing santri agar mampu membaca Al-Qur\'an dengan baik dan benar.\r\nMembiasakan santri untuk mengamalkan doa dan ibadah sehari-hari.\r\nMembentuk karakter santri yang disiplin, mandiri, dan bertanggung jawab.\r\nMenciptakan lingkungan belajar yang nyaman, religius, dan penuh kebersamaan.', '', NULL, 'Mencetak Generasi Qur\'ani yang Fasih dan Tartil : Membimbing santri agar mampu membaca Al-Qur\'an dengan baik, benar, dan lancar sesuai kaidah ilmu tajwid melalui penerapan metode Qiraati yang terstruktur.\r\n\r\nMenanamkan Dasar-Dasar Ibadah dan Akhlakul Karimah : Membiasakan santri mengamalkan ibadah praktis sehari-hari (seperti wudu, salat, doa harian, dan hafalan surat pendek) serta membentuk perilaku yang sopan, disiplin, dan berakhlak mulia.\r\n\r\nMenumbuhkan Kecintaan terhadap Al-Qur\'an sejak Dini : Menciptakan lingkungan belajar yang kondusif agar santri mencintai Al-Qur\'an, memahami nilai-nilai keislaman, dan menjadikannya pedoman hidup dalam bermasyarakat.', '', NULL, 'Religius,Kedisiplinan,Kebersamaan,Akhlak Mulia,Kepedulian', '2013');

-- --------------------------------------------------------

--
-- Struktur dari tabel `santri`
--

CREATE TABLE `santri` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jilid` varchar(50) DEFAULT NULL,
  `nama_wali` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `panggilan` varchar(50) DEFAULT NULL,
  `jk` char(1) DEFAULT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'Aktif',
  `id_kelas` int(11) DEFAULT NULL,
  `id_wali` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `santri`
--

INSERT INTO `santri` (`id`, `nama`, `jilid`, `nama_wali`, `created_at`, `panggilan`, `jk`, `tgl_lahir`, `status`, `id_kelas`, `id_wali`) VALUES
(2, 'khusna', 'Ghorib', 'nasikhah', '2026-11-15 11:59:01', 'una', 'P', '2012-02-11', 'Aktif', 9, 7),
(3, 'kusuma', 'Tajwid', 'uswatun', '2026-11-16 07:01:15', 'naa', 'P', '2020-12-12', 'Aktif', 10, 8),
(4, 'ana ayu', 'Jilid 3', 'diah ayu', '2026-12-08 13:07:23', 'ayu', 'P', '2021-12-06', 'Aktif', 4, 8),
(5, 'auliyana', 'Jilid 1', 'anaa', '2026-12-17 16:59:50', 'aya', 'P', '2024-12-16', 'Aktif', 2, NULL),
(6, 'endu raxy', 'Jilid 2', 'erika', '2026-12-17 17:00:52', 'endu', 'L', '2022-07-09', 'Aktif', 3, NULL),
(7, 'elzardiann', 'Jilid 4', 'kayes', '2026-12-17 17:01:38', 'elzad', 'L', '2021-06-07', 'Aktif', 5, NULL),
(8, 'aldinn', 'Jilid 5', 'hana', '2026-12-17 17:02:32', 'adin', 'L', '2022-03-05', 'Aktif', 6, NULL),
(9, 'muhammad agres', 'Jilid 6', 'ahmad', '2026-12-17 17:05:13', 'agres', 'L', '2021-12-02', 'Aktif', 7, NULL),
(10, 'abidzar narendra', 'Al-Qur\'an', 'kinan', '2026-12-17 17:08:24', 'naren', 'L', '2024-03-02', 'Aktif', 8, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `sejarah_bagian`
--

CREATE TABLE `sejarah_bagian` (
  `id` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `isi` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `keterangan_foto` varchar(150) DEFAULT NULL,
  `urutan` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `halaman` varchar(20) NOT NULL DEFAULT 'sejarah'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `sejarah_bagian`
--

INSERT INTO `sejarah_bagian` (`id`, `judul`, `isi`, `foto`, `keterangan_foto`, `urutan`, `created_at`, `halaman`) VALUES
(1, 'METODE QIROATI', 'Mengenal Sejarah Metode Qiroati: Inovasi Belajar Al-Qur\'an di Indonesia\r\n\r\nMetode Qiroati, yang secara bahasa berarti \"bacaanku\", merupakan salah satu metode praktis belajar membaca Al-Qur\'an yang sangat populer di Indonesia. Metode ini dicetuskan oleh seorang ulama asal Semarang, Jawa Tengah, bernama K.H. Dachlan Salim Zarkasyi. Sejarah kelahirannya bermula pada tahun 1963, ketika beliau mengamati proses belajar mengaji anak-anak di lingkungan tempat tinggalnya yang masih menggunakan metode tradisional Baghdadi. Beliau menilai metode lama tersebut membutuhkan waktu yang sangat panjang dan belum tersusun secara sistematis, sehingga anak-anak kerap mengalami kesulitan untuk membaca Al-Qur\'an secara tartil dan sesuai kaidah ilmu tajwid.\r\nBerangkat dari keprihatinan tersebut, K.H. Dachlan Salim Zarkasyi mulai berinisiatif menyusun konsep dan buku panduan membaca Al-Qur\'an secara mandiri. Setelah melalui proses penyusunan yang tekun, pada tahun 1968 karya tersebut berhasil dirampungkan dalam bentuk 10 jilid buku panduan, yang seiring perkembangannya disederhanakan menjadi 6 hingga 5 jilid agar jauh lebih praktis. Sebelum disebarluaskan kepada masyarakat, metode ini telah melalui proses tashih (pengesahan) dan mendapatkan restu dari sejumlah ulama ahli Al-Qur\'an terkemuka pada masa itu, di antaranya K.H. Arwani Al-Hafidz, K.H. Turmudzi Taslim Al-Hafidz, dan K.H. Muin Wot Prau.\r\nDalam penerapannya, metode Qiroati membawa pembaruan besar melalui teknik pembacaan langsung tanpa dieja huruf demi huruf, dengan berpegang teguh pada prinsip Lancar, Tepat, Cepat, dan Benar. Selain itu, metode ini menerapkan standar mutu yang sangat ketat, di mana setiap calon pengajar wajib lulus uji bacaan (tashih) terlebih dahulu agar kualitas bacaan Al-Qur\'an murid tetap terjaga. Kehadiran metode Qiroati tidak hanya menjadi cikal bakal berdirinya lembaga Taman Pendidikan Al-Qur\'an (TPQ) di seluruh penjuru Indonesia, tetapi juga menjadi inspirasi utama lahirnya berbagai metode baca Al-Qur\'an praktis lainnya di Nusantara, salah satunya adalah metode Iqro.', 'h_6af9385dec6d4.jpg', 'KH. Dahlan Salim Zarkasy', 1, '2026-11-15 11:39:57', 'sejarah'),
(2, 'TPQ AL-IKHLAS', 'TPQ Al-Ikhlas didirikan atas dasar kepedulian tokoh agama dan masyarakat sekitar Desa Lebeng, Kecamatan Sumpiuh, Kabupaten Banyumas terhadap pentingnya pendidikan baca tulis Al-Qur\'an bagi anak-anak sejak usia dini.\r\nBerawal dari keinginan menyediakan wadah belajar mengaji yang terarah dan mudah diikuti anak-anak di lingkungan sekitar, kegiatan pembelajaran pertama kali dirintis secara sederhana dengan jumlah santri yang masih terbatas. Seiring bertambahnya minat masyarakat dan dukungan penuh dari para orang tua, kegiatan mengaji tersebut kemudian berkembang dan dilembagakan secara resmi sebagai Taman Pendidikan Al-Qur\'an (TPQ) Al-Ikhlas.\r\nDalam perjalanannya, TPQ Al-Ikhlas memilih dan menerapkan metode Qiraati sebagai kurikulum utama pembelajaran membaca Al-Qur\'an. Penerapan metode ini bertujuan agar para santri dapat membaca Al-Qur\'an secara tartil, fasih, dan sesuai dengan kaidah ilmu tajwid melalui sistem pembelajaran yang berjenjang dan terstandar. Hingga kini, TPQ Al-Ikhlas terus berkomitmen menjadi bagian dari dakwah pendidikan Islam di Desa Lebeng dalam membina generasi muda yang mencintai Al-Qur\'an serta berakhlakul karimah.', 's_6b02538ab835a.png', 'santri', 2, '2026-11-22 02:29:30', 'sejarah');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','ustazah','orang_tua') NOT NULL,
  `status` enum('pending','aktif','ditolak') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `terakhir_lihat` datetime DEFAULT NULL,
  `nama_anak` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `email`, `password`, `role`, `status`, `created_at`, `terakhir_lihat`, `nama_anak`) VALUES
(1, 'Admin TPQ', 'admin_tpq', NULL, '$2y$10$G3ARWur6AaVdrtiXSDWvseCGXMOuPkyHzaZSL09f4s9pMH.GV6J86', 'admin', 'aktif', '2026-11-02 14:53:02', NULL, NULL),
(3, 'diah ayu', 'diahayu', NULL, '$2y$10$ng7ZdqnMw74hZVOlC1YoJ.GW0.rtECixszxuS2coaSLVSeudkzVSq', 'ustazah', 'pending', '2026-11-03 12:02:48', NULL, NULL),
(4, 'Admin TPQ Baru', 'admin_baru', NULL, '$2y$10$thNB814W8I1oywSCvL8nou8pnE/rAcpF9DbV/IzsmcTcltnpEon6u', 'admin', 'aktif', '2026-11-09 13:55:57', NULL, NULL),
(6, 'ustadz', 'ustadz', NULL, '$2y$10$RkzQg/uX3oZANR1QWcG8b.XGmMDtqtKDAh0SH5iskXDIpxvJLK93S', 'ustazah', 'aktif', '2026-11-14 14:27:37', NULL, NULL),
(7, 'walisantri', 'walisantri', NULL, '$2y$10$XAmPrSnWPVWkMz7UNvpocu5Yy1i7wA2BgaYqzB5TyNhyTPjjkvUrm', 'orang_tua', 'aktif', '2026-11-14 14:32:59', NULL, NULL),
(8, 'diah ayu', 'orang tua', NULL, '$2y$10$0zsDa48aZCgF6kMa6xgbXOSjvfhehjYhQgrIQcAoqiYIYNKiiK5Pq', 'orang_tua', 'pending', '2026-12-08 13:04:28', NULL, 'ayu');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ustazah`
--

CREATE TABLE `ustazah` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `nama` varchar(100) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `agenda`
--
ALTER TABLE `agenda`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `galeri`
--
ALTER TABLE `galeri`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `halaman`
--
ALTER TABLE `halaman`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indeks untuk tabel `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kenaikan`
--
ALTER TABLE `kenaikan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kontak`
--
ALTER TABLE `kontak`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pengajar`
--
ALTER TABLE `pengajar`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pengumuman`
--
ALTER TABLE `pengumuman`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `profil_tpq`
--
ALTER TABLE `profil_tpq`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `profil_web`
--
ALTER TABLE `profil_web`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `santri`
--
ALTER TABLE `santri`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `sejarah_bagian`
--
ALTER TABLE `sejarah_bagian`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `ustazah`
--
ALTER TABLE `ustazah`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `agenda`
--
ALTER TABLE `agenda`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `galeri`
--
ALTER TABLE `galeri`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `halaman`
--
ALTER TABLE `halaman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `kenaikan`
--
ALTER TABLE `kenaikan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `pengajar`
--
ALTER TABLE `pengajar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `pengumuman`
--
ALTER TABLE `pengumuman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `profil_tpq`
--
ALTER TABLE `profil_tpq`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `santri`
--
ALTER TABLE `santri`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `sejarah_bagian`
--
ALTER TABLE `sejarah_bagian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `ustazah`
--
ALTER TABLE `ustazah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `ustazah`
--
ALTER TABLE `ustazah`
  ADD CONSTRAINT `ustazah_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
