<?php
// يجب أن يكون هذا أول سطر في الملف
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

// تحقق من اتصال قاعدة البيانات
include("./include/connection.php");
if(!$conn) {
    die("فشل الاتصال بقاعدة البيانات");
}

// تحقق من وجود معرف القسم
$section_id = isset($_GET['section']) ? intval($_GET['section']) : 0;
if($section_id <= 0) {
    die("معرف القسم غير صحيح");
}

// استعلام القسم
$section_query = "SELECT * FROM section WHERE id = ?";
$stmt = mysqli_prepare($conn, $section_query);
mysqli_stmt_bind_param($stmt, "i", $section_id);
mysqli_stmt_execute($stmt);
$section_result = mysqli_stmt_get_result($stmt);
$section = mysqli_fetch_assoc($section_result);

if(!$section) {
    header("Location: index.php");
    exit();
}

// استعلام المنتجات باستخدام Prepared Statements
$query = "SELECT id, name, price, quantity, image FROM products WHERE section_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $section_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$products_count = mysqli_num_rows($result);

include("file/header5.php");
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>منتجات القسم</title>
</head>
<body>
    <h1>منتجات القسم</h1>
    
    <?php if($products_count > 0): ?>
        <div class="products">
            <?php while($product = mysqli_fetch_assoc($result)): ?>
                <div class="product">
                    <h2><?= htmlspecialchars($product['name']) ?></h2>
                    <p>السعر: <?= number_format($product['price'], 2) ?> د.ل</p>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p>لا توجد منتجات في هذا القسم</p>
    <?php endif; ?>

    <?php include "footer.php"; ?>
</body>
</html>