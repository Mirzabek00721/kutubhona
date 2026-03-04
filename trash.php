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

// Kitobni qayta tiklash
if (isset($_GET['restore_book'])) {
    $id = (int)$_GET['restore_book'];
    
    // Kitob shu maktabga tegishli ekanligini tekshirish
    $check = mysqli_query($conn, "SELECT * FROM books WHERE id = $id AND school_id = $school_id");
    if ($check && mysqli_num_rows($check) > 0) {
        $query = "UPDATE books SET deleted_at = NULL WHERE id = $id";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Kitob muvaffaqiyatli qayta tiklandi!";
        } else {
            $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['error'] = "Bu kitob sizning maktabingizga tegishli emas!";
    }
    header('Location: trash.php');
    exit();
}

// O'quvchini qayta tiklash
if (isset($_GET['restore_member'])) {
    $id = (int)$_GET['restore_member'];
    
    // O'quvchi shu maktabga tegishli ekanligini tekshirish
    $check = mysqli_query($conn, "SELECT * FROM members WHERE id = $id AND school_id = $school_id");
    if ($check && mysqli_num_rows($check) > 0) {
        $query = "UPDATE members SET deleted_at = NULL WHERE id = $id";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "O'quvchi muvaffaqiyatli qayta tiklandi!";
        } else {
            $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['error'] = "Bu o'quvchi sizning maktabingizga tegishli emas!";
    }
    header('Location: trash.php');
    exit();
}

