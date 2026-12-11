<?php
// update_all_payroll.php
// Sets lib_users.payroll_no for every user under the logged-in Team Leader
// (and the Team Leader's own row, so newly added users inherit it).
//
// Target payroll, in order of priority:
//   1. this Team Leader's payrolls before other payrolls
//   2. an OPEN payroll (payroll_status = 'open', any case) before others
//   3. the highest payroll_no
// The same rule is used for the button label in user.php.

ob_start();
session_start();
error_reporting(0);
include "dbconnect.php";

header('Content-Type: application/json; charset=utf-8');

function respond($success, $message, $extra = []) {
    ob_clean();
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.');
}

$tl_id = $_SESSION['userid'] ?? '';
if ($tl_id === '') {
    respond(false, 'Your session has expired. Log in again.');
}

// Confirm from the database (not the session) that this user is a Team Leader
$stmt = $conn->prepare("SELECT user_type FROM lib_users WHERE empid = ?");
$stmt->bind_param("s", $tl_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || $row['user_type'] !== 'Team Leader') {
    respond(false, 'Only a Team Leader can update payroll numbers.');
}

// Find the target payroll on the server (never trust the value from the page)
$stmt_target = $conn->prepare("SELECT payroll_no,
                                      LPAD(payroll_no, 6, '0') AS payroll_no_disp,
                                      (LOWER(TRIM(payroll_status)) = 'open') AS is_open
                               FROM tbl_payroll_list
                               WHERE payroll_no IS NOT NULL AND payroll_no > 0
                               ORDER BY (team_leader = ?) DESC,
                                        (LOWER(TRIM(payroll_status)) = 'open') DESC,
                                        payroll_no DESC
                               LIMIT 1");
$stmt_target->bind_param("s", $tl_id);
$stmt_target->execute();
$target = $stmt_target->get_result()->fetch_assoc();
$stmt_target->close();

if (!$target) {
    respond(false, 'No payroll found in the payroll list.');
}

$payroll_no   = (int)$target['payroll_no'];
$payroll_disp = $target['payroll_no_disp'];
$kind         = ((int)$target['is_open'] === 1) ? 'open' : 'latest';

$conn->begin_transaction();
try {
    $upd = $conn->prepare("UPDATE lib_users SET payroll_no = ? WHERE team_leader = ? OR empid = ?");
    $upd->bind_param("iss", $payroll_no, $tl_id, $tl_id);
    if (!$upd->execute()) {
        throw new Exception($upd->error);
    }
    $upd->close();

    // Count team members (excluding the TL) for the success message
    $cnt = $conn->prepare("SELECT COUNT(*) AS c FROM lib_users WHERE team_leader = ? AND empid <> ?");
    $cnt->bind_param("ss", $tl_id, $tl_id);
    $cnt->execute();
    $members = (int)$cnt->get_result()->fetch_assoc()['c'];
    $cnt->close();

    $conn->commit();

    // Keep the session in sync if other pages read payroll_no from it
    $_SESSION['payroll_no'] = $payroll_no;

    respond(true, 'Payroll no. updated.', [
        'payroll_no' => $payroll_disp,
        'kind'       => $kind,
        'updated'    => $members
    ]);
} catch (Exception $e) {
    $conn->rollback();
    respond(false, 'Database error. Payroll no. was not updated.');
}