<?php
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
