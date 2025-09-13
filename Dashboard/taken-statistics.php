<?php
require_once 'connection.php';

// Fetch campuses
$campusQuery = "SELECT id, name FROM campuses";
$campusResult = mysqli_query($connection, $campusQuery);

$campusData = [];

while ($campus = mysqli_fetch_assoc($campusResult)) {
    $campusId = $campus['id'];

    // Fetch hostels in campus
    $hostelQuery = "SELECT id, name FROM hostels WHERE campus_id = $campusId";
    $hostelResult = mysqli_query($connection, $hostelQuery);
    $hostels = [];
    $totalBeds = 0;
    $occupiedBeds = 0;
    $pendingBeds = 0;
    $remainingBeds = 0;

    while ($hostel = mysqli_fetch_assoc($hostelResult)) {
        $hostelId = $hostel['id'];

        // Fetch rooms
        $roomQuery = "SELECT id, number_of_beds FROM rooms WHERE hostel_id = $hostelId";
        $roomResult = mysqli_query($connection, $roomQuery);
        foreach ($roomResult as $room) {
            $totalBeds += (int)$room['number_of_beds'];

            // Applications for room
            $appQuery = "SELECT status FROM applications WHERE room_id = ".$room['id'];
            $appResult = mysqli_query($connection, $appQuery);
            foreach ($appResult as $app) {
                if ($app['status'] == 'paid' || $app['status'] == 'approved') $occupiedBeds++;
                if ($app['status'] == 'pending') $pendingBeds++;
            }
        }
    }

    $remainingBeds = $totalBeds - $occupiedBeds;

    $campusData[] = [
        'id' => $campusId,
        'name' => $campus['name'],
        'totalBeds' => $totalBeds,
        'occupiedBeds' => $occupiedBeds,
        'pendingBeds' => $pendingBeds,
        'remainingBeds' => $remainingBeds
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Campus Bed & Application Statistics</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<style>
body { 
    background: #f8f9fa; 
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}
.chart-container {
    position: relative;
    height: 600px;
    width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
    background: white;
    border-radius: 8px;
    box-shadow: 0 0 15px rgba(0,0,0,0.1);
    padding: 20px;
    margin-bottom: 30px;
}
.title-text {
    background: linear-gradient(135deg, #172d50 0%, #2c3e50 100%);
    padding: 15px 20px;
    color: white !important;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}
.table {
    box-shadow: 0 0 10px rgba(0,0,0,0.05);
}
.table thead th {
    background-color: #2c3e50;
    color: white;
    font-weight: 500;
}
.btn-outline-primary {
    color: #2c3e50;
    border-color: #2c3e50;
}
.btn-outline-primary:hover {
    background-color: #2c3e50;
    border-color: #2c3e50;
}
.form-select:focus, .form-control:focus {
    border-color: #2c3e50;
    box-shadow: 0 0 0 0.25rem rgba(44, 62, 80, 0.25);
}
</style>
</head>
<body class="p-4">

<div class="container">
    <h2 class="mb-4 title-text">Campus Bed & Application Statistics</h2>

    <!-- Campus Summary Table -->
    <div class="table-responsive mb-4">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Campus</th>
                    <th>Total Beds</th>
                    <th>Occupied (Paid/Approved)</th>
                    <th>Pending</th>
                    <th>Remaining</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($campusData as $campus): ?>
                    <tr>
                        <td><?= htmlspecialchars($campus['name']) ?></td>
                        <td><?= $campus['totalBeds'] ?></td>
                        <td><?= $campus['occupiedBeds'] ?></td>
                        <td><?= $campus['pendingBeds'] ?></td>
                        <td><?= $campus['remainingBeds'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Campus Filter -->
    <div class="mb-3 d-flex align-items-center">
        <label for="campusFilter" class="form-label me-2"><b>Filter by Campus:</b></label>
        <select class="form-select w-auto" id="campusFilter">
            <option value="all">All Campuses</option>
            <?php foreach ($campusData as $campus): ?>
                <option value="<?= $campus['id'] ?>"><?= strtoupper(htmlspecialchars($campus['name'])) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-primary ms-3" id="downloadChart">Download Chart as PDF</button>
        <button class="btn btn-outline-success ms-2" id="downloadImage">Download Chart as Image</button>
    </div>

    <!-- Chart with Pagination Controls -->
    <div class="chart-container mb-3">
        <canvas id="bedChart"></canvas>
    </div>
    
    <!-- Pagination Controls -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="text-muted" id="pageInfo"></div>
        <div class="d-flex
            <button class="btn btn-outline-primary me-2" id="firstPage" disabled>
                <i class="fas fa-angle-double-left"></i>
            </button>
            <button class="btn btn-outline-primary me-2" id="prevPage" disabled>
                <i class="fas fa-angle-left"></i>
            </button>
            <div class="d-flex align-items-center px-3" id="pageNumbers">
                <!-- Page numbers will be inserted here by JavaScript -->
            </div>
            <button class="btn btn-outline-primary me-2" id="nextPage">
                <i class="fas fa-angle-right"></i>
            </button>
            <button class="btn btn-outline-primary" id="lastPage">
                <i class="fas fa-angle-double-right"></i>
            </button>
            <div class="ms-3">
                <select class="form-select form-select-sm" id="itemsPerPage">
                    <option value="2" selected>2 campuses per page</option>
                    <option value="5">5 campuses per page</option>
                    <option value="10">10 campuses per page</option>
                    <option value="0">Show All Campuses</option>
                </select>
            </div>
        </div>
    </div>
</div>

<script>
// Add Font Awesome for icons
const fontAwesome = document.createElement('link');
fontAwesome.rel = 'stylesheet';
fontAwesome.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css';
document.head.appendChild(fontAwesome);

// Chart data and pagination variables
let campusData = <?= json_encode($campusData) ?>;
let currentPage = 1;
let itemsPerPage = 2; // Default to 2 campuses per page
let totalPages = Math.ceil(campusData.length / itemsPerPage);
let paginatedData = [];

// Helper: calculate percentage
function calculatePercent(value, total) {
    return total ? ((value / total) * 100).toFixed(1) + '%' : '0%';
}

// Filter out datasets with zero values
function filterZeros(data) {
    return data.map(c => c > 0 ? c : null);
}

const ctx = document.getElementById('bedChart').getContext('2d');
let bedChart; // Declare the chart variable without initializing it yet

// Initialize pagination
function updatePagination() {
    totalPages = itemsPerPage === 0 ? 1 : Math.ceil(campusData.length / itemsPerPage);
    currentPage = Math.min(currentPage, totalPages);
    
    // Update paginated data
    const startIdx = itemsPerPage === 0 ? 0 : (currentPage - 1) * itemsPerPage;
    const endIdx = itemsPerPage === 0 ? campusData.length : startIdx + itemsPerPage;
    paginatedData = campusData.slice(startIdx, endIdx);
    
    // Update chart
    updateChart();
    
    // Update pagination controls
    updatePaginationControls();
}

function updatePaginationControls() {
    const pageInfo = document.getElementById('pageInfo');
    const pageNumbers = document.getElementById('pageNumbers');
    const firstBtn = document.getElementById('firstPage');
    const prevBtn = document.getElementById('prevPage');
    const nextBtn = document.getElementById('nextPage');
    const lastBtn = document.getElementById('lastPage');
    
    // Update page info
    const startItem = itemsPerPage === 0 ? 1 : (currentPage - 1) * itemsPerPage + 1;
    const endItem = Math.min(itemsPerPage === 0 ? campusData.length : currentPage * itemsPerPage, campusData.length);
    pageInfo.textContent = `Showing ${startItem} to ${endItem} of ${campusData.length} entries`;
    
    // Update page numbers
    pageNumbers.innerHTML = '';
    const maxPagesToShow = 5;
    let startPage = Math.max(1, currentPage - Math.floor(maxPagesToShow / 2));
    let endPage = Math.min(totalPages, startPage + maxPagesToShow - 1);
    
    if (endPage - startPage + 1 < maxPagesToShow) {
        startPage = Math.max(1, endPage - maxPagesToShow + 1);
    }
    
    // Add page numbers
    for (let i = startPage; i <= endPage; i++) {
        const pageBtn = document.createElement('button');
        pageBtn.className = `btn btn-sm ${i === currentPage ? 'btn-primary' : 'btn-outline-primary'} mx-1`;
        pageBtn.textContent = i;
        pageBtn.onclick = () => {
            currentPage = i;
            updatePagination();
        };
        pageNumbers.appendChild(pageBtn);
    }
    
    // Update button states
    firstBtn.disabled = currentPage === 1;
    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === totalPages || totalPages === 0;
    lastBtn.disabled = currentPage === totalPages || totalPages === 0;
}

function updateChart() {
    // Update chart with paginated data
    bedChart.data.labels = paginatedData.map(c => c.name);
    bedChart.data.datasets[0].data = filterZeros(paginatedData.map(c => c.totalBeds));
    bedChart.data.datasets[1].data = filterZeros(paginatedData.map(c => c.occupiedBeds));
    bedChart.data.datasets[2].data = filterZeros(paginatedData.map(c => c.pendingBeds));
    bedChart.data.datasets[3].data = filterZeros(paginatedData.map(c => c.remainingBeds));
    
    // Adjust chart width based on number of items
    const chart = document.querySelector('#bedChart');
    const minWidth = 1000; // Minimum width to maintain readability
    const itemWidth = 150; // Width per item
    const calculatedWidth = Math.max(minWidth, paginatedData.length * itemWidth);
    chart.style.minWidth = calculatedWidth + 'px';
    
    // Update chart
    bedChart.update();
}

// Initialize chart with empty data
bedChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: [],
        datasets: [
            { 
                label: 'Total Beds', 
                data: [], 
                backgroundColor: 'rgba(41, 128, 185, 0.8)',
                borderColor: 'rgba(41, 128, 185, 1)',
                borderWidth: 1
            },
            { 
                label: 'Occupied', 
                data: [], 
                backgroundColor: 'rgba(192, 57, 43, 0.8)',
                borderColor: 'rgba(192, 57, 43, 1)',
                borderWidth: 1
            },
            { 
                label: 'Pending', 
                data: [], 
                backgroundColor: 'rgba(241, 196, 15, 0.8)',
                borderColor: 'rgba(241, 196, 15, 1)',
                borderWidth: 1
            },
            { 
                label: 'Remaining', 
                data: [], 
                backgroundColor: 'rgba(39, 174, 96, 0.8)',
                borderColor: 'rgba(39, 174, 96, 1)',
                borderWidth: 1
            },
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        layout: {
            padding: {
                top: 20,
                right: 20,
                bottom: 80,  // Increased bottom padding for legend
                left: 20
            }
        },
        plugins: {
            legend: {
                position: 'bottom',
                align: 'center',
                labels: {
                    boxWidth: 20,
                    padding: 15,
                    font: {
                        size: 12,
                        weight: 'bold'
                    },
                    generateLabels: function(chart) {
                        const data = chart.data;
                        if (data.labels.length && data.datasets.length) {
                            return chart.data.datasets.map((dataset, i) => ({
                                text: dataset.label,
                                fillStyle: dataset.backgroundColor,
                                strokeStyle: dataset.borderColor,
                                lineWidth: 1,
                                hidden: !chart.isDatasetVisible(i),
                                lineCap: 'round',
                                lineJoin: 'round',
                                borderRadius: 2,
                                datasetIndex: i
                            }));
                        }
                        return [];
                    }
                },
                onClick: function(e, legendItem, legend) {
                    const index = legendItem.datasetIndex;
                    const ci = legend.chart;
                    const meta = ci.getDatasetMeta(index);
                    meta.hidden = meta.hidden === null ? !ci.data.datasets[index].hidden : null;
                    ci.update();
                }
            },
            title: { 
                display: true, 
                text: 'Campus Bed & Application Overview',
                padding: {
                    bottom: 20
                },
                font: {
                    size: 18,
                    weight: '600'
                }
            },
            tooltip: {
                mode: 'index',
                intersect: false,
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleFont: {
                    size: 14,
                    weight: 'bold'
                },
                bodyFont: {
                    size: 13
                },
                padding: 12,
                callbacks: {
                    label: function(context) {
                        let label = context.dataset.label || '';
                        if (label) {
                            label += ': ';
                        }
                        if (context.parsed.y !== null) {
                            const total = paginatedData[context.dataIndex].totalBeds;
                            const percentage = calculatePercent(context.parsed.y, total);
                            label += `${context.parsed.y} (${percentage})`;
                        }
                        return label;
                    }
                }
            },
            datalabels: {
                display: function(context) {
                    return context.dataset.data[context.dataIndex] > 0 && 
                           context.dataset.data[context.dataIndex] > (Math.max(...context.dataset.data) * 0.05);
                },
                color: '#2c3e50',
                anchor: 'end',
                align: 'end',
                offset: 3,
                font: { 
                    weight: 'bold',
                    size: 10 
                },
                formatter: (value, context) => {
                    if(value === null) return '';
                    const total = paginatedData[context.dataIndex].totalBeds;
                    const percentage = calculatePercent(value, total);
                    return `${value} (${percentage})`;
                }
            }
        },
        scales: { 
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    maxRotation: 45,
                    minRotation: 45,
                    autoSkip: false,
                    padding: 15,
                    font: {
                        size: 12,
                        weight: 'bold'
                    }
                },
                title: {
                    display: true,
                    text: 'Campus',
                    padding: {top: 10, bottom: 10}
                }
            },
            y: { 
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)'
                },
                ticks: {
                    stepSize: 1,
                    font: {
                        size: 11
                    },
                    precision: 0
                }
            } 
        },
        barPercentage: 0.8,
        categoryPercentage: 0.8,
        animation: {
            duration: 500,
            easing: 'easeOutQuart'
        }
    },
    plugins: [ChartDataLabels]
});

