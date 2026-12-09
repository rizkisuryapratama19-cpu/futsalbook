
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Data Pelanggan';
$base = '../';
$activeMenu = 'customers';

$error = '';

// =====================================
// TAMBAH DAN EDIT PELANGGAN
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {

    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $nama = trim($_POST['name'] ?? '');
    $telepon = trim($_POST['phone'] ?? '');
    $alamat = trim($_POST['address'] ?? '');

    if ($nama === '') {

        $error = 'Nama pelanggan wajib diisi.';

    } else {

        try {

            if ($id > 0) {

                $stmt = $pdo->prepare(
                    "UPDATE customers
                     SET name = ?, phone = ?, address = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    $nama,
                    $telepon,
                    $alamat,
                    $id
                ]);

                redirect('index.php?pesan=edit');

            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO customers
                    (name, phone, address)
                    VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $nama,
                    $telepon,
                    $alamat
                ]);

                redirect('index.php?pesan=tambah');
            }

        } catch (PDOException $e) {

            $error = 'Gagal menyimpan data pelanggan.';
        }
    }
}

// =====================================
// HAPUS PELANGGAN
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {

    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);

    try {

        $stmt = $pdo->prepare(
            "DELETE FROM customers WHERE id = ?"
        );

        $stmt->execute([$id]);

        redirect('index.php?pesan=hapus');

    } catch (PDOException $e) {

        $error = 'Pelanggan tidak dapat dihapus karena sudah memiliki riwayat pemesanan.';
    }
}

// =====================================
// DATA UNTUK EDIT
// =====================================

$edit = null;

if (isset($_GET['edit'])) {

    $stmt = $pdo->prepare(
        "SELECT * FROM customers WHERE id = ?"
    );

    $stmt->execute([(int)$_GET['edit']]);

    $edit = $stmt->fetch();
}

// =====================================
// PENCARIAN PELANGGAN
// =====================================

$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {

    $stmt = $pdo->prepare(
        "SELECT * FROM customers
         WHERE name LIKE ?
         OR phone LIKE ?
         OR address LIKE ?
         ORDER BY id DESC"
    );

    $keyword = "%$cari%";

    $stmt->execute([
        $keyword,
        $keyword,
        $keyword
    ]);

} else {

    $stmt = $pdo->query(
        "SELECT * FROM customers
         ORDER BY id DESC"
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
            echo 'Data pelanggan berhasil ditambahkan!';
        } elseif ($_GET['pesan'] === 'edit') {
            echo 'Data pelanggan berhasil diperbarui!';
        } elseif ($_GET['pesan'] === 'hapus') {
            echo 'Data pelanggan berhasil dihapus!';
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


<!-- FORM PELANGGAN -->

<div class="card">

    <div class="card-header">

        <h5 class="mb-0">

            <?= $edit ? 'Edit Data Pelanggan' : 'Tambah Pelanggan Baru' ?>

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

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Nama Pelanggan
                    </label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        placeholder="Masukkan nama pelanggan"
                        value="<?= e($edit['name'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Nomor Telepon
                    </label>

                    <input
                        type="text"
                        name="phone"
                        class="form-control"
                        placeholder="08xxxxxxxxxx"
                        value="<?= e($edit['phone'] ?? '') ?>"
                    >

                </div>

                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Alamat
                    </label>

                    <input
                        type="text"
                        name="address"
                        class="form-control"
                        placeholder="Masukkan alamat"
                        value="<?= e($edit['address'] ?? '') ?>"
                    >

                </div>

            </div>

            <button
                type="submit"
                name="simpan"
                class="btn btn-primary"
            >

                <?= $edit ? 'Simpan Perubahan' : 'Tambah Pelanggan' ?>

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


<!-- TABEL DATA PELANGGAN -->

<div class="card">

    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">

        <h5 class="mb-0">
            Daftar Pelanggan
        </h5>

        <form method="GET" class="d-flex">

            <input
                type="text"
                name="cari"
                class="form-control form-control-sm me-2"
                placeholder="Cari pelanggan..."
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
                        <th>Nama Pelanggan</th>
                        <th>Nomor Telepon</th>
                        <th>Alamat</th>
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
                                    <?= e($row['phone']) ?>
                                </td>

                                <td>
                                    <?= e($row['address']) ?>
                                </td>

                                <td>

                                    <a
                                        href="index.php?edit=<?= $row['id'] ?>"
                                        class="btn btn-warning btn-sm"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Yakin ingin menghapus pelanggan ini?')"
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

                            <td colspan="5"
                                class="text-center text-secondary">

                                Belum ada data pelanggan.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p class="text-secondary mb-0">
            Total pelanggan ditemukan: <?= count($data) ?>
        </p>

    </div>

</div>

<a href="../dashboard.php"
   class="btn btn-secondary">
    Kembali ke Dashboard
</a>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
