<?php
require_once 'includes/config.php';

// Kirilmagan bo'lsa, login sahifasiga yuborish
if (!isLoggedIn()) {
    redirect('login.php');
}

// SuperAdmin bo'lsa superadmin panelga yuborish
if ($_SESSION['user_role'] == 'superadmin') {
    redirect('superadmin.php');
}

// Admin uchun school_id mavjudligini tekshirish
if (!isset($_SESSION['school_id']) || empty($_SESSION['school_id'])) {
    setError("Sizning profilingiz maktabga bog'lanmagan. Iltimos, SuperAdmin bilan bog'lanishingiz kerak!");
    redirect('logout.php');
    exit();
}

$school_id = $_SESSION['school_id'];
// O'quvchi qo'shish
if (isset($_POST['add_member'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $class = mysqli_real_escape_string($conn, $_POST['class']);
    $section = mysqli_real_escape_string($conn, $_POST['section']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    
    // Unikal member ID yaratish
    $member_id = 'S' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    $query = "INSERT INTO members (school_id, full_name, class, section, phone, address, member_id) 
              VALUES ($school_id, '$full_name', '$class', '$section', '$phone', '$address', '$member_id')";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "O'quvchi muvaffaqiyatli qo'shildi! ID: " . $member_id;
    } else {
        $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
    }
    header('Location: members.php');
    exit();
}

// O'quvchi tahrirlash
if (isset($_POST['edit_member'])) {
    $id = (int)$_POST['id'];
    
    // O'quvchi shu maktabga tegishli ekanligini tekshirish
    $check = mysqli_query($conn, "SELECT * FROM members WHERE id = $id AND school_id = $school_id");
    if (mysqli_num_rows($check) == 0) {
        $_SESSION['error'] = "Bu o'quvchi sizning maktabingizga tegishli emas!";
        header('Location: members.php');
        exit();
    }
    
    // Aktiv ijaralarni tekshirish
    $check_active = "SELECT COUNT(*) as count FROM loans WHERE member_id = $id AND status = 'active'";
    $check_result = mysqli_query($conn, $check_active);
    $active = mysqli_fetch_assoc($check_result);
    
    if ($active['count'] > 0) {
        $_SESSION['error'] = "Bu o'quvchining aktiv ijaralari bor, tahrirlab bo'lmaydi!";
        header('Location: members.php');
        exit();
    }
    
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $class = mysqli_real_escape_string($conn, $_POST['class']);
    $section = mysqli_real_escape_string($conn, $_POST['section']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    
    $query = "UPDATE members SET 
              full_name='$full_name', 
              class='$class',
              section='$section',
              phone='$phone', 
              address='$address' 
              WHERE id=$id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "O'quvchi ma'lumotlari muvaffaqiyatli tahrirlandi!";
    } else {
        $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
    }
    header('Location: members.php');
    exit();
}

// O'quvchini savatchaga tashlash (soft delete)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // O'quvchi shu maktabga tegishli ekanligini tekshirish
    $check = mysqli_query($conn, "SELECT * FROM members WHERE id = $id AND school_id = $school_id");
    if (mysqli_num_rows($check) == 0) {
        $_SESSION['error'] = "Bu o'quvchi sizning maktabingizga tegishli emas!";
        header('Location: members.php');
        exit();
    }
    
    $member = mysqli_fetch_assoc($check);
    
    // AKTIV ijaralarni tekshirish (status = 'active')
    $check_active_query = "SELECT l.*, b.title as book_title, b.author 
                          FROM loans l 
                          JOIN books b ON l.book_id = b.id 
                          WHERE l.member_id = $id AND l.status = 'active'";
    $check_active_result = mysqli_query($conn, $check_active_query);
    $active_count = mysqli_num_rows($check_active_result);
    
    if ($active_count > 0) {
        // Aktiv ijarasi bor - o'chirib bo'lmaydi, batafsil xabar
        $message = "<strong>" . htmlspecialchars($member['full_name']) . "</strong> o'quvchisini savatchaga tashlab bo'lmaydi!<br>";
        $message .= "Bu o'quvchida hozirda <strong>" . $active_count . "</strong> ta kitob ijarada:<br><br>";
        
        $message .= "<ul style='text-align: left; margin-left: 20px;'>";
        while ($loan = mysqli_fetch_assoc($check_active_result)) {
            $return_date = date('d.m.Y', strtotime($loan['return_date']));
            $message .= "<li>• <strong>" . htmlspecialchars($loan['book_title']) . "</strong> - " . htmlspecialchars($loan['author']) . " (Qaytarish: " . $return_date . ")</li>";
        }
        $message .= "</ul><br>";
        $message .= "Iltimos, avval kitoblarni qaytarib oling!";
        
        $_SESSION['error'] = $message;
    } else {
        // Aktiv ijarasi yo'q - savatchaga tashlash
        $query = "UPDATE members SET deleted_at = NOW() WHERE id = $id";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "O'quvchi savatchaga tashlandi!";
        } else {
            $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
        }
    }
    
    header('Location: members.php');
    exit();
}

