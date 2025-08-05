<?php
session_start();

if (!isset($_SESSION['printing_unit_id'])) {
    header("Location: login.php");
    exit();
}

require_once('../database/db_connect.php');
require_once('../phpqrcode/qrlib.php'); // Include PHP QR Code library

// Modified query to include students with approved loss reports (ready for ID regeneration)
$sql = "SELECT s.first_name, s.second_name, s.last_name, s.reg_no, s.school, s.department, s.course, s.year, s.phone, s.profile_picture, s.signature, s.is_printed,
               lr.id AS loss_report_id, lr.status AS loss_report_status
        FROM student s
        LEFT JOIN loss_reports lr ON s.id = lr.student_id
        WHERE (
            -- Original condition: students with is_printed = 1 and no active loss reports
            (s.is_printed = 1 AND (lr.id IS NULL OR lr.id = (SELECT MAX(id) FROM loss_reports WHERE student_id = s.id) AND lr.status = 'rejected'))
            OR 
            -- New condition: students with approved loss reports (ready for ID regeneration)
            (s.hod_approval_status = 'approved' AND lr.id = (SELECT MAX(id) FROM loss_reports WHERE student_id = s.id) AND lr.status = 'approved')
        )
        ORDER BY s.school ASC, s.department ASC, s.course ASC, s.year ASC, s.last_name ASC, s.first_name ASC, s.second_name ASC";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Prepare failed: " . $conn->error);
}
$stmt->execute();
$result = $stmt->get_result();
if ($result === false) {
    die("Query failed: " . $conn->error);
}

// Fetch students with pending loss reports to display red cross (only pending, not approved)
$sql_loss = "SELECT s.first_name, s.second_name, s.last_name, s.reg_no, s.school, s.department, s.course, s.year, s.phone, s.profile_picture, s.signature, s.is_printed,
                    lr.id AS loss_report_id, lr.status AS loss_report_status
             FROM student s
             INNER JOIN loss_reports lr ON s.id = lr.student_id
             WHERE s.is_printed = 1
             AND lr.id = (SELECT MAX(id) FROM loss_reports WHERE student_id = s.id)
             AND lr.status = 'pending'
             ORDER BY s.school ASC, s.department ASC, s.course ASC, s.year ASC, s.last_name ASC, s.first_name ASC, s.second_name ASC";

$stmt_loss = $conn->prepare($sql_loss);
if ($stmt_loss === false) {
    die("Prepare failed for loss query: " . $conn->error);
}
$stmt_loss->execute();
$result_loss = $stmt_loss->get_result();
if ($result_loss === false) {
    die("Query failed for loss query: " . $conn->error);
}

// Organize students by school, department, course, and year
$organized_data = [];
while ($row = $result->fetch_assoc()) {
    $school = $row['school'];
    $department = $row['department'];
    $course = $row['course'];
    $year = $row['year'];

    if (!isset($organized_data[$school])) {
        $organized_data[$school] = [];
    }
    if (!isset($organized_data[$school][$department])) {
        $organized_data[$school][$department] = [];
    }
    if (!isset($organized_data[$school][$department][$course])) {
        $organized_data[$school][$department][$course] = [];
    }
    if (!isset($organized_data[$school][$department][$course][$year])) {
        $organized_data[$school][$department][$course][$year] = [];
    }

    // Generate QR code for this student
    $qr_code_dir = $_SERVER['DOCUMENT_ROOT'] . '/id_system/Student/QRCodes/';
    $qr_code_filename = 'qr_' . str_replace('/', '_', $row['reg_no']) . '.png';
    $qr_code_path = $qr_code_dir . $qr_code_filename;
    $qr_web_path = '/id_system/Student/QRCodes/' . $qr_code_filename;

    // Ensure the QRCodes directory exists
    if (!is_dir($qr_code_dir)) {
        mkdir($qr_code_dir, 0755, true);
    }

    // Generate QR code only if it doesn't already exist
    if (!file_exists($qr_code_path)) {
        $qr_data = "http://192.168.1.100/id_system/verify.php?reg_no=" . urlencode($row['reg_no']);
        QRcode::png($qr_data, $qr_code_path, QR_ECLEVEL_L, 3);
    }

    $organized_data[$school][$department][$course][$year][] = [
        'row' => $row,
        'has_loss' => false,
        'qr_code_path' => $qr_web_path
    ];
}

