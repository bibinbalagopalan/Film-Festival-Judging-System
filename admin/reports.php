<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/Film.php';
include_once '../models/Score.php';

Auth::checkAuth();
if (!Auth::isAdmin()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$film = new Film($db);
$score = new Score($db);

// Get films with scores for ranking
$films_with_scores = $film->getFilmsWithScores();

// Get judge activity
$judge_activity_stmt = $db->query("
    SELECT u.name as judge_name, 
           COUNT(s.id) as films_scored,
           AVG(s.total_score) as average_score,
           MAX(s.submitted_at) as last_activity
    FROM users u
    LEFT JOIN scores s ON u.id = s.judge_id
    WHERE u.role = 'judge' AND u.is_active = 1
    GROUP BY u.id
    ORDER BY films_scored DESC
");
$judge_activity = $judge_activity_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Film Festival</title>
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
                    <h1 class="h2">Reports & Analytics</h1>
                </div>

                <!-- Film Rankings -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-trophy"></i> Film Rankings
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Film Title</th>
                                        <th>Director(s)</th>
                                        <th>Average Score</th>
                                        <th>Grade</th>
                                        <th>Judges Scored</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $rank = 1;
                                    while ($film_row = $films_with_scores->fetch(PDO::FETCH_ASSOC)): 
                                        $average_score = $film_row['average_score'] ? floatval($film_row['average_score']) : 0;
                                        $grade = $average_score ? Film::calculateGrade($average_score) : 'N/A';
                                    ?>
                                    <tr>
                                        <td>
                                            <?php if ($average_score > 0): ?>
                                                <strong>#<?php echo $rank++; ?></strong>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($film_row['title']); ?></td>
                                        <td><?php echo htmlspecialchars($film_row['directors']); ?></td>
                                        <td>
                                            <?php if ($average_score > 0): ?>
                                                <strong><?php echo number_format($average_score, 1); ?></strong>/100
                                            <?php else: ?>
                                                <span class="text-muted">Not scored</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($average_score > 0): ?>
                                                <span class="badge bg-<?php 
                                                    echo $average_score >= 81 ? 'success' : 
                                                         ($average_score >= 71 ? 'info' : 
                                                         ($average_score >= 61 ? 'warning' : 
                                                         ($average_score >= 51 ? 'secondary' : 'danger'))); 
                                                ?>">
                                                    <?php echo $grade; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-dark">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo $film_row['judges_scored'] . '/' . $film_row['total_judges']; ?>
                                        </td>
                                        <td>
                                            <a href="film_details.php?id=<?php echo $film_row['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-chart-bar"></i> Details
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Judge Activity -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user-tie"></i> Judge Activity Report
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Judge Name</th>
                                        <th>Films Scored</th>
                                        <th>Average Score Given</th>
                                        <th>Last Activity</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($judge_activity as $judge): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($judge['judge_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $judge['films_scored'] > 0 ? 'primary' : 'secondary'; ?>">
                                                <?php echo $judge['films_scored']; ?> films
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($judge['films_scored'] > 0): ?>
                                                <?php echo number_format($judge['average_score'], 1); ?>/100
                                            <?php else: ?>
                                                <span class="text-muted">No scores</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($judge['last_activity']): ?>
                                                <?php echo date('M j, Y g:i A', strtotime($judge['last_activity'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">No activity</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($judge['films_scored'] > 0): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-3 mb-4">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4>
                                            <?php 
                                            $stmt = $db->query("SELECT COUNT(*) FROM films");
                                            echo $stmt->fetchColumn();
                                            ?>
                                        </h4>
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
                                        <h4>
                                            <?php 
                                            $stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'judge' AND is_active = 1");
                                            echo $stmt->fetchColumn();
                                            ?>
                                        </h4>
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
                                        <h4>
                                            <?php 
                                            $stmt = $db->query("SELECT COUNT(*) FROM scores");
                                            echo $stmt->fetchColumn();
                                            ?>
                                        </h4>
                                        <p>Total Scores</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-star fa-2x"></i>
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
                                            $stmt = $db->query("SELECT COUNT(*) FROM judge_assignments");
                                            echo $stmt->fetchColumn();
                                            ?>
                                        </h4>
                                        <p>Assignments</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-tasks fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>