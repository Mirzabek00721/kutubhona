<?php
require_once 'includes/config.php';

// Kirilmagan bo'lsa, login sahifasiga yuborish
if (!isLoggedIn()) {
    redirect('login.php');
}

// SuperAdmin bo'lsa ham parolni o'zgartirishi mumkin
// Hech qanday cheklov yo'q

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Parolni o'zgartirish
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Joriy parolni tekshirish (oddiy matn)
    $check_query = "SELECT * FROM users WHERE id = $user_id AND password = '$current_password'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (!$check_result || mysqli_num_rows($check_result) == 0) {
        setError("Joriy parol noto'g'ri!");
    } elseif ($new_password != $confirm_password) {
        setError("Yangi parol va tasdiqlash mos kelmadi!");
    } elseif (strlen($new_password) < 6) {
        setError("Parol kamida 6 belgidan iborat bo'lishi kerak!");
    } else {
        $update_query = "UPDATE users SET password = '$new_password' WHERE id = $user_id";
        
        if (mysqli_query($conn, $update_query)) {
            setSuccess("Parol muvaffaqiyatli o'zgartirildi!");
        } else {
            setError("Xatolik yuz berdi: " . mysqli_error($conn));
        }
    }
    redirect('change_password.php');
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parolni o'zgartirish - Maktab kutubxonasi</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .password-container {
            max-width: 500px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .password-wrapper {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #667eea;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .requirements {
            font-size: 13px;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .requirements i {
            color: #28a745;
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-book-open"></i>
                <h3>Maktab Kutubxonasi</h3>
                <p>Boshqaruv tizimi</p>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="index.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-home"></i> Asosiy
                    </a>
                </li>
                <li>
                    <a href="books.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-book"></i> Kitoblar
                    </a>
                </li>
                <li>
                    <a href="members.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-users"></i> O'quvchilar
                    </a>
                </li>
                <li>
                    <a href="loans.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-hand-holding-heart"></i> Ijaralar
                    </a>
                </li>
                <li>
                    <a href="reports.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-chart-bar"></i> Hisobotlar
                    </a>
                </li>
                <li>
                    <a href="trash.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-trash"></i> Savatcha
                    </a>
                </li>
                <li class="active">
                    <a href="change_password.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-key"></i> Parolni o'zgartirish
                    </a>
                </li>
                <?php if ($_SESSION['user_role'] == 'superadmin'): ?>
                <li>
                    <a href="superadmin.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-crown"></i> SuperAdmin Panel
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
        
        <!-- Asosiy kontent -->
        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-key"></i> Parolni o'zgartirish</h1>
                <div class="user-info">
                    <span>
                        <i class="fas fa-user"></i>
                        <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        (<?php echo $_SESSION['user_role'] == 'superadmin' ? 'SuperAdmin' : 'Admin'; ?>)
                    </span>
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Chiqish
                    </a>
                </div>
            </div>
            
            <div class="content-area">
                <?php displayMessages(); ?>
                
                <div class="password-container">
                    <div class="info-box">
                        <i class="fas fa-info-circle" style="color: #2196F3;"></i>
                        <strong>Maslahat:</strong> Xavfsizlik uchun parolingizni muntazam o'zgartirib turing. Parol kamida 6 belgidan iborat bo'lsin.
                    </div>
                    
                    <form method="POST" onsubmit="return validateForm()">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Joriy parol *</label>
                            <div class="password-wrapper">
                                <input type="password" name="current_password" id="current_password" required 
                                       placeholder="Joriy parolingizni kiriting">
                                <i class="fas fa-eye toggle-password" onclick="togglePassword('current_password')"></i>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-key"></i> Yangi parol *</label>
                            <div class="password-wrapper">
                                <input type="password" name="new_password" id="new_password" required 
                                       placeholder="Yangi parol (kamida 6 belgi)">
                                <i class="fas fa-eye toggle-password" onclick="togglePassword('new_password')"></i>
                            </div>
                            <div class="requirements">
                                <i class="fas fa-check-circle"></i> Kamida 6 belgi
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-check-circle"></i> Yangi parolni tasdiqlang *</label>
                            <div class="password-wrapper">
                                <input type="password" name="confirm_password" id="confirm_password" required 
                                       placeholder="Yangi parolni qayta kiriting">
                                <i class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password')"></i>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" name="change_password" class="btn" style="background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%); width: 100%;">
                                <i class="fas fa-save"></i> Parolni o'zgartirish
                            </button>
                        </div>
                    </form>
                    
                    <div style="text-align: center; margin-top: 20px; color: #666; font-size: 13px;">
                        <i class="fas fa-shield-alt"></i> Xavfsizlik maqsadida kuchli parol tanlang
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Parolni ko'rsatish/yashirish funksiyasi
        function togglePassword(inputId) {
            var passwordInput = document.getElementById(inputId);
            var icon = event.target;
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Formani tekshirish
        function validateForm() {
            var current = document.getElementById('current_password').value.trim();
            var newPass = document.getElementById('new_password').value.trim();
            var confirmPass = document.getElementById('confirm_password').value.trim();
            
            // Bo'sh maydonlarni tekshirish
            if (current === '') {
                alert('Joriy parolni kiriting!');
                document.getElementById('current_password').focus();
                return false;
            }
            
            if (newPass === '') {
                alert('Yangi parolni kiriting!');
                document.getElementById('new_password').focus();
                return false;
            }
            
            if (confirmPass === '') {
                alert('Yangi parolni tasdiqlang!');
                document.getElementById('confirm_password').focus();
                return false;
            }
            
            // Parol uzunligini tekshirish
            if (newPass.length < 6) {
                alert('Yangi parol kamida 6 belgidan iborat bo\'lishi kerak!');
                document.getElementById('new_password').focus();
                return false;
            }
            
            // Yangi parol va tasdiqlash mosligini tekshirish
            if (newPass !== confirmPass) {
                alert('Yangi parol va tasdiqlash mos kelmadi!');
                document.getElementById('confirm_password').focus();
                return false;
            }
            
            // Joriy parol va yangi parol bir xil bo'lmasligini tekshirish
            if (current === newPass) {
                alert('Yangi parol joriy parol bilan bir xil bo\'lmasligi kerak!');
                document.getElementById('new_password').focus();
                return false;
            }
            
            return true;
        }
        
        // Real-time parol kuchi indikatori
        document.getElementById('new_password')?.addEventListener('input', function() {
            var password = this.value;
            var requirements = document.querySelector('.requirements i');
            
            if (password.length >= 6) {
                requirements.style.color = '#28a745';
                requirements.classList.remove('fa-times-circle');
                requirements.classList.add('fa-check-circle');
            } else {
                requirements.style.color = '#dc3545';
                requirements.classList.remove('fa-check-circle');
                requirements.classList.add('fa-times-circle');
            }
        });
    </script>
</body>
</html>