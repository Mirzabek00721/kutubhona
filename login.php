<?php
// config faylini ulash
require_once 'includes/config.php';

// Agar foydalanuvchi allaqachon kirgan bo'lsa, tegishli sahifaga yuborish
if (isLoggedIn()) {
    if ($_SESSION['user_role'] == 'superadmin') {
        redirect('superadmin.php');
    } elseif ($_SESSION['user_role'] == 'admin') {
        redirect('index.php');
    } else {
        session_destroy();
        redirect('login.php');
    }
}

// Login formi yuborilganini tekshirish
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password']; // oddiy matn
    
    $query = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
        // Sessiyaga ma'lumotlarni yozish
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['school_id'] = $user['school_id'];
        
        // Role bo'yicha yo'naltirish
        if ($user['role'] == 'superadmin') {
            // SuperAdmin uchun - school_id tekshirilmaydi
            header('Location: superadmin.php');
            exit();
        } elseif ($user['role'] == 'admin') {
            // Admin uchun school_id mavjudligini tekshirish
            if (empty($user['school_id'])) {
                $_SESSION['error'] = "Sizning profilingiz maktabga bog'lanmagan. Iltimos, SuperAdmin bilan bog'lanishingiz kerak!";
                session_destroy();
                header('Location: login.php');
                exit();
            }
            header('Location: index.php');
            exit();
        } else {
            // Boshqa rollar (user) uchun - kirish huquqi yo'q
            $_SESSION['error'] = "Sizda tizimga kirish huquqi yo'q!";
            session_destroy();
            header('Location: login.php');
            exit();
        }
    } else {
        $error = "Login yoki parol noto'g'ri!";
    }
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kutubxona tizimi - Kirish</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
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
        @keyframes shake {
            0%,100%{transform:translateX(0);}
            10%,30%,50%,70%,90%{transform:translateX(-5px);}
            20%,40%,60%,80%{transform:translateX(5px);}
        }
        .error-shake {
            animation: shake 0.5s ease-in-out;
        }
        .login-box {
            transition: all 0.3s ease;
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            text-align: center;
            border-left: 4px solid #dc3545;
            font-weight: 500;
            box-shadow: 0 2px 5px rgba(220,53,69,0.1);
        }
        .error-message i {
            color: #dc3545;
            font-size: 20px;
            margin-right: 8px;
        }
        .input-error {
            border-color: #dc3545 !important;
            background-color: #fff8f8;
        }
        .input-error:focus {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 3px rgba(220,53,69,0.1) !important;
        }
        input[type="text"],
        input[type="password"] {
            background-color: white;
        }
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px white inset !important;
            -webkit-text-fill-color: #333 !important;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box <?php echo isset($error) ? 'error-shake' : ''; ?>">
            <h2>
                <i class="fas fa-book"></i>
                Kutubxona tizimi
            </h2>

            <?php if (isset($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm" autocomplete="off">
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i>
                        Foydalanuvchi nomi
                    </label>
                    <input type="text" id="username" name="username" required
                        placeholder="Foydalanuvchi nomingizni kiriting" autocomplete="off"
                        class="<?php echo isset($error) ? 'input-error' : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i>
                        Parol
                    </label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" required
                            placeholder="Parolingizni kiriting" autocomplete="off"
                            class="<?php echo isset($error) ? 'input-error' : ''; ?>">
                        <i class="fas fa-eye toggle-password" onclick="togglePassword()"></i>
                    </div>
                </div>

                <button type="submit" class="btn">
                    <i class="fas fa-sign-in-alt"></i>
                    Kirish
                </button>
            </form>

            <div style="text-align: center; margin-top: 20px; color: #666;">
                <small>© 2026 Maktab Kutubxonasi Tizimi</small>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            var password = document.getElementById('password');
            var icon = document.querySelector('.toggle-password');
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        document.getElementById('loginForm').addEventListener('submit', function(e) {
            var username = document.getElementById('username').value.trim();
            var password = document.getElementById('password').value.trim();
            if (username === '' || password === '') {
                e.preventDefault();
                alert('Iltimos, barcha maydonlarni to\'ldiring!');
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').value = '';
            document.getElementById('password').value = '';
            document.getElementById('username').focus();
        });

        <?php if (isset($error)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            var usernameInput = document.getElementById('username');
            var passwordInput = document.getElementById('password');
            usernameInput.classList.add('input-error');
            passwordInput.classList.add('input-error');
            setTimeout(function() {
                usernameInput.classList.remove('input-error');
                passwordInput.classList.remove('input-error');
            }, 3000);
            usernameInput.addEventListener('input', function() {
                this.classList.remove('input-error');
            });
            passwordInput.addEventListener('input', function() {
                this.classList.remove('input-error');
            });
        });
        <?php endif; ?>

        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                document.getElementById('username').value = '';
                document.getElementById('password').value = '';
            }
        });
    </script>
</body>
</html>