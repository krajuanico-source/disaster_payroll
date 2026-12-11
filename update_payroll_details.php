<?php
include "dbconnect.php";  // Database connection
header('Content-Type: text/plain; charset=UTF-8');

// Beneficiary table that holds the payroll ids
const BENE_TABLE      = 'ect_clean_list';
const BENE_PAYROLL_NO = 'payroll_no';
const BENE_PAYROLL_ID = 'payroll_id';

$payroll_no    = (int)($_POST['payroll_no'] ?? 0);
$program       = trim($_POST['program'] ?? '');
$title         = trim($_POST['title'] ?? '');
$province      = trim($_POST['province'] ?? '');
$date          = trim($_POST['date'] ?? '');
$amount        = (float)($_POST['amount'] ?? 0);
$sdo           = trim($_POST['sdo'] ?? '');
$fund_source   = trim($_POST['fund_source'] ?? '');
$citymuni      = trim($_POST['citymuni'] ?? '');
$date_from     = trim($_POST['date_from'] ?? '');
$date_to       = trim($_POST['date_to'] ?? '');
$confirm_clear = (($_POST['confirm_clear'] ?? '0') === '1');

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

$conn->begin_transaction();

try {
    // 1. Lock the payroll row and read the tranche currently saved in the database
    $stmt = $conn->prepare("SELECT tranche FROM tbl_payroll_list WHERE payroll_no = ? FOR UPDATE");
    if (!$stmt) throw new Exception($conn->error);
    $stmt->bind_param('i', $payroll_no);
    $stmt->execute();
    $stmt->bind_result($old_tranche);
    $found = $stmt->fetch();
    $stmt->close();

    if (!$found) {
        throw new Exception("Payroll not found.");
    }

    // 2. 2nd -> 1st: payroll ids of the beneficiaries must be removed
    $isDowngrade = ((int)$old_tranche === 2 && $tranche === 1);
    $cleared = 0;

    if ($isDowngrade) {
        $sql = "SELECT COUNT(*) FROM " . BENE_TABLE .
               " WHERE " . BENE_PAYROLL_NO . " = ?" .
               " AND " . BENE_PAYROLL_ID . " IS NOT NULL AND " . BENE_PAYROLL_ID . " <> 0";
        $stmt = $conn->prepare($sql);
        if (!$stmt) throw new Exception($conn->error);
        $stmt->bind_param('i', $payroll_no);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            if (!$confirm_clear) {
                // Ask the user to confirm; nothing has been changed yet
                $conn->rollback();
                echo "NEEDS_CONFIRM|" . $count;
                exit;
            }

            $sql = "UPDATE " . BENE_TABLE .
                   " SET " . BENE_PAYROLL_ID . " = NULL" .
                   " WHERE " . BENE_PAYROLL_NO . " = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) throw new Exception($conn->error);
            $stmt->bind_param('i', $payroll_no);
            $stmt->execute();
            $cleared = $stmt->affected_rows;
            $stmt->close();
        }
    }

    // 3. Save the payroll details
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
    if (!$stmt) throw new Exception($conn->error);

    //            title province date amount sdo citymuni fund program from to tranche payroll_no
    $stmt->bind_param(
        'sssdssssssii',
        $title, $province, $date, $amount, $sdo, $citymuni, $fund_source, $program,
        $date_from, $date_to, $tranche, $payroll_no
    );
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    echo $cleared > 0
        ? "Details saved successfully! Payroll ID removed from {$cleared} beneficiaries."
        : "Details saved successfully!";

} catch (Throwable $e) {
    $conn->rollback();
    echo "Error saving details: " . $e->getMessage();
}