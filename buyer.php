<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/controllers/buyer_controller.php";

$data = handleBuyer($conn);
require_once __DIR__ . "/views/buyer_view.php";
?>