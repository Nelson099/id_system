<?php
require_once '../database/db_connect.php';

$student_count = $bursar_count = $hod_count = $printing_count = 0;

$sql = "SELECT COUNT(*) as count FROM student";
$result = $conn->query($sql);
if ($result) {
    $student_count = $result->fetch_assoc()['count'];
}

$sql = "SELECT COUNT(*) as count FROM bursar";
$result = $conn->query($sql);
if ($result) {
    $bursar_count = $result->fetch_assoc()['count'];
}

$sql = "SELECT COUNT(*) as count FROM hod";
$result = $conn->query($sql);
if ($result) {
    $hod_count = $result->fetch_assoc()['count'];
}

$sql = "SELECT COUNT(*) as count FROM printing_unit";
$result = $conn->query($sql);
if ($result) {
    $printing_count = $result->fetch_assoc()['count'];
}

$conn->close();
?>

<div class="card-container">
    <div class="card card-success">
        <div class="card-header">Total Students</div>
        <div class="card-value"><?php echo $student_count; ?></div>
    </div>
    <div class="card card-info">
        <div class="card-header">Total Bursars</div>
        <div class="card-value"><?php echo $bursar_count; ?></div>
    </div>
    <div class="card card-warning">
        <div class="card-header">Total HODs</div>
        <div class="card-value"><?php echo $hod_count; ?></div>
    </div>
    <div class="card card-danger">
        <div class="card-header">Total Printing Unit Staff</div>
        <div class="card-value"><?php echo $printing_count; ?></div>
    </div>
</div>