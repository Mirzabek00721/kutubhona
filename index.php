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


// Statistik ma'lumotlarni olish (faqat shu maktab uchun)
$books_query = "SELECT COUNT(*) as total, SUM(quantity) as total_quantity, SUM(available_quantity) as available FROM books WHERE school_id = $school_id";
$books_result = mysqli_query($conn, $books_query);
if ($books_result) {
    $books_stats = mysqli_fetch_assoc($books_result);
} else {
    $books_stats = ['total' => 0, 'total_quantity' => 0, 'available' => 0];
}

$members_query = "SELECT COUNT(*) as total FROM members WHERE school_id = $school_id";
$members_result = mysqli_query($conn, $members_query);
if ($members_result) {
    $members_stats = mysqli_fetch_assoc($members_result);
} else {
    $members_stats = ['total' => 0];
}

$active_loans_query = "SELECT COUNT(*) as total FROM loans WHERE school_id = $school_id AND status='active'";
$active_loans_result = mysqli_query($conn, $active_loans_query);
if ($active_loans_result) {
    $active_loans_stats = mysqli_fetch_assoc($active_loans_result);
} else {
    $active_loans_stats = ['total' => 0];
}

$overdue_query = "SELECT COUNT(*) as total FROM loans WHERE school_id = $school_id AND status='active' AND DATEDIFF(CURDATE(), return_date) > 0";
$overdue_result = mysqli_query($conn, $overdue_query);
if ($overdue_result) {
    $overdue_stats = mysqli_fetch_assoc($overdue_result);
} else {
    $overdue_stats = ['total' => 0];
}

// So'nggi qo'shilgan kitoblar
$recent_books_query = "SELECT * FROM books WHERE school_id = $school_id ORDER BY created_at DESC LIMIT 5";
$recent_books_result = mysqli_query($conn, $recent_books_query);

// So'nggi ijaralar
$recent_loans_query = "SELECT l.*, b.title as book_title, m.full_name as member_name 
                       FROM loans l 
                       JOIN books b ON l.book_id = b.id 
                       JOIN members m ON l.member_id = m.id 
                       WHERE l.school_id = $school_id 
                       ORDER BY l.loan_date DESC LIMIT 5";
$recent_loans_result = mysqli_query($conn, $recent_loans_query);
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kutubxona tizimi - Asosiy</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <li class="active">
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
                <h1><i class="fas fa-home"></i> Asosiy sahifa</h1>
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
                
                <!-- Statistik kartochkalar -->
                <div class="stats-cards">
                    <div class="stat-card">
                        <i class="fas fa-book"></i>
                        <h3>Jami kitoblar</h3>
                        <div class="number"><?php echo $books_stats['total_quantity'] ?? 0; ?></div>
                        <small><?php echo $books_stats['total'] ?? 0; ?> xil kitob</small>
                    </div>
                    
                    <div class="stat-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                        <i class="fas fa-check-circle"></i>
                        <h3>Mavjud kitoblar</h3>
                        <div class="number"><?php echo $books_stats['available'] ?? 0; ?></div>
                    </div>
                    
                    <div class="stat-card" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);">
                        <i class="fas fa-users"></i>
                        <h3>O'quvchilar</h3>
                        <div class="number"><?php echo $members_stats['total'] ?? 0; ?></div>
                    </div>
                    
                    <div class="stat-card" style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);">
                        <i class="fas fa-hand-holding-heart"></i>
                        <h3>Faol ijaralar</h3>
                        <div class="number"><?php echo $active_loans_stats['total'] ?? 0; ?></div>
                        <small>Kechiktirilgan: <?php echo $overdue_stats['total'] ?? 0; ?></small>
                    </div>
                </div>
                
                <!-- So'nggi kitoblar va ijaralar -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 30px;">
                    <!-- So'nggi qo'shilgan kitoblar -->
                    <div style="background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <h3><i class="fas fa-clock" style="color: #667eea;"></i> So'nggi qo'shilgan kitoblar</h3>
                        
                        <?php if ($recent_books_result && mysqli_num_rows($recent_books_result) > 0): ?>
                            <div style="display: flex; flex-direction: column; gap: 15px;">
                                <?php while ($book = mysqli_fetch_assoc($recent_books_result)): ?>
                                    <div style="display: flex; align-items: center; gap: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                                        <i class="fas fa-book" style="color: #667eea;"></i>
                                        <div style="flex: 1;">
                                            <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                            <small style="color: #666; display: block;"><?php echo htmlspecialchars($book['author']); ?></small>
                                        </div>
                                        <span class="badge"><?php echo $book['available_quantity']; ?> dona</span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: #999; text-align: center;">Hali kitoblar mavjud emas</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- So'nggi ijaralar -->
                    <div style="background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <h3><i class="fas fa-history" style="color: #667eea;"></i> So'nggi ijaralar</h3>
                        
                        <?php if ($recent_loans_result && mysqli_num_rows($recent_loans_result) > 0): ?>
                            <div style="display: flex; flex-direction: column; gap: 15px;">
                                <?php while ($loan = mysqli_fetch_assoc($recent_loans_result)): ?>
                                    <div style="display: flex; align-items: center; gap: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                                        <i class="fas fa-user" style="color: #28a745;"></i>
                                        <div style="flex: 1;">
                                            <strong><?php echo htmlspecialchars($loan['member_name']); ?></strong>
                                            <small style="color: #666; display: block;"><?php echo htmlspecialchars($loan['book_title']); ?></small>
                                        </div>
                                        <span class="badge <?php echo $loan['status'] == 'active' ? 'badge-warning' : ''; ?>">
                                            <?php echo date('d.m.Y', strtotime($loan['loan_date'])); ?>
                                        </span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: #999; text-align: center;">Hali ijaralar mavjud emas</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="assets/js/script.js"></script>
</body>
</html>