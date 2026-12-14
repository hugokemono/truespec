<?php
function createVisitBooking($conn, $carId, $buyerId, $sellerId, $visitDate, $visitTime, $visitType, $note) {
    $cid = (int)$carId;
    $bid = (int)$buyerId;
    $sid = (int)$sellerId;
    $d = mysqli_real_escape_string($conn, $visitDate);
    $t = mysqli_real_escape_string($conn, $visitTime);
    $tp = ($visitType === "Test drive") ? "Test drive" : "Inspection visit";
    $nt = mysqli_real_escape_string($conn, $note);

    $duplicate = mysqli_query($conn, "SELECT visit_id FROM visit_requests WHERE buyer_id = $bid AND car_id = $cid AND visit_date = '$d' AND visit_time = '$t' AND status IN ('Requested', 'Confirmed') LIMIT 1");
    if ($duplicate && mysqli_num_rows($duplicate) > 0) {
        return false;
    }

    $sql = "INSERT INTO visit_requests (car_id, buyer_id, seller_id, visit_date, visit_time, visit_type, status, buyer_note)
            VALUES ($cid, $bid, $sid, '$d', '$t', '$tp', 'Requested', '$nt')";
    return mysqli_query($conn, $sql);
}

function getVisitsByBuyer($conn, $buyerId) {
    $bid = (int)$buyerId;
    $sql = "SELECT vr.visit_id, vr.car_id, vr.buyer_id, vr.seller_id,
                   vr.visit_date, vr.visit_time, vr.visit_type, vr.status,
                   vr.buyer_note, vr.created_at,
                   c.brand, c.model, c.model_year,
                   u.full_name AS seller_name, u.phone AS seller_phone
            FROM visit_requests vr
            LEFT JOIN cars c ON vr.car_id = c.car_id
            LEFT JOIN users u ON vr.seller_id = u.user_id
            WHERE vr.buyer_id = $bid
            ORDER BY vr.visit_id DESC";
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function buyerHasConfirmedVisit($conn, $buyerId, $carId) {
    $bid = (int)$buyerId;
    $cid = (int)$carId;
    $sql = "SELECT visit_id FROM visit_requests
            WHERE buyer_id = $bid AND car_id = $cid AND status = 'Confirmed'
            LIMIT 1";
    $result = mysqli_query($conn, $sql);
    return ($result && mysqli_num_rows($result) > 0);
}

function getVisitsBySeller($conn, $sellerId) {
    $sid = (int)$sellerId;
    $result = mysqli_query($conn, "SELECT visit_id, car_id, buyer_id, seller_id, visit_date, visit_time, visit_type, status, buyer_note, created_at FROM visit_requests WHERE seller_id = $sid ORDER BY visit_id DESC");
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function updateVisitRequestStatus($conn, $visitId, $sellerId, $status) {
    $vid = (int)$visitId;
    $sid = (int)$sellerId;
    $st = ($status === "Confirmed") ? "Confirmed" : "Declined";
    return mysqli_query($conn, "UPDATE visit_requests SET status = '$st' WHERE visit_id = $vid AND seller_id = $sid");
}
?>