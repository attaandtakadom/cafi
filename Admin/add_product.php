<?php
session_start();
include("../include/connection.php");

// التحقق من جلسة الدخول
if(!isset($_SESSION['EMAIL'])){
    header("Location: admin.php");
    exit();
}

// جلب الأقسام من قاعدة البيانات
$sections_query = "SELECT * FROM section ORDER BY section_name";
$sections_result = mysqli_query($conn, $sections_query);

// متغيرات افتراضية
$prosection = '';
$prounv = '';
$prosize = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proadd'])) {
    // تنظيف المدخلات
    $proname = mysqli_real_escape_string($conn, $_POST['name']);
    $prodescrip = mysqli_real_escape_string($conn, $_POST['description']);
    $proprice = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $prosection = mysqli_real_escape_string($conn, $_POST['prosection'] ?? '');
    $prosize = mysqli_real_escape_string($conn, $_POST['prosize'] ?? '');
    $prounv = mysqli_real_escape_string($conn, $_POST['prounv'] ?? '');

    // معالجة الصورة
    $uploadOk = 1;
    $imageName = basename($_FILES['image']['name']);
    $target_dir = "../uploads/img/";
    
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $uniqueName = uniqid() . '_' . $imageName;
    $target_file = $target_dir . $uniqueName;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // التحقق من نوع الملف
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    if(!in_array($imageFileType, $allowed_types)) {
        echo '<script>alert("فقط الصور مسموح بها: JPG, JPEG, PNG, GIF");</script>';
        $uploadOk = 0;
    }

    // التحقق من أخطاء رفع الملف
    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        echo '<script>alert("خطأ في رفع الملف: ' . $_FILES['image']['error'] . '");</script>';
        $uploadOk = 0;
    }

// في جزء إدراج المنتج بعد تحميل الصورة
$section_id = !empty($_POST['section_id']) ? intval($_POST['section_id']) : NULL;

// الحصول على اسم القسم من الجدول section إذا كان section_id موجوداً
$section_name = '';
if($section_id) {
    $section_query = "SELECT section_name FROM section WHERE id = $section_id";
    $section_result = mysqli_query($conn, $section_query);
    if(mysqli_num_rows($section_result) > 0) {
        $section_row = mysqli_fetch_assoc($section_result);
        $section_name = $section_row['section_name'];
    }
}

$stmt = $conn->prepare("INSERT INTO products 
    (name, description, price, quantity, image, prosection, prosize, prounv, section_id)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
$stmt->bind_param("ssdissssi", 
    $proname, 
    $prodescrip, 
    $proprice,
    $quantity,
    $target_file,
    $section_name, // نستخدم اسم القسم من الجدول section
    $prosize,
    $prounv,
    $section_id
);


    if ($uploadOk == 1) {
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            // تسجيل في قاعدة البيانات
            $stmt = $conn->prepare("INSERT INTO products 
                (name, description, price, quantity, image, prosection, prosize, prounv, section_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            // ربط القسم المختار بقسم ID
            $section_id = !empty($_POST['section_id']) ? intval($_POST['section_id']) : NULL;
            
            $stmt->bind_param("ssdissssi", 
                $proname, 
                $prodescrip, 
                $proprice,
                $quantity,
                $target_file,
                $prosection,
                $prosize,
                $prounv,
                $section_id
            );

            if($stmt->execute()){
                echo '<script>alert("تمت الإضافة بنجاح");</script>';
            } else {
                echo '<script>alert("خطأ في قاعدة البيانات: ' . $stmt->error . '");</script>';
            }
            $stmt->close();
        } else {
            echo '<script>alert("خطأ في تحميل الصورة إلى السيرفر");</script>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إضافة منتج جديد</title>
    <style>
        body {font-family: Arial, sans-serif; background: #f0f0f0;}
        .container {max-width: 800px; margin: 20px auto; padding: 20px; background: white; border-radius: 8px;}
        .form-group {margin-bottom: 15px;}
        label {display: block; margin-bottom: 5px; font-weight: bold;}
        input, select, textarea {width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 16px;}
        select {height: 40px;}
        .button {background: #4CAF50; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; margin: 5px;}
        .button:hover {background: #45a049;}
        .button.secondary {background: #6c757d;}
        .button.secondary:hover {background: #5a6268;}
        @media (max-width: 600px) {
            .container {padding: 15px;}
            input, select, textarea {padding: 12px;}
            .button {padding: 14px 28px; width: 100%; margin: 5px 0;}
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 style="text-align: center; color: #2c3e50;">إضافة منتج جديد</h1>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>اسم المنتج:</label>
                <input type="text" name="name" required>
            </div>

            <div class="form-group">
                <label>الوصف:</label>
                <textarea name="description" rows="4" required></textarea>
            </div>

            <div class="form-group">
                <label>السعر:</label>
                <input type="number" name="price" step="0.01" required>
            </div>

            <div class="form-group">
                <label>الكمية:</label>
                <input type="number" name="quantity" required>
            </div>

            <div class="form-group">
                <label>قسم المنتج:</label>
                <select name="section_id">
                    <option value="">-- اختر قسم --</option>
                    <?php while($section = mysqli_fetch_assoc($sections_result)): ?>
                        <option value="<?= $section['id'] ?>"><?= htmlspecialchars($section['section_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>القسم (نص حر - اختياري):</label>
                <input type="text" name="prosection">
                <small style="color: #666;">استخدم هذا الحقل إذا لم تجد القسم في القائمة المنسدلة</small>
            </div>

            <div class="form-group">
                <label>الحجم/الوزن (اختياري):</label>
                <input type="text" name="prosize">
            </div>

            <div class="form-group">
                <label>صورة المنتج:</label>
                <input type="file" name="image" accept="image/*" required>
            </div>

            <div style="text-align: center; margin-top: 25px;">
                <button type="submit" name="proadd" class="button">إضافة المنتج</button>
                <a href="admianpanel.php" class="button secondary">العودة للوحة التحكم</a>
            </div>
        </form>
    </div>
</body>
</html>