<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/Film.php';

Auth::checkAuth();
if (!Auth::isAdmin()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$film = new Film($db);

$film_id = $_GET['id'] ?? 0;
$message = '';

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

// Handle film update
if (isset($_POST['update_film'])) {
    $film->id = $film_id;
    $film->title = $_POST['title'];
    $film->directors = $_POST['directors'];
    $film->duration = $_POST['duration'];
    $film->synopsis = $_POST['synopsis'];
    $film->watch_link = $_POST['watch_link'];
    
    if ($film->update()) {
        $message = "<div class='alert alert-success'>Film updated successfully!</div>";
        // Refresh film details
        $stmt = $film->read();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['id'] == $film_id) {
                $film_details = $row;
                break;
            }
        }
    } else {
        $message = "<div class='alert alert-danger'>Error updating film.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Film - Film Festival</title>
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
                    <h1 class="h2">Edit Film</h1>
                    <a href="films.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left"></i> Back to Films
                    </a>
                </div>

                <?php echo $message; ?>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Edit Film Details</h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Film Title *</label>
                                        <input type="text" class="form-control" id="title" name="title" 
                                               value="<?php echo htmlspecialchars($film_details['title']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="directors" class="form-label">Director(s) *</label>
                                        <input type="text" class="form-control" id="directors" name="directors" 
                                               value="<?php echo htmlspecialchars($film_details['directors']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="duration" class="form-label">Duration</label>
                                        <input type="text" class="form-control" id="duration" name="duration" 
                                               value="<?php echo htmlspecialchars($film_details['duration']); ?>" placeholder="hh:mm:ss">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="synopsis" class="form-label">Synopsis</label>
                                        <textarea class="form-control" id="synopsis" name="synopsis" rows="4"><?php echo htmlspecialchars($film_details['synopsis']); ?></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="watch_link" class="form-label">Watch Link *</label>
                                        <input type="url" class="form-control" id="watch_link" name="watch_link" 
                                               value="<?php echo htmlspecialchars($film_details['watch_link']); ?>" required>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" name="update_film" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Film
                            </button>
                            <a href="films.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>