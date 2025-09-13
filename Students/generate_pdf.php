<?php
// Start session and include database connection
session_start();
include 'connection.php';

// Check if user is logged in
if (!isset($_SESSION['student_regnumber'])) {
    die('Access denied. Please log in first.');
}

// Function to generate PDF content
function generatePDF($data) {
    // Start output buffering
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>UNIVERSITY OF RWANDA - HOSTEL FORM</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 11pt; line-height: 1.4; margin: 0; padding: 20px; }
            .header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #000; padding-bottom: 10px; }
            .header h1 { font-size: 14pt; margin: 0 0 5px 0; text-transform: uppercase; }
            .header p { font-size: 11pt; margin: 0; }
            .form-section { margin-bottom: 20px; page-break-inside: avoid; }
            .form-title { font-size: 14pt; font-weight: bold; text-align: center; text-decoration: underline; margin: 15px 0; }
            .field { display: flex; margin-bottom: 15px; }
            .field-label { width: 60%; font-weight: bold; }
            .field-value { flex: 1; border-bottom: 1px solid #000; min-height: 18px; }
            .article { margin-bottom: 10px; text-align: justify; }
            .article-title { font-weight: bold; margin-bottom: 5px; }
            .signature-section { margin-top: 30px; display: flex; justify-content: space-between; }
            .signature-box { width: 45%; text-align: center; }
            .signature-line { border-top: 1px solid #000; width: 80%; margin: 40px auto 0; }
            .photo-placeholder { float: right; width: 35mm; height: 45mm; border: 1px solid #000; margin: 0 0 10px 15px; padding: 5px; text-align: center; font-size: 10pt; }
            .page-break { page-break-before: always; }
            .text-center { text-align: center; }
            .text-underline { text-decoration: underline; }
            .text-bold { font-weight: bold; }
            @page { size: A4; margin: 0; }
            @media print {
                body { padding: 20px; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>UNIVERSITY OF RWANDA</h1>
            <p>STUDENT WELFARE UNNARUYE CAMPUS</p>
        </div>
        
        <div class="form-title">STUDENT'S HOSTEL FORM</div>
        
        <!-- Student Photo Placeholder -->
        <div class="photo-placeholder">
            STUDENT'S PHOTO<br>
            2X2
        </div>
        
        <!-- Section I: Identification of Occupant -->
        <div class="form-section">
            <div class="text-center text-underline text-bold">I. IDENTIFICATION OF OCCUPANT</div>
            
            <div class="field">
                <div class="field-label">Name and Surname:</div>
                <div class="field-value"><?php echo htmlspecialchars($data['names']); ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Class/Year of Study:</div>
                <div class="field-value"><?php echo htmlspecialchars($data['yearofstudy'] ?? ''); ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Registration number:</div>
                <div class="field-value"><?php echo htmlspecialchars($data['regnumber'] ?? ''); ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Hostel Name:</div>
                <div class="field-value"><?php echo htmlspecialchars(($data['hostel_name'] ?? '') . ' ' . ($data['building_code'] ?? '')); ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Room number:</div>
                <div class="field-value"><?php echo htmlspecialchars($data['room_code'] ?? ''); ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Telephone no:</div>
                <div class="field-value"><?php echo htmlspecialchars($data['phone'] ?? ''); ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Email:</div>
                <div class="field-value"><?php echo htmlspecialchars($data['email'] ?? ''); ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Gender:</div>
                <div class="field-value"><?php echo htmlspecialchars($data['gender'] ?? ''); ?></div>
            </div>
        </div>
        
        <!-- Section II: Equipment in the Room -->
        <div class="form-section">
            <div class="text-center text-underline text-bold">II. EQUIPMENTS IN THE ROOM</div>
            <div class="field">
                <div class="field-value" style="min-height: 60px;"></div>
            </div>
            
            <div class="text-center text-underline text-bold" style="margin-top: 40px;">CONTROL ON EXIT</div>
            
            <div class="field" style="margin-top: 20px;">
                <div class="field-label">Name of the occupant:</div>
                <div class="field-value"></div>
            </div>
            
            <div class="field">
                <div class="field-label">Date and signature:</div>
                <div class="field-value"></div>
            </div>
            
            <div class="field">
                <div class="field-label">Name warden officer:</div>
                <div class="field-value"></div>
            </div>
            
            <div class="field">
                <div class="field-label">Date and signature:</div>
                <div class="field-value"><?php echo date('d/m/Y'); ?></div>
            </div>
            
            <div class="text-right" style="margin-top: 20px;">
                Page 1 of 2
            </div>
        </div>
        
        <div class="page-break"></div>
        
        <div class="header">
            <h1>UNIVERSITY OF RWANDA</h1>
            <p>STUDENT WELFARE UNNARUYE CAMPUS</p>
        </div>
        
        <!-- Section III: Articles within the Contract -->
        <div class="form-section">
            <div class="text-center text-underline text-bold">III. ARTICLES WITHIN THE CONTRACT</div>
            
            <div class="article">
                <div class="article-title">Article 1:</div>
                <div>UR accept to accommodate the student <u><?php echo htmlspecialchars($data['names']); ?></u> in the hostel.</div>
            </div>
            
            <!-- Other articles would go here -->
            
            <div class="article">
                <div class="text-bold">Remarks:</div>
                <ul style="margin: 5px 0; padding-left: 20px;">
                    <li>No overnight guest is allowed in a student's room. No person of opposite sex either guest or otherwise shall be permitted to stay overnight in any part of hostel.</li>
                    <li>Sleeping by two students on one bed is totally prohibited.</li>
                </ul>
            </div>
            
            <div class="signature-section">
                <div class="signature-box">
                    <div>Date: <?php echo date('d/m/Y'); ?></div>
                    <div class="signature-line"></div>
                    <div>Student Accommodated</div>
                    <div>(Signature)</div>
                </div>
                
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div>Warden Officer (Signature)</div>
                </div>
            </div>
            
            <div class="text-right" style="margin-top: 20px;">
                Page 2 of 2
            </div>
        </div>
        

        
        <script>
            // Remove auto-print functionality
        </script>
    </body>
    </html>
    <?php
    // Get the HTML content
    $html = ob_get_clean();
    
    // Output the HTML with print controls
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>Print Preview - University of Rwanda Hostel Form</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .print-controls {
                background: #f5f5f5;
                padding: 15px;
                margin-bottom: 20px;
                border-radius: 5px;
                display: flex;
                justify-content: center;
                gap: 15px;
                flex-wrap: wrap;
            }
            .print-btn {
                padding: 10px 20px;
                background: #007bff;
                color: white;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-size: 16px;
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }
            .print-btn:hover {
                background: #0056b3;
            }
            .close-btn {
                padding: 10px 20px;
                background: #dc3545;
                color: white;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-size: 16px;
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }
            .close-btn:hover {
                background: #c82333;
            }
            .preview-container {
                max-width: 210mm;
                margin: 0 auto;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            @media print {
                .print-controls { display: none; }
                body { margin: 0; }
            }
        </style>
    </head>
    <body>
        <div class="print-controls">
            <button onclick="window.print()" class="print-btn">
                <span>🖨️</span> Print Form
            </button>
            <button onclick="window.close()" class="close-btn">
                <span>✕</span> Close Window
            </button>
        </div>
        <div class="preview-container">' . $html . '</div>
        <script>
            // Show a message when printing is done
            window.onafterprint = function() {
                // Optional: Add any post-print actions here
            };
        </script>
    </body>
    </html>';
    exit;
}

// Get student data
$regnumber = $_SESSION['student_regnumber'];
$query = "
    SELECT 
        i.*,
        c.name AS campus_name,
        h.name AS hostel_name, h.building_code, h.othernames,
        r.room_code,
        a.ReceptNumber, a.Date_of_payment, a.status
    FROM info i
    LEFT JOIN campuses c ON i.campus = c.id
    LEFT JOIN applications a ON i.regnumber = a.regnumber
    LEFT JOIN rooms r ON a.room_id = r.id
    LEFT JOIN hostels h ON r.hostel_id = h.id
    WHERE i.regnumber = ? AND a.status IN ('paid', 'approved')";

$stmt = $connection->prepare($query);
$stmt->bind_param("s", $regnumber);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die('No student data found or application not approved.');
}

// Handle null values
$disability = empty($data['disability']) ? 'None' : $data['disability'];
$othernames = empty($data['othernames']) ? 'None' : $data['othernames'];

// Escape data for HTML output
$escaped_data = array_map('htmlspecialchars', $data);
$escaped_data['disability'] = htmlspecialchars($disability);
$escaped_data['othernames'] = htmlspecialchars($othernames);

// Start output buffering
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>UNIVERSITY OF RWANDA - HOSTEL FORM</title>
    <style>
        @page {
            size: A4;
            margin: 0;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .container {
            width: 100%;
            max-width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 10mm 20mm;
            box-sizing: border-box;
            background: #fff;
            position: relative;
        }
        .header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .header h1 {
            font-size: 14pt;
            margin: 0 0 5px 0;
            text-transform: uppercase;
        }
        .header p {
            font-size: 11pt;
            margin: 0;
        }
        .form-section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .form-title {
            font-size: 14pt;
            font-weight: bold;
            text-align: center;
            text-decoration: underline;
            margin: 15px 0;
        }
        .field {
            display: flex;
            margin-bottom: 8px;
            align-items: flex-start;
        }
        .field-label {
            width: 60%;
            margin-right: 10px;
        }
        .field-value {
            flex: 1;
            border-bottom: 1px solid #000;
            min-height: 20px;
            padding: 0 5px;
        }
        .article {
            margin-bottom: 10px;
            text-align: justify;
        }
        .article-title {
            font-weight: bold;
            margin-bottom: 5px;
        }
        .signature-section {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
        }
        .signature-box {
            width: 45%;
            text-align: center;
        }
        .signature-line {
            border-top: 1px solid #000;
            width: 80%;
            margin: 0 auto;
            margin-top: 40px;
        }
        .photo-placeholder {
            float: right;
            width: 35mm;
            height: 45mm;
            border: 1px solid #000;
            margin: 0 0 10px 15px;
            padding: 5px;
            text-align: center;
            font-size: 10pt;
        }
        .page-break {
            page-break-before: always;
        }
        .text-center {
            text-align: center;
        }
        .text-underline {
            text-decoration: underline;
        }
        .text-bold {
            font-weight: bold;
        }
        .italic {
            font-style: italic;
        }
        @media print {
            body {
                padding: 0;
                margin: 0;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .container {
                padding: 10mm 20mm !important;
                margin: 0 !important;
                box-shadow: none;
                border: none;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
    <script>
        // Auto-print when the page loads
        window.onload = function() {
            // Set a small delay to ensure all content is loaded
            setTimeout(function() {
                window.print();
                // Optional: Close the window after printing
                // window.onafterprint = function() {
                //     window.close();
                // };
            }, 500);
        };
    </script>
</head>
<body>
    <div class="container" id="form-content">
        <!-- Page 1 -->
        <div class="header">
            <h1>UNIVERSITY OF RWANDA</h1>
            <p>STUDENT WELFARE UNNARUYE CAMPUS</p>
        </div>
        
        <div class="form-title">STUDENT'S HOSTEL FORM</div>
        
        <!-- Student Photo Placeholder -->
        <div class="photo-placeholder">
            STUDENT'S PHOTO<br>
            2X2
        </div>
        
        <!-- Section I: Identification of Occupant -->
        <div class="form-section">
            <div class="text-center text-underline text-bold">I. IDENTIFICATION OF OCCUPANT</div>
            
            <div class="field">
                <div class="field-label">Name and Surname:</div>
                <div class="field-value"><?php echo $escaped_data['names']; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Class:</div>
                <div class="field-value"><?php echo $escaped_data['class'] ?? ''; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Registration number:</div>
                <div class="field-value"><?php echo $escaped_data['regnumber']; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Hostel Name:</div>
                <div class="field-value"><?php echo ($escaped_data['hostel_name'] ?? '') . ' ' . ($escaped_data['building_code'] ?? ''); ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Room number:</div>
                <div class="field-value"><?php echo $escaped_data['room_code'] ?? ''; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Telephone no:</div>
                <div class="field-value"><?php echo $escaped_data['phone'] ?? ''; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Parent/guardian/emergency name and phone number:</div>
                <div class="field-value"><?php echo ($escaped_data['parent_name'] ?? '') . ' - ' . ($escaped_data['parent_phone'] ?? ''); ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Private or government sponsored student:</div>
                <div class="field-value"><?php echo $escaped_data['sponsorship'] ?? 'N/A'; ?></div>
            </div>
        </div>
        
        <!-- Section II: Equipment in the Room -->
        <div class="form-section">
            <div class="text-center text-underline text-bold">II. EQUIPMENTS IN THE ROOM</div>
            <div class="field">
                <div class="field-value" style="min-height: 60px;"></div>
            </div>
            
            <div class="text-center text-underline text-bold" style="margin-top: 40px;">CONTROL ON EXIT</div>
            
            <div class="field" style="margin-top: 20px;">
                <div class="field-label">Name of the occupant:</div>
                <div class="field-value"></div>
            </div>
            
            <div class="field">
                <div class="field-label">Date and signature:</div>
                <div class="field-value"></div>
            </div>
            
            <div class="field">
                <div class="field-label">Name warden officer:</div>
                <div class="field-value"></div>
            </div>
            
            <div class="field">
                <div class="field-label">Date and signature:</div>
                <div class="field-value"><?php echo date('d/m/Y'); ?></div>
            </div>
            
            <div class="text-right" style="margin-top: 20px;">
                Page 1 of 2
            </div>
        </div>
        
        <!-- Page Break -->
        <div class="page-break"></div>
        
        <!-- Page 2 -->
        <div class="header">
            <h1>UNIVERSITY OF RWANDA</h1>
            <p>STUDENT WELFARE UNNARUYE CAMPUS</p>
        </div>
        
        <!-- Section III: Articles within the Contract -->
        <div class="form-section">
            <div class="text-center text-underline text-bold">III. ARTICLES WITHIN THE CONTRACT</div>
            
            <div class="article">
                <div class="article-title">Article 1:</div>
                <div>UR accept to accommodate the student <u><?php echo $escaped_data['names']; ?></u> in the hostel.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 2:</div>
                <div>Accommodation is granted in a period of one Academic year starting <u>_________________</u> and ending <u>_________________</u>.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 3:</div>
                <div>The occupant accepts to have found the equipments mentioned above in the allocated room and will engage in using them with much care and hand them over before leaving the room for good.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 4:</div>
                <div>Control on entrance is done by the occupant in the presence of warden officer while control on exit is done by the warden officer in the presence of the occupant.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 5:</div>
                <div>No permission in staying in the room at the end of academic year without the consent of the director of welfare and warden officer.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 6:</div>
                <div>Smoking and consumption of alcoholic drinks or narcotic drugs in the hostel at university premises in general are strictly prohibited.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 7:</div>
                <div>The agreement reached a conclusion of paying an average monthly amount of <u>_________________</u> on account number <u>_________________</u>.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 8:</div>
                <div>The student accommodated is fully responsible for the room accorded to him/her. He/She will ensure its hygiene, safeguarding the good use of all equipments and materials found in and the good management of water and electricity.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 9:</div>
                <div>The student who causes damage to the infrastructures and equipments put to his disposition will be liable to repair them.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 10:</div>
                <div>It is forbidden to subcontract.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 11:</div>
                <div>It's strictly prohibited for the student accommodates to move furniture or other materials and fixed assets from one to another.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 12:</div>
                <div>The residents should not participate in any anti-social or undesirable activity in the college/Campus and outside the college/Campus.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 13:</div>
                <div>Before departing in the long holidays at the end of the academic year, the student accommodated will fulfill and follow the formalities of handing over the room.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 14:</div>
                <div>No student is allowed to change/interchange door locks/bolts without the consent of concerned warden.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 15:</div>
                <div>Head of the room should make sure hostel key is submitted to a concerned warden, failure to do so a fine of 10,000 frw will be imposed to head of the room.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 16:</div>
                <div>UR shall not be responsible for the loss, damage to any property belonging to student left in the room.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 17:</div>
                <div>Failure to respect article 3,4,5,6,7,8,9,10 will lead to sanctioning of expulsion.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 18:</div>
                <div>No refund of accommodation fees will be given to student removed from the residence/hostel for a reason of misconduct.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 19:</div>
                <div>All accommodated students are obliged to participate in the activities of the campus including the public talks.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 20:</div>
                <div>Students are not allowed to use electrical appliances such as Immersion heaters; Kettles; electrical stove, hair dryers and fridge are prohibited in the room of residence. Such appliances, if found will be confiscated and a fine will also be imposed to the offender; such expulsion from the Hostel without refund.</div>
            </div>
            
            <div class="article">
                <div>It is strictly prohibited to all students to cook in a room and do other activities that are against the rules.</div>
            </div>
            
            <div class="article">
                <div class="text-bold">Remarks:</div>
                <ul style="margin: 5px 0; padding-left: 20px;">
                    <li>No overnight guest is allowed in a student's room. No person of opposite sex either guest or otherwise shall be permitted to stay overnight in any part of hostel.</li>
                    <li>Sleeping by two students on one bed is totally prohibited.</li>
                </ul>
            </div>
            
            <div class="field" style="margin-top: 20px;">
                <div class="field-label">Registration Number:</div>
                <div class="field-value"><?php echo $escaped_data['regnumber']; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Level of Studying:</div>
                <div class="field-value"><?php echo $escaped_data['class'] ?? ''; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">College:</div>
                <div class="field-value"><?php echo $escaped_data['college'] ?? ''; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Department:</div>
                <div class="field-value"><?php echo $escaped_data['department'] ?? ''; ?></div>
            </div>
            
            <div class="article" style="margin-top: 20px; text-align: justify;">
                <p>I have carefully read and understood the HOSTEL POLICY, RULES AND CODE OF CONDUCT FOR HOSTEL of the University of Rwanda and hereby agree and commit to abide by all the rules and code of conduct contained therein. I am liable for disciplinary sanctions in case of breach of any University Hostel rules and regulation that may be in force during my stay in the hostel.</p>
            </div>
            
            <div class="signature-section">
                <div class="signature-box">
                    <div>Date: <?php echo date('d/m/Y'); ?></div>
                    <div class="signature-line"></div>
                    <div>Student Accommodated</div>
                    <div>(Signature)</div>
                </div>
                
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div>Warden Officer (Signature)</div>
                </div>
            </div>
            
            <div class="text-right" style="margin-top: 20px;">
                Page 2 of 2
            </div>
        </div>
        
        <!-- Print Button (Visible only when printing is disabled) -->
        <div class="no-print" style="text-align: center; margin: 20px 0;">
            <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
                Print Form
            </button>
            <button onclick="window.close()" style="padding: 10px 20px; background: #dc3545; color: #fff; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">
                Close Window
            </button>
        </div>
    </div>
</body>
</html>
<?php
// Get the content and clean the buffer
$html = ob_get_clean();

// Include the autoloader for Dompdf
require_once 'vendor/autoload.php';

// Reference the Dompdf namespace
use Dompdf\Dompdf;
use Dompdf\Options;

// Instantiate and use the dompdf class
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);

// Load HTML content
$dompdf->loadHtml($html);

// (Optional) Setup the paper size and orientation
$dompdf->setPaper('A4', 'portrait');

// Render the HTML as PDF
$dompdf->render();

// Output the generated PDF to Browser
$dompdf->stream("hostel_form_" . $escaped_data['regnumber'] . ".pdf", array("Attachment" => true));
?>
<?php
$html = ob_get_clean();

// Include the TCPDF library if available, otherwise use a simple fallback
if (file_exists('tcpdf/tcpdf.php')) {
    require_once('tcpdf/tcpdf.php');
    
    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('Hostel Management System');
    $pdf->SetAuthor('University of Rwanda');
    $pdf->SetTitle('Hostel Application Form');
    
    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    // Add a page
    $pdf->AddPage();
    
    // Set font
    $pdf->SetFont('helvetica', '', 10);
    
    // Output the HTML content
    $pdf->writeHTML($html, true, false, true, false, '');
    
    // Close and output PDF document
    $pdf->Output('hostel_application.pdf', 'D');
} else {
    // Fallback to HTML download if TCPDF is not available
    header('Content-Type: text/html');
    echo $html;
}
?>
