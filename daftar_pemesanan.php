<?php
// daftar_pemesanan.php
require_once 'config.php';
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

$id_peminjam = $_SESSION['id_peminjam'];
$pemesanan_data = [];
$error = "";

try {
    // Query untuk mengambil data pemesanan milik peminjam yang login
    // Kami menggabungkan tabel Peminjaman dan Peminjam (untuk konfirmasi)
    $sql = "SELECT 
                kode_pinjam, 
                tgl_pesan, 
                tgl_ambil, 
                tgl_wajibkembali, 
                status_pinjam 
            FROM 
                Peminjaman 
            WHERE 
                id_peminjam = :id_peminjam
            ORDER BY 
                tgl_pesan DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id_peminjam', $id_peminjam, PDO::PARAM_INT);
    $stmt->execute();
    
    $pemesanan_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Gagal mengambil data pemesanan: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pemesanan</title>
    <style>
        /* Minimalis Modern CSS */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');
        
        :root {
            --bg-light: #f9f9f9;
            --text-dark: #333333;
            --accent-color: #00bcd4; 
        }
        body { 
            font-family: 'Poppins', sans-serif; 
            margin: 0; 
            padding: 0; 
            background-color: var(--bg-light); 
            color: var(--text-dark); 
        }
        header { 
            background-color: #ffffff;
            padding: 20px 5%; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-bottom: 1px solid #eeeeee;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        header h1 { color: var(--accent-color); font-size: 24px; font-weight: 600;}
        header a { color: var(--text-dark); text-decoration: none; padding: 5px 10px; border-radius: 4px; }
        .container { padding: 30px 5%; }
        h2 { color: var(--text-dark); margin-bottom: 25px; font-weight: 600; border-left: 4px solid var(--accent-color); padding-left: 10px; }
        .title-bar a { background-color: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; font-weight: 500; transition: opacity 0.3s; }
        .title-bar a:hover { opacity: 0.9; }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            background-color: white; 
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            overflow: hidden;
        }
        th, td { 
            padding: 15px; 
            text-align: left; 
            border-bottom: 1px solid #eeeeee; 
        }
        th { background-color: #f0f0f5; color: #555; font-weight: 600; }
        tr:hover { background-color: #fafafa; }
        
        .status-Diproses { color: orange; font-weight: 600; }
        .status-Disetujui { color: #28a745; font-weight: 600; }
        .status-Ditolak { color: #dc3545; font-weight: 600; }
        .status-Selesai { color: var(--accent-color); font-weight: 600; }
        .action-button { background-color: var(--accent-color); color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-size: 14px; font-weight: 500;}
        .alert-error { padding: 15px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 4px; margin-bottom: 20px;}
        .no-data { text-align: center; padding: 30px; color: #999; }
    </style>
</head>
<body>

    <header>
        <h1>ARC Order Log</h1>
        <div>
            <a href="pemesanan.php" style="color: #28a745; margin-right: 15px;">+ Pesan Buku</a>
            <a href="logout.php" style="background-color: #f0f0f5;">Logout</a>
        </div>
    </header>

    <div class="container">
        <h2>Riwayat Pemesanan Anda</h2>
        
        <?php if (!empty($error)): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (empty($pemesanan_data)): ?>
            <div class="no-data">Anda belum memiliki riwayat pemesanan.</div>
        <?php else: ?>
            <div style="text-align: right; margin-bottom: 15px;">
                <select style="padding: 8px; border-radius: 4px; border: 1px solid #ccc;">
                    <option>Filter Status</option>
                    <option>Diproses</option>
                    <option>Disetujui</option>
                    <option>Selesai</option>
                </select>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Kode Pinjam</th>
                        <th>Tgl Pesan</th>
                        <th>Tgl Ambil</th>
                        <th>Tgl Wajib Kembali</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pemesanan_data as $order): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order['kode_pinjam']); ?></td>
                        <td><?php echo htmlspecialchars($order['tgl_pesan']); ?></td>
                        <td><?php echo htmlspecialchars($order['tgl_ambil'] ?: '--'); ?></td>
                        <td><?php echo htmlspecialchars($order['tgl_wajibkembali'] ?: '--'); ?></td>
                        <td class="status-<?php echo htmlspecialchars($order['status_pinjam']); ?>">
                            <?php echo htmlspecialchars(strtoupper($order['status_pinjam'])); ?>
                        </td>
                        <td>
                            <a href="detail_pemesanan.php?id=<?php echo $order['kode_pinjam']; ?>" class="action-button">Detail</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

</body>
</html>