<?php
declare(strict_types=1);

function validate_manual_allocation(PDO $db, int $timetableId, int $entryId, int $dayId, int $teacherId, int $classroomId, array $slotIds): array
{
    $errors = [];
    $entry = fetch_one($db, 'SELECT te.*, t.academic_year_id, sr.periods_per_session, sr.room_type, sec.student_count FROM timetable_entries te JOIN timetables t ON t.id=te.timetable_id JOIN subject_requirements sr ON sr.id=te.requirement_id JOIN sections sec ON sec.id=te.section_id WHERE te.id=? AND te.timetable_id=?', [$entryId, $timetableId]);
    if (!$entry) return ['The timetable entry does not exist.'];

    $day = fetch_one($db, 'SELECT id FROM working_days WHERE id=? AND academic_year_id=?', [$dayId, (int)$entry['academic_year_id']]);
    if (!$day) $errors[] = 'Selected working day is invalid for this timetable.';

    $teacher = fetch_one($db, 'SELECT t.*, ts.id AS assignment_id FROM teachers t LEFT JOIN teacher_subjects ts ON ts.teacher_id=t.id AND ts.subject_id=? WHERE t.id=?', [(int)$entry['subject_id'], $teacherId]);
    if (!$teacher || $teacher['assignment_id'] === null) $errors[] = 'HC-10: selected teacher is not assigned to this subject.';
    $room = fetch_one($db, 'SELECT * FROM classrooms WHERE id=? AND is_active=1', [$classroomId]);
    if (!$room) $errors[] = 'Selected classroom is unavailable.';

    $slotRows = [];
    if ($slotIds) {
        $markers = implode(',', array_fill(0, count($slotIds), '?'));
        $slotRows = fetch_all($db, 'SELECT ts.id, ts.slot_order, ts.is_break, ta.is_available FROM time_slots ts
            LEFT JOIN teacher_availability ta ON ta.time_slot_id=ts.id AND ta.teacher_id=? AND ta.working_day_id=?
            WHERE ts.academic_year_id=? AND ts.id IN (' . $markers . ') ORDER BY ts.slot_order',
            [$teacherId, $dayId, (int)$entry['academic_year_id'], ...$slotIds]);
    }
    if (count($slotRows) !== count($slotIds)) $errors[] = 'One or more selected time slots are invalid.';
    foreach ($slotRows as $slot) {
        if ((int)$slot['is_break'] === 1) $errors[] = 'HC-09: lectures cannot be placed in a break period.';
        if ($teacher && (int)$slot['is_available'] !== 1) $errors[] = 'HC-04: selected teacher is unavailable at this time.';
    }

    for ($index = 1; $index < count($slotRows); $index++) {
        if ((int)$slotRows[$index]['slot_order'] !== (int)$slotRows[$index - 1]['slot_order'] + 1) {
            $errors[] = 'HC-08: selected periods must be consecutive.';
        }
    }
    if (count($slotRows) !== (int)$entry['periods_per_session']) $errors[] = 'This entry must occupy exactly ' . (int)$entry['periods_per_session'] . ' period(s).';
    if (!$room) return $errors;
    if ((int)$room['capacity'] < (int)$entry['student_count']) $errors[] = 'HC-06: selected room capacity is smaller than the section.';
    if ($entry['room_type'] === 'LABORATORY' && $room['room_type'] !== 'LABORATORY') $errors[] = 'HC-07: practicals require a laboratory.';
    if ($entry['room_type'] === 'CLASSROOM' && $room['room_type'] === 'LABORATORY') $errors[] = 'Theory lectures cannot use a laboratory.';

    $busyStatement = $db->prepare('SELECT tes.* FROM timetable_entry_slots tes WHERE tes.timetable_id=? AND tes.timetable_entry_id<>?');
    $busyStatement->execute([$timetableId, $entryId]);
    $busySlots = $busyStatement->fetchAll();
    $teacherWeekly = 0;
    $teacherDaily = 0;

    foreach ($slotIds as $slotId) {
        foreach ($busySlots as $busy) {
            if ((int)$busy['working_day_id'] !== $dayId || (int)$busy['time_slot_id'] !== (int)$slotId) continue;
            if ((int)$busy['teacher_id'] === $teacherId) $errors[] = 'HC-01: selected teacher is already booked at this time.';
            if ((int)$busy['classroom_id'] === $classroomId) $errors[] = 'HC-02: selected classroom is already occupied at this time.';
            if ((int)$busy['section_id'] === (int)$entry['section_id']) $errors[] = 'HC-03: selected section already has a lecture at this time.';
        }
    }

    if ($teacher) {
        foreach ($busySlots as $busy) {
            if ((int)$busy['teacher_id'] === $teacherId) {
                $teacherWeekly++;
                if ((int)$busy['working_day_id'] === $dayId) $teacherDaily++;
            }
        }
        if ($teacherWeekly + count($slotIds) > (int)$teacher['max_weekly_load']) $errors[] = 'HC-11: teacher exceeds weekly workload.';
        if ($teacherDaily + count($slotIds) > (int)$teacher['max_daily_load']) $errors[] = 'HC-11: teacher exceeds daily workload.';
    }

    return array_values(array_unique($errors));
}

function save_manual_allocation(PDO $db, int $timetableId, int $entryId, int $dayId, int $teacherId, int $classroomId, array $slotIds): array
{
    $db->beginTransaction();
    try {
        // Serialize validation and writes for edits to the same version.
        fetch_one($db, 'SELECT id FROM timetables WHERE id=? FOR UPDATE', [$timetableId]);
        $errors = validate_manual_allocation($db, $timetableId, $entryId, $dayId, $teacherId, $classroomId, $slotIds);
        if ($errors) {
            $db->rollBack();
            return $errors;
        }
        $entry = fetch_one($db, 'SELECT * FROM timetable_entries WHERE id=? AND timetable_id=?', [$entryId, $timetableId]);
        if (!$entry) throw new RuntimeException('Timetable entry not found.');
        $statement = $db->prepare('UPDATE timetable_entries SET teacher_id=?, classroom_id=?, periods_count=? WHERE id=?');
        $statement->execute([$teacherId, $classroomId, count($slotIds), $entryId]);
        $statement = $db->prepare('DELETE FROM timetable_entry_slots WHERE timetable_entry_id=?');
        $statement->execute([$entryId]);
        $markers = implode(',', array_fill(0, count($slotIds), '?'));
        $statement = $db->prepare('INSERT INTO timetable_entry_slots
            (timetable_entry_id, timetable_id, requirement_id, section_id, teacher_id, classroom_id, working_day_id, time_slot_id, slot_sequence)
            SELECT ?,?,?,?,?,?,?,id,ROW_NUMBER() OVER (ORDER BY slot_order)
            FROM time_slots WHERE id IN (' . $markers . ')');
        $statement->execute([$entryId, $timetableId, (int)$entry['requirement_id'], (int)$entry['section_id'], $teacherId, $classroomId, $dayId, ...$slotIds]);
        $db->commit();
        return [];
    } catch (Throwable $exception) {
        $db->rollBack();
        throw $exception;
    }
}
