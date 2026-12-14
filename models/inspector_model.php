<?php
require_once __DIR__ . "/car_model.php";

function getInspectorUserRecord($conn, $inspectorId) {
    $iid = (int)$inspectorId;
    $sql = "SELECT user_id, full_name, email, phone, city, role, status
            FROM users
            WHERE user_id = $iid
            LIMIT 1";
    $res = mysqli_query($conn, $sql);
    if ($res && mysqli_num_rows($res) === 1) {
        return mysqli_fetch_assoc($res);
    }
    return ["user_id" => $iid, "full_name" => "Inspector #" . $iid, "phone" => "", "city" => "Dhaka"];
}

function getInspectorProfileRecord($conn, $inspectorId) {
    $iid = (int)$inspectorId;
    $user = getInspectorUserRecord($conn, $iid);

    $sql = "SELECT inspector_profile_id, user_id, city_covered, specialties,
                   available_days, application_status, approved_by_admin_id,
                   garage_name, reviewed_at
            FROM inspector_profiles
            WHERE user_id = $iid
            LIMIT 1";
    $res = mysqli_query($conn, $sql);

    if ($res && mysqli_num_rows($res) === 1) {
        $row = mysqli_fetch_assoc($res);
        $specs = [];
        if (trim((string)$row["specialties"]) !== "") {
            foreach (explode(",", $row["specialties"]) as $s) {
                $t = trim($s);
                if ($t !== "") { $specs[] = $t; }
            }
        }
        $days = [];
        if (trim((string)$row["available_days"]) !== "") {
            foreach (explode(",", $row["available_days"]) as $d) {
                $t = trim($d);
                if ($t !== "") { $days[] = $t; }
            }
        }
        return [
            "inspector_profile_id" => (int)$row["inspector_profile_id"],
            "phone" => $user["phone"],
            "garage" => (string)$row["garage_name"],
            "city" => trim((string)$row["city_covered"]) !== "" ? (string)$row["city_covered"] : (string)$user["city"],
            "specialties" => $specs,
            "days" => $days,
            "application_status" => (string)$row["application_status"]
        ];
    }

    return [
        "inspector_profile_id" => 0,
        "phone" => $user["phone"],
        "garage" => "Independent Garage",
        "city" => $user["city"] !== "" ? $user["city"] : "Dhaka",
        "specialties" => [],
        "days" => [],
        "application_status" => "Pending"
    ];
}

function saveInspectorProfileRecord($conn, $inspectorId, $phone, $garage, $city, $specialtiesArr, $daysArr) {
    $iid = (int)$inspectorId;
    $ph = mysqli_real_escape_string($conn, trim($phone));
    $gr = mysqli_real_escape_string($conn, trim($garage));
    $ct = mysqli_real_escape_string($conn, trim($city));

    $cleanSpecs = [];
    if (is_array($specialtiesArr)) {
        foreach ($specialtiesArr as $sp) {
            $t = trim((string)$sp);
            if ($t !== "" && !in_array($t, $cleanSpecs, true)) {
                $cleanSpecs[] = $t;
            }
        }
    }
    $cleanDays = [];
    if (is_array($daysArr)) {
        foreach ($daysArr as $dy) {
            $t = trim((string)$dy);
            if ($t !== "" && !in_array($t, $cleanDays, true)) {
                $cleanDays[] = $t;
            }
        }
    }

    $specsStr = mysqli_real_escape_string($conn, implode(", ", $cleanSpecs));
    $daysStr = mysqli_real_escape_string($conn, implode(", ", $cleanDays));

    mysqli_query($conn, "UPDATE users SET phone = '$ph', city = '$ct' WHERE user_id = $iid");

    $check = mysqli_query($conn, "SELECT inspector_profile_id FROM inspector_profiles WHERE user_id = $iid LIMIT 1");
    if ($check && mysqli_num_rows($check) === 1) {
        $sql = "UPDATE inspector_profiles
                SET garage_name = '$gr',
                    city_covered = '$ct',
                    specialties = '$specsStr',
                    available_days = '$daysStr'
                WHERE user_id = $iid";
        return mysqli_query($conn, $sql);
    }

    $insertSql = "INSERT INTO inspector_profiles (user_id, city_covered, specialties, available_days, application_status, garage_name)
                  VALUES ($iid, '$ct', '$specsStr', '$daysStr', 'Pending', '$gr')";
    return mysqli_query($conn, $insertSql);
}

