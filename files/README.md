# ClutchFlow - RC Driving School

## Database Setup

### Quick Start
1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click "Import"
3. Select `database.sql`
4. Click "Go"

### Manual Setup
```bash
mysql -u root -p < database.sql
```

## Database Structure

- **users** - User accounts
- **driving_schools** - RC Driving School information
- **courses** - Course listings (3 courses)
- **enrollment_applications** - Course enrollment applications
- **enrollments** - Approved enrollments

## RC Driving School

- **Name:** RC Driving School
- **Address:** Governors Drive Piela- Sampaloc III, Dasmariñas
- **Courses:**
  1. Online Theoretical Driving Course
  2. Classroom Theoretical Driving Course
  3. Practical Theoretical Driving Course

## Configuration

Database settings in `assets/inc/database.php`:
- Host: localhost
- User: root
- Password: (empty)
- Database: clutchflow_db

