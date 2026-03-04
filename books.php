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
// Kitob qo'shish
if (isset($_POST['add_book'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $isbn = mysqli_real_escape_string($conn, $_POST['isbn']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $quantity = (int)$_POST['quantity'];
    
    $query = "INSERT INTO books (school_id, title, author, isbn, category, quantity, available_quantity) 
              VALUES ($school_id, '$title', '$author', '$isbn', '$category', $quantity, $quantity)";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Kitob muvaffaqiyatli qo'shildi!";
    } else {
        $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
    }
    header('Location: books.php');
    exit();
}

// Kitob tahrirlash
if (isset($_POST['edit_book'])) {
    $id = (int)$_POST['id'];
    
    // Kitob shu maktabga tegishli ekanligini tekshirish
    $check = mysqli_query($conn, "SELECT * FROM books WHERE id = $id AND school_id = $school_id");
    if (mysqli_num_rows($check) == 0) {
        $_SESSION['error'] = "Bu kitob sizning maktabingizga tegishli emas!";
        header('Location: books.php');
        exit();
    }
    
    // Aktiv ijaralarni tekshirish
    $check_active = "SELECT COUNT(*) as count FROM loans WHERE book_id = $id AND status = 'active'";
    $check_result = mysqli_query($conn, $check_active);
    $active = mysqli_fetch_assoc($check_result);
    
    if ($active['count'] > 0) {
        $_SESSION['error'] = "Bu kitob hozirda ijarada, tahrirlab bo'lmaydi!";
        header('Location: books.php');
        exit();
    }
    
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $isbn = mysqli_real_escape_string($conn, $_POST['isbn']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $quantity = (int)$_POST['quantity'];
    
    // Mavjud kitob ma'lumotlarini olish
    $old_book_query = "SELECT * FROM books WHERE id = $id";
    $old_book_result = mysqli_query($conn, $old_book_query);
    $old_book = mysqli_fetch_assoc($old_book_result);
    
    // Available quantity ni hisoblash
    $diff = $quantity - $old_book['quantity'];
    $new_available = $old_book['available_quantity'] + $diff;
    
    if ($new_available < 0) {
        $_SESSION['error'] = "Kitob sonini kamaytirib bo'lmaydi!";
        header('Location: books.php');
        exit();
    }
    
    $query = "UPDATE books SET 
              title='$title', 
              author='$author', 
              isbn='$isbn', 
              category='$category', 
              quantity=$quantity,
              available_quantity = $new_available
              WHERE id=$id";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Kitob muvaffaqiyatli tahrirlandi!";
    } else {
        $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
    }
    header('Location: books.php');
    exit();
}

// Kitobni savatchaga tashlash (soft delete)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Kitob shu maktabga tegishli ekanligini tekshirish
    $check = mysqli_query($conn, "SELECT * FROM books WHERE id = $id AND school_id = $school_id");
    if (mysqli_num_rows($check) == 0) {
        $_SESSION['error'] = "Bu kitob sizning maktabingizga tegishli emas!";
        header('Location: books.php');
        exit();
    }
    
    $book = mysqli_fetch_assoc($check);
    
    // AKTIV ijaralarni tekshirish (status = 'active')
    $check_active_query = "SELECT l.*, m.full_name as member_name, m.class, m.section 
                          FROM loans l 
                          JOIN members m ON l.member_id = m.id 
                          WHERE l.book_id = $id AND l.status = 'active'";
    $check_active_result = mysqli_query($conn, $check_active_query);
    $active_count = mysqli_num_rows($check_active_result);
    
    if ($active_count > 0) {
        // Aktiv ijarasi bor - o'chirib bo'lmaydi, batafsil xabar
        $message = "<strong>'" . htmlspecialchars($book['title']) . "'</strong> kitobini savatchaga tashlab bo'lmaydi!<br>";
        $message .= "Bu kitob hozirda <strong>" . $active_count . "</strong> ta o'quvchida ijarada:<br><br>";
        
        $message .= "<ul style='text-align: left; margin-left: 20px;'>";
        while ($loan = mysqli_fetch_assoc($check_active_result)) {
            $return_date = date('d.m.Y', strtotime($loan['return_date']));
            $message .= "<li>• " . htmlspecialchars($loan['member_name']) . " (" . $loan['class'] . "-" . $loan['section'] . ") - Qaytarish: " . $return_date . "</li>";
        }
        $message .= "</ul><br>";
        $message .= "Iltimos, avval kitoblarni qaytarib oling!";
        
        $_SESSION['error'] = $message;
    } else {
        // Aktiv ijarasi yo'q - savatchaga tashlash
        $query = "UPDATE books SET deleted_at = NOW() WHERE id = $id";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Kitob savatchaga tashlandi!";
        } else {
            $_SESSION['error'] = "Xatolik: " . mysqli_error($conn);
        }
    }
    
    header('Location: books.php');
    exit();
}

