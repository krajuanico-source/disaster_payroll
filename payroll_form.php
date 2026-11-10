<?php
session_start();
include "dbconnect.php";

$payroll_no = (int)($_GET['payroll_no'] ?? 0);

// Look up the payroll (prepared statement)
$stmt = $conn->prepare("SELECT program, tranche FROM tbl_payroll_list WHERE payroll_no = ?");
$stmt->bind_param('i', $payroll_no);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    exit('Payroll not found.');
}

$program = strtoupper(trim($row['program']));

// "Print all" is only allowed for 2nd tranche, non-CCAM payrolls
$all = (($_GET['all'] ?? '') === '1')
    && (int)$row['tranche'] === 2
    && $program !== 'CCAM';

if ($all) {
    $page_no    = 0;   // not used when printing everything
    $isLastPage = 1;   // whole list = last page (totals / signatories show at the end)
} else {
    $page_no    = max(1, (int)($_GET['page_no'] ?? 1));
    $isLastPage = (int)($_GET['isLastPage'] ?? 0);
}

if ($program == 'ECT') {
    include 'payroll_form_ect.php';
} elseif ($program == 'CCAM') {
    include 'payroll_form_ccam.php';
} else {
    include 'payroll_form_ect.php'; // default fallback
}
?>