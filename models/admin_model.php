<?php
function getInspectorApplications($conn) {
    $sql = "SELECT ip.inspector_profile_id,
                   ip.user_id,
                   ip.city_covered,
                   ip.specialties,
                   ip.available_days,
                   ip.application_status,
                   ip.approved_by_admin_id,
                   ip.garage_name,
                   ip.reviewed_at,
                   u.full_name,
                   u.email,
                   u.phone,
                   u.city,
                   u.status AS user_status
            FROM inspector_profiles ip
            LEFT JOIN users u ON ip.user_id = u.user_id
            ORDER BY ip.inspector_profile_id DESC";
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $r["application_id"] = (int)$r["inspector_profile_id"];
            $r["applicant_name"] = !empty($r["full_name"]) ? $r["full_name"] : ("User #" . $r["user_id"]);
            $r["applicant_city"] = !empty($r["city_covered"]) ? $r["city_covered"] : (!empty($r["city"]) ? $r["city"] : "Dhaka");
            $r["workshop_name"] = !empty($r["garage_name"]) ? $r["garage_name"] : "Independent Garage";
            $r["specialty"] = !empty($r["specialties"]) ? $r["specialties"] : "General inspection";
            $r["status"] = !empty($r["application_status"]) ? $r["application_status"] : "Pending";
            $rows[] = $r;
        }
    }
    return $rows;
}

function getApprovedInspectors($conn) {
    $sql = "SELECT u.user_id,
                   u.full_name,
                   u.city,
                   u.status AS user_status,
                   ip.inspector_profile_id,
                   ip.city_covered,
                   ip.specialties,
                   ip.available_days,
                   ip.application_status,
                   ip.garage_name
            FROM users u
            INNER JOIN inspector_profiles ip ON u.user_id = ip.user_id
            WHERE ip.application_status = 'Approved' AND u.status = 'active'
            ORDER BY u.full_name ASC";
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $r["workshop_name"] = !empty($r["garage_name"]) ? $r["garage_name"] : "Independent Garage";
            $r["specialty"] = !empty($r["specialties"]) ? $r["specialties"] : "General inspection";
            $rows[] = $r;
        }
    }
    return $rows;
}

function decideInspectorApplication($conn, $applicationId, $decision, $adminId = 0) {
    $profileId = (int)$applicationId;
    $aid = (int)$adminId;
    $status = ($decision === "Approved") ? "Approved" : "Rejected";

    $lookupSql = "SELECT user_id FROM inspector_profiles WHERE inspector_profile_id = $profileId LIMIT 1";
    $lookupRes = mysqli_query($conn, $lookupSql);
    if (!$lookupRes || mysqli_num_rows($lookupRes) !== 1) {
        return null;
    }
    $appRow = mysqli_fetch_assoc($lookupRes);
    $userId = (int)$appRow["user_id"];

    $adminSqlVal = ($aid > 0) ? (string)$aid : "NULL";
    $updateSql = "UPDATE inspector_profiles
                  SET application_status = '$status',
                      approved_by_admin_id = $adminSqlVal,
                      reviewed_at = NOW()
                  WHERE inspector_profile_id = $profileId";
    if (!mysqli_query($conn, $updateSql)) {
        return null;
    }

    if ($userId > 0) {
        if ($status === "Approved") {
            mysqli_query($conn, "UPDATE users SET role = 'inspector', status = 'active' WHERE user_id = $userId AND role <> 'admin'");
        } else {
            mysqli_query($conn, "UPDATE users SET status = 'suspended' WHERE user_id = $userId AND role <> 'admin'");
        }
    }

    $nameRes = mysqli_query($conn, "SELECT full_name FROM users WHERE user_id = $userId LIMIT 1");
    $fullName = ($nameRes && mysqli_num_rows($nameRes) === 1) ? mysqli_fetch_assoc($nameRes)["full_name"] : ("User #" . $userId);

    return [
        "user_id" => $userId,
        "full_name" => $fullName,
        "status" => $status
    ];
}

