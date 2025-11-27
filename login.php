<?php
// login.php
require_once 'config.php';
session_start();

// Redirect jika sudah login
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    if ($_SESSION["role"] == "admin") {
        header("location: admin_dashboard.php");
        exit;
    } else {
        header("location: pemesanan.php"); 
        exit;
    }
}

$username = $password = "";
$username_err = $password_err = $login_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    // Input Validation
    if (empty($username)) { $username_err = "Masukkan username."; }
    if (empty($password)) { $password_err = "Masukkan password."; }

    if (empty($username_err) && empty($password_err)) {
        
        // --- Logic: Determine Role and Table to Check ---
        if ($username === 'admin') {
            $table = 'Admin';
            $user_col = 'user_admin';
            $pass_col = 'pass_admin';
            $id_col = 'id_admin';
            $role = 'admin';
            $redirect_page = 'admin_dashboard.php';
        } else {
            $table = 'Peminjam';
            $user_col = 'user_peminjam';
            $pass_col = 'pass_peminjam';
            $id_col = 'id_peminjam';
            $role = 'peminjam';
            $redirect_page = 'pemesanan.php';
        }

        $sql = "SELECT {$id_col}, {$pass_col} FROM {$table} WHERE {$user_col} = :username";
        
        if ($stmt = $pdo->prepare($sql)) {
            $stmt->bindParam(":username", $param_username, PDO::PARAM_STR);
            $param_username = $username;
            
            if ($stmt->execute()) {
                if ($stmt->rowCount() == 1) {
                    $row = $stmt->fetch();
                    $hashed_password = $row[$pass_col];
                    
                    if (password_verify($password, $hashed_password)) {
                        // Login sukses
                        session_regenerate_id();
                        $_SESSION["loggedin"] = true;
                        $_SESSION[$id_col] = $row[$id_col];
                        $_SESSION["username"] = $username;
                        $_SESSION["role"] = $role;
                        
                        // Set id_admin atau id_peminjam secara spesifik
                        if ($role == 'admin') {
                            $_SESSION["id_admin"] = $row[$id_col];
                        } else {
                            $_SESSION["id_peminjam"] = $row[$id_col];
                        }

                        header("location: " . $redirect_page);
                        exit;
                    } else {
                        $login_err = "Username atau password salah.";
                    }
                } else {
                    $login_err = "Username atau password salah.";
                }
            } else {
                $login_err = "Terjadi kesalahan server saat mencoba login.";
            }
            unset($stmt);
        }
    }
    unset($pdo);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem Perpustakaan</title>
    <style>
        /* Minimalis Modern CSS */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');
        
        :root {
            --bg-light: #f9f9f9;
            --text-dark: #333333;
            --accent-color: #00bcd4; /* Biru Tosca */
        }

        body { 
            font-family: 'Poppins', sans-serif; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            background-color: var(--bg-light); 
            color: var(--text-dark); 
        }
        .login-container { 
            background-color: white;
            padding: 40px; 
            border-radius: 10px; 
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1); 
            width: 350px; 
            border-top: 5px solid var(--accent-color);
        }
        h2 { 
            text-align: center; 
            color: var(--accent-color); 
            margin-bottom: 30px; 
            font-weight: 600;
        }
        label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 500; 
            font-size: 14px;
        }
        input[type="text"], input[type="password"] { 
            width: 100%; 
            padding: 12px; 
            margin-bottom: 20px; 
            border: 1px solid #ddd;
            background-color: #f7f7f7;
            border-radius: 4px; 
            box-sizing: border-box; 
            transition: border-color 0.3s;
        }
        input:focus {
            border-color: var(--accent-color);
            outline: none;
        }
        button { 
            width: 100%; 
            padding: 12px; 
            background-color: var(--accent-color); 
            color: white; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-size: 16px;
            font-weight: 600;
            transition: opacity 0.3s;
        }
        button:hover {
            opacity: 0.9;
        }
        .links { 
            text-align: center; 
            margin-top: 25px; 
            font-size: 14px; 
        }
        .links a { 
            color: var(--accent-color); 
            text-decoration: none; 
            font-weight: 500;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            text-align: center;
        }
        .error-feedback {
            color: #dc3545;
            font-size: 12px;
            margin-top: -15px;
            margin-bottom: 15px;
            display: block;
        }
    </style>
</head>
<body>

    <div class="login-container">
        <h2>Peminjam Login</h2>
        
        <?php if (!empty($login_err)) echo '<div class="alert-danger">' . $login_err . '</div>'; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
            <div>
                <label for="username">Username / ID:</label>
                <input type="text" id="username" name="username" required value="<?php echo htmlspecialchars($username); ?>">
                <?php if (!empty($username_err)) echo '<span class="error-feedback">' . $username_err . '</span>'; ?>
            </div>
            
            <div>
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
                <?php if (!empty($password_err)) echo '<span class="error-feedback">' . $password_err . '</span>'; ?>
            </div>
            
            <button type="submit">LOGIN</button>
        </form>

        <div class="links">
            <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
        </div>
    </div>

</body>
</html>