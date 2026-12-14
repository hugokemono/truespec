<?php
require_once __DIR__ . "/../models/seller_model.php";

function handleSeller($conn) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "seller") {
        header("Location: index.php");
        exit();
    }

    $sellerId = (int)$_SESSION["user_id"];
    $message = "";
    $error = "";

    $allowedViews = ["overview", "listings", "addcar", "editcar", "inspections", "visits"];
    $requestedView = isset($_GET["view"]) ? $_GET["view"] : "overview";
    $view = in_array($requestedView, $allowedViews, true) ? $requestedView : "overview";

    if (isset($_POST["save_car_listing"])) {
        $res = saveSellerCarListing($conn, $sellerId, $_POST, $_FILES);
        if ($res["ok"]) {
            $message = "Saved <strong>" . htmlspecialchars($res["car_title"]) . "</strong> (" . htmlspecialchars($res["status"]) . ").";
            $view = "listings";
        } else {
            $error = $res["error"];
            $view = (!empty($_POST["edit_car_id"]) && (int)$_POST["edit_car_id"] > 0) ? "editcar" : "addcar";
        }
    }

    if (isset($_POST["publish_draft_id"])) {
        $cid = (int)$_POST["publish_draft_id"];
        $car = getSingleSellerListing($conn, $sellerId, $cid);
        if ($car && publishSellerDraft($conn, $sellerId, $cid)) {
            $message = "<strong>" . htmlspecialchars($car["car_title"]) . "</strong> is now live as Unverified.";
        }
        $view = "listings";
    }

    if (isset($_POST["mark_sold_id"])) {
        $cid = (int)$_POST["mark_sold_id"];
        $car = getSingleSellerListing($conn, $sellerId, $cid);
        if ($car && markSellerCarSold($conn, $sellerId, $cid)) {
            $message = "<strong>" . htmlspecialchars($car["car_title"]) . "</strong> marked as Sold.";
        }
        $view = "listings";
    }

    if (isset($_POST["request_inspection_id"])) {
        $cid = (int)$_POST["request_inspection_id"];
        $car = getSingleSellerListing($conn, $sellerId, $cid);
        if ($car && requestSellerCarInspection($conn, $sellerId, $cid)) {
            $message = "Inspection requested for <strong>" . htmlspecialchars($car["car_title"]) . "</strong> (Stage: Submitted).";
        }
        $view = (isset($_POST["return_view"]) && $_POST["return_view"] === "inspections") ? "inspections" : "listings";
    }

    if (isset($_POST["decide_visit_id"]) && isset($_POST["visit_decision"])) {
        $vid = (int)$_POST["decide_visit_id"];
        $dec = (string)$_POST["visit_decision"];
        if (decideSellerVisitRequest($conn, $sellerId, $vid, $dec)) {
            $message = "Visit request marked as <strong>" . htmlspecialchars($dec) . "</strong>.";
        }
        $view = (isset($_POST["return_view"]) && $_POST["return_view"] === "overview") ? "overview" : "visits";
    }

    $listings = getSellerListings($conn, $sellerId);
    $visits = getSellerVisitRequests($conn, $sellerId);

    $activeCount = 0;
    $verifiedCount = 0;
    foreach ($listings as $c) {
        if ($c["listing_status"] !== "Sold") { $activeCount++; }
        if ($c["listing_status"] === "Verified") { $verifiedCount++; }
    }

    $pendingVisitsCount = 0;
    foreach ($visits as $v) {
        if ($v["status"] === "Pending") { $pendingVisitsCount++; }
    }

    $editCar = null;
    if ($view === "editcar") {
        $editId = isset($_GET["car_id"]) ? (int)$_GET["car_id"] : (isset($_POST["edit_car_id"]) ? (int)$_POST["edit_car_id"] : 0);
        $editCar = getSingleSellerListing($conn, $sellerId, $editId);
        if ($editCar === null) {
            $view = "listings";
        }
    }

    return [
        "fullName" => $_SESSION["full_name"],
        "view" => $view,
        "message" => $message,
        "error" => $error,
        "listings" => $listings,
        "visits" => $visits,
        "activeCount" => $activeCount,
        "verifiedCount" => $verifiedCount,
        "pendingVisitsCount" => $pendingVisitsCount,
        "editCar" => $editCar
    ];
}
?>