function removeApprovedInspector($conn, $applicationId, $adminId = 0) {
    $profileId = (int)$applicationId;
    $aid = (int)$adminId;

    $lookupSql = "SELECT user_id FROM inspector_profiles WHERE inspector_profile_id = $profileId LIMIT 1";
    $lookupRes = mysqli_query($conn, $lookupSql);
    if (!$lookupRes || mysqli_num_rows($lookupRes) !== 1) {
        return null;
    }
    $appRow = mysqli_fetch_assoc($lookupRes);
    $userId = (int)$appRow["user_id"];

    $adminSqlVal = ($aid > 0) ? (string)$aid : "NULL";
    $updateProfileSql = "UPDATE inspector_profiles
                         SET application_status = 'Rejected',
                             approved_by_admin_id = $adminSqlVal,
                             reviewed_at = NOW()
                         WHERE inspector_profile_id = $profileId";
    if (!mysqli_query($conn, $updateProfileSql)) {
        return null;
    }

    if ($userId > 0) {
        mysqli_query($conn, "UPDATE users SET status = 'suspended' WHERE user_id = $userId AND role <> 'admin'");
        mysqli_query($conn, "UPDATE inspections SET inspector_id = NULL, stage = 'Submitted' WHERE inspector_id = $userId AND is_signed = 0");
    }

    $nameRes = mysqli_query($conn, "SELECT full_name FROM users WHERE user_id = $userId LIMIT 1");
    $fullName = ($nameRes && mysqli_num_rows($nameRes) === 1) ? mysqli_fetch_assoc($nameRes)["full_name"] : ("User #" . $userId);

    return [
        "user_id" => $userId,
        "full_name" => $fullName
    ];
}

function getAdminInspectionQueue($conn) {
    $sql = "SELECT i.inspection_id,
                   i.car_id,
                   i.seller_id,
                   i.inspector_id,
                   i.assigned_by_admin_id,
                   i.stage,
                   i.scheduled_date,
                   i.scheduled_time,
                   i.vin_check,
                   i.engine_no_check,
                   i.verified_odometer_km,
                   i.paint_check,
                   i.overall_condition,
                   i.inspector_notes,
                   i.is_signed,
                   i.signed_at,
                   c.brand,
                   c.model,
                   c.model_year,
                   c.location AS car_location,
                   c.listing_status,
                   s.full_name AS seller_name,
                   insp.full_name AS inspector_name
            FROM inspections i
            INNER JOIN cars c ON i.car_id = c.car_id
            LEFT JOIN users s ON c.seller_id = s.user_id
            LEFT JOIN users insp ON i.inspector_id = insp.user_id
            WHERE c.listing_status <> 'Removed'
            ORDER BY i.inspection_id DESC";
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $r["car_title"] = trim($r["model_year"] . " " . $r["brand"] . " " . $r["model"]);
            $r["seller_display"] = !empty($r["seller_name"]) ? $r["seller_name"] : ("Seller #" . $r["seller_id"]);
            $r["inspector_display"] = !empty($r["inspector_name"]) ? $r["inspector_name"] : "Unassigned";
            $rows[] = $r;
        }
    }
    return $rows;
}

function assignInspectionToInspector($conn, $inspectionId, $inspectorUserId, $adminId = 0) {
    $iid = (int)$inspectionId;
    $uid = (int)$inspectorUserId;
    $aid = (int)$adminId;
    if ($iid <= 0 || $uid <= 0) {
        return null;
    }

    $checkSql = "SELECT u.user_id, u.full_name
                 FROM users u
                 INNER JOIN inspector_profiles ip ON u.user_id = ip.user_id
                 WHERE u.user_id = $uid AND ip.application_status = 'Approved' AND u.status = 'active'
                 LIMIT 1";
    $checkRes = mysqli_query($conn, $checkSql);
    if (!$checkRes || mysqli_num_rows($checkRes) !== 1) {
        return null;
    }
    $inspRow = mysqli_fetch_assoc($checkRes);

    $inspInfoSql = "SELECT i.car_id, c.brand, c.model, c.model_year
                    FROM inspections i
                    INNER JOIN cars c ON i.car_id = c.car_id
                    WHERE i.inspection_id = $iid
                    LIMIT 1";
    $inspInfoRes = mysqli_query($conn, $inspInfoSql);
    if (!$inspInfoRes || mysqli_num_rows($inspInfoRes) !== 1) {
        return null;
    }
    $inspInfo = mysqli_fetch_assoc($inspInfoRes);
    $carId = (int)$inspInfo["car_id"];
    $carTitle = trim($inspInfo["model_year"] . " " . $inspInfo["brand"] . " " . $inspInfo["model"]);

    $adminUpdate = ($aid > 0) ? ", assigned_by_admin_id = $aid" : "";
    $updateSql = "UPDATE inspections
                  SET inspector_id = $uid,
                      stage = 'Assigned'
                      $adminUpdate
                  WHERE inspection_id = $iid";
    if (!mysqli_query($conn, $updateSql)) {
        return null;
    }

    mysqli_query($conn, "UPDATE cars SET listing_status = 'Inspection Requested' WHERE car_id = $carId AND listing_status <> 'Verified'");

    return [
        "inspector_name" => $inspRow["full_name"],
        "car_title" => $carTitle
    ];
}

