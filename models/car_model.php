<?php
function insertCarPhoto($conn, $carId, $uploadedByUserId, $photoRole, $fileUrl) {
    $cid = (int)$carId;
    $uid = (int)$uploadedByUserId;
    $role = ($photoRole === "inspection_evidence") ? "inspection_evidence" : "listing";
    $url = mysqli_real_escape_string($conn, trim($fileUrl));

    if ($cid <= 0 || $url === "") {
        return false;
    }

    $sql = "INSERT INTO car_photos (car_id, uploaded_by_user_id, photo_role, file_url)
            VALUES ($cid, $uid, '$role', '$url')";
    return mysqli_query($conn, $sql);
}

function getCarPhotosList($conn, $carId) {
    $cid = (int)$carId;
    $sql = "SELECT file_url, photo_role FROM car_photos WHERE car_id = $cid ORDER BY photo_id ASC";
    $result = mysqli_query($conn, $sql);
    $photos = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $url = trim((string)$row["file_url"]);
            if ($url !== "") {
                $path = (strpos($url, "images/") === 0) ? $url : ("images/" . $url);
                $photos[] = [
                    "file_url" => $url,
                    "path" => $path,
                    "exists" => file_exists($path),
                    "role" => $row["photo_role"]
                ];
            }
        }
    }
    return $photos;
}

function getCarPhotoUrl($conn, $carId, $photoRole = "") {
    $cid = (int)$carId;
    $roleFilter = "";
    if ($photoRole === "listing" || $photoRole === "inspection_evidence") {
        $roleFilter = " AND photo_role = '$photoRole'";
    }

    $sql = "SELECT file_url FROM car_photos WHERE car_id = $cid" . $roleFilter . " ORDER BY photo_id DESC LIMIT 1";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return trim((string)$row["file_url"]);
    }
    return "";
}

function renderCarPhoto($conn, $carId, $altText, $photoRole = "") {
    $url = getCarPhotoUrl($conn, $carId, $photoRole);
    if ($url === "" && $photoRole !== "") {
        $url = getCarPhotoUrl($conn, $carId, "");
    }

    $safeAlt = htmlspecialchars($altText);

    if ($url !== "") {
        $path = (strpos($url, "images/") === 0) ? $url : ("images/" . $url);
        if (file_exists($path)) {
            return '<img class="car-thumb" src="' . htmlspecialchars($path) . '" alt="' . $safeAlt . '">';
        }
    }
    return '<span class="no-pic">No picture available</span>';
}

function getPartCreditValue($label) {
    $weights = [
        "original"    => 1.0,
        "replaced"    => 0.5,
        "modified"    => 0.0,
        "not genuine" => 0.0,
        "not_genuine" => 0.0
    ];
    $clean = strtolower(trim((string)$label));
    return isset($weights[$clean]) ? $weights[$clean] : 0.0;
}

function getLatestInspectionForCar($conn, $carId) {
    $cid = (int)$carId;
    $sql = "SELECT inspection_id, car_id, seller_id, inspector_id, assigned_by_admin_id,
                   stage, scheduled_date, scheduled_time, vin_check, engine_no_check,
                   verified_odometer_km, paint_check, overall_condition, inspector_notes,
                   is_signed, signed_at
            FROM inspections
            WHERE car_id = $cid
            ORDER BY inspection_id DESC
            LIMIT 1";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

function isInspectionSignedForCar($conn, $carId) {
    $insp = getLatestInspectionForCar($conn, $carId);
    return ($insp !== null && (int)$insp["is_signed"] === 1);
}

function getCarPartsBreakdown($conn, $carId) {
    $cid = (int)$carId;
    $defaultParts = [
        "Engine",
        "Exhaust",
        "Suspension",
        "Brakes",
        "Body and paint",
        "Wheels and tires",
        "Interior",
        "Electronics"
    ];

    $sql = "SELECT part_id, car_id, inspection_id, part_name, seller_claim,
                   inspector_verdict, proof_level, part_details
            FROM car_parts
            WHERE car_id = $cid
            ORDER BY part_id ASC";
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $rows[] = $r;
        }
    }

    if (empty($rows)) {
        foreach ($defaultParts as $name) {
            $rows[] = [
                "part_name" => $name,
                "seller_claim" => "Original",
                "inspector_verdict" => "",
                "proof_level" => "No proof",
                "part_details" => ""
            ];
        }
    }
    return $rows;
}

