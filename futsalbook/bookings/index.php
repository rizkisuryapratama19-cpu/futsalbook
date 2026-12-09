
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Pemesanan Lapangan';
$base = '../';
$activeMenu = 'bookings';

$error = '';

// =====================================
// FUNGSI KONVERSI JAM KE DETIK
// =====================================

function timeToSeconds($time) {

    $parts = explode(':', $time);

    return ((int)$parts[0] * 3600) +
           ((int)$parts[1] * 60);
}

// =====================================
// TAMBAH PEMESANAN
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {

    verify_csrf();

    $customerId = (int)($_POST['customer_id'] ?? 0);
    $fieldId = (int)($_POST['field_id'] ?? 0);

    $playDate = trim($_POST['play_date'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '');

    $duration = filter_var(
        $_POST['duration_hours'] ?? null,
        FILTER_VALIDATE_INT
    );

    $notes = trim($_POST['notes'] ?? '');

    // VALIDASI DATA
    $dateObject = DateTime::createFromFormat('!Y-m-d', $playDate);

    if (
        $customerId <= 0 ||
        $fieldId <= 0 ||
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $playDate ||
        $playDate < date('Y-m-d') ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $startTime) ||
        $duration === false ||
        $duration === null ||
        $duration < 1 ||
        $duration > 5
    ) {

        $error = 'Mohon isi seluruh data pemesanan dengan benar.';

    } else {

        $startSeconds = timeToSeconds($startTime);

        $endSeconds = $startSeconds + ($duration * 3600);

        // PESANAN HARUS SELESAI PADA HARI YANG SAMA
        if ($endSeconds > 86400) {

            $error = 'Jam selesai tidak boleh melewati pukul 24.00.';

        } else {

            try {

                $pdo->beginTransaction();

                // CEK PELANGGAN
                $customerQuery = $pdo->prepare(
                    "SELECT id FROM customers
                     WHERE id = ?"
                );

                $customerQuery->execute([$customerId]);

                if (!$customerQuery->fetch()) {
                    throw new Exception('Pelanggan tidak ditemukan.');
                }

                // KUNCI DATA LAPANGAN UNTUK MENGHINDARI
                // PEMESANAN BERSAMAAN PADA LAPANGAN YANG SAMA
                $fieldQuery = $pdo->prepare(
                    "SELECT * FROM fields
                     WHERE id = ? AND active = 1
                     FOR UPDATE"
                );

                $fieldQuery->execute([$fieldId]);

                $field = $fieldQuery->fetch();

                if (!$field) {
                    throw new Exception(
                        'Lapangan tidak tersedia atau sudah nonaktif.'
                    );
                }

                // AMBIL PEMESANAN PADA TANGGAL DAN LAPANGAN YANG SAMA
                $existingQuery = $pdo->prepare(
                    "SELECT booking_code, start_time, duration_hours
                     FROM bookings
                     WHERE field_id = ?
                     AND play_date = ?
                     AND booking_status != 'Dibatalkan'
                     FOR UPDATE"
                );

                $existingQuery->execute([
                    $fieldId,
                    $playDate
                ]);

                $existingBookings = $existingQuery->fetchAll();

                // CEK BENTROK JADWAL
                foreach ($existingBookings as $existing) {

                    $existingStart = timeToSeconds(
                        $existing['start_time']
                    );

                    $existingEnd = $existingStart +
                        ((int)$existing['duration_hours'] * 3600);

                    if (
                        $startSeconds < $existingEnd &&
                        $endSeconds > $existingStart
                    ) {

                        throw new Exception(
                            'Jadwal bentrok dengan pesanan ' .
                            $existing['booking_code'] .
                            '. Silakan pilih jam lain.'
                        );

                    }
                }

                // HITUNG BIAYA SEWA
                $price = (float)$field['hourly_rate'];

                $total = $price * $duration;

                // KODE PEMESANAN
                $bookingCode = 'FB-' . date('ymd') . '-' .
                    strtoupper(bin2hex(random_bytes(3)));

                // SIMPAN PEMESANAN
                $insert = $pdo->prepare(
                    "INSERT INTO bookings
                    (
                        booking_code,
                        customer_id,
                        field_id,
                        play_date,
                        start_time,
                        duration_hours,
                        price_per_hour,
                        total,
                        notes,
                        booking_status,
                        payment_status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?,
                            'Menunggu', 'Belum Lunas')"
                );

                $insert->execute([
                    $bookingCode,
                    $customerId,
                    $fieldId,
                    $playDate,
                    $startTime . ':00',
                    $duration,
                    $price,
                    $total,
                    $notes
                ]);

                $pdo->commit();

                redirect('index.php?pesan=tambah');

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = $e->getMessage();
            }
        }
    }
}

