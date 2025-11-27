<?php
// register.php
require_once 'config.php';

$nama_lengkap = $username = $password = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_lengkap = trim($_POST["nama_lengkap"]);
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    // File foto dan tgl_daftar (otomatis) akan dihandle di sini

    // 1. Validasi Input (Sederhana)
    if (empty($nama_lengkap)) $errors[] = "Nama lengkap wajib diisi.";
    if (empty($username) || strlen($username) < 4) $errors[] = "Username minimal 4 karakter.";
    if (empty($password) || strlen($password) < 6) $errors[] = "Password minimal 6 karakter.";

    // 2. Cek apakah username sudah ada
    if (empty($errors)) {
        $sql_check = "SELECT id_peminjam FROM peminjam WHERE user_peminjam = :username";
        if ($stmt_check = $pdo->prepare($sql_check)) {
            $stmt_check->bindParam(":username", $username, PDO::PARAM_STR);
            if ($stmt_check->execute() && $stmt_check->rowCount() > 0) {
                $errors[] = "Username ini sudah digunakan.";
            }
            unset($stmt_check);
        }
    }

    // 3. Proses Upload Foto (Sederhana, perlu penanganan error lebih lanjut)
    $foto_path = NULL;
    if (isset($_FILES["foto_peminjam"]) && $_FILES["foto_peminjam"]["error"] == 0) {
        $target_dir = "uploads/fotos/"; // Pastikan folder ini ada dan writable
        $file_extension = pathinfo($_FILES["foto_peminjam"]["name"], PATHINFO_EXTENSION);
        $foto_path = $target_dir . $username . '_' . time() . '.' . $file_extension;
        
        if (!move_uploaded_file($_FILES["foto_peminjam"]["tmp_name"], $foto_path)) {
            $errors[] = "Gagal mengupload foto.";
            $foto_path = NULL; // Reset path jika gagal
        }
    } else {
        $errors[] = "Foto peminjam wajib diupload.";
    }

    // 4. Masukkan data ke Database
    if (empty($errors)) {
        $sql_insert = "INSERT INTO peminjam (nama_peminjam, user_peminjam, pass_peminjam, tgl_daftar, foto_peminjam, status_peminjam) 
                       VALUES (:nama, :user, :pass, NOW(), :foto, 'Aktif')";
        
        if ($stmt_insert = $pdo->prepare($sql_insert)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt_insert->bindParam(":nama", $nama_lengkap, PDO::PARAM_STR);
            $stmt_insert->bindParam(":user", $username, PDO::PARAM_STR);
            $stmt_insert->bindParam(":pass", $hashed_password, PDO::PARAM_STR);
            $stmt_insert->bindParam(":foto", $foto_path, PDO::PARAM_STR);

            if ($stmt_insert->execute()) {
                // Pendaftaran berhasil
                header("location: login.php?success=true");
                exit;
            } else {
                $errors[] = "Pendaftaran gagal. Silakan coba lagi.";
            }
            unset($stmt_insert);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Peminjam</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');
        :root {--bg-light: #f9f9f9;--text-dark: #333333;--accent-color: #00bcd4;}
        body { font-family: 'Poppins', sans-serif; display: flex; justify-content: center; background-color: var(--bg-light); color: var(--text-dark); padding: 30px 0; }
        .register-container { background-color: white; padding: 40px; border-radius: 10px; box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1); width: 450px; border-top: 5px solid var(--accent-color); }
        h2 { text-align: center; color: var(--accent-color); margin-bottom: 30px; font-weight: 600; }
        label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px; }
        input[type="text"], input[type="password"], input[type="file"] { width: 100%; padding: 12px; margin-bottom: 20px; border: 1px solid #ddd; background-color: #f7f7f7; border-radius: 4px; box-sizing: border-box; transition: border-color 0.3s; }
        input:focus { border-color: var(--accent-color); outline: none; }
        button { width: 100%; padding: 12px; background-color: var(--accent-color); color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: 600; transition: opacity 0.3s; margin-top: 15px; }
        button:hover { opacity: 0.9; }
        .back-link { text-align: center; margin-top: 25px; font-size: 14px; }
        .back-link a { color: var(--accent-color); text-decoration: none; font-weight: 500; }
        .error-message { color: #dc3545; background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
    </style>
</head>
<body>

    <div class="register-container">
        <h2>Formulir Pendaftaran</h2>
        
        <?php 
        if (!empty($errors)) {
            echo '<div class="error-message">';
            foreach ($errors as $e) {
                echo "<li>" . $e . "</li>";
            }
            echo '</div>';
        }
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" enctype="multipart/form-data">
            <div>
                <label for="nama_lengkap">Nama Lengkap:</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" required value="<?php echo htmlspecialchars($nama_lengkap); ?>">
            </div>
            
            <div>
                <label for="username">Username (ID):</label>
                <input type="text" id="username" name="username" required value="<?php echo htmlspecialchars($username); ?>">
            </div>

            <div>
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div>
                <label for="foto_peminjam">Unggah Foto Diri:</label>
                <input type="file" id="foto_peminjam" name="foto_peminjam" accept="image/*" required>
            </div>
            
            <button type="submit">Daftar Akun</button>
        </form>

        <div class="back-link">
            <p>Sudah punya akun? <a href="login.php">Login</a></p>
        </div>
    </div>

</body>
</html>