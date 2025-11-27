<?php
// manage_buku.php
require_once 'config.php';
session_start();

// --- Autentikasi Admin ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    header("location: login.php");
    exit;
}

$message = "";
$error = "";
$mode = 'list'; // Mode: list, add, edit

// --------------------------------------------------------
// LOGIKA 1: MENANGANI AKSI CRUD (POST)
// --------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        try {
            switch ($action) {
                case 'add_book':
                    // Tambah Buku Baru
                    $judul = trim($_POST['judul_buku']);
                    $pengarang = trim($_POST['nama_pengarang']);
                    $penerbit = trim($_POST['nama_penerbit']);
                    $tgl_terbit = trim($_POST['tgl_terbit']);
                    $stok = (int)$_POST['stok'];

                    $sql = "INSERT INTO Buku (judul_buku, nama_pengarang, nama_penerbit, tgl_terbit, stok) 
                            VALUES (?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$judul, $pengarang, $penerbit, $tgl_terbit, $stok]);
                    $message = "Buku baru berhasil ditambahkan.";
                    break;

                case 'delete_book':
                    // Hapus Buku
                    $id_buku = (int)$_POST['id_buku'];
                    // NOTE: Hapus Detail_Peminjaman dulu jika FK tidak CASCADE!
                    $sql_delete_detail = "DELETE FROM Detail_Peminjaman WHERE id_buku = ?";
                    $pdo->prepare($sql_delete_detail)->execute([$id_buku]);
                    
                    $sql = "DELETE FROM Buku WHERE id_buku = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$id_buku]);
                    $message = "Buku berhasil dihapus dari katalog.";
                    break;
                
                case 'update_details':
                    // Edit Detail Buku
                    $id_buku = (int)$_POST['id_buku'];
                    $judul = trim($_POST['judul_buku']);
                    $pengarang = trim($_POST['nama_pengarang']);
                    $penerbit = trim($_POST['nama_penerbit']);
                    $tgl_terbit = trim($_POST['tgl_terbit']);

                    $sql = "UPDATE Buku SET judul_buku=?, nama_pengarang=?, nama_penerbit=?, tgl_terbit=? WHERE id_buku=?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$judul, $pengarang, $penerbit, $tgl_terbit, $id_buku]);
                    $message = "Detail buku berhasil diperbarui.";
                    $mode = 'list'; // Kembali ke list setelah update
                    break;

                case 'update_stock':
                    // Tambah/Kurang Stok
                    $id_buku = (int)$_POST['id_buku'];
                    $stok_change = (int)$_POST['stok_change'];
                    $action_type = $_POST['action_type']; // add or subtract

                    if ($action_type == 'add') {
                         $sql = "UPDATE Buku SET stok = stok + ? WHERE id_buku = ?";
                    } else {
                         // Pastikan stok tidak menjadi negatif (walaupun DB akan handle jika UNSIGNED)
                         $sql = "UPDATE Buku SET stok = GREATEST(0, stok - ?) WHERE id_buku = ?";
                    }
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([abs($stok_change), $id_buku]); // Ambil nilai absolut
                    $message = "Stok buku berhasil diperbarui.";
                    break;
            }

        } catch (PDOException $e) {
            $error = "Gagal memproses aksi database: " . $e->getMessage();
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// --------------------------------------------------------
// LOGIKA 2: MENGAMBIL DATA UNTUK TAMPILAN
// --------------------------------------------------------

// Set mode tampilan (jika ada permintaan edit)
if (isset($_GET['mode']) && $_GET['mode'] === 'edit' && isset($_GET['id'])) {
    $mode = 'edit';
    $id_buku_edit = (int)$_GET['id'];
    $sql_edit = "SELECT * FROM Buku WHERE id_buku = ?";
    $stmt_edit = $pdo->prepare($sql_edit);
    $stmt_edit->execute([$id_buku_edit]);
    $book_to_edit = $stmt_edit->fetch();
    
    if (!$book_to_edit) {
        $error = "Buku tidak ditemukan.";
        $mode = 'list';
    }
} elseif (isset($_GET['mode']) && $_GET['mode'] === 'add') {
     $mode = 'add';
}


// Ambil semua data buku jika mode list
$book_list = [];
if ($mode === 'list') {
    try {
        $sql_list = "SELECT * FROM Buku ORDER BY judul_buku ASC";
        $stmt_list = $pdo->query($sql_list);
        $book_list = $stmt_list->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Gagal memuat daftar buku: " . $e->getMessage();
    }
}

// Menampilkan pesan dari session/post
if (isset($_SESSION['admin_message'])) {
    $message = $_SESSION['admin_message'];
    unset($_SESSION['admin_message']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Buku | Admin</title>
    <style>
        /* CSS Minimalis Modern */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');
        
        :root {--bg-light: #f9f9f9;--text-dark: #333333;--accent-color: #00bcd4; }
        body { font-family: 'Poppins', sans-serif; margin: 0; padding: 0; background-color: var(--bg-light); color: var(--text-dark); }
        header { background-color: #333333; color: white; padding: 20px 5%; display: flex; justify-content: space-between; align-items: center; }
        header h1 { font-size: 24px; font-weight: 600;}
        .navbar a { color: white; text-decoration: none; padding: 8px 15px; border-radius: 4px; margin-left: 10px; transition: background-color 0.2s; }
        .navbar a:hover { background-color: #555; }
        .navbar .active { background-color: var(--accent-color); }

        .container { padding: 30px 5%; }
        h2 { color: var(--text-dark); margin-top: 20px; margin-bottom: 25px; font-weight: 600; border-bottom: 2px solid var(--accent-color); padding-bottom: 8px;}
        
        table { width: 100%; border-collapse: collapse; background-color: white; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05); border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eeeeee; }
        th { background-color: #f0f0f5; color: #555; font-weight: 600; }
        
        .btn { padding: 8px 12px; border: none; border-radius: 4px; cursor: pointer; margin-right: 5px; color: white; font-weight: 500; transition: opacity 0.3s;}
        .btn-success { background-color: #28a745; }
        .btn-danger { background-color: #dc3545; }
        .btn-info { background-color: var(--accent-color); }
        .btn-warning { background-color: #ffc107; color: var(--text-dark); }
        .btn-xs { padding: 4px 8px; font-size: 12px; margin: 2px;}

        .card { background-color: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05); margin-bottom: 30px;}
        .form-group { margin-bottom: 15px;}
        .form-group label { display: block; font-weight: 500; margin-bottom: 5px;}
        .form-control { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;}
        
        .alert-success { padding: 15px; background-color: #d4edda; color: #155724; border-radius: 4px; margin-bottom: 20px; }
        .alert-error { padding: 15px; background-color: #f8d7da; color: #721c24; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>

    <header>
        <h1>Admin Panel</h1>
        <div class="navbar">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="manage_buku.php" class="active">Manajemen Buku</a>
            <a href="logout.php">Logout</a>
        </div>
    </header>

    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($mode === 'list'): ?>
            <!-- ============================================== -->
            <!-- MODE: LIST BUKU -->
            <!-- ============================================== -->
            <h2>Manajemen Katalog Buku (<?php echo count($book_list); ?> Buku)</h2>
            <div style="margin-bottom: 20px;">
                <a href="manage_buku.php?mode=add" class="btn btn-success"> + Tambah Buku Baru</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Judul Buku</th>
                        <th>Pengarang</th>
                        <th>Penerbit</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($book_list)): ?>
                        <tr><td colspan="6" style="text-align: center; color: #999;">Katalog buku masih kosong.</td></tr>
                    <?php else: ?>
                        <?php foreach ($book_list as $book): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($book['id_buku']); ?></td>
                                <td><?php echo htmlspecialchars($book['judul_buku']); ?></td>
                                <td><?php echo htmlspecialchars($book['nama_pengarang']); ?></td>
                                <td><?php echo htmlspecialchars($book['nama_penerbit']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($book['stok']); ?></strong>
                                </td>
                                <td>
                                    <a href="manage_buku.php?mode=edit&id=<?php echo $book['id_buku']; ?>" class="btn btn-info btn-xs">Edit Detail</a>
                                    
                                    <!-- Form untuk Update Stok -->
                                    <form method="POST" action="manage_buku.php" style="display:inline-block; margin-left: 10px;">
                                        <input type="hidden" name="id_buku" value="<?php echo $book['id_buku']; ?>">
                                        <input type="number" name="stok_change" value="1" min="1" style="width: 50px; padding: 5px;" required>
                                        <button type="submit" name="action" value="update_stock" class="btn btn-success btn-xs" style="background-color: #20b2aa;">+ Tambah</button>
                                        <button type="submit" name="action" value="update_stock" data-action-type="subtract" class="btn btn-danger btn-xs" style="background-color: #f08080;">- Kurang</button>
                                        <input type="hidden" name="action_type" value="add"> 
                                        
                                        <script>
                                            // Script untuk mengubah action_type saat tombol Kurang diklik
                                            document.querySelectorAll('.btn-danger.btn-xs').forEach(btn => {
                                                btn.addEventListener('click', function() {
                                                    const form = this.closest('form');
                                                    form.querySelector('input[name="action_type"]').value = 'subtract';
                                                });
                                            });
                                        </script>
                                    </form>

                                    <!-- Form untuk Hapus -->
                                    <form method="POST" action="manage_buku.php" style="display:inline-block; margin-left: 10px;">
                                        <input type="hidden" name="id_buku" value="<?php echo $book['id_buku']; ?>">
                                        <button type="submit" name="action" value="delete_book" class="btn btn-danger btn-xs" 
                                            onclick="return confirm('Yakin ingin menghapus buku ini? Semua detail peminjaman yang terhubung akan ikut terhapus!');">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php elseif ($mode === 'add' || $mode === 'edit'): ?>
            <!-- ============================================== -->
            <!-- MODE: TAMBAH / EDIT BUKU -->
            <!-- ============================================== -->
            <h2><?php echo ($mode === 'add' ? 'Tambah Buku Baru' : 'Edit Detail Buku #' . htmlspecialchars($book_to_edit['id_buku'])); ?></h2>
            <div class="card">
                <form method="POST" action="manage_buku.php">
                    <?php if ($mode === 'edit'): ?>
                        <input type="hidden" name="id_buku" value="<?php echo htmlspecialchars($book_to_edit['id_buku']); ?>">
                        <input type="hidden" name="action" value="update_details">
                    <?php else: ?>
                        <input type="hidden" name="action" value="add_book">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Judul Buku</label>
                        <input type="text" name="judul_buku" class="form-control" required 
                               value="<?php echo ($mode === 'edit' ? htmlspecialchars($book_to_edit['judul_buku']) : ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Nama Pengarang</label>
                        <input type="text" name="nama_pengarang" class="form-control" required 
                               value="<?php echo ($mode === 'edit' ? htmlspecialchars($book_to_edit['nama_pengarang']) : ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Nama Penerbit</label>
                        <input type="text" name="nama_penerbit" class="form-control" 
                               value="<?php echo ($mode === 'edit' ? htmlspecialchars($book_to_edit['nama_penerbit']) : ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Tanggal Terbit</label>
                        <input type="date" name="tgl_terbit" class="form-control" 
                               value="<?php echo ($mode === 'edit' ? htmlspecialchars($book_to_edit['tgl_terbit']) : date('Y-m-d')); ?>">
                    </div>
                    <?php if ($mode === 'add'): ?>
                    <div class="form-group">
                        <label>Stok Awal</label>
                        <input type="number" name="stok" class="form-control" value="1" min="0" required>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-info"><?php echo ($mode === 'add' ? 'Simpan Buku' : 'Perbarui Detail'); ?></button>
                    <a href="manage_buku.php" class="btn btn-danger">Batal</a>
                </form>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>