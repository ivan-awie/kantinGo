<?php
$p = $_GET['page'] ?? '';

switch ($p) {
    case 'menu':
        require_once 'menu.php';
        break;

    case 'cart':
        require_once 'cart.php';
        break;

    case 'checkout':
        require_once 'checkout.php';
        break;

    case 'pay':
        require_once 'pay.php';
        break;

    case 'orders':
        require_once 'orders.php';
        break;

    case 'order-detail':
        require_once 'order-detail.php';
        break;

    default:
        require_once 'dashboard.php';
        break;
}
