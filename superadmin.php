<?php
require_once 'includes/config.php';

// Kirilmagan bo'lsa, login sahifasiga yuborish
if (!isLoggedIn()) {
    redirect('login.php');
}

// Faqat superadmin kirishi mumkin
if ($_SESSION['user_role'] != 'superadmin') {
    // Admin bo'lsa asosiy sahifaga yuborish
    if ($_SESSION['user_role'] == 'admin') {
        redirect('index.php');
    } else {
        redirect('login.php');
    }
    exit();
}
// Maktab qo'shish
if (isset($_POST['add_school'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    $query = "INSERT INTO schools (name, address, phone, email) VALUES ('$name', '$address', '$phone', '$email')";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Maktab muvaffaqiyatli qo'shildi!";
    } else {
        $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
    }
    header('Location: superadmin.php');
    exit();
}

// Maktab tahrirlash
if (isset($_POST['edit_school'])) {
    $id = (int)$_POST['id'];
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    $query = "UPDATE schools SET name='$name', address='$address', phone='$phone', email='$email' WHERE id=$id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Maktab ma'lumotlari yangilandi!";
    } else {
        $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
    }
    header('Location: superadmin.php');
    exit();
}

// Maktab o'chirish (soft delete)
if (isset($_GET['delete_school'])) {
    $id = (int)$_GET['delete_school'];
    
    // Maktabga tegishli adminlar borligini tekshirish
    $check = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE school_id = $id AND role='admin'");
    $admin_count = mysqli_fetch_assoc($check);
    
    if ($admin_count['count'] > 0) {
        $_SESSION['error'] = "Bu maktabda adminlar mavjud, avval adminlarni o'chiring!";
    } else {
        $query = "UPDATE schools SET deleted_at = NOW() WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Maktab o'chirildi!";
        } else {
            $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
        }
    }
    header('Location: superadmin.php');
    exit();
}

// Admin qo'shish
if (isset($_POST['add_admin'])) {
    $school_id = (int)$_POST['school_id'];
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password']; // oddiy matn
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    
    // Username unikal ekanligini tekshirish
    $check = mysqli_query($conn, "SELECT id FROM users WHERE username='$username'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['error'] = "Bu username allaqachon mavjud!";
    } else {
        $query = "INSERT INTO users (school_id, username, password, full_name, role, can_change_password) 
                  VALUES ($school_id, '$username', '$password', '$full_name', 'admin', 1)";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Admin muvaffaqiyatli qo'shildi! Login: $username, Parol: $password";
        } else {
            $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
        }
    }
    header('Location: superadmin.php');
    exit();
}

// Admin parolini o'zgartirish
if (isset($_POST['change_admin_password'])) {
    $user_id = (int)$_POST['user_id'];
    $new_password = $_POST['new_password'];
    
    $query = "UPDATE users SET password='$new_password' WHERE id=$user_id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Parol muvaffaqiyatli o'zgartirildi!";
    } else {
        $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
    }
    header('Location: superadmin.php');
    exit();
}

// Admin o'chirish
if (isset($_GET['delete_admin'])) {
    $id = (int)$_GET['delete_admin'];
    
    // SuperAdminni o'chirib bo'lmasin
    $check = mysqli_query($conn, "SELECT role FROM users WHERE id=$id");
    $user = mysqli_fetch_assoc($check);
    
    if ($user['role'] == 'superadmin') {
        $_SESSION['error'] = "SuperAdminni o'chirib bo'lmaydi!";
    } else {
        $query = "DELETE FROM users WHERE id=$id";
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Admin o'chirildi!";
        } else {
            $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
        }
    }
    header('Location: superadmin.php');
    exit();
}

// Maktablarni olish
$schools_query = "SELECT * FROM schools WHERE deleted_at IS NULL ORDER BY name";
$schools = mysqli_query($conn, $schools_query);

// Adminlarni olish
$admins_query = "SELECT u.*, s.name as school_name 
                 FROM users u 
                 LEFT JOIN schools s ON u.school_id = s.id 
                 WHERE u.role = 'admin' 
                 ORDER BY s.name, u.full_name";
