<?php
include_once 'config/database.php';
include_once 'config/auth.php';
include_once 'models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

$message = '';

if ($_POST) {
    $user->email = $_POST['email'];
    $user->password = $_POST['password'];
    
    if ($user_data = $user->login()) {
        Auth::login($user_data);
        if ($user_data['role'] === 'admin') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: judge/dashboard.php");
        }
        exit();
    } else {
        $message = "<div class='alert alert-danger'>Invalid email or password.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Drishtidosham Film Festival</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Malayalam&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="login-body">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <h2 class="card-title">ഷോര്‍ട്ട് ഫിലിം ഫെസ്റ്റ് 2025</h2>
                            <p class="text-muted"><b>പഴശിരാജ സ്മാരക ഗ്രന്ഥാലയം</b></p>
                        </div>
                        
                        <?php echo $message; ?>
                        
                        <form method="post">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Login</button>
                        </form>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                ദൃഷ്ടിദോഷം ചലചിത്ര വേദി
                            </small>
                            <p> Created by Bibin M </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>