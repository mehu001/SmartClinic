CREATE DATABASE IF NOT EXISTS smartclinic
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE smartclinic;

-- Table 1: Users
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('patient', 'doctor', 'admin')
        NOT NULL DEFAULT 'patient',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table 2: Doctors
CREATE TABLE doctors (
    doctor_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    specialisation VARCHAR(100) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- Table 3: Services
CREATE TABLE services (
    service_id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    duration_minutes INT NOT NULL DEFAULT 30
) ENGINE=InnoDB;

-- Table 4: Time Slots
CREATE TABLE time_slots (
    slot_id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    slot_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    FOREIGN KEY (doctor_id)
        REFERENCES doctors(doctor_id),
    UNIQUE (doctor_id, slot_date, start_time),
    CHECK (end_time > start_time)
) ENGINE=InnoDB;

-- Table 5: Appointments
CREATE TABLE appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    slot_id INT NOT NULL,
    service_id INT NOT NULL,
    status ENUM('booked', 'cancelled', 'completed')
        NOT NULL DEFAULT 'booked',
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    active_slot_id INT GENERATED ALWAYS AS (
        CASE
            WHEN status = 'booked' THEN slot_id
            ELSE NULL
        END
    ) STORED,

    UNIQUE (active_slot_id),

    FOREIGN KEY (patient_id)
        REFERENCES users(user_id),
    FOREIGN KEY (slot_id)
        REFERENCES time_slots(slot_id),
    FOREIGN KEY (service_id)
        REFERENCES services(service_id)
) ENGINE=InnoDB;