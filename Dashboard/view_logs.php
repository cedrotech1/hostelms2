<?php
session_start();
include('connection.php');
include('includes/auth.php');
checkUserRole(['information_modifier', 'warefare', 'head_quarter']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>System Logs</title>
  <meta content="" name="description">
  <meta content="" name="keywords">

  <!-- Favicons -->
  <link href="assets/img/icon1.png" rel="icon">
  <link href="assets/img/icon1.png" rel="apple-touch-icon">

  <!-- Google Fonts -->
  <link href="https://fonts.gstatic.com" rel="preconnect">
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
  <link href="assets/vendor/quill/quill.snow.css" rel="stylesheet">
  <link href="assets/vendor/quill/quill.bubble.css" rel="stylesheet">
  <link href="assets/vendor/remixicon/remixicon.css" rel="stylesheet">
  <link href="assets/vendor/simple-datatables/style.css" rel="stylesheet">

  <!-- Template Main CSS File -->
  <link href="assets/css/style.css" rel="stylesheet">
  
  <style>
    .log-entry {
      border-left: 4px solid #0d6efd;
      margin-bottom: 1rem;
      padding: 0.75rem 1.25rem;
      background-color: #f8f9fa;
      border-radius: 0.25rem;
      transition: all 0.3s ease;
    }
    .log-entry:hover {
      transform: translateX(5px);
      box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
    }
    .log-entry.deleted { border-left-color: #dc3545; }
    .log-entry.created { border-left-color: #198754; }
    .log-entry.updated { border-left-color: #0dcaf0; }
    .log-entry.restored { border-left-color: #ffc107; }
    .log-entry.login_success { border-left-color: #198754; }
    .log-entry.login_failed { border-left-color: #dc3545; }
    .log-meta {
      font-size: 0.875rem;
      color: #6c757d;
      margin-bottom: 0.25rem;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 0.5rem;
    }
    .log-action {
      font-weight: 600;
      margin-right: 0.5rem;
      text-transform: capitalize;
    }
    .log-user {
      color: #0d6efd;
      font-weight: 600;
    }
    .log-time {
      color: #6c757d;
      font-size: 0.8rem;
      white-space: nowrap;
    }
    .pagination {
      justify-content: center;
      margin-top: 20px;
    }
    .search-loading {
      display: none;
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
    }
  </style>
</head>

<body class="bg-light">
  <?php include("./includes/header.php"); ?>
  <?php include("./includes/menu.php"); ?>

  <main id="main" class="main">
    <div class="pagetitle">
      <h1>System Logs</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item active">System Logs</li>
        </ol>
      </nav>
    </div><!-- End Page Title -->

    <section class="section">
      <div class="row">
        <div class="col-lg-12">
          <div class="card">
            <div class="card-body">
              <h5 class="card-title">Recent Activities</h5>
              
              <div class="mb-4">
                <form id="filterForm" method="get" class="row g-3">
                  <div class="col-md-3">
                    <label for="action" class="form-label">Action Type</label>
                    <select class="form-select" id="action" name="action" onchange="this.form.submit()">
                      <option value="">All Actions</option>
                      <?php
                      // Get distinct action types from database
                      $actionQuery = "SELECT DISTINCT action FROM logs ORDER BY action";
                      $actionResult = $connection->query($actionQuery);
                      while ($action = $actionResult->fetch_assoc()) {
                        $selected = (isset($_GET['action']) && $_GET['action'] === $action['action']) ? 'selected' : '';
                        $displayName = ucwords(str_replace('_', ' ', $action['action']));
                        echo "<option value='{$action['action']}' $selected>$displayName</option>";
                      }
                      ?>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label for="search" class="form-label">Search</label>
                    <div class="position-relative">
                      <input type="text" class="form-control" id="search" name="search" 
                             value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" 
                             placeholder="Search by name, email, or reg#"
                             oninput="handleSearch()">
                      <div class="search-loading" id="searchLoading">
                        <div class="spinner-border spinner-border-sm" role="status">
                          <span class="visually-hidden">Loading...</span>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <label for="date_from" class="form-label">Date From</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" 
                           value="<?= htmlspecialchars($_GET['date_from'] ?? '') ?>"
                           onchange="this.form.submit()">
                  </div>
                  <div class="col-md-3">
                    <label for="date_to" class="form-label">Date To</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" 
                           value="<?= htmlspecialchars($_GET['date_to'] ?? '') ?>"
                           onchange="this.form.submit()">
                  </div>
                </form>
              </div>

              <?php
              // Pagination settings
              $per_page = 20;
              $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
              $offset = ($page - 1) * $per_page;
              
              // Base query for counting total records
              $countQuery = "SELECT COUNT(*) as total FROM logs l 
                           LEFT JOIN users u ON l.user_id = u.id 
                           WHERE 1=1";
              
              // Base query for fetching data
              $query = "SELECT l.*, u.names as user_name, u.email as user_email 
                       FROM logs l 
                       LEFT JOIN users u ON l.user_id = u.id 
                       WHERE 1=1";
              
              $params = [];
              $types = '';
              
              // Apply filters
              if (!empty($_GET['action'])) {
                $query .= " AND l.action = ?";
                $countQuery .= " AND l.action = ?";
                $params[] = $_GET['action'];
                $types .= 's';
              }
              
              if (!empty($_GET['search'])) {
                $searchTerm = "%" . $_GET['search'] . "%";
                $query .= " AND (u.names LIKE ? OR u.email LIKE ? OR l.reg_number LIKE ? OR l.description LIKE ?)";
                $countQuery .= " AND (u.names LIKE ? OR u.email LIKE ? OR l.reg_number LIKE ? OR l.description LIKE ?)";
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
                $types .= 'ssss';
              }
              
              if (!empty($_GET['date_from'])) {
                $query .= " AND DATE(l.created_at) >= ?";
                $countQuery .= " AND DATE(l.created_at) >= ?";
                $params[] = $_GET['date_from'];
                $types .= 's';
              }
              
              if (!empty($_GET['date_to'])) {
                $query .= " AND DATE(l.created_at) <= ?";
                $countQuery .= " AND DATE(l.created_at) <= ?";
                $params[] = $_GET['date_to'];
                $types .= 's';
              }
              
              // Get total records for pagination
              $countStmt = $connection->prepare($countQuery);
              if (!empty($params)) {
                $countStmt->bind_param($types, ...$params);
              }
              $countStmt->execute();
              $totalRecords = $countStmt->get_result()->fetch_assoc()['total'];
              $totalPages = ceil($totalRecords / $per_page);
              
              // Add sorting and pagination to main query
              $query .= " ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
              $params[] = $per_page;
              $params[] = $offset;
              $types .= 'ii';
              
              // Prepare and execute the main query
              $stmt = $connection->prepare($query);
              if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
              }
              
              $stmt->execute();
              $result = $stmt->get_result();
              
              // Display logs
              if ($result->num_rows > 0) {
                echo '<div class="list-group mb-4">';
                while ($log = $result->fetch_assoc()) {
                  $actionClass = strtolower(explode('_', $log['action'])[0]);
                  if (strpos($log['action'], 'login_') === 0) {
                    $actionClass = $log['action'];
                  }
                  
                  echo '<div class="log-entry ' . $actionClass . '">';
                  echo '<div class="log-meta">';
                  echo '<div>';
                  echo '<span class="log-time">' . date('M d, Y H:i:s', strtotime($log['created_at'])) . '</span>';
                  if (!empty($log['user_name'])) {
                    echo ' • <span class="log-user">' . htmlspecialchars($log['user_name']) . '</span>';
                    if (!empty($log['user_email'])) {
                      echo ' <span class="text-muted">(' . htmlspecialchars($log['user_email']) . ')</span>';
                    }
                  } else {
                    echo ' • <span class="text-muted">System</span>';
                  }
                  if (!empty($log['reg_number'])) {
                    echo ' • <span class="text-muted">Reg#: ' . htmlspecialchars($log['reg_number']) . '</span>';
                  }
                  echo '</div>';
                  echo '<span class="badge bg-' . getActionBadgeColor($log['action']) . '">' . 
                       ucwords(str_replace('_', ' ', $log['action'])) . '</span>';
                  echo '</div>';
                  echo '<div class="log-description">';
                  echo htmlspecialchars($log['description']);
                  echo '</div>';
                  echo '</div>';
                }
                echo '</div>';
                
                // Display pagination
                if ($totalPages > 1) {
                  echo '<nav aria-label="Log navigation">';
                  echo '<ul class="pagination">';
                  
                  // Previous page link
                  if ($page > 1) {
                    echo '<li class="page-item"><a class="page-link" href="' . getPaginationUrl(1) . '">&laquo; First</a></li>';
                    echo '<li class="page-item"><a class="page-link" href="' . getPaginationUrl($page - 1) . '">&lsaquo; Previous</a></li>';
                  }
                  
                  // Page numbers
                  $startPage = max(1, $page - 2);
                  $endPage = min($totalPages, $page + 2);
                  
                  if ($startPage > 1) {
                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                  }
                  
                  for ($i = $startPage; $i <= $endPage; $i++) {
                    $active = $i == $page ? ' active' : '';
                    echo '<li class="page-item' . $active . '"><a class="page-link" href="' . getPaginationUrl($i) . '">' . $i . '</a></li>';
                  }
                  
                  if ($endPage < $totalPages) {
                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                  }
                  
                  // Next page link
                  if ($page < $totalPages) {
                    echo '<li class="page-item"><a class="page-link" href="' . getPaginationUrl($page + 1) . '">Next &rsaquo;</a></li>';
                    echo '<li class="page-item"><a class="page-link" href="' . getPaginationUrl($totalPages) . '">Last &raquo;</a></li>';
                  }
                  
                  echo '</ul>';
                  echo '<div class="text-center text-muted">Page ' . $page . ' of ' . $totalPages . ' • ' . $totalRecords . ' total records</div>';
                  echo '</nav>';
                }
                
              } else {
                echo '<div class="alert alert-info">No logs found matching your criteria.</div>';
              }
              
              // Helper function to get badge color based on action
              function getActionBadgeColor($action) {
                switch (true) {
                  case strpos($action, 'create') !== false:
                  case strpos($action, 'success') !== false:
                    return 'success';
                  case strpos($action, 'update') !== false:
                    return 'primary';
                  case strpos($action, 'delete') !== false:
                  case strpos($action, 'failed') !== false:
                    return 'danger';
                  case strpos($action, 'restore') !== false:
                    return 'warning';
                  default:
                    return 'secondary';
                }
              }
              
              // Helper function to generate pagination URLs
              function getPaginationUrl($page) {
                $params = $_GET;
                $params['page'] = $page;
                return '?' . http_build_query($params);
              }
              ?>
              
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <?php include("./includes/footer.php"); ?>

  <script>
    // Debounce function to limit how often a function is called
    function debounce(func, wait) {
      let timeout;
      return function executedFunction(...args) {
        const later = () => {
          clearTimeout(timeout);
          func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
      };
    }
    
    // Handle search with debounce
    const handleSearch = debounce(function() {
      document.getElementById('searchLoading').style.display = 'block';
      document.getElementById('filterForm').submit();
    }, 500);
    
    // Initialize tooltips
    document.addEventListener('DOMContentLoaded', function() {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
      var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
      });
    });
  </script>
  
  <!-- Vendor JS Files -->
  <script src="assets/vendor/apexcharts/apexcharts.min.js"></script>
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/chart.js/chart.umd.js"></script>
  <script src="assets/vendor/echarts/echarts.min.js"></script>
  <script src="assets/vendor/quill/quill.min.js"></script>
  <script src="assets/vendor/simple-datatables/simple-datatables.js"></script>
  <script src="assets/vendor/tinymce/tinymce.min.js"></script>
  <script src="assets/vendor/php-email-form/validate.js"></script>

  <!-- Template Main JS File -->
  <script src="assets/js/main.js"></script>
</body>
</html>