function calculateOriginalityScore($conn, $carId) {
    $cid = (int)$carId;
    $useInspectorVerdict = isInspectionSignedForCar($conn, $cid);
    $parts = getCarPartsBreakdown($conn, $cid);

    $totalCredit = 0.0;
    $partCount = 0;
    $counts = [
        "Original"    => 0,
        "Replaced"    => 0,
        "Modified"    => 0,
        "Not genuine" => 0
    ];

    foreach ($parts as $row) {
        $partCount++;
        $verdict = isset($row["inspector_verdict"]) ? trim((string)$row["inspector_verdict"]) : "";
        $claim = isset($row["seller_claim"]) ? trim((string)$row["seller_claim"]) : "Original";
        $effectiveLabel = ($useInspectorVerdict && $verdict !== "") ? $verdict : $claim;

        $totalCredit += getPartCreditValue($effectiveLabel);

        $lower = strtolower($effectiveLabel);
        if ($lower === "original") {
            $counts["Original"]++;
        } elseif ($lower === "replaced") {
            $counts["Replaced"]++;
        } elseif ($lower === "modified") {
            $counts["Modified"]++;
        } elseif ($lower === "not genuine" || $lower === "not_genuine") {
            $counts["Not genuine"]++;
        }
    }

    $divisor = ($partCount > 0) ? $partCount : 8;
    $percentage = round(($totalCredit / $divisor) * 100);

    return [
        "score" => $percentage,
        "credit" => $totalCredit,
        "parts_checked" => $partCount,
        "source" => $useInspectorVerdict ? "Inspector" : "Seller claim",
        "counts" => $counts
    ];
}

function getSellerBasicInfo($conn, $sellerId) {
    $sid = (int)$sellerId;
    $sql = "SELECT full_name, phone, city FROM users WHERE user_id = $sid LIMIT 1";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) == 1) {
        return mysqli_fetch_assoc($result);
    }
    return ["full_name" => "Seller #" . $sid, "phone" => "", "city" => ""];
}

function getInspectorNameById($conn, $inspectorId) {
    $iid = (int)$inspectorId;
    if ($iid <= 0) {
        return "";
    }
    $sql = "SELECT full_name FROM users WHERE user_id = $iid LIMIT 1";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        return (string)$row["full_name"];
    }
    return "Inspector #" . $iid;
}

function getBuyerListings($conn) {
    $sql = "SELECT car_id, seller_id, brand, model, model_year, mileage_km,
                   price_bdt, location, listing_status, admin_flag_reason, created_at
            FROM cars
            WHERE listing_status IN ('Unverified', 'Inspection Requested', 'Verified')
            ORDER BY car_id DESC";
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $r["originality"] = calculateOriginalityScore($conn, $r["car_id"]);
            $sellerInfo = getSellerBasicInfo($conn, $r["seller_id"]);
            $r["seller_name"] = $sellerInfo["full_name"];
            $r["seller_phone"] = $sellerInfo["phone"];
            $rows[] = $r;
        }
    }
    return $rows;
}

