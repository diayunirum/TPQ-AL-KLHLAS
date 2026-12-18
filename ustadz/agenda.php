<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('ustazah');

// cari koneksi database
$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

// format tanggal Indonesia singkat
function tgl_id($t) {
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $x = strtotime($t);
    return date('d', $x) . ' ' . $bln[(int)date('n', $x)] . ' ' . date('Y', $x);
}

// ustadz hanya lihat daftar + detail lewat modal (mode lihat lama dihapus)
$mode = 'daftar';
$data = null;

// ambil data daftar (dengan pencarian)
$q = trim($_GET['q'] ?? '');
$total = mysqli_fetch_row(mysqli_query($k, "SELECT COUNT(*) FROM agenda"))[0];
$baris = [];
if ($mode === 'daftar') {
    if ($q !== '') {
        $like = '%' . $q . '%';
        $st = mysqli_prepare($k, "SELECT * FROM agenda WHERE judul LIKE ? OR tempat LIKE ? OR deskripsi LIKE ? ORDER BY tanggal DESC");
        mysqli_stmt_bind_param($st, 'sss', $like, $like, $like);
    } else {
        $st = mysqli_prepare($k, "SELECT * FROM agenda ORDER BY tanggal DESC");
    }
    mysqli_stmt_execute($st);
    $baris = mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC);
}

$halaman = 'agenda';
$judul   = 'Agenda';
require_once '../includes/user_header.php';

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>

<!-- judul sudah ditampilkan dari header -->

<?php if ($mode === 'daftar'): ?>

    <div class="card">
        <div class="card-body">
            <!-- toolbar: pencarian (tanpa tombol tambah, ustadz hanya lihat) -->
            <form method="get" class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    <!-- input cari dengan ikon kaca pembesar -->
                    <div class="input-group" style="max-width:320px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" value="<?= $h($q) ?>" class="form-control" placeholder="Cari agenda...">
                    </div>
                    <button class="btn btn-navy">Cari</button>
                    <?php if ($q !== ''): ?>
                        <a href="agenda.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="width:60px">No</th>
                            <th>Judul Agenda</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Tempat</th>
                            <th style="width:110px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($baris) === 0): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($baris as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= $h($r['judul']) ?></td>
                            <td><?= tgl_id($r['tanggal']) ?></td>
                            <td><?= $h($r['waktu'] ?? '-') ?></td>
                            <td><?= $h($r['tempat'] ?? '-') ?></td>
                            <td>
                                <!-- tombol detail: 1 modal umum, isi diisi dari data-* -->
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalDetailAgenda"
                                    data-judul="<?= $h($r['judul']) ?>"
                                    data-tanggal="<?= $h(tgl_id($r['tanggal'])) ?>"
                                    data-waktu="<?= $h(($r['waktu'] ?? '-') ?: '-') ?>"
                                    data-tempat="<?= $h(($r['tempat'] ?? '-') ?: '-') ?>"
                                    data-deskripsi="<?= $h($r['deskripsi'] ?? '') ?>">
                                    <i class="bi bi-eye me-1"></i>Detail
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="text-muted small">
                <?php if ($q === ''): ?>
                    Ditampilkan <b><?= count($baris) ?></b> data.
                <?php else: ?>
                    Ditemukan <b><?= count($baris) ?></b> data untuk pencarian "<b><?= $h($q) ?></b>" dari total <?= $total ?> data.
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- satu modal saja, isinya diisi lewat JS dari atribut data-* tombol -->
    <div class="modal fade" id="modalDetailAgenda" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Agenda</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <!-- tabel dua kolom tanpa garis -->
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted" style="width:35%;">Judul</td>
                                <td id="detailJudul">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Tanggal</td>
                                <td id="detailTanggal">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Waktu</td>
                                <td id="detailWaktu">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Tempat</td>
                                <td id="detailTempat">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Deskripsi</td>
                                <td id="detailDeskripsi" style="white-space:pre-line;">-</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- script kecil: isi modal detail dari data-* tombol yang diklik -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('modalDetailAgenda');
        if (!modal) return;
        modal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget; // tombol Detail yang diklik
            if (!btn) return;
            document.getElementById('detailJudul').textContent = btn.getAttribute('data-judul') || '-';
            document.getElementById('detailTanggal').textContent = btn.getAttribute('data-tanggal') || '-';
            document.getElementById('detailWaktu').textContent = btn.getAttribute('data-waktu') || '-';
            document.getElementById('detailTempat').textContent = btn.getAttribute('data-tempat') || '-';
            document.getElementById('detailDeskripsi').textContent = btn.getAttribute('data-deskripsi') || '-';
        });
    });
    </script>

<?php endif; ?>

<?php require_once '../includes/user_footer.php'; ?>
