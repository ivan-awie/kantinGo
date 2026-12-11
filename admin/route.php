<?php
$p = $_GET['page'] ?? '';

switch ($p) {
    case 'vendors':
        require_once 'vendors.php';
        break;

    case 'categories':
        require_once 'categories.php';
        break;

    case 'transactions':
        require_once 'transactions.php';
        break;

    case 'settlement':
        require_once 'settlement.php';
        break;

    case 'reports':
        require_once 'reports.php';
        break;

    default:
        require_once 'dashboard.php';
        break;
}