// Add students with pending loss reports (red cross)
while ($row = $result_loss->fetch_assoc()) {
    $school = $row['school'];
    $department = $row['department'];
    $course = $row['course'];
    $year = $row['year'];

    if (!isset($organized_data[$school])) {
        $organized_data[$school] = [];
    }
    if (!isset($organized_data[$school][$department])) {
        $organized_data[$school][$department] = [];
    }
    if (!isset($organized_data[$school][$department][$course])) {
        $organized_data[$school][$department][$course] = [];
    }
    if (!isset($organized_data[$school][$department][$course][$year])) {
        $organized_data[$school][$department][$course][$year] = [];
    }

    $organized_data[$school][$department][$course][$year][] = [
        'row' => $row,
        'has_loss' => true,
        'qr_code_path' => null
    ];
}

$current_date = new DateTime();
$issued_date = $current_date->format('d/F/Y');

$current_year = (int)$current_date->format('Y');
$current_month = (int)$current_date->format('m');

if ($current_month < 8) {
    $academic_start_year = $current_year - 1;
} else {
    $academic_start_year = $current_year;
}
$academic_end_year = $academic_start_year + 1;

$expiry_date = new DateTime("{$academic_end_year}-10-31");
$expiry_date_formatted = $expiry_date->format('d/F/Y');

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest';

ob_start();
?>

<style>
/* Prevent auto-scrolling by ensuring no elements are focused */
*:focus {
    outline: none !important;
}

.id-card-wrapper {
    padding: 30px;
    max-width: 1800px;
    margin: 0 auto;
}

.page-title {
    text-align: center;
    font-size: 28px;
    font-weight: 600;
    color: #1e40af;
    margin-bottom: 30px;
}

.schools-container {
    display: flex;
    flex-wrap: nowrap;
    gap: 40px;
    margin-bottom: 50px;
    overflow-x: auto;
    padding-bottom: 20px;
    justify-content: flex-start;
}

.school-section {
    flex: 0 0 700px;
    background: #f8f9fa;
    padding: 25px;
    border-radius: 12px;
    border-left: 8px solid #1e40af;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.group-header {
    padding: 15px;
    margin: 15px 0;
    border-left: 5px solid #42a5f5;
}

.school-header {
    font-size: 28px;
    font-weight: 600;
    color: #1e40af;
    margin-bottom: 25px;
    text-align: center;
}

.department-header {
    font-size: 24px;
    font-weight: 500;
    color: #1e40af;
    margin: 15px 0 10px 15px;
}

.course-header {
    font-size: 20px;
    font-weight: 500;
    color: #1e40af;
    margin: 10px 0 15px 30px;
}

.year-header {
    font-size: 18px;
    font-weight: 500;
    color: #1e40af;
    margin: 10px 0 15px 45px;
}

.id-card {
    width: 650px;
    height: 420px;
    background: #ffffff;
    border: 2px solid #ccc;
    border-radius: 12px;
    position: relative;
    margin: 20px auto;
    display: flex;
    flex-direction: row;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    page-break-inside: avoid;
    overflow: hidden;
}

.id-card-front, .id-card-back {
    width: 50%;
    height: 100%;
    position: relative;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
}

.id-card-front {
    border-right: 2px solid #ccc;
    padding: 0;
}

.id-card-back {
    background: #fff;
    color: #333;
    padding: 15px;
    font-size: 11px;
    line-height: 1.4;
}

