<?php
require_once '../database/db_connect.php';

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

$sql = "SELECT id, first_name, second_name, last_name, reg_no, school, department, course, year, is_printed FROM student";
$result = $conn->query($sql);
if ($result === false) {
    error_log("Query failed: " . $conn->error);
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">Error fetching students: ' . htmlspecialchars($conn->error) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    $conn->close();
    exit();
}
$students = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();

// Course durations array
$courseDurations = [
    'Bachelor of Architecture' => 5,
    'Bachelor of Science in Interior Design' => 4,
    'Bachelor of Science in Landscape Architecture' => 4,
    'Bachelor of Science in Geomatics' => 4,
    'Bachelor of Science in Environmental Engineering' => 4,
    'Bachelor of Science in Environmental Science and Management' => 4,
    'Bachelor of Science in Housing and Infrastructure Planning' => 4,
    'Bachelor of Science in Land Management and Valuation' => 4,
    'Bachelor of Science in Municipal and Industrial Services Engineering' => 4,
    'Bachelor of Science in Property and Facility Management' => 4,
    'Bachelor of Science in Regional Development Planning' => 4,
    'Bachelor of Science in Real Estate, Finance and Investment' => 4,
    'Bachelor of Science in Urban and Regional Planning' => 4,
    'Bachelor of Arts in Economics' => 3,
    'Bachelor of Science in Information Systems Management' => 3,
    'Bachelor of Science in Civil Engineering' => 4,
    'Bachelor of Science in Accounting and Finance' => 3,
    'Bachelor of Arts in Community Development Studies' => 3,
    'Bachelor of Science in Geographical Information Systems and Remote Sensing' => 3,
    'Bachelor of Science in Quantity Surveying and Construction Economics' => 4,
    'Bachelor of Science in Environmental Laboratory Science and Technology' => 4,
    'Bachelor of Science in Computer Systems and Networks' => 3
];

ob_start();
?>
<style>
    .table-container {
        margin-top: 20px;
    }
    .table {
        width: 100%;
        min-width: 1200px;
        font-size: 14px;
    }
    .table th, .table td {
        vertical-align: middle;
        padding: 10px;
        text-align: left;
    }
    .table th {
        font-weight: bold;
        font-size: 13px;
        white-space: nowrap;
    }
    .table td {
        font-size: 12px;
    }
    .table-responsive {
        overflow-x: auto;
    }
    .btn-sm {
        padding: 5px 10px;
        font-size: 12px;
    }
    h4 {
        color: #1565c0;
        margin-bottom: 15px;
        font-size: 1.3rem;
    }
    .alert {
        padding: 12px 15px;
        margin-bottom: 15px;
        border-radius: 4px;
        position: relative;
        max-width: 98%;
        margin-left: auto;
        margin-right: auto;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border-left: 5px solid #28a745;
    }
    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
        border-left: 5px solid #dc3545;
    }
    .alert-dismissible .btn-close {
        position: absolute;
        top: 10px;
        right: 10px;
    }
    .status-generated {
        color: #155724;
        background-color: #d4edda;
        padding: 3px 6px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 500;
        display: inline-block;
        min-width: 80px;
        text-align: center;
    }
    .status-not-generated {
        color: #856404;
        background-color: #fff3cd;
        padding: 3px 6px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 500;
        display: inline-block;
        min-width: 80px;
        text-align: center;
    }
    .status-active {
        color: #0c5460;
        background-color: #d1ecf1;
        padding: 3px 6px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 500;
        display: inline-block;
        min-width: 80px;
        text-align: center;
    }
    .status-completed {
        color: #2e7d32;
        background-color: #c8e6c9;
        padding: 3px 6px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 500;
        display: inline-block;
        min-width: 80px;
        text-align: center;
    }
</style>
<div id="message-container">
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo htmlspecialchars($_SESSION['type']); ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['message'], $_SESSION['type']); ?>
    <?php endif; ?>
</div>
<div class="table-container" data-page="manage_students.php">
    <h4>Manage Students</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-primary">
                <tr>
                    <th>S/No</th>
                    <th>Full Name</th>
                    <th>Reg No</th>
                    <th>School</th>
                    <th>Department</th>
                    <th>Programme</th>
                    <th>Year</th>
                    <th>Identity Status</th>
                    <th>Academic Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr><td colspan="10" class="text-center">No students found.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $index => $student): ?>
                        <?php
                        // Determine Identity Status
                        $identity_status = $student['is_printed'] ? 'Generated' : 'Not Generated';
                        $identity_class = $student['is_printed'] ? 'status-generated' : 'status-not-generated';

                        // Determine Academic Status
                        $course = $student['course'];
                        $current_year = (int)$student['year'];
                        $max_years = isset($courseDurations[$course]) ? $courseDurations[$course] : 4; // Default to 4 if course not found
                        $academic_status = ($current_year >= $max_years) ? 'Completed' : 'Active';
                        $academic_class = ($current_year >= $max_years) ? 'status-completed' : 'status-active';
                        ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars(trim($student['first_name'] . ' ' . ($student['second_name'] ? $student['second_name'] . ' ' : '') . $student['last_name'])); ?></td>
                            <td><?php echo htmlspecialchars($student['reg_no']); ?></td>
                            <td><?php echo htmlspecialchars($student['school']); ?></td>
                            <td><?php echo htmlspecialchars($student['department']); ?></td>
                            <td><?php echo htmlspecialchars($student['course']); ?></td>
                            <td><?php echo htmlspecialchars($student['year']); ?></td>
                            <td><span class="<?php echo $identity_class; ?>"><?php echo $identity_status; ?></span></td>
                            <td><span class="<?php echo $academic_class; ?>"><?php echo $academic_status; ?></span></td>
                            <td>
                                <a href="delete_user.php?id=<?php echo $student['id']; ?>&type=student" class="btn btn-danger btn-sm delete-user">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
echo $content;
?>