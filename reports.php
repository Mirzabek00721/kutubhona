<?php
require_once 'includes/config.php';

// Kirilmagan bo'lsa, login sahifasiga yuborish
if (!isLoggedIn()) {
    redirect('login.php');
}

// Filtr sanalari
$start_date = isset($_GET['start_date']) ? mysqli_real_escape_string($conn, $_GET['start_date']) : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? mysqli_real_escape_string($conn, $_GET['end_date']) : date('Y-m-d');

// 1. Eng ko'p o'qilgan kitoblar
$popular_books_query = "SELECT b.title, b.author, COUNT(l.id) as loan_count
                        FROM loans l
                        JOIN books b ON l.book_id = b.id
                        WHERE l.loan_date BETWEEN '$start_date' AND '$end_date'
                        GROUP BY l.book_id
                        ORDER BY loan_count DESC
                        LIMIT 10";
$popular_books = mysqli_query($conn, $popular_books_query);

// 2. Eng faol o'quvchilar
$active_members_query = "SELECT m.full_name, m.class, m.section, COUNT(l.id) as loan_count
                        FROM loans l
                        JOIN members m ON l.member_id = m.id
                        WHERE l.loan_date BETWEEN '$start_date' AND '$end_date'
                        GROUP BY l.member_id
                        ORDER BY loan_count DESC
                        LIMIT 10";
$active_members = mysqli_query($conn, $active_members_query);

// 3. Kategoriyalar bo'yicha statistik
$category_stats_query = "SELECT b.category, COUNT(l.id) as loan_count
                        FROM loans l
                        JOIN books b ON l.book_id = b.id
                        WHERE l.loan_date BETWEEN '$start_date' AND '$end_date'
                        GROUP BY b.category
                        ORDER BY loan_count DESC";
$category_stats = mysqli_query($conn, $category_stats_query);

// 4. Sinf bo'yicha statistik
$class_stats_query = "SELECT m.class, COUNT(l.id) as loan_count
                     FROM loans l
                     JOIN members m ON l.member_id = m.id
                     WHERE l.loan_date BETWEEN '$start_date' AND '$end_date'
                     GROUP BY m.class
                     ORDER BY m.class";
$class_stats = mysqli_query($conn, $class_stats_query);

// 5. Kunlik statistik (oxirgi 30 kun)
$daily_stats_query = "SELECT DATE(l.loan_date) as date, COUNT(l.id) as loan_count
                     FROM loans l
                     WHERE l.loan_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                     GROUP BY DATE(l.loan_date)
                     ORDER BY date DESC";
$daily_stats = mysqli_query($conn, $daily_stats_query);

// 6. Muddati o'tgan kitoblar
$overdue_query = "SELECT l.*, b.title as book_title, b.author, 
                  m.full_name, m.class, m.section, m.phone,
                  DATEDIFF(CURDATE(), l.return_date) as overdue_days
                 FROM loans l
                 JOIN books b ON l.book_id = b.id
                 JOIN members m ON l.member_id = m.id
                 WHERE l.status = 'active' AND l.return_date < CURDATE()
                 ORDER BY overdue_days DESC";
$overdue_books = mysqli_query($conn, $overdue_query);

