CREATE DATABASE IF NOT EXISTS tutoring_system;
USE tutoring_system;

-- Users table
CREATE TABLE IF NOT EXISTS Users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('ADMIN', 'STUDENT') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    is_approved_tutor BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Subjects table
CREATE TABLE IF NOT EXISTS Subjects (
    subject_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20) UNIQUE NOT NULL,
    subject_name VARCHAR(100) NOT NULL
);

-- Tutor Availability table
CREATE TABLE IF NOT EXISTS Tutor_Availability (
    slot_id INT AUTO_INCREMENT PRIMARY KEY,
    tutor_id INT NOT NULL,
    subject_id INT NOT NULL,
    day_of_week ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('OPEN', 'BOOKED') DEFAULT 'OPEN',
    FOREIGN KEY (tutor_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES Subjects(subject_id) ON DELETE CASCADE
);

-- Sessions table
CREATE TABLE IF NOT EXISTS Sessions (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    slot_id INT NOT NULL,
    tutee_id INT NOT NULL,
    meeting_location VARCHAR(200),
    status ENUM('PENDING', 'CONFIRMED', 'CANCELLED', 'COMPLETED') DEFAULT 'PENDING',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (slot_id) REFERENCES Tutor_Availability(slot_id) ON DELETE CASCADE,
    FOREIGN KEY (tutee_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

-- Insert sample subjects
INSERT INTO Subjects (subject_code, subject_name) VALUES
('CSE1101', 'Programming Fundamentals'),
('CSE2201', 'Data Structures'),
('CSE3202', 'Software Development II'),
('MATH101', 'Calculus I'),
('MATH201', 'Linear Algebra'),
('PHY101', 'Physics I'),
('ENG101', 'English Composition'),
('CSE3101', 'Database Management'),
('CSE4201', 'Artificial Intelligence');