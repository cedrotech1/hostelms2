<?php
// session_start();

// Check if user is logged in
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
require_once 'connection.php';
if (!$connection) {
    die("Connection failed: " . mysqli_connect_error());
}

// Get user's campus ID
$user_id = mysqli_real_escape_string($connection, $_SESSION['id']);
$query = "SELECT campus FROM users WHERE id = '$user_id'";
$result = mysqli_query($connection, $query);
if (!$result || mysqli_num_rows($result) == 0) {
    die("User not found.");
}
$user = mysqli_fetch_assoc($result);
$campus_id = mysqli_real_escape_string($connection, $user['campus']);

// Pagination settings
$records_per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Search and filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($connection, trim($_GET['search'])) : '';
$gender = isset($_GET['gender']) ? mysqli_real_escape_string($connection, trim($_GET['gender'])) : '';
$yearofstudy = isset($_GET['yearofstudy']) ? mysqli_real_escape_string($connection, trim($_GET['yearofstudy'])) : '';
$disability = isset($_GET['disability']) ? mysqli_real_escape_string($connection, trim($_GET['disability'])) : '';

// Build the query
$query = "
    SELECT w.regnumber, w.hostel_id, w.created_at, w.status, w.rejected_by, w.sleep,
           i.names, i.program, i.yearofstudy, i.gender, i.disability, i.phone, i.email,
           h.name AS hostel_name, r.room_code, c.name AS campus_name,
           u.names as rejected_by_name
    FROM waiting_list w
    JOIN info i ON w.regnumber = i.regnumber
    JOIN hostels h ON w.hostel_id = h.id
    JOIN rooms r ON w.room_id = r.id
    JOIN campuses c ON h.campus_id = c.id
    LEFT JOIN users u ON w.rejected_by = u.id
    WHERE h.campus_id = '$campus_id'
";

// Add search conditions
if ($search) {
    $query .= " AND (i.regnumber LIKE '%$search%' OR i.names LIKE '%$search%' OR i.program LIKE '%$search%')";
}

// Add filter conditions
if ($gender) {
    $query .= " AND i.gender = '$gender'";
}
if ($yearofstudy) {
    $query .= " AND i.yearofstudy = '$yearofstudy'";
}
if ($disability) {
    $query .= " AND i.disability = '$disability'";
}

// Count total records for pagination
$count_query = "SELECT COUNT(*) as total FROM ($query) AS total";
$count_result = mysqli_query($connection, $count_query);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Fetch records for the current page
$query .= " LIMIT $offset, $records_per_page";
$result = mysqli_query($connection, $query);
if (!$result) {
    die("Query failed: " . mysqli_error($connection));
}
$students = [];
while ($row = mysqli_fetch_assoc($result)) {
    $students[] = $row;
}

// Fetch filter options
$genders = [];
$result = mysqli_query($connection, "SELECT DISTINCT gender FROM info WHERE gender IS NOT NULL");
while ($row = mysqli_fetch_assoc($result)) {
    $genders[] = $row['gender'];
}

$years = [];
$result = mysqli_query($connection, "SELECT DISTINCT yearofstudy FROM info WHERE yearofstudy IS NOT NULL");
while ($row = mysqli_fetch_assoc($result)) {
    $years[] = $row['yearofstudy'];
}

