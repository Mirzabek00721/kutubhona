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

// Kitobni ijaraga berish
if (isset($_POST['add_loan'])) {
    $book_id = (int)$_POST['book_id'];
    $member_id = (int)$_POST['member_id'];
    $loan_date = mysqli_real_escape_string($conn, $_POST['loan_date']);
    $return_date = mysqli_real_escape_string($conn, $_POST['return_date']);
    
    // Kitob mavjudligini va shu maktabga tegishli ekanligini tekshirish
    $book_check = mysqli_query($conn, "SELECT * FROM books WHERE id = $book_id AND school_id = $school_id AND available_quantity > 0 AND deleted_at IS NULL");
    if (mysqli_num_rows($book_check) == 0) {
        setError("Kitob mavjud emas yoki hammasi ijarada!");
        redirect('loans.php');
    }
    
    // O'quvchi mavjudligini va shu maktabga tegishli ekanligini tekshirish
    $member_check = mysqli_query($conn, "SELECT * FROM members WHERE id = $member_id AND school_id = $school_id AND deleted_at IS NULL");
    if (mysqli_num_rows($member_check) == 0) {
        setError("O'quvchi topilmadi!");
        redirect('loans.php');
    }
    
    // Ijarani qo'shish
    $query = "INSERT INTO loans (school_id, book_id, member_id, loan_date, return_date, status) 
              VALUES ($school_id, $book_id, $member_id, '$loan_date', '$return_date', 'active')";
    
    if (mysqli_query($conn, $query)) {
        // Kitobning available_quantity ni kamaytirish
        mysqli_query($conn, "UPDATE books SET available_quantity = available_quantity - 1 WHERE id = $book_id");
        setSuccess("Kitob muvaffaqiyatli ijaraga berildi!");
    } else {
        setError("Xatolik: " . mysqli_error($conn));
    }
    redirect('loans.php');
}

// Kitobni qaytarish
if (isset($_GET['return'])) {
    $loan_id = (int)$_GET['return'];
    
    // Ijara ma'lumotlarini olish va shu maktabga tegishli ekanligini tekshirish
    $loan_query = mysqli_query($conn, "SELECT * FROM loans WHERE id = $loan_id AND school_id = $school_id");
    
    if ($loan_query && mysqli_num_rows($loan_query) > 0) {
        $loan = mysqli_fetch_assoc($loan_query);
        
        // Ijara statusini o'zgartirish
        $update_loan = mysqli_query($conn, "UPDATE loans SET status = 'returned' WHERE id = $loan_id");
        
        // Kitob sonini qaytarish
        if ($update_loan && $loan['book_id']) {
            mysqli_query($conn, "UPDATE books SET available_quantity = available_quantity + 1 WHERE id = " . $loan['book_id']);
            setSuccess("Kitob muvaffaqiyatli qaytarildi!");
        } else {
            setError("Xatolik yuz berdi!");
        }
    } else {
        setError("Ijara topilmadi yoki sizning maktabingizga tegishli emas!");
    }
    
    redirect('loans.php');
}

// Ijarani o'chirish (faqat returned bo'lganlar)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    $query = "DELETE FROM loans WHERE id = $id AND school_id = $school_id AND status = 'returned'";
    if (mysqli_query($conn, $query)) {
        setSuccess("Ijara yozuvi o'chirildi!");
    } else {
        setError("Xatolik: " . mysqli_error($conn));
    }
    redirect('loans.php');
}

// Filtrlar
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Ijaralarni olish
$query = "SELECT l.*, 
          b.title as book_title, b.author as book_author,
          m.full_name as member_name, m.class, m.section, m.member_id
          FROM loans l 
          LEFT JOIN books b ON l.book_id = b.id 
          LEFT JOIN members m ON l.member_id = m.id 
          WHERE l.school_id = $school_id";

if (!empty($status_filter)) {
    $query .= " AND l.status = '$status_filter'";
}

if (!empty($search)) {
    $query .= " AND (b.title LIKE '%$search%' OR m.full_name LIKE '%$search%' OR m.member_id LIKE '%$search%')";
}

$query .= " ORDER BY l.loan_date DESC";

// So'rovni bajarish va xatolikni tekshirish
$loans_result = mysqli_query($conn, $query);
if (!$loans_result) {
    error_log("SQL Xatolik loans.php (asosiy so'rov): " . mysqli_error($conn) . " - So'rov: " . $query);
    $loans_result = false;
}

// Kitoblar ro'yxati (ijara uchun) - faqat shu maktabning kitoblari (o'chirilmaganlar)
$books_query = "SELECT * FROM books WHERE school_id = $school_id AND available_quantity > 0 AND deleted_at IS NULL ORDER BY title";
$books_result = mysqli_query($conn, $books_query);
if (!$books_result) {
    error_log("SQL Xatolik loans.php (kitoblar): " . mysqli_error($conn) . " - So'rov: " . $books_query);
    $books_result = false;
}

