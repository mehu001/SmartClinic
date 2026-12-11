# SmartClinic

## Project Overview

SmartClinic is a web-based clinic appointment booking
and management system developed for the CMS22202
Software Engineering module at Ravensbourne University London.

The system allows patients, doctors and administrators
to manage clinic appointments through separate dashboards.

## Team Members

| Name | Role |
|---|---|
| Mehedi Hasan | Project Management and Backend Development |
| Md Shazid Zaman | Admin Development and Quality Assurance |
| Zunayed Mollah | Frontend Development and UI/UX |

## Main Features

### Patient
- Account registration and login
- Book available appointments
- View appointment history
- Cancel appointments

### Doctor
- View assigned appointments
- Mark eligible appointments as completed
- View appointment status

### Administrator
- View all appointments
- Manage doctors
- Manage appointment time slots
- View dashboard information

## Technologies Used

- HTML
- CSS
- PHP
- MySQL / MariaDB
- XAMPP
- Git and GitHub

## Installation Guide

### Step 1: Install XAMPP

Install XAMPP and start Apache and MySQL.

### Step 2: Clone the Repository

Open Git Bash and run:

```bash
cd /c/xampp/htdocs
git clone -b develop https://github.com/mehu001/SmartClinic.git
cd SmartClinic
```

### Step 3: Create the Database

Open phpMyAdmin:

http://localhost/phpmyadmin/

Import the following SQL files in order:

1. database/smartclinic.sql
2. database/sample_data.sql

### Step 4: Create Sample Accounts

From the SmartClinic project directory, run:

```bash
/c/xampp/php/php.exe database/seed.php
```

This creates three doctor accounts and one admin account.
Random passwords are displayed in the terminal.
Keep these passwords private.

### Step 5: Create Appointment Slots

Select the smartclinic database in phpMyAdmin
and import:

database/time_slots.sql

Run the initial database setup only once.

### Step 6: Open SmartClinic

http://localhost/SmartClinic/services/login.php

Patients can create an account using the registration page.
Doctors and administrators can use the generated accounts.

## Security Features

- Password hashing
- PDO prepared statements
- Role-based access control
- Session-based authentication
- CSRF protection
- Server-side input validation
- Duplicate active booking prevention
- Expired appointment slot validation

## Testing

The project was tested locally using XAMPP.

Completed checks include:

- PHP syntax validation
- Database connection
- Patient registration and login
- Appointment booking and cancellation
- Duplicate booking prevention
- Duplicate email validation
- Doctor appointment completion
- Role-based access restrictions
- Admin and patient dashboard integration

## GitHub Collaboration

The team used separate development branches:

- feature/backend
- feature/frontend
- feature/admin-qa
- fix/admin-ui
- develop

Pull requests and peer reviews were used to integrate changes.

## Limitations

SmartClinic is an academic prototype designed for local use.
It uses fictional demonstration data and is not intended
for real patient records.

Production deployment would require HTTPS, restricted
database credentials and further security testing.

## Repository

https://github.com/mehu001/SmartClinic

## Academic Information

Module: CMS22202 Software Engineering

University: Ravensbourne University London

Academic Year: 2026-2027
