<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/Film.php';
include_once '../models/User.php';
include_once '../models/Score.php';
include_once '../models/JudgeAssignment.php';

Auth::checkAuth();
if (!Auth::isAdmin()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$film = new Film($db);
$user = new User($db);
$score = new Score($db);
$assignment = new JudgeAssignment($db);

// Get statistics
$films_count = $film->read()->rowCount();
$judges_count = $user->read()->rowCount();
$films_with_scores = $film->getFilmsWithScores();
$assignment_stats = $assignment->getAssignmentStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Film Festival</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>
            
            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="text-muted">
                        <small>Automatic film assignment enabled</small>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-3 mb-4">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $films_count; ?></h4>
                                        <p>Total Films</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-film fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $judges_count; ?></h4>
                                        <p>Active Judges</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-user-tie fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo $assignment_stats['total_assignments']; ?></h4>
                                        <p>Total Assignments</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-tasks fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4>
                                            <?php 
                                            $stmt = $db->query("SELECT COUNT(*) FROM scores");
                                            echo $stmt->fetchColumn();
                                            ?>
                                        </h4>
                                        <p>Scores Submitted</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-star fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Assignment Status -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-tasks"></i> Assignment Status
                            <?php if ($assignment->isFullyAssigned()): ?>
                                <span class="badge bg-success ms-2">Fully Assigned</span>
                            <?php else: ?>
                                <span class="badge bg-warning ms-2">Needs Attention</span>
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo $assignment_stats['total_assignments']; ?></h3>
                                        <small>Total Assignments</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo $assignment_stats['total_judges']; ?>/<?php echo $assignment_stats['possible_judges']; ?></h3>
                                        <small>Judges with Films</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo $assignment_stats['total_films']; ?>/<?php echo $assignment_stats['possible_films']; ?></h3>
                                        <small>Films Assigned</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo round(($assignment_stats['total_assignments'] / ($assignment_stats['possible_judges'] * $assignment_stats['possible_films'])) * 100, 1); ?>%</h3>
                                        <small>Coverage</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 text-center">
                            <small class="text-muted">All films are automatically assigned to all active judges</small>
                            <?php if (!$assignment->isFullyAssigned()): ?>
                                <br>
                                <a href="auto-assign-all.php" class="btn btn-sm btn-outline-primary mt-2">
                                    <i class="fas fa-magic"></i> Fix Assignments Automatically
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Films -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Recent Film Submissions</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Film Title</th>
                                        <th>Director(s)</th>
                                        <th>Average Score</th>
                                        <th>Grade</th>
                                        <th>Judges Scored</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $films_with_scores->fetch(PDO::FETCH_ASSOC)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                                        <td><?php echo htmlspecialchars($row['directors']); ?></td>
                                        <td>
                                            <?php echo $row['average_score'] ? number_format($row['average_score'], 1) : 'N/A'; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['average_score']): ?>
                                                <span class="badge bg-<?php 
                                                    echo $row['average_score'] >= 81 ? 'success' : 
                                                         ($row['average_score'] >= 71 ? 'info' : 
                                                         ($row['average_score'] >= 61 ? 'warning' : 
                                                         ($row['average_score'] >= 51 ? 'secondary' : 'danger'))); 
                                                ?>">
                                                    <?php echo Film::calculateGrade($row['average_score']); ?>
                                                </span>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $row['judges_scored'] . '/' . $row['total_judges']; ?></td>
                                        <td>
                                            <a href="film_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>