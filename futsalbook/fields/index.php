
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Data Lapangan';
$base = '../';
$activeMenu = 'fields';

$error = '';

// =====================================
// TAMBAH DAN EDIT LAPANGAN
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {

    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $nama = trim($_POST['name'] ?? '');
    $surface = trim($_POST['surface'] ?? '');
    $harga = filter_var(
        $_POST['hourly_rate'] ?? null,
        FILTER_VALIDATE_FLOAT
    );

    $surfaceList = [
        'Vinyl',
        'Rumput Sintetis',
        'Interlock',
        'Parquette'
    ];

    if (
        $nama === '' ||
        !in_array($surface, $surfaceList, true) ||
        $harga === false ||
        $harga === null ||
        $harga < 0
    ) {

        $error = 'Lengkapi data lapangan dengan benar.';

    } else {

        try {

            if ($id > 0) {

                $stmt = $pdo->prepare(
                    "UPDATE fields
                     SET name = ?,
                         surface = ?,
                         hourly_rate = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    $nama,
                    $surface,
                    $harga,
                    $id
                ]);

                redirect('index.php?pesan=edit');

            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO fields
                    (name, surface, hourly_rate, active)
                    VALUES (?, ?, ?, 1)"
                );

                $stmt->execute([
                    $nama,
                    $surface,
                    $harga
                ]);

                redirect('index.php?pesan=tambah');
            }

        } catch (PDOException $e) {

            $error = 'Gagal menyimpan data lapangan.';
        }
    }
}

// =====================================
// AKTIFKAN / NONAKTIFKAN LAPANGAN
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle'])) {

    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);

    $stmt = $pdo->prepare(
        "UPDATE fields
         SET active = IF(active = 1, 0, 1)
         WHERE id = ?"
    );

    $stmt->execute([$id]);

    redirect('index.php?pesan=status');
}

// =====================================
// HAPUS LAPANGAN
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {

    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);

    try {

        $stmt = $pdo->prepare(
            "DELETE FROM fields WHERE id = ?"
        );

        $stmt->execute([$id]);

        redirect('index.php?pesan=hapus');

    } catch (PDOException $e) {

        $error = 'Lapangan tidak dapat dihapus karena sudah digunakan dalam riwayat pemesanan. Nonaktifkan lapangan tersebut sebagai gantinya.';
    }
}

// =====================================
// DATA UNTUK EDIT
// =====================================

$edit = null;

if (isset($_GET['edit'])) {

    $stmt = $pdo->prepare(
        "SELECT * FROM fields WHERE id = ?"
    );

    $stmt->execute([(int)$_GET['edit']]);

    $edit = $stmt->fetch();
}

// =====================================
// PENCARIAN LAPANGAN
// =====================================

$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {

    $stmt = $pdo->prepare(
        "SELECT * FROM fields
         WHERE name LIKE ?
         OR surface LIKE ?
         ORDER BY id DESC"
    );

    $keyword = "%$cari%";

    $stmt->execute([
        $keyword,
        $keyword
    ]);

} else {

    $stmt = $pdo->query(
        "SELECT * FROM fields ORDER BY id DESC"
    );
}

$data = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';

?>

<!-- NOTIFIKASI -->

<?php if (isset($_GET['pesan'])): ?>

    <div class="alert alert-success alert-dismissible fade show">

        <?php

        if ($_GET['pesan'] === 'tambah') {
            echo 'Data lapangan berhasil ditambahkan!';
        } elseif ($_GET['pesan'] === 'edit') {
            echo 'Data lapangan berhasil diperbarui!';
        } elseif ($_GET['pesan'] === 'hapus') {
            echo 'Data lapangan berhasil dihapus!';
        } elseif ($_GET['pesan'] === 'status') {
            echo 'Status lapangan berhasil diperbarui!';
        }

        ?>

        <button
            class="btn-close"
            data-bs-dismiss="alert">
        </button>

    </div>

<?php endif; ?>

