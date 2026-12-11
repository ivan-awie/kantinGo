<?php
$p = $_GET['page'] ?? '';

switch ($p) {
    case 'menu':
        require_once 'menu.php';
        break;

    case 'form-menu':
        require_once 'form-menu.php';
        break;

    case 'del-menu':
        require_once 'del-menu.php';
        break;

    case 'orders':
        require_once 'orders.php';
        break;

    case 'profil':
        require_once 'profil.php';
        break;

    default:
        require_once 'dashboard.php';
        break;
}