function mapInspectionWorkflowStatus($conn, $row) {
    $isSigned = ((int)$row["is_signed"] === 1) || ($row["stage"] === "Signed");
    if ($isSigned) {
        return "signed";
    }
    $partsRes = mysqli_query($conn, "SELECT inspector_verdict, part_details FROM car_parts WHERE car_id = " . (int)$row["car_id"]);
    if ($partsRes) {
        while ($pr = mysqli_fetch_assoc($partsRes)) {
            if (trim((string)$pr["inspector_verdict"]) !== "" || trim((string)$pr["part_details"]) !== "") {
                return "inprogress";
            }
        }
    }
    if (trim((string)$row["inspector_notes"]) !== "" || (int)$row["verified_odometer_km"] > 0) {
        return "inprogress";
    }
    if ($row["stage"] === "In Progress") {
        return "inprogress";
    }
    return "scheduled";
}

function getInspectorAssignments($conn, $inspectorId) {
    $iid = (int)$inspectorId;
    $sql = "SELECT i.inspection_id, i.car_id, i.seller_id, i.inspector_id, i.assigned_by_admin_id,
                   i.stage, i.scheduled_date, i.scheduled_time, i.vin_check, i.engine_no_check,
                   i.verified_odometer_km, i.paint_check, i.overall_condition, i.inspector_notes,
                   i.is_signed, i.signed_at,
                   c.brand, c.model, c.model_year, c.mileage_km, c.price_bdt, c.location, c.listing_status,
                   u.full_name AS seller_name, u.phone AS seller_phone
            FROM inspections i
            INNER JOIN cars c ON i.car_id = c.car_id
            LEFT JOIN users u ON i.seller_id = u.user_id
            WHERE i.inspector_id = $iid AND c.listing_status <> 'Removed'
            ORDER BY i.inspection_id DESC";
    $res = mysqli_query($conn, $sql);
    $rows = [];
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $r["car_name"] = trim($r["model_year"] . " " . $r["brand"] . " " . $r["model"]);
            $r["seller_name"] = !empty($r["seller_name"]) ? $r["seller_name"] : ("Seller #" . $r["seller_id"]);
            $r["seller_phone"] = !empty($r["seller_phone"]) ? $r["seller_phone"] : "-";
            $r["workflow_status"] = mapInspectionWorkflowStatus($conn, $r);
            $r["parts"] = getCarPartsBreakdown($conn, $r["car_id"]);
            $r["photos"] = getCarPhotosList($conn, $r["car_id"]);
            $r["originality"] = calculateOriginalityScore($conn, $r["car_id"]);

            $filled = 0;
            foreach ($r["parts"] as $pt) {
                if (trim((string)$pt["inspector_verdict"]) !== "") {
                    $filled++;
                }
            }
            $r["filled_parts"] = $filled;
            $rows[] = $r;
        }
    }
    return $rows;
}

function getSingleInspectorAssignment($conn, $inspectorId, $inspectionId) {
    $iid = (int)$inspectorId;
    $inspId = (int)$inspectionId;
    $list = getInspectorAssignments($conn, $iid);
    foreach ($list as $item) {
        if ((int)$item["inspection_id"] === $inspId) {
            return $item;
        }
    }
    return null;
}

