
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Laporan Pendapatan';
$base = '../';
$activeMenu = 'reports';

// =====================================
// VALIDASI TANGGAL
// =====================================

function validReportDate($date) {

    $d = DateTime::createFromFormat('!Y-m-d', $date);

    return $d && $d->format('Y-m-d') === $date;
}

$tanggalAwal = $_GET['awal'] ?? date('Y-m-01');
$tanggalAkhir = $_GET['akhir'] ?? date('Y-m-d');

$error = '';

if (
    !validReportDate($tanggalAwal) ||
    !validReportDate($tanggalAkhir)
) {

    $error = 'Format tanggal tidak valid.';

} elseif ($tanggalAwal > $tanggalAkhir) {

    $error = 'Tanggal awal tidak boleh melebihi tanggal akhir.';

}

// =====================================
// AMBIL DATA PEMESANAN
// =====================================

$data = [];

if ($error === '') {

    $stmt = $pdo->prepare(
        "SELECT
            b.*,
            c.name AS customer_name,
            c.phone,
            f.name AS field_name,
            f.surface

         FROM bookings b

         JOIN customers c
            ON c.id = b.customer_id

         JOIN fields f
            ON f.id = b.field_id

         WHERE b.play_date >= ?
           AND b.play_date <= ?

         ORDER BY b.play_date DESC, b.start_time DESC"
    );

    $stmt->execute([
        $tanggalAwal,
        $tanggalAkhir
    ]);

    $data = $stmt->fetchAll();
}

// =====================================
// HITUNG STATISTIK
// =====================================

$totalBookings = count($data);
$totalLunas = 0;
$totalBelumLunas = 0;
$totalDibatalkan = 0;
$totalJam = 0;
$totalOmzet = 0;
$totalPendapatan = 0;

foreach ($data as $row) {

    $isCancelled = $row['booking_status'] === 'Dibatalkan';

    if ($isCancelled) {

        $totalDibatalkan++;
        continue;

    }

    $totalJam += (int)$row['duration_hours'];

    $totalOmzet += (float)$row['total'];

    if ($row['payment_status'] === 'Lunas') {

        $totalLunas++;

        $totalPendapatan += (float)$row['total'];

    } else {

        $totalBelumLunas++;

    }
}

// =====================================
// PERSENTASE PEMBAYARAN
// =====================================

$jumlahAktif = $totalBookings - $totalDibatalkan;

$persentaseLunas = $jumlahAktif > 0
    ? round(($totalLunas / $jumlahAktif) * 100, 1)
    : 0;

// =====================================
// FORMAT TANGGAL
// =====================================

function tanggalLaporan($date) {

    return date('d-m-Y', strtotime($date));
}

require_once __DIR__ . '/../includes/header.php';

?>

<!-- NOTIFIKASI ERROR -->

<?php if ($error): ?>

    <div class="alert alert-danger">
        <?= e($error) ?>
    </div>

