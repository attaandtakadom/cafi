<?php
// تفعيل التقارير للتصحيح
error_reporting(E_ALL);
ini_set('display_errors', 1);
file_put_contents('debug_cart.log', print_r([
    'timestamp' => date('Y-m-d H:i:s'),
    'session_id' => session_id(),
    'post_data' => $_POST,
    'server_data' => $_SERVER
], true), FILE_APPEND);
// بدء الجلسة
session_start();

var_dump($product['name']); // للتأكد من وجود القيمة

// تضمين ملف الاتصال بقاعدة البيانات
require_once("./include/connection.php");

// التحقق من أن الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'message' => 'يجب استخدام طريقة POST']));
}

// تسجيل بيانات POST للتصحيح
error_log("بيانات POST المستلمة: " . print_r($_POST, true));

// جلب البيانات بطريقة مرنة
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

// محاولة الحصول على الاسم من مصادر مختلفة
$name = '';
if (isset($_POST['name']) && !empty(trim($_POST['name']))) {
    $name = htmlspecialchars(strip_tags($_POST['name']));
} elseif (isset($_POST['product_name']) && !empty(trim($_POST['product_name']))) {
    $name = htmlspecialchars(strip_tags($_POST['product_name']));
}

// إذا لم يتم العثور على الاسم، جلبها من قاعدة البيانات
if (empty($name) && $product_id > 0) {
    $stmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $name = htmlspecialchars(strip_tags($row['name']));
    }
}

// التحقق من البيانات الأساسية
if ($product_id <= 0) {
    header('Content-Type: application/json');
    die(json_encode([
        'success' => false,
        'message' => 'معرف المنتج غير صالح',
        'received_data' => $_POST
    ]));
}

if (empty($name)) {
    header('Content-Type: application/json');
    die(json_encode([
        'success' => false,
        'message' => 'اسم المنتج مطلوب',
        'debug_info' => [
            'post_data' => $_POST,
            'session_id' => session_id()
        ]
    ]));
}

// باقي الكود كما هو...
?>