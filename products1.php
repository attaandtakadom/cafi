<?php
session_start();
include("./include/connection.php");
include("file/header6.php");

// الحصول على معرف القسم من الرابط
$section_id = isset($_GET['section']) ? intval($_GET['section']) : 0;

// الحصول على معلومات القسم
$section_query = "SELECT * FROM section WHERE id = $section_id";
$section_result = mysqli_query($conn, $section_query);
$section = mysqli_fetch_assoc($section_result);

// إذا لم يتم العثور على القسم، إعادة التوجيه للصفحة الرئيسية
if(!$section) {
    header("Location: index.php");
    exit();
}

// البحث عن المنتجات
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// بناء استعلام المنتجات حسب القسم
$query = "SELECT * FROM products WHERE section_id = $section_id";
if(!empty($search)) {
    $query .= " AND (name LIKE '%$search%' OR description LIKE '%$search%')";
}
$query .= " ORDER BY id DESC";

$result = mysqli_query($conn, $query);
$products_count = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منتجات قسم <?= htmlspecialchars($section['section_name']) ?></title>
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
        
        /* محرك البحث */
        .search-container {
            margin: 20px 0;
            display: flex;
            gap: 10px;
        }
        .search-input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 30px;
            font-size: 16px;
            outline: none;
            transition: all 0.3s;
        }
        .search-input:focus {
            border-color: #3498db;
            box-shadow: 0 0 10px rgba(52, 152, 219, 0.2);
        }
        .search-btn {
            background: #3498db;
            color: white;
            border: none;
            border-radius: 30px;
            padding: 0 25px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        .search-btn:hover {
            background: #2980b9;
        }
        
        /* عنوان الصفحة */
        .products-header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px 0;
            background: #f0f8ff;
            border-radius: 10px;
        }
        .products-header h2 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .back-to-sections {
            display: inline-block;
            margin-top: 15px;
            color: #3498db;
            text-decoration: none;
            font-size: 14px;
        }
        .back-to-sections:hover {
            text-decoration: underline;
        }
        
        /* شبكة المنتجات */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
            padding: 10px;
        }
        
        /* بطاقة المنتج */
        .product-card {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* صورة المنتج */
        .product-image {
            position: relative;
            height: 200px;
            overflow: hidden;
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
        .availability-label {
            position: absolute;
            top: 10px;
            left: 10px;
            background: #e74c3c;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
        }
        
        /* معلومات المنتج */
        .product-info {
            padding: 15px;
        }
        .product-name {
            margin: 10px 0;
            font-size: 16px;
            height: 40px;
            overflow: hidden;
        }
        .product-name a {
            color: #2c3e50;
            text-decoration: none;
            transition: color 0.3s;
        }
        .product-name a:hover {
            color: #e74c3c;
        }
        .product-price {
            color: #e74c3c;
            font-weight: bold;
            font-size: 18px;
            margin: 10px 0;
        }
        
        /* زر الإضافة إلى السلة */
        .add-to-cart-btn {
            width: 100px;
            padding: 8 12px;
            background:rgb(143, 220, 243);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 10px;
        }
        .add-to-cart-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }
        .add-to-cart-btn:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
        }
        
        /* عناصر التحكم بالكمية */
        .quantity-control {
            display: flex;
            margin: 15px 0;
            align-items: center;
            justify-content: center;
        }
        .quantity-control button {
            width: 28px;
            height: 28px;
            background: #f1f1f1;
            border: 1px solid #ddd;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            transition: all 0.2s;
        }
        .quantity-control button:hover {
            background: #e0e0e0;
        }
        .quantity-input {
            width: 45px;
            height: 28px;
            text-align: center;
            border: 1px solid #ddd;
            margin: 0 5px;
            font-size: 14px;
        }
        
        /* رسالة عدم وجود منتجات */
        .no-products {
            text-align: center;
            padding: 50px;
            grid-column: 1 / -1;
        }
        .no-products i {
            font-size: 50px;
            color: #95a5a6;
            margin-bottom: 20px;
        }
        
        /* زر العودة لأعلى الصفحة */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            font-size: 24px;
            cursor: pointer;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: 9999;
            display: flex;
            justify-content: center;
            align-items: center;
            text-decoration: none;
            pointer-events: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            border: none;
            outline: none;
        }
        .back-to-top.active {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
        }
        .back-to-top:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }
        
        /* التكيف مع الشاشات الصغيرة */
        @media (max-width: 768px) {
            .search-container {
                flex-direction: column;
            }
            .search-btn {
                padding: 12px;
            }
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }
    </style>
