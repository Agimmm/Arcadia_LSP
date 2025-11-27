<?php
// pemesanan.php
require_once 'config.php';
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$id_peminjam = $_SESSION['id_peminjam'];
$error = "";


// --------------------------------------------------------
// FUNGSI BANTUAN: MENGAMBIL DETAIL BUKU DARI KERANJANG
// --------------------------------------------------------
function get_cart_details($pdo, $cart) {
    if (empty($cart)) {
        return [];
    }
    
    $ids = array_column($cart, 'id_buku');
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    
    try {
        $sql = "SELECT id_buku, judul_buku, nama_pengarang FROM Buku WHERE id_buku IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($ids);
        $db_details = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $detailed_cart = [];
        $db_map = array_column($db_details, null, 'id_buku');
        
        // Gabungkan data keranjang (jumlah) dengan detail buku (judul)
        foreach ($cart as $key => $item) { // Mengambil $key untuk dihapus
            $id = (int)$item['id_buku'];
            if (isset($db_map[$id])) {
                $detailed_cart[$key] = array_merge($item, $db_map[$id]);
            }
        }
        return $detailed_cart;

    } catch (PDOException $e) {
        return ['error' => 'Gagal memuat detail keranjang: ' . $e->getMessage()];
    }
}


// --------------------------------------------------------
// LOGIKA 1: FINALISASI PEMESANAN (CHECKOUT) - (Kode tetap sama)
// --------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['finalize_order'])) {
    // ... (Kode Checkout tetap sama seperti sebelumnya) ...

    if (empty($_SESSION['cart'])) {
        $error = "Keranjang belanja Anda kosong, tidak ada yang bisa dipesan.";
    } else {
        $tgl_pesan = date('Y-m-d');
        $tgl_wajibkembali = date('Y-m-d', strtotime('+7 days'));

        $pdo->beginTransaction();

        try {
            $sql_peminjaman = "INSERT INTO Peminjaman (id_peminjam, tgl_pesan, tgl_wajibkembali, status_pinjam) 
                               VALUES (:id_peminjam, :tgl_pesan, :tgl_wajibkembali, 'Diproses')";
            $stmt_peminjaman = $pdo->prepare($sql_peminjaman);
            $stmt_peminjaman->bindParam(':id_peminjam', $id_peminjam, PDO::PARAM_INT);
            $stmt_peminjaman->bindParam(':tgl_pesan', $tgl_pesan, PDO::PARAM_STR);
            $stmt_peminjaman->bindParam(':tgl_wajibkembali', $tgl_wajibkembali, PDO::PARAM_STR);
            $stmt_peminjaman->execute();

            $kode_pinjam = $pdo->lastInsertId();

            $sql_detail = "INSERT INTO Detail_Peminjaman (kode_pinjam, id_buku, jumlah_buku) 
                           VALUES (:kode_pinjam, :id_buku, :jumlah_buku)";
            $sql_update_stok = "UPDATE Buku SET stok = stok - :jumlah WHERE id_buku = :id_buku AND stok >= :jumlah";

            foreach ($_SESSION['cart'] as $item) {
                $id_buku = (int)$item['id_buku'];
                $jumlah = (int)$item['jumlah'];
                
                $stmt_update = $pdo->prepare($sql_update_stok);
                $stmt_update->bindParam(':jumlah', $jumlah, PDO::PARAM_INT);
                $stmt_update->bindParam(':id_buku', $id_buku, PDO::PARAM_INT);
                
                if (!$stmt_update->execute() || $stmt_update->rowCount() == 0) {
                    throw new Exception("Stok untuk buku ID $id_buku tidak mencukupi.");
                }

                $stmt_detail = $pdo->prepare($sql_detail);
                $stmt_detail->bindParam(':kode_pinjam', $kode_pinjam, PDO::PARAM_INT);
                $stmt_detail->bindParam(':id_buku', $id_buku, PDO::PARAM_INT);
                $stmt_detail->bindParam(':jumlah_buku', $jumlah, PDO::PARAM_INT);
                $stmt_detail->execute();
            }

            $pdo->commit();
            unset($_SESSION['cart']);
            $_SESSION['message'] = "Pemesanan berhasil! Kode Pinjam: $kode_pinjam. Silakan cek daftar pemesanan Anda.";
            header("location: daftar_pemesanan.php");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Pemesanan gagal diproses: " . $e->getMessage();
        }
    }
}


