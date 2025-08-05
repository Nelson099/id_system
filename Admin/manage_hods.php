<?php
require_once '../database/db_connect.php';

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

$sql = "SELECT id, first_name, last_name, email, school, department FROM hod";
$result = $conn->query($sql);
if ($result === false) {
    error_log("Query failed: " . $conn->error);
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">Error fetching HODs: ' . htmlspecialchars($conn->error) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    $conn->close();
    exit();
}
$hods = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();

$departments = [
    'Building Economics', 'Architecture', 'Interior Design',
    'Geospatial Sciences and Technology', 'Computer Systems and Mathematics',
    'Business Studies', 'Land Management and Valuation',
    'Civil and Environmental Engineering', 'Environmental Science and Management',
    'Urban and Regional Planning', 'Economics and Social Studies'
];

ob_start();
?>
<style>
    .table-container {
        margin-top: 20px;
    }
    .table {
        width: 100%;
        min-width: 900px;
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
<div class="table-container" data-page="manage_hods.php">
    <h4>Manage HODs</h4>
    <div class="d-flex justify-content-end mb-3">
        <a href="add_user.php?type=hod" class="btn btn-primary">Add New HOD</a>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-primary">
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>School</th>
                    <th>Department</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($hods)): ?>
                    <tr><td colspan="5" class="text-center">No HODs found.</td></tr>
                <?php else: ?>
                    <?php foreach ($hods as $hod): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($hod['first_name'] . ' ' . $hod['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($hod['email']); ?></td>
                            <td><?php echo htmlspecialchars($hod['school'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($hod['department']); ?></td>
                            <td>
                                <a href="edit_user.php?id=<?php echo $hod['id']; ?>&type=hod" class="btn btn-secondary btn-sm">Edit</a>
                                <a href="delete_user.php?id=<?php echo $hod['id']; ?>&type=hod" class="btn btn-danger btn-sm delete-user">Delete</a>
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