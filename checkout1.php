<?php
session_start();

// تسجيل الأخطاء في ملف خاص
ini_set('error_log', __DIR__ . '/checkout_errors.log');
error_log('بدء عملية الدفع - الجلسة: ' . session_id());

// التحقق من عمل الجلسات
if (!isset($_SESSION['test'])) {
    $_SESSION['test'] = 'session_works';
    if(!isset($_SESSION['test'])) {
        die("الجلسات لا تعمل! تحقق من إعدادات PHP.ini");
    }
}

include("./include/connection.php");

// ضبط ترميز قاعدة البيانات
mysqli_set_charset($conn, "utf8mb4");

// التحقق من اتصال قاعدة البيانات
if (!$conn) {
    $error_msg = "فشل الاتصال بقاعدة البيانات: " . mysqli_connect_error();
    error_log($error_msg);
    die($error_msg);
}

$session_id = session_id();

// استعلام محتويات السلة مع التحقق من المخزون
$cart_query = "SELECT c.*, p.image as product_image, p.name as product_name, p.price as product_price, 
               p.quantity as stock_quantity 
               FROM cart1 c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.session_id = ? AND p.quantity >= c.quantity";
$stmt = mysqli_prepare($conn, $cart_query);
mysqli_stmt_bind_param($stmt, 's', $session_id);
mysqli_stmt_execute($stmt);
$cart_items = mysqli_stmt_get_result($stmt);

// التحقق من وجود عناصر في السلة
if (mysqli_num_rows($cart_items) == 0) {
    $_SESSION['error'] = "عربة التسوق فارغة أو بعض المنتجات لم تعد متوفرة بالكمية المطلوبة";
    header("Location: cart1.php");
    exit();
}

