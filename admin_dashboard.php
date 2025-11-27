<?php
// admin_dashboard.php
// admin_dashboard.php
require_once 'config.php';
session_start();

// --- PENTING: Autentikasi Admin ---
// Cek apakah sudah login DAN role-nya adalah admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin") {
    // Jika belum login atau bukan admin, arahkan ke halaman login
    header("location: login.php");
    exit;
}

// ID Admin yang sedang login diambil dari session
$id_admin_session = $_SESSION['id_admin'];

$message = "";
$error = "";

// --------------------------------------------------------
// LOGIKA 1: MENANGANI AKSI ADMIN (POST)
// --------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action']) && isset($_POST['kode_pinjam'])) {
        $kode_pinjam = (int)$_POST['kode_pinjam'];
        $action = $_POST['action'];
        
        $pdo->beginTransaction();

        try {
            switch ($action) {
                case 'approve':
                    // Update status dan catat admin yang menyetujui, serta tanggal ambil
                    $sql_update = "UPDATE Peminjaman SET status_pinjam = 'Disetujui', id_admin = :id_admin, tgl_ambil = CURDATE() WHERE kode_pinjam = :kode_pinjam AND status_pinjam = 'Diproses'";
                    $message = "Pesanan berhasil disetujui. Siap diambil.";
                    // Catatan: Logika pengurangan stok buku sudah dilakukan saat checkout oleh peminjam.
                    break;
                    
                case 'reject':
                    // Update status dan catat admin yang menolak
                    $sql_update = "UPDATE Peminjaman SET status_pinjam = 'Ditolak', id_admin = :id_admin WHERE kode_pinjam = :kode_pinjam AND status_pinjam = 'Diproses'";
                    $message = "Pesanan berhasil ditolak.";
                    // Catatan: Dalam sistem nyata, stok buku HARUS dikembalikan di sini.
                    break;
                    
                case 'confirm_return':
                    // Update status dan catat tanggal kembali
                    $sql_update = "UPDATE Peminjaman SET status_pinjam = 'Selesai', tgl_kembali = CURDATE() WHERE kode_pinjam = :kode_pinjam AND status_pinjam = 'Disetujui'";
                    $message = "Pengembalian berhasil dikonfirmasi. Status: Selesai.";
                    // Catatan: Dalam sistem nyata, stok buku HARUS dikembalikan di sini.
                    break;
                    
                default:
                    throw new Exception("Aksi tidak valid.");
            }
            
            $stmt = $pdo->prepare($sql_update);
            $stmt->bindParam(':kode_pinjam', $kode_pinjam, PDO::PARAM_INT);
            
            // Binding id_admin hanya untuk aksi approve dan reject
            if ($action == 'approve' || $action == 'reject') {
                $stmt->bindParam(':id_admin', $id_admin_session, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            
            // Commit dan Redirect
            $pdo->commit();
            $_SESSION['admin_message'] = $message;
            header("location: admin_dashboard.php");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Gagal memproses aksi: " . $e->getMessage();
        }
    }
}

// --------------------------------------------------------
// LOGIKA 2: MENGAMBIL DATA UNTUK DASHBOARD
// --------------------------------------------------------
$order_queue = []; 
$active_loans = []; 

try {
    // A. Query untuk Pesanan Baru (Status DIPROSES)
    $sql_queue = "SELECT P.kode_pinjam, Pj.nama_peminjam, P.tgl_pesan, COUNT(D.id_buku) AS jml_buku
                  FROM Peminjaman P
                  JOIN Peminjam Pj ON P.id_peminjam = Pj.id_peminjam
                  JOIN Detail_Peminjaman D ON P.kode_pinjam = D.kode_pinjam
                  WHERE P.status_pinjam = 'Diproses'
                  GROUP BY P.kode_pinjam
                  ORDER BY P.tgl_pesan ASC";
    $stmt_queue = $pdo->query($sql_queue);
    $order_queue = $stmt_queue->fetchAll(PDO::FETCH_ASSOC);

    // B. Query untuk Peminjaman Aktif (Status DISETUJUI)
    $sql_loans = "SELECT P.kode_pinjam, Pj.nama_peminjam, P.tgl_wajibkembali
                  FROM Peminjaman P
                  JOIN Peminjam Pj ON P.id_peminjam = Pj.id_peminjam
                  WHERE P.status_pinjam = 'Disetujui'
                  ORDER BY P.tgl_wajibkembali ASC";
    $stmt_loans = $pdo->query($sql_loans);
    $active_loans = $stmt_loans->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Gagal memuat data dashboard: " . $e->getMessage();
}