.header {
    display: flex;
    align-items: center;
    background: linear-gradient(135deg, #e8f4f8 0%, #b8e0f0 100%);
    color: #1a5490;
    padding: 8px 12px;
    border-radius: 10px 10px 0 0;
    min-height: 65px;
    flex-shrink: 0;
    border-bottom: 3px solid #4a90c2;
    position: relative;
}

.header::after {
    content: '';
    position: absolute;
    bottom: -3px;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, transparent 0%, #4a90c2 20%, #2e6da4 50%, #4a90c2 80%, transparent 100%);
}

.header img {
    width: 60px;
    height: 60px;
    margin-right: 8px;
    object-fit: contain;
    border-radius: 50%;
    border: 2px solid #1a5490;
    background: white;
    padding: 2px;
}

.header h2 {
    font-size: 14px;
    font-weight: 800;
    margin: 0;
    flex-grow: 1;
    text-align: center;
    line-height: 1.3;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.header .university-name {
    font-size: 16px;
    font-weight: 900;
    color: #1a5490;
    margin-bottom: 2px;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
}

.header .id-title {
    font-size: 11px;
    font-weight: 600;
    color: #2e6da4;
    font-style: italic;
}

.content {
    display: flex;
    flex-direction: row;
    padding: 12px;
    flex-grow: 1;
    gap: 8px;
}

.content .details {
    flex: 1;
    font-size: 12px;
    color: #333;
    min-width: 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
}

.content .details p {
    margin: 4px 0;
    word-wrap: break-word;
    overflow-wrap: break-word;
    line-height: 1.3;
}

.content .details p strong {
    color: #1a3e72;
    font-weight: 600;
    width: 100px;
    font-size: 12px;
    display: inline-block;
}

.content .details p.name {
    font-size: 14px;
    font-weight: bold;
    color: #000;
    margin-bottom: 8px;
}

.signature-block {
    margin-top: 10px;
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    margin-bottom: 4px;
}

.signature-block .label {
    color: #1a3e72;
    font-weight: 700;
    font-size: 10px;
    font-style: italic;
    font-family: 'Verdana', sans-serif;
    margin-right: 8px;
    letter-spacing: 0.3px;
}

.signature-block .signature-line {
    font-size: 11px;
    color: #004d40;
    font-family: 'Courier New', Courier, monospace;
    font-style: italic;
    font-weight: 600;
    border-bottom: 1px dotted #003087;
    min-width: 100px;
    text-align: center;
    padding: 2px 4px;
    max-height: 30px;
    overflow: hidden;
}

.signature-block .signature-image {
    max-width: 100px;
    max-height: 30px;
    object-fit: contain;
    border-bottom: 1px dotted #003087;
    padding: 2px;
}

.content .photo-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
}

.content .photo {
    width: 120px;
    height: 150px;
    background: #f0f0f0;
    border: 2px solid #ccc;
    border-radius: 6px;
    flex-shrink: 0;
    overflow: hidden;
    margin-bottom: 10px;
}

.content .photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    border-radius: 4px;
    display: block;
}

