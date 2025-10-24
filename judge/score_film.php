<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/Film.php';
include_once '../models/Score.php';

Auth::checkAuth();
if (!Auth::isJudge()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$film = new Film($db);
$score = new Score($db);

$film_id = $_GET['film_id'] ?? 0;
$judge_id = $_SESSION['user_id'];

// Get film details
$film->id = $film_id;
$stmt = $film->read();
$current_film = null;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if ($row['id'] == $film_id) {
        $current_film = $row;
        break;
    }
}

if (!$current_film) {
    header("Location: dashboard.php");
    exit();
}

// Check if score exists
$score->judge_id = $judge_id;
$score->film_id = $film_id;
$existing_score = null;

$stmt = $score->getJudgeScores($judge_id);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if ($row['film_id'] == $film_id) {
        $existing_score = $row;
        break;
    }
}

$message = '';

// Handle score submission
if ($_POST) {
    $score->presentation_style = $_POST['presentation_style'];
    $score->social_relevance = $_POST['social_relevance'];
    $score->aesthetic_pleasure = $_POST['aesthetic_pleasure'];
    $score->technical_quality = $_POST['technical_quality'];
    $score->general_considerations = $_POST['general_considerations'];
    $score->comments = $_POST['comments'] ?? ''; // Make comments optional
    
    // No longer validate comment length - comments are optional
    if ($existing_score) {
        // Update existing score
        if ($score->update()) {
            $message = "<div class='alert alert-success'>Score updated successfully!</div>";
            $existing_score = $score->getJudgeScores($judge_id)->fetch(PDO::FETCH_ASSOC);
        } else {
            $message = "<div class='alert alert-danger'>Error updating score.</div>";
        }
    } else {
        // Create new score
        if ($score->submit()) {
            $message = "<div class='alert alert-success'>Score submitted successfully!</div>";
            $existing_score = $score->getJudgeScores($judge_id)->fetch(PDO::FETCH_ASSOC);
        } else {
            $message = "<div class='alert alert-danger'>Error submitting score.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Score Film - Film Festival</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="mobile-optimized">
    <nav class="navbar navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-arrow-left"></i> Back to Films
            </a>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <?php echo $message; ?>
        
        <!-- Film Details -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">Film Details</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h4><?php echo htmlspecialchars($current_film['title']); ?></h4>
                        <p class="text-muted">Directed by: <?php echo htmlspecialchars($current_film['directors']); ?></p>
                        <?php if ($current_film['duration']): ?>
                        <p class="text-muted">Duration: <?php echo htmlspecialchars($current_film['duration']); ?></p>
                        <?php endif; ?>
                        <?php if ($current_film['synopsis']): ?>
                        <p><?php echo htmlspecialchars($current_film['synopsis']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 text-end">
                        <a href="<?php echo htmlspecialchars($current_film['watch_link']); ?>" 
                           target="_blank" 
                           class="btn btn-primary btn-lg">
                            <i class="fas fa-play"></i> Watch Film
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scoring Form -->
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">Scoring Form</h5>
            </div>
            <div class="card-body">
                <form method="post" id="scoringForm">
                    <div class="row">
                        <!-- Presentation Style -->
                        <div class="col-md-6 mb-3">
                            <label for="presentation_style" class="form-label">
                                അവതരണ ശൈലി (0-30) *
                            </label>
                            <input type="number" 
                                   class="form-control" 
                                   id="presentation_style" 
                                   name="presentation_style" 
                                   min="0" max="30" 
                                   value="<?php echo $existing_score['presentation_style'] ?? ''; ?>" 
                                   required>
                            <div class="form-text">How well is the film presented?</div>
                        </div>

                        <!-- Social Relevance -->
                        <div class="col-md-6 mb-3">
                            <label for="social_relevance" class="form-label">
                                സാമൂഹിക പ്രസക്തി (0-20) *
                            </label>
                            <input type="number" 
                                   class="form-control" 
                                   id="social_relevance" 
                                   name="social_relevance" 
                                   min="0" max="20" 
                                   value="<?php echo $existing_score['social_relevance'] ?? ''; ?>" 
                                   required>
                            <div class="form-text">Social impact and relevance</div>
                        </div>

                        <!-- Aesthetic Pleasure -->
                        <div class="col-md-6 mb-3">
                            <label for="aesthetic_pleasure" class="form-label">
                                ദൃശ്യ ഭംഗി (0-30) *
                            </label>
                            <input type="number" 
                                   class="form-control" 
                                   id="aesthetic_pleasure" 
                                   name="aesthetic_pleasure" 
                                   min="0" max="30" 
                                   value="<?php echo $existing_score['aesthetic_pleasure'] ?? ''; ?>" 
                                   required>
                            <div class="form-text">Visual appeal and artistic quality</div>
                        </div>

                        <!-- Technical Quality -->
                        <div class="col-md-6 mb-3">
                            <label for="technical_quality" class="form-label">
                                സാങ്കേതിക മികവ് (0-10) *
                            </label>
                            <input type="number" 
                                   class="form-control" 
                                   id="technical_quality" 
                                   name="technical_quality" 
                                   min="0" max="10" 
                                   value="<?php echo $existing_score['technical_quality'] ?? ''; ?>" 
                                   required>
                            <div class="form-text">Technical execution and quality</div>
                        </div>

                        <!-- General Considerations -->
                        <div class="col-md-6 mb-3">
                            <label for="general_considerations" class="form-label">
                                പൊതു വിലയിരുത്തല്‍ (0-10) *
                            </label>
                            <input type="number" 
                                   class="form-control" 
                                   id="general_considerations" 
                                   name="general_considerations" 
                                   min="0" max="10" 
                                   value="<?php echo $existing_score['general_considerations'] ?? ''; ?>" 
                                   required>
                            <div class="form-text">Overall impression and impact</div>
                        </div>

                        <!-- Total Score Display -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Total Score</label>
                            <div class="form-control" id="totalScoreDisplay">
                                0 / 100
                            </div>
                            <div class="form-text">Automatically calculated</div>
                        </div>
                    </div>

                    <!-- Comments - Now Optional -->
                    <div class="mb-3">
                        <label for="comments" class="form-label">
                            Comments (Optional)
                        </label>
                        <textarea class="form-control" 
                                  id="comments" 
                                  name="comments" 
                                  rows="4" 
                                  placeholder="Optional feedback or notes about the film..."><?php echo $existing_score['comments'] ?? ''; ?></textarea>
                        <div class="form-text">
                            <span id="charCount">0</span> characters (optional)
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        <strong>Note:</strong> Comments are optional. You can submit scores without providing feedback.
                    </div>

                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-paper-plane"></i> 
                        <?php echo $existing_score ? 'Update Score' : 'Submit Score'; ?>
                    </button>
                    
                    <?php if (!$existing_score): ?>
                    <button type="button" class="btn btn-outline-secondary btn-lg" onclick="clearForm()">
                        <i class="fas fa-eraser"></i> Clear Form
                    </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <?php if ($existing_score): ?>
        <!-- Submission Info -->
        <div class="card mt-4">
            <div class="card-header bg-light">
                <h6 class="card-title mb-0">Submission Information</h6>
            </div>
            <div class="card-body">
                <p><strong>Submitted:</strong> <?php echo date('M j, Y g:i A', strtotime($existing_score['submitted_at'])); ?></p>
                <?php if ($existing_score['last_edited_at']): ?>
                <p><strong>Last Edited:</strong> <?php echo date('M j, Y g:i A', strtotime($existing_score['last_edited_at'])); ?></p>
                <?php endif; ?>
                <?php if (!empty($existing_score['comments'])): ?>
                <p><strong>Your Comments:</strong> <?php echo htmlspecialchars($existing_score['comments']); ?></p>
                <?php else: ?>
                <p><strong>Your Comments:</strong> <em class="text-muted">No comments provided</em></p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Calculate total score
        function calculateTotal() {
            const presentation = parseInt(document.getElementById('presentation_style').value) || 0;
            const social = parseInt(document.getElementById('social_relevance').value) || 0;
            const aesthetic = parseInt(document.getElementById('aesthetic_pleasure').value) || 0;
            const technical = parseInt(document.getElementById('technical_quality').value) || 0;
            const general = parseInt(document.getElementById('general_considerations').value) || 0;
            
            const total = presentation + social + aesthetic + technical + general;
            document.getElementById('totalScoreDisplay').textContent = total + ' / 100';
            
            // Update progress bar color based on score
            const progressBar = document.getElementById('totalScoreDisplay');
            progressBar.className = 'form-control ';
            if (total >= 81) progressBar.className += 'bg-success text-white';
            else if (total >= 71) progressBar.className += 'bg-info text-white';
            else if (total >= 61) progressBar.className += 'bg-warning';
            else if (total >= 51) progressBar.className += 'bg-secondary text-white';
            else if (total > 0) progressBar.className += 'bg-danger text-white';
        }

        // Update character count
        function updateCharCount() {
            const comments = document.getElementById('comments').value;
            document.getElementById('charCount').textContent = comments.length;
        }

        // Clear form function
        function clearForm() {
            if (confirm('Are you sure you want to clear all scores?')) {
                document.getElementById('presentation_style').value = '';
                document.getElementById('social_relevance').value = '';
                document.getElementById('aesthetic_pleasure').value = '';
                document.getElementById('technical_quality').value = '';
                document.getElementById('general_considerations').value = '';
                document.getElementById('comments').value = '';
                calculateTotal();
                updateCharCount();
            }
        }

        // Add event listeners
        document.querySelectorAll('input[type="number"]').forEach(input => {
            input.addEventListener('input', calculateTotal);
        });

        document.getElementById('comments').addEventListener('input', updateCharCount);

        // Initialize
        calculateTotal();
        updateCharCount();
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>