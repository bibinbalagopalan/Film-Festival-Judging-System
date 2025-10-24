<?php
include_once '../config/database.php';
include_once '../config/auth.php';

Auth::checkAuth();
if (!Auth::isAdmin()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle CSV export
if (isset($_POST['export_data'])) {
    $type = $_POST['export_type'];
    
    switch ($type) {
        case 'films':
            exportFilmsCSV($db);
            break;
        case 'scores':
            exportScoresCSV($db);
            break;
        case 'judges':
            exportJudgesCSV($db);
            break;
        case 'all':
            exportAllDataCSV($db);
            break;
    }
}

function exportFilmsCSV($db) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="films_export_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Title', 'Directors', 'Duration', 'Synopsis', 'Watch Link', 'Created Date']);
    
    $stmt = $db->query("SELECT * FROM films ORDER BY title");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['id'],
            $row['title'],
            $row['directors'],
            $row['duration'],
            $row['synopsis'],
            $row['watch_link'],
            $row['created_at']
        ]);
    }
    fclose($output);
    exit;
}

function exportScoresCSV($db) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="scores_export_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, [
        'Judge Name', 'Film Title', 'Presentation Style', 'Social Relevance', 
        'Aesthetic Pleasure', 'Technical Quality', 'General Considerations', 
        'Total Score', 'Comments', 'Submitted Date', 'Last Edited'
    ]);
    
    $stmt = $db->query("
        SELECT u.name as judge_name, f.title as film_title, s.* 
        FROM scores s
        JOIN users u ON s.judge_id = u.id
        JOIN films f ON s.film_id = f.id
        ORDER BY u.name, f.title
    ");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['judge_name'],
            $row['film_title'],
            $row['presentation_style'],
            $row['social_relevance'],
            $row['aesthetic_pleasure'],
            $row['technical_quality'],
            $row['general_considerations'],
            $row['total_score'],
            $row['comments'],
            $row['submitted_at'],
            $row['last_edited_at'] ?? 'Never'
        ]);
    }
    fclose($output);
    exit;
}

function exportJudgesCSV($db) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="judges_export_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'Email', 'Phone', 'Role', 'Status', 'Created Date']);
    
    $stmt = $db->query("SELECT * FROM users WHERE role = 'judge' ORDER BY name");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['id'],
            $row['name'],
            $row['email'],
            $row['phone'],
            $row['role'],
            $row['is_active'] ? 'Active' : 'Inactive',
            $row['created_at']
        ]);
    }
    fclose($output);
    exit;
}

function exportAllDataCSV($db) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="complete_export_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, [
        'Film Title', 'Directors', 'Judge Name', 'Presentation', 'Social', 
        'Aesthetic', 'Technical', 'General', 'Total Score', 'Grade', 'Comments'
    ]);
    
    $stmt = $db->query("
        SELECT f.title, f.directors, u.name as judge_name,
               s.presentation_style, s.social_relevance, s.aesthetic_pleasure,
               s.technical_quality, s.general_considerations, s.total_score, s.comments
        FROM scores s
        JOIN films f ON s.film_id = f.id
        JOIN users u ON s.judge_id = u.id
        ORDER BY f.title, u.name
    ");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $grade = $row['total_score'] >= 81 ? 'A' :
                ($row['total_score'] >= 71 ? 'B' :
                ($row['total_score'] >= 61 ? 'C' :
                ($row['total_score'] >= 51 ? 'D' : 'E')));
                
        fputcsv($output, [
            $row['title'],
            $row['directors'],
            $row['judge_name'],
            $row['presentation_style'],
            $row['social_relevance'],
            $row['aesthetic_pleasure'],
            $row['technical_quality'],
            $row['general_considerations'],
            $row['total_score'],
            $grade,
            $row['comments']
        ]);
    }
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Export - Film Festival</title>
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
                    <h1 class="h2">Data Export</h1>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-download"></i> Export Data to CSV
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-4">
                            Export festival data for analysis or reporting. Data will be downloaded as CSV files.
                        </p>

                        <form method="post" class="row g-3">
                            <div class="col-md-6">
                                <label for="export_type" class="form-label">Select Data to Export</label>
                                <select class="form-select" id="export_type" name="export_type" required>
                                    <option value="">Choose export type...</option>
                                    <option value="films">Films Data</option>
                                    <option value="scores">Scores & Judging Data</option>
                                    <option value="judges">Judges Information</option>
                                    <option value="all">Complete Dataset (All Data)</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <button type="submit" name="export_data" class="btn btn-success">
                                    <i class="fas fa-file-csv"></i> Export to CSV
                                </button>
                            </div>
                        </form>

                        <div class="mt-5">
                            <h6>Export Descriptions:</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card mb-3">
                                        <div class="card-body">
                                            <h6 class="card-title">Films Data</h6>
                                            <p class="card-text small">All film entries with titles, directors, durations, synopses, and watch links.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card mb-3">
                                        <div class="card-body">
                                            <h6 class="card-title">Scores & Judging Data</h6>
                                            <p class="card-text small">Detailed scoring data including all criteria scores, comments, and timestamps.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card mb-3">
                                        <div class="card-body">
                                            <h6 class="card-title">Judges Information</h6>
                                            <p class="card-text small">Judge profiles with contact information and activity status.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card mb-3">
                                        <div class="card-body">
                                            <h6 class="card-title">Complete Dataset</h6>
                                            <p class="card-text small">All films with their scores and judge assignments in a consolidated format.</p>
                                        </div>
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