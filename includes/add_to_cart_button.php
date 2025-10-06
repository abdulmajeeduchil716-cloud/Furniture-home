<?php
function renderAddToCartButton($product_id, $stock) {
    if ($stock > 0) {
        echo '
        <form method="post" action="cart.php" class="add-to-cart-form">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="' . $product_id . '">
            <div class="quantity-wrapper">
                <input type="number" name="quantity" value="1" min="1" max="' . $stock . '" class="quantity-input">
                <button type="submit" class="add-to-cart-btn">Add to Cart</button>
            </div>
        </form>';
    } else {
        echo '<p class="out-of-stock">Out of Stock</p>';
    }
}
?>
