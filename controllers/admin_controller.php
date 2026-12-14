<?php
require_once __DIR__ . "/../models/car_model.php";
require_once __DIR__ . "/../models/admin_model.php";

function handleAdmin($conn) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
        header("Location: index.php");
        exit();
    }

    $adminId = (int)$_SESSION["user_id"];
    $message = "";
    $error = "";

    $allowedViews = ["overview", "applications", "inspections", "listings"];
    $requestedView = isset($_GET["view"]) ? $_GET["view"] : "overview";
    $view = in_array($requestedView, $allowedViews, true) ? $requestedView : "overview";

    if (isset($_POST["decide_application"])) {
        $appId = (int)$_POST["application_id"];
        $decision = ($_POST["decision"] === "Approved") ? "Approved" : "Rejected";
        $result = decideInspectorApplication($conn, $appId, $decision, $adminId);
        if ($result !== null) {
            $message = "Inspector application for " . $result["full_name"] . " set to " . $result["status"] . ".";
        } else {
            $error = "Could not update inspector application.";
        }
        $view = (isset($_POST["from_view"]) && in_array($_POST["from_view"], ["overview", "applications"], true))
            ? $_POST["from_view"]
            : "applications";
    }

    if (isset($_POST["remove_inspector"])) {
        $appId = (int)$_POST["application_id"];
        $removed = removeApprovedInspector($conn, $appId, $adminId);
        if ($removed !== null) {
            $message = "Removed inspector access for " . $removed["full_name"] . ".";
        } else {
            $error = "Could not remove inspector.";
        }
        $view = (isset($_POST["from_view"]) && in_array($_POST["from_view"], ["overview", "applications"], true))
            ? $_POST["from_view"]
            : "applications";
    }

    if (isset($_POST["assign_inspection"])) {
        $inspectionId = (int)$_POST["inspection_id"];
        $inspectorUserId = (int)$_POST["inspector_user_id"];
        $assigned = assignInspectionToInspector($conn, $inspectionId, $inspectorUserId, $adminId);
        if ($assigned !== null) {
            $message = "Assigned " . $assigned["inspector_name"] . " to " . $assigned["car_title"] . ".";
        } else {
            $error = "Please choose a valid approved inspector before assigning.";
        }
        $view = "inspections";
    }

    if (isset($_POST["remove_listing"])) {
        $carId = (int)$_POST["car_id"];
        $removedTitle = removeAdminListing($conn, $carId);
        if ($removedTitle !== "") {
            $message = "Removed listing: " . $removedTitle . ".";
        } else {
            $error = "Could not remove listing.";
        }
        $view = "listings";
    }

    $applications = getInspectorApplications($conn);
    $approvedInspectors = getApprovedInspectors($conn);
    $inspections = getAdminInspectionQueue($conn);
    $listings = getAdminModerationListings($conn);

    $pendingAppCount = 0;
    foreach ($applications as $app) {
        if ($app["application_status"] === "Pending") {
            $pendingAppCount++;
        }
    }

    $unassignedInspCount = 0;
    foreach ($inspections as $insp) {
        if ((int)$insp["inspector_id"] <= 0) {
            $unassignedInspCount++;
        }
    }

    return [
        "fullName" => $_SESSION["full_name"],
        "view" => $view,
        "message" => $message,
        "error" => $error,
        "applications" => $applications,
        "approvedInspectors" => $approvedInspectors,
        "inspections" => $inspections,
        "listings" => $listings,
        "pendingAppCount" => $pendingAppCount,
        "unassignedInspCount" => $unassignedInspCount
    ];
}
?>