-- Realistic sample data for immediate demonstration.
USE timetable_generator;
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE lecture_completions;
TRUNCATE TABLE timetable_entry_slots;
TRUNCATE TABLE timetable_entries;
TRUNCATE TABLE timetables;
TRUNCATE TABLE subject_requirements;
TRUNCATE TABLE teacher_availability;
TRUNCATE TABLE time_slots;
TRUNCATE TABLE working_days;
TRUNCATE TABLE classrooms;
TRUNCATE TABLE teacher_subjects;
TRUNCATE TABLE subjects;
TRUNCATE TABLE teachers;
TRUNCATE TABLE sections;
TRUNCATE TABLE semesters;
TRUNCATE TABLE departments;
TRUNCATE TABLE academic_years;
TRUNCATE TABLE admins;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO admins (name, username, email, password_hash) VALUES
('College Administrator', 'admin', 'admin@college.edu', '$2y$10$.Abz2DZlbEtyn2YHFCzx1uWH/Dg8GBbsAMua4C4Vg09jwIhPH0dd2');

INSERT INTO academic_years (id, name, start_date, end_date, is_active) VALUES
(1, '2026-2027', '2026-07-01', '2027-06-30', 1);

INSERT INTO departments (id, code, name) VALUES
(1, 'CSE', 'Computer Science and Engineering');

INSERT INTO semesters (id, academic_year_id, department_id, semester_number, name) VALUES
(1, 1, 1, 3, 'CSE Semester 3');

INSERT INTO sections (id, semester_id, name, student_count) VALUES
(1, 1, 'CSE-A', 60),
(2, 1, 'CSE-B', 58);

INSERT INTO teachers (id, department_id, name, email, phone, short_code, max_weekly_load, max_daily_load) VALUES
(1, 1, 'Dr. Anjali Mehta', 'anjali.mehta@college.edu', '9810011111', 'AM', 12, 4),
(2, 1, 'Prof. Rohit Sharma', 'rohit.sharma@college.edu', '9810022222', 'RS', 12, 4),
(3, 1, 'Dr. Kavita Nair', 'kavita.nair@college.edu', '9810033333', 'KN', 12, 4),
(4, 1, 'Prof. Amit Verma', 'amit.verma@college.edu', '9810044444', 'AV', 12, 4),
(5, 1, 'Dr. Sneha Rao', 'sneha.rao@college.edu', '9810055555', 'SR', 12, 4),
(6, 1, 'Prof. Vikram Singh', 'vikram.singh@college.edu', '9810066666', 'VS', 12, 4);

INSERT INTO subjects (id, department_id, semester_id, code, name, is_practical, default_weekly_lectures, periods_per_session, semester_hours) VALUES
(1, 1, 1, 'CS301', 'Database Management Systems', 0, 3, 1, 45),
(2, 1, 1, 'CS302', 'Data Structures', 0, 3, 1, 45),
(3, 1, 1, 'CS303', 'Operating Systems', 0, 3, 1, 45),
(4, 1, 1, 'CS304', 'Computer Networks', 0, 3, 1, 45),
(5, 1, 1, 'CS305', 'Discrete Mathematics', 0, 3, 1, 45),
(6, 1, 1, 'CS306', 'DBMS Laboratory', 1, 1, 2, 30),
(7, 1, 1, 'CS307', 'Data Structures Laboratory', 1, 1, 2, 30),
(8, 1, 1, 'CS308', 'Professional Communication', 0, 2, 1, 30);

INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES
(1,1),(1,6),(2,2),(2,7),(3,3),(4,4),(5,5),(6,8);

INSERT INTO classrooms (department_id, name, capacity, room_type, is_active) VALUES
(1, 'Room A-101', 70, 'CLASSROOM', 1),
(1, 'Room A-102', 70, 'CLASSROOM', 1),
(1, 'Room A-103', 65, 'CLASSROOM', 1),
(1, 'Room B-201', 80, 'CLASSROOM', 1),
(1, 'Room B-202', 75, 'CLASSROOM', 1),
(1, 'Programming Lab 1', 65, 'LABORATORY', 1),
(1, 'Programming Lab 2', 60, 'LABORATORY', 1);

INSERT INTO working_days (id, academic_year_id, day_index, day_name) VALUES
(1, 1,1,'Monday'),(2, 1,2,'Tuesday'),(3, 1,3,'Wednesday'),(4, 1,4,'Thursday'),(5, 1,5,'Friday'),(6, 1,6,'Saturday');

INSERT INTO time_slots (id, academic_year_id, slot_order, start_time, end_time, is_break, label) VALUES
(1, 1,1,'09:00:00','10:00:00',0,'Period 1'),
(2, 1,2,'10:00:00','11:00:00',0,'Period 2'),
(3, 1,3,'11:00:00','12:00:00',0,'Period 3'),
(4, 1,4,'12:00:00','13:00:00',1,'Lunch Break'),
(5, 1,5,'13:00:00','14:00:00',0,'Period 4'),
(6, 1,6,'14:00:00','15:00:00',0,'Period 5');

INSERT INTO subject_requirements (section_id, subject_id, weekly_lectures, periods_per_session, room_type) VALUES
(1,1,3,1,'CLASSROOM'),(1,2,3,1,'CLASSROOM'),(1,3,3,1,'CLASSROOM'),(1,4,3,1,'CLASSROOM'),(1,5,3,1,'CLASSROOM'),(1,6,1,2,'LABORATORY'),(1,7,1,2,'LABORATORY'),(1,8,2,1,'CLASSROOM'),
(2,1,3,1,'CLASSROOM'),(2,2,3,1,'CLASSROOM'),(2,3,3,1,'CLASSROOM'),(2,4,3,1,'CLASSROOM'),(2,5,3,1,'CLASSROOM'),(2,6,1,2,'LABORATORY'),(2,7,1,2,'LABORATORY'),(2,8,2,1,'CLASSROOM');

-- Availability is generated for every teacher/day/slot. A few realistic
-- unavailable slots are then marked, while every listed slot remains schedulable.
INSERT INTO teacher_availability (teacher_id, working_day_id, time_slot_id, is_available)
SELECT t.id, wd.id, ts.id, 1
FROM teachers t
CROSS JOIN working_days wd
CROSS JOIN time_slots ts
WHERE wd.academic_year_id = 1 AND ts.academic_year_id = 1;

UPDATE teacher_availability SET is_available = 0
WHERE (teacher_id = 1 AND working_day_id = 1 AND time_slot_id = 1)
   OR (teacher_id = 2 AND working_day_id = 2 AND time_slot_id = 2)
   OR (teacher_id = 3 AND working_day_id = 3 AND time_slot_id = 3)
   OR (teacher_id = 4 AND working_day_id = 4 AND time_slot_id = 5)
   OR (teacher_id = 5 AND working_day_id = 5 AND time_slot_id = 6)
   OR (teacher_id = 6 AND working_day_id = 6 AND time_slot_id = 1);