// =====================================
// UBAH STATUS PEMESANAN
// =====================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['ubah_status'])
) {

    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);

    $status = $_POST['booking_status'] ?? '';

    $statusList = [
        'Menunggu',
        'Dikonfirmasi',
        'Selesai',
        'Dibatalkan'
    ];

    if (in_array($status, $statusList, true)) {

        $stmt = $pdo->prepare(
            "UPDATE bookings
             SET booking_status = ?
             WHERE id = ?"
        );

        $stmt->execute([
            $status,
            $id
        ]);

        redirect('index.php?pesan=status');
    }
}

// =====================================
// UBAH STATUS PEMBAYARAN
// =====================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['bayar'])
) {

    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);

    $paymentStatus = $_POST['payment_status'] ?? '';

    $paymentMethod = $_POST['payment_method'] ?? '';

    // CEK PESANAN
    $check = $pdo->prepare(
        "SELECT booking_status FROM bookings WHERE id = ?"
    );

    $check->execute([$id]);

    $booking = $check->fetch();

    if (!$booking || $booking['booking_status'] === 'Dibatalkan') {

        $error = 'Pembayaran tidak dapat diproses untuk pesanan yang dibatalkan.';

    } elseif ($paymentStatus === 'Lunas') {

        $methods = ['Tunai', 'Transfer', 'QRIS'];

        if (!in_array($paymentMethod, $methods, true)) {

            $error = 'Pilih metode pembayaran terlebih dahulu.';

        } else {

            $stmt = $pdo->prepare(
                "UPDATE bookings
                 SET payment_status = 'Lunas',
                     payment_method = ?
                 WHERE id = ?"
            );

            $stmt->execute([
                $paymentMethod,
                $id
            ]);

            redirect('index.php?pesan=bayar');
        }

    } elseif ($paymentStatus === 'Belum Lunas') {

        $stmt = $pdo->prepare(
            "UPDATE bookings
             SET payment_status = 'Belum Lunas',
                 payment_method = NULL
             WHERE id = ?"
        );

        $stmt->execute([$id]);

        redirect('index.php?pesan=bayar');
    }
}

// =====================================
// DATA PELANGGAN
// =====================================

$customers = $pdo->query(
    "SELECT * FROM customers
     ORDER BY name ASC"
)->fetchAll();

// =====================================
// DATA LAPANGAN AKTIF
// =====================================

$fields = $pdo->query(
    "SELECT * FROM fields
     WHERE active = 1
     ORDER BY name ASC"
)->fetchAll();

// =====================================
// PENCARIAN PEMESANAN
// =====================================

$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {

    $stmt = $pdo->prepare(
        "SELECT b.*,
                c.name AS customer_name,
                c.phone,
                f.name AS field_name
         FROM bookings b

         JOIN customers c
            ON c.id = b.customer_id

         JOIN fields f
            ON f.id = b.field_id

         WHERE b.booking_code LIKE ?
            OR c.name LIKE ?
            OR f.name LIKE ?

         ORDER BY b.id DESC"
    );

    $keyword = "%$cari%";

    $stmt->execute([
        $keyword,
        $keyword,
        $keyword
    ]);

} else {

    $stmt = $pdo->query(
        "SELECT b.*,
                c.name AS customer_name,
                c.phone,
                f.name AS field_name
         FROM bookings b

         JOIN customers c
            ON c.id = b.customer_id

         JOIN fields f
            ON f.id = b.field_id

         ORDER BY b.id DESC"
    );
}

$bookings = $stmt->fetchAll();

// =====================================
// TAMPILAN
// =====================================

require_once __DIR__ . '/../includes/header.php';

?>

<!-- NOTIFIKASI -->

<?php if (isset($_GET['pesan'])): ?>

    <div class="alert alert-success alert-dismissible fade show">

        <?php

        if ($_GET['pesan'] === 'tambah') {
            echo 'Pemesanan lapangan berhasil ditambahkan!';
        } elseif ($_GET['pesan'] === 'status') {
            echo 'Status pemesanan berhasil diperbarui!';
        } elseif ($_GET['pesan'] === 'bayar') {
            echo 'Status pembayaran berhasil diperbarui!';
        }

        ?>

        <button class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

<?php endif; ?>

<?php if ($error): ?>

    <div class="alert alert-danger">
        <?= e($error) ?>
    </div>

<?php endif; ?>


<!-- FORM PEMESANAN -->

