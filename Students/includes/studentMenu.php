<?php
// Query to select system status
$query = "SELECT * FROM system";
$result = mysqli_query($connection, $query);
$row = mysqli_fetch_assoc($result);
$status = $row['status'] ?? null;
$allow_message = $row['allow_message'] ?? null;

if ($status != "live") {
    header("Location: ../status.php");
    exit(); // Stop further script execution
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        /* Custom Navbar Styling */
        .navbar {
            background: linear-gradient(135deg, #ffffff, #f1f3f5);
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            padding: 0.75rem 1.5rem;
            margin-bottom: 2rem;
            transition: all 0.3s ease;
        }

        .navbar-brand {
            font-size: 1.6rem;
            font-weight: 700;
            color: #1a3c6d;
            display: flex;
            align-items: center;
            transition: color 0.3s ease;
        }

        .navbar-brand:hover {
            color: #007bff;
        }

        .navbar-brand img {
            margin-right: 0.75rem;
            transition: transform 0.3s ease;
        }

        .navbar-brand img:hover {
            transform: scale(1.1);
        }

        .nav-link {
            font-size: 1rem;
            font-weight: 500;
            color: #2c3e50;
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .nav-link:hover {
            color: #007bff;
            background-color: #e9ecef;
            transform: translateX(5px);
        }

        .nav-link i {
            margin-right: 0.5rem;
            transition: transform 0.3s ease;
        }

        .nav-link:hover i {
            transform: scale(1.2);
        }

        /* Distinct Logout Button Styling */
        .btn-logout {
            font-weight: 600;
            padding: 0.5rem 1.5rem;
            border-radius: 8px;
            background: linear-gradient(45deg, #dc3545, #e4606d);
            border: none;
            color: #fff;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
        }

        .btn-logout:hover {
            background: linear-gradient(45deg, #c82333, #d44d5a);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.5);
        }

        .btn-logout::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s ease, height 0.6s ease;
        }

        .btn-logout:hover::before {
            width: 200px;
            height: 200px;
        }

        /* Mobile Menu Animation */
        .navbar-collapse {
            transition: transform 0.3s ease-in-out;
        }

        .navbar-collapse.collapsing {
            height: auto !important;
            transition: transform 0.3s ease-in-out;
        }

        .navbar-collapse.show {
            transform: translateX(0);
        }

        /* Close Button Styling */
        .close-btn {
            display: none;
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            color: #2c3e50;
            background: none;
            border: none;
            cursor: pointer;
            transition: color 0.3s ease, transform 0.3s ease;
        }

        .close-btn:hover {
            color: #dc3545;
            transform: rotate(90deg);
        }

        @media (max-width: 991px) {
            .navbar-collapse {
                position: fixed;
                top: 0;
                right: 0;
                height: 100vh;
                width: 280px;
                background: #ffffff;
                box-shadow: -2px 0 10px rgba(0, 0, 0, 0.2);
                transform: translateX(100%);
                padding: 2rem 1.5rem;
                z-index: 1000;
            }

            .navbar-collapse.show {
                transform: translateX(0);
            }

            .close-btn {
                display: block;
            }

            .navbar-nav {
                flex-direction: column;
                padding: 1rem 0;
            }

            .nav-link {
                font-size: 1.1rem;
                padding: 0.8rem 1rem;
                margin-bottom: 0.5rem;
            }

            .btn-logout {
                width: 100%;
                text-align: left;
                margin-top: 1rem;
                padding: 0.75rem 1.5rem;
            }

            .navbar-toggler {
                border: none;
                padding: 0.5rem;
                transition: transform 0.3s ease;
            }

            .navbar-toggler:focus {
                box-shadow: none;
            }

            .navbar-toggler[aria-expanded="true"] {
                transform: rotate(90deg);
            }
        }

        @media (max-width: 576px) {
            .navbar-brand {
                font-size: 1.3rem;
            }

            .navbar {
                padding: 0.5rem 1rem;
            }

            .navbar-collapse {
                width: 240px;
            }
        }

        /* Animation for Navbar Toggler Icon */
        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(0, 0, 0, 0.55)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
            transition: transform 0.3s ease;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">
            <!-- Uncomment and update the logo path as needed -->
            <!-- <img src="../../assets/img/ur.png" alt="Logo" width="36" height="36"> -->
            Student Portal
        </a>
        <button class="navbar-toggler" type="button" id="navbarToggler" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <button class="close-btn" id="closeMenuBtn" aria-label="Close menu">
                <i class="bi bi-x-lg"></i>
            </button>
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        <i class="bi bi-house-door-fill"></i> Home
                    </a>
                </li>

                <?php
                // Check if student has an approved or paid application
                $hasValidApplication = false;
                if (isset($_SESSION['student_regnumber'])) {
                    $regnumber = $_SESSION['student_regnumber'];
                    $query = "SELECT status FROM applications WHERE regnumber = ? AND status IN ('approved', 'paid')";
                    $stmt = $connection->prepare($query);
                    $stmt->bind_param("s", $regnumber);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $hasValidApplication = $result->num_rows > 0;
                }

                // Only show these menu items if student has a valid application
                if ($hasValidApplication):
                ?>
                <li class="nav-item">
                    <a class="nav-link" href="view_my_claims.php">
                        <i class="bi bi-clipboard-check-fill"></i> My Claims
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="view_my_card.php">
                        <i class="bi bi-credit-card-2-front-fill"></i> Hostel Card
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="form.php">
                        <i class="bi bi-file-earmark-text-fill"></i> Hostel Form
                    </a>
                </li>
                <?php 
                endif; 

                // Check if student has a disability
                $hasDisability = false;
                if (isset($_SESSION['student_regnumber'])) {
                    $regnumber = $_SESSION['student_regnumber'];
                    $query = "SELECT disability FROM info WHERE regnumber = ? AND disability IS NOT NULL AND disability != 'None' AND disability != ''";
                    $stmt = $connection->prepare($query);
                    $stmt->bind_param("s", $regnumber);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $hasDisability = $result->num_rows > 0;
                }

                // Only show disability proof upload if student has a disability
                if ($hasDisability):
                ?>
                <li class="nav-item">
                    <a class="nav-link" href="upload_disability_proof.php">
                        <i class="bi bi-file-medical-fill"></i> Upload Disability Proof
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="btn btn-logout" href="./logout.php" role="button">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Bootstrap JS and Popper.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
<script>
    // Custom JavaScript for menu toggle and close
    document.addEventListener('DOMContentLoaded', function() {
        const navbarToggler = document.getElementById('navbarToggler');
        const closeMenuBtn = document.getElementById('closeMenuBtn');
        const navbarNav = document.getElementById('navbarNav');

        // Open menu
        navbarToggler.addEventListener('click', function() {
            navbarNav.classList.add('show');
            navbarToggler.setAttribute('aria-expanded', 'true');
        });

        // Close menu
        closeMenuBtn.addEventListener('click', function() {
            navbarNav.classList.remove('show');
            navbarToggler.setAttribute('aria-expanded', 'false');
        });

        // Close menu when clicking a nav link
        document.querySelectorAll('.nav-link, .btn-logout').forEach(link => {
            link.addEventListener('click', function(e) {
                if (window.innerWidth <= 991) {
                    navbarNav.classList.remove('show');
                    navbarToggler.setAttribute('aria-expanded', 'false');
                }
            });
        });
    });
</script>
</body>
</html>