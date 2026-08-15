<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

error_log("Session ID: " . session_id());
error_log("POST Data: " . print_r($_POST, true));
// بداية الجلسة مع تحسينات الأمان
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
session_start();

// تضمين ملف الاتصال بقاعدة البيانات
require_once("./include/connection.php");

// التحقق من أن الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['success' => false, 'message' => 'طريقة الطلب غير مسموحة']));
}

// جلب البيانات المرسلة
$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$name = isset($_POST['name']) ? mysqli_real_escape_string($conn, $_POST['name']) : '';
$price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
$image = isset($_POST['image']) ? mysqli_real_escape_string($conn, $_POST['image']) : '';
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
$session_id = session_id();

// التحقق من البيانات الأساسية
if ($product_id <= 0 || empty($name) || $price <= 0) {
    die(json_encode(['success' => false, 'message' => 'بيانات المنتج غير صالحة']));
}

// معالجة مسار الصورة
$image_path = str_replace('../', '', $image);

// 1. التحقق إذا كان المنتج موجوداً بالفعل في السلة
$check_query = "SELECT * FROM cart1 WHERE product_id = ? AND session_id = ?";
$stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($stmt, 'is', $product_id, $session_id);
mysqli_stmt_execute($stmt);
$existing_item = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($existing_item) > 0) {
    // 2. إذا كان المنتج موجوداً، نزيد الكمية فقط
    $update_query = "UPDATE cart1 SET quantity = quantity + ? WHERE product_id = ? AND session_id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, 'iis', $quantity, $product_id, $session_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        die(json_encode([
            'success' => false,
            'message' => 'حدث خطأ أثناء تحديث الكمية: ' . mysqli_error($conn)
        ]));
    }
    
    $message = "تم تحديث كمية المنتج في السلة";
} else {
    // 3. إذا كان المنتج غير موجود، نضيفه جديداً
    $insert_query = "INSERT INTO cart1 (session_id, product_id, name, price, img, quantity) 
                    VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($stmt, 'sisdsi', $session_id, $product_id, $name, $price, $image_path, $quantity);
    
    if (!mysqli_stmt_execute($stmt)) {
        die(json_encode([
            'success' => false,
            'message' => 'حدث خطأ أثناء إضافة المنتج: ' . mysqli_error($conn)
        ]));
    }
    
    $message = "تمت إضافة المنتج إلى السلة بنجاح";
}

// نجاح العملية
echo json_encode([
    'success' => true,
    'message' => $message,
    'redirect' => isset($_POST['redirect']) ? $_POST['redirect'] : 'cart1.php',
    'cart_count' => getCartCount($conn, $session_id)
]);

// دالة لحساب عدد المنتجات في السلة
function getCartCount($conn, $session_id) {
    $count_query = "SELECT COUNT(*) as count FROM cart1 WHERE session_id = ?";
    $stmt = mysqli_prepare($conn, $count_query);
    mysqli_stmt_bind_param($stmt, 's', $session_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
}
?>