// Initialize pagination
updatePagination();

// Event listeners for pagination controls
document.getElementById('firstPage').addEventListener('click', () => {
    currentPage = 1;
    updatePagination();
});

document.getElementById('prevPage').addEventListener('click', () => {
    if (currentPage > 1) {
        currentPage--;
        updatePagination();
    }
});

document.getElementById('nextPage').addEventListener('click', () => {
    if (currentPage < totalPages) {
        currentPage++;
        updatePagination();
    }
});

document.getElementById('lastPage').addEventListener('click', () => {
    currentPage = totalPages;
    updatePagination();
});

// Items per page change
document.getElementById('itemsPerPage').addEventListener('change', (e) => {
    itemsPerPage = parseInt(e.target.value);
    currentPage = 1; // Reset to first page when changing items per page
    updatePagination();
});

// Campus filter
document.getElementById('campusFilter').addEventListener('change', function() {
    const val = this.value;
    let filtered = val === 'all' ? campusData : campusData.filter(c => c.id == val);

    bedChart.data.labels = filtered.map(c => c.name);
    bedChart.data.datasets[0].data = filterZeros(filtered.map(c => c.totalBeds));
    bedChart.data.datasets[1].data = filterZeros(filtered.map(c => c.occupiedBeds));
    bedChart.data.datasets[2].data = filterZeros(filtered.map(c => c.pendingBeds));
    bedChart.data.datasets[3].data = filterZeros(filtered.map(c => c.remainingBeds));
    bedChart.update();
});

