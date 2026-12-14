<?php
require_once __DIR__ . "/../models/inspector_model.php";

function handleInspector($conn) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "inspector") {
        header("Location: index.php");
        exit();
    }

    $inspectorId = (int)$_SESSION["user_id"];
    $statusRes = mysqli_query($conn, "SELECT role, status FROM users WHERE user_id = $inspectorId LIMIT 1");
    $statusRow = ($statusRes && mysqli_num_rows($statusRes) === 1) ? mysqli_fetch_assoc($statusRes) : null;
    if ($statusRow === null || $statusRow["role"] !== "inspector" || $statusRow["status"] !== "active") {
        session_unset();
        session_destroy();
        header("Location: index.php");
        exit();
    }

    $inspectorId = (int)$_SESSION["user_id"];
    $message = "";
    $error = "";

    $allowedViews = ["overview", "assigned", "schedule", "tosign", "signed", "profile", "report"];
    $requestedView = isset($_GET["view"]) ? $_GET["view"] : "overview";
    $view = in_array($requestedView, $allowedViews, true) ? $requestedView : "overview";

    $selectedInspectionId = isset($_GET["inspection_id"]) ? (int)$_GET["inspection_id"] : 0;
    if (isset($_POST["inspection_id"]) && (int)$_POST["inspection_id"] > 0) {
        $selectedInspectionId = (int)$_POST["inspection_id"];
    }

    if (isset($_POST["save_profile"])) {
        $phone = isset($_POST["phone"]) ? $_POST["phone"] : "";
        $garage = isset($_POST["garage"]) ? $_POST["garage"] : "";
        $city = isset($_POST["city"]) ? $_POST["city"] : "";
        $specs = isset($_POST["spec"]) ? $_POST["spec"] : [];
        $days = isset($_POST["day"]) ? $_POST["day"] : [];

        if (saveInspectorProfileRecord($conn, $inspectorId, $phone, $garage, $city, $specs, $days)) {
            $message = "Profile saved.";
        } else {
            $error = "Could not save profile.";
        }
        $view = "profile";
    }

    if (isset($_POST["save_draft"]) || isset($_POST["sign_report"])) {
        $signNow = isset($_POST["sign_report"]);
        $saveRes = saveInspectorReportData($conn, $inspectorId, $selectedInspectionId, $_POST, $_FILES, $signNow);
        if ($saveRes["ok"]) {
            if ($saveRes["signed"]) {
                $message = "<strong>" . htmlspecialchars($saveRes["car_name"]) . "</strong> is signed and verified. The seller will now see the Verified by TrueSpec badge.";
                $view = "signed";
            } else {
                $message = "Draft saved for <strong>" . htmlspecialchars($saveRes["car_name"]) . "</strong>. Find it under Reports to sign.";
                $view = "tosign";
            }
        } else {
            $error = $saveRes["error"];
            $view = "report";
        }
    }

    $assignments = getInspectorAssignments($conn, $inspectorId);
    $profile = getInspectorProfileRecord($conn, $inspectorId);

    $openCount = 0;
    $inProgressCount = 0;
    $signedCount = 0;
    $scoreSum = 0;
    $nextCar = null;

    foreach ($assignments as $a) {
        $st = $a["workflow_status"];
        if ($st === "signed") {
            $signedCount++;
            $scoreSum += (int)$a["originality"]["score"];
        } else {
            $openCount++;
            if ($nextCar === null) {
                $nextCar = $a;
            }
            if ($st === "inprogress") {
                $inProgressCount++;
            }
        }
    }

    $avgScore = ($signedCount > 0) ? (round($scoreSum / $signedCount) . "%") : "-";

    $reportCar = null;
    if ($view === "report") {
        $reportCar = getSingleInspectorAssignment($conn, $inspectorId, $selectedInspectionId);
        if ($reportCar === null) {
            $view = "assigned";
        }
    }

    return [
        "fullName" => $_SESSION["full_name"],
        "view" => $view,
        "message" => $message,
        "error" => $error,
        "assignments" => $assignments,
        "profile" => $profile,
        "openCount" => $openCount,
        "inProgressCount" => $inProgressCount,
        "signedCount" => $signedCount,
        "avgScore" => $avgScore,
        "nextCar" => $nextCar,
        "reportCar" => $reportCar
    ];
}
?>