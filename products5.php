<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include("./include/connection.php");

// الحصول على معرف القسم من الرابط
$section_id = isset($_GET['section']) ? intval($_GET['section']) : 0;

// جلب معلومات القسم
$section_query = "SELECT * FROM section WHERE id = $section_id";
$section_result = mysqli_query($conn, $section_query);
$section = mysqli_fetch_assoc($section_result);

if(!$section) {
    header("Location: index.php");
    exit();
}

include("file/header6.php");

// استعلام المنتجات مع معالجة القيم الفارغة
$query = "SELECT id, name, price, image, quantity, 
          COALESCE(NULLIF(prounv, ''), 'متوفر') as prounv 
          FROM products 
          WHERE section_id = $section_id 
          ORDER BY id DESC";
$result = mysqli_query($conn, $query);
$products_count = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منتجات قسم <?= htmlspecialchars($section['section_name'] ?? '') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* الأنماط الأساسية */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f9f9f9;
            color: #333;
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
            cursor: pointer;
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.05);
        }
        
        /* بقية الأنماط ... */
    </style>
</head>
<body>
    <div class="container">
        <div class="section-header">
            <h1>منتجات قسم <?= htmlspecialchars($section['section_name'] ?? '') ?></h1>
            <p>عدد المنتجات: <?= $products_count ?></p>
        </div>

        <?php if($products_count > 0): ?>
        <div class="product-container">
            <?php while($product = mysqli_fetch_assoc($result)): ?>
            <div class="product-card">
                <div class="product-image">
                    <!-- تعديل الرابط هنا ليشير إلى details.php -->
                    <a href="details.php?id=<?= $product['id'] ?>">
                        <img src="<?= htmlspecialchars($product['image'] ?? 'images/default-product.jpg') ?>" 
                             alt="<?= htmlspecialchars($product['name'] ?? '') ?>">
                    </a>
                </div>
                <div class="product-info">
                    <h3 class="product-name">
                        <a href="details.php?id=<?= $product['id'] ?>">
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
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="no-products">
            <i class="fas fa-box-open fa-3x"></i>
            <h3>لا توجد منتجات في هذا القسم حالياً</h3>
        </div>
        <?php endif; ?>
    </div>

    <?php include "footer.php"; ?>
</body>
</html>