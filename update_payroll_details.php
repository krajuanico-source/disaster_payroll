<?php
include "dbconnect.php";  // Database connection
header('Content-Type: text/plain; charset=UTF-8');

$payroll_no  = (int)($_POST['payroll_no'] ?? 0);
$program     = trim($_POST['program'] ?? '');
$title       = trim($_POST['title'] ?? '');
$province    = trim($_POST['province'] ?? '');
$date        = trim($_POST['date'] ?? '');
$amount      = (float)($_POST['amount'] ?? 0);
$sdo         = trim($_POST['sdo'] ?? '');
$fund_source = trim($_POST['fund_source'] ?? '');
$citymuni    = trim($_POST['citymuni'] ?? '');
$date_from   = trim($_POST['date_from'] ?? '');
$date_to     = trim($_POST['date_to'] ?? '');

// Empty dates are stored as NULL
$date_from = ($date_from === '') ? null : $date_from;
$date_to   = ($date_to   === '') ? null : $date_to;

// CCAM never has a tranche (always 1); every other program is 1 or 2
$isCcam  = stripos($program, 'CCAM') !== false;
$tranche = $isCcam ? 1 : (((int)($_POST['tranche'] ?? 1) === 2) ? 2 : 1);

if ($payroll_no <= 0) {
    echo "Error saving details. Invalid payroll number.";
    exit;
}

$stmt = $conn->prepare(
    "UPDATE tbl_payroll_list SET
        project_title = ?,
        province      = ?,
        date_created  = ?,
        amount        = ?,
        sdo           = ?,
        city_muni     = ?,
        fund_source   = ?,
        program       = ?,
        date_from     = ?,
        date_to       = ?,
        tranche       = ?
     WHERE payroll_no = ?"
);

if (!$stmt) {
    echo "Error saving details: " . $conn->error;
    exit;
}

//            title province date amount sdo citymuni fund program from to tranche payroll_no
$stmt->bind_param(
    'sssdssssssii',
    $title, $province, $date, $amount, $sdo, $citymuni, $fund_source, $program,
    $date_from, $date_to, $tranche, $payroll_no
);

if ($stmt->execute()) {
    echo "Details saved successfully!";
} else {
    echo "Error saving details: " . $stmt->error;
}