<div class="card">

    <div class="card-header">

        <h5 class="mb-0">
            Tambah Pemesanan Lapangan
        </h5>

    </div>

    <div class="card-body">

        <?php if (!$customers): ?>

            <div class="alert alert-warning">
                Belum ada pelanggan.
                <a href="../customers/index.php">
                    Tambah pelanggan terlebih dahulu.
                </a>
            </div>

        <?php elseif (!$fields): ?>

            <div class="alert alert-warning">
                Belum ada lapangan aktif.
                <a href="../fields/index.php">
                    Aktifkan lapangan terlebih dahulu.
                </a>
            </div>

        <?php else: ?>

            <form method="POST" id="formBooking">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrf_token()) ?>"
                >

                <div class="row">

                    <!-- PELANGGAN -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Nama Pelanggan
                        </label>

                        <select
                            name="customer_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Pilih Pelanggan
                            </option>

                            <?php foreach ($customers as $c): ?>

                                <option value="<?= $c['id'] ?>">

                                    <?= e($c['name']) ?>
                                    -
                                    <?= e($c['phone']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- LAPANGAN -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Pilih Lapangan
                        </label>

                        <select
                            name="field_id"
                            id="field_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Pilih Lapangan
                            </option>

                            <?php foreach ($fields as $f): ?>

                                <option
                                    value="<?= $f['id'] ?>"
                                    data-price="<?= e($f['hourly_rate']) ?>"
                                >

                                    <?= e($f['name']) ?>
                                    -
                                    <?= e($f['surface']) ?>
                                    -
                                    <?= rupiah($f['hourly_rate']) ?>/jam

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- TANGGAL -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Tanggal Bermain
                        </label>

                        <input
                            type="date"
                            name="play_date"
                            class="form-control"
                            min="<?= date('Y-m-d') ?>"
                            required
                        >

                    </div>

                    <!-- JAM MULAI -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Jam Mulai
                        </label>

                        <input
                            type="time"
                            name="start_time"
                            id="start_time"
                            class="form-control"
                            required
                        >

                    </div>

                    <!-- DURASI -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Durasi Sewa
                        </label>

                        <select
                            name="duration_hours"
                            id="duration_hours"
                            class="form-select"
                            required
                        >

                            <option value="1">
                                1 Jam
                            </option>

                            <option value="2" selected>
                                2 Jam
                            </option>

                            <option value="3">
                                3 Jam
                            </option>

                            <option value="4">
                                4 Jam
                            </option>

                            <option value="5">
                                5 Jam
                            </option>

                        </select>

                    </div>

                    <!-- JAM SELESAI -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Jam Selesai
                        </label>

                        <input
                            type="text"
                            id="end_time"
                            class="form-control"
                            value="Otomatis"
                            readonly
                        >

                    </div>

                    <!-- CATATAN -->

                    <div class="col-12 mb-3">

                        <label class="form-label">
                            Catatan Pemesanan
                        </label>

                        <textarea
                            name="notes"
                            class="form-control"
                            rows="3"
                            placeholder="Masukkan catatan jika ada..."
                        ></textarea>

                    </div>

                </div>

                <!-- TOTAL HARGA -->

                <div class="stat-card mb-3">

                    <div class="stat-label">
                        Total Biaya Sewa
                    </div>

                    <div class="stat-value text-primary"
                         id="totalHarga">

                        Rp 0

                    </div>

                    <small class="text-secondary">
                        Tarif per jam dikalikan durasi sewa.
                    </small>

                </div>

                <button
                    type="submit"
                    name="simpan"
                    class="btn btn-primary"
                    onclick="return confirm('Simpan pemesanan lapangan ini?')"
                >
                    Simpan Pemesanan
                </button>

            </form>

        <?php endif; ?>

    </div>

</div>


<!-- DAFTAR PEMESANAN -->

<div class="card">

    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">

        <h5 class="mb-0">
            Daftar Pemesanan Lapangan
        </h5>

        <form method="GET" class="d-flex">

            <input
                type="text"
                name="cari"
                class="form-control form-control-sm me-2"
                placeholder="Cari pemesanan..."
                value="<?= e($cari) ?>"
            >

            <button class="btn btn-primary btn-sm">
                Cari
            </button>

        </form>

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
                        <th>Waktu</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Pembayaran</th>
                        <th>Nota</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($bookings): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($bookings as $row): ?>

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
                                    <?= e($row['customer_name']) ?>
                                </td>

                                <td>
                                    <?= e($row['field_name']) ?>
                                </td>

                                <td>
                                    <?= e(format_date_id($row['play_date'])) ?>
                                </td>

                                <td>
                                    <?= $start->format('H:i') ?>
                                    -
                                    <?= $end->format('H:i') ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= rupiah($row['total']) ?>
                                    </strong>
                                </td>

                                <!-- STATUS PEMESANAN -->

                                <td>

                                    <form method="POST"
                                          class="d-flex flex-column gap-1">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(csrf_token()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= $row['id'] ?>"
                                        >

                                        <select
                                            name="booking_status"
                                            class="form-select form-select-sm"
                                        >

                                            <?php

                                            $statusList = [
                                                'Menunggu',
                                                'Dikonfirmasi',
                                                'Selesai',
                                                'Dibatalkan'
                                            ];

                                            foreach ($statusList as $status):

                                            ?>

                                                <option
                                                    value="<?= e($status) ?>"
                                                    <?= $row['booking_status'] === $status ? 'selected' : '' ?>
                                                >
                                                    <?= e($status) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button
                                            type="submit"
                                            name="ubah_status"
                                            class="btn btn-success btn-sm"
                                        >
                                            Simpan
                                        </button>

                                    </form>

                                </td>

                                <!-- STATUS PEMBAYARAN -->

                                <td>

                                    <form method="POST"
                                          class="d-flex flex-column gap-1">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(csrf_token()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= $row['id'] ?>"
                                        >

                                        <select
                                            name="payment_status"
                                            class="form-select form-select-sm"
                                        >

                                            <option
                                                value="Belum Lunas"
                                                <?= $row['payment_status'] === 'Belum Lunas' ? 'selected' : '' ?>
                                            >
                                                Belum Lunas
                                            </option>

                                            <option
                                                value="Lunas"
                                                <?= $row['payment_status'] === 'Lunas' ? 'selected' : '' ?>
                                            >
                                                Lunas
                                            </option>

                                        </select>

                                        <select
                                            name="payment_method"
                                            class="form-select form-select-sm"
                                        >

                                            <option value="">
                                                Metode
                                            </option>

                                            <option value="Tunai"
                                                <?= $row['payment_method'] === 'Tunai' ? 'selected' : '' ?>>
                                                Tunai
                                            </option>

                                            <option value="Transfer"
                                                <?= $row['payment_method'] === 'Transfer' ? 'selected' : '' ?>>
                                                Transfer
                                            </option>

                                            <option value="QRIS"
                                                <?= $row['payment_method'] === 'QRIS' ? 'selected' : '' ?>>
                                                QRIS
                                            </option>

                                        </select>

                                        <button
                                            type="submit"
                                            name="bayar"
                                            class="btn btn-primary btn-sm"
                                        >
                                            Simpan
                                        </button>

                                    </form>

                                </td>

                                <!-- NOTA -->

                                <td>

                                    <a
                                        href="receipt.php?id=<?= $row['id'] ?>"
                                        target="_blank"
                                        class="btn btn-outline-primary btn-sm"
                                    >
                                        Cetak
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="10"
                                class="text-center text-secondary">

                                Belum ada pemesanan lapangan.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p class="text-secondary mb-0">
            Total pemesanan ditemukan: <?= count($bookings) ?>
        </p>

    </div>

</div>

<a href="../dashboard.php"
   class="btn btn-secondary mb-4">
    Kembali ke Dashboard
</a>


<!-- JAVASCRIPT HITUNG BIAYA -->

<script>

const fieldSelect = document.getElementById('field_id');
const durationSelect = document.getElementById('duration_hours');
const startTimeInput = document.getElementById('start_time');

const totalHarga = document.getElementById('totalHarga');
const endTimeInput = document.getElementById('end_time');

function formatRupiah(value) {

    return 'Rp ' + Number(value).toLocaleString('id-ID');

}

function hitungHarga() {

    if (!fieldSelect) {
        return;
    }

    const selected = fieldSelect.selectedOptions[0];

    const price = Number(selected?.dataset.price || 0);

    const duration = Number(durationSelect.value || 0);

    const total = price * duration;

    totalHarga.textContent = formatRupiah(total);

    // HITUNG JAM SELESAI
    if (startTimeInput.value) {

        const parts = startTimeInput.value.split(':');

        const hour = Number(parts[0]);
        const minute = Number(parts[1]);

        const endMinutes =
            hour * 60 +
            minute +
            duration * 60;

        if (endMinutes <= 1440) {

            const endHour = Math.floor(endMinutes / 60);
            const endMinute = endMinutes % 60;

            endTimeInput.value =
                String(endHour).padStart(2, '0') +
                ':' +
                String(endMinute).padStart(2, '0');

        } else {

            endTimeInput.value = 'Melewati pukul 24.00';

        }

    } else {

        endTimeInput.value = 'Pilih jam mulai';

    }

}

if (fieldSelect && durationSelect && startTimeInput) {

    fieldSelect.addEventListener('change', hitungHarga);

    durationSelect.addEventListener('change', hitungHarga);

    startTimeInput.addEventListener('input', hitungHarga);

}

</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
