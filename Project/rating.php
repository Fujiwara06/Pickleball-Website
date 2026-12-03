<?php
date_default_timezone_set('Asia/Manila');

// ---- rating rules: change these numbers to tune the system ----
define('START_RATING', 3.5);   // first scored game starts here
define('POINT_GAIN',   0.7);   // added per point the player scores
define('POINT_LOSS',   0.5);   // removed per point the opponent scores
define('MIN_RATING',   1.0);
define('MAX_RATING',   5.0);

// returns [accno => ['rating' => 3.9, 'games' => 4]]; pass an accno for just one player
function ratingsFor($conn, $accno = null) {
    $now = date('Y-m-d\TH:i:s');
    $sql = "SELECT accno, score FROM BOOKINGS
            WHERE score IS NOT NULL AND start_time < ? AND start_time >= '20000101'";
    $params = [$now];
    if ($accno !== null) {
        $sql .= " AND accno = ?";
        $params[] = $accno;
    }
    $sql .= " ORDER BY start_time, booking_id";

    $res = sqlsrv_query($conn, $sql, $params);
    if ($res === false) die(print_r(sqlsrv_errors(), true));

    $out = [];
    while ($row = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC)) {
        if (!preg_match('/^(\d{1,2})-(\d{1,2})$/', $row['score'], $m)) continue;

        $id = $row['accno'];
        if (!isset($out[$id])) $out[$id] = ['rating' => START_RATING, 'games' => 0];

        $r = $out[$id]['rating'] + POINT_GAIN * $m[1] - POINT_LOSS * $m[2];
        $out[$id]['rating'] = round(max(MIN_RATING, min(MAX_RATING, $r)), 2);
        $out[$id]['games']++;
    }
    return $out;
}

function tierName($rating) {
    if ($rating === null) return 'Unrated';
    $names = [1 => 'Beginner', 2 => 'Novice', 3 => 'Experienced', 4 => 'Veteran', 5 => 'Master'];
    return $names[max(1, min(5, (int)floor($rating)))];
}
?>