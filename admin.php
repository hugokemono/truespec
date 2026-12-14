<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/controllers/admin_controller.php";

$data = handleAdmin($conn);
require_once __DIR__ . "/views/admin_view.php";
?>