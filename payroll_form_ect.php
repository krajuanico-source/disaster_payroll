<?php
error_reporting(0);
ini_set('max_execution_time', 0);

// These come from payroll_form.php (it includes this file).
// $all = true  -> 2nd tranche: print the whole payroll, 10 per sheet
// $all = false -> normal: print only the selected page
$all        = $all ?? false;
$page_no    = (int)($page_no ?? 1);
$isLastPage = (int)($isLastPage ?? 0);

$emm         = $_SESSION['userid'] ?? '';
$date_val    = date("Y-m-d H:i:s");
$payroll_no  = (int)$payroll_no;
$benePerPage = 10;

// Payroll header details
$stmt = $conn->prepare(
    "SELECT * FROM tbl_payroll_list AS a
     INNER JOIN lib_fund_source AS b ON a.fund_source = b.id
     WHERE a.payroll_no = ?"
);
$stmt->bind_param('i', $payroll_no);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) {
    $project_title = strtoupper($row["project_title"]);
    $program       = strtoupper($row["program"]);
    $fund_source   = strtoupper($row["fs_name"]);
    $province      = strtoupper($row["province"]);
    $team_leader   = $row["team_leader"];
}

// Beneficiaries: whole payroll (2nd tranche) or one page (1st tranche)
if ($all) {
    $stmt = $conn->prepare(
        "SELECT * FROM ect_clean_list
         WHERE payroll_no = ? AND payroll_id IS NOT NULL
         ORDER BY payroll_id ASC"
    );
    $stmt->bind_param('i', $payroll_no);
    $startPage = 1;
} else {
    $offset = max(0, ($page_no - 1) * $benePerPage);
    $stmt = $conn->prepare(
        "SELECT * FROM ect_clean_list
         WHERE payroll_no = ? AND payroll_id IS NOT NULL
         ORDER BY payroll_id ASC
         LIMIT ?, ?"
    );
    $stmt->bind_param('iii', $payroll_no, $offset, $benePerPage);
    $startPage = $page_no;
}
$stmt->execute();
$res = $stmt->get_result();

$beneRows = [];
while ($r = $res->fetch_assoc()) {
    $beneRows[] = $r;
}

// Split into sheets of 10 (a single sheet in normal mode)
$pages     = array_chunk($beneRows, $benePerPage);
$pageCount = count($pages);

// Mark rows as printed (only those not yet recorded)
$markStmt = $conn->prepare(
    "UPDATE ect_clean_list SET printed_by = ?, date_printed = ?
     WHERE payroll_id = ? AND payroll_no = ?"
);
foreach ($beneRows as $b) {
    if (empty($b['date_printed']) || empty($b['printed_by'])) {
        $pid = $b['payroll_id'];
        $markStmt->bind_param('ssii', $emm, $date_val, $pid, $payroll_no);
        $markStmt->execute();
    }
}

