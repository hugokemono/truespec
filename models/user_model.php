<?php
function findUserByEmail($conn, $email) {
    $safeEmail = mysqli_real_escape_string($conn, $email);
    $sql = "SELECT * FROM users WHERE email = '$safeEmail'";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) == 1) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

function createUserAccount($conn, $fullName, $email, $password, $phone, $city, $role, $status) {
    $n = mysqli_real_escape_string($conn, $fullName);
    $e = mysqli_real_escape_string($conn, $email);
    $pw = mysqli_real_escape_string($conn, $password);
    $ph = mysqli_real_escape_string($conn, $phone);
    $ct = mysqli_real_escape_string($conn, $city);
    $rl = mysqli_real_escape_string($conn, $role);
    $st = mysqli_real_escape_string($conn, $status);

    $sql = "INSERT INTO users (full_name, email, password, phone, city, role, status)
            VALUES ('$n', '$e', '$pw', '$ph', '$ct', '$rl', '$st')";
    if (mysqli_query($conn, $sql)) {
        return (int)mysqli_insert_id($conn);
    }
    return 0;
}

function createPendingInspector($conn, $userId, $cityCovered) {
    $uid = (int)$userId;
    $city = mysqli_real_escape_string($conn, $cityCovered);
    $sql = "INSERT INTO inspector_profiles (user_id, city_covered, specialties, available_days, application_status, garage_name)
            VALUES ($uid, '$city', 'General inspection', 'Sat-Thu', 'Pending', 'Pending workshop')";
    return mysqli_query($conn, $sql);
}

function getAllInspectorApplications($conn) {
    $sql = "SELECT * FROM inspector_profiles ORDER BY inspector_profile_id ASC";
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($r = mysqli_fetch_assoc($result)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function updateInspectorApplicationDecision($conn, $profileId, $decision, $adminId) {
    $pid = (int)$profileId;
    $dec = ($decision === "Approved") ? "Approved" : "Rejected";
    $aid = (int)$adminId;

    $ok = mysqli_query($conn, "UPDATE inspector_profiles
                        SET application_status = '$dec', approved_by_admin_id = $aid, reviewed_at = NOW()
                        WHERE inspector_profile_id = $pid");
    if ($ok) {
        $q = mysqli_query($conn, "SELECT user_id FROM inspector_profiles WHERE inspector_profile_id = $pid");
        if ($q && mysqli_num_rows($q) == 1) {
            $row = mysqli_fetch_assoc($q);
            $uid = (int)$row["user_id"];
            $userStatus = ($dec === "Approved") ? "active" : "suspended";
            mysqli_query($conn, "UPDATE users SET status = '$userStatus' WHERE user_id = $uid");
        }
    }
    return $ok;
}

function getInspectorProfileByUser($conn, $userId) {
    $uid = (int)$userId;
    $result = mysqli_query($conn, "SELECT * FROM inspector_profiles WHERE user_id = $uid");
    if ($result && mysqli_num_rows($result) == 1) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

function saveInspectorProfileData($conn, $userId, $garageName, $cityCovered, $specialties, $availableDays) {
    $uid = (int)$userId;
    $g = mysqli_real_escape_string($conn, $garageName);
    $c = mysqli_real_escape_string($conn, $cityCovered);
    $s = mysqli_real_escape_string($conn, $specialties);
    $d = mysqli_real_escape_string($conn, $availableDays);

    $sql = "UPDATE inspector_profiles
            SET garage_name = '$g', city_covered = '$c', specialties = '$s', available_days = '$d'
            WHERE user_id = $uid";
    return mysqli_query($conn, $sql);
}
?>