-- =====================================================
-- ClutchFlow Database Setup
-- =====================================================
-- Complete database schema for RC Driving School
-- Run this file to set up the entire database
-- =====================================================

-- Create database
CREATE DATABASE IF NOT EXISTS clutchflow_db;
USE clutchflow_db;

-- =====================================================
-- TABLE: users
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: driving_schools
-- =====================================================
CREATE TABLE IF NOT EXISTS driving_schools (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: courses
-- =====================================================
CREATE TABLE IF NOT EXISTS courses (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    driving_school_id INT(11) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) DEFAULT 0.00,
    image VARCHAR(255),
    session_hours VARCHAR(50),
    instructor_name VARCHAR(100),
    instructor_image VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_driving_school (driving_school_id),
    INDEX idx_active (is_active),
    FOREIGN KEY (driving_school_id) REFERENCES driving_schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: enrollment_applications
-- =====================================================
CREATE TABLE IF NOT EXISTS enrollment_applications (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    course_id INT(11) DEFAULT 0,
    course_name VARCHAR(255) NOT NULL,
    course_price DECIMAL(10,2) DEFAULT 0.00,
    full_name VARCHAR(100) NOT NULL,
    date_of_birth DATE,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100),
    zip_code VARCHAR(20),
    license_number VARCHAR(50),
    emergency_contact VARCHAR(100) NOT NULL,
    emergency_phone VARCHAR(20) NOT NULL,
    previous_experience TEXT,
    medical_conditions TEXT,
    additional_notes TEXT,
    driving_school_id INT(11) DEFAULT NULL,
    application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected', 'enrolled') DEFAULT 'pending',
    admin_notes TEXT,
    reviewed_by INT(11),
    reviewed_at TIMESTAMP NULL,
    INDEX idx_user_status (user_id, status),
    INDEX idx_status (status),
    INDEX idx_driving_school (driving_school_id),
    FOREIGN KEY (driving_school_id) REFERENCES driving_schools(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: enrollments
-- =====================================================
CREATE TABLE IF NOT EXISTS enrollments (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    course_id INT(11) DEFAULT 0,
    course_name VARCHAR(255) NOT NULL,
    course_price DECIMAL(10,2) DEFAULT 0.00,
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'enrolled', 'completed', 'cancelled') DEFAULT 'enrolled',
    INDEX idx_user_course (user_id, course_id, course_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DATA: RC Driving School
-- =====================================================
-- Clear existing data and insert fresh
DELETE FROM courses;
DELETE FROM enrollment_applications;
DELETE FROM enrollments;
DELETE FROM driving_schools;

INSERT INTO driving_schools (name, address, phone, email, is_active) VALUES
('RC Driving School', 'Governors Drive Piela- Sampaloc III, Dasmariñas', '+63 912 345 6789', 'info@rcdriving.com', 1);

-- =====================================================
-- DATA: Courses for RC Driving School
-- =====================================================
INSERT INTO courses (driving_school_id, name, description, price, image, session_hours, instructor_name, instructor_image, is_active) VALUES
(1, 'Online Theoretical Driving Course', 'Complete your theoretical driving course online at your own pace. Learn traffic rules, road signs, and safe driving practices through interactive lessons and quizzes.', 1000.00, 'assets/images/gallery/course-1-1.jpg', 'Self-Paced', 'RC Instructor', 'assets/images/gallery/author-c-1-2.jpg', 1),
(1, 'Classroom Theoretical Driving Course', 'Attend in-person classroom sessions for theoretical driving education. Interactive learning with experienced instructors and comprehensive course materials.', 1000.00, 'assets/images/gallery/course-1-2.jpg', '16 Hours Session', 'RC Instructor', 'assets/images/gallery/author-c-1-1.jpg', 1),
(1, 'Practical Theoretical Driving Course', 'Hands-on practical driving lessons with professional instructors. Learn real-world driving skills in a safe and controlled environment.', 1000.00, 'assets/images/gallery/course-1-3.jpg', '20 Hours Session', 'RC Instructor', 'assets/images/gallery/author-c-1-3.jpg', 1);

-- =====================================================
-- END OF DATABASE SETUP
-- =====================================================
-- To use: Import this file in phpMyAdmin or run via MySQL command line
-- mysql -u root -p < database.sql
-- =====================================================