// --------------------------------------------------------
// LOGIKA 2: MENANGANI TAMBAH/HAPUS ITEM DARI KERANJANG
// --------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // A. Logika Tambah ke Keranjang
    if (isset($_POST['add_to_cart'])) {
        $id_buku_tambah = (int)$_POST['id_buku'];
        $jumlah_tambah = 1; 

        $exists = false;
        foreach ($_SESSION['cart'] as $key => $item) {
            if ((int)$item['id_buku'] === $id_buku_tambah) {
                $exists = true;
                break; 
            }
        }

        if (!$exists) {
            $_SESSION['cart'][] = ['id_buku' => $id_buku_tambah, 'jumlah' => $jumlah_tambah];
            $_SESSION['message_cart'] = "Buku berhasil ditambahkan ke keranjang!";
        } else {
            $_SESSION['message_cart'] = "Buku ini sudah ada di keranjang.";
        }
    }
    
    // B. Logika Hapus dari Keranjang
    if (isset($_POST['remove_item']) && isset($_POST['item_key'])) {
        $item_key = (int)$_POST['item_key'];

        if (isset($_SESSION['cart'][$item_key])) {
            unset($_SESSION['cart'][$item_key]);
            // Re-indeks array setelah penghapusan (agar tidak ada lubang/index hilang)
            $_SESSION['cart'] = array_values($_SESSION['cart']); 
            $_SESSION['message_cart'] = "Item berhasil dihapus dari keranjang.";
        } else {
            $_SESSION['message_cart'] = "Gagal menghapus item dari keranjang.";
        }
    }
    
    // Redirect untuk feedback visual, kecuali jika terjadi error checkout
    if (!isset($_POST['finalize_order']) && empty($error)) {
        header("location: pemesanan.php");
        exit;
    }
}

// --------------------------------------------------------
// LOGIKA 3: MENGAMBIL DATA BUKU DAN KERANJANG UNTUK TAMPILAN
// --------------------------------------------------------
$buku_data = [];
try {
    $sql = "SELECT id_buku, judul_buku, nama_pengarang, stok FROM buku";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $buku_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Gagal memuat katalog buku: " . $e->getMessage();
}

$detailed_cart = get_cart_details($pdo, $_SESSION['cart']); 
$cart_count = count($_SESSION['cart']);

