<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/JudgeAssignment.php';

Auth::checkAuth();
if (!Auth::isAdmin()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$assignment = new JudgeAssignment($db);

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Auto-Assign Films - Film Festival</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    <link href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css' rel='stylesheet'>
</head>
<body>
    <div class='container mt-4'>";

echo "<h3>Auto-Assigning All Films to All Judges</h3>";

// Get all judges
$judges_stmt = $db->query("SELECT id, name FROM users WHERE role = 'judge' AND is_active = 1");
$judges = $judges_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all films
$films_stmt = $db->query("SELECT id, title FROM films");
$films = $films_stmt->fetchAll(PDO::FETCH_ASSOC);

$total_assignments = 0;
$errors = 0;

echo "<div class='progress mb-3'>
        <div class='progress-bar progress-bar-striped progress-bar-animated' role='progressbar' style='width: 0%' id='progressBar'>0%</div>
      </div>";

echo "<div id='assignmentLog' style='max-height: 400px; overflow-y: auto;' class='border p-3 bg-light'>";

foreach ($judges as $judge_index => $judge) {
    echo "<div class='mb-2'><strong>{$judge['name']}</strong>:</div>";
    
    foreach ($films as $film_index => $film) {
        $assignment->judge_id = $judge['id'];
        $assignment->film_id = $film['id'];
        
        if ($assignment->assign()) {
            $total_assignments++;
            echo "<div class='text-success small ms-3'>✓ Assigned: {$film['title']}</div>";
        } else {
            $errors++;
            echo "<div class='text-warning small ms-3'>ⓘ Already assigned: {$film['title']}</div>";
        }
        
        // Update progress
        $total_operations = count($judges) * count($films);
        $current_operation = ($judge_index * count($films)) + $film_index + 1;
        $progress = ($current_operation / $total_operations) * 100;
        
        echo "<script>
                document.getElementById('progressBar').style.width = '{$progress}%';
                document.getElementById('progressBar').textContent = Math.round({$progress}) + '%';
              </script>";
        flush();
        ob_flush();
        usleep(100000); // Small delay for visual effect
    }
    echo "<hr>";
}

echo "</div>"; // Close assignmentLog

echo "<div class='alert alert-success mt-4'>";
echo "<h4>✅ Auto-Assignment Complete!</h4>";
echo "<p><strong>Total assignments made:</strong> $total_assignments</p>";
echo "<p><strong>Errors (existing assignments):</strong> $errors</p>";
echo "</div>";

// Show assignment statistics
$stats = $assignment->getAssignmentStats();
echo "<div class='card mt-4'>";
echo "<div class='card-header'><h5>Assignment Statistics</h5></div>";
echo "<div class='card-body'>";
echo "<p><strong>Total Judges:</strong> {$stats['total_judges']} / {$stats['possible_judges']}</p>";
echo "<p><strong>Total Films:</strong> {$stats['total_films']} / {$stats['possible_films']}</p>";
echo "<p><strong>Total Assignments:</strong> {$stats['total_assignments']}</p>";
echo "<p><strong>Coverage:</strong> " . round(($stats['total_assignments'] / ($stats['possible_judges'] * $stats['possible_films'])) * 100, 1) . "%</p>";

if ($assignment->isFullyAssigned()) {
    echo "<div class='alert alert-success'><i class='fas fa-check-circle'></i> All films are fully assigned to all judges!</div>";
} else {
    echo "<div class='alert alert-warning'><i class='fas fa-exclamation-triangle'></i> Some assignments are missing.</div>";
}

echo "</div>";
echo "</div>";

echo "<div class='mt-4'>";
echo "<a href='dashboard.php' class='btn btn-primary'><i class='fas fa-tachometer-alt'></i> Back to Dashboard</a> ";
echo "<a href='films.php' class='btn btn-outline-primary'><i class='fas fa-film'></i> Manage Films</a> ";
echo "<a href='judges.php' class='btn btn-outline-primary'><i class='fas fa-user-tie'></i> Manage Judges</a>";
echo "</div>";

echo "    </div>
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js'></script>
</body>
</html>";
?>