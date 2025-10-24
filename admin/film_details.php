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

$film_id = $_GET['id'] ?? 0;

// Get film details
$film->id = $film_id;
$stmt = $film->read();
$film_details = null;

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if ($row['id'] == $film_id) {
        $film_details = $row;
        break;
    }
}

if (!$film_details) {
    header("Location: films.php");
    exit();
}

// Get scores for this film
$scores = $score->getFilmScores($film_id);

// Calculate averages
$average_stmt = $db->prepare("
    SELECT 
        AVG(presentation_style) as avg_presentation,
        AVG(social_relevance) as avg_social,
        AVG(aesthetic_pleasure) as avg_aesthetic,
        AVG(technical_quality) as avg_technical,
        AVG(general_considerations) as avg_general,
        AVG(total_score) as avg_total,
        COUNT(*) as total_scores
    FROM scores 
    WHERE film_id = ?
");
$average_stmt->execute([$film_id]);
$averages = $average_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Film Details - Film Festival</title>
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
                    <h1 class="h2">Film Details</h1>
                    <a href="films.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left"></i> Back to Films
                    </a>
                </div>

                <!-- Film Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Film Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h4><?php echo htmlspecialchars($film_details['title']); ?></h4>
                                <p class="text-muted">Directed by: <?php echo htmlspecialchars($film_details['directors']); ?></p>
                                
                                <?php if ($film_details['duration']): ?>
                                <p><strong>Duration:</strong> <?php echo htmlspecialchars($film_details['duration']); ?></p>
                                <?php endif; ?>
                                
                                <?php if ($film_details['synopsis']): ?>
                                <p><strong>Synopsis:</strong> <?php echo htmlspecialchars($film_details['synopsis']); ?></p>
                                <?php endif; ?>
                                
                                <p><strong>Watch Link:</strong> 
                                    <a href="<?php echo htmlspecialchars($film_details['watch_link']); ?>" target="_blank">
                                        <?php echo htmlspecialchars($film_details['watch_link']); ?>
                                    </a>
                                </p>
                                
                                <p><strong>Added:</strong> <?php echo date('F j, Y g:i A', strtotime($film_details['created_at'])); ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="<?php echo htmlspecialchars($film_details['watch_link']); ?>" 
                                   target="_blank" 
                                   class="btn btn-primary btn-lg">
                                    <i class="fas fa-play"></i> Watch Film
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Score Averages -->
                <?php if ($averages['total_scores'] > 0): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Score Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-2">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo number_format($averages['avg_total'], 1); ?></h3>
                                        <small>Total Score</small>
                                        <div class="mt-2">
                                            <span class="badge bg-<?php 
                                                echo $averages['avg_total'] >= 81 ? 'success' : 
                                                     ($averages['avg_total'] >= 71 ? 'info' : 
                                                     ($averages['avg_total'] >= 61 ? 'warning' : 
                                                     ($averages['avg_total'] >= 51 ? 'secondary' : 'danger'))); 
                                            ?>">
                                                Grade: <?php echo Film::calculateGrade($averages['avg_total']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo number_format($averages['avg_presentation'], 1); ?></h3>
                                        <small>Presentation</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo number_format($averages['avg_social'], 1); ?></h3>
                                        <small>Social Relevance</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo number_format($averages['avg_aesthetic'], 1); ?></h3>
                                        <small>Aesthetic</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo number_format($averages['avg_technical'], 1); ?></h3>
                                        <small>Technical</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3><?php echo number_format($averages['avg_general'], 1); ?></h3>
                                        <small>General</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Individual Scores -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            Individual Judge Scores 
                            <?php if ($scores->rowCount() > 0): ?>
                                <span class="badge bg-primary"><?php echo $scores->rowCount(); ?> judges</span>
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($scores->rowCount() == 0): ?>
                            <div class="alert alert-info">No scores submitted for this film yet.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Judge</th>
                                            <th>Presentation</th>
                                            <th>Social</th>
                                            <th>Aesthetic</th>
                                            <th>Technical</th>
                                            <th>General</th>
                                            <th>Total</th>
                                            <th>Grade</th>
                                            <th>Submitted</th>
                                            <th>Comments</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($score_row = $scores->fetch(PDO::FETCH_ASSOC)): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($score_row['judge_name']); ?></td>
                                            <td><?php echo $score_row['presentation_style']; ?>/30</td>
                                            <td><?php echo $score_row['social_relevance']; ?>/20</td>
                                            <td><?php echo $score_row['aesthetic_pleasure']; ?>/30</td>
                                            <td><?php echo $score_row['technical_quality']; ?>/10</td>
                                            <td><?php echo $score_row['general_considerations']; ?>/10</td>
                                            <td><strong><?php echo $score_row['total_score']; ?>/100</strong></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $score_row['total_score'] >= 81 ? 'success' : 
                                                         ($score_row['total_score'] >= 71 ? 'info' : 
                                                         ($score_row['total_score'] >= 61 ? 'warning' : 
                                                         ($score_row['total_score'] >= 51 ? 'secondary' : 'danger'))); 
                                                ?>">
                                                    <?php echo Film::calculateGrade($score_row['total_score']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo date('M j, Y', strtotime($score_row['submitted_at'])); ?>
                                                <?php if ($score_row['is_edited']): ?>
                                                    <br><small class="text-warning">Edited</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($score_row['comments'])): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-info" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#commentsModal"
                                                            data-comments="<?php echo htmlspecialchars($score_row['comments']); ?>"
                                                            data-judge="<?php echo htmlspecialchars($score_row['judge_name']); ?>">
                                                        View Comments
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted small">No comments</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Comments Modal -->
    <div class="modal fade" id="commentsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="commentsModalTitle">Judge Comments</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="commentsText"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Comments modal functionality
        var commentsModal = document.getElementById('commentsModal');
        commentsModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var comments = button.getAttribute('data-comments');
            var judgeName = button.getAttribute('data-judge');
            
            document.getElementById('commentsModalTitle').textContent = 'Comments from ' + judgeName;
            document.getElementById('commentsText').textContent = comments;
        });
    </script>
</body>
</html>