if (!empty($error)) {
    $js_alert = "alert('" . str_replace("'", "\'", $error) . "');";
    echo "<script>" . $js_alert . "</script>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan Buku</title>
    <style>
        /* CSS Minimalis Modern */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');
        
        :root {--bg-light: #f9f9f9;--text-dark: #333333;--accent-color: #00bcd4; }
        body { font-family: 'Poppins', sans-serif; margin: 0; padding: 0; background-color: var(--bg-light); color: var(--text-dark); }
        header { background-color: #ffffff; padding: 20px 5%; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eeeeee; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05); }
        /* ... CSS lainnya ... */
        header h1 { color: var(--accent-color); font-size: 24px; font-weight: 600;}
        header a { color: var(--text-dark); text-decoration: none; padding: 5px 10px; border-radius: 4px; }
        .main-content { padding: 30px 5%; display: flex; gap: 30px; }
        .catalog-section { flex: 3; }
        .cart-section { flex: 1; background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05); height: fit-content; }
        
        h2 { color: var(--text-dark); margin-bottom: 25px; font-weight: 600; border-left: 4px solid var(--accent-color); padding-left: 10px; }
        h3 { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 15px; }

        table { width: 100%; border-collapse: collapse; background-color: white; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05); border-radius: 8px; overflow: hidden;}
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eeeeee; }
        th { background-color: #f0f0f5; color: #555; font-weight: 600; }
        
        .action-pesan { background-color: #28a745; color: white; padding: 8px 12px; text-decoration: none; border: none; border-radius: 4px; font-size: 14px; cursor: pointer; font-weight: 500; transition: opacity 0.3s; }
        .checkout-btn { padding: 15px 0; background-color: var(--accent-color); color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; margin-top: 15px; font-weight: 600; width: 100%; transition: opacity 0.3s;}
        
        .cart-item { margin-bottom: 10px; border-bottom: 1px dashed #eee; padding-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .cart-details { flex-grow: 1; }
        .cart-item strong { display: block; font-size: 15px; margin-bottom: 3px; }
        .cart-item p { margin: 0; font-size: 14px; }
        .cart-total { margin-top: 15px; padding-top: 10px; border-top: 2px solid var(--accent-color); font-weight: 700; font-size: 16px; display: flex; justify-content: space-between;}
        .btn-remove { background-color: #dc3545; color: white; padding: 4px 8px; border: none; border-radius: 3px; font-size: 12px; cursor: pointer; }
    </style>
</head>
<body>

    <?php 
    if (isset($_SESSION['message']) || isset($_SESSION['message_cart'])) {
        $message = isset($_SESSION['message']) ? $_SESSION['message'] : $_SESSION['message_cart'];
        $bg_color = isset($_SESSION['message']) ? '#d4edda' : '#d1ecf1';
        $text_color = isset($_SESSION['message']) ? '#155724' : '#0c5460';
        
        echo '<div style="padding: 15px; background-color: ' . $bg_color . '; color: ' . $text_color . '; border: 1px solid #c3e6cb; margin-bottom: 20px; text-align: center;">' . $message . '</div>';
        
        unset($_SESSION['message']);
        unset($_SESSION['message_cart']);
    }
    ?>

    <header>
        <h1>ARC Catalog</h1>
        <div>
            <a href="daftar_pemesanan.php" style="margin-right: 15px;">Daftar Pemesanan</a>
            <a href="logout.php" style="background-color: #f0f0f5;">Logout</a>
        </div>
    </header>

    <div class="main-content">
        
        <div class="catalog-section">
            <h2>Katalog Buku Tersedia</h2>
            
            <div class="search-form">
                <input type="text" placeholder="Cari ID, Judul, atau Pengarang">
                <button>Cari</button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID Buku</th>
                        <th>Judul Buku</th>
                        <th>Pengarang</th>
                        <th>Stok Tersedia</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($buku_data)): ?>
                        <tr><td colspan="5" class="no-data">Katalog buku kosong.</td></tr>
                    <?php else: ?>
                        <?php foreach ($buku_data as $buku): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($buku['id_buku']); ?></td>
                            <td><?php echo htmlspecialchars($buku['judul_buku']); ?></td>
                            <td><?php echo htmlspecialchars($buku['nama_pengarang']); ?></td>
                            <td style="color: <?php echo $buku['stok'] > 0 ? '#28a745' : '#dc3545'; ?>; font-weight: 600;">
                                <?php echo $buku['stok'] > 0 ? $buku['stok'] : 'Habis'; ?>
                            </td>
                            <td>
                                <?php if ($buku['stok'] > 0): ?>
                                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display:inline;">
                                        <input type="hidden" name="id_buku" value="<?php echo $buku['id_buku']; ?>">
                                        <button type="submit" name="add_to_cart" class="action-pesan">
                                            Tambah
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: #999;">Tidak Tersedia</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="cart-section">
            <h3>🛒 Keranjang Anda</h3>
            
            <?php if (!empty($detailed_cart) && !isset($detailed_cart['error'])): ?>
                <?php foreach ($detailed_cart as $key => $item): // Loop menggunakan $key ?>
                    <div class="cart-item">
                        <div class="cart-details">
                            <strong><?php echo htmlspecialchars($item['judul_buku']); ?></strong>
                            <p>Jml: **<?php echo htmlspecialchars($item['jumlah']); ?>**</p>
                        </div>
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                            <input type="hidden" name="item_key" value="<?php echo $key; ?>">
                            <button type="submit" name="remove_item" class="btn-remove">Hapus</button>
                        </form>
                    </div>
                <?php endforeach; ?>
                
                <div class="cart-total">
                    <span>Total Item</span>
                    <span><?php echo $cart_count; ?> Buku</span>
                </div>

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display:block;">
                    <button type="submit" name="finalize_order" class="checkout-btn">
                        Checkout Sekarang
                    </button>
                </form>

            <?php elseif (isset($detailed_cart['error'])): ?>
                 <div style="color: #dc3545; padding: 10px; background-color: #f8d7da; border-radius: 4px; font-size: 14px;">
                    <?php echo htmlspecialchars($detailed_cart['error']); ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 20px;">Keranjang kosong.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>