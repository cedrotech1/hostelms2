<?php


// Get user's role and ID
$userRole = $_SESSION['role'];
$userId = $_SESSION['id'];

// Handle AJAX request for hostel data
if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    header('Content-Type: application/json');

    // Fetch user's campus
    $userCampus = null;
    $campusQuery = "SELECT campus FROM users WHERE id = ?";
    $stmt = $connection->prepare($campusQuery);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $campusResult = $stmt->get_result();
    if ($campusResult && $row = $campusResult->fetch_assoc()) {
        $userCampus = $row['campus'];
    }
    $stmt->close();

    // Get hostel-level statistics
    $hostels = [];
    $hostelCondition = "";
    $params = [];
    if ($userRole === 'warefare') {
        $hostelCondition = "WHERE h.campus_id = ?";
        $params[] = $userCampus;
    } elseif (isset($_GET['campus_id']) && !empty($_GET['campus_id'])) {
        $campusId = (int)$_GET['campus_id'];
        $hostelCondition = "WHERE h.campus_id = ?";
        $params[] = $campusId;
    }

    $query = "SELECT 
        h.id AS hostel_id,
        h.name AS hostel_name,
        c.name AS campus_name,
        COUNT(DISTINCT r.id) AS total_rooms,
        SUM(r.number_of_beds) AS total_beds,
        SUM(r.number_of_beds) - COUNT(a.id) AS available_beds,
        COUNT(a.id) AS total_applications,
        SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) AS pending_applications,
        SUM(CASE WHEN a.status = 'paid' THEN 1 ELSE 0 END) AS paid_applications,
        SUM(CASE WHEN a.status = 'approved' THEN 1 ELSE 0 END) AS approved_applications
    FROM hostels h
    LEFT JOIN campuses c ON h.campus_id = c.id
    LEFT JOIN rooms r ON r.hostel_id = h.id
    LEFT JOIN applications a ON a.room_id = r.id
    $hostelCondition
    GROUP BY h.id, h.name, c.name
    ORDER BY c.name, h.name";

    $stmt = $connection->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param("i", ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Convert campus name to uppercase
            $row['campus_name'] = strtoupper($row['campus_name']);
            $row['occupied_beds'] = $row['total_beds'] - $row['available_beds'];
            $row['occupancy_rate'] = $row['total_beds'] > 0 ?
                ($row['occupied_beds'] / $row['total_beds']) * 100 : 0;
            $hostels[] = $row;
        }
        echo json_encode($hostels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    } else {
        error_log("Hostel query failed: " . $connection->error);
        echo json_encode(['error' => 'Query failed']);
    }
    // $stmt->close();
    // $connection->close();
    // exit();
}

// Fetch user's campus information
$userCampus = null;
$campusQuery = "SELECT u.campus, c.name as campus_name 
                FROM users u 
                LEFT JOIN campuses c ON u.campus = c.id 
                WHERE u.id = ?";
$stmt = $connection->prepare($campusQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$campusResult = $stmt->get_result();

if ($campusResult && $row = $campusResult->fetch_assoc()) {
    $userCampus = $row['campus'];
    $_SESSION['campus_name'] = $row['campus_name'];
}
$stmt->close();

// Initialize arrays
$hostels = [];
$campuses = [];

// Fetch all campuses for non-warefare users (for dropdown)
if ($userRole !== 'warefare') {
    $campusQuery = "SELECT id, name FROM campuses ORDER BY name";
    $campusResult = $connection->query($campusQuery);
    if ($campusResult) {
        while ($row = $campusResult->fetch_assoc()) {
            $campuses[] = $row;
        }
    } else {
        error_log("Campus query failed: " . $connection->error);
    }
}

// Get initial hostel-level statistics
$hostelCondition = "";
$params = [];
if ($userRole === 'warefare') {
    $hostelCondition = "WHERE h.campus_id = ?";
    $params[] = $userCampus;
} elseif (isset($_GET['campus_id']) && !empty($_GET['campus_id'])) {
    $campusId = (int)$_GET['campus_id'];
    $hostelCondition = "WHERE h.campus_id = ?";
    $params[] = $campusId;
}

$query = "SELECT 
    h.id AS hostel_id,
    h.name AS hostel_name,
    c.name AS campus_name,
    COUNT(DISTINCT r.id) AS total_rooms,
    SUM(r.number_of_beds) AS total_beds,
    SUM(r.number_of_beds) - COUNT(a.id) AS available_beds,
    COUNT(a.id) AS total_applications,
    SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) AS pending_applications,
    SUM(CASE WHEN a.status = 'paid' THEN 1 ELSE 0 END) AS paid_applications,
    SUM(CASE WHEN a.status = 'approved' THEN 1 ELSE 0 END) AS approved_applications