<?php else: ?>

    <!-- FILTER TANGGAL -->

    <div class="card no-print">

        <div class="card-header">

            <h5 class="mb-0">
                Filter Periode Laporan
            </h5>

        </div>

        <div class="card-body">

            <form method="GET">

                <div class="row align-items-end">

                    <div class="col-md-4 mb-3">

                        <label class="form-label">
                            Tanggal Awal Bermain
                        </label>

                        <input
                            type="date"
                            name="awal"
                            class="form-control"
                            value="<?= e($tanggalAwal) ?>"
                            required
                        >

                    </div>

                    <div class="col-md-4 mb-3">

                        <label class="form-label">
                            Tanggal Akhir Bermain
                        </label>

                        <input
                            type="date"
                            name="akhir"
                            class="form-control"
                            value="<?= e($tanggalAkhir) ?>"
                            required
                        >

                    </div>

                    <div class="col-md-4 mb-3">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Tampilkan Laporan
                        </button>

                        <a
                            href="index.php"
                            class="btn btn-secondary"
                        >
                            Reset
                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>


    <!-- PERIODE LAPORAN -->

    <div class="mb-3">

        <h5>Periode Laporan</h5>

        <p class="text-secondary">

            <?= tanggalLaporan($tanggalAwal) ?>

            sampai

            <?= tanggalLaporan($tanggalAkhir) ?>

        </p>

        <small class="text-secondary">
            Periode dihitung berdasarkan tanggal bermain.
        </small>

    </div>


    <!-- STATISTIK -->

    <div class="row g-3 mb-4">

        <div class="col-md-3">

            <div class="stat-card">

                <div class="stat-label">
                    Total Pemesanan
                </div>

                <div class="stat-value">
                    <?= $totalBookings ?>
                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card">

                <div class="stat-label">
                    Pemesanan Lunas
                </div>

                <div class="stat-value text-success">
                    <?= $totalLunas ?>
                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card">

                <div class="stat-label">
                    Belum Lunas
                </div>

                <div class="stat-value text-danger">
                    <?= $totalBelumLunas ?>
                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card">

                <div class="stat-label">
                    Dibatalkan
                </div>

                <div class="stat-value text-secondary">
                    <?= $totalDibatalkan ?>
                </div>

            </div>

        </div>

    </div>


    <!-- RINGKASAN KEUANGAN -->

    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="stat-card">

                <div class="stat-label">
                    Total Jam Sewa Aktif
                </div>

                <div class="stat-value">
                    <?= $totalJam ?> Jam
                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="stat-card">

                <div class="stat-label">
                    Total Omzet Pemesanan
                </div>

                <div class="stat-value text-primary">
                    <?= rupiah($totalOmzet) ?>
                </div>

                <small class="subtle">
                    Tidak termasuk pemesanan dibatalkan.
                </small>

            </div>

        </div>

        <div class="col-md-4">

            <div class="stat-card">

                <div class="stat-label">
                    Pendapatan Diterima
                </div>

                <div class="stat-value text-success">
                    <?= rupiah($totalPendapatan) ?>
                </div>

                <small class="subtle">
                    Hanya pembayaran yang sudah lunas.
                </small>

            </div>

        </div>

    </div>


    <!-- PERSENTASE PEMBAYARAN -->

    <div class="card mb-4">

        <div class="card-body">

            <div class="d-flex justify-content-between mb-2">

                <strong>
                    Persentase Pemesanan Lunas
                </strong>

                <strong class="text-success">
                    <?= $persentaseLunas ?>%
                </strong>

            </div>

            <div class="progress" style="height: 12px;">

                <div
                    class="progress-bar bg-success"
                    role="progressbar"
                    style="width: <?= $persentaseLunas ?>%"
                ></div>

            </div>

        </div>

    </div>


    <!-- TABEL RIWAYAT -->

    <div class="card">

        <div class="card-header d-flex justify-content-between align-items-center">

            <h5 class="mb-0">
                Riwayat Pemesanan Lapangan
            </h5>

            <button
                onclick="window.print()"
                class="btn btn-primary btn-sm no-print"
            >
                Cetak Laporan
            </button>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

                        <tr>

                            <th>No</th>
                            <th>Kode Pemesanan</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Lapangan</th>
                            <th>Waktu</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Pembayaran</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($data): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($data as $row): ?>

                                <?php

                                $start = new DateTime($row['start_time']);

                                $end = clone $start;

                                $end->modify(
                                    '+' . (int)$row['duration_hours'] . ' hours'
                                );

                                ?>

                                <tr>

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= e($row['booking_code']) ?>
                                    </td>

                                    <td>
                                        <?= tanggalLaporan($row['play_date']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['customer_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['field_name']) ?>
                                    </td>

                                    <td>

                                        <?= $start->format('H:i') ?>

                                        -

                                        <?= $end->format('H:i') ?>

                                    </td>

                                    <td>
                                        <?= rupiah($row['total']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['booking_status']) ?>
                                    </td>

                                    <td>

                                        <?php if ($row['payment_status'] === 'Lunas'): ?>

                                            <span class="badge bg-success">
                                                Lunas
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger">
                                                Belum Lunas
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="9"
                                    class="text-center text-secondary">

                                    Tidak ada pemesanan pada periode ini.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="text-end mt-4">

                <p class="text-secondary mb-1">
                    Total omzet pemesanan aktif
                </p>

                <h5 class="text-primary">
                    <?= rupiah($totalOmzet) ?>
                </h5>

                <p class="text-secondary mb-1">
                    Total pendapatan diterima
                </p>

                <h4 class="text-success fw-bold">
                    <?= rupiah($totalPendapatan) ?>
                </h4>

            </div>

        </div>

    </div>

<?php endif; ?>


<a
    href="../dashboard.php"
    class="btn btn-secondary mb-4 no-print"
>
    Kembali ke Dashboard
</a>


<style>

@media print {

    .sidebar,
    .topbar,
    .no-print {
        display: none !important;
    }

    .main-area {
        width: 100%;
    }

    .page-content {
        padding: 0;
    }

    body {
        background: white;
    }

    .card,
    .stat-card {
        box-shadow: none;
        border: 1px solid #ddd;
    }

}

</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
