<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: var(--primary-color);">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="index.php">
      <i class="fas fa-briefcase me-2"></i>Admin
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="adminNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link" href="index.php">
            <i class="fas fa-home me-1"></i> Dashboard
          </a>
        </li>

        <!-- Users -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <i class="fas fa-users me-1"></i> Users
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="manage_users.php">All Users</a></li>
            <li><a class="dropdown-item" href="manage_users.php?type=seeker">Job Seekers</a></li>
            <li><a class="dropdown-item" href="manage_users.php?type=employer">Employers</a></li>
          </ul>
        </li>

        <!-- Jobs -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <i class="fas fa-briefcase me-1"></i> Jobs
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="manage_jobs.php">All Jobs</a></li>
            <li><a class="dropdown-item" href="manage_jobs.php?status=Open">Open Jobs</a></li>
            <li><a class="dropdown-item" href="manage_jobs.php?status=Closed">Closed Jobs</a></li>
          </ul>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="manage_applications.php">
            <i class="fas fa-file-alt me-1"></i> Applications
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="manage_interviews.php">
            <i class="fas fa-calendar-check me-1"></i> Interviews
          </a>
        </li>
        <li class="nav-item dropdown">
  <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
    <i class="fas fa-robot me-1"></i> AI / ML
  </a>
  <ul class="dropdown-menu">
    <li><a class="dropdown-item" href="prediction_log.php">Prediction Log</a></li>
    <li><a class="dropdown-item" href="ml_stats.php">Usage Statistics</a></li>
  </ul>
</li>
      </ul>

      <!-- Logout -->
      <form method="post" action="index.php?page=logout" class="d-flex">
        <button class="btn btn-outline-light btn-sm">
          <i class="fas fa-sign-out-alt me-1"></i> Logout
        </button>
      </form>
    </div>
  </div>
</nav>