// 7. Umumiy statistik
$total_books = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM books"));
$total_members = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM members"));
$total_loans = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM loans"));
$active_loans = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM loans WHERE status='active'"));
$returned_loans = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM loans WHERE status='returned'"));
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hisobotlar - Maktab kutubxonasi</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .reports-container {
            padding: 20px;
        }
        
        .filter-box {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .filter-box form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .filter-box .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .report-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .report-card h3 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-item {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-item h4 {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        
        .stat-item .number {
            font-size: 36px;
            font-weight: bold;
        }
        
        .chart-container {
            height: 300px;
            margin-top: 20px;
        }
        
        .overdue-item {
            background: #fff3f3;
            border-left: 4px solid #dc3545;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 4px;
        }
        
        .overdue-item .days {
            background: #dc3545;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .export-btn {
            background: #28a745;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .export-btn:hover {
            background: #218838;
        }
        
        .print-btn {
            background: #6c757d;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .print-btn:hover {
            background: #5a6268;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 12px;
            line-height: 20px;
            padding-left: 10px;
        }
        
        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .two-columns {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-book-open" style="font-size: 40px; margin-bottom: 10px;"></i>
                <h3>Maktab Kutubxonasi</h3>
                <p>Boshqaruv tizimi</p>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="index.php" style="color: white; text-decoration: none; display: flex; align-items: center; width: 100%;">
                        <i class="fas fa-home"></i>
                        Asosiy
                    </a>
                </li>
                <li>
                    <a href="books.php" style="color: white; text-decoration: none; display: flex; align-items: center; width: 100%;">
                        <i class="fas fa-book"></i>
                        Kitoblar
                    </a>
                </li>
                <li>
                    <a href="members.php" style="color: white; text-decoration: none; display: flex; align-items: center; width: 100%;">
                        <i class="fas fa-users"></i>
                        O'quvchilar
                    </a>
                </li>
                <li>
                    <a href="loans.php" style="color: white; text-decoration: none; display: flex; align-items: center; width: 100%;">
                        <i class="fas fa-hand-holding-heart"></i>
                        Ijaralar
                    </a>
                </li>
                <li class="active">
                    <a href="reports.php" style="color: white; text-decoration: none; display: flex; align-items: center; width: 100%;">
                        <i class="fas fa-chart-bar"></i>
                        Hisobotlar
                    </a>
                </li>
                 <li>
                    <a href="trash.php" style="color: white; text-decoration: none; display: flex; align-items: center; width: 100%;">
                        <i class="fas fa-trash"></i> Savatcha
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Asosiy kontent -->
        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-chart-bar"></i> Hisobotlar va statistika</h1>
                <div class="user-info">
                    <span>
                        <i class="fas fa-user"></i>
                        <?php echo $_SESSION['full_name']; ?>
                    </span>
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        Chiqish
                    </a>
                </div>
            </div>
            
            <div class="reports-container">
                <!-- Filtr -->
                <div class="filter-box">
                    <form method="GET">
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Boshlanish sana</label>
                            <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Tugash sana</label>
                            <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                        </div>
                        
                        <div class="form-group" style="display: flex; gap: 10px;">
                            <button type="submit" class="btn" style="width: auto;">
                                <i class="fas fa-filter"></i> Filtr
                            </button>
                            <button type="button" class="print-btn" onclick="window.print()">
                                <i class="fas fa-print"></i> Chop etish
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Umumiy statistika -->
                <div class="stats-grid">
                    <div class="stat-item">
                        <h4><i class="fas fa-book"></i> Jami kitoblar</h4>
                        <div class="number"><?php echo $total_books['count']; ?></div>
                    </div>
                    
                    <div class="stat-item" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                        <h4><i class="fas fa-users"></i> Jami o'quvchilar</h4>
                        <div class="number"><?php echo $total_members['count']; ?></div>
                    </div>
                    
                    <div class="stat-item" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);">
                        <h4><i class="fas fa-hand-holding-heart"></i> Jami ijaralar</h4>
                        <div class="number"><?php echo $total_loans['count']; ?></div>
                    </div>
                    
                    <div class="stat-item" style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);">
                        <h4><i class="fas fa-clock"></i> Aktiv ijaralar</h4>
                        <div class="number"><?php echo $active_loans['count']; ?></div>
                    </div>
                </div>
                
                <div class="two-columns">
                    <!-- Eng ko'p o'qilgan kitoblar -->
                    <div class="report-card">
                        <h3><i class="fas fa-star" style="color: #ffc107;"></i> Eng ko'p o'qilgan kitoblar</h3>
                        <table style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Kitob nomi</th>
                                    <th>Muallif</th>
                                    <th>Ijaralar soni</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($popular_books) > 0): ?>
                                    <?php $i = 1; while ($book = mysqli_fetch_assoc($popular_books)): ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <td><?php echo htmlspecialchars($book['title']); ?></td>
                                            <td><?php echo htmlspecialchars($book['author']); ?></td>
                                            <td><strong><?php echo $book['loan_count']; ?></strong></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center;">Ma'lumot mavjud emas</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Eng faol o'quvchilar -->
                    <div class="report-card">
                        <h3><i class="fas fa-user-graduate" style="color: #28a745;"></i> Eng faol o'quvchilar</h3>
                        <table style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>O'quvchi</th>
                                    <th>Sinf</th>
                                    <th>Ijaralar soni</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($active_members) > 0): ?>
                                    <?php $i = 1; while ($member = mysqli_fetch_assoc($active_members)): ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                                            <td><?php echo $member['class'] . '-' . $member['section']; ?></td>
                                            <td><strong><?php echo $member['loan_count']; ?></strong></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center;">Ma'lumot mavjud emas</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="two-columns">
                    <!-- Kategoriyalar bo'yicha -->
                    <div class="report-card">
                        <h3><i class="fas fa-tags" style="color: #6f42c1;"></i> Kategoriyalar bo'yicha</h3>
                        <table style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>Kategoriya</th>
                                    <th>Ijaralar soni</th>
                                    <th>Foiz</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_category = 0;
                                $category_data = [];
                                while ($cat = mysqli_fetch_assoc($category_stats)) {
                                    $total_category += $cat['loan_count'];
                                    $category_data[] = $cat;
                                }
                                
                                foreach ($category_data as $cat): 
                                    $percent = $total_category > 0 ? round(($cat['loan_count'] / $total_category) * 100) : 0;
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($cat['category'] ?: 'Kategoriyasiz'); ?></td>
                                        <td><strong><?php echo $cat['loan_count']; ?></strong></td>
                                        <td style="width: 200px;">
                                            <div class="progress-bar">
                                                <div class="progress-fill" style="width: <?php echo $percent; ?>%;">
                                                    <?php echo $percent; ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Sinf bo'yicha -->
                    <div class="report-card">
                        <h3><i class="fas fa-graduation-cap" style="color: #fd7e14;"></i> Sinf bo'yicha</h3>
                        <table style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>Sinf</th>
                                    <th>Ijaralar soni</th>
                                    <th>O'rtacha</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_class_loans = 0;
                                $class_count = 0;
                                while ($class = mysqli_fetch_assoc($class_stats)) {
                                    $total_class_loans += $class['loan_count'];
                                    $class_count++;
                                }
                                
                                mysqli_data_seek($class_stats, 0);
                                while ($class = mysqli_fetch_assoc($class_stats)): 
                                ?>
                                    <tr>
                                        <td><strong><?php echo $class['class']; ?>-sinf</strong></td>
                                        <td><?php echo $class['loan_count']; ?></td>
                                        <td>
                                            <?php 
                                            $avg = $class_count > 0 ? round($class['loan_count'] / $class_count) : 0;
                                            echo $avg . " ta/o'quvchi";
                                            ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Muddati o'tgan kitoblar -->
                <div class="report-card">
                    <h3><i class="fas fa-exclamation-triangle" style="color: #dc3545;"></i> Muddati o'tgan kitoblar</h3>
                    
                    <?php if (mysqli_num_rows($overdue_books) > 0): ?>
                        <?php while ($overdue = mysqli_fetch_assoc($overdue_books)): ?>
                            <div class="overdue-item">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <strong><?php echo htmlspecialchars($overdue['book_title']); ?></strong>
                                        <br>
                                        <small><?php echo htmlspecialchars($overdue['author']); ?></small>
                                    </div>
                                    <span class="days">
                                        <i class="fas fa-clock"></i>
                                        <?php echo $overdue['overdue_days']; ?> kun kechikkan
                                    </span>
                                </div>
                                <div style="margin-top: 10px; font-size: 14px; color: #666;">
                                    <i class="fas fa-user-graduate"></i> 
                                    <?php echo htmlspecialchars($overdue['full_name']); ?> 
                                    (<?php echo $overdue['class'] . '-' . $overdue['section']; ?>)
                                    <br>
                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($overdue['phone'] ?: "Telefon yo'q"); ?>
                                    <br>
                                    <i class="fas fa-calendar-alt"></i> 
                                    Qaytarish kerak: <?php echo date('d.m.Y', strtotime($overdue['return_date'])); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: #28a745; padding: 20px;">
                            <i class="fas fa-check-circle"></i> 
                            Muddati o'tgan kitoblar mavjud emas!
                        </p>
                    <?php endif; ?>
                </div>
                
                <!-- Kunlik statistika -->
                <div class="report-card">
                    <h3><i class="fas fa-calendar-day" style="color: #17a2b8;"></i> Oxirgi 30 kunlik statistika</h3>
                    <div class="table-container">
                        <table style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>Sana</th>
                                    <th>Ijaralar soni</th>
                                    <th>Qaytarilganlar</th>
                                    <th>Aktivlari</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_daily = 0;
                                while ($daily = mysqli_fetch_assoc($daily_stats)): 
                                    $total_daily += $daily['loan_count'];
                                ?>
                                    <tr>
                                        <td><?php echo date('d.m.Y', strtotime($daily['date'])); ?></td>
                                        <td><strong><?php echo $daily['loan_count']; ?></strong></td>
                                        <td>-</td>
                                        <td>-</td>
                                    </tr>
                                <?php endwhile; ?>
                                <tr style="background: #f8f9fa; font-weight: bold;">
                                    <td>JAMI:</td>
                                    <td><?php echo $total_daily; ?></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="assets/js/script.js"></script>
</body>
</html>