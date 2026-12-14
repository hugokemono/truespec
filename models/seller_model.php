<?php
require_once __DIR__ . "/car_model.php";

function resolveSellerInspectionStage($conn, $carId, $listingStatus) {
    $cid = (int)$carId;
    $sql = "SELECT stage, is_signed FROM inspections WHERE car_id = $cid ORDER BY inspection_id DESC LIMIT 1";
    $res = mysqli_query($conn, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        if ((int)$row["is_signed"] === 1 || $row["stage"] === "Signed") {
            return "Verified";
        }
        return (string)$row["stage"];
    }
    if ($listingStatus === "Verified") {
        return "Verified";
    }
    if ($listingStatus === "Inspection Requested") {
        return "Submitted";
    }
    return "Not requested";
}

function getSellerDashboardListings($conn, $sellerId) {
    $sid = (int)$sellerId;
    $sql = "SELECT car_id, seller_id, brand, model, model_year, mileage_km, price_bdt, location, listing_status, created_at
            FROM cars
            WHERE seller_id = $sid AND listing_status <> 'Removed'
            ORDER BY car_id DESC";
    $res = mysqli_query($conn, $sql);
    $cars = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row["car_title"] = trim($row["model_year"] . " " . $row["brand"] . " " . $row["model"]);
            $row["inspection_stage"] = resolveSellerInspectionStage($conn, $row["car_id"], $row["listing_status"]);
            $row["parts"] = getCarPartsBreakdown($conn, $row["car_id"]);
            $row["photos"] = getCarPhotosList($conn, $row["car_id"]);
            $row["originality"] = calculateOriginalityScore($conn, $row["car_id"]);
            $cars[] = $row;
        }
    }
    return $cars;
}

function getSingleSellerListing($conn, $sellerId, $carId) {
    $sid = (int)$sellerId;
    $cid = (int)$carId;
    $sql = "SELECT car_id, seller_id, brand, model, model_year, mileage_km, price_bdt, location, listing_status, created_at
            FROM cars
            WHERE car_id = $cid AND seller_id = $sid AND listing_status <> 'Removed'
            LIMIT 1";
    $res = mysqli_query($conn, $sql);
    if ($res && mysqli_num_rows($res) === 1) {
        $row = mysqli_fetch_assoc($res);
        $row["car_title"] = trim($row["model_year"] . " " . $row["brand"] . " " . $row["model"]);
        $row["inspection_stage"] = resolveSellerInspectionStage($conn, $row["car_id"], $row["listing_status"]);
        $row["parts"] = getCarPartsBreakdown($conn, $row["car_id"]);
        $row["photos"] = getCarPhotosList($conn, $row["car_id"]);
        $row["originality"] = calculateOriginalityScore($conn, $row["car_id"]);
        return $row;
    }
    return null;
}

