<?php
// Start session
session_start();

// Include database connection
include_once 'connection.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: Dashboard/');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Hostel Management System</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            background-color:rgb(19, 42, 65);
        }
        .reset-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }
        .step {
            display: none;
        }
        .step.active {
            display: block;
        }
        .step-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .step-header i {
            font-size: 50px;
            color:rgb(37, 56, 110);
            margin-bottom: 15px;
        }
        .step-header h3 {
            color:rgb(37, 56, 110);
            margin-bottom: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .btn-next, .btn-submit {
            background-color:rgb(37, 56, 110);
            border: none;
            width: 100%;
            padding: 12px;
            font-weight: 600;
        }
        .btn-next:hover, .btn-submit:hover {
            background-color:rgb(37, 56, 110);
        }
        .progress {
            height: 10px;
            margin-bottom: 30px;
        }
        .progress-bar {
            background-color:rgb(37, 56, 110);
        }
        .back-to-login {
            text-align: center;
            margin-top: 20px;
        }
        .back-to-login a {
            color:rgb(37, 56, 110);
            text-decoration: none;
        }
        .back-to-login a:hover {
            text-decoration: underline;
        }
        .alert {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="reset-container">
            <div class="progress">
                <div id="progress-bar" class="progress-bar" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            
            <!-- Step 1: Enter Registration Number -->
            <div id="step1" class="step active">
                <div class="step-header">
                    <i class="fas fa-user-graduate"></i>
                    <h3>Reset Your Password</h3>
                    <p class="text-muted">Enter your registration number to continue</p>
                </div>
                <div id="step1-alert" class="alert alert-danger" style="display: none;"></div>
                <div class="form-group">
                    <input type="text" id="regnumber" class="form-control" placeholder="Enter your registration number" required>
                </div>
                <button id="btn-step1" class="btn btn-primary btn-next">Continue <i class="fas fa-arrow-right"></i></button>
            </div>
            
            <!-- Step 2: Verify Identity -->
            <div id="step2" class="step">
                <div class="step-header">
                    <i class="fas fa-user-shield"></i>
                    <h3>Verify Your Identity</h3>
                    <p class="text-muted">Please verify your details and enter your National ID</p>
                </div>
                <div id="step2-alert" class="alert alert-danger" style="display: none;"></div>
                
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Student Information</h5>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <th width="40%">Name:</th>
                                <td id="student-name">-</td>
                            </tr>
                            <tr>
                                <th>Registration Number:</th>
                                <td id="student-regnumber">-</td>
                            </tr>
                            <tr>
                                <th>Gender:</th>
                                <td id="student-gender">-</td>
                            </tr>
                            <tr>
                                <th>Campus:</th>
                                <td id="student-campus">-</td>
                            </tr>
                            <tr>
                                <th>College:</th>
                                <td id="student-college">-</td>
                            </tr>
                            <tr>
                                <th>Year of Study:</th>
                                <td id="student-year">-</td>
                            </tr>
                            <tr>
                                <th>National ID:</th>
                                <td id="student-nid">-</td>
                            </tr>
                            <tr>
                                <th>Phone:</th>
                                <td id="student-phone">-</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div class="form-group mb-3">
                    <label for="nid" class="form-label">Enter your National ID to verify</label>
                    <input type="text" id="nid" class="form-control" placeholder="Enter your National ID" required>
                    <small class="form-text text-muted">For security, please enter your full National ID number</small>
                </div>
                
                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" onclick="prevStep(2)"><i class="fas fa-arrow-left"></i> Back</button>
                    <button id="btn-verify" class="btn btn-primary">Verify <i class="fas fa-check"></i></button>
                </div>
            </div>
            

            
            <!-- Step 3: Reset Password -->
            <div id="step3" class="step">
                <div class="step-header">
                    <i class="fas fa-key"></i>
                    <h3>Reset Your Password</h3>
                    <p class="text-muted">Please enter your new password</p>
                </div>
                <div id="reset-alert" class="alert" style="display: none;"></div>
                <div class="form-group">
                    <label for="new_password" class="form-label">New Password</label>
                    <div class="input-group">
                        <input type="password" id="new_password" class="form-control" placeholder="Enter new password" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button" data-target="new_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <small class="form-text text-muted">Password must be at least 8 characters long</small>
                </div>
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <div class="input-group">
                        <input type="password" id="confirm_password" class="form-control" placeholder="Confirm new password" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button" data-target="confirm_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" onclick="prevStep(3)"><i class="fas fa-arrow-left"></i> Back</button>
                    <button id="btn-reset" class="btn btn-success btn-submit">Reset Password <i class="fas fa-check"></i></button>
                </div>
            </div>
            
            <!-- Step 4: Success Message -->
            <div id="step4" class="step text-center">
                <div class="step-header">
                    <i class="fas fa-check-circle" style="color: #28a745; font-size: 80px;"></i>
                    <h3>Password Reset Successful!</h3>
                    <p>Your password has been reset successfully. You can now login with your new password.</p>
                </div>
                <a href="./index.php" class="btn btn-primary">Go to Login <i class="fas fa-sign-in-alt"></i></a>
            </div>
            
            <div class="back-to-login">
                <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
            </div>
        </div>
    </div>

    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let currentStep = 1;
        let userData = {
            regnumber: '',
            nid: '',
            user: null
        };
        
        // Initialize the page
        $(document).ready(function() {
            updateProgressBar();
            
            // Toggle password visibility
            $(document).on('click', '.toggle-password', function() {
                const target = $(this).data('target');
                const input = $('#' + target);
                const icon = $(this).find('i');
                
                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    input.attr('type', 'password');
                    icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });
            
            // Step 1: Enter Registration Number
            $('#btn-step1').click(function() {
                const regnumber = $('#regnumber').val().trim();
                if (!regnumber) {
                    showAlert('step1-alert', 'Please enter your registration number');
                    return;
                }
                
                $('#btn-step1').html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...').prop('disabled', true);
                
                // Get user details with better error handling
                $.ajax({
                    url: 'reset_password.php',
                    type: 'POST',
                    data: {
                        step: 'get_user_details',
                        regnumber: regnumber
                    },
                    dataType: 'json',
                    success: function(data, status, xhr) {
                        console.log('Server response:', data); // Log the response for debugging
                        console.log('Response status:', status);
                        console.log('Response headers:', xhr.getAllResponseHeaders());
                        
                        try {
                            // If data is a string, try to parse it as JSON
                            if (typeof data === 'string') {
                                try {
                                    data = JSON.parse(data);
                                } catch (e) {
                                    console.error('Failed to parse response as JSON:', e);
                                    showAlert('step1-alert', 'Invalid response from server. Please try again.');
                                    return;
                                }
                            }
                            
                            // Check if data is valid
                            if (!data) {
                                throw new Error('Empty response from server');
                            }
                            
                            if (data.status === 'success') {
                                userData.regnumber = regnumber;
                                userData.user = data.data.user;
                                userData.campuses = data.data.campuses;
                                
                                // Update the verification form with user details
                                updateVerificationForm(userData.user);
                                nextStep();
                            } else {
                                const errorMsg = data && data.message 
                                    ? data.message 
                                    : 'Failed to load user details. Please try again.';
                                showAlert('step1-alert', errorMsg);
                            }
                        } catch (e) {
                            console.error('Error processing response:', e);
                            showAlert('step1-alert', 'Error processing server response. Please check the console for details.');
                        }
                        
                        $('#btn-step1').html('Continue <i class="fas fa-arrow-right"></i>').prop('disabled', false);
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error);
                        let errorMessage = 'Failed to connect to server. Please try again.';
                        
                        // Try to parse the response as text to get more details
                        if (xhr.responseText) {
                            console.error('Server response:', xhr.responseText);
                            // If it's HTML, show a generic error
                            if (xhr.responseText.trim().startsWith('<!') || 
                                xhr.responseText.includes('<b>')) {
                                errorMessage = 'Server error occurred. Please check the console for details.';
                            } else {
                                // Try to extract error message from response
                                try {
                                    const response = JSON.parse(xhr.responseText);
                                    if (response.message) {
                                        errorMessage = response.message;
                                    }
                                } catch (e) {
                                    // If we can't parse as JSON, show first 100 chars of response
                                    errorMessage = 'Error: ' + xhr.responseText.substring(0, 100);
                                }
                            }
                        }
                        
                        showAlert('step1-alert', errorMessage);
                        $('#btn-step1').html('Continue <i class="fas fa-arrow-right"></i>').prop('disabled', false);
                    }
                });
            });
            
            // Allow pressing Enter in the registration number field
            $('#regnumber').keypress(function(e) {
                if (e.which === 13) {
                    $('#btn-step1').click();
                }
            });
            
            // Step 2: Verify Identity
            $('#btn-verify').click(verifyIdentity);
            
            // Allow pressing Enter in the NID field to submit
            $('#nid').keypress(function(e) {
                if (e.which === 13) {
                    verifyIdentity();
                }
            });
            
            // Step 3: Reset Password
            $('#btn-reset').click(resetPassword);
            
            // Allow pressing Enter in password fields to submit
            $('#new_password, #confirm_password').keypress(function(e) {
                if (e.which === 13) {
                    resetPassword();
                }
            });
            
            // Update verification form with user details
            function updateVerificationForm(user) {
                $('#student-name').text(user.names || '-');
                $('#student-regnumber').text(user.regnumber || '-');
                $('#student-gender').text(user.gender === 'M' ? 'Male' : 'Female');
                $('#student-campus').text(user.campus || '-');
                $('#student-college').text(user.college || '-');
                $('#student-year').text(user.yearofstudy ? 'Year ' + user.yearofstudy : '-');
                $('#student-nid').text(user.nid_masked || '-');
                $('#student-phone').text(user.phone_masked || '-');
            }
        });
        
        // Show alert message
        function showAlert(alertId, message, type = 'danger') {
            const alert = $('#' + alertId);
            alert.removeClass('alert-success alert-danger')
                 .addClass(`alert-${type}`)
                 .text(message)
                 .show()
                 .fadeIn();
                 
            // Auto-hide after 5 seconds
            setTimeout(() => {
                alert.fadeOut();
            }, 10000);
        }
        
        // Verify user identity with NID
        function verifyIdentity() {
            const nid = $('#nid').val().trim();
            if (!nid) {
                showAlert('step2-alert', 'Please enter your National ID');
                return;
            }
            
            // Store NID in userData
            userData.nid = nid;
            
            $('#btn-verify').html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Verifying...').prop('disabled', true);
            
            $.ajax({
                url: 'reset_password.php',
                type: 'POST',
                data: {
                    step: 'verify_identity',
                    regnumber: userData.regnumber,
                    nid: nid
                },
                dataType: 'json',
                success: function(data) {
                    if (data.status === 'success') {
                        userData.name = data.data.name;
                        showAlert('step2-alert', 'Verification successful!', 'success');
                        nextStep();
                    } else {
                        showAlert('step2-alert', data.message || 'Verification failed. Please check your National ID and try again.');
                    }
                    
                    $('#btn-verify').html('Verify <i class="fas fa-check"></i>').prop('disabled', false);
                },
                error: function(xhr, status, error) {
                    console.error('Verification Error:', status, error);
                    console.error('Status:', xhr.status);
                    console.error('Status Text:', xhr.statusText);
                    console.error('Response Text:', xhr.responseText);
                    
                    let errorMessage = 'Failed to connect to server. Please try again.';
                    
                    try {
                        if (xhr.responseText) {
                            // Try to parse as JSON first
                            try {
                                const response = JSON.parse(xhr.responseText);
                                errorMessage = response.message || errorMessage;
                                
                                // If there's a data field with validation errors
                                if (response.data && typeof response.data === 'object') {
                                    const errors = [];
                                    for (const [key, value] of Object.entries(response.data)) {
                                        if (Array.isArray(value)) {
                                            errors.push(...value);
                                        } else if (typeof value === 'string') {
                                            errors.push(value);
                                        }
                                    }
                                    if (errors.length > 0) {
                                        errorMessage = errors.join(' ');
                                    }
                                }
                            } catch (e) {
                                // If not JSON, show the raw response
                                errorMessage = xhr.responseText.trim() || errorMessage;
                            }
                        }
                        
                        // Handle specific HTTP status codes
                        if (xhr.status === 422) {
                            errorMessage = 'Validation error: ' + (errorMessage || 'Please check your input');
                        } else if (xhr.status === 404) {
                            errorMessage = 'User not found. Please check your registration number.';
                        } else if (xhr.status >= 500) {
                            errorMessage = 'Server error. Please try again later.';
                        }
                    } catch (e) {
                        console.error('Error processing error response:', e);
                        errorMessage = 'An unexpected error occurred. Please try again.';
                    }
                    
                    // Show the error message to the user
                    showAlert('step2-alert', errorMessage);
                    
                    // Re-enable the button
                    $('#btn-verify').html('Verify <i class="fas fa-check"></i>').prop('disabled', false);
                }
            });
        }
        
        // Reset password
        function resetPassword() {
            const newPassword = $('#new_password').val();
            const confirmPassword = $('#confirm_password').val();
            
            if (!newPassword || !confirmPassword) {
                showAlert('reset-alert', 'Please fill in all fields');
                return;
            }
            
            if (newPassword !== confirmPassword) {
                showAlert('reset-alert', 'Passwords do not match');
                return;
            }
            
            if (newPassword.length < 8) {
                showAlert('reset-alert', 'Password must be at least 8 characters long');
                return;
            }
            
            $('#btn-reset').html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Resetting...').prop('disabled', true);
            
            $.ajax({
                url: 'reset_password.php',
                type: 'POST',
                data: {
                    step: 'reset_password',
                    new_password: newPassword,
                    confirm_password: confirmPassword
                },
                dataType: 'json',
                success: function(data) {
                    if (data.status === 'success') {
                        nextStep();
                    } else {
                        showAlert('reset-alert', data.message || 'Failed to reset password');
                    }
                    
                    $('#btn-reset').html('Reset Password <i class="fas fa-check"></i>').prop('disabled', false);
                },
                error: function(xhr, status, error) {
                    console.error('Password Reset Error:', status, error);
                    let errorMessage = 'Failed to connect to server. Please try again.';
                    
                    if (xhr.responseText) {
                        console.error('Server response:', xhr.responseText);
                        if (xhr.responseText.trim().startsWith('<!') || 
                            xhr.responseText.includes('<b>')) {
                            errorMessage = 'Server error occurred. Please check the console for details.';
                        } else {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                if (response.message) {
                                    errorMessage = response.message;
                                }
                            } catch (e) {
                                errorMessage = 'Error: ' + xhr.responseText.substring(0, 100);
                            }
                        }
                    }
                    
                    showAlert('reset-alert', errorMessage);
                    $('#btn-reset').html('Reset Password <i class="fas fa-check"></i>').prop('disabled', false);
                }
            });
        }
        
        // Show reset alert
        function showResetAlert(message, type) {
            const alert = $('#reset-alert');
            alert.removeClass('alert-success alert-danger').addClass(`alert-${type}`).text(message).show();
        }
        
        // Go to next step
        function nextStep() {
            const totalSteps = 4; // Total number of steps in the flow
            if (currentStep < totalSteps) {
                $(`#step${currentStep}`).removeClass('active');
                currentStep++;
                $(`#step${currentStep}`).addClass('active');
                updateProgressBar();
                
                // Scroll to top of the form
                $('html, body').animate({
                    scrollTop: $('.reset-container').offset().top - 20
                }, 300);
                
                // Focus on the first input in the new step
                $(`#step${currentStep} input:first`).focus();
            }
        }
        
        // Go to previous step
        function prevStep(step) {
            if (step > 1) {
                $(`#step${step}`).removeClass('active');
                currentStep = step - 1;
                $(`#step${currentStep}`).addClass('active');
                updateProgressBar();
                
                // Scroll to top of the form
                $('html, body').animate({
                    scrollTop: $('.reset-container').offset().top - 20
                }, 300);
            }
        }
        
        // Update progress bar
        function updateProgressBar() {
            const totalSteps = 3; // Total number of steps (excluding success step)
            const progress = ((currentStep - 1) / totalSteps) * 100;
            $('#progress-bar').css('width', progress + '%').attr('aria-valuenow', progress);
            
            // Hide progress bar on success step
            if (currentStep === 4) {
                $('.progress').fadeOut();
            } else {
                $('.progress').fadeIn();
            }
        }
    </script>
</body>
</html>