$disabilities = [];
$result = mysqli_query($connection, "SELECT DISTINCT disability FROM info WHERE disability IS NOT NULL");
while ($row = mysqli_fetch_assoc($result)) {
    $disabilities[] = $row['disability'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waiting List Students</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto p-6">
        <h1 class="text-2xl font-bold mb-4">Waiting List Students</h1>

        <!-- Search and Filter Form -->
        <div class="mb-6 bg-white p-4 rounded-lg shadow">
            <form method="GET" class="flex flex-wrap gap-4">
                <div class="flex-1 min-w-[200px]">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search by Reg. Number, Name, or Program" 
                           class="w-full p-2 border rounded">
                </div>
                <div class="flex-1 min-w-[150px]">
                    <select name="gender" class="w-full p-2 border rounded">
                        <option value="">All Genders</option>
                        <?php foreach ($genders as $g): ?>
                            <option value="<?php echo htmlspecialchars($g); ?>" <?php echo $gender === $g ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($g); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1 min-w-[150px]">
                    <select name="yearofstudy" class="w-full p-2 border rounded">
                        <option value="">All Years</option>
                        <?php foreach ($years as $y): ?>
                            <option value="<?php echo htmlspecialchars($y); ?>" <?php echo $yearofstudy === $y ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($y); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1 min-w-[150px]">
                    <select name="disability" class="w-full p-2 border rounded">
                        <option value="">All Disability Status</option>
                        <?php foreach ($disabilities as $d): ?>
                            <option value="<?php echo htmlspecialchars($d); ?>" <?php echo $disability === $d ? 'selected' : ''; ?>>
                                <?php if($d == '1') echo 'Yes'; else echo 'No'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="bg-blue-500 text-white p-2 rounded hover:bg-blue-600">Filter</button>
            </form>
        </div>

        <!-- Students Table -->
        <div class="bg-white rounded-lg shadow overflow-x-auto">
            <table class="min-w-full table-auto">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="p-3 text-left">Reg. Number</th>
                        <th class="p-3 text-left">Name</th>
                        <th class="p-3 text-left">Program</th>
                        <th class="p-3 text-left">Status</th>
                        <th class="p-3 text-left">Hostel</th>
                        <th class="p-3 text-left">Room</th>
                        <th class="p-3 text-left">Applied On</th>
                        <th class="p-3 text-left">Actions</th>
                        <th class="p-3 text-left">SLEP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="8" class="p-3 text-center">No students found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $student): ?>
                            <tr class="border-t hover:bg-gray-50">
                                <td class="p-3"><?php echo htmlspecialchars($student['regnumber']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($student['names']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($student['program']); ?></td>
                                <td class="p-3">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?php echo $student['status'] === 'manually' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800'; ?>">
                                        <?php echo ucfirst(htmlspecialchars($student['status'])); ?>
                                    </span>
                                </td>
                                <td class="p-3"><?php echo htmlspecialchars($student['hostel_name']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($student['room_code']); ?></td>
                                <td class="p-3"><?php echo date('Y-m-d H:i', strtotime($student['created_at'])); ?></td>
                                <td class="p-3 flex gap-2">
                                    <button onclick="showStudentDetails('<?php echo htmlspecialchars(json_encode($student), ENT_QUOTES, 'UTF-8'); ?>')"
                                            class="text-blue-600 hover:text-blue-800" title="View Details">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                            <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                                            <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                    <?php 
                                    $regnumber = htmlspecialchars($student['regnumber'], ENT_QUOTES, 'UTF-8');
                                    $hostel_id = isset($student['hostel_id']) ? htmlspecialchars($student['hostel_id'], ENT_QUOTES, 'UTF-8') : '';
                                    ?>
                                    <button onclick="confirmDelete('<?php echo $regnumber; ?>', '<?php echo $hostel_id; ?>')"
                                            class="text-red-600 hover:text-red-800" title="Remove from Waiting List">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </td>
                                <td class="p-3">
                                    <?php if (!empty($student['sleep'])): ?>
                                        <button onclick="showSLEP('<?php echo htmlspecialchars($student['sleep'], ENT_QUOTES); ?>')" 
                                                class="text-green-600 hover:text-green-800" title="View SLEP">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-gray-400">N/A</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="mt-4 flex justify-between items-center">
                <div>
                    Showing <?php echo ($offset + 1); ?> to <?php echo min($offset + $records_per_page, $total_records); ?> of <?php echo $total_records; ?> students
                </div>
                <div class="flex gap-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&gender=<?php echo urlencode($gender); ?>&yearofstudy=<?php echo urlencode($yearofstudy); ?>&disability=<?php echo urlencode($disability); ?>" 
                           class="bg-blue-500 text-white p-2 rounded hover:bg-blue-600">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&gender=<?php echo urlencode($gender); ?>&yearofstudy=<?php echo urlencode($yearofstudy); ?>&disability=<?php echo urlencode($disability); ?>" 
                           class="bg-blue-500 text-white p-2 rounded hover:bg-blue-600">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- SLEP PDF Modal -->
    <div id="slepModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-lg p-6 w-full max-w-[70%] h-[80vh] flex flex-col">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold">SLEP Document</h3>
                <div class="flex items-center gap-4">
                    <a id="downloadSLEP" href="#" class="flex items-center gap-1 text-blue-600 hover:text-blue-800 hover:bg-blue-50 px-2 py-1 rounded" download>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Download</span>
                    </a>
                    <button onclick="document.getElementById('slepModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700 hover:bg-gray-100 p-1 rounded-full">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
            <div class="flex-1 overflow-hidden border rounded-lg bg-gray-50">
                <iframe id="slepPdfViewer" class="w-full h-full" frameborder="0"></iframe>
            </div>
        </div>
    </div>

    <!-- Student Details Modal -->
    <div id="studentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold">Student Details</h3>
                <button onclick="document.getElementById('studentModal').classList.add('hidden')" 
                        class="text-gray-500 hover:text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div id="studentDetails" class="space-y-4">
                <!-- Details will be populated by JavaScript -->
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 max-w-md w-full">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold">Confirm Deletion</h3>
                <button onclick="document.getElementById('confirmModal').classList.add('hidden')" 
                        class="text-gray-500 hover:text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <p class="mb-6">Are you sure you want to remove this student from the waiting list?</p>
            <div class="flex justify-end gap-3">
                <button onclick="document.getElementById('confirmModal').classList.add('hidden')" 
                        class="px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50">
                    Cancel
                </button>
                <button id="confirmDeleteBtn" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                    Delete
                </button>
            </div>
        </div>
    </div>

    <script>
        let currentRegNumber = '';
        let currentHostelId = '';

        // Function to show delete confirmation modal
        function confirmDelete(regnumber, hostelId) {
            currentRegNumber = regnumber;
            currentHostelId = hostelId;
            document.getElementById('confirmModal').classList.remove('hidden');
            document.getElementById('confirmModal').classList.add('flex');
        }

        // Set up delete button handler
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            deleteFromWaitingList(currentRegNumber, currentHostelId);
        });

        // Function to delete from waiting list
        function deleteFromWaitingList(regnumber, hostelId) {
            fetch('update_application.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=delete_waiting&regnumber=${encodeURIComponent(regnumber)}&hostel_id=${encodeURIComponent(hostelId)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Close modal and reload the page
                    document.getElementById('confirmModal').classList.add('hidden');
                    window.location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to delete'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while processing your request.');
            });
        }

        // Function to show student details in modal
        function showStudentDetails(student) {
            try {
                const details = JSON.parse(student);
                const modal = document.getElementById('studentModal');
                const detailsContainer = document.getElementById('studentDetails');
                
                // Format the details HTML
                detailsContainer.innerHTML = `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <p><strong>Registration Number:</strong> ${details.regnumber || 'N/A'}</p>
                            <p><strong>Full Name:</strong> ${details.names || 'N/A'}</p>
                            <p><strong>Program:</strong> ${details.program || 'N/A'}</p>
                            <p><strong>Year of Study:</strong> ${details.yearofstudy || 'N/A'}</p>
                            <p><strong>Gender:</strong> ${details.gender || 'N/A'}</p>
                            <p><strong>Disability:</strong> ${details.disability == '1' ? 'Yes' : 'No'}</p>
                        </div>
                        <div class="space-y-2">
                            <p><strong>Hostel:</strong> ${details.hostel_name || 'N/A'}</p>
                            <p><strong>Room:</strong> ${details.room_code || 'N/A'}</p>
                            <p><strong>Campus:</strong> ${details.campus_name || 'N/A'}</p>
                            <p><strong>Status:</strong> 
                                <span class="px-2 py-1 text-xs rounded-full 
                                    ${details.status === 'manually' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800'}">
                                    ${details.status ? details.status.charAt(0).toUpperCase() + details.status.slice(1) : 'N/A'}
                                </span>
                            </p>
                            <p><strong>Rejected By:</strong> ${details.rejected_by_name || 'N/A'}</p>
                            <p><strong>Applied On:</strong> ${new Date(details.created_at).toLocaleString() || 'N/A'}</p>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t">
                        <h4 class="font-semibold mb-2">Contact Information</h4>
                        <p><strong>Phone:</strong> ${details.phone || 'N/A'}</p>
                        <p><strong>Email:</strong> ${details.email || 'N/A'}</p>
                    </div>
                `;
                
                // Show the modal
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                
            } catch (error) {
                console.error('Error parsing student data:', error);
                alert('Error loading student details');
            }
        }
        
        // Close modal when clicking outside the content
        document.getElementById('studentModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
                this.classList.remove('flex');
            }
        });

        // Function to show SLEP PDF in modal
        function showSLEP(filename) {
            const modal = document.getElementById('slepModal');
            const pdfViewer = document.getElementById('slepPdfViewer');
            const downloadLink = document.getElementById('downloadSLEP');
            
            // Set the PDF source
            const pdfUrl = '../Students/uploads/receipts/' + encodeURIComponent(filename);
            pdfViewer.src = pdfUrl + '#toolbar=1&navpanes=1&zoom=fit';
            downloadLink.href = pdfUrl;
            
            // Show the modal
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            
            // Close modal when clicking outside the content
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    pdfViewer.src = '';
                }
            });
        }
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            const modal = document.getElementById('slepModal');
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.getElementById('slepPdfViewer').src = '';
            }
        });
        
        // Client-side search input handling (optional for instant feedback)
        document.querySelector('input[name="search"]').addEventListener('input', function() {
            this.value = this.value.trim();
        });
    </script>
</body>
</html>