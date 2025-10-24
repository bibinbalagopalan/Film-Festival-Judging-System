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

// Get all films and judges
$films = $film->read();
$judges_stmt = $user->read();
$judges = $judges_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get coverage statistics
$coverage_stats = $db->query("
    SELECT 
        f.id as film_id,
        f.title,
        COUNT(DISTINCT ja.judge_id) as assigned_judges,
        COUNT(DISTINCT s.judge_id) as scored_judges,
        (SELECT COUNT(*) FROM users WHERE role = 'judge' AND is_active = 1) as total_judges,
        ROUND((COUNT(DISTINCT s.judge_id) * 100.0 / COUNT(DISTINCT ja.judge_id)), 1) as completion_rate
    FROM films f
    LEFT JOIN judge_assignments ja ON f.id = ja.film_id
    LEFT JOIN scores s ON f.id = s.film_id AND ja.judge_id = s.judge_id
    GROUP BY f.id, f.title
    ORDER BY completion_rate ASC, f.title
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Film Coverage Report - Film Festival</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .coverage-table th {
            position: sticky;
            top: 0;
            background: white;
            z-index: 10;
        }
        .judge-cell {
            min-width: 120px;
        }
        .status-scored {
            background-color: #d4edda;
            color: #155724;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-not-assigned {
            background-color: #f8d7da;
            color: #721c24;
        }
        .progress {
            height: 20px;
        }
        .film-row:hover {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Film Coverage Report</h1>
                    <div class="btn-group">
                        <a href="export_coverage.php" class="btn btn-outline-success">
                            <i class="fas fa-download"></i> Export Report
                        </a>
                    </div>
                </div>

                <!-- Summary Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body text-center">
                                <h3><?php echo count($coverage_stats); ?></h3>
                                <p>Total Films</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-info">
                            <div class="card-body text-center">
                                <h3><?php echo count($judges); ?></h3>
                                <p>Total Judges</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <?php
                        $total_scored = array_sum(array_column($coverage_stats, 'scored_judges'));
                        $total_possible = array_sum(array_column($coverage_stats, 'assigned_judges'));
                        $overall_completion = $total_possible > 0 ? round(($total_scored / $total_possible) * 100, 1) : 0;
                        ?>
                        <div class="card text-white bg-success">
                            <div class="card-body text-center">
                                <h3><?php echo $overall_completion; ?>%</h3>
                                <p>Overall Completion</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <?php
                        $pending_films = array_filter($coverage_stats, function($film) {
                            return $film['completion_rate'] < 100;
                        });
                        ?>
                        <div class="card text-white bg-warning">
                            <div class="card-body text-center">
                                <h3><?php echo count($pending_films); ?></h3>
                                <p>Films Pending</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Film Coverage Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-table"></i> Film Assessment Coverage
                            <small class="text-muted">Track which judges have assessed each film</small>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover coverage-table">
                                <thead class="table-light">
                                    <tr>
                                        <th>Film Title</th>
                                        <th>Completion</th>
                                        <th>Progress</th>
                                        <?php foreach ($judges as $judge): ?>
                                        <th class="judge-cell text-center">
                                            <small><?php echo htmlspecialchars($judge['name']); ?></small>
                                        </th>
                                        <?php endforeach; ?>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($coverage_stats as $film_stats): 
                                        // Get detailed judge status for this film
                                        $judge_status = [];
                                        foreach ($judges as $judge) {
                                            $score_stmt = $db->prepare("
                                                SELECT s.id, s.total_score, s.submitted_at 
                                                FROM scores s 
                                                WHERE s.film_id = ? AND s.judge_id = ?
                                            ");
                                            $score_stmt->execute([$film_stats['film_id'], $judge['id']]);
                                            $score_data = $score_stmt->fetch(PDO::FETCH_ASSOC);
                                            
                                            $assignment_stmt = $db->prepare("
                                                SELECT id FROM judge_assignments 
                                                WHERE film_id = ? AND judge_id = ?
                                            ");
                                            $assignment_stmt->execute([$film_stats['film_id'], $judge['id']]);
                                            $is_assigned = $assignment_stmt->fetch(PDO::FETCH_ASSOC);
                                            
                                            $judge_status[$judge['id']] = [
                                                'scored' => !empty($score_data),
                                                'assigned' => !empty($is_assigned),
                                                'score' => $score_data ? $score_data['total_score'] : null,
                                                'submitted_at' => $score_data ? $score_data['submitted_at'] : null
                                            ];
                                        }
                                    ?>
                                    <tr class="film-row">
                                        <td>
                                            <strong><?php echo htmlspecialchars($film_stats['title']); ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-<?php 
                                                echo $film_stats['completion_rate'] == 100 ? 'success' : 
                                                     ($film_stats['completion_rate'] >= 50 ? 'warning' : 'danger'); 
                                            ?>">
                                                <?php echo $film_stats['scored_judges']; ?>/<?php echo $film_stats['assigned_judges']; ?>
                                                (<?php echo $film_stats['completion_rate']; ?>%)
                                            </span>
                                        </td>
                                        <td>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-striped 
                                                    <?php echo $film_stats['completion_rate'] == 100 ? 'bg-success' : 
                                                          ($film_stats['completion_rate'] >= 50 ? 'bg-warning' : 'bg-danger'); ?>" 
                                                    role="progressbar" 
                                                    style="width: <?php echo $film_stats['completion_rate']; ?>%"
                                                    aria-valuenow="<?php echo $film_stats['completion_rate']; ?>" 
                                                    aria-valuemin="0" 
                                                    aria-valuemax="100">
                                                    <?php echo $film_stats['completion_rate']; ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <?php foreach ($judges as $judge): 
                                            $status = $judge_status[$judge['id']];
                                        ?>
                                        <td class="text-center judge-cell">
                                            <?php if ($status['scored']): ?>
                                                <span class="badge status-scored" 
                                                      data-bs-toggle="tooltip" 
                                                      title="Scored: <?php echo $status['score']; ?>/100 on <?php echo date('M j', strtotime($status['submitted_at'])); ?>">
                                                    <i class="fas fa-check"></i> <?php echo $status['score']; ?>
                                                </span>
                                            <?php elseif ($status['assigned']): ?>
                                                <span class="badge status-pending" 
                                                      data-bs-toggle="tooltip" 
                                                      title="Assigned but not scored yet">
                                                    <i class="fas fa-clock"></i> Pending
                                                </span>
                                            <?php else: ?>
                                                <span class="badge status-not-assigned" 
                                                      data-bs-toggle="tooltip" 
                                                      title="Not assigned to this judge">
                                                    <i class="fas fa-times"></i> Not Assigned
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <?php endforeach; ?>
                                        <td class="text-center">
                                            <a href="film_details.php?id=<?php echo $film_stats['film_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary"
                                               data-bs-toggle="tooltip"
                                               title="View detailed scores">
                                                <i class="fas fa-chart-bar"></i>
                                            </a>
                                            <a href="judge_reminders.php?film_id=<?php echo $film_stats['film_id']; ?>" 
                                               class="btn btn-sm btn-outline-warning"
                                               data-bs-toggle="tooltip"
                                               title="Send reminders to pending judges">
                                                <i class="fas fa-bell"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Legend -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h6 class="card-title mb-0">Status Legend</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <span class="badge status-scored me-2"><i class="fas fa-check"></i> 85</span>
                                <small>Scored (number shows total score)</small>
                            </div>
                            <div class="col-md-4">
                                <span class="badge status-pending me-2"><i class="fas fa-clock"></i> Pending</span>
                                <small>Assigned but not scored yet</small>
                            </div>
                            <div class="col-md-4">
                                <span class="badge status-not-assigned me-2"><i class="fas fa-times"></i> Not Assigned</span>
                                <small>Judge not assigned to this film</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Priority Films (Low Completion) -->
                <div class="card mt-4">
                    <div class="card-header bg-warning">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-exclamation-triangle"></i> Priority Attention Needed
                            <small class="text-dark">Films with lowest completion rates</small>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $low_completion_films = array_filter($coverage_stats, function($film) {
                            return $film['completion_rate'] < 50;
                        });
                        
                        if (empty($low_completion_films)): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> Great! All films have at least 50% completion rate.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Film Title</th>
                                            <th>Completion Rate</th>
                                            <th>Scored/Assigned</th>
                                            <th>Pending Judges</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($low_completion_films as $film): 
                                            // Get pending judges for this film
                                            $pending_judges_stmt = $db->prepare("
                                                SELECT u.name 
                                                FROM judge_assignments ja
                                                JOIN users u ON ja.judge_id = u.id
                                                LEFT JOIN scores s ON ja.film_id = s.film_id AND ja.judge_id = s.judge_id
                                                WHERE ja.film_id = ? AND s.id IS NULL
                                            ");
                                            $pending_judges_stmt->execute([$film['film_id']]);
                                            $pending_judges = $pending_judges_stmt->fetchAll(PDO::FETCH_COLUMN);
                                        ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($film['title']); ?></strong></td>
                                            <td>
                                                <span class="badge bg-danger"><?php echo $film['completion_rate']; ?>%</span>
                                            </td>
                                            <td><?php echo $film['scored_judges']; ?>/<?php echo $film['assigned_judges']; ?></td>
                                            <td>
                                                <?php if (!empty($pending_judges)): ?>
                                                    <small><?php echo implode(', ', $pending_judges); ?></small>
                                                <?php else: ?>
                                                    <small class="text-muted">No pending judges</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="judge_reminders.php?film_id=<?php echo $film['film_id']; ?>" 
                                                   class="btn btn-sm btn-warning">
                                                    <i class="fas fa-bell"></i> Send Reminders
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
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Auto-refresh page every 2 minutes to get latest data
        setTimeout(function() {
            location.reload();
        }, 120000); // 2 minutes
    </script>
</body>
</html>