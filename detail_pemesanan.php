<?php
// detail_pemesanan.php
require_once 'config.php';
session_start();

// Cek autentikasi dan pastikan kode_pinjam ada
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_GET['id'])) {
    header("location: login.php");
    exit;
}

$kode_pinjam = (int)$_GET['id'];
$header_data = [];
$detail_data = [];
$error = "";

try {
    // 1. Ambil Data Header Peminjaman (Tanggal, Status, dll.)
    $sql_header = "SELECT 
                        P.kode_pinjam, P.tgl_pesan, P.tgl_ambil, P.tgl_wajibkembali, P.status_pinjam,
                        Pj.nama_peminjam
                   FROM Peminjaman P
                   JOIN Peminjam Pj ON P.id_peminjam = Pj.id_peminjam
                   WHERE P.kode_pinjam = :kode_pinjam AND P.id_peminjam = :id_peminjam";
                   
    $stmt_header = $pdo->prepare($sql_header);
    $stmt_header->bindParam(':kode_pinjam', $kode_pinjam, PDO::PARAM_INT);
    $stmt_header->bindParam(':id_peminjam', $_SESSION['id_peminjam'], PDO::PARAM_INT);
    $stmt_header->execute();
    $header_data = $stmt_header->fetch(PDO::FETCH_ASSOC);

    if (!$header_data) {
        throw new Exception("Data pemesanan tidak ditemukan atau Anda tidak memiliki akses.");
    }
    
    // 2. Ambil Detail Item Buku dalam Pemesanan tersebut
    $sql_detail = "SELECT 
                        D.jumlah_buku, 
                        B.judul_buku, 
                        B.nama_pengarang,
                        B.id_buku
                   FROM Detail_Peminjaman D
                   JOIN Buku B ON D.id_buku = B.id_buku
                   WHERE D.kode_pinjam = :kode_pinjam";
                   
    $stmt_detail = $pdo->prepare($sql_detail);
    $stmt_detail->bindParam(':kode_pinjam', $kode_pinjam, PDO::PARAM_INT);
    $stmt_detail->execute();
    $detail_data = $stmt_detail->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error = "Terjadi kesalahan: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pemesanan #<?php echo $kode_pinjam; ?></title>
    <style>
        /* CSS Minimalis Modern */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');
        
        :root {--bg-light: #f9f9f9;--text-dark: #333333;--accent-color: #00bcd4; }
        body { font-family: 'Poppins', sans-serif; margin: 0; padding: 0; background-color: var(--bg-light); color: var(--text-dark); }
        header { background-color: #ffffff; padding: 20px 5%; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eeeeee; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05); }
        header h1 { color: var(--accent-color); font-size: 24px; font-weight: 600;}
        .container { padding: 30px 5%; max-width: 900px; margin: auto; background-color: white; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05); }
        h2 { color: var(--text-dark); margin-bottom: 25px; font-weight: 600; border-left: 4px solid var(--accent-color); padding-left: 10px; }
        .info-card { background-color: #f0f0f5; padding: 20px; border-radius: 8px; margin-bottom: 30px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .info-card p { margin: 0; font-size: 14px; }
        .info-card strong { color: var(--accent-color); font-weight: 600; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eeeeee; }
        th { background-color: #f0f0f5; }
        .status-Diproses { color: orange; font-weight: 600; }
        .status-Disetujui { color: #28a745; font-weight: 600; }
        .status-Ditolak { color: #dc3545; font-weight: 600; }
    </style>
</head>
<body>

    <header>
        <h1>DETAIL ORDER</h1>
        <a href="daftar_pemesanan.php" style="background-color: #f0f0f5;">&larr; Kembali</a>
    </header>

    <div class="container">
        <?php if (!empty($error)): ?>
            <div style="color: #dc3545; padding: 15px; background-color: #f8d7da; border-radius: 4px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php elseif ($header_data): ?>
            <h2>Detail Pemesanan #<?php echo htmlspecialchars($header_data['kode_pinjam']); ?></h2>

            <div class="info-card">
                <p>Kode Pinjam: <strong><?php echo htmlspecialchars($header_data['kode_pinjam']); ?></strong></p>
                <p>Peminjam: <strong><?php echo htmlspecialchars($header_data['nama_peminjam']); ?></strong></p>
                <p>Tanggal Pesan: <strong><?php echo htmlspecialchars($header_data['tgl_pesan']); ?></strong></p>
                <p>Wajib Kembali: <strong><?php echo htmlspecialchars($header_data['tgl_wajibkembali'] ?: 'N/A'); ?></strong></p>
                <p>Status: <span class="status-<?php echo htmlspecialchars($header_data['status_pinjam']); ?>">
                    <?php echo htmlspecialchars(strtoupper($header_data['status_pinjam'])); ?>
                </span></p>
                <p>Tgl Ambil: <strong><?php echo htmlspecialchars($header_data['tgl_ambil'] ?: 'Belum Diambil'); ?></strong></p>
            </div>

            <h3>Item Buku yang Dipesan</h3>

            <table>
                <thead>
                    <tr>
                        <th>ID Buku</th>
                        <th>Judul Buku</th>
                        <th>Pengarang</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detail_data as $detail): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($detail['id_buku']); ?></td>
                            <td><?php echo htmlspecialchars($detail['judul_buku']); ?></td>
                            <td><?php echo htmlspecialchars($detail['nama_pengarang']); ?></td>
                            <td><?php echo htmlspecialchars($detail['jumlah_buku']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

</body>
</html>