// Download Chart as PDF
document.getElementById('downloadChart').addEventListener('click', function() {
    // Store original chart size
    const originalWidth = chart.style.width;
    const originalHeight = chart.style.height;
    const originalMinWidth = chart.style.minWidth;
    
    // Set larger size for better PDF quality
    chart.style.width = '2000px';
    chart.style.height = '1200px';
    chart.style.minWidth = '2000px';
    
    // Force chart resize
    bedChart.resize();
    
    // Wait for chart to render with new size
    setTimeout(() => {
        html2canvas(document.querySelector('#bedChart'), {
            scale: 2, // Higher scale for better quality
            useCORS: true,
            logging: false,
            backgroundColor: '#FFFFFF'
        }).then(canvas => {
            const imgData = canvas.toDataURL('image/png');
            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF({
                orientation: 'landscape',
                unit: 'mm',
                format: 'a4'
            });
            
            // Calculate dimensions to fit A4
            const pageWidth = pdf.internal.pageSize.getWidth();
            const pageHeight = pdf.internal.pageSize.getHeight();
            const ratio = canvas.height / canvas.width;
            let imgWidth = pageWidth - 20; // 10mm margin on each side
            let imgHeight = imgWidth * ratio;
            
            // If height is too large, scale down
            if (imgHeight > pageHeight - 20) {
                imgHeight = pageHeight - 20;
                imgWidth = imgHeight / ratio;
            }
            
            // Center the image on the page
            const x = (pageWidth - imgWidth) / 2;
            const y = (pageHeight - imgHeight) / 2;
            
            pdf.addImage(imgData, 'PNG', x, y, imgWidth, imgHeight);
            pdf.save('campus_statistics.pdf');
            
            // Restore original chart size
            chart.style.width = originalWidth;
            chart.style.height = originalHeight;
            chart.style.minWidth = originalMinWidth;
            bedChart.resize();
        });
    }, 500);
});

// Download Chart as Image
document.getElementById('downloadImage').addEventListener('click', function() {
    const link = document.createElement('a');
    link.href = bedChart.toBase64Image();
    link.download = 'campus_statistics.png';
    link.click();
});
</script>

</body>
</html>
