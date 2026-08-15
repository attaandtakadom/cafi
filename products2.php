<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include("./include/connection.php");

// الحصول على معرف القسم من الرابط
$section_id = isset($_GET['section']) ? intval($_GET['section']) : 0;

// جلب بيانات القسم
$section_query = "SELECT section_name FROM section WHERE id = ?";
$stmt = mysqli_prepare($conn, $section_query);
mysqli_stmt_bind_param($stmt, "i", $section_id);
mysqli_stmt_execute($stmt);
$section_result = mysqli_stmt_get_result($stmt);
$section = mysqli_fetch_assoc($section_result);

// معالجة البحث إذا تم إرساله
$search_results = [];
if(isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = mysqli_real_escape_string($conn, $_GET['search']);
    
    $search_query = "SELECT id, name, price, image, quantity, 
                    COALESCE(NULLIF(prounv, ''), 'متوفر') as prounv 
                    FROM products 
                    WHERE (name LIKE '%$search_term%' OR description LIKE '%$search_term%')
                    AND section_id = $section_id";
    
    $search_result = mysqli_query($conn, $search_query);
    
    while($product = mysqli_fetch_assoc($search_result)) {
        $search_results[] = $product;
    }
}

// جلب عدد المنتجات
$products_query = "SELECT p.* FROM products p 
                  WHERE p.section_id = ? 
                  AND p.quantity > 0";
$stmt = mysqli_prepare($conn, $products_query);
mysqli_stmt_bind_param($stmt, "i", $section_id);
mysqli_stmt_execute($stmt);
$products_result = mysqli_stmt_get_result($stmt);
$products_count = mysqli_num_rows($products_result);

// استعلام المنتجات مع معالجة القيم الفارغة
$query = "SELECT id, name, price, image, quantity, 
          COALESCE(NULLIF(prounv, ''), 'متوفر') as prounv 
          FROM products 
          WHERE section_id = $section_id 
          ORDER BY id DESC";
$result = mysqli_query($conn, $query);
$products_count = mysqli_num_rows($result);

// قيمة افتراضية إذا لم يوجد قسم
$section_name = $section['section_name'] ?? 'غير معروف';

include("file/header5.php");
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>منتجات قسم <?= htmlspecialchars($section['section_name'] ?? '') ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #f5f5f5;
    color: #333;
    margin: 0;
    padding: 0;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

main {
    flex: 1;
    padding: 20px;
    max-width: 1200px;
    margin: 0 auto;
    width: 100%;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.container {
    max-width: 1200px;
    margin: 20px auto;
    padding: 20px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 0 15px rgba(0,0,0,0.1);
}

.section-header {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--primary-color);
}

.search-container {
    margin: 20px auto;
    max-width: 600px;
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
}

.product-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.15);
}

.product-image {
    height: 220px;
    overflow: hidden;
    position: relative;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s;
}

.product-card:hover .product-image img {
    transform: scale(1.05);
}

.product-info {
    padding: 15px;
}

.product-name {
    font-size: 18px;
    margin: 10px 0;
    color: #2c3e50;
    font-weight: 700;
}

.product-name a {
    color: inherit;
    text-decoration: none;
}

.product-price {
    font-weight: bold;
    color: var(--primary-color);
    font-size: 20px;
    margin: 12px 0;
}

.availability-status {
    margin: 10px 0;
    font-weight: bold;
    padding: 5px 10px;
    border-radius: 5px;
    display: inline-block;
}

.available {
    background-color: rgba(39, 174, 96, 0.1);
    color: var(--available-color);
}

.not-available {
    background-color: rgba(231, 76, 60, 0.1);
    color: var(--not-available-color);
}

.quantity-control {
    display: flex;
    align-items: center;
    margin: 15px 0;
    justify-content: center;
}

.quantity-control button {
    width: 35px;
    height: 35px;
    background: #f8f9fa;
    border: 1px solid #ddd;
    cursor: pointer;
    font-size: 16px;
    transition: all 0.2s;
}

.quantity-control button:hover {
    background: #e9ecef;
}

.quantity-input {
    width: 60px;
    text-align: center;
    margin: 0 8px;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 16px;
}