// Kitobni butunlay o'chirish
if (isset($_GET['delete_book_permanent'])) {
    $id = (int)$_GET['delete_book_permanent'];
    
    // Kitob shu maktabga tegishli ekanligini tekshirish
    $check = mysqli_query($conn, "SELECT * FROM books WHERE id = $id AND school_id = $school_id");
    if ($check && mysqli_num_rows($check) > 0) {
        mysqli_begin_transaction($conn);
        
        try {
            // Ijaralardagi book_id ni NULL qilish
            $update_loans = "UPDATE loans SET book_id = NULL WHERE book_id = $id";
            mysqli_query($conn, $update_loans);
            
            // Kitobni butunlay o'chirish
            $query = "DELETE FROM books WHERE id = $id";
            if (!mysqli_query($conn, $query)) {
                throw new Exception(mysqli_error($conn));
            }
            
            mysqli_commit($conn);
            $_SESSION['success'] = "Kitob butunlay o'chirildi! Unga tegishli ijaralar tarixi saqlandi.";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error'] = "Xatolik: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Bu kitob sizning maktabingizga tegishli emas!";
    }
    
    header('Location: trash.php');
    exit();
}

// O'quvchini butunlay o'chirish
if (isset($_GET['delete_member_permanent'])) {
    $id = (int)$_GET['delete_member_permanent'];
    
    // O'quvchi shu maktabga tegishli ekanligini tekshirish
    $check = mysqli_query($conn, "SELECT * FROM members WHERE id = $id AND school_id = $school_id");
    if ($check && mysqli_num_rows($check) > 0) {
        mysqli_begin_transaction($conn);
        
        try {
            // Ijaralardagi member_id ni NULL qilish
            $update_loans = "UPDATE loans SET member_id = NULL WHERE member_id = $id";
            mysqli_query($conn, $update_loans);
            
            // O'quvchini butunlay o'chirish
            $query = "DELETE FROM members WHERE id = $id";
            if (!mysqli_query($conn, $query)) {
                throw new Exception(mysqli_error($conn));
            }
            
            mysqli_commit($conn);
            $_SESSION['success'] = "O'quvchi butunlay o'chirildi! Unga tegishli ijaralar tarixi saqlandi.";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error'] = "Xatolik: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Bu o'quvchi sizning maktabingizga tegishli emas!";
    }
    
    header('Location: trash.php');
    exit();
}

// Filtr uchun parametr
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all';

// O'chirilgan kitoblarni olish (faqat shu maktab uchun)
$deleted_books = false;
$books_count = 0;

if ($type_filter == 'all' || $type_filter == 'books') {
    $deleted_books_query = "SELECT * FROM books WHERE school_id = $school_id AND deleted_at IS NOT NULL ORDER BY deleted_at DESC";
    $deleted_books = mysqli_query($conn, $deleted_books_query);
    
    // Xatolikni tekshirish
    if (!$deleted_books) {
        error_log("SQL Xatolik trash.php (kitoblar): " . mysqli_error($conn) . " - So'rov: " . $deleted_books_query);
        $deleted_books = false;
    } else {
        $books_count = mysqli_num_rows($deleted_books);
    }
}

// O'chirilgan o'quvchilarni olish (faqat shu maktab uchun)
$deleted_members = false;
$members_count = 0;

if ($type_filter == 'all' || $type_filter == 'members') {
    $deleted_members_query = "SELECT * FROM members WHERE school_id = $school_id AND deleted_at IS NOT NULL ORDER BY deleted_at DESC";
    $deleted_members = mysqli_query($conn, $deleted_members_query);
    
    // Xatolikni tekshirish
    if (!$deleted_members) {
        error_log("SQL Xatolik trash.php (o'quvchilar): " . mysqli_error($conn) . " - So'rov: " . $deleted_members_query);
        $deleted_members = false;
    } else {
        $members_count = mysqli_num_rows($deleted_members);
    }
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Savatcha - Maktab kutubxonasi</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .trash-container {
            padding: 20px;
        }
        
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-tab {
            padding: 8px 16px;
            background: #f0f0f0;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
        }
        
        .filter-tab.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .restore-btn {
            background: #28a745;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 5px;
            text-decoration: none;
            display: inline-block;
        }
        
        .restore-btn:hover {
            background: #218838;
        }
        
        .delete-permanent-btn {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        
        .delete-permanent-btn:hover {
            background: #c82333;
        }
        
        .section-title {
            margin: 30px 0 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #dc3545;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #333;
        }
        
        .deleted-date {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }
        
        .empty-message {
            text-align: center;
            padding: 50px;
            background: #f8f9fa;
            border-radius: 8px;
            color: #666;
        }
        
        .empty-message i {
            font-size: 64px;
            color: #ccc;
            margin-bottom: 15px;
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
        
        .note {
            font-size: 13px;
            color: #6c757d;
            margin-top: 5px;
            font-style: italic;
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        
        .stats-summary {
            background: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .error-box {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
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
                <li class="active">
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
                <h1><i class="fas fa-trash"></i> Savatcha</h1>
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
                
                <a href="javascript:history.back()" class="back-link">
                    <i class="fas fa-arrow-left"></i> Orqaga
                </a>
                
                <!-- Filtr tabs -->
                <div class="filter-tabs">
                    <a href="trash.php?type=all" class="filter-tab <?php echo $type_filter == 'all' ? 'active' : ''; ?>">
                        <i class="fas fa-trash"></i> Hammasi
                    </a>
                    <a href="trash.php?type=books" class="filter-tab <?php echo $type_filter == 'books' ? 'active' : ''; ?>">
                        <i class="fas fa-book"></i> Kitoblar
                    </a>
                    <a href="trash.php?type=members" class="filter-tab <?php echo $type_filter == 'members' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i> O'quvchilar
                    </a>
                </div>
                
                <!-- Statistika -->
                <div class="stats-summary">
                    <i class="fas fa-chart-bar"></i> 
                    Jami: 
                    <?php if ($type_filter == 'all' || $type_filter == 'books'): ?>
                        <strong><?php echo $books_count; ?></strong> ta kitob, 
                    <?php endif; ?>
                    <?php if ($type_filter == 'all' || $type_filter == 'members'): ?>
                        <strong><?php echo $members_count; ?></strong> ta o'quvchi
                    <?php endif; ?>
                </div>
                
                <!-- Eslatma -->
                <div class="note">
                    <i class="fas fa-info-circle"></i> 
                    Eslatma: Savatchadagi ma'lumotlar qayta tiklanishi mumkin. Butunlay o'chirish amalni ortga qaytarib bo'lmaydi va ijaralar tarixida kitob/o'quvchi nomlari o'chadi.
                </div>
                
                <!-- O'chirilgan kitoblar -->
                <?php if ($type_filter == 'all' || $type_filter == 'books'): ?>
                    <div class="section-title">
                        <i class="fas fa-book" style="color: #dc3545;"></i>
                        <h3>O'chirilgan kitoblar</h3>
                    </div>
                    
                    <?php if ($deleted_books && mysqli_num_rows($deleted_books) > 0): ?>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Kitob nomi</th>
                                        <th>Muallif</th>
                                        <th>Kategoriya</th>
                                        <th>ISBN</th>
                                        <th>Soni</th>
                                        <th>O'chirilgan sana</th>
                                        <th>Amallar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $i = 1; 
                                    mysqli_data_seek($deleted_books, 0);
                                    while ($book = mysqli_fetch_assoc($deleted_books)): 
                                    ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <td><strong><?php echo htmlspecialchars($book['title'] ?? ''); ?></strong></td>
                                            <td><?php echo htmlspecialchars($book['author'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($book['category'] ?: '-'); ?></td>
                                            <td><?php echo htmlspecialchars($book['isbn'] ?: '-'); ?></td>
                                            <td><?php echo $book['quantity'] ?? 0; ?></td>
                                            <td>
                                                <i class="fas fa-calendar-alt"></i>
                                                <?php echo date('d.m.Y H:i', strtotime($book['deleted_at'] ?? 'now')); ?>
                                            </td>
                                            <td>
                                                <a href="trash.php?restore_book=<?php echo $book['id']; ?>&type=<?php echo $type_filter; ?>" 
                                                   class="restore-btn" 
                                                   onclick="return confirm('Bu kitobni qayta tiklashni xohlaysizmi?')">
                                                    <i class="fas fa-undo"></i> Qaytarish
                                                </a>
                                                <a href="trash.php?delete_book_permanent=<?php echo $book['id']; ?>&type=<?php echo $type_filter; ?>" 
                                                   class="delete-permanent-btn" 
                                                   onclick="return confirm('Bu kitobni butunlay o\'chirishni xohlaysizmi? Bu amalni ortga qaytarib bo\'lmaydi! Ijaralar tarixi saqlanadi.')">
                                                    <i class="fas fa-trash"></i> Butunlay o'chirish
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif ($deleted_books === false): ?>
                        <div class="error-box">
                            <i class="fas fa-exclamation-triangle"></i>
                            Kitoblar ro'yxatini olishda xatolik yuz berdi. Administrator bilan bog'lanishingiz kerak.
                        </div>
                    <?php else: ?>
                        <div class="empty-message">
                            <i class="fas fa-book"></i>
                            <p>O'chirilgan kitoblar mavjud emas</p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <!-- O'chirilgan o'quvchilar -->
                <?php if ($type_filter == 'all' || $type_filter == 'members'): ?>
                    <div class="section-title" style="margin-top: <?php echo ($type_filter == 'all' && $books_count > 0) ? '40px' : '20px'; ?>;">
                        <i class="fas fa-users" style="color: #dc3545;"></i>
                        <h3>O'chirilgan o'quvchilar</h3>
                    </div>
                    
                    <?php if ($deleted_members && mysqli_num_rows($deleted_members) > 0): ?>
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
                                        <th>O'chirilgan sana</th>
                                        <th>Amallar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $i = 1; 
                                    mysqli_data_seek($deleted_members, 0);
                                    while ($member = mysqli_fetch_assoc($deleted_members)): 
                                    ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <td>
                                                <span class="member-badge"><?php echo htmlspecialchars($member['member_id'] ?? ''); ?></span>
                                            </td>
                                            <td><strong><?php echo htmlspecialchars($member['full_name'] ?? ''); ?></strong></td>
                                            <td>
                                                <span class="class-badge">
                                                    <?php echo ($member['class'] ?? '') . '-' . ($member['section'] ?? ''); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($member['phone'] ?: '-'); ?></td>
                                            <td><?php echo htmlspecialchars(substr($member['address'] ?? '-', 0, 20)); ?></td>
                                            <td>
                                                <i class="fas fa-calendar-alt"></i>
                                                <?php echo date('d.m.Y H:i', strtotime($member['deleted_at'] ?? 'now')); ?>
                                            </td>
                                            <td>
                                                <a href="trash.php?restore_member=<?php echo $member['id']; ?>&type=<?php echo $type_filter; ?>" 
                                                   class="restore-btn" 
                                                   onclick="return confirm('Bu o\'quvchini qayta tiklashni xohlaysizmi?')">
                                                    <i class="fas fa-undo"></i> Qaytarish
                                                </a>
                                                <a href="trash.php?delete_member_permanent=<?php echo $member['id']; ?>&type=<?php echo $type_filter; ?>" 
                                                   class="delete-permanent-btn" 
                                                   onclick="return confirm('Bu o\'quvchini butunlay o\'chirishni xohlaysizmi? Bu amalni ortga qaytarib bo\'lmaydi! Ijaralar tarixi saqlanadi.')">
                                                    <i class="fas fa-trash"></i> Butunlay o'chirish
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif ($deleted_members === false): ?>
                        <div class="error-box">
                            <i class="fas fa-exclamation-triangle"></i>
                            O'quvchilar ro'yxatini olishda xatolik yuz berdi. Administrator bilan bog'lanishingiz kerak.
                        </div>
                    <?php else: ?>
                        <div class="empty-message">
                            <i class="fas fa-users"></i>
                            <p>O'chirilgan o'quvchilar mavjud emas</p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($books_count == 0 && $members_count == 0 && $type_filter == 'all'): ?>
                    <div class="empty-message" style="margin-top: 20px;">
                        <i class="fas fa-trash-alt"></i>
                        <p>Savatcha bo'sh</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="assets/js/script.js"></script>
</body>
</html>