function getAdminModerationListings($conn) {
    $sql = "SELECT c.car_id,
                   c.seller_id,
                   c.brand,
                   c.model,
                   c.model_year,
                   c.mileage_km,
                   c.price_bdt,
                   c.location,
                   c.listing_status,
                   c.admin_flag_reason,
                   c.created_at,
                   u.full_name AS seller_name,
                   u.phone AS seller_phone,
                   (SELECT i.inspector_notes FROM inspections i WHERE i.car_id = c.car_id ORDER BY i.inspection_id DESC LIMIT 1) AS latest_notes,
                   (SELECT i.vin_check FROM inspections i WHERE i.car_id = c.car_id ORDER BY i.inspection_id DESC LIMIT 1) AS latest_vin
            FROM cars c
            LEFT JOIN users u ON c.seller_id = u.user_id
            WHERE c.listing_status <> 'Removed'
            ORDER BY c.car_id DESC";
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $r["car_title"] = trim($r["model_year"] . " " . $r["brand"] . " " . $r["model"]);
            $r["seller_display"] = !empty($r["seller_name"]) ? $r["seller_name"] : ("Seller #" . $r["seller_id"]);

            if (!empty($r["admin_flag_reason"])) {
                $r["moderation_status"] = "Flagged";
                $r["review_note"] = $r["admin_flag_reason"];
            } elseif (!empty($r["latest_vin"]) && $r["latest_vin"] === "Does not match") {
                $r["moderation_status"] = "Flagged";
                $r["review_note"] = "VIN does not match papers";
            } elseif (!empty($r["latest_notes"]) && (stripos($r["latest_notes"], "flag") !== false || stripos($r["latest_notes"], "suspicious") !== false || stripos($r["latest_notes"], "fake") !== false)) {
                $r["moderation_status"] = "Flagged";
                $r["review_note"] = $r["latest_notes"];
            } elseif ((int)$r["price_bdt"] > 0 && (int)$r["price_bdt"] < 500000 && (int)$r["model_year"] >= 2000) {
                $r["moderation_status"] = "Flagged";
                $r["review_note"] = "Unusually low asking price for model year";
            } else {
                $r["moderation_status"] = ($r["listing_status"] === "Verified") ? "Verified" : $r["listing_status"];
                $r["review_note"] = !empty($r["latest_notes"]) ? $r["latest_notes"] : "Standard active listing";
            }
            $rows[] = $r;
        }
    }
    return $rows;
}

function removeAdminListing($conn, $carId) {
    $cid = (int)$carId;
    if ($cid <= 0) {
        return "";
    }
    $res = mysqli_query($conn, "SELECT brand, model, model_year FROM cars WHERE car_id = $cid LIMIT 1");
    $carTitle = "Car #" . $cid;
    if ($res && mysqli_num_rows($res) === 1) {
        $row = mysqli_fetch_assoc($res);
        $carTitle = trim($row["model_year"] . " " . $row["brand"] . " " . $row["model"]);
    }
    $ok = mysqli_query($conn, "UPDATE cars SET listing_status = 'Removed' WHERE car_id = $cid");
    return $ok ? $carTitle : "";
}
?>