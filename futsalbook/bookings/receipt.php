
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$id = (int)($_GET['id'] ?? 0);

// AMBIL DATA PEMESANAN
$stmt = $pdo->prepare(
    "SELECT b.*,
            c.name AS customer_name,
            c.phone,
            c.address,
            f.name AS field_name,
            f.surface
     FROM bookings b

     JOIN customers c
        ON c.id = b.customer_id

     JOIN fields f
        ON f.id = b.field_id

     WHERE b.id = ?"
);

$stmt->execute([$id]);

$booking = $stmt->fetch();

if (!$booking) {

    http_response_code(404);

    exit('Data pemesanan tidak ditemukan.');

}

// HITUNG JAM SELESAI
$start = new DateTime($booking['start_time']);

$end = clone $start;

$end->modify(
    '+' . (int)$booking['duration_hours'] . ' hours'
);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Nota FutsalBook</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f1f3f5;
            padding: 25px;
            color: #333;
        }

        .nota {
            max-width: 680px;
            margin: auto;
            background: white;
            padding: 35px;
            border: 1px solid #ddd;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }

        .header h2 {
            margin-bottom: 7px;
        }

        .header p {
            font-size: 13px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            width: 38%;
            background: #f5f6f7;
        }

        .total {
            text-align: right;
            font-size: 21px;
            font-weight: bold;
            margin-top: 20px;
        }

        .actions {
            max-width: 680px;
            margin: 0 auto 15px;
            text-align: right;
        }

        button {
            border: none;
            border-radius: 5px;
            padding: 10px 17px;
            background: #176fc1;
            color: white;
            cursor: pointer;
        }

        @media print {

            body {
                background: white;
                padding: 0;
            }

            .nota {
                border: none;
            }

            .actions {
                display: none;
            }

        }

    </style>

</head>

<body>

<div class="actions">

    <button onclick="window.print()">
        Cetak Nota
    </button>

    <button onclick="window.close()">
        Tutup
    </button>

</div>

<div class="nota">

    <div class="header">

        <h2>FutsalBook</h2>

        <p>
            Sistem Manajemen Penyewaan Lapangan Futsal
        </p>

    </div>

    <h3>BUKTI PEMESANAN LAPANGAN</h3>

    <p>

        <strong>Kode Pemesanan:</strong>
        <?= e($booking['booking_code']) ?>

        <br>

        <strong>Tanggal Transaksi:</strong>
        <?= e($booking['created_at']) ?>

    </p>

    <hr>

    <h4>Data Pelanggan</h4>

    <p>

        Nama: <?= e($booking['customer_name']) ?>

        <br>

        Telepon: <?= e($booking['phone']) ?>

        <br>

        Alamat: <?= e($booking['address']) ?>

    </p>

    <h4>Detail Penyewaan</h4>

    <table>

        <tr>

            <th>Nama Lapangan</th>

            <td>
                <?= e($booking['field_name']) ?>
            </td>

        </tr>

        <tr>

            <th>Jenis Permukaan</th>

            <td>
                <?= e($booking['surface']) ?>
            </td>

        </tr>

        <tr>

            <th>Tanggal Bermain</th>

            <td>
                <?= e(format_date_id($booking['play_date'])) ?>
            </td>

        </tr>

        <tr>

            <th>Jam Mulai</th>

            <td>
                <?= $start->format('H:i') ?>
            </td>

        </tr>

        <tr>

            <th>Jam Selesai</th>

            <td>
                <?= $end->format('H:i') ?>
            </td>

        </tr>

        <tr>

            <th>Durasi</th>

            <td>
                <?= e($booking['duration_hours']) ?> Jam
            </td>

        </tr>

        <tr>

            <th>Tarif per Jam</th>

            <td>
                <?= rupiah($booking['price_per_hour']) ?>
            </td>

        </tr>

        <tr>

            <th>Catatan</th>

            <td>
                <?= e($booking['notes'] ?: '-') ?>
            </td>

        </tr>

        <tr>

            <th>Status Pemesanan</th>

            <td>
                <?= e($booking['booking_status']) ?>
            </td>

        </tr>

        <tr>

            <th>Status Pembayaran</th>

            <td>
                <?= e($booking['payment_status']) ?>
            </td>

        </tr>

        <tr>

            <th>Metode Pembayaran</th>

            <td>
                <?= e($booking['payment_method'] ?: '-') ?>
            </td>

        </tr>

    </table>

    <div class="total">

        Total Sewa:

        <?= rupiah($booking['total']) ?>

    </div>

    <hr>

    <p style="text-align:center;">

        Terima kasih telah menggunakan layanan FutsalBook.

        <br>

        Selamat bermain dan tetap sportif!

    </p>

    <br>

    <p style="text-align:right;">

        Administrator FutsalBook

    </p>

</div>

</body>

</html>
