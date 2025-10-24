<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/JudgeAssignment.php';
include_once '../models/Score.php';

Auth::checkAuth();
if (!Auth::isJudge()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$assignment = new JudgeAssignment($db);
$score = new Score($db);

$judge_id = $_SESSION['user_id'];
$assigned_films = $assignment->getAssignedFilms($judge_id);
$scored_films = $score->getJudgeScores($judge_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Judge Dashboard - Film Festival</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="mobile-optimized">
    <!-- In the navbar section, add the profile link -->
<nav class="navbar navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-film"></i> Film Festival Judge
        </a>
        <div class="d-flex">
            <span class="navbar-text me-3 d-none d-sm-block">
                Welcome, <?php echo $_SESSION['user_name']; ?>
            </span>
            <a href="profile.php" class="btn btn-outline-light btn-sm me-2">
                <i class="fas fa-user-cog"></i> Profile
            </a>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</nav>

    <div class="container-fluid mt-4">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-primary">
                    <div class="card-body text-center">
                        <h3><?php echo $assigned_films->rowCount(); ?></h3>
                        <p>Films Assigned</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-success">
                    <div class="card-body text-center">
                        <h3><?php echo $scored_films->rowCount(); ?></h3>
                        <p>Films Scored</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-warning">
                    <div class="card-body text-center">
                        <h3><?php echo $assigned_films->rowCount() - $scored_films->rowCount(); ?></h3>
                        <p>Pending Films</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Assigned Films -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-list"></i> Films Assigned to You
                            <span class="badge bg-primary"><?php echo $assigned_films->rowCount(); ?> films</span>
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php while ($film = $assigned_films->fetch(PDO::FETCH_ASSOC)): 
                                // Check if this film has been scored
                                $is_scored = false;
                                $scored_films_temp = $score->getJudgeScores($judge_id);
                                while ($scored_film = $scored_films_temp->fetch(PDO::FETCH_ASSOC)) {
                                    if ($scored_film['film_id'] == $film['id']) {
                                        $is_scored = true;
                                        break;
                                    }
                                }
                            ?>
                            <div class="list-group-item">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($film['title']); ?></h6>
                                        <p class="mb-1 text-muted">
                                            <small>Director: <?php echo htmlspecialchars($film['directors']); ?></small>
                                        </p>
                                        <?php if ($film['duration']): ?>
                                        <p class="mb-1 text-muted">
                                            <small>Duration: <?php echo htmlspecialchars($film['duration']); ?></small>
                                        </p>
                                        <?php endif; ?>
                                        <div class="mt-2">
                                            <?php if ($is_scored): ?>
                                                <span class="badge bg-success"><i class="fas fa-check"></i> Scored</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning"><i class="fas fa-clock"></i> Pending</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <a href="<?php echo htmlspecialchars($film['watch_link']); ?>" 
                                           target="_blank" 
                                           class="btn btn-sm btn-outline-primary mb-1">
                                            <i class="fas fa-play"></i> Watch Film
                                        </a>
                                        <a href="score_film.php?film_id=<?php echo $film['id']; ?>" 
                                           class="btn btn-sm <?php echo $is_scored ? 'btn-warning' : 'btn-success'; ?> mb-1">
                                            <i class="fas fa-edit"></i> 
                                            <?php echo $is_scored ? 'Update Score' : 'Score Film'; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                            
                            <?php if ($assigned_films->rowCount() == 0): ?>
                            <div class="list-group-item text-center text-muted">
                                <i class="fas fa-film fa-2x mb-2"></i><br>
                                No films assigned to you yet.
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scored Films -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-check-circle"></i> Films You've Scored
                            <span class="badge bg-success"><?php echo $scored_films->rowCount(); ?> films</span>
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php while ($score_row = $scored_films->fetch(PDO::FETCH_ASSOC)): ?>
                            <div class="list-group-item">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($score_row['title']); ?></h6>
                                        <p class="mb-1 text-muted">
                                            <small>Director: <?php echo htmlspecialchars($score_row['directors']); ?></small>
                                        </p>
                                        <p class="mb-1">
                                            <span class="badge bg-primary">Total Score: <?php echo $score_row['total_score']; ?>/100</span>
                                            <?php if ($score_row['is_edited']): ?>
                                                <span class="badge bg-warning">Edited</span>
                                            <?php endif; ?>
                                            <?php if (!empty($score_row['comments'])): ?>
                                                <span class="badge bg-info">Has Comments</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">No Comments</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6 text-end">
                                        <small class="text-muted d-block">
                                            <i class="fas fa-calendar"></i> 
                                            Submitted: <?php echo date('M j, Y g:i A', strtotime($score_row['submitted_at'])); ?>
                                        </small>
                                        <?php if ($score_row['last_edited_at']): ?>
                                        <small class="text-muted d-block">
                                            <i class="fas fa-edit"></i> 
                                            Last Edited: <?php echo date('M j, Y g:i A', strtotime($score_row['last_edited_at'])); ?>
                                        </small>
                                        <?php endif; ?>
                                        <div class="mt-2">
                                            <a href="score_film.php?film_id=<?php echo $score_row['film_id']; ?>" 
                                               class="btn btn-sm btn-outline-warning">
                                                <i class="fas fa-edit"></i> Edit Score
                                            </a>
                                            <a href="<?php echo htmlspecialchars($score_row['watch_link']); ?>" 
                                               target="_blank" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-play"></i> Watch Again
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                            
                            <?php if ($scored_films->rowCount() == 0): ?>
                            <div class="list-group-item text-center text-muted">
                                <i class="fas fa-clipboard-list fa-2x mb-2"></i><br>
                                You haven't scored any films yet.
                                <div class="mt-2">
                                    <a href="#assigned-films" class="btn btn-sm btn-primary">
                                        Start Scoring Films
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-bolt"></i> Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-4 mb-3">
                                <a href="#assigned-films" class="btn btn-outline-primary btn-lg w-100 py-3">
                                    <i class="fas fa-play-circle fa-2x mb-2"></i><br>
                                    Watch Films
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="#assigned-films" class="btn btn-outline-success btn-lg w-100 py-3">
                                    <i class="fas fa-edit fa-2x mb-2"></i><br>
                                    Score Films
                                </a>
                            </div>
                            <div class="col-md-4 mb-3">
                                <a href="#scored-films" class="btn btn-outline-info btn-lg w-100 py-3">
                                    <i class="fas fa-chart-bar fa-2x mb-2"></i><br>
                                    View Scores
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Smooth scroll to sections
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('a[href^="#"]');
            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href').substring(1);
                    const targetElement = document.getElementById(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({ behavior: 'smooth' });
                    }
                });
            });
        });
    </script>
</body>
</html>