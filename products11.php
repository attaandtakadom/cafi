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

// جلب جميع منتجات القسم
$query = "SELECT p.id, p.name, p.price, p.image, p.quantity, 
GROUP_CONCAT(DISTINCT c.color_code, '::', c.color_name SEPARATOR '||') as colors,
COALESCE(NULLIF(p.prounv, ''), 'متوفر') as prounv 
FROM products p
LEFT JOIN product_colors pc ON p.id = pc.product_id
LEFT JOIN colors c ON pc.color_id = c.id
WHERE p.section_id = $section_id 
GROUP BY p.id
ORDER BY p.id DESC";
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
.color-options {
    margin: 10px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.color-switcher {
    display: flex;
    gap: 8px;
}

.color-btn {
    width: 25px;
    height: 25px;
    border-radius: 50%;
    border: 2px solid #ddd;
    cursor: pointer;
    transition: all 0.3s;
}

.color-btn.selected {
    border-color: #000;
    transform: scale(1.1);
}

.color-btn:hover {
    transform: scale(1.1);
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

    <?php if(isset($_GET['search'])): ?>
        <?php if(!empty($search_results)): ?>
            <!-- عرض نتائج البحث -->
            <div class="search-results-section" style="margin-bottom: 40px;">
                <h2 style="text-align: center; margin-bottom: 20px; color: #2c3e50;">
                    نتائج البحث عن "<?= htmlspecialchars($_GET['search']) ?>"
                </h2>
                <div class="product-container">
                    <?php foreach($search_results as $product): 
                        include('product_card.php');
                    endforeach; ?>
                </div>
            </div>
            
            <!-- فاصل بين نتائج البحث وباقي المنتجات -->
            <hr style="margin: 30px 0; border: 1px solid #eee;">
            
            <h2 style="text-align: center; margin-bottom: 20px; color: #2c3e50;">
                جميع منتجات القسم
            </h2>
        <?php else: ?>
            <!-- رسالة عدم وجود نتائج بحث -->
            <div class="no-search-results" style="text-align: center; padding: 30px; background: #f8f9fa; border-radius: 8px; margin-bottom: 30px;">
                <i class="fas fa-search fa-3x" style="color: #bdc3c7; margin-bottom: 15px;"></i>
                <h3>لا توجد نتائج بحث عن "<?= htmlspecialchars($_GET['search']) ?>" في هذا القسم</h3>
                <p>يمكنك تجربة مصطلحات بحث أخرى أو تصفح جميع منتجات القسم أدناه</p>
            </div>
            
            <h2 style="text-align: center; margin-bottom: 20px; color: #2c3e50;">
                جميع منتجات القسم
            </h2>
        <?php endif; ?>
    <?php endif; ?>

    <?php if($products_count > 0): ?>
        <!-- عرض جميع منتجات القسم -->
        <div class="product-container">
            <?php 
            // إعادة تعيين مؤشر النتائج لضمان عرض جميع المنتجات
            mysqli_data_seek($result, 0);
            while($product = mysqli_fetch_assoc($result)): 
                include('product_card.php');
            endwhile; ?>
        </div>
    <?php else: ?>
        <!-- رسالة عدم وجود منتجات -->
        <div class="no-products">
            <i class="fas fa-box-open fa-3x" style="color: #bdc3c7; margin-bottom: 20px;"></i>
            <h3>لا توجد منتجات في هذا القسم حالياً</h3>
        </div>
    <?php endif; ?>
    
    <div style="text-align: center; margin-top: 30px;">
        <a href="index.php" class="back-btn">
            <i class="fas fa-arrow-right"></i> العودة للرئيسية
        </a>
    </div>
</div>

<!-- باقي الأكواد تبقى كما هي -->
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
// اختيار اللون
document.querySelectorAll('.color-option').forEach(option => {
    option.addEventListener('click', function() {
        // إزالة التحديد من جميع الألوان
        this.parentNode.querySelectorAll('.color-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        
        // تحديد اللون المختار
        this.classList.add('selected');
        
        // تحديث الحقل المخفي
        const productCard = this.closest('.product-card');
        productCard.querySelector('.selected-color').value = this.getAttribute('data-color');
    });
});

// إرسال النموذج
document.querySelectorAll('.add-to-cart-form').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const productCard = this.closest('.product-card');
        const selectedColor = productCard.querySelector('.selected-color').value;
        
        // إضافة اللون للبيانات المرسلة
        formData.append('selected_color', selectedColor);
        
        // إرسال البيانات
        fetch('add_to_cart.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
            } else {
                alert('حدث خطأ: ' + data.message);
            }
        });
    });
});



</script></body>
</html>