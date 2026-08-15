<?php
session_start();
include("./include/connection.php");
include("file/header5.php");

// معالجة البحث إذا تم إرساله
$search_results = [];
if(isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = mysqli_real_escape_string($conn, $_GET['search']);
    $search_query = "SELECT id, name, price, quantity, image, description FROM products 
                    WHERE name LIKE '%$search_term%' OR description LIKE '%$search_term%'";
    $search_result = mysqli_query($conn, $search_query);
    
    while($product = mysqli_fetch_assoc($search_result)) {
        $search_results[] = $product;
    }
}

// الحصول على الأقسام
$sections_query = "SELECT * FROM section ORDER BY id DESC";
$sections_result = mysqli_query($conn, $sections_query);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>أقسام المتجر</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* التنسيقات العامة */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f9f9f9;
            color: #333;
        }
        main {
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* شريط البحث */
        .search-container {
            margin: 20px auto;
            max-width: 600px;
            padding: 0 15px;
        }
        .search-form {
            display: flex;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 30px;
            overflow: hidden;
        }
        .search-input {
            flex: 1;
            padding: 12px 20px;
            border: none;
            font-size: 16px;
            outline: none;
        }
        .search-button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0 25px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .search-button:hover {
            opacity: 0.9;
        }

        /* نتائج البحث */
        .product-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            padding: 15px;
        }
        .product-card {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            background: #fff;
            transition: all 0.3s ease;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            padding: 15px;
            text-align: center;
        }
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: contain;
            margin-bottom: 15px;
        }
        .product-name {
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 10px;
        }
        .product-price {
            color: #e74c3c;
            font-weight: bold;
            font-size: 20px;
            margin-bottom: 15px;
        }
        .add-to-cart-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            transition: all 0.3s;
        }
        .add-to-cart-btn:hover {
            opacity: 0.9;
        }
        .add-to-cart-btn:disabled {
            background: #cccccc;
            cursor: not-allowed;
        }
        .quantity-control {
            display: flex;
            justify-content: center;
            margin: 15px 0;
        }
        .quantity-control button {
            background: #f0f0f0;
            border: none;
            width: 30px;
            height: 30px;
            cursor: pointer;
            font-size: 16px;
        }
        .quantity-input {
            width: 50px;
            text-align: center;
            margin: 0 5px;
        }

        /* شبكة الأقسام */
        .sections-header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px 0;
        }
        .sections-header h2 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .sections-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
            padding: 10px;
        }
        .section-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            text-align: center;
            text-decoration: none;
            color: inherit;
        }
        .section-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .section-image {
            position: relative;
            height: 180px;
            overflow: hidden;
        }
        .section-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }
        .section-card:hover .section-image img {
            transform: scale(1.05);
        }
        .section-info {
            padding: 20px;
        }
        .section-name {
            margin: 10px 0;
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
        }
        .section-products-count {
            color: #7f8c8d;
            font-size: 14px;
        }

        /* التكيف مع الشاشات الصغيرة */
        @media (max-width: 768px) {
            .sections-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }
    </style>
