<?php

// Prevent any stray PHP notices/warnings/deprecations from leaking into the
// plain-text response the JS is doing strict === checks against.
ini_set('display_errors', '0');
error_reporting(E_ALL);
ob_start();

include "dbconnect.php";

// Normalize a header cell: strip BOM, trim, collapse inner whitespace, uppercase.
function normalizeHeader($value)
{
    $value = preg_replace('/^\xEF\xBB\xBF/', '', (string)$value);
    $value = trim($value);
    $value = preg_replace('/\s+/', ' ', $value);
    return strtoupper($value);
}

// Fix mixed/garbled encoding on name & location fields.
function fixEncoding($value)
{
    $value = str_replace(['Ã±', 'Ã'], 'Ñ', (string)$value);
    if (!mb_check_encoding($value, 'UTF-8')) {
        $value = mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');
    }
    return $value;
}

// Parse the "date last served" cell into Y-m-d, or NULL when it cannot be read.
function parseServedDate($raw)
{
    $raw = trim((string)$raw);
    if ($raw === '') {
        return null;
    }

    // Day-first formats come first because your source data is d/m/Y.
    $dateFormats = [
        "d/m/Y",
        "d-m-Y",
        "Y-m-d",
        "d-M-y",
        "d/m/Y H:i:s",
        "d/m/Y h:i:s A",
        "F j, Y",
    ];

    foreach ($dateFormats as $format) {
        $date = DateTime::createFromFormat('!' . $format, $raw);
        $errors = DateTime::getLastErrors();

        // Reject overflow like month 21 (it only raises a warning, not an error)
        $clean = !$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0);

        if ($date && $clean) {
            return $date->format("Y-m-d");
        }
    }

    return null; // unreadable, so store NULL instead of a wrong date
}

// Clears any buffered stray output, then emits the exact response string
// the frontend is expecting, and stops execution.
function respond($message)
{
    if (ob_get_length() !== false) {
        ob_end_clean();
    }
    echo $message;
    exit;
}

if (isset($_FILES['csvFile']) && $_FILES['csvFile']['error'] == 0) {
    $fileTmpPath = $_FILES['csvFile']['tmp_name'];
    $fileName    = $_FILES['csvFile']['name'];

    if (!preg_match('/\.csv$/i', $fileName)) {
        respond("invalid_file_type");
    }

    $checkQuery = "SELECT * FROM tbl_import_log WHERE file_name = ?";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("s", $fileName);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $stmt->close();
        $conn->close();
        respond("file_exists");
    }

    $handle = fopen($fileTmpPath, "r");
    if ($handle === FALSE) {
        $stmt->close();
        $conn->close();
        respond("Error opening file.");
    }

    // Headers that must be present. Their ORDER no longer matters and extra
    // columns (e.g. AMOUNT) are ignored; every column is read by name.
    $REQUIRED_HEADERS = [
        "CONTROL NUMBER",
        "LAST NAME",
        "FIRST NAME",
        "MIDDLE NAME",
        "EXTENSION NAME",
        "BIRTH DAY",
        "BIRTH MONTH",
        "BIRTH YEAR",
        "SEX",
        "GCASH",
        "PCN",
        "PROVINCE",
        "CITY/MUNICIPALITY",
        "DATE LAST SERVED",
        "LAST SERVED LOCATION",
        "PROGRAM",
        "PARTNERS",
        "SDO INCHARGE",
        "OTHER REMARKS",
    ];

    $header = fgetcsv($handle);

    if ($header === FALSE || count(array_filter($header, fn($v) => trim((string)$v) !== '')) === 0) {
        fclose($handle);
        $stmt->close();
        $conn->close();
        respond("invalid_format");
    }

    // Map header name => column position.
    $colIndex = [];
    foreach (array_map('normalizeHeader', $header) as $pos => $name) {
        if ($name !== '' && !isset($colIndex[$name])) {
            $colIndex[$name] = $pos;
        }
    }

    foreach ($REQUIRED_HEADERS as $required) {
        if (!isset($colIndex[$required])) {
            fclose($handle);
            $stmt->close();
            $conn->close();
            respond("invalid_format");
        }
    }

    $headerCount = count($header);
    $rows = [];
    $formatValid = true;

    while (($data = fgetcsv($handle, 0, ",")) !== FALSE) {
        // Skip fully blank trailing lines
        if (count($data) === 1 && trim((string)$data[0]) === '') {
            continue;
        }

        // Every data row must line up with the header row.
        if (count($data) !== $headerCount) {
            $formatValid = false;
            break;
        }

        // Skip rows that are effectively empty (all cells blank)
        if (count(array_filter($data, fn($v) => trim((string)$v) !== '')) === 0) {
            continue;
        }

        $rows[] = $data;
    }

    fclose($handle);

    if (!$formatValid || empty($rows)) {
        $stmt->close();
        $conn->close();
        respond("invalid_format");
    }

    $conn->begin_transaction();

    try {
        $sql = "INSERT INTO ect_served_database
                    (control_number, last_name, first_name, middle_name, extension_name,
                     birth_day, birth_month, birth_year, sex, gcash, pcn,
                     province, city_municipality,
                     date_last_served, last_served_location,
                     program, partners, sdo, incharge, other, remarks)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, NULL)";
        $ins = $conn->prepare($sql);

        foreach ($rows as $data) {
            $get = function ($name) use ($data, $colIndex) {
                return trim((string)($data[$colIndex[$name]] ?? ''));
            };

            $controlNo  = $get("CONTROL NUMBER");
            $lastName   = fixEncoding($get("LAST NAME"));
            $firstName  = fixEncoding($get("FIRST NAME"));
            $midName    = fixEncoding($get("MIDDLE NAME"));
            $extName    = $get("EXTENSION NAME");
            $birthDay   = $get("BIRTH DAY");
            $birthMonth = $get("BIRTH MONTH");
            $birthYear  = $get("BIRTH YEAR");
            $sex        = $get("SEX");
            $gcash      = $get("GCASH");
            $pcn        = $get("PCN");
            $province   = $get("PROVINCE");
            $city       = $get("CITY/MUNICIPALITY");
            $dateServed = parseServedDate($get("DATE LAST SERVED"));
            $location   = fixEncoding($get("LAST SERVED LOCATION"));
            $program    = $get("PROGRAM");
            $partners   = $get("PARTNERS");
            $sdo        = $get("SDO INCHARGE");   // stored in `sdo`
            $other      = $get("OTHER REMARKS");  // stored in `other`

            $ins->bind_param(
                "sssssssssssssssssss",
                $controlNo, $lastName, $firstName, $midName, $extName,
                $birthDay, $birthMonth, $birthYear, $sex, $gcash, $pcn,
                $province, $city,
                $dateServed, $location,
                $program, $partners, $sdo, $other
            );

            if (!$ins->execute()) {
                throw new Exception($ins->error);
            }
        }
        $ins->close();

        // Log the uploaded file
        $logQuery = "INSERT INTO tbl_import_log (file_name, import_date) VALUES (?, NOW())";
        $logStmt = $conn->prepare($logQuery);
        $logStmt->bind_param("s", $fileName);
        $logStmt->execute();
        $logStmt->close();

        $conn->commit();
        $stmt->close();
        $conn->close();
        respond("success");
    } catch (Throwable $e) {
        error_log("upload.php import failed: " . $e->getMessage());
        $conn->rollback();
        $stmt->close();
        $conn->close();
        respond("Error importing data.");
    }
} else {
    respond("Error uploading file.");
}