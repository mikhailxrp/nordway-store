<?php

require_once ROOT . 'app/services/cart.php';
require_once ROOT . 'app/services/related-products.php';
require_once ROOT . 'app/helpers/reviews.php';

$cart = getCartDetails();

renderTemplate('pages/cart/view.tpl', [
    'cart'            => $cart,
    'relatedProducts' => getRelatedProductCards(array_column($cart['items'], 'product_id')),
]);
