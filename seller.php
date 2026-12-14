<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/controllers/seller_controller.php";

$data = handleSeller($conn);
require_once __DIR__ . "/views/seller_view.php";
?>