function saveInspectorReportData($conn, $inspectorId, $inspectionId, $postData, $filesData, $signNow) {
    $iid = (int)$inspectorId;
    $inspId = (int)$inspectionId;

    $assignment = getSingleInspectorAssignment($conn, $iid, $inspId);
    if ($assignment === null) {
        return ["ok" => false, "error" => "Inspection assignment not found."];
    }
    if ((int)$assignment["is_signed"] === 1 || $assignment["stage"] === "Signed") {
        return ["ok" => false, "error" => "This report is already signed and locked."];
    }

    $carId = (int)$assignment["car_id"];
    $partNames = ["Engine", "Exhaust", "Suspension", "Brakes", "Body and paint", "Wheels and tires", "Interior", "Electronics"];
    $allowedVerdicts = ["Original", "Replaced", "Modified", "Not genuine"];
    $allowedProofs = ["No proof", "Receipt", "Photo", "Receipt and photo"];

    $postedVerdicts = isset($postData["verdict"]) && is_array($postData["verdict"]) ? $postData["verdict"] : [];
    $postedProofs = isset($postData["proof"]) && is_array($postData["proof"]) ? $postData["proof"] : [];
    $postedDetails = isset($postData["details"]) && is_array($postData["details"]) ? $postData["details"] : [];

    if ($signNow) {
        foreach ($partNames as $idx => $pName) {
            $v = isset($postedVerdicts[$idx]) ? trim((string)$postedVerdicts[$idx]) : "";
            if (!in_array($v, $allowedVerdicts, true)) {
                return ["ok" => false, "error" => "Choose a verdict for " . $pName . " before signing."];
            }
        }
        $vin = isset($postData["vin_check"]) ? trim((string)$postData["vin_check"]) : "";
        $eng = isset($postData["engine_no_check"]) ? trim((string)$postData["engine_no_check"]) : "";
        $kmRaw = isset($postData["verified_odometer_km"]) ? trim((string)$postData["verified_odometer_km"]) : "";
        $paint = isset($postData["paint_check"]) ? trim((string)$postData["paint_check"]) : "";
        $cond = isset($postData["overall_condition"]) ? trim((string)$postData["overall_condition"]) : "";
        $confirmed = isset($postData["confirm_checked"]) && $postData["confirm_checked"] === "1";

        if ($vin === "" || $eng === "" || $kmRaw === "" || $paint === "" || $cond === "") {
            return ["ok" => false, "error" => "Fill in all the vehicle checks before signing."];
        }
        if (!$confirmed) {
            return ["ok" => false, "error" => "Tick the box to confirm you checked the car in person."];
        }
    }

    foreach ($partNames as $idx => $pName) {
        $pnEsc = mysqli_real_escape_string($conn, $pName);
        $vVal = isset($postedVerdicts[$idx]) && in_array(trim((string)$postedVerdicts[$idx]), $allowedVerdicts, true)
            ? "'" . mysqli_real_escape_string($conn, trim((string)$postedVerdicts[$idx])) . "'"
            : "NULL";
        $prVal = isset($postedProofs[$idx]) && in_array(trim((string)$postedProofs[$idx]), $allowedProofs, true)
            ? mysqli_real_escape_string($conn, trim((string)$postedProofs[$idx]))
            : "No proof";
        $prEsc = mysqli_real_escape_string($conn, $prVal);
        $dtEsc = mysqli_real_escape_string($conn, isset($postedDetails[$idx]) ? trim((string)$postedDetails[$idx]) : "");

        $existsRes = mysqli_query($conn, "SELECT part_id FROM car_parts WHERE car_id = $carId AND part_name = '$pnEsc' LIMIT 1");
        if ($existsRes && mysqli_num_rows($existsRes) > 0) {
            $pRow = mysqli_fetch_assoc($existsRes);
            $partId = (int)$pRow["part_id"];
            mysqli_query($conn, "UPDATE car_parts
                          SET inspection_id = $inspId,
                              inspector_verdict = $vVal,
                              proof_level = '$prEsc',
                              part_details = '$dtEsc'
                          WHERE part_id = $partId");
        } else {
            mysqli_query($conn, "INSERT INTO car_parts (car_id, inspection_id, part_name, seller_claim, inspector_verdict, proof_level, part_details)
                          VALUES ($carId, $inspId, '$pnEsc', 'Original', $vVal, '$prEsc', '$dtEsc')");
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
            $tmpName = $filesData["photos"]["tmp_name"][$fIdx];
            if ((int)$filesData["photos"]["size"][$fIdx] > 5 * 1024 * 1024) {
                continue;
            }
            $imageInfo = @getimagesize($tmpName);
            if ($imageInfo === false) {
                continue;
            }
            $safeName = "insp_" . $inspId . "_" . time() . "_" . $fIdx . "." . $ext;
            $imagesDir = __DIR__ . "/../images";
            $destPath = $imagesDir . "/" . $safeName;
            if (move_uploaded_file($filesData["photos"]["tmp_name"][$fIdx], $destPath)) {
                insertCarPhoto($conn, $carId, $iid, "inspection_evidence", $safeName);
            }
        }
    }

    $vinAllowed = ["Matches papers", "Does not match"];
    $engAllowed = ["Matches papers", "Does not match"];
    $paintAllowed = ["Factory paint everywhere", "Some panels repainted", "Full repaint"];
    $condAllowed = ["Excellent", "Good", "Fair", "Poor"];

    $vinFinal = (isset($postData["vin_check"]) && in_array($postData["vin_check"], $vinAllowed, true)) ? $postData["vin_check"] : "Matches papers";
    $engFinal = (isset($postData["engine_no_check"]) && in_array($postData["engine_no_check"], $engAllowed, true)) ? $postData["engine_no_check"] : "Matches papers";
    $kmFinal = isset($postData["verified_odometer_km"]) ? max(0, (int)$postData["verified_odometer_km"]) : 0;
    $paintFinal = (isset($postData["paint_check"]) && in_array($postData["paint_check"], $paintAllowed, true)) ? $postData["paint_check"] : "Factory paint everywhere";
    $condFinal = (isset($postData["overall_condition"]) && in_array($postData["overall_condition"], $condAllowed, true)) ? $postData["overall_condition"] : "Good";
    $notesFinal = isset($postData["inspector_notes"]) ? trim((string)$postData["inspector_notes"]) : "";

    $vinEsc = mysqli_real_escape_string($conn, $vinFinal);
    $engEsc = mysqli_real_escape_string($conn, $engFinal);
    $paintEsc = mysqli_real_escape_string($conn, $paintFinal);
    $condEsc = mysqli_real_escape_string($conn, $condFinal);
    $notesEsc = mysqli_real_escape_string($conn, $notesFinal);

    if ($signNow) {
        $updSql = "UPDATE inspections
                   SET stage = 'Signed',
                       vin_check = '$vinEsc',
                       engine_no_check = '$engEsc',
                       verified_odometer_km = $kmFinal,
                       paint_check = '$paintEsc',
                       overall_condition = '$condEsc',
                       inspector_notes = '$notesEsc',
                       is_signed = 1,
                       signed_at = NOW()
                   WHERE inspection_id = $inspId AND inspector_id = $iid";
        if (!mysqli_query($conn, $updSql)) {
            return ["ok" => false, "error" => "Could not sign inspection report."];
        }
        mysqli_query($conn, "UPDATE cars SET listing_status = 'Verified' WHERE car_id = $carId");
        return ["ok" => true, "signed" => true, "car_name" => $assignment["car_name"]];
    }

    $draftSql = "UPDATE inspections
                 SET stage = 'In Progress',
                     vin_check = '$vinEsc',
                     engine_no_check = '$engEsc',
                     verified_odometer_km = $kmFinal,
                     paint_check = '$paintEsc',
                     overall_condition = '$condEsc',
                     inspector_notes = '$notesEsc',
                     is_signed = 0
                 WHERE inspection_id = $inspId AND inspector_id = $iid";
    if (!mysqli_query($conn, $draftSql)) {
        return ["ok" => false, "error" => "Could not save draft report."];
    }
    return ["ok" => true, "signed" => false, "car_name" => $assignment["car_name"]];
}
?>