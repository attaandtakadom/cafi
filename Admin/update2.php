<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['EMAIL'])) {
    header("Location: admin.php");
    exit();
}

require_once("../include/connection.php");

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("رقم المنتج غير صحيح.");
}

$product_id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);

if (!$stmt->execute()) {
    die("خطأ في جلب بيانات المنتج: " . $conn->error);
}

$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    die("المنتج غير موجود.");
}

$sections_query = $conn->query("SELECT id, section_name FROM section");
$sections = [];
while ($row = $sections_query->fetch_assoc()) {
    $sections[$row['id']] = $row['section_name'];
}

$error = "";
$success = "";

if (isset($_POST['update_pro'])) {
    $name = trim(htmlspecialchars($_POST['name'] ?? ''));
    $price = floatval($_POST['price'] ?? 0);
    $description = trim(htmlspecialchars($_POST['description'] ?? ''));
    $section_id = intval($_POST['prosection'] ?? 0);
    $prosize = trim(htmlspecialchars($_POST['prosize'] ?? ''));
    $quantity = intval($_POST['quantity'] ?? 0);
    $prounv = $_POST['prounv'] ?? 'متوفر';
    $section_name = $sections[$section_id] ?? 'غير محدد';
    $old_image = $product['image'] ?? 'uploads/img/default.jpg';
    $image = $old_image;

    if (isset($_FILES['new_image']['error']) && $_FILES['new_image']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . "/uploads/img/";
        
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $file_type = finfo_file($file_info, $_FILES['new_image']['tmp_name']);
        finfo_close($file_info);
        
        if (in_array($file_type, $allowed_types)) {
            $file_ext = pathinfo($_FILES['new_image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . strtolower($file_ext);
            $target_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['new_image']['tmp_name'], $target_path)) {
                if ($old_image != 'uploads/img/default.jpg' && file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . $old_image)) {
                    @unlink($_SERVER['DOCUMENT_ROOT'] . '/' . $old_image);
                }
                $image = "uploads/img/" . $file_name;
            }
        }
    }

    if (empty($error)) {
        $update = $conn->prepare("UPDATE products SET 
            name = ?, 
            price = ?, 
            description = ?, 
            section_id = ?,
            prosection = ?, 
            prosize = ?, 
            quantity = ?, 
            image = ?, 
            prounv = ? 
            WHERE id = ?");

        if ($update) {
            // تم تعديل سلسلة الأنواع هنا لتطابق عدد المتغيرات (10 متغيرات)
            $update->bind_param("sdsissssii", 
                $name,                // s
                $price,               // d
                $description,         // s
                $section_id,          // i
                $section_name,       // s
                $prosize,             // s
                $quantity,           // s (تم تغييرها من i إلى s لتناسب القيمة)
                $image,               // s
                $prounv,              // s
                $product_id           // i
            );
            
            if ($update->execute()) {
                $success = "تم تحديث المنتج بنجاح";
                $stmt->execute();
                $result = $stmt->get_result();
                $product = $result->fetch_assoc();
            } else {
                $error = "فشل في تحديث المنتج: " . $conn->error;
            }
        } else {
            $error = "تحضير الاستعلام فشل: " . $conn->error;
        }
    }
}

$image_path = $product['image'] ?? 'uploads/img/default.jpg';
if (strpos($image_path, '../') === 0) {
    $image_path = substr($image_path, 3);
}
if (!file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . $image_path)) {
    $image_path = 'uploads/img/default.jpg';
}
$image_path = '/' . $image_path;
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تحديث المنتج</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { background: #fff; max-width: 800px; margin: 0 auto; padding: 20px; border-radius: 5px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, textarea, select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #4CAF50; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #45a049; }
        .error { color: #f00; margin-bottom: 15px; }
        .success { color: #090; margin-bottom: 15px; }
        .image-preview { max-width: 200px; max-height: 200px; margin: 10px 0;
        }
        .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #34495e;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .back-btn:hover {
            background: #2c3e50;
        }

    </style>
</head>
<body>
    <div class="container">
        <h2>تحديث المنتج</h2>
        
        <?php if (!empty($success)): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>اسم المنتج:</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($product['name'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label>السعر:</label>
                <input type="number" step="0.01" name="price" required value="<?= htmlspecialchars($product['price'] ?? 0) ?>">
            </div>
            
            <div class="form-group">
                <label>الوصف:</label>
                <textarea name="description" rows="4"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label>الصورة الحالية:</label>
                <img src="<?= htmlspecialchars($image_path) ?>" class="image-preview" onerror="this.src='/uploads/img/default.jpg'">
                <input type="file" name="new_image" accept="image/*">
            </div>
            
            <div class="form-group">
                <label>القسم:</label>
                <select name="prosection" required>
                    <option value="">-- اختر القسم --</option>
                    <?php foreach ($sections as $id => $name): ?>
                        <option value="<?= $id ?>" <?= ($product['section_id'] ?? 0) == $id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>المقاس:</label>
                <input type="text" name="prosize" value="<?= htmlspecialchars($product['prosize'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label>الكمية:</label>
                <input type="number" name="quantity" min="0" value="<?= htmlspecialchars($product['quantity'] ?? 0) ?>">
            </div>
            
            <div class="form-group">
                <label>حالة التوفر:</label>
                <select name="prounv" required>
                    <option value="متوفر" <?= ($product['prounv'] ?? '') === 'متوفر' ? 'selected' : '' ?>>متوفر</option>
                    <option value="غير متوفر" <?= ($product['prounv'] ?? '') === 'غير متوفر' ? 'selected' : '' ?>>غير متوفر</option>
                </select>
            </div>
            
            <button type="submit" name="update_pro">حفظ التغييرات</button>

            <a href="product.php" class="back-btn">
                    <i class="fas fa-arrow-right"></i> العودة 
                </a>



        </form>
    </div>
</body>
</html>