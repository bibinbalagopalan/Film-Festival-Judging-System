<?php
include_once '../config/database.php';
include_once '../config/auth.php';
include_once '../models/User.php';
include_once '../models/JudgeAssignment.php';

Auth::checkAuth();
if (!Auth::isAdmin()) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user = new User($db);
$assignment = new JudgeAssignment($db);

$message = '';

// Handle judge creation
if (isset($_POST['create_judge'])) {
    $user->name = $_POST['name'];
    $user->email = $_POST['email'];
    $user->password = $_POST['password'];
    $user->phone = $_POST['phone'];
    $user->role = 'judge';
    $user->is_active = 1;

    if ($user->create()) {
        // AUTO-ASSIGN: Assign all films to the new judge
        $new_judge_id = $db->lastInsertId();
        $assignment->assignAllFilmsToJudge($new_judge_id);
        
        $message = "<div class='alert alert-success'>Judge created successfully and assigned all films automatically!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error creating judge. Email might already exist.</div>";
    }
}

// Handle judge update
if (isset($_POST['update_judge'])) {
    $user->id = $_POST['id'];
    $user->name = $_POST['name'];
    $user->email = $_POST['email'];
    $user->phone = $_POST['phone'];
    $user->is_active = $_POST['is_active'];

    if ($user->update()) {
        $message = "<div class='alert alert-success'>Judge updated successfully!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error updating judge.</div>";
    }
}

// Handle judge deletion
if (isset($_GET['delete_id'])) {
    $user->id = $_GET['delete_id'];
    if ($user->delete()) {
        $message = "<div class='alert alert-success'>Judge deleted successfully.</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error deleting judge.</div>";
    }
}

$judges = $user->read();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Judge Management - Film Festival</title>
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
                    <h1 class="h2">Judge Management</h1>
                    <div class="text-muted">
                        <small>New judges automatically get all films assigned</small>
                    </div>
                </div>

                <?php echo $message; ?>

                <!-- Add Judge Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Add New Judge</h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Judge Name *</label>
                                        <input type="text" class="form-control" id="name" name="name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password *</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                        <div class="form-text">Minimum 6 characters</div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="text" class="form-control" id="phone" name="phone">
                                    </div>
                                </div>
                            </div>
                            <button type="submit" name="create_judge" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add Judge & Auto-Assign Films
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Judges List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">All Judges</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Films Assigned</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($judge = $judges->fetch(PDO::FETCH_ASSOC)): 
                                        // Get films assigned to this judge
                                        $films_stmt = $assignment->getAssignedFilms($judge['id']);
                                        $film_count = $films_stmt->rowCount();
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($judge['name']); ?></td>
                                        <td><?php echo htmlspecialchars($judge['email']); ?></td>
                                        <td><?php echo htmlspecialchars($judge['phone'] ?? 'N/A'); ?></td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $film_count; ?> films</span>
                                        </td>
                                        <td>
                                            <?php if ($judge['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($judge['created_at'])); ?></td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-warning" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editJudgeModal" 
                                                    data-id="<?php echo $judge['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($judge['name']); ?>"
                                                    data-email="<?php echo htmlspecialchars($judge['email']); ?>"
                                                    data-phone="<?php echo htmlspecialchars($judge['phone']); ?>"
                                                    data-active="<?php echo $judge['is_active']; ?>">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <a href="judges.php?delete_id=<?php echo $judge['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('Are you sure you want to delete this judge?')">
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

    <!-- Edit Judge Modal -->
    <div class="modal fade" id="editJudgeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Judge</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Judge Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_phone" class="form-label">Phone Number</label>
                            <input type="text" class="form-control" id="edit_phone" name="phone">
                        </div>
                        <div class="mb-3">
                            <label for="edit_is_active" class="form-label">Status</label>
                            <select class="form-control" id="edit_is_active" name="is_active">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_judge" class="btn btn-primary">Update Judge</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Edit modal functionality
        var editJudgeModal = document.getElementById('editJudgeModal');
        editJudgeModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var id = button.getAttribute('data-id');
            var name = button.getAttribute('data-name');
            var email = button.getAttribute('data-email');
            var phone = button.getAttribute('data-phone');
            var active = button.getAttribute('data-active');

            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_phone').value = phone;
            document.getElementById('edit_is_active').value = active;
        });
    </script>
</body>
</html>