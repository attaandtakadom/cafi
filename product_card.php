<?php
$prounv = strtolower(trim($product['prounv'] ?? 'متوفر'));
$quantity = (int)($product['quantity'] ?? 0);
$is_available = ($quantity > 0);
$max_quantity = min(100, $quantity);

// تحويل سلسلة الألوان إلى مصفوفة
$colors = [];
if (!empty($product['colors'])) {
    $color_pairs = explode('||', $product['colors']);
    foreach ($color_pairs as $pair) {
        list($color_code, $color_name) = explode('::', $pair);
        $colors[] = [
            'code' => $color_code,
            'name' => $color_name
        ];
    }
}
?>






<div class="product-card">
<div class="product-image">
        <img src="<?= htmlspecialchars($product['image'] ?? 'images/default-product.jpg') ?>" 
             alt="<?= htmlspecialchars($product['name'] ?? '') ?>"
             class="main-product-image">
    </div>
    
    <div class="product-info">
        <h3 class="product-name"><?= htmlspecialchars($product['name'] ?? '') ?></h3>
        
        <div class="product-price"><?= number_format($product['price'], 2) ?> د.ل</div>
        
        <?php if (!empty($colors)): ?>
        <div class="color-options" style="margin: 15px 0;">
            <h4 style="margin-bottom: 8px; font-size: 14px;">الألوان المتاحة:</h4>
            <div class="color-switcher" style="display: flex; gap: 8px;">
                <?php foreach ($colors as $color): ?>
                <button class="color-btn" 
                        style="width: 30px; height: 30px; border-radius: 50%; 
                               background: <?= $color['code'] ?>; border: 2px solid #ddd;
                               cursor: pointer;"
                        data-color="<?= $color['code'] ?>"
                        title="<?= htmlspecialchars($color['name']) ?>"
                        onclick="switchProductColor(this, <?= $product['id'] ?>)">
                </button>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <form action="add_to_cart.php" method="post" class="add-to-cart-form">
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <input type="hidden" name="color" value="" class="selected-color">
            
            <button type="submit" class="add-to-cart-btn" <?= $is_available ? '' : 'disabled' ?>>
                <i class="fas fa-cart-plus"></i>
                <?= $is_available ? 'أضف إلى السلة' : 'غير متوفر' ?>
            </button>
        </form>
    </div>
    
    <?php if (!empty($colors)): ?>
    <div class="color-options">
        <span>الألوان:</span>
        <div class="color-switcher">
            <?php foreach ($colors as $color): ?>
            <button class="color-btn" 
                    style="background: <?= $color['code'] ?>"
                    data-color="<?= $color['code'] ?>"
                    onclick="selectColor(this, <?= $product['id'] ?>)"
                    title="<?= $color['name'] ?>"></button>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <input type="hidden" name="selected_color" class="selected-color">
</div>
