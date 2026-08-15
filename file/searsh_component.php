<?php
// ملف searsh_component.php
$show_original_products = true; // متغير للتحكم في عرض المنتجات الأصلية
$search_results = [];

if(isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = mysqli_real_escape_string($conn, trim($_GET['search']));
    $search_query = "SELECT id, name, price, quantity, image, description FROM products 
                    WHERE name LIKE '%$search_term%' OR description LIKE '%$search_term%'";
    $search_result = mysqli_query($conn, $search_query);
    
    while($product = mysqli_fetch_assoc($search_result)) {
        $search_results[] = $product;
    }
    
    $show_original_products = empty($search_results); // لا تعرض المنتجات الأصلية إذا كانت هناك نتائج بحث
}
?>

<style>
/* أنماط مكون البحث */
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
    direction: rtl;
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
.search-results-container {
    margin: 30px 0;
}

.search-results-title {
    text-align: center;
    margin-bottom: 20px;
    color: #2c3e50;
    font-size: 24px;
}
</style>

<!-- شريط البحث -->
<div class="search-container">
    <form method="GET" action="" class="search-form">
        <input type="text" name="search" class="search-input" placeholder="ابحث عن منتج..." 
               value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
        <button type="submit" class="search-button">
            <i class="fas fa-search"></i>
        </button>
    </form>
</div>

<!-- عرض نتائج البحث إذا وجدت -->
<?php if(!empty($search_results)): ?>
    <div class="search-results-container">
        <h2 class="search-results-title">نتائج البحث عن "<?= htmlspecialchars($_GET['search']) ?>"</h2>
        <div class="product-container">
            <?php foreach($search_results as $product): 
                $is_available = ($product['quantity'] > 0);
                $max_quantity = min(100, $product['quantity']);
            ?>
            <div class="product-card">
                <?php if(!empty($product['image'])): ?>
                    <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-image">
                <?php endif; ?>
                <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                <div class="product-price"><?= number_format($product['price'], 2) ?> د.ل</div>
                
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
        <div style="text-align: center; margin-top: 20px;">
            <a href="products.php?section=<?= $section_id ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> العودة إلى منتجات القسم
            </a>
        </div>
    </div>
<?php elseif(isset($_GET['search'])): ?>
    <div class="no-results" style="text-align: center; padding: 30px;">
        <h3>لا توجد نتائج بحث مطابقة لـ "<?= htmlspecialchars($_GET['search']) ?>"</h3>
        <a href="products.php?section=<?= $section_id ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i> العودة إلى منتجات القسم
        </a>
    </div>
<?php endif; ?>