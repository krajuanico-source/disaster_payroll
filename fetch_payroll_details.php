<?php
session_start();
include "dbconnect.php";  // Database connection
error_reporting(0);

$emm        = $_SESSION['userid'] ?? '';
$user_type  = $_SESSION['user_type'] ?? '';
$payroll_no = (int)($_POST['payroll_no'] ?? 0);   // cast to int: blocks SQL injection
$totalPages = 0;                                   // defined for both open/closed payrolls
$tranche    = 1;                                   // effective tranche (always 1 for CCAM)

// Small helper for safe HTML output
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// True when the program is CCAM (case-insensitive)
function isCcamProgram($program)
{
    return stripos((string)$program, 'CCAM') !== false;
}

// Fetch payroll details
$sql = "SELECT * FROM tbl_payroll_list AS a
        LEFT JOIN lib_sdo AS c ON sdo_id=a.sdo
        LEFT JOIN lib_fund_source AS d ON d.id=a.fund_source
        WHERE payroll_no = '$payroll_no'";
$result = $conn->query($sql);
?>
<style>
.payroll-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}
.payroll-actions .btn {
    height: 36px;
    min-width: 130px;
    padding: 0 18px !important;
    line-height: 34px;
    font-size: 14px;
    font-weight: 600;
    border-radius: 4px !important;
    margin: 0;
}
.payroll-actions .payroll-spacer { flex: 1; }
.payroll-actions #pageNumberSelect {
    width: 150px;
    height: 36px;
    padding: 0 10px;
}
</style>
<?php
if ($result && $result->num_rows > 0) {
    $payroll        = $result->fetch_assoc();
    $payroll_status = $payroll['payroll_status'];
    $sdo_id         = $payroll['sdo_id'];

    // Effective tranche: CCAM never has a tranche (always 1st)
    $isCcam  = isCcamProgram($payroll['program']);
    $tranche = $isCcam ? 1 : ((int)($payroll['tranche'] ?? 1) === 2 ? 2 : 1);

    if ($payroll_status == 'Closed') { ?>

    <!-- ===================== CLOSED PAYROLL ===================== -->
    <div class="payroll-actions">
        <?php if (trim($user_type) == 'Team Leader') { ?>
            <button type="button" class="btn btn-primary btn-fill" id="openPayrollBtn">Re-open Payroll</button>
        <?php } ?>
        <span class="payroll-spacer"></span>
        <button type="button" class="btn btn-success btn-fill" id="generatePayrollBtn1">Generate Payroll</button>
    </div>

    <?php
    echo "<center><br><br><table width='90%' style='text-align:left;'>
            <thead>
                <tr>
                    <th width='20%'>Payroll No</th>
                    <th width='20%'>Program</th>
                    <th width='30%'>Province</th>
                    <th width='20%'>Date Created</th>";
    if (!$isCcam) {
        echo "      <th width='10%'>Tranche</th>";
    }
    echo "      </tr>
            </thead>
            <tbody>
                <tr>
                    <td>" . e($payroll['payroll_no']) . "</td>
                    <td>" . e($payroll['program']) . "</td>
                    <td>" . e($payroll['province']) . "</td>
                    <td>" . e($payroll['date_created']) . "</td>";
    if (!$isCcam) {
        echo "      <td>" . ($tranche === 2 ? '2nd Tranche' : '1st Tranche') . "</td>";
    }
    echo "      </tr>
            </tbody>
          </table><br>
          <table width='90%' style='text-align:left;'>
            <thead>
                <tr>
                    <th width='20%'>Amount</th>
                    <th width='20%'>Barangay</th>
                    <th width='30%'>SDO</th>
                    <th width='20%'>Partner</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>" . number_format((float)$payroll['amount'], 2) . "</td>
                    <td>" . e($payroll['city_muni']) . "</td>
                    <td>" . e($payroll['sdo']) . "</td>
                    <td>" . e($payroll['fs_name']) . "</td>
                </tr>
            </tbody>
          </table><br>";

    $sql_bene = "SELECT * FROM ect_clean_list
                 WHERE payroll_no='$payroll_no' AND STATUS IN ('Validated','Claimed')
                 ORDER BY payroll_id ASC";
    $result_bene = $conn->query($sql_bene);

    if ($result_bene && $result_bene->num_rows > 0) {
        echo "<form id='updateStatusForm'>";
        echo "<table width='100%' id='bene_list' class='table table-bordered table-striped'>";
        echo "<thead><tr><th>No</th><th>First Name</th><th>Last Name</th><th>Date of Birth</th></tr></thead>";
        echo "<tbody>";
        while ($bene = $result_bene->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . e($bene['payroll_id']) . "</td>";
            echo "<td>" . e($bene['first_name']) . "</td>";
            echo "<td>" . e($bene['last_name']) . "</td>";
            echo "<td>" . e($bene['birth_month']) . '-' . e($bene['birth_day']) . '-' . e($bene['birth_year']) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
        echo "</form>";
    } else {
        echo "<p>No beneficiaries found for this payroll.</p>";
    }
    echo "</center>";

    } else { ?>

    <!-- ===================== OPEN PAYROLL ===================== -->
    <div class="payroll-actions">
        <button type="button" class="btn btn-danger btn-fill" id="closePayrollBtn">Close Payroll</button>
        <button type="button" class="btn btn-info btn-fill" id="addDetails" onclick="confirmSaveDetails()">Save Details</button>

        <span class="payroll-spacer"></span>

        <button type="button" class="btn btn-success btn-fill" id="generatePayrollBtn">Generate Payroll</button>
        <select class="status-dropdown form-control" id="pageNumberSelect">
            <option value="">Select Page</option>
            <?php
            $sql2 = "SELECT id FROM ect_clean_list
                     WHERE payroll_no = '$payroll_no' AND status IN ('Validated','Claimed')
                     ORDER BY payroll_id ASC";
            $result2    = $conn->query($sql2);
            $totalBene  = $result2 ? mysqli_num_rows($result2) : 0;
            $benePerPage = 10;
            $totalPages = (int)ceil($totalBene / $benePerPage);
            for ($i = $totalPages; $i >= 1; $i--) {
                echo "<option value='$i'>Page $i</option>";
            }
            ?>
        </select>
    </div>

    <!-- Dynamic Table for Payroll Details -->
    <center><br>
    <table width='60%' class='table table-striped'>
      <thead>
        <tr>
          <th width='10%'>Payroll No</th>
          <th width='15%'>Program</th>
          <th width='20%'>Title</th>
          <th width='10%'>Province</th>
          <th width='10%'>City/Municipality</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><input type='number' class='form-control' readonly value='<?php echo e($payroll['payroll_no']); ?>' id='payroll_no'/></td>
          <td>
            <select class="form-control" name="program" id="programu">
              <option value="" disabled <?php echo (!$payroll['program']) ? 'selected' : ''; ?>>-- Select --</option>
              <?php
              $sqlp    = "SELECT * FROM lib_program WHERE prog_status = 1";
              $resultp = mysqli_query($conn, $sqlp);
              while ($rowp = mysqli_fetch_assoc($resultp)) {
                  $selected = ($payroll['program'] == $rowp['prog_name']) ? 'selected' : '';
                  echo '<option value="' . e($rowp['prog_name']) . '" ' . $selected . '>'
                      . e($rowp['prog_name']) . '</option>';
              }
              ?>
            </select>
          </td>
          <td><input type='text' class='form-control' id='title' style='padding-right:20px' value='<?php echo e($payroll['project_title']); ?>'/></td>
          <td>
            <select class="form-control" name="province" id="province" style="padding-right:20px">
              <option value='<?php echo e($payroll['province']); ?>'><?php echo e($payroll['province']); ?></option>
              <option value='Davao City'>Davao City</option>
              <option value='Davao Del Sur'>Davao Del Sur</option>
              <option value='Davao Del Norte'>Davao Del Norte</option>
              <option value='Davao Oriental'>Davao Oriental</option>
              <option value='Davao De Oro'>Davao De Oro</option>
              <option value='Davao Occidental'>Davao Occidental</option>
            </select>
          </td>
          <td><input type='text' class='form-control' id='citymuni' style='padding-right:20px' value='<?php echo e($payroll['city_muni']); ?>'/></td>
        </tr>
      </tbody>
    </table>

    <table width='60%' class='table table-striped' style='text-align:left;'>
      <thead>
        <tr>
          <th width='5%'>Date Created</th>
          <th width='5%' class='date-range-col'>Date From</th>
          <th width='5%' class='date-range-col'>Date To</th>
          <th width='15%' class='tranche-col'>Tranche</th>
          <th width='15%'>SDO</th>
          <th width='15%'>Partner</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><input type='date' class='form-control' id='date' value='<?php echo e($payroll['date_created']); ?>'/></td>
          <td class='date-range-col'><input type='date' class='form-control' id='date_from' value='<?php echo e($payroll['date_from'] ?? ''); ?>'></td>
          <td class='date-range-col'><input type='date' class='form-control' id='date_to' value='<?php echo e($payroll['date_to'] ?? ''); ?>'></td>
          <td class='tranche-col'>
            <select class="form-control" name="tranche" id="tranche">
              <option value="1" <?php echo ($tranche === 1) ? 'selected' : ''; ?>>1st Tranche</option>
              <option value="2" <?php echo ($tranche === 2) ? 'selected' : ''; ?>>2nd Tranche</option>
            </select>
          </td>
          <td><input class="form-control" name="sdou" id="sdou" style="padding-right:20px" value='<?php echo e($payroll['sdo']); ?>'></td>
          <td>
            <select class="form-control" name="fund_sourceu" id="fund_sourceu">
              <option disabled selected value='<?php echo e($payroll['fund_source']); ?>'><?php echo e($payroll['fs_name']); ?></option>
              <?php
              $sqlFs    = "SELECT * FROM lib_fund_source WHERE fs_status = 'Active'";
              $resultFs = mysqli_query($conn, $sqlFs);
              while ($rowFs = mysqli_fetch_assoc($resultFs)) {
                  echo '<option value="' . e($rowFs['id']) . '">' . e($rowFs['fs_name']) . '</option>';
              }
              ?>
            </select>
          </td>
        </tr>
      </tbody>
    </table>
    </center>

    <?php
    }
}
?>
<hr>
<div id="bene-list-container">
    <!-- List of beneficiaries will be loaded here -->
</div>

<script>
// Tranche saved in the database for this payroll (always 1 for CCAM)
var SAVED_TRANCHE = <?php echo (int)$tranche; ?>;

// True when the selected program is CCAM (case-insensitive)
function isCCAM(program) {
  return String(program || '').trim().toUpperCase().indexOf('CCAM') !== -1;
}

// Tranche currently selected on screen (CCAM is always 1st)
function currentTranche() {
  if (isCCAM($('#programu').val())) return 1;
  return parseInt($('#tranche').val(), 10) === 2 ? 2 : 1;
}

// Show Date From / Date To only for CCAM; hide and clear them otherwise
function toggleDateRange() {
  var prog = $('#programu').val();
  if (isCCAM(prog)) {
    $('.date-range-col').show();
    $('#date_from, #date_to').prop('required', true);
  } else {
    $('.date-range-col').hide();
    $('#date_from, #date_to').prop('required', false).val('');
  }
}

// Show Tranche only for non-CCAM programs; hide and reset to 1st for CCAM.
// The page selector is only needed for 1st tranche (2nd tranche prints everything).
function toggleTranche() {
  if (isCCAM($('#programu').val())) {
    $('.tranche-col').hide();
    $('#tranche').val('1');
  } else {
    $('.tranche-col').show();
  }
  if (currentTranche() === 2) {
    $('#pageNumberSelect').hide();
  } else {
    $('#pageNumberSelect').show();
  }
}

$(document).ready(function() {
  toggleDateRange();                              // set the right state on load
  toggleTranche();
  $('#programu').on('change', function() {        // and whenever the program changes
    toggleDateRange();
    toggleTranche();
  });
  $('#tranche').on('change', toggleTranche);
});

function confirmSaveDetails() {
  if (confirm("Are you sure you want to save the details?")) {
    saveDetails();
  }
}

function saveDetails() {
  var payroll_no  = document.getElementById('payroll_no').value.trim();
  var title       = document.getElementById('title').value.trim();
  var province    = document.getElementById('province').value.trim();
  var date        = document.getElementById('date').value.trim();
  var sdo         = document.getElementById('sdou').value.trim();
  var fund_source = document.getElementById('fund_sourceu').value.trim();
  var citymuni    = document.getElementById('citymuni').value.trim();
  var program     = document.getElementById('programu').value.trim();
  var date_from   = document.getElementById('date_from').value.trim();
  var date_to     = document.getElementById('date_to').value.trim();
  var tranche     = currentTranche();             // CCAM -> always 1

  // Check if any required field is empty
  if (!payroll_no || !title || !province || !date || !sdo || !fund_source || !citymuni || !program) {
    alert("All fields are required. Please fill in all the details.");
    return;
  }

  // Date From / Date To: required for CCAM only, cleared for every other program (e.g. ECT)
  if (isCCAM(program)) {
    if (!date_from || !date_to) {
      alert("Date From and Date To are required for CCAM.");
      return;
    }
    if (date_from > date_to) {
      alert("Date From cannot be later than Date To.");
      return;
    }
  } else {
    date_from = '';
    date_to   = '';
  }

  $.ajax({
    type: 'POST',
    url: 'update_payroll_details.php',
    data: {
      payroll_no: payroll_no,
      title: title,
      province: province,
      date: date,
      sdo: sdo,
      citymuni: citymuni,
      fund_source: fund_source,
      program: program,
      date_from: date_from,
      date_to: date_to,
      tranche: tranche
    },
    success: function(response) {
      SAVED_TRANCHE = tranche;                    // keep the page in sync after saving
      alert("Details saved successfully!");
    },
    error: function() {
      alert("Error saving details. Please try again.");
    }
  });
}
</script>

<script>
$(document).ready(function() {
    // Load beneficiaries for the selected page
    $('#pageNumberSelect').on('change', function() {
        var pageNumber  = $(this).val();
        var benePerPage = 10;
        var payrollNo   = '<?php echo $payroll_no; ?>';
        var totalPages  = '<?php echo $totalPages; ?>';
        var isLastPage  = (pageNumber == totalPages) ? 1 : 0;

        $.ajax({
            type: 'POST',
            url: 'load_bene_list.php',
            data: {pageNumber: pageNumber, benePerPage: benePerPage, payrollNo: payrollNo, isLastPage: isLastPage},
            success: function(response) {
                $('#bene-list-container').html(response);
            }
        });
    });
});
</script>

<script>
$(document).ready(function() {
    $('#bene_list').DataTable({
        "aLengthMenu": [[10, 20, 30, -1], [10, 20, 30, "All"]],
        "iDisplayLength": 10
    });
    $('#bene_list1').DataTable({
        "aLengthMenu": [[10, 20, 30, -1], [10, 20, 30, "All"]],
        "iDisplayLength": 10
    });

    // Handle update status button click
    $('.update-status-btn').click(function() {
        var beneId = $(this).data('bene-id');
        var selectedStatus = $('select[data-bene-id="' + beneId + '"]').val();

        $.ajax({
            url: 'update_status.php',
            type: 'POST',
            data: { bene_id: beneId, status: selectedStatus },
            success: function(response) {
                alert('Status updated successfully!');
            },
            error: function() {
                alert('Error updating status. Please try again.');
            }
        });
    });
});
</script>

<script>
$(document).ready(function() {
    // Generate payroll (closed payroll)
    $('#generatePayrollBtn1').click(function() {
        var payroll_no = '<?php echo $payroll_no; ?>';

        $.ajax({
            url: 'payroll_form_closed.php',
            type: 'POST',
            data: { payroll_no: payroll_no },
            success: function(response) {
                var url = 'payroll_form_closed.php?payroll_no=' + payroll_no;
                window.open(url, '_blank');
            },
            error: function() {
                alert('Error generating payroll. Please try again.');
            }
        });
    });
});
</script>

<script>
$(document).ready(function() {
    // Generate payroll (open payroll)
    $('#generatePayrollBtn').click(function() {
        var payroll_no = '<?php echo $payroll_no; ?>';

        // Unsaved program/tranche changes would generate the wrong thing
        if (currentTranche() !== SAVED_TRANCHE) {
            alert("Please click Save Details first, then generate the payroll.");
            return;
        }

        // 2nd tranche (non-CCAM): auto-validate everyone, then print the whole payroll
        if (SAVED_TRANCHE === 2) {
            $.post('auto_validate_tranche2.php', { payroll_no: payroll_no }, function(res) {
                if (String(res).trim() !== 'ok') {
                    alert('Error preparing payroll: ' + res);
                    return;
                }
                window.open('payroll_form.php?payroll_no=' + payroll_no + '&all=1', '_blank');
                setTimeout(function() { location.reload(); }, 1000);
            }).fail(function() {
                alert('Error generating payroll. Please try again.');
            });
            return;
        }

        // 1st tranche / CCAM: existing page-by-page behaviour
        var selectedPage = $('#pageNumberSelect').val();

        if (!selectedPage) {
            alert("Please select a page before generating the payroll.");
            return;
        }

        var isLastPage = selectedPage == '<?php echo $totalPages; ?>' ? 1 : 0;

        $.ajax({
            url: 'payroll_form.php',
            type: 'POST',
            data: { payroll_no: payroll_no, page_no: selectedPage, isLastPage: isLastPage },
            success: function(response) {
                var url = 'payroll_form.php?page_no=' + selectedPage + '&payroll_no=' + payroll_no + '&isLastPage=' + isLastPage;
                window.open(url, '_blank');
                setTimeout(function() {
                    location.reload();
                }, 1000);
            },
            error: function() {
                alert('Error generating payroll. Please try again.');
            }
        });
    });
});
</script>

<script>
$(document).ready(function() {
    // Close / re-open payroll: ask for password first
    $('#closePayrollBtn, #openPayrollBtn').click(function() {
        $('#passwordModal').modal('show');
    });

    $('#passwordModal').on('shown.bs.modal', function() {
        $('#passwordInput').focus();
    });

    $('#passwordModal').on('hidden.bs.modal', function() {
        $('#passwordInput').val('');
    });

    // Verify password button
    $('#verifyPasswordBtn').click(function() {
        var payroll_no = '<?php echo $payroll_no; ?>';
        var action     = $('#closePayrollBtn').is(':visible') ? 'close' : 'reopen';
        var password   = $('#passwordInput').val();

        $.ajax({
            url: 'verify_password.php',
            type: 'POST',
            data: { payroll_no: payroll_no, password: password },
            success: function(response) {
                if (response === 'true') {
                    $.ajax({
                        url: action === 'close' ? 'update_payroll.php' : 'update_payroll_reopen.php',
                        type: 'POST',
                        data: { payroll_no: payroll_no },
                        success: function(response) {
                            $('#passwordModal').modal('hide');
                            $('#payrollModal').modal('hide');
                            console.log(response);
                            location.reload();
                        },
                        error: function() {
                            alert('Error updating status. Please try again.');
                        }
                    });
                } else {
                    alert('Invalid password. Please try again.');
                }
            },
            error: function() {
                alert('Error verifying password. Please try again.');
            }
        });
    });
});
</script>