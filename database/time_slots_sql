USE smartclinic;

INSERT INTO time_slots
(doctor_id, slot_date, start_time, end_time)

SELECT
    doctor_id,
    DATE_ADD(CURDATE(), INTERVAL 1 DAY),
    '09:00:00',
    '09:30:00'
FROM doctors

UNION ALL

SELECT
    doctor_id,
    DATE_ADD(CURDATE(), INTERVAL 1 DAY),
    '10:00:00',
    '10:30:00'
FROM doctors

UNION ALL

SELECT
    doctor_id,
    DATE_ADD(CURDATE(), INTERVAL 1 DAY),
    '11:00:00',
    '11:30:00'
FROM doctors

UNION ALL

SELECT
    doctor_id,
    DATE_ADD(CURDATE(), INTERVAL 7 DAY),
    '14:00:00',
    '14:30:00'
FROM doctors

UNION ALL

SELECT
    doctor_id,
    DATE_ADD(CURDATE(), INTERVAL 7 DAY),
    '15:00:00',
    '15:30:00'
FROM doctors;