</head>
<body>
    <main>
        <!-- شريط البحث -->
        <div class="search-container">
            <form method="GET" action="" class="search-form">
                <input type="text" name="search" class="search-input" placeholder="ابحث عن منتج..." value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                <button type="submit" class="search-button">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>

        <?php if(!empty($search_results)): ?>
            <div class="product-container">
                <?php foreach($search_results as $product): 
                    // التحقق من التوفر بشكل مبسط
                    $is_available = ($product['quantity'] > 0);
                    $max_quantity = min(100, $product['quantity']);
                ?>
                    <div class="product-card">
                        <?php if(!empty($product['image'])): ?>
                            <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-image">
                        <?php endif; ?>
                        <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                        <div class="product-price"><?= number_format($product['price'], 2) ?> ر.س</div>
                        
                        <form action="add_to_cart.php" method="post" class="add-to-cart-form">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <input type="hidden" name="name" value="<?= htmlspecialchars($product['name']) ?>">
                            <input type="hidden" name="price" value="<?= $product['price'] ?>">
                            <input type="hidden" name="image" value="<?= $product['image'] ?>">
                            
                            <?php if($is_available): ?>
                                <div class="quantity-control">
                                    <button type="button" class="quantity-minus">-</button>
                                    <input type="number" name="quantity" value="1" min="1" max="<?= $max_quantity ?>" class="quantity-input">
                                    <button type="button" class="quantity-plus">+</button>
                                </div>
                            <?php endif; ?>
                            
                            <button type="submit" name="add_to_cart" class="add-to-cart-btn" <?= $is_available ? '' : 'disabled' ?>>
                                <i class="fas fa-cart-plus"></i>
                                <span><?= $is_available ? 'أضف إلى السلة' : 'غير متوفر' ?></span>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif(isset($_GET['search'])): ?>
            <div style="text-align: center; padding: 50px;">
                <h3>لا توجد نتائج بحث مطابقة</h3>
            </div>
        <?php endif; ?>

        <div class="sections-header">
            <h2>أقسام المتجر</h2>
            <p>تصفح منتجاتنا حسب الأقسام</p>
        </div>

        <!-- شبكة الأقسام -->
        <div class="sections-grid">
            <?php while($section = mysqli_fetch_assoc($sections_result)): 
                $count_query = "SELECT COUNT(*) as count FROM products WHERE section_id = " . $section['id'];
                $count_result = mysqli_query($conn, $count_query);
                $count = mysqli_fetch_assoc($count_result)['count'];
            ?>
                <a href="products.php?section=<?= $section['id'] ?>" class="section-card">
                    <div class="section-image">
                        <?php 
                        $base_url = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
                        $upload_dir = '/uploads/sections/';
                        $image_file = $section['default_image'];
                        $image_path = $_SERVER['DOCUMENT_ROOT'] . $upload_dir . $image_file;
                        $image_url = $base_url . $upload_dir . $image_file;
                        
                        if (file_exists($image_path)) {
                            $image_to_show = $image_url;
                        } else {
                            $image_to_show = $base_url . '/images/section-default.jpg';
                        }
                        ?>
                        <img src="<?= $image_to_show ?>" alt="<?= htmlspecialchars($section['section_name']) ?>" 
                             onerror="this.src='<?= $base_url ?>/images/section-default.jpg'">
                    </div>
                    <div class="section-info">
                        <h3 class="section-name"><?= htmlspecialchars($section['section_name']) ?></h3>
                        <div class="section-products-count"><?= $count ?> منتج</div>
                    </div>
                </a>
            <?php endwhile; ?>
        </div>
    </main>

    <script>
// التحكم في الكمية
document.querySelectorAll('.quantity-plus').forEach(button => {
    button.addEventListener('click', function() {
        const input = this.parentNode.querySelector('.quantity-input');
        const max = parseInt(input.getAttribute('max')) || 100;
        if (parseInt(input.value) < max) {
            input.value = parseInt(input.value) + 1;
        }
    });
});

document.querySelectorAll('.quantity-minus').forEach(button => {
    button.addEventListener('click', function() {
        const input = this.parentNode.querySelector('.quantity-input');
        if (parseInt(input.value) > 1) {
            input.value = parseInt(input.value) - 1;
        }
    });
});

// إرسال النموذج مع التوجيه إلى cart1.php
document.querySelectorAll('.add-to-cart-form').forEach(form => {
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        try {
            // عرض حالة التحميل
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإضافة...';
            submitBtn.disabled = true;
            
            // إضافة حقل redirect إلى البيانات المرسلة
            formData.append('redirect', 'cart1.php');
            
            const response = await fetch('add_to_cart.php', {
                method: 'POST',
                body: formData
            });
            
            if (!response.ok) {
                throw new Error('فشل في الاتصال بالخادم');
            }
            
            const data = await response.json();
            
            if(data.success) {
                // عرض رسالة نجاح
                showAlert('تمت إضافة المنتج إلى السلة بنجاح', 'success');
                
                // التوجيه إلى صفحة السلة بعد 1.5 ثانية
                setTimeout(() => {
                    window.location.href = data.redirect || 'cart1.php';
                }, 1500);
                
                // تحديث عدد السلة إذا كان موجوداً
                if(typeof updateCartCount === 'function') {
                    updateCartCount();
                }
            } else {
                showAlert(data.message || 'حدث خطأ أثناء الإضافة', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('حدث خطأ في الاتصال بالخادم', 'error');
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
});

// دالة لعرض الإشعارات
function showAlert(message, type) {
    const alertDiv = document.createElement('div');
    alertDiv.style.position = 'fixed';
    alertDiv.style.bottom = '20px';
    alertDiv.style.left = '50%';
    alertDiv.style.transform = 'translateX(-50%)';
    alertDiv.style.backgroundColor = type === 'success' ? '#27ae60' : '#e74c3c';
    alertDiv.style.color = 'white';
    alertDiv.style.padding = '15px 25px';
    alertDiv.style.borderRadius = '5px';
    alertDiv.style.boxShadow = '0 3px 10px rgba(0,0,0,0.2)';
    alertDiv.style.zIndex = '1000';
    alertDiv.style.transition = 'opacity 0.5s';
    alertDiv.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${message}`;
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.style.opacity = '0';
        setTimeout(() => alertDiv.remove(), 500);
    }, 3000);
}
</script>
    <?php include "footer.php"; ?>
</body>
</html>
