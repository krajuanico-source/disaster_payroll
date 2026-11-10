<?php
session_start();
include "dbconnect.php";
header('Content-Type: text/plain; charset=UTF-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // throw exceptions

try {
    $payroll_no = (int)($_POST['payroll_no'] ?? 0);
    $user_id    = $_SESSION['userid'] ?? '';

    if ($payroll_no <= 0)                               { exit('invalid payroll number'); }
    if (trim($_SESSION['user_type'] ?? '') !== 'Team Leader') { exit('not allowed'); }

    // Only 2nd tranche, non-CCAM payrolls
    $stmt = $conn->prepare("SELECT tranche, program FROM tbl_payroll_list WHERE payroll_no = ?");
    $stmt->bind_param('i', $payroll_no);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();

    if (!$p)                                            { exit('payroll not found'); }
    if (stripos($p['program'], 'CCAM') !== false)       { exit('CCAM has no 2nd tranche'); }
    if ((int)$p['tranche'] !== 2)                       { exit('not a 2nd tranche payroll'); }

    $conn->begin_transaction();

    // Continue numbering from the highest existing payroll_id
    $stmt = $conn->prepare("SELECT COALESCE(MAX(payroll_id), 0) AS m FROM ect_clean_list WHERE payroll_no = ?");
    $stmt->bind_param('i', $payroll_no);
    $stmt->execute();
    $next = (int)$stmt->get_result()->fetch_assoc()['m'];

    // Rows not yet validated (skips Disqualified / Correction / Replacement / Claimed)
    $sel = $conn->prepare(
        "SELECT id FROM ect_clean_list
         WHERE payroll_no = ? AND (status IS NULL OR status = '')
         ORDER BY barangay, last_name, first_name"
    );
    $sel->bind_param('i', $payroll_no);
    $sel->execute();
    $rows = $sel->get_result();

    // payroll_id_tranche = 2 marks IDs assigned by the 2nd-tranche save,
    // so they can be removed if the payroll is changed back to 1st tranche
    $upd = $conn->prepare(
        "UPDATE ect_clean_list
         SET status = 'Validated', payroll_id = ?, payroll_id_tranche = 2, validated_by = ?
         WHERE id = ?"
    );
    while ($r = $rows->fetch_assoc()) {
        $next++;
        $id = (int)$r['id'];
        $upd->bind_param('isi', $next, $user_id, $id);
        $upd->execute();
    }

    $conn->commit();
    echo 'ok';

} catch (Throwable $e) {
    if (isset($conn)) { @$conn->rollback(); }
    echo 'error: ' . $e->getMessage();
}