.content .photo .no-image {
    font-size: 11px;
    color: #666;
    text-align: center;
    padding: 10px;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.qr-code {
    width: 80px;
    height: 80px;
    margin-top: 5px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.qr-code img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.qr-code .no-qr-code {
    font-size: 11px;
    color: #666;
    text-align: center;
    padding: 5px;
}

.footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 10px;
    color: #333;
    padding: 8px 10px;
    border-top: 2px solid #ccc;
    background: #f8f9fa;
    flex-shrink: 0;
    width: 100%;
    box-sizing: border-box;
    margin-top: auto;
}

.footer span {
    display: flex;
    align-items: center;
    gap: 3px;
    font-weight: 500;
}

.footer strong {
    color: #1e40af;
    font-weight: 600;
}

.id-card-back .title {
    color: #1e40af;
    font-weight: bold;
    text-align: center;
    margin-bottom: 10px;
    font-size: 14px;
    text-transform: uppercase;
}

.id-card-back p {
    margin: 6px 0;
    font-size: 11px;
    line-height: 1.4;
}

.no-ids-message {
    color: #333;
    text-align: center;
    font-size: 20px;
    padding: 30px;
}

.loss-card {
    width: 650px;
    height: 420px;
    background: #ffebee;
    border: 2px solid #e57373;
    border-radius: 12px;
    position: relative;
    margin: 20px auto;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    page-break-inside: avoid;
}

.loss-card .loss-cross {
    font-size: 200px;
    color: #d32f2f;
    font-weight: bold;
    line-height: 1;
    text-align: center;
}

@media print {
    .id-card-wrapper {
        padding: 15px;
    }

    .schools-container {
        display: block;
        overflow-x: visible;
    }

    .school-section {
        flex: none;
        width: 100%;
        margin-bottom: 40px;
    }

    .id-card, .loss-card {
        width: 650px;
        height: 420px;
        margin: 20px auto;
        page-break-inside: avoid;
    }

    .id-card-front, .id-card-back {
        width: 50%;
        height: 100%;
    }

    .group-header {
        page-break-before: auto;
        page-break-after: avoid;
    }

    .content {
        min-height: 0;
    }

    .content .details p strong {
        width: 100px;
    }

    .content .photo-container {
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .content .photo {
        width: 120px;
        height: 150px;
        margin-bottom: 10px;
    }

    .content .photo img {
        width: 100%;
        height: 100%;
    }

    .signature-block .signature-image {
        max-width: 100px;
        max-height: 30px;
    }

    .footer {
        padding: 8px 10px;
        background: #f8f9fa;
        width: 100%;
        box-sizing: border-box;
        margin-top: auto;
    }

    .loss-card .loss-cross {
        font-size: 200px;
        line-height: 420px;
    }

    .qr-code {
        width: 80px;
        height: 80px;
        margin-top: 5px;
    }

    .qr-code img {
        width: 100%;
        height: 100%;
    }
}
</style>

<div class="container id-card-wrapper">
    <h1 class="page-title">All Generated IDs for Ardhi University Students</h1>
    <?php if (empty($organized_data)) { ?>
        <p class="no-ids-message">No generated student IDs found.</p>
    <?php } else { ?>
        <div class="schools-container">
            <?php foreach ($organized_data as $school => $departments) { ?>
                <div class="school-section">
                    <div class="group-header">
                        <h3 class="school-header">School: <?php echo htmlspecialchars($school); ?></h3>
                    </div>
                    <?php foreach ($departments as $department => $courses) { ?>
                        <div class="group-header">
                            <h4 class="department-header">Department: <?php echo htmlspecialchars($department); ?></h4>
                        </div>
                        <?php foreach ($courses as $course => $years) { ?>
                            <div class="group-header">
                                <h5 class="course-header">Programme: <?php echo htmlspecialchars($course); ?></h5>
                            </div>
                            <?php foreach ($years as $year => $students) { ?>
                                <div class="group-header">
                                    <h6 class="year-header">Year: <?php echo htmlspecialchars($year) . ($year == 1 ? 'st' : ($year == 2 ? 'nd' : ($year == 3 ? 'rd' : 'th'))) . ' Year'; ?></h6>
                                </div>
                                <?php foreach ($students as $student_data) {
                                    $row = $student_data['row'];
                                    $has_loss = $student_data['has_loss'];
                                    $qr_code_path = $student_data['qr_code_path'];
                                ?>
                                    <?php if ($has_loss) { ?>
                                        <div class="loss-card">
                                            <span class="loss-cross">×</span>
                                        </div>
                                    <?php } else { ?>
                                        <div class="id-card">
                                            <div class="id-card-front">
                                                <div class="header">
                                                    <img src="../assets/images/aru.jpg" alt="Ardhi Logo" />
                                                    <h2>
                                                        <div class="university-name">ARDHI UNIVERSITY</div>
                                                        <div class="id-title">Official Student Identification</div>
                                                    </h2>
                                                </div>
                                                <div class="content">
                                                    <div class="details">
                                                        <div>
                                                            <p class="name"><strong>Name:</strong> <?php echo htmlspecialchars(strtoupper($row['last_name']) . ', ' . ucfirst(strtolower($row['first_name'])) . ' ' . substr(ucfirst(strtolower($row['second_name'] ?? '')), 0, 1) . '.'); ?></p>
                                                            <p><strong>School:</strong> <?php echo htmlspecialchars($row['school']); ?></p>
                                                            <p><strong>Programme:</strong> <?php echo htmlspecialchars($row['course']); ?></p>
                                                            <p><strong>Reg No:</strong> <?php echo htmlspecialchars($row['reg_no']); ?></p>
                                                            <p><strong>Issued Date:</strong> <?php echo htmlspecialchars($issued_date); ?></p>
                                                            <p><strong>Expiry Date:</strong> <?php echo htmlspecialchars($expiry_date_formatted); ?></p>
                                                            <p><strong>Student Mobile:</strong> <?php echo htmlspecialchars($row['phone'] ?? ''); ?></p>
                                                        </div>
                                                        <div class="signature-block">
                                                            <span class="label">Student's Signature:</span>
                                                            <?php
                                                            $signature = $row['signature'] ?? '';
                                                            $is_signature_image = !empty($signature) && preg_match('/\.(png|jpg|jpeg)$/i', $signature);
                                                            if ($is_signature_image) {
                                                                $signature_path = !preg_match('#^Uploads/#i', $signature) ? 'Uploads/' . basename($signature) : $signature;
                                                                $full_signature_path = $_SERVER['DOCUMENT_ROOT'] . '/id_system/Student/' . $signature_path;
                                                                $web_signature_path = '/id_system/Student/' . $signature_path;
                                                                if (file_exists($full_signature_path) && is_readable($full_signature_path)) {
                                                                    echo '<img src="' . htmlspecialchars($web_signature_path) . '" alt="Signature" class="signature-image" />';
                                                                } else {
                                                                    echo '<span class="signature-line">N/A</span>';
                                                                    error_log("Signature image not found or unreadable: $full_signature_path (Student Reg No: {$row['reg_no']})");
                                                                }
                                                            } else {
                                                                echo '<span class="signature-line">' . htmlspecialchars($signature ?: 'N/A') . '</span>';
                                                            }
                                                            ?>
                                                        </div>
                                                    </div>
                                                    <div class="photo-container">
                                                        <div class="photo">
                                                            <?php
                                                            $profile_picture = $row['profile_picture'] ?? '';
                                                            if ($profile_picture && !preg_match('#^Uploads/#i', $profile_picture)) {
                                                                $profile_picture = 'Uploads/' . basename($profile_picture);
                                                            }
                                                            $full_server_path = $_SERVER['DOCUMENT_ROOT'] . '/id_system/Student/' . $profile_picture;
                                                            $web_image_path = '/id_system/Student/' . $profile_picture;

                                                            if ($profile_picture && file_exists($full_server_path) && is_readable($full_server_path) && preg_match('/\.(png|jpg|jpeg)$/i', $profile_picture)) {
                                                                echo '<img src="' . htmlspecialchars($web_image_path) . '" alt="Profile Picture" />';
                                                            } else {
                                                                echo '<span class="no-image">No Image</span>';
                                                                if ($profile_picture) {
                                                                    error_log("Profile image not found or unreadable: $full_server_path (Student Reg No: {$row['reg_no']})");
                                                                }
                                                            }
                                                            ?>
                                                        </div>
                                                        <div class="qr-code">
                                                            <?php if ($qr_code_path && file_exists($_SERVER['DOCUMENT_ROOT'] . $qr_code_path)) { ?>
                                                                <img src="<?php echo htmlspecialchars($qr_code_path); ?>" alt="QR Code" />
                                                            <?php } else { ?>
                                                                <span class="no-qr-code">No QR Code</span>
                                                                <?php error_log("QR code not found: $qr_code_path (Student Reg No: {$row['reg_no']})"); ?>
                                                            <?php } ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="id-card-back">
                                                <p class="title">ARDHI UNIVERSITY</p>
                                                <p>This Identity Card (ID) is a property of</p>
                                                <p>Ardhi University.</p>
                                                <p>If lost and found contact</p>
                                                <p>Deputy Vice Chancellor Academic Affairs</p>
                                                <p>P.O.Box 35176, Dar es Salaam, Tanzania</p>
                                                <p>Direct Line: +255 738 357 330</p>
                                                <p>Email: aru@aru.ac.tz</p>
                                                <p>Website: www.aru.ac.tz</p>
                                                <p>Or take it to the nearest Police Station</p>
                                                <p>For: Vice Chancellor</p>
                                                <p>ARDHI UNIVERSITY</p>
                                                <p>P.O.Box 35176</p>
                                                <p>DAR ES SALAAM</p>
                                            </div>
                                        </div>
                                    <?php } ?>
                                <?php } ?>
                            <?php } ?>
                        <?php } ?>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<?php
$stmt->close();
$stmt_loss->close();
$conn->close();
$content = ob_get_clean();

if ($isAjax) {
    echo $content;
} else {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>All Generated IDs for Ardhi University Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <?php echo $content; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php } ?>