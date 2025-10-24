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

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="film_coverage_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// Write headers
fputcsv($output, [
    'Film Title', 
    'Assigned Judges', 
    'Scored Judges', 
    'Completion Rate (%)',
    'Pending Judges Count',
    'Overall Status'
]);

// Get coverage data
$coverage_data = $db->query("
    SELECT 
        f.id as film_id,
        f.title,
        COUNT(DISTINCT ja.judge_id) as assigned_judges,
        COUNT(DISTINCT s.judge_id) as scored_judges,
        ROUND((COUNT(DISTINCT s.judge_id) * 100.0 / COUNT(DISTINCT ja.judge_id)), 1) as completion_rate,
        (COUNT(DISTINCT ja.judge_id) - COUNT(DISTINCT s.judge_id)) as pending_count
    FROM films f
    LEFT JOIN judge_assignments ja ON f.id = ja.film_id
    LEFT JOIN scores s ON f.id = s.film_id AND ja.judge_id = s.judge_id
    GROUP BY f.id, f.title
    ORDER BY completion_rate ASC, f.title
");

while ($film = $coverage_data->fetch(PDO::FETCH_ASSOC)) {
    $status = 'Completed';
    if ($film['completion_rate'] < 100) {
        $status = $film['completion_rate'] >= 50 ? 'Partially Complete' : 'Needs Attention';
    }
    
    fputcsv($output, [
        $film['title'],
        $film['assigned_judges'],
        $film['scored_judges'],
        $film['completion_rate'],
        $film['pending_count'],
        $status
    ]);
}

// Add summary section
fputcsv($output, []); // Empty row
fputcsv($output, ['SUMMARY STATISTICS']);
fputcsv($output, ['Total Films', count($films)]);
fputcsv($output, ['Total Judges', $db->query("SELECT COUNT(*) FROM users WHERE role = 'judge'")->fetchColumn()]);

$total_stats = $db->query("
    SELECT 
        SUM(assigned_judges) as total_assigned,
        SUM(scored_judges) as total_scored
    FROM (
        SELECT 
            COUNT(DISTINCT ja.judge_id) as assigned_judges,
            COUNT(DISTINCT s.judge_id) as scored_judges
        FROM films f
        LEFT JOIN judge_assignments ja ON f.id = ja.film_id
        LEFT JOIN scores s ON f.id = s.film_id AND ja.judge_id = s.judge_id
        GROUP BY f.id
    ) as stats
")->fetch(PDO::FETCH_ASSOC);

fputcsv($output, ['Total Assignments', $total_stats['total_assigned']]);
fputcsv($output, ['Total Scores Submitted', $total_stats['total_scored']]);
fputcsv($output, ['Overall Completion Rate', 
    $total_stats['total_assigned'] > 0 ? 
    round(($total_stats['total_scored'] / $total_stats['total_assigned']) * 100, 1) . '%' : '0%'
]);

fclose($output);
exit;