<?php
function createInspectionRecord($conn, $carId, $sellerId) {
    $cid = (int)$carId;
    $sid = (int)$sellerId;
    $sql = "INSERT INTO inspections (car_id, seller_id, assigned_by_admin_id, stage, scheduled_date, scheduled_time, vin_check, engine_no_check, verified_odometer_km, paint_check, overall_condition, inspector_notes, is_signed, signed_at)
            VALUES ($cid, $sid, 0, 'Submitted', CURDATE(), 'TBD', 'Matches papers', 'Matches papers', 0, 'Factory paint everywhere', 'Good', '', 0, NOW())";
    return mysqli_query($conn, $sql);
}

function getAllInspections($conn) {
    $result = mysqli_query($conn, "SELECT * FROM inspections ORDER BY inspection_id DESC");
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function getInspectionsForInspector($conn, $inspectorId) {
    $iid = (int)$inspectorId;
    $result = mysqli_query($conn, "SELECT * FROM inspections WHERE inspector_id = $iid ORDER BY inspection_id DESC");
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function assignInspectionToInspector($conn, $inspectionId, $inspectorUserId, $adminId) {
    $iid = (int)$inspectionId;
    $insId = (int)$inspectorUserId;
    $aid = (int)$adminId;
    return mysqli_query($conn, "UPDATE inspections SET inspector_id = $insId, assigned_by_admin_id = $aid, stage = 'Assigned' WHERE inspection_id = $iid");
}

function saveInspectionReportData($conn, $inspectionId, $inspectorId, $vin, $eng, $km, $paint, $cond, $notes, $sign) {
    $iid = (int)$inspectionId;
    $insId = (int)$inspectorId;
    $v = mysqli_real_escape_string($conn, $vin);
    $e = mysqli_real_escape_string($conn, $eng);
    $odo = (int)$km;
    $p = mysqli_real_escape_string($conn, $paint);
    $c = mysqli_real_escape_string($conn, $cond);
    $n = mysqli_real_escape_string($conn, $notes);
    $s = $sign ? 1 : 0;
    $stage = $sign ? "Signed" : "In Progress";

    $sql = "UPDATE inspections
            SET vin_check = '$v', engine_no_check = '$e', verified_odometer_km = $odo,
                paint_check = '$p', overall_condition = '$c', inspector_notes = '$n',
                stage = '$stage', is_signed = $s, signed_at = NOW()
            WHERE inspection_id = $iid AND inspector_id = $insId";
    $ok = mysqli_query($conn, $sql);
    if ($ok && $sign) {
        $q = mysqli_query($conn, "SELECT car_id FROM inspections WHERE inspection_id = $iid");
        if ($q && mysqli_num_rows($q) == 1) {
            $r = mysqli_fetch_assoc($q);
            $cid = (int)$r["car_id"];
            mysqli_query($conn, "UPDATE cars SET listing_status = 'Verified' WHERE car_id = $cid");
        }
    }
    return $ok;
}
?>