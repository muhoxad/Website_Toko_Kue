<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// Kalau sudah login, langsung arahkan sesuai peran
if (isset($_SESSION['pengguna_id'])) {
    header("Location: " . ($_SESSION['peran'] === 'admin' ? "../admin/dasbor.php" : "toko.php"));
    exit;
}

$pesan_error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = trim($_POST['Nama_lengkap'] ?? '');
    $pass = $_POST['Password'] ?? '';

    // Mencari data user berdasarkan Nama_Lengkap di tabel form_daftar
    $row = ambil_satu($koneksi, "SELECT * FROM form_daftar WHERE Nama_Lengkap = ?", "s", [$nama]);

    if ($row) {
        if (password_verify($pass, $row['Password'])) {
            session_regenerate_id(true);
            $_SESSION['pengguna_id'] = (int)$row['id'];
            $_SESSION['peran']       = $row['peran'];
            $_SESSION['user']        = $row['Nama_Lengkap'];
            $_SESSION['username']    = $row['Nama_Lengkap'];
            $_SESSION['nama']        = $row['Nama_Lengkap'];

            header("Location: " . ($row['peran'] === 'admin' ? "../admin/dasbor.php" : "toko.php"));
            exit;
        } else {
            $pesan_error = "Password salah!";
        }
    } else {
        $pesan_error = "Akun tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MY TOKO KUE</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @keyframes munculDulu {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes denyutGlow {
            0% { box-shadow: 0 0 15px rgba(249, 70, 70, 0.4); }
            50% { box-shadow: 0 0 30px rgba(255, 0, 0, 0.7); }
            100% { box-shadow: 0 0 15px rgba(249, 70, 70, 0.4); }
        }

        * {
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            margin: 0;
            background: #000 url('../gambar/merah2.jpg') no-repeat center bottom / cover;
            color: #fff;
            height: 100vh; 
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden; 
        }

        body::before {
            content: "";
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: radial-gradient(circle, rgba(0,0,0,0.3) 0%, rgba(0,0,0,0.85) 100%);
            z-index: 0;
        }

        .container {
            position: relative;
            z-index: 1;
            display: flex;
            width: 90%;
            max-width: 1100px;
            justify-content: space-between;
            align-items: center;
            animation: munculDulu 0.8s ease-out;
        }

        .kiri {
            flex: 1;
            padding-right: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            margin-bottom: 20px;
        }

        .kiri h2 {
            color: #ff3333;
            font-size: 28px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 18px;
            text-shadow: 0 0 10px rgba(255,0,0,0.5);
        }

        .kiri p {
            font-size: 15px;
            line-height: 1.7;
            color: #ddd;
            text-align: justify;
        }

        .kanan {
            flex: 0.8;
            display: flex;
            justify-content: flex-end;
        }

        .login-box {
            border: 1px solid rgba(255, 51, 51, 0.3);
            padding: 35px 35px;
            background: rgba(15, 15, 15, 0.85);
            backdrop-filter: blur(15px);
            border-radius: 16px;
            width: 360px;
            animation: denyutGlow 3s infinite ease-in-out;
            transition: transform 0.3s ease;
        }

        .login-box:hover {
            transform: translateY(-3px);
        }

        .login-box h3 {
            text-align: center;
            margin-top: 0;
            margin-bottom: 25px;
            color: #fff;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .input-group {
            margin-bottom: 18px;
        }

        .input-group label {
            display: block;
            font-size: 12px;
            color: #aaa;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i {
            position: absolute;
            left: 12px;
            color: #ff3333;
            font-size: 13px;
        }

        .input-wrapper input {
            width: 100%;
            padding: 11px 11px 11px 35px;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid #333;
            color: #fff;
            border-radius: 8px;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: #ff3333;
            background: rgba(255, 255, 255, 0.12);
            box-shadow: 0 0 8px rgba(255, 51, 51, 0.4);
        }

        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus {
            -webkit-text-fill-color: #fff;
            -webkit-box-shadow: 0 0 0px 1000px #222 inset;
            transition: background-color 5000s ease-in-out 0s;
        }

        .btn-submit {
            background: linear-gradient(135deg, #ff3333, #bd1111);
            color: white;
            padding: 12px;
            font-size: 14px;
            font-weight: 700;
            border: none;
            border-radius: 8px;
            width: 100%;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(255, 51, 51, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 51, 51, 0.6);
        }

        .footer-text {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #888;
        }

        .btn-reg {
            display: block;
            width: 100%;
            text-align: center;
            background: transparent;
            border: 1px solid #444;
            color: #ccc;
            padding: 9px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-reg:hover {
            border-color: #fff;
            color: #fff;
            background: rgba(255, 255, 255, 0.05);
        }

        .error-msg {
            background: rgba(255, 51, 51, 0.15);
            border: 1px solid #ff3333;
            color: #ffcc00;
            font-size: 12px;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 18px;
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="container">
        <!-- Bagian Kiri (Branding) -->
        <div class="kiri">
            <h2>MY TOKO KUE</h2>
            <p>
                "MY TOKO KUE hadir untuk memudahkan Anda mendapatkan jajanan favorit tanpa repot. 
                Nikmati kemudahan sistem pemesanan langsung, beragam pilihan produk terlengkap, 
                serta metode pembayaran yang fleksibel. Belanja camilan kini jadi jauh lebih mudah dan menyenangkan!"
            </p>
        </div>

        <!-- Bagian Kanan (Form Login Modern) -->
        <div class="kanan">
            <div class="login-box">
                <h3>LOGIN</h3>

                <?php if ($pesan_error != ""): ?>
                    <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?php echo $pesan_error; ?></div>
                <?php endif; ?>

                <form action="" method="post">
                    <div class="input-group">
                        <label>Nama Lengkap</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" name="Nama_lengkap" placeholder="Masukkan nama lengkap" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="Password" placeholder="••••••••" required>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">LOGIN SEKARANG</button>

                    <div class="footer-text">Belum punya akun?</div>
                    <a href="daftar.php" class="btn-reg">Daftar Akun Baru</a>
                </form>
            </div>
        </div>
    </div>

</body>
</html>