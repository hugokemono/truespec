<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/controllers/inspector_controller.php";

$data = handleInspector($conn);
require_once __DIR__ . "/views/inspector_view.php";
?>