FROM hostels h
LEFT JOIN campuses c ON h.campus_id = c.id
LEFT JOIN rooms r ON r.hostel_id = h.id
LEFT JOIN applications a ON a.room_id = r.id
$hostelCondition
GROUP BY h.id, h.name, c.name
ORDER BY c.name, h.name";

$stmt = $connection->prepare($query);
if (!empty($params)) {
    $stmt->bind_param("i", ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Convert campus name to uppercase
        $row['campus_name'] = strtoupper($row['campus_name']);
        $row['occupied_beds'] = $row['total_beds'] - $row['available_beds'];
        $row['occupancy_rate'] = $row['total_beds'] > 0 ?
            ($row['occupied_beds'] / $row['total_beds']) * 100 : 0;
        $hostels[] = $row;
    }
} else {
    error_log("Hostel query failed: " . $connection->error);
}
// $stmt->close();
// $connection->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel Occupancy Charts - UR-HOSTELS</title>
    <!-- Bootstrap CSS -->
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .chart-container {
            position: relative;
            height: 500px;
            width: 100%;
            min-height: 300px;
            margin-bottom: 20px;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 1px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #2c3e50;
        }
        .pagination-controls {
            display: flex;
            justify-content: center;
            margin: 20px 0;
            flex-wrap: wrap;
            gap: 5px;
        }
        .pagination-btn {
            margin: 0 3px;
            min-width: 35px;
        }
        .chart-legend {
            max-height: 200px;
            overflow-y: auto;
            margin-top: 15px;
            padding: 10px;
            border: 1px solid #eee;
            border-radius: 5px;
        }
        .data-controls {
            margin-bottom: 20px;
        }
        @media (max-width: 768px) {
            .chart-container {
                height: 400px;
            }
        }
    </style>
