<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/Film.php';
include_once '../models/JudgeAssignment.php';

Auth::checkAuth();
if (!Auth::isAdmin()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$film = new Film($db);
$assignment = new JudgeAssignment($db);

$message = '';

// Handle CSV Import
if (isset($_POST['import_csv'])) {
    if ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, "r");
        
        // Skip header
        fgetcsv($handle);
        
        $imported = 0;
        $errors = 0;
        
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if (count($data) >= 5) {
                $film->title = $data[0];
                $film->directors = $data[1];
                $film->duration = $data[2];
                $film->synopsis = $data[3];
                $film->watch_link = $data[4];
                
                if ($film->create()) {
                    $imported++;
                    // AUTO-ASSIGN: Assign new film to all judges
                    $assignment->assignFilmToAllJudges($db->lastInsertId());
                } else {
                    $errors++;
                }
            }
        }
        fclose($handle);
        
        $message = "<div class='alert alert-success'>Imported $imported films and automatically assigned to all judges. Errors: $errors</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error uploading file.</div>";
    }
}

// Handle film creation
if (isset($_POST['create_film'])) {
    $film->title = $_POST['title'];
    $film->directors = $_POST['directors'];
    $film->duration = $_POST['duration'];
    $film->synopsis = $_POST['synopsis'];
    $film->watch_link = $_POST['watch_link'];
    
    if ($film->create()) {
        // AUTO-ASSIGN: Assign new film to all judges
        $new_film_id = $db->lastInsertId();
        $assignment->assignFilmToAllJudges($new_film_id);
        
        $message = "<div class='alert alert-success'>Film created successfully and automatically assigned to all judges.</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error creating film.</div>";
    }
}

// Handle film deletion
if (isset($_GET['delete_id'])) {
    $film->id = $_GET['delete_id'];
    if ($film->delete()) {
        $message = "<div class='alert alert-success'>Film deleted successfully.</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error deleting film.</div>";
    }
}

$films = $film->read();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Film Management - Film Festival</title>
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
                    <h1 class="h2">Film Management</h1>
                    <div class="text-muted">
                        <small>All films are automatically assigned to all judges</small>
                    </div>
                </div>

                <?php echo $message; ?>

                <!-- CSV Import Section -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Bulk Import Films (CSV)</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <input type="file" class="form-control" name="csv_file" accept=".csv" required>
                                    <small class="form-text text-muted">
                                        CSV format: Film Title, Director Name(s), Duration, Synopsis, Watch Link
                                        <br><strong>All films will be automatically assigned to all judges</strong>
                                    </small>
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" name="import_csv" class="btn btn-success w-100">
                                        <i class="fas fa-upload"></i> Import CSV
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Add Film Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Add New Film</h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Film Title *</label>
                                        <input type="text" class="form-control" id="title" name="title" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="directors" class="form-label">Director(s) *</label>
                                        <input type="text" class="form-control" id="directors" name="directors" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="duration" class="form-label">Duration</label>
                                        <input type="text" class="form-control" id="duration" name="duration" placeholder="hh:mm:ss">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="synopsis" class="form-label">Synopsis</label>
                                        <textarea class="form-control" id="synopsis" name="synopsis" rows="3"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="watch_link" class="form-label">Watch Link *</label>
                                        <input type="url" class="form-control" id="watch_link" name="watch_link" required>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" name="create_film" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add Film & Auto-Assign to Judges
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Films List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">All Films</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Director(s)</th>
                                        <th>Duration</th>
                                        <th>Watch Link</th>
                                        <th>Assigned To</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    while ($row = $films->fetch(PDO::FETCH_ASSOC)): 
                                        // Get judges assigned to this film
                                        $judges_stmt = $assignment->getFilmJudges($row['id']);
                                        $judge_count = $judges_stmt->rowCount();
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                                        <td><?php echo htmlspecialchars($row['directors']); ?></td>
                                        <td><?php echo htmlspecialchars($row['duration']); ?></td>
                                        <td>
                                            <a href="<?php echo htmlspecialchars($row['watch_link']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-play"></i> Watch
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">All Judges (<?php echo $judge_count; ?>)</span>
                                        </td>
                                        <td>
                                            <a href="edit_film.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="films.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure? This will also remove all scores for this film.')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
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