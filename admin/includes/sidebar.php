<div style="height: 20px;"></div>
<div class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="films.php">
                    <i class="fas fa-film"></i>
                    Film Management
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="judges.php">
                    <i class="fas fa-user-tie"></i>
                    Judge Management
                </a>
            </li>
            <!-- Add this in the main navigation section -->
<li class="nav-item">
    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>" href="profile.php">
        <i class="fas fa-user-cog"></i>
        My Profile
    </a>
</li>
            <!-- NEW MENU ITEM -->
            <li class="nav-item">
                <a class="nav-link" href="film_coverage.php">
                    <i class="fas fa-clipboard-check"></i>
                    Film Coverage
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="reports.php">
                    <i class="fas fa-chart-bar"></i>
                    Reports & Analytics
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="export.php">
                    <i class="fas fa-download"></i>
                    Export Data
                </a>
            </li>
        </ul>
    </div>
</div>

