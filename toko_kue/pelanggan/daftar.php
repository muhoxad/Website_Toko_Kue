<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

$pesan_error = "";

if (isset($_POST["daftar"])) {
    $nama            = trim($_POST['Nama_Lengkap'] ?? '');
    $alamat_rumah    = trim($_POST['Alamat_Rumah'] ?? '');
    $email           = trim($_POST['Email'] ?? '');
    $pass_input      = $_POST['Password'] ?? '';
    $repeat_password = $_POST['Repeat_Password'] ?? '';

    if ($pass_input !== $repeat_password) {
        $pesan_error = "Password tidak cocok!";
    } elseif (ambil_satu($koneksi, "SELECT id FROM form_daftar WHERE Nama_Lengkap = ?", "s", [$nama])) {
        $pesan_error = "Nama lengkap sudah terdaftar, gunakan nama lain!";
    } else {
        $hashed_password = password_hash($pass_input, PASSWORD_DEFAULT);

        $ok = jalankan($koneksi,
            "INSERT INTO form_daftar (Nama_Lengkap, Alamat_Rumah, Email, Password, peran) VALUES (?, ?, ?, ?, 'pelanggan')",
            "ssss", [$nama, $alamat_rumah, $email, $hashed_password]);

        if ($ok) {
            echo "<script>alert('Pendaftaran Berhasil! Silakan Login.'); window.location='masuk.php';</script>";
            exit;
        } else {
            $pesan_error = "Gagal menyimpan: " . mysqli_error($koneksi);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - MY TOKO KUE</title>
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
        }

        .kiri h2 {
            color: #ff3333;
            font-size: 28px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 20px;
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
            padding: 30px 35px;
            background: rgba(15, 15, 15, 0.85);
            backdrop-filter: blur(15px);
            border-radius: 16px;
            width: 360px;
            max-height: 85vh;
            overflow-y: auto;
            animation: denyutGlow 3s infinite ease-in-out;
            transition: transform 0.3s ease;
        }

        .login-box::-webkit-scrollbar {
            width: 4px;
        }
        .login-box::-webkit-scrollbar-thumb {
            background: #ff3333;
            border-radius: 4px;
        }

        .login-box h3 {
            text-align: center;
            margin-top: 0;
            margin-bottom: 20px;
            color: #fff;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .login-box h3 span { color: #ff3333; }

        .input-group {
            margin-bottom: 14px;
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
            padding: 10px 10px 10px 35px;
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
            margin-top: 15px;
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
            padding: 8px;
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
            padding: 8px;
            border-radius: 6px;
            margin-bottom: 15px;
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
                Daftarkan akun Anda di MY TOKO KUE sekarang! Nikmati kemudahan sistem pemesanan kue langsung, 
                akses pilihan varian kue terlengkap, serta pemantauan status pesanan secara real-time. 
                Belanja camilan kini jadi jauh lebih praktis dan menyenangkan!
            </p>
        </div>

        <!-- Bagian Kanan (Form Register Modern) -->
        <div class="kanan">
            <div class="login-box">
                <h3>REGISTRASI <span>AKUN</span></h3>

                <?php if ($pesan_error != ""): ?>
                    <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?php echo $pesan_error; ?></div>
                <?php endif; ?>

                <form action="" method="post">
                    <div class="input-group">
                        <label>Nama Lengkap</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" name="Nama_Lengkap" placeholder="Masukkan nama lengkap" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Alamat Lengkap</label>
                        <div class="input-wrapper">
                            <i class="fas fa-map-marker-alt"></i>
                            <input type="text" name="Alamat_Rumah" placeholder="Masukkan alamat rumah" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Email</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="email" name="Email" placeholder="contoh@email.com" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="Password" placeholder="••••••••" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Konfirmasi Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-key"></i>
                            <input type="password" name="Repeat_Password" placeholder="••••••••" required>
                        </div>
                    </div>

                    <button type="submit" name="daftar" class="btn-submit">DAFTAR SEKARANG</button>

                    <div class="footer-text">Sudah punya akun?</div>
                    <a href="masuk.php" class="btn-reg">Kembali ke Login</a>
                </form>
            </div>
        </div>
    </div>

</body>
</html>