<?php

require_once ROOT . 'app/services/cart.php';

$cart = getCartDetails();

renderTemplate('pages/cart/view.tpl', [
    'cart' => $cart,
]);
