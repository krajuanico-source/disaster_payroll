<?php
session_start();
include "dbconnect.php";

$payroll_no = (int)($_GET['payroll_no'] ?? 0);

if ($payroll_no <= 0) {
    exit('Invalid payroll number.');
}

// Look up the payroll (prepared statement)
$stmt = $conn->prepare("SELECT program, tranche FROM tbl_payroll_list WHERE payroll_no = ?");
$stmt->bind_param('i', $payroll_no);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    exit('Payroll not found.');
}

$program = strtoupper(trim($row['program']));
$tranche = (int)$row['tranche'];
$isCcam  = ($program === 'CCAM');

// Payroll forms can only be generated for 2nd Tranche.
// CCAM never has a tranche (always saved as 1), so it is exempt from this rule.
if (!$isCcam && $tranche !== 2) {
    http_response_code(403);
    exit('Payroll forms can only be generated for 2nd Tranche. '
       . 'Change the tranche to 2nd Tranche and click Save Details first.');
}

// "Print all" is only allowed for 2nd tranche, non-CCAM payrolls
$all = (($_GET['all'] ?? '') === '1')
    && $tranche === 2
    && !$isCcam;

if ($all) {
    $page_no    = 0;   // not used when printing everything
    $isLastPage = 1;   // whole list = last page (totals / signatories show at the end)
} else {
    $page_no    = max(1, (int)($_GET['page_no'] ?? 1));
    $isLastPage = (int)($_GET['isLastPage'] ?? 0);
}

if ($program === 'CCAM') {
    include 'payroll_form_ccam.php';
} else {
    include 'payroll_form_ect.php'; // ECT and default fallback
}
?>