.add-to-cart-btn {
    background: var(--primary-color);
    color: white;
    border: none;
    padding: 12px;
    border-radius: 6px;
    cursor: pointer;
    width: 100%;
    font-size: 16px;
    font-weight: bold;
    transition: background 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.add-to-cart-btn:hover {
    background: var(--secondary-color);
}

.add-to-cart-btn:disabled {
    background: #95a5a6;
    cursor: not-allowed;
}

.no-products {
    text-align: center;
    padding: 50px;
    font-size: 18px;
    color: #7f8c8d;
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

.back-to-top {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 50px;
    height: 50px;
    background: var(--primary-color);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    opacity: 0;
    transition: all 0.3s;
    z-index: 99;
}

.back-to-top.active {
    opacity: 1;
}

.back-to-top:hover {
    background: var(--secondary-color);
    transform: scale(1.1);
}

@media (max-width: 768px) {
    .product-container {
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    }
}
</style>
</head>

<body>
<main>
<div class="container">
    <!-- عرض اسم القسم وعدد المنتجات -->
    <div class="section-header">
        <h1>منتجات قسم <?= htmlspecialchars($section_name, ENT_QUOTES, 'UTF-8') ?></h1>
        <p>عدد المنتجات: <?= $products_count ?></p>
    </div>

    <!-- شريط البحث -->
    <div class="search-container">
        <form method="GET" action="" class="search-form">
            <input type="hidden" name="section" value="<?= $section_id ?>">
            <input type="text" name="search" class="search-input" 
                   placeholder="ابحث عن منتج..." 
                   value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
            <button type="submit" class="search-button">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>

    <?php if(isset($_GET['search']) && empty($search_results)): ?>
        <!-- رسالة عدم وجود نتائج بحث -->
        <div style="text-align: center; padding: 20px;">
            <h3>لا توجد نتائج بحث مطابقة لـ "<?= htmlspecialchars($_GET['search']) ?>"</h3>
            <a href="?section=<?= $section_id ?>" class="back-btn">
                <i class="fas fa-arrow-right"></i> عرض جميع منتجات القسم
            </a>
        </div>
    
    <?php elseif(!empty($search_results)): ?>
        <!-- عرض نتائج البحث -->
        <div class="product-container">
            <?php foreach($search_results as $product): 
                $prounv = strtolower(trim($product['prounv'] ?? 'متوفر'));
                $quantity = (int)($product['quantity'] ?? 0);
                $is_available = ($quantity > 0) && (
                    $prounv === 'متوفر' || 
                    $prounv === 'نعم' || 
                    $prounv === '1' || 
                    $prounv === 'yes' || 
                    $prounv === 'available'
                );
                $max_quantity = min(100, $quantity);
            ?>
                <div class="product-card">
                    <div class="product-image">
                        <a href="details.php?id=<?= $product['id'] ?>">
                            <img src="<?= htmlspecialchars($product['image'] ?? 'images/default-product.jpg') ?>" 
                                 alt="<?= htmlspecialchars($product['name'] ?? '') ?>">
                        </a>
                    </div>
                    
                    <div class="product-info">
                        <h3 class="product-name">
                            <a href="product_details.php?id=<?= (int)$product['id'] ?>">
                                <?= htmlspecialchars($product['name'] ?? '') ?>
                            </a>
                        </h3>
                        
                        <div class="product-price">
                            <?= number_format((float)($product['price'] ?? 0), 2) ?> د.ل
                        </div>
                        
                        <div class="availability-status <?= $is_available ? 'available' : 'not-available' ?>">
                            <?= $is_available ? 'متوفر ('.$quantity.')' : 'غير متوفر' ?>
                        </div>
                        
                        <form action="add_to_cart.php" method="post" class="add-to-cart-form">
                            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                            <input type="hidden" name="name" value="<?= htmlspecialchars($product['name'] ?? '') ?>">
                            <input type="hidden" name="price" value="<?= (float)($product['price'] ?? 0) ?>">
                            <input type="hidden" name="image" value="<?= htmlspecialchars($product['image'] ?? '') ?>">
                            
                            <?php if($is_available): ?>
                                <div class="quantity-control">
                                    <button type="button" class="quantity-minus">-</button>
                                    <input type="number" name="quantity" value="1" min="1" 
                                           max="<?= $max_quantity ?>" class="quantity-input">
                                    <button type="button" class="quantity-plus">+</button>
                                </div>
                            <?php endif; ?>
                            
                            <button type="submit" name="add_to_cart" class="add-to-cart-btn" <?= $is_available ? '' : 'disabled' ?>>
                                <i class="fas fa-cart-plus"></i>
                                <span><?= $is_available ? 'أضف إلى السلة' : 'غير متوفر' ?></span>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    
    <?php elseif($products_count > 0): ?>
        <!-- عرض جميع منتجات القسم -->
        <div class="product-container">
            <?php while($product = mysqli_fetch_assoc($result)): 
                $prounv = strtolower(trim($product['prounv'] ?? 'متوفر'));
                $quantity = (int)($product['quantity'] ?? 0);
                $is_available = ($quantity > 0) && (
                    $prounv === 'متوفر' || 
                    $prounv === 'نعم' || 
                    $prounv === '1' || 
                    $prounv === 'yes' || 
                    $prounv === 'available'
                );
                $max_quantity = min(100, $quantity);
            ?>
                <div class="product-card">
                    <div class="product-image">
                        <a href="details.php?id=<?= $product['id'] ?>">
                            <img src="<?= htmlspecialchars($product['image'] ?? 'images/default-product.jpg') ?>" 
                                 alt="<?= htmlspecialchars($product['name'] ?? '') ?>">
                        </a>
                    </div>
                    
                    <div class="product-info">
                        <h3 class="product-name">
                            <a href="product_details.php?id=<?= (int)$product['id'] ?>">
                                <?= htmlspecialchars($product['name'] ?? '') ?>
                            </a>
                        </h3>
                        
                        <div class="product-price">
                            <?= number_format((float)($product['price'] ?? 0), 2) ?> د.ل
                        </div>
                        
                        <div class="availability-status <?= $is_available ? 'available' : 'not-available' ?>">
                            <?= $is_available ? 'متوفر ('.$quantity.')' : 'غير متوفر' ?>
                        </div>
                        
                        <form action="add_to_cart.php" method="post" class="add-to-cart-form">
                            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                            <input type="hidden" name="name" value="<?= htmlspecialchars($product['name'] ?? '') ?>">
                            <input type="hidden" name="price" value="<?= (float)($product['price'] ?? 0) ?>">
                            <input type="hidden" name="image" value="<?= htmlspecialchars($product['image'] ?? '') ?>">
                            
                            <?php if($is_available): ?>
                                <div class="quantity-control">
                                    <button type="button" class="quantity-minus">-</button>
                                    <input type="number" name="quantity" value="1" min="1" 
                                           max="<?= $max_quantity ?>" class="quantity-input">
                                    <button type="button" class="quantity-plus">+</button>
                                </div>
                            <?php endif; ?>
                            
                            <button type="submit" name="add_to_cart" class="add-to-cart-btn" <?= $is_available ? '' : 'disabled' ?>>
                                <i class="fas fa-cart-plus"></i>
                                <span><?= $is_available ? 'أضف إلى السلة' : 'غير متوفر' ?></span>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="index.php" class="back-btn">
                <i class="fas fa-arrow-right"></i> العودة للرئيسية
            </a>
        </div>
    
    <?php else: ?>
        <!-- رسالة عدم وجود منتجات -->
        <div class="no-products">
            <i class="fas fa-box-open fa-3x" style="color: #bdc3c7; margin-bottom: 20px;"></i>
            <h3>لا توجد منتجات في هذا القسم حالياً</h3>
            <a href="index.php" class="back-btn">
                <i class="fas fa-arrow-right"></i> العودة للرئيسية
            </a>
        </div>
    <?php endif; ?>
</div>

<a href="#" class="back-to-top">
    <i class="fas fa-chevron-up"></i>
</a>
</main>

<?php include "footer.php"; ?>

<script>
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

// زر العودة لأعلى الصفحة
window.addEventListener('scroll', function() {
    const backToTop = document.querySelector('.back-to-top');
    if (window.pageYOffset > 300) {
        backToTop.classList.add('active');
    } else {
        backToTop.classList.remove('active');
    }
});

document.querySelector('.back-to-top').addEventListener('click', function(e) {
    e.preventDefault();
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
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
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإضافة...';
            submitBtn.disabled = true;
            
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
                showAlert('تمت إضافة المنتج إلى السلة بنجاح', 'success');
                setTimeout(() => {
                    window.location.href = data.redirect || 'cart1.php';
                }, 1500);
                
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
</body>
</html>