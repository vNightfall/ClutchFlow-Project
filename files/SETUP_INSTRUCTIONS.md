# ClutchFlow Authentication System - Setup Instructions

## Overview
This authentication system allows users to register and login to the website. Course enrollment buttons are only clickable for logged-in users.

## Features
- User Registration
- User Login
- Session Management
- Remember Me functionality
- Course enrollment protection (only for logged-in users)

## Setup Steps

### 1. Database Setup
The system will automatically create the database and table on first run. However, you need to ensure:

1. **XAMPP is running** (Apache and MySQL)
2. **Database Configuration**: Edit `files/assets/inc/database.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');  // Your MySQL password if set
   define('DB_NAME', 'clutchflow_db');
   ```

### 2. File Structure
The following files have been created/modified:

**New PHP Files:**
- `files/assets/inc/database.php` - Database connection and initialization
- `files/assets/inc/auth.php` - Authentication helper functions
- `files/assets/inc/register.php` - User registration handler
- `files/assets/inc/login.php` - User login handler
- `files/assets/inc/logout.php` - User logout handler
- `files/assets/inc/check_session.php` - Session status checker

**New JavaScript Files:**
- `files/assets/js/clutchflow-auth.js` - Authentication JavaScript handlers

**Modified HTML Files:**
- `files/login.html` - Updated with functional login/register forms
- `files/course-details.html` - Added login check for "Buy This Course" button

### 3. Testing the System

#### Test Registration:
1. Navigate to `http://localhost/clutchflow/files/login.html`
2. Fill in the registration form:
   - Username (required)
   - Email (required)
   - Full Name (optional)
   - Phone (optional)
   - Password (required, min 6 characters)
   - Accept privacy policy checkbox
3. Click "Register"
4. You should be automatically logged in and redirected to the homepage

#### Test Login:
1. Navigate to `http://localhost/clutchflow/files/login.html`
2. Fill in the login form:
   - Username or Email
   - Password
   - Remember Me (optional)
3. Click "Login"
4. You should be redirected to the homepage

#### Test Course Enrollment Protection:
1. **Without Login:**
   - Navigate to `http://localhost/clutchflow/files/course-details.html`
   - The "Buy This Course" button should be disabled (grayed out)
   - A message should appear: "Please login or register to enroll in this course"
   - Clicking the button should redirect to login page

2. **With Login:**
   - First login to the website
   - Navigate to `http://localhost/clutchflow/files/course-details.html`
   - The "Buy This Course" button should be enabled
   - Clicking the button will show an alert (you can customize this to redirect to checkout)

### 4. Customization

#### Change Redirect After Login:
Edit `files/assets/js/clutchflow-auth.js`:
```javascript
// In login success handler
window.location.href = 'your-page.html';
```

#### Customize Course Enrollment:
Edit the course enrollment handler in `files/course-details.html`:
```javascript
buyBtn.off('click').on('click', function(e) {
    e.preventDefault();
    // Add your enrollment logic here
    window.location.href = 'checkout.html?course=course-id';
});
```

#### Add Logout Button:
Add this to any page where you want a logout button:
```html
<button onclick="logout()">Logout</button>
```

### 5. Security Notes

- Passwords are hashed using PHP's `password_hash()` function
- Sessions are used for authentication
- Remember Me uses secure cookies
- SQL injection protection via prepared statements
- Input validation on both client and server side

### 6. Troubleshooting

#### Database Connection Error:
- Check if MySQL is running in XAMPP
- Verify database credentials in `database.php`
- Check if `clutchflow_db` database was created

#### Login Not Working:
- Check browser console for JavaScript errors
- Verify PHP files are accessible (check file paths)
- Check if sessions are enabled in PHP

#### Button Still Clickable When Not Logged In:
- Clear browser cache
- Check if `clutchflow-auth.js` is loaded
- Verify JavaScript console for errors

### 7. Next Steps

To complete the enrollment system, you may want to:
1. Create a checkout page for course enrollment
2. Add course enrollment to database
3. Add user dashboard to view enrolled courses
4. Add email notifications for enrollment
5. Add payment integration

## Support

If you encounter any issues, check:
1. PHP error logs in XAMPP
2. Browser console for JavaScript errors
3. Network tab for AJAX request failures