// Grand total (shown on the last sheet only)
$grandtotal = 0;
if ($all || $isLastPage == 1) {
    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(amount), 0) AS total FROM ect_clean_list
         WHERE payroll_no = ? AND status IN ('Claimed','Validated')"
    );
    $stmt->bind_param('i', $payroll_no);
    $stmt->execute();
    $grandtotal = (float)$stmt->get_result()->fetch_assoc()['total'];
}

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$allClaimed = [];   // per sheet: ids of "already claimed" rows (for the watermark)
?>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta charset="utf-8" />
    <title>DSWD FO XI - ECT Payroll</title>
    <style>
        .table01 { border-collapse: collapse; border: 1px solid black; font-size: 14px; }
        .td01, .th01 { font-size: 100%; border: 1px solid black; padding-top: 10px; padding-bottom: 10px; }
        .th01 { font-weight: bold; }
        .print-page + .print-page { page-break-before: always; }
        .claimed-overlay {
            display: none;
            position: absolute;
            pointer-events: none;
            z-index: 100;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .claimed-overlay span {
            font-size: 60px;
            font-weight: bold;
            color: rgba(255,0,0,0.35);
            transform: rotate(-30deg);
            white-space: nowrap;
            display: block;
        }
        @media print {
            .page-break { display: block; page-break-before: always; }
            .no-print { visibility: hidden; }
        }
    </style>
</head>
<body oncontextmenu="return false">
<div id="printableArea">

<?php
$ctr = ($startPage - 1) * $benePerPage + 1;   // running number across sheets

foreach ($pages as $pIndex => $pageRows):
    $pageLabel   = $startPage + $pIndex;
    $isLastSheet = ($pIndex === $pageCount - 1);
    $showFinal   = $all ? $isLastSheet : ($isLastPage == 1);
    $subtotal    = 0;
    $claimedIds  = [];
?>
    <div class="print-page">
        <table width="100%">
            <tr>
                <th width="25%">&emsp;</th>
                <th width="50%" align="center"><label>Republic of the Philippines</label></th>
                <th width="25%" align="right"><label>Page <?php echo $pageLabel; ?></label></th>
            </tr>
            <tr>
                <th width="25%">&emsp;</th>
                <th width="50%" align="center"><label>DEPARTMENT OF SOCIAL WELFARE AND DEVELOPMENT</label></th>
                <th width="25%">&emsp;</th>
            </tr>
            <tr>
                <th width="25%">&emsp;</th>
                <th width="50%" align="center"><label>Field Office XI, Davao City</label></th>
                <th width="25%">&emsp;</th>
            </tr>
            <tr>
                <th width="25%">&emsp;</th>
                <th width="50%" align="center"><h3>CASH ASSISTANCE PAYROLL</h3></th>
                <th width="25%">&emsp;</th>
            </tr>
        </table>

        <h5>Project Name: <?php echo h(ucwords(strtolower($project_title))); ?></h5>

        <table class="table01" width="100%">
            <thead>
                <tr class="th01">
                    <th width="5%">NO</th>
                    <th width="10%">LAST NAME</th>
                    <th width="10%">FIRST NAME</th>
                    <th width="10%">MIDDLE NAME</th>
                    <th width="26%">BARANGAY</th>
                    <th width="10%">AMOUNT</th>
                    <th width="20%">SIGNATURE</th>
                    <th width="10%">DATE PAID</th>
                </tr>
            </thead>
            <tbody>
<?php
    foreach ($pageRows as $row_bene):
        $lname      = str_replace('Ã', 'Ñ', $row_bene['last_name']);
        $mname      = str_replace('Ã', 'Ñ', $row_bene['middle_name']);
        $fname      = mb_strtoupper(mb_convert_encoding($row_bene['first_name'], 'UTF-8', 'auto'), 'UTF-8');
        $ename      = preg_replace('/[^a-zA-Z0-9\s]/', '', $row_bene['extension_name']);
        $ename      = mb_strtoupper(mb_convert_encoding($ename, 'UTF-8', 'auto'), 'UTF-8');
        $amount     = $row_bene["amount"];
        $payroll_id = $row_bene['payroll_id'];
        $barangay   = strtoupper($row_bene['barangay']);

        $date_printed    = $row_bene['date_printed'];
        $printed_by      = $row_bene['printed_by'];
        $already_printed = !$all &&
                        !empty($date_printed) &&
                        !empty($printed_by) &&
                        date('Y-m-d', strtotime($date_printed)) < date('Y-m-d');

        // Subtotal only for rows not claimed on an earlier day
        if (!$already_printed) {
            $subtotal += $amount;
        }

        $row_id = 'bene-row-' . $payroll_id;
        if ($already_printed) {
            $claimedIds[] = $row_id;
        }
?>
                <tr class="td01 <?php echo $already_printed ? 'claimed-row' : ''; ?>" id="<?php echo h($row_id); ?>">
                    <td class="td01" align="center"><?php echo $ctr; ?></td>
                    <td class="td01" align="center"><?php echo $already_printed ? '&emsp;' : h(strtoupper($lname)); ?></td>
                    <td class="td01" align="center"><?php echo $already_printed ? '&emsp;' : h(strtoupper($fname . ' ' . $ename)); ?></td>
                    <td class="td01" align="center"><?php echo $already_printed ? '&emsp;' : h(strtoupper($mname)); ?></td>
                    <td class="td01" align="center"><?php echo $already_printed ? '&emsp;' : h($barangay); ?></td>
                    <td class="td01" align="center"><?php echo $already_printed ? '&emsp;' : number_format($amount, 2); ?></td>
                    <td class="td01" align="center">
                        <?php if ($already_printed): ?>
                            <span style="color:red; font-weight:bold; font-size:12px;">ALREADY CLAIMED</span>
                        <?php else: ?>
                            &emsp;
                        <?php endif; ?>
                    </td>
                    <td class="td01">&emsp;</td>
                </tr>
<?php
        $ctr++;
    endforeach;
    $allClaimed[] = $claimedIds;
?>
                <tr>
                    <td colspan="5" align="right"><h3>Subtotal</h3></td>
                    <td align="center"><h3><?php echo number_format($subtotal, 2); ?></h3></td>
                    <td colspan="2">&emsp;</td>
                </tr>
<?php if ($showFinal): ?>
                <tr>
                    <td colspan="4" align="right"><h3>Grand Total</h3></td>
                    <td align="center"><h3><?php echo number_format($grandtotal, 2); ?></h3></td>
                    <td colspan="2">&emsp;</td>
                </tr>
<?php endif; ?>
            </tbody>
        </table>

        <!-- Watermark over this sheet's already-claimed rows -->
        <div id="claimed-overlay-<?php echo $pIndex; ?>" class="claimed-overlay"><span>ALREADY CLAIMED</span></div>

<?php if ($showFinal): ?>
        <br><br>
        <div class="table-blue-footer">
            <table width="100%">
                <tbody>
                    <tr>
                        <td colspan="2" align="center"><label>Recommending Approval:</label></td>
                        <td colspan="4" align="center"><label>Approved By:</label></td>
                    </tr>
                    <tr>
                        <td colspan="8" style="height: 30px;"></td>
                    </tr>
                    <tr>
                        <td colspan="3" align="center"><b><u>ATTY. ROBERT KEVIN B. EVANGELISTA</u></b></td>
                        <td colspan="3" align="center"><b><u>Dir. BENCHIE B. GONZALES, CESE</u></b></td>
                    </tr>
                    <tr>
                        <td colspan="2" align="center"><b>Assistant Regional Director for Operations</b></td>
                        <td colspan="4" align="center"><b>Regional Director</b></td>
                    </tr>
                </tbody>
            </table>
        </div>
<?php endif; ?>
    </div>
<?php endforeach; ?>

<?php if ($pageCount === 0): ?>
    <p>No beneficiaries found for this payroll.</p>
<?php endif; ?>

</div>

<center>
    <button class="no-print" onClick="window.print()">Print Payroll</button>
</center>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var sheets = <?php echo json_encode($allClaimed); ?>;

    sheets.forEach(function (claimedIds, i) {
        if (!claimedIds.length) return;

        var firstRow = document.getElementById(claimedIds[0]);
        var lastRow  = document.getElementById(claimedIds[claimedIds.length - 1]);
        var overlay  = document.getElementById('claimed-overlay-' + i);
        if (!firstRow || !lastRow || !overlay) return;

        var firstRect = firstRow.getBoundingClientRect();
        var lastRect  = lastRow.getBoundingClientRect();
        var top       = firstRect.top + window.scrollY;