// O'quvchilarni olish (faqat o'chirilmaganlar - deleted_at NULL)
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$class_filter = isset($_GET['class']) ? mysqli_real_escape_string($conn, $_GET['class']) : '';

$query = "SELECT m.*, 
          (SELECT COUNT(*) FROM loans WHERE member_id = m.id) as total_loans,
          (SELECT COUNT(*) FROM loans WHERE member_id = m.id AND status = 'active') as active_loans
          FROM members m 
          WHERE m.school_id = $school_id AND m.deleted_at IS NULL";

if (!empty($search)) {
    $query .= " AND (full_name LIKE '%$search%' OR phone LIKE '%$search%' OR member_id LIKE '%$search%')";
}
if (!empty($class_filter)) {
    $query .= " AND class = '$class_filter'";
}
$query .= " ORDER BY class ASC, full_name ASC";

$members_result = mysqli_query($conn, $query);

// Sinf ro'yxatini olish
$classes_query = "SELECT DISTINCT class FROM members WHERE school_id = $school_id AND class != '' AND deleted_at IS NULL ORDER BY class";
$classes_result = mysqli_query($conn, $classes_query);
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>O'quvchilar - Maktab kutubxonasi</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Modal oyna stillari */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            overflow-y: auto;
            padding: 20px;
        }

        .modal-content {
            background-color: white;
            margin: 30px auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 550px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            animation: slideDown 0.3s ease;
            position: relative;
            max-height: calc(100vh - 60px);
            overflow-y: auto;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            padding: 20px 25px;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-header .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
            line-height: 1;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .modal-header .close:hover {
            transform: scale(1.1);
            background-color: rgba(255, 255, 255, 0.2);
        }

        .modal-body {
            padding: 25px;
        }

        .modal-footer {
            padding: 20px 25px;
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
            border-radius: 0 0 15px 15px;
            position: sticky;
            bottom: 0;
            z-index: 10;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn-save, .btn-cancel {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 120px;
            justify-content: center;
        }

        .btn-save {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
        }

        .btn-cancel:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .modal-body .form-group {
            margin-bottom: 20px;
        }

        .modal-body .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #495057;
            font-weight: 500;
            font-size: 14px;
        }

        .modal-body .form-group label i {
            margin-right: 5px;
            color: #28a745;
        }

        .modal-body .form-group input,
        .modal-body .form-group textarea,
        .modal-body .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            box-sizing: border-box;
            font-family: inherit;
        }

        .modal-body .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .modal-body .form-group input:focus,
        .modal-body .form-group textarea:focus,
        .modal-body .form-group select:focus {
            outline: none;
            border-color: #28a745;
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
        }

        .row {
            display: flex;
            gap: 15px;
        }

        .row .form-group {
            flex: 1;
        }

        @media (max-width: 576px) {
            .modal {
                padding: 10px;
            }
            
            .modal-content {
                margin: 10px auto;
                width: 100%;
                max-height: calc(100vh - 20px);
            }
            
            .modal-header {
                padding: 15px 20px;
            }
            
            .modal-header h2 {
                font-size: 1.2rem;
            }
            
            .modal-body {
                padding: 20px;
            }
            
            .modal-footer {
                padding: 15px 20px;
                flex-direction: column;
            }
            
            .btn-save, .btn-cancel {
                width: 100%;
                min-width: auto;
            }
            
            .row {
                flex-direction: column;
                gap: 0;
            }
        }

        /* Asosiy stillar */
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .btn-edit, .btn-delete {
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-edit {
            background-color: #28a745;
            color: white;
        }
        
        .btn-edit:hover {
            background-color: #218838;
        }
        
        .btn-delete {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background-color: #c82333;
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
        
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }
        
        .filter-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .filter-section input,
        .filter-section select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 3px;
            flex: 1;
            min-width: 200px;
        }
        
        .member-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
            background: #e9ecef;
            color: #495057;
        }
        
        .class-badge {
            background: #17a2b8;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        
        .loan-count {
            font-size: 12px;
            color: #6c757d;
        }
        
        .active-loan {
            color: #dc3545;
            font-weight: bold;
        }
        
        /* Xabar stillari */
        .alert {
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            position: relative;
            animation: slideIn 0.3s ease;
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
        
        .alert i {
            margin-right: 10px;
            font-size: 20px;
        }
        
        .alert ul {
            margin-top: 10px;
            margin-bottom: 5px;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .btn-disabled {
            opacity: 0.5;
            cursor: not-allowed !important;
            pointer-events: none;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .trash-link {
            display: inline-block;
            margin-left: 20px;
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
        }
        .trash-link:hover {
            background: #5a6268;
        }
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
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
                <li class="active">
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
                <li>
                    <a href="change_password.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                        <i class="fas fa-key"></i> Parolni o'zgartirish
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Asosiy kontent -->
        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-users"></i> O'quvchilar ro'yxati</h1>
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
                        <i class="fas fa-check-circle"></i> 
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> 
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Qo'shish tugmasi va Savatcha linki -->
                <div class="header-actions">
                    <button class="btn-add" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Yangi o'quvchi qo'shish
                    </button>
                    <a href="trash.php?type=members" class="trash-link">
                        <i class="fas fa-trash"></i> Savatcha (o'chirilgan o'quvchilar)
                    </a>
                </div>
                
                <!-- Qidiruv va filtr qismi -->
                <div class="filter-section">
                    <form method="GET" style="display: flex; gap: 10px; width: 100%; flex-wrap: wrap;">
                        <input type="text" name="search" placeholder="Qidirish (ism, telefon, ID)" 
                               value="<?php echo htmlspecialchars($search); ?>">
                        
                        <select name="class">
                            <option value="">Barcha sinflar</option>
                            <?php 
                            mysqli_data_seek($classes_result, 0);
                            while ($class = mysqli_fetch_assoc($classes_result)): 
                            ?>
                                <option value="<?php echo $class['class']; ?>" 
                                    <?php echo $class_filter == $class['class'] ? 'selected' : ''; ?>>
                                    <?php echo $class['class']; ?>-sinf
                                </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <button type="submit" class="btn" style="width: auto; padding: 8px 20px; background: #28a745;">
                            <i class="fas fa-search"></i> Qidirish
                        </button>
                        
                        <a href="members.php" class="btn" style="width: auto; padding: 8px 20px; background: #6c757d;">
                            <i class="fas fa-redo"></i> Tozalash
                        </a>
                    </form>
                </div>
                
               <!-- O'quvchilar jadvali -->
<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>ID</th>
                <th>O'quvchi ismi</th>
                <th>Sinf</th>
                <th>Telefon</th>
                <th>Manzil</th>
                <th>Ijaralar</th>
                <th>Qo'shilgan</th>
                <th>Amallar</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // members_result mavjudligini va natija borligini tekshirish
            if (isset($members_result) && $members_result && mysqli_num_rows($members_result) > 0):
                $i = 1;
                while ($member = mysqli_fetch_assoc($members_result)):
                    // Har bir o'quvchi uchun aktiv ijaralarni tekshirish
                    $check_active_query = "SELECT COUNT(*) as count FROM loans WHERE member_id = " . $member['id'] . " AND status = 'active'";
                    $check_active_result = mysqli_query($conn, $check_active_query);
                    
                    // Xatolik bo'lmasa va natija bo'lsa
                    if ($check_active_result) {
                        $active_count = mysqli_fetch_assoc($check_active_result);
                        $has_active = ($active_count['count'] > 0);
                    } else {
                        $has_active = false;
                    }
            ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td>
                            <span class="member-badge">
                                <?php echo htmlspecialchars($member['member_id'] ?? ''); ?>
                            </span>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($member['full_name'] ?? ''); ?></strong>
                        </td>
                        <td>
                            <span class="class-badge">
                                <?php 
                                if (!empty($member['class'])) {
                                    echo htmlspecialchars($member['class']) . '-' . htmlspecialchars($member['section'] ?? '');
                                } else {
                                    echo '-';
                                }
                                ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($member['phone'])): ?>
                                <?php echo htmlspecialchars($member['phone']); ?>
                            <?php else: ?>
                                <span class="loan-count">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($member['address'])): ?>
                                <?php echo htmlspecialchars(substr($member['address'], 0, 20)) . '...'; ?>
                            <?php else: ?>
                                <span class="loan-count">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="member-badge">
                                Jami: <?php echo $member['total_loans'] ?? 0; ?>
                            </span>
                            <?php if (($member['active_loans'] ?? 0) > 0): ?>
                                <br>
                                <span class="active-loan">
                                    <i class="fas fa-exclamation-circle"></i>
                                    Aktiv: <?php echo $member['active_loans'] ?? 0; ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d.m.Y', strtotime($member['created_at'] ?? 'now')); ?></td>
                        <td class="action-buttons">
                            <!-- Tahrirlash tugmasi - aktiv ijarasi bo'lsa disabled -->
                            <?php if (($member['active_loans'] ?? 0) > 0): ?>
                                <button class="btn-edit btn-disabled" 
                                        title="Bu o'quvchining aktiv ijaralari bor, tahrirlab bo'lmaydi" disabled>
                                    <i class="fas fa-edit"></i>
                                </button>
                            <?php else: ?>
                                <button class="btn-edit" 
                                        onclick="editMember(
                                            <?php echo $member['id'] ?? 0; ?>,
                                            '<?php echo addslashes(htmlspecialchars($member['full_name'] ?? '')); ?>',
                                            '<?php echo addslashes(htmlspecialchars($member['class'] ?? '')); ?>',
                                            '<?php echo addslashes(htmlspecialchars($member['section'] ?? '')); ?>',
                                            '<?php echo addslashes(htmlspecialchars($member['phone'] ?? '')); ?>',
                                            '<?php echo addslashes(htmlspecialchars($member['address'] ?? '')); ?>'
                                        )">
                                    <i class="fas fa-edit"></i>
                                </button>
                            <?php endif; ?>
                            
                            <!-- O'chirish tugmasi - savatchaga tashlash -->
                            <?php if (($member['active_loans'] ?? 0) > 0): ?>
                                <button class="btn-delete btn-disabled" 
                                        title="Bu o'quvchining aktiv ijaralari bor, savatchaga tashlab bo'lmaydi" disabled>
                                    <i class="fas fa-trash"></i>
                                </button>
                            <?php else: ?>
                                <a href="members.php?delete=<?php echo $member['id'] ?? 0; ?>" 
                                   class="btn-delete" 
                                   onclick="return confirm('Bu o\'quvchini savatchaga tashlashni xohlaysizmi?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php 
                endwhile;
            else:
                ?>
                <tr>
                    <td colspan="9" style="text-align: center; padding: 50px;">
                        <i class="fas fa-users" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                        <p>Hali o'quvchilar mavjud emas</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
    
    <!-- Qo'shish modal oynasi -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-plus"></i> Yangi o'quvchi qo'shish</h2>
                <span class="close" onclick="closeAddModal()">&times;</span>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="members.php">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> O'quvchining to'liq ismi *</label>
                        <input type="text" name="full_name" id="add_full_name" required 
                               placeholder="Familiya Ism Sharif">
                    </div>
                    
                    <div class="row">
                        <div class="form-group">
                            <label><i class="fas fa-graduation-cap"></i> Sinf *</label>
                            <select name="class" id="add_class" required>
                                <option value="">Sinfni tanlang</option>
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                                <option value="4">4</option>
                                <option value="5">5</option>
                                <option value="6">6</option>
                                <option value="7">7</option>
                                <option value="8">8</option>
                                <option value="9">9</option>
                                <option value="10">10</option>
                                <option value="11">11</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-font"></i> Harf</label>
                            <select name="section" id="add_section">
                                <option value="">Tanlang</option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="V">V</option>
                                <option value="G">G</option>
                                <option value="D">D</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Telefon raqami</label>
                        <input type="text" name="phone" id="add_phone" 
                               placeholder="+998 90 123 45 67">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Yashash manzili</label>
                        <textarea name="address" id="add_address" rows="3" 
                                  placeholder="O'quvchining yashash manzili"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <p style="font-size: 13px; color: #6c757d; background: #f8f9fa; padding: 10px; border-radius: 5px;">
                            <i class="fas fa-id-card"></i> 
                            O'quvchi ID avtomatik ravishda yaratiladi (S20240001 ko'rinishida)
                        </p>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeAddModal()">
                            <i class="fas fa-times"></i> Bekor qilish
                        </button>
                        <button type="submit" name="add_member" class="btn-save">
                            <i class="fas fa-save"></i> Saqlash
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Tahrirlash modal oynasi -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-edit"></i> O'quvchi ma'lumotlarini tahrirlash</h2>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="members.php">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> O'quvchining to'liq ismi *</label>
                        <input type="text" name="full_name" id="edit_full_name" required>
                    </div>
                    
                    <div class="row">
                        <div class="form-group">
                            <label><i class="fas fa-graduation-cap"></i> Sinf *</label>
                            <select name="class" id="edit_class" required>
                                <option value="">Sinfni tanlang</option>
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                                <option value="4">4</option>
                                <option value="5">5</option>
                                <option value="6">6</option>
                                <option value="7">7</option>
                                <option value="8">8</option>
                                <option value="9">9</option>
                                <option value="10">10</option>
                                <option value="11">11</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-font"></i> Harf</label>
                            <select name="section" id="edit_section">
                                <option value="">Tanlang</option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="V">V</option>
                                <option value="G">G</option>
                                <option value="D">D</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Telefon raqami</label>
                        <input type="text" name="phone" id="edit_phone">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Yashash manzili</label>
                        <textarea name="address" id="edit_address" rows="3"></textarea>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeEditModal()">
                            <i class="fas fa-times"></i> Bekor qilish
                        </button>
                        <button type="submit" name="edit_member" class="btn-save">
                            <i class="fas fa-save"></i> Yangilash
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
    // Qo'shish modalini ochish
    function openAddModal() {
        document.getElementById('addModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
    
    function closeAddModal() {
        document.getElementById('addModal').style.display = 'none';
        document.body.style.overflow = 'auto';
        document.getElementById('add_full_name').value = '';
        document.getElementById('add_class').value = '';
        document.getElementById('add_section').value = '';
        document.getElementById('add_phone').value = '';
        document.getElementById('add_address').value = '';
    }
    
    // Tahrirlash funksiyasi
    function editMember(id, full_name, class_val, section, phone, address) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_full_name').value = full_name;
        document.getElementById('edit_class').value = class_val;
        document.getElementById('edit_section').value = section;
        document.getElementById('edit_phone').value = phone;
        document.getElementById('edit_address').value = address;
        
        document.getElementById('editModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
    
    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    // Modalni yopish (tashqariga bosilganda)
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }
    
    // Escape tugmasi
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeAddModal();
            closeEditModal();
        }
    });
    </script>
</body>
</html>