</head>
<body>
    <main>
        <!-- محرك البحث داخل القسم -->
        <form method="GET" class="search-container">
            <input type="hidden" name="section" value="<?= $section_id ?>">
            <input type="text" name="search" class="search-input" placeholder="ابحث في قسم <?= htmlspecialchars($section['section_name']) ?>..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="search-btn">
                <i class="fas fa-search"></i> بحث
            </button>
        </form>
        
        <!-- عنوان الصفحة -->
        <div class="products-header">
            <h2>منتجات قسم <?= htmlspecialchars($section['section_name']) ?></h2>
            <p>عرض <?= $products_count ?> منتج</p>
            <a href="index.php" class="back-to-sections">
                <i class="fas fa-arrow-right"></i> العودة لقائمة الأقسام
            </a>
        </div>
        
        <!-- شبكة المنتجات -->
        <div class="products-grid">
            <?php if($products_count > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): 
                    $is_available = ($row['prounv'] ?? '') !== 'غير متوفر';
                ?>
                    <div class="product-card">
                        <div class="product-image">
                            <a href="details1.php?id=<?= (int)$row['id'] ?>">
                                <img src="<?= htmlspecialchars($row['image']) ?>" 
                                     alt="<?= htmlspecialchars($row['name']) ?>"
                                     onerror="this.src='images/default-product.jpg'">
                                <?php if(!$is_available): ?>
                                    <span class="availability-label">غير متوفر</span>
                                <?php endif; ?>
                            </a>
                        </div>
                        
                        <div class="product-info">
                            <h3 class="product-name">
                                <a href="details.php?id=<?= (int)$row['id'] ?>">
                                    <?= htmlspecialchars($row['name']) ?>
                                </a>
                            </h3>
                            
                            <div class="product-price">
                                <?= number_format((float)$row['price'], 2) ?> د.ل
                            </div>
                            
                            <form action="add_to_cart.php" method="post" class="add-to-cart-form">
                                <input type="hidden" name="product_id" value="<?= (int)$row['id'] ?>">
                                <input type="hidden" name="name" value="<?= htmlspecialchars($row['name']) ?>">
                                <input type="hidden" name="price" value="<?= (float)$row['price'] ?>">
                                <input type="hidden" name="image" value="<?= htmlspecialchars($row['image']) ?>">
                                
                                <div class="quantity-control">
                                    <button type="button" class="quantity-minus">-</button>
                                    <input type="number" name="quantity" value="1" min="1" max="100" class="quantity-input">
                                    <button type="button" class="quantity-plus">+</button>
                                </div>
                                
                                <button type="submit" name="add_to_cart" class="add-to-cart-btn" 
                                    <?= $is_available ? '' : 'disabled' ?>>
                                    <i class="fas fa-cart-plus"></i>
                                    <span>أضف للسلة</span>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-products">
                    <i class="fas fa-box-open"></i>
                    <h3>لا توجد منتجات في هذا القسم</h3>
                    <p>لم يتم العثور على أي منتجات تطابق معايير البحث</p>
                    <a href="products.php?section=<?= $section_id ?>" class="btn" style="margin-top: 20px;">عرض جميع منتجات القسم</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- زر العودة لأعلى الصفحة -->
    <a href="#" class="back-to-top">
        <i class="fas fa-chevron-up"></i>
    </a>
    
    <script>
        // التحكم في الكمية
        document.querySelectorAll('.quantity-plus').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentNode.querySelector('.quantity-input');
                if (parseInt(input.value) < 100) {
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
        document.addEventListener('DOMContentLoaded', function() {
            const backToTop = document.querySelector('.back-to-top');
            
            window.addEventListener('scroll', function() {
                if (window.pageYOffset > 300) {
                    backToTop.classList.add('active');
                } else {
                    backToTop.classList.remove('active');
                }
            });
            
            backToTop.addEventListener('click', function(e) {
                e.preventDefault();
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        });
    </script>
    
    <?php include "footer.php"; ?>
</body>
</html>