<?php if ($error): ?>

    <div class="alert alert-danger">
        <?= e($error) ?>
    </div>

<?php endif; ?>


<!-- FORM LAPANGAN -->

<div class="card">

    <div class="card-header">

        <h5 class="mb-0">

            <?= $edit ? 'Edit Data Lapangan' : 'Tambah Lapangan Baru' ?>

        </h5>

    </div>

    <div class="card-body">

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= e($edit['id'] ?? '') ?>"
            >

            <div class="row">

                <!-- NAMA LAPANGAN -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Nama Lapangan
                    </label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        placeholder="Contoh: Lapangan A"
                        value="<?= e($edit['name'] ?? '') ?>"
                        required
                    >

                </div>

                <!-- JENIS PERMUKAAN -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Jenis Permukaan
                    </label>

                    <select
                        name="surface"
                        class="form-select"
                        required
                    >

                        <option value="">
                            Pilih Permukaan
                        </option>

                        <?php

                        $surfaceList = [
                            'Vinyl',
                            'Rumput Sintetis',
                            'Interlock',
                            'Parquette'
                        ];

                        foreach ($surfaceList as $surface):

                        ?>

                            <option
                                value="<?= e($surface) ?>"
                                <?= ($edit['surface'] ?? '') === $surface ? 'selected' : '' ?>
                            >

                                <?= e($surface) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- HARGA -->

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Harga Sewa per Jam (Rp)
                    </label>

                    <input
                        type="number"
                        name="hourly_rate"
                        class="form-control"
                        placeholder="Contoh: 100000"
                        min="0"
                        step="0.01"
                        value="<?= e($edit['hourly_rate'] ?? '') ?>"
                        required
                    >

                </div>

            </div>

            <button
                type="submit"
                name="simpan"
                class="btn btn-primary"
            >

                <?= $edit ? 'Simpan Perubahan' : 'Tambah Lapangan' ?>

            </button>

            <?php if ($edit): ?>

                <a href="index.php"
                   class="btn btn-secondary">
                    Batal
                </a>

            <?php endif; ?>

        </form>

    </div>

</div>


<!-- TABEL LAPANGAN -->

<div class="card">

    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">

        <h5 class="mb-0">
            Daftar Lapangan
        </h5>

        <form method="GET" class="d-flex">

            <input
                type="text"
                name="cari"
                class="form-control form-control-sm me-2"
                placeholder="Cari lapangan..."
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
                        <th>Nama Lapangan</th>
                        <th>Jenis Permukaan</th>
                        <th>Harga per Jam</th>
                        <th>Status</th>
                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if ($data): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($data as $row): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <?= e($row['name']) ?>
                                </td>

                                <td>
                                    <?= e($row['surface']) ?>
                                </td>

                                <td>
                                    <?= rupiah($row['hourly_rate']) ?>
                                </td>

                                <td>

                                    <?php if ($row['active'] == 1): ?>

                                        <span class="badge bg-success">
                                            Aktif
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-secondary">
                                            Nonaktif
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <a
                                        href="index.php?edit=<?= $row['id'] ?>"
                                        class="btn btn-warning btn-sm"
                                    >
                                        Edit
                                    </a>

                                    <form method="POST" class="d-inline">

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

                                        <button
                                            type="submit"
                                            name="toggle"
                                            class="btn btn-info btn-sm"
                                        >

                                            <?= $row['active'] ? 'Nonaktifkan' : 'Aktifkan' ?>

                                        </button>

                                    </form>

                                    <form
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Yakin ingin menghapus lapangan ini?')"
                                    >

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

                                        <button
                                            type="submit"
                                            name="hapus"
                                            class="btn btn-danger btn-sm"
                                        >
                                            Hapus
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6"
                                class="text-center text-secondary">

                                Belum ada data lapangan.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p class="text-secondary mb-0">
            Total lapangan ditemukan: <?= count($data) ?>
        </p>

    </div>

</div>

<a href="../dashboard.php"
   class="btn btn-secondary">
    Kembali ke Dashboard
</a>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