// Kitoblarni olish (faqat o'chirilmaganlar - deleted_at NULL)
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category_filter = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';

$query = "SELECT * FROM books WHERE school_id = $school_id AND deleted_at IS NULL";
if (!empty($search)) {
    $query .= " AND (title LIKE '%$search%' OR author LIKE '%$search%' OR isbn LIKE '%$search%')";
}
if (!empty($category_filter)) {
    $query .= " AND category = '$category_filter'";
}
$query .= " ORDER BY title ASC";

$books_result = mysqli_query($conn, $query);

// Kategoriyalarni olish
$categories_query = "SELECT DISTINCT category FROM books WHERE school_id = $school_id AND category != '' ORDER BY category";
$categories_result = mysqli_query($conn, $categories_query);
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitoblar - Maktab kutubxonasi</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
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
            color: #667eea;
        }

        .modal-body .form-group input,
        .modal-body .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            box-sizing: border-box;
        }

        .modal-body .form-group input:focus,
        .modal-body .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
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
        
        .filter-section select,
        .filter-section input {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 3px;
            flex: 1;
            min-width: 200px;
        }
        
        .badge {
            background: #28a745;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
        }
        
        .available {
            color: #28a745;
            font-weight: bold;
        }
        
        .not-available {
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
                <li class="active">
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
                <h1><i class="fas fa-book"></i> Kitoblar</h1>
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
                        <i class="fas fa-plus"></i> Yangi kitob qo'shish
                    </button>
                    <a href="trash.php?type=books" class="trash-link">
                        <i class="fas fa-trash"></i> Savatcha (o'chirilgan kitoblar)
                    </a>
                </div>
                
                <!-- Filter qismi -->
                <div class="filter-section">
                    <form method="GET" style="display: flex; gap: 10px; width: 100%; flex-wrap: wrap;">
                        <input type="text" name="search" placeholder="Qidirish (nomi, muallif, ISBN)" 
                               value="<?php echo htmlspecialchars($search); ?>">
                        
                        <select name="category">
                            <option value="">Barcha kategoriyalar</option>
                            <?php 
                            mysqli_data_seek($categories_result, 0);
                            while ($cat = mysqli_fetch_assoc($categories_result)): 
                            ?>
                                <option value="<?php echo $cat['category']; ?>" 
                                    <?php echo $category_filter == $cat['category'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['category']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <button type="submit" class="btn" style="width: auto; padding: 8px 20px; background: #667eea;">
                            <i class="fas fa-search"></i> Filtr
                        </button>
                        
                        <a href="books.php" class="btn" style="width: auto; padding: 8px 20px; background: #6c757d;">
                            <i class="fas fa-redo"></i> Tozalash
                        </a>
                    </form>
                </div>
                
                <!-- Kitoblar jadvali -->
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Kitob nomi</th>
                                <th>Muallif</th>
                                <th>Kategoriya</th>
                                <th>ISBN</th>
                                <th>Umumiy</th>
                                <th>Mavjud</th>
                                <th>Holati</th>
                                <th>Amallar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($books_result) > 0): ?>
                                <?php $i = 1; while ($book = mysqli_fetch_assoc($books_result)): 
                                    // Aktiv ijaralarni tekshirish
                                    $check_active = mysqli_query($conn, "SELECT COUNT(*) as count FROM loans WHERE book_id = " . $book['id'] . " AND status = 'active'");
                                    $active = mysqli_fetch_assoc($check_active);
                                    $has_active = ($active['count'] > 0);
                                ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($book['title']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($book['author']); ?></td>
                                        <td>
                                            <span class="badge"><?php echo htmlspecialchars($book['category'] ?: '-'); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($book['isbn'] ?: '-'); ?></td>
                                        <td><?php echo $book['quantity']; ?></td>
                                        <td><?php echo $book['available_quantity']; ?></td>
                                        <td>
                                            <?php if ($book['available_quantity'] > 0): ?>
                                                <span class="available"><i class="fas fa-check-circle"></i> Mavjud</span>
                                            <?php else: ?>
                                                <span class="not-available"><i class="fas fa-times-circle"></i> Mavjud emas</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-buttons">
                                            <!-- Tahrirlash tugmasi - aktiv ijarasi bo'lsa disabled -->
                                            <?php if ($has_active): ?>
                                                <button class="btn-edit btn-disabled" 
                                                        title="Bu kitob ijarada, tahrirlab bo'lmaydi" disabled>
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn-edit" 
                                                        onclick="editBook(
                                                            <?php echo $book['id']; ?>,
                                                            '<?php echo addslashes(htmlspecialchars($book['title'])); ?>',
                                                            '<?php echo addslashes(htmlspecialchars($book['author'])); ?>',
                                                            '<?php echo addslashes(htmlspecialchars($book['isbn'])); ?>',
                                                            '<?php echo addslashes(htmlspecialchars($book['category'])); ?>',
                                                            <?php echo $book['quantity']; ?>
                                                        )">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <!-- O'chirish tugmasi - savatchaga tashlash -->
                                            <?php if ($has_active): ?>
                                                <button class="btn-delete btn-disabled" 
                                                        title="Bu kitob ijarada, savatchaga tashlab bo'lmaydi" disabled>
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php else: ?>
                                                <a href="books.php?delete=<?php echo $book['id']; ?>" 
                                                   class="btn-delete" 
                                                   onclick="return confirm('Bu kitobni savatchaga tashlashni xohlaysizmi?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 50px;">
                                        <i class="fas fa-book-open" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                                        <p>Hali kitoblar mavjud emas</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Qo'shish modal oynasi -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Yangi kitob qo'shish</h2>
                <span class="close" onclick="closeAddModal()">&times;</span>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="books.php">
                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Kitob nomi *</label>
                        <input type="text" name="title" id="add_title" required placeholder="Kitob nomini kiriting">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Muallif *</label>
                        <input type="text" name="author" id="add_author" required placeholder="Muallif ismini kiriting">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> ISBN</label>
                        <input type="text" name="isbn" id="add_isbn" placeholder="ISBN raqamini kiriting">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Kategoriya</label>
                        <input type="text" name="category" id="add_category" placeholder="Masalan: Badiiy, Ilmiy">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-sort-numeric-up"></i> Soni *</label>
                        <input type="number" name="quantity" id="add_quantity" min="1" value="1" required>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeAddModal()">
                            <i class="fas fa-times"></i> Bekor qilish
                        </button>
                        <button type="submit" name="add_book" class="btn-save">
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
                <h2><i class="fas fa-edit"></i> Kitobni tahrirlash</h2>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="books.php">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Kitob nomi *</label>
                        <input type="text" name="title" id="edit_title" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Muallif *</label>
                        <input type="text" name="author" id="edit_author" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> ISBN</label>
                        <input type="text" name="isbn" id="edit_isbn">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Kategoriya</label>
                        <input type="text" name="category" id="edit_category">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-sort-numeric-up"></i> Soni *</label>
                        <input type="number" name="quantity" id="edit_quantity" min="1" required>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeEditModal()">
                            <i class="fas fa-times"></i> Bekor qilish
                        </button>
                        <button type="submit" name="edit_book" class="btn-save">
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
        document.getElementById('add_title').value = '';
        document.getElementById('add_author').value = '';
        document.getElementById('add_isbn').value = '';
        document.getElementById('add_category').value = '';
        document.getElementById('add_quantity').value = '1';
    }
    
    // Tahrirlash funksiyasi
    function editBook(id, title, author, isbn, category, quantity) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_title').value = title;
        document.getElementById('edit_author').value = author;
        document.getElementById('edit_isbn').value = isbn;
        document.getElementById('edit_category').value = category;
        document.getElementById('edit_quantity').value = quantity;
        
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