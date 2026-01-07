(function ($) {
  "use strict";

  // Show message function
  function showMessage(element, message, type) {
    element.html(message);
    element.css({
      'display': 'block',
      'background-color': type === 'success' ? '#d4edda' : '#f8d7da',
      'color': type === 'success' ? '#155724' : '#721c24',
      'border': '1px solid ' + (type === 'success' ? '#c3e6cb' : '#f5c6cb'),
      'margin-bottom': '15px',
      'padding': '12px 15px',
      'border-radius': '5px',
      'font-size': '14px',
      'line-height': '1.5'
    });
    
    // Scroll to message if needed
    if (element.length) {
      $('html, body').animate({
        scrollTop: element.offset().top - 100
      }, 300);
    }
    
    setTimeout(function() {
      element.fadeOut();
    }, 5000);
  }

  // Confirmation Modal Functions
  function showConfirmationModal(options) {
    var modal = $('#confirmationModal');
    
    // Destroy existing modal instance if any
    var existingModal = bootstrap.Modal.getInstance(modal[0]);
    if (existingModal) {
      existingModal.dispose();
    }
    
    var modalInstance = new bootstrap.Modal(modal[0], {
      backdrop: options.backdrop !== undefined ? options.backdrop : 'static',
      keyboard: options.keyboard !== undefined ? options.keyboard : true
    });
    
    // Set modal content
    $('#confirmationModalLabel').text(options.title || 'Confirm Action');
    $('#confirmationTitle').text(options.title || 'Confirm Action');
    $('#confirmationMessage').text(options.message || 'Are you sure you want to proceed?');
    $('#confirmationBtnText').text(options.buttonText || 'Confirm');
    
    // Set icon
    var iconHtml = '';
    if (options.type === 'success') {
      iconHtml = '<i class="fas fa-check-circle" style="color: #155724;"></i>';
    } else if (options.type === 'warning') {
      iconHtml = '<i class="fas fa-exclamation-triangle" style="color: #856404;"></i>';
    } else if (options.type === 'info') {
      iconHtml = '<i class="fas fa-info-circle" style="color: #0c5460;"></i>';
    } else {
      iconHtml = '<i class="fas fa-question-circle" style="color: #6c757d;"></i>';
    }
    $('#confirmationIcon').html(iconHtml);
    
    // Clear previous event handlers
    $('#confirmationConfirmBtn').off('click.confirmation');
    $('#confirmationCancelBtn').off('click.confirmation');
    
    // Handle confirm button
    $('#confirmationConfirmBtn').on('click.confirmation', function() {
      modalInstance.hide();
      if (options.onConfirm) {
        // Small delay to allow modal to start closing
        setTimeout(function() {
          options.onConfirm();
        }, 100);
      }
    });
    
    // Handle cancel button
    $('#confirmationCancelBtn').on('click.confirmation', function() {
      modalInstance.hide();
      if (options.onCancel) {
        setTimeout(function() {
          options.onCancel();
        }, 100);
      }
    });
    
    // Show modal
    modalInstance.show();
  }

  // Login Form Handler
  if ($("#loginForm").length) {
    $("#loginForm").on("submit", function(e) {
      e.preventDefault();
      
      var form = $(this);
      var submitBtn = form.find('button[type="submit"]');
      var messageEl = $("#loginMessage");
      var originalText = submitBtn.find('span').text();
      var username = $("#loginUsername").val();
      
      // Show confirmation modal
      showConfirmationModal({
        type: 'info',
        title: 'Confirm Login',
        message: 'Are you sure you want to login with the provided credentials?',
        buttonText: 'Yes, Login',
        onConfirm: function() {
          // Disable button
          submitBtn.prop('disabled', true);
          submitBtn.find('span').text('Logging in...');
          
          var formData = {
            username_email: username,
            password: $("#loginPassword").val(),
            remember_me: $("#save-data").is(':checked')
          };
          
          $.ajax({
            url: 'assets/inc/login.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
              if (response.success) {
                // Show success message first
                showMessage(messageEl, 'Login successful! Redirecting to inquiry page...', 'success');
                
                // Show success confirmation modal
                showConfirmationModal({
                  type: 'success',
                  title: 'Login Successful!',
                  message: 'Welcome back, ' + (response.user.full_name || response.user.email || username) + '! You have successfully logged in. You will be redirected to the inquiry page where you can ask questions or apply for courses.',
                  buttonText: 'Go to Inquiry',
                  onConfirm: function() {
                    // Check if there's a redirect parameter
                    var urlParams = new URLSearchParams(window.location.search);
                    var redirect = urlParams.get('redirect');
                    if (redirect) {
                      window.location.href = redirect;
                    } else {
                      window.location.href = 'contact.html?from=login';
                    }
                  }
                });
                // Auto close modal and redirect after 3 seconds
                setTimeout(function() {
                  var successModal = bootstrap.Modal.getInstance($('#confirmationModal')[0]);
                  if (successModal) {
                    successModal.hide();
                  }
                  var urlParams = new URLSearchParams(window.location.search);
                  var redirect = urlParams.get('redirect');
                  if (redirect) {
                    window.location.href = redirect;
                  } else {
                    window.location.href = 'contact.html?from=login';
                  }
                }, 3000);
              } else {
                showMessage(messageEl, response.message, 'error');
                submitBtn.prop('disabled', false);
                submitBtn.find('span').text(originalText);
              }
            },
            error: function() {
              showMessage(messageEl, 'An error occurred. Please try again.', 'error');
              submitBtn.prop('disabled', false);
              submitBtn.find('span').text(originalText);
            }
          });
        },
        onCancel: function() {
          // User cancelled, do nothing
        }
      });
    });
  }

  // Password validation function
  function validatePassword(password) {
    var errors = [];
    
    if (password.length < 6) {
      errors.push('Password must be at least 6 characters');
    }
    if (!/[A-Z]/.test(password)) {
      errors.push('Password must contain at least one uppercase letter');
    }
    if (!/[!@#$%^&*(),.?":{}|<>]/.test(password)) {
      errors.push('Password must contain at least one special character (!@#$%^&*(),.?":{}|<>)');
    }
    
    return errors;
  }

  // Register Form Handler
  if ($("#registerForm").length) {
    // Real-time password validation
    $("#registerPassword").on('input', function() {
      var password = $(this).val();
      var passwordErrors = validatePassword(password);
      var passwordHelp = $("#passwordHelp");
      
      if (password.length > 0) {
        if (passwordErrors.length > 0) {
          passwordHelp.html('<div style="color: #721c24;">Password requirements:<br>' + 
            passwordErrors.map(function(err) { return '• ' + err; }).join('<br>') + '</div>').show();
        } else {
          passwordHelp.html('<div style="color: #155724;">✓ Password meets all requirements</div>').show();
        }
      } else {
        passwordHelp.html('').hide();
      }
      
      // Check confirm password match
      var confirmPassword = $("#registerConfirmPassword").val();
      if (confirmPassword.length > 0) {
        checkPasswordMatch();
      }
    });
    
    // Real-time confirm password validation
    $("#registerConfirmPassword").on('input', function() {
      checkPasswordMatch();
    });
    
    function checkPasswordMatch() {
      var password = $("#registerPassword").val();
      var confirmPassword = $("#registerConfirmPassword").val();
      var confirmHelp = $("#confirmPasswordHelp");
      
      if (confirmPassword.length > 0) {
        if (password !== confirmPassword) {
          confirmHelp.html('<div style="color: #721c24;">✗ Passwords do not match</div>').show();
          $("#registerConfirmPassword").css('border-color', '#dc3545');
        } else {
          confirmHelp.html('<div style="color: #155724;">✓ Passwords match</div>').show();
          $("#registerConfirmPassword").css('border-color', '#28a745');
        }
      } else {
        confirmHelp.html('').hide();
        $("#registerConfirmPassword").css('border-color', '#E6E6E6');
      }
    }
    
    $("#registerForm").on("submit", function(e) {
      e.preventDefault();
      
      var form = $(this);
      var submitBtn = form.find('button[type="submit"]');
      var messageEl = $("#registerMessage");
      var originalText = submitBtn.find('span').text();
      
      // Check if policy is accepted
      if (!$("#accept-policy").is(':checked')) {
        showMessage(messageEl, 'Please accept the privacy policy to continue.', 'error');
        return;
      }
      
      // Validate password
      var password = $("#registerPassword").val();
      var confirmPassword = $("#registerConfirmPassword").val();
      var passwordErrors = validatePassword(password);
      
      if (passwordErrors.length > 0) {
        showMessage(messageEl, passwordErrors.join(', '), 'error');
        return;
      }
      
      // Check if passwords match
      if (password !== confirmPassword) {
        showMessage(messageEl, 'Passwords do not match. Please check and try again.', 'error');
        return;
      }
      
      // Get form data for confirmation
      var email = $("#registerEmail").val();
      
      // Show confirmation modal
      showConfirmationModal({
        type: 'info',
        title: 'Confirm Registration',
        message: 'Are you sure you want to create an account with email "' + email + '"?',
        buttonText: 'Yes, Register',
        onConfirm: function() {
          // Disable button
          submitBtn.prop('disabled', true);
          submitBtn.find('span').text('Registering...');
          
          var formData = {
            email: email,
            password: password,
            full_name: $("#registerFullName").val()
          };
          
          $.ajax({
            url: 'assets/inc/register.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
              if (response.success) {
                // Show success confirmation
                showConfirmationModal({
                  type: 'success',
                  title: 'Registration Successful!',
                  message: 'Congratulations! Your account has been created successfully. Welcome, ' + (response.user.email || email) + '! You will be redirected to the inquiry page where you can ask questions or apply for courses.',
                  buttonText: 'Go to Inquiry',
                  onConfirm: function() {
                    var urlParams = new URLSearchParams(window.location.search);
                    var redirect = urlParams.get('redirect');
                    if (redirect) {
                      window.location.href = redirect;
                    } else {
                      window.location.href = 'contact.html?from=register';
                    }
                  }
                });
                // Auto close modal and redirect after 3 seconds
                setTimeout(function() {
                  var successModal = bootstrap.Modal.getInstance($('#confirmationModal')[0]);
                  if (successModal) {
                    successModal.hide();
                  }
                  var urlParams = new URLSearchParams(window.location.search);
                  var redirect = urlParams.get('redirect');
                  if (redirect) {
                    window.location.href = redirect;
                  } else {
                    window.location.href = 'contact.html?from=register';
                  }
                }, 3000);
              } else {
                showMessage(messageEl, response.message, 'error');
                submitBtn.prop('disabled', false);
                submitBtn.find('span').text(originalText);
              }
            },
            error: function() {
              showMessage(messageEl, 'An error occurred. Please try again.', 'error');
              submitBtn.prop('disabled', false);
              submitBtn.find('span').text(originalText);
            }
          });
        },
        onCancel: function() {
          // User cancelled, do nothing
        }
      });
    });
  }

  // Check login status on page load
  function checkLoginStatus() {
    $.ajax({
      url: 'assets/inc/check_session.php',
      type: 'GET',
      dataType: 'json',
      success: function(response) {
        if (response.logged_in) {
          // User is logged in
          window.isLoggedIn = true;
          window.currentUser = response.user;
          
          // Update UI if needed
          updateUIForLoggedInUser(response.user);
        } else {
          window.isLoggedIn = false;
          window.currentUser = null;
        }
      },
      error: function() {
        window.isLoggedIn = false;
        window.currentUser = null;
      }
    });
  }

  // Update UI for logged in user
  function updateUIForLoggedInUser(user) {
    // Add user info to header if needed
    // This can be customized based on your needs
  }

  // Check login status when page loads
  $(document).ready(function() {
    checkLoginStatus();
  });

  // Logout function (can be called from anywhere)
  window.logout = function() {
    $.ajax({
      url: 'assets/inc/logout.php',
      type: 'POST',
      dataType: 'json',
      success: function(response) {
        if (response.success) {
          window.isLoggedIn = false;
          window.currentUser = null;
          window.location.href = 'login.html';
        }
      }
    });
  };

  // Load driving schools and populate dropdown
  window.loadDrivingSchools = function(dropdownSelector) {
    $.ajax({
      url: 'assets/inc/get_driving_schools.php',
      type: 'GET',
      dataType: 'json',
      success: function(response) {
        if (response.success && response.schools) {
          var $dropdown = $(dropdownSelector);
          if ($dropdown.length) {
            // Clear existing options except the first one
            $dropdown.find('option:not(:first)').remove();
            
            // Add driving schools
            response.schools.forEach(function(school) {
              $dropdown.append($('<option>', {
                value: school.id,
                text: school.name
              }));
            });
            
            // Refresh bootstrap-select if it's being used
            if ($dropdown.hasClass('selectpicker')) {
              $dropdown.selectpicker('refresh');
            }
          }
        }
      },
      error: function() {
        console.error('Failed to load driving schools');
      }
    });
  };

  // Auto-load driving schools on page load if dropdown exists
  $(document).ready(function() {
    if ($('#drivingSchoolSelect, #driving_school_id, select[name="driving_school_id"]').length) {
      var selector = $('#drivingSchoolSelect').length ? '#drivingSchoolSelect' : 
                     $('#driving_school_id').length ? '#driving_school_id' : 
                     'select[name="driving_school_id"]';
      window.loadDrivingSchools(selector);
    }
  });

})(jQuery);