// Menampilkan pesan sukses dari session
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
    <title>Admin Dashboard</title>
    <style>
       /* CSS Minimalis Modern */
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');

:root {--bg-light: #f9f9f9;--text-dark: #333333;--accent-color: #00bcd4; }
body { font-family: 'Poppins', sans-serif; margin: 0; padding: 0; background-color: var(--bg-light); color: var(--text-dark); }
header { 
    background-color: #333333; 
    color: white; 
    padding: 20px 5%; 
    display: flex; 
    justify-content: space-between; 
    align-items: center; 
}
header h1 { font-size: 24px; font-weight: 600;}

/* --- Styling Navbar Baru --- */
.navbar a { 
    color: white; 
    text-decoration: none; 
    padding: 8px 15px; 
    border-radius: 4px; 
    margin-left: 10px; 
    transition: background-color 0.2s; 
}
.navbar a:hover { 
    background-color: #555; 
}
.navbar .active { 
    background-color: var(--accent-color); /* Menonjolkan halaman aktif */
}
/* ------------------------- */

.container { padding: 30px 5%; }
h2 { color: var(--text-dark); margin-top: 40px; margin-bottom: 25px; font-weight: 600; border-bottom: 2px solid var(--accent-color); padding-bottom: 8px;}
h2:first-of-type { margin-top: 0; }


table { width: 100%; border-collapse: collapse; background-color: white; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05); border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eeeeee; }
th { background-color: #f0f0f5; color: #555; font-weight: 600; }
tr:hover { background-color: #fafafa; }


.btn { padding: 8px 12px; border: none; border-radius: 4px; cursor: pointer; margin-right: 5px; color: white; font-weight: 500; transition: opacity 0.3s;}
.btn-success { background-color: #28a745; }
.btn-danger { background-color: #dc3545; }
.btn-info { background-color: var(--accent-color); }
.btn-warning { background-color: #ffc107; color: var(--text-dark); }
.btn:hover { opacity: 0.8; }


.alert-success { padding: 15px; background-color: #d4edda; color: #155724; border-radius: 4px; margin-bottom: 20px; }
.alert-error { padding: 15px; background-color: #f8d7da; color: #721c24; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>

    <header>
    <h1>Admin Panel</h1>
    <div class="navbar">
        <a href="admin_dashboard.php" class="active">Dashboard</a>
        <a href="manage_buku.php">Manajemen Buku</a>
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
        
        
        <h2>Persetujuan Pesanan Baru (<?php echo count($order_queue); ?>)</h2>
        
        <?php if (empty($order_queue)): ?>
            <p style="color:#999;">Tidak ada pesanan baru dalam antrian.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Kode Pinjam</th>
                        <th>Nama Peminjam</th>
                        <th>Tgl Pesan</th>
                        <th>Jml Buku</th>
                        <th>Aksi Admin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_queue as $order): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order['kode_pinjam']); ?></td>
                        <td><?php echo htmlspecialchars($order['nama_peminjam']); ?></td>
                        <td><?php echo htmlspecialchars($order['tgl_pesan']); ?></td>
                        <td><?php echo htmlspecialchars($order['jml_buku']); ?></td>
                        <td>
                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display:inline-block;">
                                <input type="hidden" name="kode_pinjam" value="<?php echo $order['kode_pinjam']; ?>">
                                <button type="submit" name="action" value="approve" class="btn btn-success">Setujui</button>
                                <button type="submit" name="action" value="reject" class="btn btn-danger">Tolak</button>
                            </form>
                            <a href="detail_pemesanan.php?id=<?php echo $order['kode_pinjam']; ?>" class="btn btn-info">Detail</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        

        <h2>Peminjaman Aktif (<?php echo count($active_loans); ?>)</h2>

        <?php if (empty($active_loans)): ?>
            <p style="color:#999;">Tidak ada peminjaman yang sedang aktif.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Kode Pinjam</th>
                        <th>Nama Peminjam</th>
                        <th>Tgl Wajib Kembali</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($active_loans as $loan): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($loan['kode_pinjam']); ?></td>
                        <td><?php echo htmlspecialchars($loan['nama_peminjam']); ?></td>
                        <td><?php echo htmlspecialchars($loan['tgl_wajibkembali']); ?></td>
                        <td>
                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display:inline-block;">
                                <input type="hidden" name="kode_pinjam" value="<?php echo $loan['kode_pinjam']; ?>">
                                <button type="submit" name="action" value="confirm_return" class="btn btn-warning">Konfirmasi Pengembalian</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

</body>
</html>