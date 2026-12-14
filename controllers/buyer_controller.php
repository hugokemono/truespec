<?php
require_once __DIR__ . "/../models/car_model.php";
require_once __DIR__ . "/../models/visit_model.php";

function handleBuyer($conn) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "buyer") {
        header("Location: index.php");
        exit();
    }

    $buyerId = (int)$_SESSION["user_id"];
    $message = "";
    $error = "";

    $allowedViews = ["overview", "browse", "visits", "detail", "book"];
    $requestedView = isset($_GET["view"]) ? $_GET["view"] : "overview";
    $view = in_array($requestedView, $allowedViews, true) ? $requestedView : "overview";

    $selectedCarId = isset($_GET["car_id"]) ? (int)$_GET["car_id"] : 0;
    if (isset($_POST["car_id"]) && (int)$_POST["car_id"] > 0) {
        $selectedCarId = (int)$_POST["car_id"];
    }

    if (isset($_POST["book_visit"])) {
        $carId = (int)$_POST["car_id"];
        $visitDate = trim($_POST["visit_date"]);
        $visitTime = trim($_POST["visit_time"]);
        $visitType = trim($_POST["visit_type"]);
        $note = trim($_POST["buyer_note"]);

        $sellerId = getCarSellerId($conn, $carId);
        if ($sellerId <= 0) {
            $error = "Please select a valid live car.";
            $view = "book";
        } elseif ($visitDate === "" || $visitTime === "") {
            $error = "Please choose both a date and a time slot.";
            $view = "book";
        } else {
            $allowedTimes = ["10:00 AM", "11:30 AM", "02:00 PM", "04:00 PM", "05:30 PM"];
            $allowedTypes = ["Inspection visit", "Test drive"];

            $visitDateObj = DateTime::createFromFormat("Y-m-d", $visitDate);
            $validDate = $visitDateObj !== false && $visitDateObj->format("Y-m-d") === $visitDate && $visitDate >= date("Y-m-d");
            if (!$validDate) {
                $error = "Please choose a valid today-or-future date.";
                $view = "book";
            } elseif (!in_array($visitTime, $allowedTimes, true)) {
                $error = "Please select a valid time slot.";
                $view = "book";
            } elseif (!in_array($visitType, $allowedTypes, true)) {
                $error = "Invalid visit type selected.";
                $view = "book";
            } else {
                if (createVisitBooking($conn, $carId, $buyerId, $sellerId, $visitDate, $visitTime, $visitType, $note)) {
                    $message = "Visit request submitted for Car #" . $carId . " on " . $visitDate . " (" . $visitTime . ").";
                    $view = "visits";
                } else {
                    $error = "Could not submit visit request.";
                    $view = "book";
                }
            }
        }
    }

    $cars = getBuyerListings($conn);
    $visits = getVisitsByBuyer($conn, $buyerId);

    $verifiedCount = 0;
    $scoreSum = 0;
    $featuredCar = null;
    foreach ($cars as $c) {
        $scoreSum += (int)$c["originality"]["score"];
        if ($c["listing_status"] === "Verified") {
            $verifiedCount++;
            if ($featuredCar === null) {
                $featuredCar = $c;
            }
        }
    }
    if ($featuredCar === null && !empty($cars)) {
        $featuredCar = $cars[0];
    }
    $avgScore = (count($cars) > 0) ? (round($scoreSum / count($cars)) . "%") : "-";

    $detailCar = null;
    $confirmedVisitForDetail = false;
    if ($view === "detail" && $selectedCarId > 0) {
        $detailCar = getBuyerCarDetail($conn, $selectedCarId);
        if ($detailCar !== null) {
            $confirmedVisitForDetail = buyerHasConfirmedVisit($conn, $buyerId, $selectedCarId);
        } else {
            $view = "browse";
        }
    }

    return [
        "fullName" => $_SESSION["full_name"],
        "view" => $view,
        "selectedCarId" => $selectedCarId,
        "message" => $message,
        "error" => $error,
        "cars" => $cars,
        "visits" => $visits,
        "verifiedCount" => $verifiedCount,
        "avgScore" => $avgScore,
        "featuredCar" => $featuredCar,
        "detailCar" => $detailCar,
        "confirmedVisitForDetail" => $confirmedVisitForDetail
    ];
}
?>