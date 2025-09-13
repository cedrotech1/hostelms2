<?php
// session_start();
include 'connection.php';

$regnumber = $_SESSION['student_regnumber'];

// Query to fetch student data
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

// Handle null values
$disability = empty($data['disability']) ? 'None' : $data['disability'];
$othernames = empty($data['othernames']) ? 'None' : $data['othernames'];

// Escape data for HTML output
$escaped_data = array_map('htmlspecialchars', $data);
$escaped_data['disability'] = htmlspecialchars($disability);
$escaped_data['othernames'] = htmlspecialchars($othernames);
?>
<!DOCTYPE html>
<html>
<head>
    <title>UNIVERSITY OF RWANDA - HOSTEL FORM</title>
    <meta charset="UTF-8">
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
        .field-inline {
            display: inline-flex;
            margin-right: 20px;
            align-items: center;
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
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .container {
                padding: 10mm 20mm !important;
            }
        }
            }
            @bottom-center {
                content: '';
                display: none;
            }
            @top-right {
                content: '';
                display: none;
            }
            @bottom-right {
                content: '';
                display: none;
            }
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            line-height: 1.5;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .container {
            width: 100%;
            max-width: 210mm;
            margin: 0 auto;
            padding: 10px;
        }
        .header {
            text-align: left;
            margin-bottom: 10px;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
        }
        .header h1 {
            font-size: 16px;
            margin: 0 0 5px 0;
        }
        .header p {
            margin: 2px 0;
            font-size: 11px;
        }
        .section {
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        .section h2 {
            font-size: 12px;
            border-bottom: 1px solid #000;
            margin: 10px 0 5px 0;
            padding-bottom: 2px;
        }
        .field {
            display: flex;
            margin-bottom: 3px;
        }
        .field-label {
            width: 100px;
            font-weight: bold;
            flex-shrink: 0;
        }
        .field-value {
            border-bottom: 1px dashed #000;
            flex-grow: 1;
            padding-bottom: 1px;
        }
        .signature {
            margin-top: 15px;
        }
        .signature p {
            margin: 5px 0;
            font-size: 10px;
            line-height: 1.2;
        }
        .signature-line {
            border-bottom: 1px solid #000;
            width: 150px;
            display: inline-block;
            margin-top: 15px;
        }
        .logo {
            width: 40px;
            height: 40px;
            margin-bottom: 5px;
        }
        @media print {
            /* Remove URL and page numbers */
            @page {
                margin: 0;
                size: A4;
            }
            
            body {
                margin: 1.6cm;
            }
            
            /* Hide print button when printing */
            .no-print, .print-button {
                display: none !important;
            }
            
            /* Ensure proper page breaks */
            .section {
                page-break-inside: avoid;
            }
            body {
                padding: 0;
                margin: 0;
            }
            .no-print {
                display: none !important;
            }
            .print-button {
                display: none !important;
            }
        }
    </style>
    <script>
        // Auto-print and close after printing
        window.onload = function() {
            // Set a small delay to ensure all content is loaded
            setTimeout(function() {
                // Open print dialog
                var beforePrint = function() {
                    console.log('Functionality to run before printing.');
                };
                var afterPrint = function() {
                    // Close the window after printing is done or cancelled
                    setTimeout(function() {
                        window.close();
                    }, 100);
                };

                // Add event listeners for older browsers
                if (window.matchMedia) {
                    var mediaQueryList = window.matchMedia('print');
                    mediaQueryList.addListener(function(mql) {
                        if (!mql.matches) {
                            afterPrint();
                        }
                    });
                }

                // For newer browsers
                window.onbeforeprint = beforePrint;
                window.onafterprint = afterPrint;

                // Trigger print
                window.print();
                
                // Fallback in case onafterprint doesn't work
                setTimeout(function() {
                    window.close();
                }, 1000);
                
            }, 500);
        };
        
        // Handle manual print button
        function printDocument() {
            window.print();
        }
    </script>
</head>
</head>
<body>
    <div class="container" id="form-content">
        <div class="header">
            <h1>UNIVERSITY OF RWANDA</h1>
            <p>STUDENT WELFARE UNNARUYE CAMPUS</p>
        </div>
        
        <div class="form-title">STUDENT'S HOSTEL FORM</div>
        
        <div class="photo-placeholder">
            STUDENT'S PHOTO<br>
            2X2
        </div>
        
        <div class="form-section">
            <div class="text-center text-underline text-bold">I. IDENTIFICATION OF OCCUPANT</div>
            
            <div class="field">
                <div class="field-label">Name and Surname:</div>
                <div class="field-value"><?php echo $escaped_data['names']; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Class/Year of Study:</div>
                <div class="field-value">Year <?php echo $escaped_data['yearofstudy']; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Registration number:</div>
                <div class="field-value"><?php echo $regnumber; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Hostel Name:</div>
                <div class="field-value"><?php echo $escaped_data['hostel_name'] ?? 'N/A'; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Room number:</div>
                <div class="field-value"><?php echo $escaped_data['room_code'] ?? 'N/A'; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Telephone no:</div>
                <div class="field-value"><?php echo $escaped_data['phone'] ?? 'N/A'; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Parent/guardian/emergency name and phone number:</div>
                <div class="field-value"><?php echo $escaped_data['othernames']; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Private or government sponsored student:</div>
                <div class="field-value"><?php echo $escaped_data['program'] ?? 'N/A'; ?></div>
            </div>
        </div>
        
        <div class="page-break"></div>
        
        <div class="form-section">
            <div class="text-center text-underline text-bold">III. ARTICLES WITHIN THE CONTRACT</div>
            
            <div class="article">
                <div class="article-title">Article 1:</div>
                <div>UR accept to accommodate the student <u><?php echo $escaped_data['names']; ?></u> in the hostel.</div>
            </div>
            
            <div class="article">
                <div class="article-title">Article 2:</div>
                <div>Accommodation is granted in a period of one Academic year starting _________________ And ending _________________</div>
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
                <div>The agreement reached a conclusion of paying an average monthly amount of _________________ On account number _________________</div>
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
            
            <div class="article" style="margin-top: 20px;">
                <div class="text-bold">Remarks:</div>
                <div>1. No overnight guest is allowed in a student's room. No person of opposite sex either guest or otherwise shall be permitted to stay overnight in any part of hostel.</div>
                <div>2. Sleeping by two students on one bed is totally prohibited.</div>
            </div>
            
            <div class="field" style="margin-top: 20px;">
                <div class="field-label">Registration Number:</div>
                <div class="field-value"><?php echo $regnumber; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Level of Studying:</div>
                <div class="field-value">Year <?php echo $escaped_data['yearofstudy']; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">College:</div>
                <div class="field-value"><?php echo $escaped_data['college'] ?? 'N/A'; ?></div>
            </div>
            
            <div class="field">
                <div class="field-label">Department:</div>
                <div class="field-value"><?php echo $escaped_data['school'] ?? 'N/A'; ?></div>
            </div>
            
            <div class="article" style="margin: 20px 0;">
                <div>I have carefully read and understood the HOSTEL POLICY, RULES AND CODE OF CONDUCT FOR HOSTEL of the University of Rwanda and hereby agree and commit to abide by all the rules and code of conduct contained therein. I am liable for disciplinary sanctions in case of breach of any University Hostel rules and regulation that may be in force during my stay in the hostel.</div>
            </div>
            
            <div class="signature-section">
                <div class="signature-box">
                    <div>Date: _________________</div>
                    <div>Student Accommodated</div>
                    <div class="signature-line"></div>
                    <div>(Signature)</div>
                </div>
                
                <div class="signature-box">
                    <div>Date: _________________</div>
                    <div>Warden Officer</div>
                    <div class="signature-line"></div>
                    <div>(Signature)</div>
                </div>
            </div>
        </div>
        
        <div class="no-print" style="text-align: center; margin: 20px 0;">
            <button onclick="printDocument()" style="padding: 10px 20px; background: #007bff; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
                Print Form
            </button>
            <p style="font-size: 12px; margin-top: 10px; color: #666;">
                If the print dialog doesn't open automatically, click the button above.
            </p>
        </div>
    </div>
</body>
</html>