function saveSellerCarListing($conn, $sellerId, $postData, $filesData) {
    $sid = (int)$sellerId;
    $editCarId = isset($postData["edit_car_id"]) ? (int)$postData["edit_car_id"] : 0;

    $brand = isset($postData["brand"]) ? trim((string)$postData["brand"]) : "";
    $model = isset($postData["model"]) ? trim((string)$postData["model"]) : "";
    $year = isset($postData["model_year"]) ? (int)$postData["model_year"] : 0;
    $mileage = isset($postData["mileage_km"]) ? max(0, (int)$postData["mileage_km"]) : 0;
    $price = isset($postData["price_bdt"]) ? max(0, (int)$postData["price_bdt"]) : 0;
    $location = isset($postData["location"]) ? trim((string)$postData["location"]) : "";

    if ($brand === "" || $model === "" || $year < 1950 || $year > 2030 || $price <= 0 || $location === "") {
        return ["ok" => false, "error" => "Please fill in brand, model, year, price, and location."];
    }

    $requestedStatus = (isset($postData["save_as_draft"]) && $postData["save_as_draft"] === "1") ? "Draft" : "Unverified";
    $brandEsc = mysqli_real_escape_string($conn, $brand);
    $modelEsc = mysqli_real_escape_string($conn, $model);
    $locEsc = mysqli_real_escape_string($conn, $location);

    $existing = null;
    if ($editCarId > 0) {
        $existing = getSingleSellerListing($conn, $sid, $editCarId);
        if ($existing === null) {
            return ["ok" => false, "error" => "Listing not found."];
        }
    }

    if ($existing !== null) {
        $nextStatus = $requestedStatus;
        if ($existing["listing_status"] === "Verified" && $requestedStatus !== "Draft") {
            $nextStatus = "Unverified";
            mysqli_query($conn, "UPDATE inspections SET is_signed = 0, stage = 'Submitted' WHERE car_id = $editCarId");
        } elseif ($existing["listing_status"] === "Inspection Requested" && $requestedStatus !== "Draft") {
            $nextStatus = "Inspection Requested";
        }
        $stEsc = mysqli_real_escape_string($conn, $nextStatus);
        $updSql = "UPDATE cars
                   SET brand = '$brandEsc',
                       model = '$modelEsc',
                       model_year = $year,
                       mileage_km = $mileage,
                       price_bdt = $price,
                       location = '$locEsc',
                       listing_status = '$stEsc'
                   WHERE car_id = $editCarId AND seller_id = $sid";
        if (!mysqli_query($conn, $updSql)) {
            return ["ok" => false, "error" => "Could not update car listing."];
        }
        $carId = $editCarId;
    } else {
        $stEsc = mysqli_real_escape_string($conn, $requestedStatus);
        $insSql = "INSERT INTO cars (seller_id, brand, model, model_year, mileage_km, price_bdt, location, listing_status)
                   VALUES ($sid, '$brandEsc', '$modelEsc', $year, $mileage, $price, '$locEsc', '$stEsc')";
        if (!mysqli_query($conn, $insSql)) {
            return ["ok" => false, "error" => "Could not create car listing."];
        }
        $carId = (int)mysqli_insert_id($conn);
    }

    $partNames = ["Engine", "Exhaust", "Suspension", "Brakes", "Body and paint", "Wheels and tires", "Interior", "Electronics"];
    $allowedClaims = ["Original", "Replaced", "Modified", "Not genuine"];
    $allowedProofs = ["No proof", "Receipt", "Photo", "Receipt and photo"];

    $postedClaims = isset($postData["claim"]) && is_array($postData["claim"]) ? $postData["claim"] : [];
    $postedProofs = isset($postData["proof"]) && is_array($postData["proof"]) ? $postData["proof"] : [];
    $postedDetails = isset($postData["details"]) && is_array($postData["details"]) ? $postData["details"] : [];

    foreach ($partNames as $idx => $pName) {
        $clRaw = isset($postedClaims[$idx]) ? trim((string)$postedClaims[$idx]) : "Original";
        $clFinal = in_array($clRaw, $allowedClaims, true) ? $clRaw : "Original";
        $prRaw = isset($postedProofs[$idx]) ? trim((string)$postedProofs[$idx]) : "No proof";
        $prFinal = in_array($prRaw, $allowedProofs, true) ? $prRaw : "No proof";
        $dtFinal = isset($postedDetails[$idx]) ? trim((string)$postedDetails[$idx]) : "";

        $pnEsc = mysqli_real_escape_string($conn, $pName);
        $clEsc = mysqli_real_escape_string($conn, $clFinal);
        $prEsc = mysqli_real_escape_string($conn, $prFinal);
        $dtEsc = mysqli_real_escape_string($conn, $dtFinal);

        $chk = mysqli_query($conn, "SELECT part_id FROM car_parts WHERE car_id = $carId AND part_name = '$pnEsc' LIMIT 1");
        if ($chk && mysqli_num_rows($chk) > 0) {
            $pRow = mysqli_fetch_assoc($chk);
            $partId = (int)$pRow["part_id"];
            mysqli_query($conn, "UPDATE car_parts
                          SET seller_claim = '$clEsc',
                              proof_level = '$prEsc',
                              part_details = '$dtEsc'
                          WHERE part_id = $partId");
        } else {
            mysqli_query($conn, "INSERT INTO car_parts (car_id, inspection_id, part_name, seller_claim, inspector_verdict, proof_level, part_details)
                          VALUES ($carId, NULL, '$pnEsc', '$clEsc', NULL, '$prEsc', '$dtEsc')");
        }
    }

    if (!empty($filesData["photos"]["name"]) && is_array($filesData["photos"]["name"])) {
        $allowedExt = ["jpg", "jpeg", "png", "webp", "gif"];
        if (!is_dir("images")) {
            @mkdir("images", 0777, true);
        }
        foreach ($filesData["photos"]["name"] as $fIdx => $origName) {
            if (empty($origName) || !isset($filesData["photos"]["error"][$fIdx]) || (int)$filesData["photos"]["error"][$fIdx] !== UPLOAD_ERR_OK) {
                continue;
            }
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                continue;
            }
            $safeName = "car_" . $carId . "_" . time() . "_" . $fIdx . "." . $ext;
            $imagesDir = __DIR__ . "/../images";
            $destPath = $imagesDir . "/" . $safeName;
            $tmpName = $filesData["photos"]["tmp_name"][$fIdx];
            if ((int)$filesData["photos"]["size"][$fIdx] > 5 * 1024 * 1024) {
                continue;
            }
            $imageInfo = @getimagesize($tmpName);
            if ($imageInfo === false) {
                continue;
            }
            if (move_uploaded_file($filesData["photos"]["tmp_name"][$fIdx], $destPath)) {
                insertCarPhoto($conn, $carId, $sid, "listing", $safeName);
            }
        }
    }

    $title = trim($year . " " . $brand . " " . $model);
    return ["ok" => true, "car_title" => $title, "status" => ($existing && $existing["listing_status"] === "Verified" && $requestedStatus !== "Draft") ? "Unverified" : $requestedStatus];
}

function publishSellerDraft($conn, $sellerId, $carId) {
    $sid = (int)$sellerId;
    $cid = (int)$carId;
    return mysqli_query($conn, "UPDATE cars SET listing_status = 'Unverified' WHERE car_id = $cid AND seller_id = $sid AND listing_status = 'Draft'");
}

function markSellerCarSold($conn, $sellerId, $carId) {
    $sid = (int)$sellerId;
    $cid = (int)$carId;
    return mysqli_query($conn, "UPDATE cars SET listing_status = 'Sold' WHERE car_id = $cid AND seller_id = $sid");
}

function getDefaultAdminUserId($conn) {
    $res = mysqli_query($conn, "SELECT user_id FROM users WHERE role = 'admin' ORDER BY user_id ASC LIMIT 1");
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        return (int)$row["user_id"];
    }
    return 1;
}

