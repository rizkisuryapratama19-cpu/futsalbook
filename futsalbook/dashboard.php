
<?php

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Dashboard';
$base = '';
$activeMenu = 'dashboard';

$error = '';

try {

    // TOTAL PELANGGAN
    $totalCustomers = $pdo->query(
        "SELECT COUNT(*) FROM customers"
    )->fetchColumn();

    // LAPANGAN AKTIF
    $totalFields = $pdo->query(
        "SELECT COUNT(*) FROM fields WHERE active = 1"
    )->fetchColumn();

    // TOTAL PEMESANAN
    $totalBookings = $pdo->query(
        "SELECT COUNT(*) FROM bookings"
    )->fetchColumn();

    // BELUM LUNAS
    $pending = $pdo->query(
        "SELECT COUNT(*) FROM bookings
         WHERE payment_status = 'Belum Lunas'
         AND booking_status != 'Dibatalkan'"
    )->fetchColumn();

    // PENDAPATAN BULAN INI
    $revenue = $pdo->query(
        "SELECT COALESCE(SUM(total), 0)
         FROM bookings
         WHERE payment_status = 'Lunas'
         AND booking_status != 'Dibatalkan'
         AND MONTH(created_at) = MONTH(CURDATE())
         AND YEAR(created_at) = YEAR(CURDATE())"
    )->fetchColumn();

    // PEMESANAN BULAN INI
    $monthBookings = $pdo->query(
        "SELECT COUNT(*) FROM bookings
         WHERE MONTH(created_at) = MONTH(CURDATE())
         AND YEAR(created_at) = YEAR(CURDATE())"
    )->fetchColumn();

    // PEMESANAN TERBARU
    $recent = $pdo->query(
        "SELECT b.*,
                c.name AS customer_name,
                f.name AS field_name
         FROM bookings b
         JOIN customers c ON c.id = b.customer_id
         JOIN fields f ON f.id = b.field_id
         ORDER BY b.id DESC
         LIMIT 5"
    )->fetchAll();

    // GRAFIK PENDAPATAN
    $daily = $pdo->query(
        "SELECT DAY(play_date) AS hari,
                SUM(total) AS total
         FROM bookings
         WHERE payment_status = 'Lunas'
         AND booking_status != 'Dibatalkan'
         AND MONTH(play_date) = MONTH(CURDATE())
         AND YEAR(play_date) = YEAR(CURDATE())
         GROUP BY DAY(play_date)"
    )->fetchAll();

    $dailyMap = [];

    foreach ($daily as $row) {
        $dailyMap[(int)$row['hari']] = (float)$row['total'];
    }

    $labels = [];
    $values = [];

    for ($i = 1; $i <= (int)date('d'); $i++) {
        $labels[] = 'Tanggal ' . $i;
        $values[] = $dailyMap[$i] ?? 0;
    }

    // GRAFIK STATUS
    $statusNames = [
        'Menunggu',
        'Dikonfirmasi',
        'Selesai',
        'Dibatalkan'
    ];

    $statusValues = [];

    foreach ($statusNames as $status) {

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM bookings
             WHERE booking_status = ?"
        );

        $stmt->execute([$status]);

        $statusValues[] = (int)$stmt->fetchColumn();
    }

} catch (PDOException $e) {

    $error = $e->getMessage();

}

require_once __DIR__ . '/includes/header.php';

?>

<?php if ($error): ?>

    <div class="alert alert-danger">

        <h5>Terjadi Kesalahan Database</h5>

        <p><?= htmlspecialchars($error) ?></p>

        <p class="mb-0">
            Periksa database.sql dan pastikan semua tabel
            sudah tersedia di database futsalbook.
        </p>

    </div>

<?php else: ?>

    <!-- STATISTIK -->

    <div class="row g-3 mb-4">

        <?php

        $stats = [
            ['Total Pelanggan', $totalCustomers],
            ['Lapangan Aktif', $totalFields],
            ['Total Pemesanan', $totalBookings],
            ['Belum Lunas', $pending]
        ];

        foreach ($stats as $stat):

        ?>

            <div class="col-sm-6 col-xl-3">

                <div class="stat-card">

                    <div class="stat-label">
                        <?= e($stat[0]) ?>
                    </div>

                    <div class="stat-value">
                        <?= number_format($stat[1], 0, ',', '.') ?>
                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- PENDAPATAN -->

    <div class="row g-3 mb-4">

        <div class="col-md-6">

            <div class="stat-card">

                <div class="stat-label">
                    Pendapatan Bulan Ini
                </div>

                <div class="stat-value text-success">
                    <?= rupiah($revenue) ?>
                </div>

            </div>

        </div>

        <div class="col-md-6">

            <div class="stat-card">

                <div class="stat-label">
                    Pemesanan Bulan Ini
                </div>

                <div class="stat-value text-primary">
                    <?= $monthBookings ?>
                </div>

            </div>

        </div>

    </div>

    <!-- GRAFIK -->

    <div class="row g-3 mb-4">

        <div class="col-lg-8">

            <div class="chart-card">

                <h5>Grafik Pendapatan Bulanan</h5>

                <p class="subtle small">
                    Pendapatan berdasarkan pemesanan lunas.
                </p>

                <div class="chart-box">
                    <canvas id="revenueChart"></canvas>
                </div>

            </div>

        </div>

        <div class="col-lg-4">

            <div class="chart-card">

                <h5>Status Pemesanan</h5>

                <p class="subtle small">
                    Jumlah pemesanan berdasarkan status.
                </p>

                <div class="chart-box">
                    <canvas id="statusChart"></canvas>
                </div>

            </div>

        </div>

    </div>

    <!-- PEMESANAN TERBARU -->

    <div class="card">

        <div class="card-header d-flex justify-content-between align-items-center">

            <h5 class="mb-0">
                Pemesanan Terbaru
            </h5>

            <a href="bookings/index.php"
               class="btn btn-primary btn-sm">
                Lihat Semua
            </a>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Pelanggan</th>
                            <th>Lapangan</th>
                            <th>Tanggal</th>
                            <th>Jam</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($recent): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($recent as $row): ?>

                                <tr>

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= e($row['booking_code']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['customer_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['field_name']) ?>
                                    </td>

                                    <td>
                                        <?= e(format_date_id($row['play_date'])) ?>
                                    </td>

                                    <td>
                                        <?= e(substr($row['start_time'], 0, 5)) ?>
                                        (<?= e($row['duration_hours']) ?> jam)
                                    </td>

                                    <td>
                                        <?= rupiah($row['total']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['booking_status']) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="8"
                                    class="text-center subtle">

                                    Belum ada pemesanan lapangan.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- JAVASCRIPT GRAFIK -->

    <script>

    const labels = <?= json_encode($labels) ?>;
    const values = <?= json_encode($values) ?>;

    const statusNames = <?= json_encode($statusNames) ?>;
    const statusValues = <?= json_encode($statusValues) ?>;

    new Chart(
        document.getElementById('revenueChart'),
        {
            type: 'bar',

            data: {
                labels: labels,

                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: values,
                    borderWidth: 1
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                scales: {
                    y: {
                        beginAtZero: true,

                        ticks: {
                            callback: function(value) {
                                return 'Rp ' +
                                Number(value).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        }
    );

    new Chart(
        document.getElementById('statusChart'),
        {
            type: 'doughnut',

            data: {
                labels: statusNames,

                datasets: [{
                    data: statusValues
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        }
    );

    </script>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