</head>
<body class="bg-light">
    <!-- <main id="main" class="main"> -->
        <section class="section dashboard">
            <div class="container-fluid py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Hostel Occupancy Charts</h2>
                  
                </div>

                <div class="data-controls">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="itemsPerPage">Items per page:</label>
                                <select id="itemsPerPage" class="form-control">
                                    <option value="5">5</option>
                                    <option value="10" selected>10</option>
                                    <option value="20">20</option>
                                    <option value="50">50</option>
                                    <option value="0">All</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="searchHostel">Search Hostel:</label>
                                <input type="text" id="searchHostel" class="form-control" placeholder="Type to search...">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Hostel Beds Occupancy Numbers Chart -->
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Hostel Beds Occupancy Numbers</h5>
                                <div class="chart-container">
                                    <canvas id="hostelOccupancyNumbersChart"></canvas>
                                </div>
                                <div class="pagination-controls" id="numbersPagination">
                                    <!-- Pagination buttons will be inserted here by JavaScript -->
                                </div>
                                <div class="chart-legend" id="numbersLegend">
                                    <!-- Legend will be inserted here by JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Hostel Beds Occupancy Rates Chart -->
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Hostel Beds Occupancy Rates</h5>
                                <div class="chart-container">
                                    <canvas id="hostelOccupancyRatesChart"></canvas>
                                </div>
                                <div class="pagination-controls" id="ratesPagination">
                                    <!-- Pagination buttons will be inserted here by JavaScript -->
                                </div>
                                <div class="chart-legend" id="ratesLegend">
                                    <!-- Legend will be inserted here by JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <!-- </main> -->

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Configuration
            const config = {
                itemsPerPage: 10,
                currentPage: 1,
                searchTerm: '',
                allHostels: <?php echo json_encode($hostels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
            };

            // Chart instances to allow destruction and recreation
            let numbersChart = null;
            let ratesChart = null;

            // DOM Elements
            const itemsPerPageSelect = document.getElementById('itemsPerPage');
            const searchHostelInput = document.getElementById('searchHostel');
            const numbersPagination = document.getElementById('numbersPagination');
            const ratesPagination = document.getElementById('ratesPagination');
            const numbersLegend = document.getElementById('numbersLegend');
            const ratesLegend = document.getElementById('ratesLegend');

            // Filter and paginate data
            function getPaginatedData() {
                // Filter data based on search term
                let filteredData = [...config.allHostels];
                if (config.searchTerm) {
                    const searchTerm = config.searchTerm.toLowerCase();
                    filteredData = filteredData.filter(hostel => 
                        hostel.hostel_name.toLowerCase().includes(searchTerm) ||
                        hostel.campus_name.toLowerCase().includes(searchTerm)
                    );
                }

                // Calculate pagination
                const totalItems = filteredData.length;
                const totalPages = config.itemsPerPage > 0 ? 
                    Math.ceil(totalItems / config.itemsPerPage) : 1;
                
                // Ensure current page is valid
                if (config.currentPage > totalPages) {
                    config.currentPage = totalPages > 0 ? totalPages : 1;
                }

                // Get current page data
                const startIndex = config.itemsPerPage > 0 ? 
                    (config.currentPage - 1) * config.itemsPerPage : 0;
                const endIndex = config.itemsPerPage > 0 ? 
                    startIndex + parseInt(config.itemsPerPage) : filteredData.length;
                
                const paginatedData = filteredData.slice(startIndex, endIndex);

                return {
                    data: paginatedData,
                    pagination: {
                        currentPage: config.currentPage,
                        totalPages: totalPages,
                        totalItems: totalItems,
                        startItem: totalItems > 0 ? startIndex + 1 : 0,
                        endItem: Math.min(endIndex, totalItems)
                    }
                };
            }

            // Create pagination controls
            function createPagination(pagination, onClickHandler) {
                const { currentPage, totalPages } = pagination;
                const paginationContainer = document.createElement('div');
                paginationContainer.className = 'btn-group';

                // Previous button
                const prevBtn = document.createElement('button');
                prevBtn.className = 'btn btn-outline-secondary pagination-btn';
                prevBtn.innerHTML = '&laquo;';
                prevBtn.disabled = currentPage === 1;
                prevBtn.onclick = () => {
                    if (currentPage > 1) {
                        config.currentPage = currentPage - 1;
                        updateChartsWithPagination();
                    }
                };
                paginationContainer.appendChild(prevBtn);

                // Page buttons
                const maxVisiblePages = 5;
                let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
                let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
                
                if (endPage - startPage < maxVisiblePages - 1) {
                    startPage = Math.max(1, endPage - maxVisiblePages + 1);
                }

                // First page
                if (startPage > 1) {
                    const firstPageBtn = document.createElement('button');
                    firstPageBtn.className = 'btn btn-outline-secondary pagination-btn';
                    firstPageBtn.textContent = '1';
                    firstPageBtn.onclick = () => {
                        config.currentPage = 1;
                        updateChartsWithPagination();
                    };
                    paginationContainer.appendChild(firstPageBtn);

                    if (startPage > 2) {
                        const ellipsis = document.createElement('button');
                        ellipsis.className = 'btn btn-outline-secondary pagination-btn';
                        ellipsis.textContent = '...';
                        ellipsis.disabled = true;
                        paginationContainer.appendChild(ellipsis);
                    }
                }

                // Page numbers
                for (let i = startPage; i <= endPage; i++) {
                    const pageBtn = document.createElement('button');
                    pageBtn.className = `btn ${i === currentPage ? 'btn-primary' : 'btn-outline-secondary'} pagination-btn`;
                    pageBtn.textContent = i;
                    if (i !== currentPage) {
                        pageBtn.onclick = ((page) => {
                            return () => {
                                config.currentPage = page;
                                updateChartsWithPagination();
                            };
                        })(i);
                    }
                    paginationContainer.appendChild(pageBtn);
                }

                // Last page
                if (endPage < totalPages) {
                    if (endPage < totalPages - 1) {
                        const ellipsis = document.createElement('button');
                        ellipsis.className = 'btn btn-outline-secondary pagination-btn';
                        ellipsis.textContent = '...';
                        ellipsis.disabled = true;
                        paginationContainer.appendChild(ellipsis);
                    }

                    const lastPageBtn = document.createElement('button');
                    lastPageBtn.className = 'btn btn-outline-secondary pagination-btn';
                    lastPageBtn.textContent = totalPages;
                    lastPageBtn.onclick = () => {
                        config.currentPage = totalPages;
                        updateChartsWithPagination();
                    };
                    paginationContainer.appendChild(lastPageBtn);
                }

                // Next button
                const nextBtn = document.createElement('button');
                nextBtn.className = 'btn btn-outline-secondary pagination-btn';
                nextBtn.innerHTML = '&raquo;';
                nextBtn.disabled = currentPage === totalPages || totalPages === 0;
                nextBtn.onclick = () => {
                    if (currentPage < totalPages) {
                        config.currentPage = currentPage + 1;
                        updateChartsWithPagination();
                    }
                };
                paginationContainer.appendChild(nextBtn);

                return paginationContainer;
            }

            // Update charts with pagination
            function updateChartsWithPagination() {
                const { data, pagination } = getPaginatedData();
                updateCharts(data, pagination);
            }

            // Function to update charts
            function updateCharts(hostelsData, pagination) {
                // Update pagination info
                if (pagination) {
                    // Update pagination controls
                    numbersPagination.innerHTML = '';
                    ratesPagination.innerHTML = '';
                    
                    if (pagination.totalPages > 1) {
                        numbersPagination.appendChild(createPagination(pagination));
                        ratesPagination.appendChild(createPagination(pagination));
                        
                        // Show page info
                        const pageInfo = document.createElement('div');
                        pageInfo.className = 'text-center mt-2';
                        pageInfo.textContent = `Showing ${pagination.startItem} to ${pagination.endItem} of ${pagination.totalItems} entries`;
                        
                        numbersPagination.parentNode.insertBefore(pageInfo.cloneNode(true), numbersPagination.nextSibling);
                        ratesPagination.parentNode.insertBefore(pageInfo.cloneNode(true), ratesPagination.nextSibling);
                    } else {
                        const noPagination = document.createElement('div');
                        noPagination.className = 'text-center';
                        noPagination.textContent = `Showing all ${pagination.totalItems} entries`;
                        numbersPagination.parentNode.insertBefore(noPagination.cloneNode(true), numbersPagination.nextSibling);
                        ratesPagination.parentNode.insertBefore(noPagination.cloneNode(true), ratesPagination.nextSibling);
                    }
                }

                // Destroy existing charts
                if (numbersChart) {
                    numbersChart.destroy();
                }
                if (ratesChart) {
                    ratesChart.destroy();
                }

                // Hostel Beds Occupancy Numbers Chart (Stacked Bar)
                const numbersCanvas = document.getElementById('hostelOccupancyNumbersChart');
                if (numbersCanvas && Array.isArray(hostelsData) && hostelsData.length > 0) {
                    // Clear previous content
                    numbersCanvas.parentElement.innerHTML = '<canvas id="hostelOccupancyNumbersChart"></canvas>';
                    const newNumbersCanvas = document.getElementById('hostelOccupancyNumbersChart');
                    
                    // Update legend
                    numbersLegend.innerHTML = '';
                    numbersLegend.appendChild(createLegend(hostelsData, 'numbers'));
                    
                    numbersChart = new Chart(newNumbersCanvas, {
                        type: 'bar',
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y',
                            plugins: {
                                legend: {
                                    display: false // We're using custom legend
                                },
                                tooltip: {
                                    mode: 'index',
                                    intersect: false
                                },
                                datalabels: {
                                    display: false
                                }
                            },
                            scales: {
                                x: {
                                    stacked: true,
                                    title: {
                                        display: true,
                                        text: 'Number of Beds'
                                    }
                                },
                                y: {
                                    stacked: true,
                                    ticks: {
                                        autoSkip: false,
                                        maxRotation: 45,
                                        minRotation: 45
                                    }
                                }
                            },
                            animation: {
                                duration: 1000,
                                easing: 'easeInOutQuart'
                            },
                            layout: {
                                padding: {
                                    left: 10,
                                    right: 10,
                                    top: 10,
                                    bottom: 10
                                }
                            },
                            barPercentage: 0.8,
                            categoryPercentage: 0.8
                        },
                        data: {
                            // Format labels with hostel and campus name
                            labels: hostelsData.map(h => {
                                const hostelName = h.hostel_name.length > 20 ? 
                                    h.hostel_name.substring(0, 17) + '...' : h.hostel_name;
                                return `${hostelName} (${h.campus_name})`;
                            }),
                            datasets: [
                                {
                                    label: 'Occupied Beds',
                                    data: hostelsData.map(h => h.occupied_beds || 0),
                                    backgroundColor: hostelsData.map((_, i) => getChartColor(i, 'bar')),
                                    borderColor: hostelsData.map((_, i) => {
                                        const color = getChartColor(i, 'bar');
                                        return color.replace('0.7', '1');
                                    }),
                                    borderWidth: 1
                                },
                                {
                                    label: 'Available Beds',
                                    data: hostelsData.map(h => h.available_beds || 0),
                                    backgroundColor: hostelsData.map((_, i) => getChartColor(i + 1, 'bar')),
                                    borderColor: hostelsData.map((_, i) => {
                                        const color = getChartColor(i + 1, 'bar');
                                        return color.replace('0.7', '1');
                                    }),
                                    borderWidth: 1
                                }
                            ]
                        }
                    });
                } else {
                    newNumbersCanvas.parentElement.innerHTML = '<div class="alert alert-info">No hostel data available for occupancy numbers.</div>';
                }
                
                // Hostel Beds Occupancy Rates Chart (Doughnut)
                const ratesCanvas = document.getElementById('hostelOccupancyRatesChart');
                if (ratesCanvas) {
                    // Clear previous content
                    ratesCanvas.parentElement.innerHTML = '<canvas id="hostelOccupancyRatesChart"></canvas>';
                    const newRatesCanvas = document.getElementById('hostelOccupancyRatesChart');
                    
                    // Update legend
                    ratesLegend.innerHTML = '';
                    ratesLegend.appendChild(createLegend(hostelsData, 'rates'));
                    
                    ratesChart = new Chart(newRatesCanvas, {
                        type: 'doughnut',
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '60%',
                            plugins: {
                                legend: {
                                    display: false // We're using custom legend
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            const label = context.label || '';
                                            const value = context.raw || 0;
                                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                            const percentage = Math.round((value / total) * 100);
                                            return `${label}: ${value.toFixed(1)}% (${percentage}% of total)`;
                                        }
                                    }
                                }
                            },
                            animation: {
                                animateScale: true,
                                animateRotate: true
                            },
                            layout: {
                                padding: 20
                            }
                        },
                        data: {
                            // Format labels with hostel and campus name
                            labels: hostelsData.map(h => h.hostel_name + ' (' + h.campus_name + ')'),
                            datasets: [{
                                label: 'Occupancy Rate %',
                                data: hostelsData.map(h => h.occupancy_rate),
                                backgroundColor: hostelsData.map((_, i) => getChartColor(i, 'doughnut')),
                                borderColor: hostelsData.map((_, i) => {
                                    const color = getChartColor(i, 'doughnut');
                                    return color.replace('0.7', '1');
                                }),
                                borderWidth: 1
                            }]
                        }
                    });
                } else {
                    newRatesCanvas.parentElement.innerHTML = '<div class="alert alert-info">No hostel data available for occupancy rates.</div>';
                }
            }

            // Event listeners
            itemsPerPageSelect.addEventListener('change', function() {
                config.itemsPerPage = parseInt(this.value);
                config.currentPage = 1; // Reset to first page
                updateChartsWithPagination();
            });

            // Debounce search input
            let searchTimeout;
            searchHostelInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    config.searchTerm = this.value.trim();
                    config.currentPage = 1; // Reset to first page on search
                    updateChartsWithPagination();
                }, 300);
            });

            // Handle window resize for better chart responsiveness
            let resizeTimer;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(() => {
                    if (numbersChart || ratesChart) {
                        updateChartsWithPagination();
                    }
                }, 250);
            });

            // Function to create legend HTML
            function createLegend(hostelsData, type) {
                const legendContainer = document.createElement('div');
                legendContainer.className = 'legend-items';
                
                hostelsData.forEach((hostel, index) => {
                    const legendItem = document.createElement('div');
                    legendItem.className = 'd-flex align-items-center mb-2';
                    
                    const colorBox = document.createElement('span');
                    colorBox.className = 'mr-2';
                    colorBox.style.display = 'inline-block';
                    colorBox.style.width = '15px';
                    colorBox.style.height = '15px';
                    colorBox.style.backgroundColor = getChartColor(index, type === 'numbers' ? 'bar' : 'doughnut');
                    colorBox.style.border = '1px solid #ddd';
                    
                    const label = document.createElement('span');
                    const occupied = type === 'numbers' ? 
                        `${hostel.occupied_beds} of ${hostel.total_beds}` : 
                        `${hostel.occupancy_rate.toFixed(1)}%`;
                    label.textContent = `${hostel.hostel_name} (${hostel.campus_name}): ${occupied}`;
                    
                    legendItem.appendChild(colorBox);
                    legendItem.appendChild(label);
                    legendContainer.appendChild(legendItem);
                });
                
                return legendContainer;
            }
            
            // Helper function to get chart colors
            function getChartColor(index, type) {
                const colors = {
                    bar: [
                        'rgba(54, 162, 235, 0.7)',  // Blue
                        'rgba(255, 99, 132, 0.7)',  // Red
                        'rgba(75, 192, 192, 0.7)', // Teal
                        'rgba(255, 206, 86, 0.7)',  // Yellow
                        'rgba(153, 102, 255, 0.7)', // Purple
                        'rgba(255, 159, 64, 0.7)',  // Orange
                        'rgba(199, 199, 199, 0.7)', // Gray
                        'rgba(83, 102, 255, 0.7)',  // Indigo
                        'rgba(40, 167, 69, 0.7)',   // Green
                        'rgba(220, 53, 69, 0.7)'    // Red
                    ],
                    doughnut: [
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(255, 206, 86, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(153, 102, 255, 0.7)',
                        'rgba(255, 159, 64, 0.7)',
                        'rgba(199, 199, 199, 0.7)',
                        'rgba(83, 102, 255, 0.7)',
                        'rgba(40, 167, 69, 0.7)',
                        'rgba(220, 53, 69, 0.7)'
                    ]
                };
                
                const colorSet = colors[type] || colors.bar;
                return colorSet[index % colorSet.length];
            }

            // Initial chart rendering
            updateChartsWithPagination();

            // Campus filter for non-warefare users
            const campusSelect = document.getElementById('campusSelect');
            if (campusSelect) {
                campusSelect.addEventListener('change', function() {
                    const campusId = this.value;
                    fetch(`hostel_occupancy_charts.php?ajax=1${campusId ? '&campus_id=' + campusId : ''}`)
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Network response was not ok');
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data.error) {
                                console.error('Error fetching data:', data.error);
                                updateCharts([]);
                            } else {
                                console.log('Fetched hostels:', data);
                                updateCharts(data);
                            }
                        })
                        .catch(error => {
                            console.error('Fetch error:', error);
                            updateCharts([]);
                        });
                });
            }
        });
    </script>

    <!-- Vendor JS Files -->
    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>