function requestSellerCarInspection($conn, $sellerId, $carId) {
    $sid = (int)$sellerId;
    $cid = (int)$carId;
    $car = getSingleSellerListing($conn, $sid, $cid);
    if ($car === null) {
        return false;
    }
    mysqli_query($conn, "UPDATE cars SET listing_status = 'Inspection Requested' WHERE car_id = $cid AND seller_id = $sid");

    $checkInsp = mysqli_query($conn, "SELECT inspection_id FROM inspections WHERE car_id = $cid AND is_signed = 0 LIMIT 1");
    if (!$checkInsp || mysqli_num_rows($checkInsp) === 0) {
        $defaultDate = date("Y-m-d", strtotime("+2 days"));
        $adminId = getDefaultAdminUserId($conn);
        $insRes = mysqli_query($conn, "INSERT INTO inspections (car_id, seller_id, inspector_id, assigned_by_admin_id, stage, scheduled_date, scheduled_time, is_signed)
                                VALUES ($cid, $sid, NULL, $adminId, 'Submitted', '$defaultDate', '11:00 AM', 0)");
        if (!$insRes) {
            return false;
        }
    }
    return true;
}

function getSellerVisitRequests($conn, $sellerId) {
    $sid = (int)$sellerId;
    $sql = "SELECT vr.visit_id, vr.car_id, vr.buyer_id, vr.seller_id, vr.visit_date,
                   vr.visit_time, vr.visit_type, vr.status, vr.buyer_note, vr.created_at,
                   c.brand, c.model, c.model_year,
                   u.full_name AS buyer_name, u.phone AS buyer_phone
            FROM visit_requests vr
            INNER JOIN cars c ON vr.car_id = c.car_id
            LEFT JOIN users u ON vr.buyer_id = u.user_id
            WHERE vr.seller_id = $sid
            ORDER BY vr.visit_id DESC";
    $res = mysqli_query($conn, $sql);
    $rows = [];
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $r["car_name"] = trim($r["model_year"] . " " . $r["brand"] . " " . $r["model"]);
            $r["buyer_name"] = !empty($r["buyer_name"]) ? $r["buyer_name"] : ("Buyer #" . $r["buyer_id"]);
            $rows[] = $r;
        }
    }
    return $rows;
}

function decideSellerVisitRequest($conn, $sellerId, $visitId, $decision) {
    $sid = (int)$sellerId;
    $vid = (int)$visitId;
    if (!in_array($decision, ["Confirmed", "Declined"], true)) {
        return false;
    }
    $decEsc = mysqli_real_escape_string($conn, $decision);
    return mysqli_query($conn, "UPDATE visit_requests SET status = '$decEsc' WHERE visit_id = $vid AND seller_id = $sid");
}
?>