// O'quvchilar ro'yxati - faqat shu maktabning o'quvchilari (o'chirilmaganlar)
$members_query = "SELECT * FROM members WHERE school_id = $school_id AND deleted_at IS NULL ORDER BY full_name";
$members_result = mysqli_query($conn, $members_query);
if (!$members_result) {
    error_log("SQL Xatolik loans.php (o'quvchilar): " . mysqli_error($conn) . " - So'rov: " . $members_query);
    $members_result = false;
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ijaralar - Maktab kutubxonasi</title>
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
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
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
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
            color: white;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.4);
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
            color: #17a2b8;
        }

        .modal-body .form-group select,
        .modal-body .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            box-sizing: border-box;
        }

        .modal-body .form-group select:focus,
        .modal-body .form-group input:focus {
            outline: none;
            border-color: #17a2b8;
            box-shadow: 0 0 0 3px rgba(23, 162, 184, 0.1);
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
        
        .btn-return, .btn-delete {
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-return {
            background-color: #28a745;
            color: white;
        }
        
        .btn-return:hover {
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
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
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
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.4);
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
        
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-active {
            background: #ffc107;
            color: #333;
        }
        
        .status-returned {
            background: #28a745;
            color: white;
        }
        
        .overdue {
            background: #dc3545;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .info-text {
            font-size: 13px;
            color: #6c757d;
            margin-top: 5px;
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
        
        .btn-disabled {
            opacity: 0.5;
            cursor: not-allowed !important;
            pointer-events: none;
        }
        
        .book-deleted, .member-deleted {
            color: #999;
            font-style: italic;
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
                <li class="active">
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
                <h1><i class="fas fa-hand-holding-heart"></i> Ijaralar</h1>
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
                <?php displayMessages(); ?>
                
                <!-- Ijara berish tugmasi -->
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Yangi ijara
                </button>
                
                <!-- Filtr qismi -->
                <div class="filter-section">
                    <form method="GET" style="display: flex; gap: 10px; width: 100%; flex-wrap: wrap;">
                        <input type="text" name="search" placeholder="Qidirish (kitob, o'quvchi, ID)" 
                               value="<?php echo htmlspecialchars($search); ?>">
                        
                        <select name="status">
                            <option value="">Barcha holatlar</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Aktiv</option>
                            <option value="returned" <?php echo $status_filter == 'returned' ? 'selected' : ''; ?>>Qaytarilgan</option>
                        </select>
                        
                        <button type="submit" class="btn" style="width: auto; padding: 8px 20px; background: #17a2b8;">
                            <i class="fas fa-filter"></i> Filtr
                        </button>
                        
                        <a href="loans.php" class="btn" style="width: auto; padding: 8px 20px; background: #6c757d;">
                            <i class="fas fa-redo"></i> Tozalash
                        </a>
                    </form>
                </div>
                
                <!-- Ijaralar jadvali -->
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Kitob</th>
                                <th>O'quvchi</th>
                                <th>Sinf</th>
                                <th>Berilgan sana</th>
                                <th>Qaytarish sanasi</th>
                                <th>Holati</th>
                                <th>Amallar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // loans_result mavjudligini va natija borligini tekshirish
                            if ($loans_result && mysqli_num_rows($loans_result) > 0):
                                $i = 1;
                                while ($loan = mysqli_fetch_assoc($loans_result)):
                                    $today = date('Y-m-d');
                                    $is_overdue = ($loan['status'] == 'active' && $loan['return_date'] < $today);
                            ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td>
                                            <?php if (!empty($loan['book_title'])): ?>
                                                <strong><?php echo htmlspecialchars($loan['book_title']); ?></strong>
                                                <br>
                                                <small><?php echo htmlspecialchars($loan['book_author'] ?? ''); ?></small>
                                            <?php else: ?>
                                                <span class="book-deleted">
                                                    <i class="fas fa-trash"></i> Kitob o'chirilgan
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($loan['member_name'])): ?>
                                                <?php echo htmlspecialchars($loan['member_name']); ?>
                                                <br>
                                                <small>ID: <?php echo htmlspecialchars($loan['member_id'] ?? ''); ?></small>
                                            <?php else: ?>
                                                <span class="member-deleted">
                                                    <i class="fas fa-trash"></i> O'quvchi o'chirilgan
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($loan['class'])): ?>
                                                <span class="status-badge status-active">
                                                    <?php echo htmlspecialchars($loan['class']) . '-' . htmlspecialchars($loan['section'] ?? ''); ?>
                                                </span>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d.m.Y', strtotime($loan['loan_date'])); ?></td>
                                        <td>
                                            <?php echo date('d.m.Y', strtotime($loan['return_date'])); ?>
                                            <?php if ($is_overdue): ?>
                                                <br>
                                                <span class="overdue">
                                                    <i class="fas fa-exclamation-triangle"></i>
                                                    Muddati o'tgan
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($loan['status'] == 'active'): ?>
                                                <span class="status-badge status-active">
                                                    <i class="fas fa-clock"></i> Aktiv
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge status-returned">
                                                    <i class="fas fa-check"></i> Qaytarilgan
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <?php if ($loan['status'] == 'active'): ?>
                                                <a href="?return=<?php echo $loan['id']; ?>" 
                                                   class="btn-return" 
                                                   onclick="return confirm('Kitob qaytarildi?')">
                                                    <i class="fas fa-undo"></i> Qaytarish
                                                </a>
                                            <?php else: ?>
                                                <a href="?delete=<?php echo $loan['id']; ?>" 
                                                   class="btn-delete" 
                                                   onclick="return confirm('Bu yozuvni o\'chirishni xohlaysizmi?')">
                                                    <i class="fas fa-trash"></i> O'chirish
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php 
                                endwhile;
                            else:
                                ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 50px;">
                                        <i class="fas fa-hand-holding-heart" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                                        <p>Hali ijaralar mavjud emas</p>
                                        <?php if ($loans_result === false): ?>
                                            <p style="color: #dc3545; font-size: 14px; margin-top: 10px;">
                                                <i class="fas fa-exclamation-circle"></i> 
                                                Ma'lumotlar bazasida xatolik yuz berdi. Administrator bilan bog'lanishingiz kerak.
                                            </p>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Yangi ijara modal oynasi -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-hand-holding-heart"></i> Kitobni ijaraga berish</h2>
                <span class="close" onclick="closeAddModal()">&times;</span>
            </div>
            
            <div class="modal-body">
                <form method="POST" onsubmit="return validateLoanForm()">
                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Kitob *</label>
                        <select name="book_id" id="book_id" required>
                            <option value="">Kitobni tanlang</option>
                            <?php 
                            if ($books_result && mysqli_num_rows($books_result) > 0):
                                while ($book = mysqli_fetch_assoc($books_result)): 
                            ?>
                                    <option value="<?php echo $book['id']; ?>">
                                        <?php echo htmlspecialchars($book['title']); ?> - 
                                        <?php echo htmlspecialchars($book['author']); ?> 
                                        (mavjud: <?php echo $book['available_quantity']; ?>)
                                    </option>
                            <?php 
                                endwhile;
                            else:
                            ?>
                                <option value="" disabled>📚 Ijaraga berish uchun kitoblar mavjud emas</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user-graduate"></i> O'quvchi *</label>
                        <select name="member_id" id="member_id" required>
                            <option value="">O'quvchini tanlang</option>
                            <?php 
                            if ($members_result && mysqli_num_rows($members_result) > 0):
                                while ($member = mysqli_fetch_assoc($members_result)): 
                            ?>
                                    <option value="<?php echo $member['id']; ?>">
                                        <?php echo htmlspecialchars($member['full_name']); ?> 
                                        (<?php echo $member['class'] ?? ''; ?>-<?php echo $member['section'] ?? ''; ?>)
                                    </option>
                            <?php 
                                endwhile;
                            else:
                            ?>
                                <option value="" disabled>👥 O'quvchilar mavjud emas</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Berilgan sana *</label>
                            <input type="date" name="loan_date" id="loan_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-calendar-check"></i> Qaytarish sanasi *</label>
                            <input type="date" name="return_date" id="return_date" 
                                   value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
                        </div>
                    </div>
                    
                    <div class="info-text">
                        <i class="fas fa-info-circle"></i> 
                        Kitoblar 14 kun muddatga beriladi. Muddati uzaytirish uchun administratorga murojaat qiling.
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeAddModal()">
                            <i class="fas fa-times"></i> Bekor qilish
                        </button>
                        <button type="submit" name="add_loan" class="btn-save">
                            <i class="fas fa-hand-holding-heart"></i> Ijaraga berish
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
            }
        });
        
        // Formani tekshirish
        function validateLoanForm() {
            var book = document.getElementById('book_id');
            var member = document.getElementById('member_id');
            var loan_date = document.getElementById('loan_date');
            var return_date = document.getElementById('return_date');
            
            if (book.value === '') {
                alert('Kitobni tanlang!');
                book.focus();
                return false;
            }
            
            if (member.value === '') {
                alert('O\'quvchini tanlang!');
                member.focus();
                return false;
            }
            
            if (loan_date.value === '') {
                alert('Berilgan sanani kiriting!');
                loan_date.focus();
                return false;
            }
            
            if (return_date.value === '') {
                alert('Qaytarish sanasini kiriting!');
                return_date.focus();
                return false;
            }
            
            // Sana tekshirish
            if (new Date(loan_date.value) > new Date(return_date.value)) {
                alert('Qaytarish sanasi berilgan sanadan keyin bo\'lishi kerak!');
                return_date.focus();
                return false;
            }
            
            return true;
        }
        
        // Qaytarish sanasini avtomatik hisoblash (14 kun)
        document.getElementById('loan_date')?.addEventListener('change', function() {
            var loanDate = new Date(this.value);
            if (loanDate) {
                var returnDate = new Date(loanDate);
                returnDate.setDate(returnDate.getDate() + 14);
                
                var year = returnDate.getFullYear();
                var month = String(returnDate.getMonth() + 1).padStart(2, '0');
                var day = String(returnDate.getDate()).padStart(2, '0');
                
                document.getElementById('return_date').value = year + '-' + month + '-' + day;
            }
        });
    </script>
</body>
</html>