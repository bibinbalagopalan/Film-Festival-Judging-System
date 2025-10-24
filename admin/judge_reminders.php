<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/Film.php';
include_once '../models/User.php';

Auth::checkAuth();
if (!Auth::isAdmin()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$film = new Film($db);
$user = new User($db);

$film_id = $_GET['film_id'] ?? 0;
$message = '';

// Get film details
if ($film_id) {
    $film->id = $film_id;
    $stmt = $film->read();
    $film_details = null;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['id'] == $film_id) {
            $film_details = $row;
            break;
        }
    }
}

// Get pending judges for this film
$pending_judges = [];
if ($film_id) {
    $stmt = $db->prepare("
        SELECT u.id, u.name, u.email, u.phone
        FROM judge_assignments ja
        JOIN users u ON ja.judge_id = u.id
        LEFT JOIN scores s ON ja.film_id = s.film_id AND ja.judge_id = s.judge_id
        WHERE ja.film_id = ? AND s.id IS NULL AND u.is_active = 1
    ");
    $stmt->execute([$film_id]);
    $pending_judges = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle reminder sending (simulated - in real app, this would send emails)
if (isset($_POST['send_reminders'])) {
    $selected_judges = $_POST['judge_ids'] ?? [];
    $reminder_type = $_POST['reminder_type'];
    
    if (empty($selected_judges)) {
        $message = "<div class='alert alert-warning'>Please select at least one judge to send reminders to.</div>";
    } else {
        $sent_count = 0;
        foreach ($selected_judges as $judge_id) {
            // Find judge details
            $judge = array_filter($pending_judges, function($j) use ($judge_id) {
                return $j['id'] == $judge_id;
            });
            $judge = reset($judge);
            
            if ($judge) {
                // Simulate sending reminder (in real app, integrate with email system)
                $log_message = "Reminder sent to {$judge['name']} ({$judge['email']}) for film: {$film_details['title']}";
                
                // Log the reminder (you could create a reminders table)
                $log_stmt = $db->prepare("
                    INSERT INTO reminder_logs (film_id, judge_id, reminder_type, sent_at) 
                    VALUES (?, ?, ?, NOW())
                ");
                $log_stmt->execute([$film_id, $judge_id, $reminder_type]);
                
                $sent_count++;
            }
        }
        
        $message = "<div class='alert alert-success'>Successfully sent reminders to $sent_count judges.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Judge Reminders - Film Festival</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Send Judge Reminders</h1>
                    <a href="film_coverage.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left"></i> Back to Coverage Report
                    </a>
                </div>

                <?php echo $message; ?>

                <?php if (!$film_details): ?>
                    <div class="alert alert-danger">
                        Film not found. Please select a valid film from the coverage report.
                    </div>
                <?php else: ?>
                    <!-- Film Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Film Information</h5>
                        </div>
                        <div class="card-body">
                            <h4><?php echo htmlspecialchars($film_details['title']); ?></h4>
                            <p class="text-muted">Directed by: <?php echo htmlspecialchars($film_details['directors']); ?></p>
                            <p><strong>Pending Assessments:</strong> <?php echo count($pending_judges); ?> judges</p>
                            <p><strong>Watch Link:</strong> 
                                <a href="<?php echo htmlspecialchars($film_details['watch_link']); ?>" target="_blank">
                                    <?php echo htmlspecialchars($film_details['watch_link']); ?>
                                </a>
                            </p>
                        </div>
                    </div>

                    <!-- Reminder Form -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Send Reminders to Pending Judges</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($pending_judges)): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> 
                                    All assigned judges have already scored this film!
                                </div>
                            <?php else: ?>
                                <form method="post">
                                    <div class="mb-3">
                                        <label class="form-label"><strong>Select Judges to Remind:</strong></label>
                                        <div class="border p-3 bg-light" style="max-height: 300px; overflow-y: auto;">
                                            <?php foreach ($pending_judges as $judge): ?>
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="checkbox" 
                                                           name="judge_ids[]" value="<?php echo $judge['id']; ?>" 
                                                           id="judge_<?php echo $judge['id']; ?>" checked>
                                                    <label class="form-check-label" for="judge_<?php echo $judge['id']; ?>">
                                                        <strong><?php echo htmlspecialchars($judge['name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            Email: <?php echo htmlspecialchars($judge['email']); ?>
                                                            <?php if ($judge['phone']): ?>
                                                                | Phone: <?php echo htmlspecialchars($judge['phone']); ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="reminder_type" class="form-label"><strong>Reminder Type:</strong></label>
                                        <select class="form-control" id="reminder_type" name="reminder_type" required>
                                            <option value="friendly">Friendly Reminder</option>
                                            <option value="urgent">Urgent Reminder</option>
                                            <option value="final">Final Notice</option>
                                        </select>
                                        <div class="form-text">
                                            <strong>Friendly:</strong> Gentle reminder | 
                                            <strong>Urgent:</strong> Emphasize deadline | 
                                            <strong>Final:</strong> Last chance reminder
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label"><strong>Preview Message:</strong></label>
                                        <div class="border p-3 bg-light">
                                            <p id="messagePreview">
                                                Dear Judge,<br><br>
                                                This is a friendly reminder that we're still waiting for your assessment of 
                                                "<strong><?php echo htmlspecialchars($film_details['title']); ?></strong>".<br><br>
                                                Please log in to the judging system to complete your scoring at your earliest convenience.<br><br>
                                                Thank you for your participation!
                                            </p>
                                        </div>
                                    </div>

                                    <button type="submit" name="send_reminders" class="btn btn-warning btn-lg">
                                        <i class="fas fa-paper-plane"></i> Send Reminders
                                    </button>
                                    <a href="film_coverage.php" class="btn btn-secondary btn-lg">Cancel</a>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Reminder History -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Recent Reminders Sent</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $reminder_history = $db->prepare("
                                SELECT rl.*, u.name as judge_name 
                                FROM reminder_logs rl
                                JOIN users u ON rl.judge_id = u.id
                                WHERE rl.film_id = ?
                                ORDER BY rl.sent_at DESC
                                LIMIT 10
                            ");
                            $reminder_history->execute([$film_id]);
                            $history = $reminder_history->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            
                            <?php if (empty($history)): ?>
                                <p class="text-muted">No reminders sent yet for this film.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Judge</th>
                                                <th>Type</th>
                                                <th>Sent On</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($history as $reminder): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($reminder['judge_name']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $reminder['reminder_type'] == 'friendly' ? 'info' : 
                                                             ($reminder['reminder_type'] == 'urgent' ? 'warning' : 'danger'); 
                                                    ?>">
                                                        <?php echo ucfirst($reminder['reminder_type']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j, Y g:i A', strtotime($reminder['sent_at'])); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update message preview based on reminder type
        document.getElementById('reminder_type').addEventListener('change', function() {
            const type = this.value;
            const filmTitle = "<?php echo htmlspecialchars($film_details['title']); ?>";
            let message = '';
            
            switch(type) {
                case 'friendly':
                    message = `Dear Judge,<br><br>This is a friendly reminder that we're still waiting for your assessment of "<strong>${filmTitle}</strong>".<br><br>Please log in to the judging system to complete your scoring at your earliest convenience.<br><br>Thank you for your participation!`;
                    break;
                case 'urgent':
                    message = `Dear Judge,<br><br>This is an urgent reminder regarding your pending assessment of "<strong>${filmTitle}</strong>". The judging deadline is approaching.<br><br>Please complete your scoring as soon as possible to ensure the film receives a fair evaluation.<br><br>Your prompt attention is greatly appreciated.`;
                    break;
                case 'final':
                    message = `Dear Judge,<br><br>This is a final notice regarding your assessment of "<strong>${filmTitle}</strong>". The judging period is ending soon.<br><br>If we don't receive your scores within 24 hours, we may need to proceed without your evaluation.<br><br>Please complete your scoring immediately.`;
                    break;
            }
            
            document.getElementById('messagePreview').innerHTML = message;
        });
    </script>
</body>
</html>