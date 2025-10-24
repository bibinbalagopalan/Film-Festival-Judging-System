<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/User.php';
include_once '../models/Film.php';
include_once '../models/JudgeAssignment.php';

Auth::checkAuth();
if (!Auth::isAdmin()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$user = new User($db);
$film = new Film($db);
$assignment = new JudgeAssignment($db);

$message = '';

// Handle removal of assignment
if (isset($_GET['remove_assignment'])) {
    $assignment_id = $_GET['remove_assignment'];
    $stmt = $db->prepare("DELETE FROM judge_assignments WHERE id = ?");
    if ($stmt->execute([$assignment_id])) {
        $message = "<div class='alert alert-success'>Assignment removed successfully.</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error removing assignment.</div>";
    }
}

// Get current assignments
$assignments_stmt = $db->query("
    SELECT ja.*, u.name as judge_name, f.title as film_title 
    FROM judge_assignments ja
    JOIN users u ON ja.judge_id = u.id
    JOIN films f ON ja.film_id = f.id
    ORDER BY u.name, f.title
");
$current_assignments = $assignments_stmt->fetchAll(PDO::FETCH_ASSOC);

$stats = $assignment->getAssignmentStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Film Assignments - Film Festival</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Film Assignments</h1>
                    <div class="text-muted">
                        <small>Automatic assignment enabled</small>
                    </div>
                </div>

                <?php echo $message; ?>

                <!-- Assignment Status -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-info-circle"></i> Assignment Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <h6><i class="fas fa-robot"></i> Automatic Assignment System</h6>
                            <p class="mb-2">The system automatically handles film assignments:</p>
                            <ul class="mb-0">
                                <li>✅ <strong>New films</strong> are automatically assigned to all judges</li>
                                <li>✅ <strong>New judges</strong> automatically receive all films</li>
                                <li>✅ <strong>CSV imports</strong> automatically assign imported films to all judges</li>
                            </ul>
                        </div>
                        
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo $stats['total_assignments']; ?></h3>
                                        <small>Total Assignments</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo $stats['total_judges']; ?>/<?php echo $stats['possible_judges']; ?></h3>
                                        <small>Judges Covered</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo $stats['total_films']; ?>/<?php echo $stats['possible_films']; ?></h3>
                                        <small>Films Covered</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo round(($stats['total_assignments'] / ($stats['possible_judges'] * $stats['possible_films'])) * 100, 1); ?>%</h3>
                                        <small>Coverage</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!$assignment->isFullyAssigned()): ?>
                        <div class="mt-3 text-center">
                            <a href="auto-assign-all.php" class="btn btn-primary">
                                <i class="fas fa-magic"></i> Fix All Assignments Automatically
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Current Assignments -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Current Assignments</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($current_assignments)): ?>
                            <div class="alert alert-info">No film assignments yet.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Judge</th>
                                            <th>Film</th>
                                            <th>Assigned On</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($current_assignments as $assign): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($assign['judge_name']); ?></td>
                                            <td><?php echo htmlspecialchars($assign['film_title']); ?></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($assign['assigned_at'])); ?></td>
                                            <td>
                                                <a href="assignments.php?remove_assignment=<?php echo $assign['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger" 
                                                   onclick="return confirm('Remove this assignment?')">
                                                    <i class="fas fa-unlink"></i> Remove
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>