function getBuyerCarDetail($conn, $carId) {
    $cid = (int)$carId;
    $sql = "SELECT car_id, seller_id, brand, model, model_year, mileage_km,
                   price_bdt, location, listing_status, admin_flag_reason, created_at
            FROM cars
            WHERE car_id = $cid AND listing_status IN ('Unverified', 'Inspection Requested', 'Verified')
            LIMIT 1";
    $result = mysqli_query($conn, $sql);
    if (!$result || mysqli_num_rows($result) != 1) {
        return null;
    }

    $car = mysqli_fetch_assoc($result);
    $car["originality"] = calculateOriginalityScore($conn, $cid);
    $car["parts"] = getCarPartsBreakdown($conn, $cid);
    $car["photos"] = getCarPhotosList($conn, $cid);
    $car["inspection"] = getLatestInspectionForCar($conn, $cid);
    $car["verified"] = ($car["listing_status"] === "Verified") || ($car["inspection"] !== null && (int)$car["inspection"]["is_signed"] === 1);
    $car["inspector_name"] = ($car["inspection"] !== null) ? getInspectorNameById($conn, $car["inspection"]["inspector_id"]) : "";

    $sellerInfo = getSellerBasicInfo($conn, $car["seller_id"]);
    $car["seller_name"] = $sellerInfo["full_name"];
    $car["seller_phone"] = $sellerInfo["phone"];

    return $car;
}

function getSellerListings($conn, $sellerId) {
    $sid = (int)$sellerId;
    $sql = "SELECT car_id, seller_id, brand, model, model_year, mileage_km,
                   price_bdt, location, listing_status, admin_flag_reason, created_at
            FROM cars
            WHERE seller_id = $sid AND listing_status <> 'Removed'
            ORDER BY car_id DESC";
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $r["originality"] = calculateOriginalityScore($conn, $r["car_id"]);
            $rows[] = $r;
        }
    }
    return $rows;
}

function getAllAdminListings($conn) {
    $sql = "SELECT car_id, seller_id, brand, model, model_year, mileage_km,
                   price_bdt, location, listing_status, admin_flag_reason, created_at
            FROM cars
            WHERE listing_status <> 'Removed'
            ORDER BY car_id DESC";
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $r["originality"] = calculateOriginalityScore($conn, $r["car_id"]);
            $rows[] = $r;
        }
    }
    return $rows;
}

function getCarSellerId($conn, $carId) {
    $cid = (int)$carId;
    $result = mysqli_query($conn, "SELECT seller_id FROM cars WHERE car_id = $cid LIMIT 1");
    if ($result && mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        return (int)$row["seller_id"];
    }
    return 0;
}

function insertSellerCar($conn, $sellerId, $brand, $model, $year, $mileage, $price, $location, $status, $photoFileUrl) {
    $sid = (int)$sellerId;
    $b = mysqli_real_escape_string($conn, $brand);
    $m = mysqli_real_escape_string($conn, $model);
    $y = (int)$year;
    $km = (int)$mileage;
    $p = (int)$price;
    $loc = mysqli_real_escape_string($conn, $location);
    $st = ($status === "Draft") ? "Draft" : "Unverified";

    $sql = "INSERT INTO cars (seller_id, brand, model, model_year, mileage_km, price_bdt, location, listing_status)
            VALUES ($sid, '$b', '$m', $y, $km, $p, '$loc', '$st')";
    if (mysqli_query($conn, $sql)) {
        $carId = (int)mysqli_insert_id($conn);

        if (trim((string)$photoFileUrl) !== "") {
            insertCarPhoto($conn, $carId, $sid, "listing", $photoFileUrl);
        }

        $parts = ["Engine", "Exhaust", "Suspension", "Brakes", "Body and paint", "Wheels and tires", "Interior", "Electronics"];
        foreach ($parts as $partName) {
            $pn = mysqli_real_escape_string($conn, $partName);
            mysqli_query($conn, "INSERT INTO car_parts (car_id, part_name, seller_claim, proof_level) VALUES ($carId, '$pn', 'Original', 'No proof')");
        }
        return $carId;
    }
    return 0;
}

function setCarListingStatus($conn, $carId, $status) {
    $cid = (int)$carId;
    $st = mysqli_real_escape_string($conn, $status);
    return mysqli_query($conn, "UPDATE cars SET listing_status = '$st' WHERE car_id = $cid");
}
?>