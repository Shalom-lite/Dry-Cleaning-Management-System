<?php
require_once '../../config/database.php';

if (!isset($_GET['reference']) || !isset($_GET['order_id'])) {
    header("Location: /Dry_clean/customer/orders.php");
    exit();
}

header("Location: /Dry_clean/customer/payment/verify.php?reference=" . $_GET['reference'] . "&order_id=" . $_GET['order_id']);
exit();
