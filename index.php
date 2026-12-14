<?php
// index.php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/controllers/auth_controller.php";

$data = handleAuth($conn);
require_once __DIR__ . "/views/auth_view.php";
?>