$admins = mysqli_query($conn, $admins_query);
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperAdmin - Maktab kutubxonalari</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .superadmin-container {
            padding: 20px;
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 10px;
        }
        
        .tab {
            padding: 10px 20px;
            background: #f0f0f0;
            border: none;
            border-radius: 5px 5px 0 0;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .tab.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .card h3 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
        }
        
        .btn-add {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 20px;
        }
        
        .btn-edit {
            background: #ffc107;
            color: #333;
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            margin-right: 5px;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .school-badge {
            background: #17a2b8;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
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
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-crown"></i>
                <h3>SuperAdmin Panel</h3>
                <p>Maktab kutubxonalari</p>
            </div>
            
            <ul class="sidebar-menu">
                <li class="active">
                    <a href="superadmin.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-home"></i> Boshqaruv paneli
                    </a>
                </li>
                <li>
                    <a href="logout.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-sign-out-alt"></i> Chiqish
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Asosiy kontent -->
        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-crown"></i> SuperAdmin Panel</h1>
                <div class="user-info">
                    <span>
                        <i class="fas fa-user"></i>
                        <?php echo $_SESSION['full_name']; ?>
                    </span>
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Chiqish
                    </a>
                </div>
            </div>
            
            <div class="content-area">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Statistika -->
                <div class="stats-grid">
                    <?php
                    $total_schools = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM schools WHERE deleted_at IS NULL"));
                    $total_admins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='admin'"));
                    $total_books = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM books"));
                    $total_members = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM members"));
                    ?>
                    <div class="stat-card">
                        <h4>Maktablar</h4>
                        <div class="number"><?php echo $total_schools['count']; ?></div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                        <h4>Adminlar</h4>
                        <div class="number"><?php echo $total_admins['count']; ?></div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);">
                        <h4>Kitoblar</h4>
                        <div class="number"><?php echo $total_books['count']; ?></div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);">
                        <h4>O'quvchilar</h4>
                        <div class="number"><?php echo $total_members['count']; ?></div>
                    </div>
                </div>
                
                <!-- Tabs -->
                <div class="tabs">
                    <button class="tab active" onclick="showTab('schools')">Maktablar</button>
                    <button class="tab" onclick="showTab('admins')">Adminlar</button>
                </div>
                
                <!-- Maktablar tab -->
                <div id="schools" class="tab-content active">
                    <button class="btn-add" onclick="openSchoolModal()">
                        <i class="fas fa-plus"></i> Yangi maktab qo'shish
                    </button>
                    
                    <div class="card">
                        <h3>Maktablar ro'yxati</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Maktab nomi</th>
                                    <th>Manzil</th>
                                    <th>Telefon</th>
                                    <th>Email</th>
                                    <th>Adminlar</th>
                                    <th>Amallar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $i = 1;
                                mysqli_data_seek($schools, 0);
                                while ($school = mysqli_fetch_assoc($schools)): 
                                    $admin_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE school_id = " . $school['id'] . " AND role='admin'"));
                                ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($school['name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($school['address'] ?: '-'); ?></td>
                                        <td><?php echo htmlspecialchars($school['phone'] ?: '-'); ?></td>
                                        <td><?php echo htmlspecialchars($school['email'] ?: '-'); ?></td>
                                        <td><span class="school-badge"><?php echo $admin_count['count']; ?></span></td>
                                        <td>
                                            <button class="btn-edit" onclick='editSchool(<?php echo json_encode($school); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="superadmin.php?delete_school=<?php echo $school['id']; ?>" 
                                               class="btn-delete" 
                                               onclick="return confirm('Bu maktabni o\'chirishni xohlaysizmi?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Adminlar tab -->
                <div id="admins" class="tab-content">
                    <button class="btn-add" onclick="openAdminModal()">
                        <i class="fas fa-plus"></i> Yangi admin qo'shish
                    </button>
                    
                    <div class="card">
                        <h3>Adminlar ro'yxati</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Maktab</th>
                                    <th>Admin ismi</th>
                                    <th>Username</th>
                                    <th>Parol</th>
                                    <th>Amallar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $j = 1;
                                mysqli_data_seek($admins, 0);
                                while ($admin = mysqli_fetch_assoc($admins)): 
                                ?>
                                    <tr>
                                        <td><?php echo $j++; ?></td>
                                        <td><span class="school-badge"><?php echo htmlspecialchars($admin['school_name'] ?: '-'); ?></span></td>
                                        <td><?php echo htmlspecialchars($admin['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($admin['username']); ?></td>
                                        <td>
                                            <button class="btn-edit" onclick="openPasswordModal(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['full_name']); ?>')">
                                                <i class="fas fa-key"></i> Parolni o'zgartirish
                                            </button>
                                        </td>
                                        <td>
                                            <a href="superadmin.php?delete_admin=<?php echo $admin['id']; ?>" 
                                               class="btn-delete" 
                                               onclick="return confirm('Bu adminni o\'chirishni xohlaysizmi?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Maktab qo'shish/tahrirlash modal -->
    <div id="schoolModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeSchoolModal()">&times;</span>
            <h2 id="schoolModalTitle"><i class="fas fa-school"></i> Yangi maktab qo'shish</h2>
            
            <form method="POST" id="schoolForm">
                <input type="hidden" name="id" id="school_id">
                
                <div class="form-group">
                    <label>Maktab nomi *</label>
                    <input type="text" name="name" id="school_name" required placeholder="Masalan: 1-maktab">
                </div>
                
                <div class="form-group">
                    <label>Manzil</label>
                    <textarea name="address" id="school_address" rows="2" placeholder="Maktab manzili"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Telefon</label>
                    <input type="text" name="phone" id="school_phone" placeholder="+998 00 000 00 00">
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="school_email" placeholder="maktab@example.com">
                </div>
                
                <button type="submit" name="add_school" id="schoolSubmitBtn" class="btn">Saqlash</button>
            </form>
        </div>
    </div>
    
    <!-- Admin qo'shish modal -->
    <div id="adminModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAdminModal()">&times;</span>
            <h2><i class="fas fa-user-plus"></i> Yangi admin qo'shish</h2>
            
            <form method="POST">
                <div class="form-group">
                    <label>Maktab *</label>
                    <select name="school_id" required>
                        <option value="">Maktabni tanlang</option>
                        <?php 
                        mysqli_data_seek($schools, 0);
                        while ($school = mysqli_fetch_assoc($schools)): 
                        ?>
                            <option value="<?php echo $school['id']; ?>"><?php echo htmlspecialchars($school['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Admin ismi *</label>
                    <input type="text" name="full_name" required placeholder="To'liq ismi">
                </div>
                
                <div class="form-group">
                    <label>Username (login) *</label>
                    <input type="text" name="username" required placeholder="maktab_admin">
                </div>
                
                <div class="form-group">
                    <label>Parol *</label>
                    <input type="text" name="password" required placeholder="Admin paroli" value="<?php echo 'Admin' . rand(1000, 9999); ?>">
                    <small>Parolni o'zingiz yarating yoki avtomatik yaratilganidan foydalaning</small>
                </div>
                
                <button type="submit" name="add_admin" class="btn">Admin qo'shish</button>
            </form>
        </div>
    </div>
    
    <!-- Parol o'zgartirish modal -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closePasswordModal()">&times;</span>
            <h2><i class="fas fa-key"></i> Admin parolini o'zgartirish</h2>
            
            <form method="POST">
                <input type="hidden" name="user_id" id="password_user_id">
                
                <div class="form-group">
                    <label>Admin</label>
                    <input type="text" id="password_admin_name" readonly style="background: #f0f0f0;">
                </div>
                
                <div class="form-group">
                    <label>Yangi parol *</label>
                    <input type="text" name="new_password" id="new_password" required placeholder="Yangi parol">
                </div>
                
                <button type="submit" name="change_admin_password" class="btn">Parolni o'zgartirish</button>
            </form>
        </div>
    </div>
    
    <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
        
        function openSchoolModal() {
            document.getElementById('schoolModalTitle').innerHTML = '<i class="fas fa-school"></i> Yangi maktab qo\'shish';
            document.getElementById('school_id').value = '';
            document.getElementById('school_name').value = '';
            document.getElementById('school_address').value = '';
            document.getElementById('school_phone').value = '';
            document.getElementById('school_email').value = '';
            document.getElementById('schoolSubmitBtn').name = 'add_school';
            document.getElementById('schoolModal').style.display = 'block';
        }
        
        function editSchool(school) {
            document.getElementById('schoolModalTitle').innerHTML = '<i class="fas fa-edit"></i> Maktabni tahrirlash';
            document.getElementById('school_id').value = school.id;
            document.getElementById('school_name').value = school.name;
            document.getElementById('school_address').value = school.address || '';
            document.getElementById('school_phone').value = school.phone || '';
            document.getElementById('school_email').value = school.email || '';
            document.getElementById('schoolSubmitBtn').name = 'edit_school';
            document.getElementById('schoolModal').style.display = 'block';
        }
        
        function closeSchoolModal() {
            document.getElementById('schoolModal').style.display = 'none';
        }
        
        function openAdminModal() {
            document.getElementById('adminModal').style.display = 'block';
        }
        
        function closeAdminModal() {
            document.getElementById('adminModal').style.display = 'none';
        }
        
        function openPasswordModal(userId, adminName) {
            document.getElementById('password_user_id').value = userId;
            document.getElementById('password_admin_name').value = adminName;
            document.getElementById('new_password').value = 'Admin' + Math.floor(Math.random() * 9000 + 1000);
            document.getElementById('passwordModal').style.display = 'block';
        }
        
        function closePasswordModal() {
            document.getElementById('passwordModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>