// معالجة إرسال الطلب
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['complete_order'])) {
    
    // تنظيف المدخلات
    $customer_name = mysqli_real_escape_string($conn, $_POST['customer_name']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $total_amount = floatval($_POST['total_amount']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
    $invoice_name = isset($_POST['invoice_name']) ? mysqli_real_escape_string($conn, $_POST['invoice_name']) : "";

    // بدء المعاملة
    // بدء المعاملة
mysqli_begin_transaction($conn);

try {
    // 1. إضافة الطلب الرئيسي
    $order_query = "INSERT INTO orders1 (
        customer_name, 
        phone, 
        shipping_address, 
        total_amount, 
        status, 
        session_id, 
        user_id,
        payment_method,
        invoice_name,
        order_date
    ) VALUES (?, ?, ?, ?, 'جديد', ?, ?, ?, ?, NOW())";

    $stmt = mysqli_prepare($conn, $order_query);
    if (!$stmt) {
        $error_msg = "خطأ في إعداد استعلام الطلب: " . mysqli_error($conn);
        error_log($error_msg);
        throw new Exception($error_msg);
    }

    // ربط المعلمات مع تحديد أنواعها
    // أنواع البيانات: s = string, d = double, i = integer
    $bind_result = mysqli_stmt_bind_param($stmt, "sssdiss", 
        $customer_name, 
        $phone, 
        $address, 
        $total_amount,
        $session_id,
        $user_id,
        $payment_method,
        $invoice_name
    );

    if (!$bind_result) {
        $error_msg = "خطأ في ربط معلمات الطلب: " . mysqli_stmt_error($stmt);
        error_log($error_msg);
        throw new Exception($error_msg);
    }

    $execute_result = mysqli_stmt_execute($stmt);
    if (!$execute_result) {
        $error_msg = "خطأ في تنفيذ استعلام الطلب: " . mysqli_stmt_error($stmt);
        error_log($error_msg);
        throw new Exception($error_msg);
    }

    $order_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    error_log("تم إنشاء الطلب رقم: $order_id");
    
    // ... [بقية الكود] ...
        // 2. إضافة عناصر الطلب إلى order_details
        mysqli_data_seek($cart_items, 0);
        $item_counter = 0;
        
        while ($item = mysqli_fetch_assoc($cart_items)) {
            $item_counter++;
            
            // التحقق من صحة بيانات المنتج
            if (empty($item['product_id']) || empty($item['product_name']) || 
                !is_numeric($item['product_price']) || !is_numeric($item['quantity'])) {
                error_log("بيانات منتج غير صالحة في السلة: " . print_r($item, true));
                continue;
            }

            // إدراج تفاصيل المنتج
            $detail_query = "INSERT INTO order_details (
                order_id, 
                product_id, 
                product_name, 
                product_price, 
                product_quantity
            ) VALUES (?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $detail_query);
            if (!$stmt) {
                throw new Exception("خطأ في إعداد استعلام تفاصيل الطلب: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param($stmt, "iisdi", 
                $order_id, 
                $item['product_id'], 
                $item['product_name'], 
                $item['product_price'], 
                $item['quantity']
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("خطأ في إضافة تفاصيل الطلب: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);

            // 3. تحديث المخزون
            $update_query = "UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?";
            $stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt, "iii", $item['quantity'], $item['product_id'], $item['quantity']);
            mysqli_stmt_execute($stmt);

            if (mysqli_affected_rows($conn) == 0) {
                throw new Exception("فشل تحديث المخزون للمنتج ID: {$item['product_id']}");
            }
            mysqli_stmt_close($stmt);
        }

        // التحقق من إضافة أي منتجات
        if ($item_counter == 0) {
            throw new Exception("لم يتم إضافة أي منتجات للطلب");
        }

        // 4. تفريغ السلة
        $delete_query = "DELETE FROM cart1 WHERE session_id = ?";
        $stmt = mysqli_prepare($conn, $delete_query);
        mysqli_stmt_bind_param($stmt, "s", $session_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // تأكيد المعاملة
        mysqli_commit($conn);

        // تخزين بيانات الطلب في الجلسة
        $_SESSION['order_id'] = $order_id;
        $_SESSION['order_completed'] = true;
        $_SESSION['order_details'] = [
            'customer_name' => $customer_name,
            'total_amount' => $total_amount,
            'order_date' => date('Y-m-d H:i:s')
        ];

        error_log("تم إكمال الطلب بنجاح رقم: $order_id");

        // إرسال إلى صفحة النجاح
        header("Location: order_success.php");
        exit();

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error_msg = "حدث خطأ في معالجة طلبك: " . $e->getMessage();
        $_SESSION['error'] = $error_msg;
        error_log($error_msg);
        header("Location: checkout.php");
        exit();
    }
}

include("file/header5.php");
?>

<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إتمام عملية الشراء</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
body {
            font-family: 'Tahoma', sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        
        .checkout-container {
            max-width: 1000px;
            margin: 20px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .checkout-steps {
            margin-top: 30px;
        }
        
        .step {
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 20px;
            background: #fff;
        }
        
        .step.active {
            border-color: #4CAF50;
        }
        
        .order-summary {
            margin: 15px 0;
        }
        
        .order-item {
            display: flex;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .order-item img {
            margin-right: 15px;
            max-width: 60px;
            max-height: 60px;
            border-radius: 4px;
            object-fit: cover;
        }
        
        .order-item-details {
            flex: 1;
        }
        
        .order-total {
            padding: 15px;
            text-align: left;
            font-size: 1.2em;
            border-top: 2px solid #4CAF50;
            background: #f9f9f9;
            margin-top: 10px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: 'Tahoma', sans-serif;
        }
        
        .checkout-btn {
            background: #4CAF50;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
            width: 100%;
            transition: background 0.3s;
        }
        
        .checkout-btn:hover {
            background: #45a049;
        }
        
        .error-message {
            color: #d9534f;
            background: #f2dede;
            border: 1px solid #ebccd1;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        
        @media (max-width: 768px) {
            .checkout-container {
                padding: 10px;
            }
            
            .order-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .order-item img {
                margin-bottom: 10px;
                margin-right: 0;
            }
        }    </style>
</head>
<body>
    <div class="checkout-container">
        <h1>إتمام عملية الشراء</h1>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="error-message">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <div class="checkout-steps">
            <!-- الخطوة 1: تأكيد الطلب -->
            <div class="step active">
                <h2>1. تأكيد الطلب</h2>
                <div class="order-summary">
                    <?php
                    $total = 0;
                    mysqli_data_seek($cart_items, 0);
                    while ($item = mysqli_fetch_assoc($cart_items)) {
                        $item_total = $item['product_price'] * $item['quantity'];
                        $total += $item_total;
                        echo '<div class="order-item">';
                        
                        $image_path = $item['product_image'];
                        if (strpos($image_path, '../') === 0) {
                            $image_path = substr($image_path, 3);
                        } elseif (!file_exists($image_path)) {
                            $image_path = 'images/default-product.jpg';
                        }
                        
                        echo '<img src="'.$image_path.'" alt="'.$item['product_name'].'">';
                        echo '<div class="order-item-details">';
                        echo '<h3>'.$item['product_name'].'</h3>';
                        echo '<p>الكمية: '.$item['quantity'].' × '.number_format($item['product_price'], 2).' د.ل</p>';
                        echo '</div>';
                        echo '<span>'.number_format($item_total, 2).' د.ل</span>';
                        echo '</div>';
                    }
                    ?>
                    <div class="order-total">
                        <strong>المجموع الكلي: <?= number_format($total, 2) ?> د.ل</strong>
                    </div>
                </div>
            </div>
            
            <!-- الخطوة 2: معلومات الشحن -->
            <div class="step">
                <h2>2. معلومات الشحن والدفع</h2>
                <form method="post" action="checkout.php" onsubmit="return validateCheckoutForm()">
                    <div class="form-group">
                        <label>الاسم الكامل: <span class="required">*</span></label>
                        <input type="text" name="customer_name" required 
                               value="<?= isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>عنوان التوصيل: <span class="required">*</span></label>
                        <textarea name="address" rows="3" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>رقم الهاتف: <span class="required">*</span></label>
                        <input type="tel" name="phone" required 
                               value="<?= isset($_SESSION['user_phone']) ? htmlspecialchars($_SESSION['user_phone']) : '' ?>"
                               pattern="[0-9]{10,15}" title="يجب أن يتكون رقم الهاتف من 10 إلى 15 رقمًا">
                    </div>
                    
                    <div class="form-group">
                        <label>طريقة الدفع: <span class="required">*</span></label>
                        <select name="payment_method" required>
                            <option value="cash">نقداً عند الاستلام</option>
                            <option value="bank">تحويل بنكي</option>
                            <option value="card">بطاقة ائتمان</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>اسم صاحب الفاتورة (اختياري):</label>
                        <input type="text" name="invoice_name">
                    </div>
                    
                    <input type="hidden" name="total_amount" value="<?= $total ?>">
                    
                    <button type="submit" name="complete_order" class="checkout-btn">
                        <i class="fas fa-check-circle"></i> تأكيد الطلب
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function validateCheckoutForm() {
            const phone = document.querySelector('input[name="phone"]').value;
            if (!/^[0-9]{10,15}$/.test(phone)) {
                alert('يجب أن يتكون رقم الهاتف من 10 إلى 15 رقمًا');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>

<?php 
include "footer.php"; 
mysqli_close($conn);
?>

