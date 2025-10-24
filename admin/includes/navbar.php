<nav class="navbar navbar-dark bg-dark fixed-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-film"></i> Drishtidosham Film Festival
        </a>
        <div class="d-flex">
            <span class="navbar-text me-3">
                Welcome, <?php echo $_SESSION['user_name']; ?> (Admin)
            </span>
            <div class="btn-group me-2">
                <a href="profile.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-user-cog"></i> Profile
                </a>
            </div>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</nav>