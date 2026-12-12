<?php
declare(strict_types=1);

function section_teaching_progress(PDO $db, int $sectionId): array
{
    return fetch_all($db, 'SELECT s.code, s.name, s.semester_hours,
        COALESCE(SUM(lc.duration_seconds), 0) AS completed_seconds
        FROM subjects s
        LEFT JOIN lecture_completions lc ON lc.subject_id=s.id AND lc.section_id=?
        WHERE lc.subject_id IS NOT NULL OR EXISTS (
            SELECT 1 FROM subject_requirements sr WHERE sr.subject_id=s.id AND sr.section_id=?
        )
        GROUP BY s.id, s.code, s.name, s.semester_hours
        ORDER BY s.code', [$sectionId, $sectionId]);
}

function scheduled_lectures(PDO $db, int $timetableId, int $sectionId, DateTimeImmutable $date): array
{
    $dateString = $date->format('Y-m-d');
    return fetch_all($db, 'SELECT schedule.*,
        EXISTS (SELECT 1 FROM lecture_completions lc
            WHERE lc.section_id=schedule.section_id AND lc.lecture_date=?
              AND lc.start_time < schedule.end_time AND lc.end_time > schedule.start_time) AS already_recorded
        FROM (
            SELECT te.id, te.section_id, te.subject_id, s.code, s.name,
                MIN(ts.start_time) AS start_time, MAX(ts.end_time) AS end_time,
                SUM(TIME_TO_SEC(ts.end_time) - TIME_TO_SEC(ts.start_time)) AS duration_seconds
            FROM timetable_entries te
            JOIN subjects s ON s.id=te.subject_id
            JOIN timetable_entry_slots tes ON tes.timetable_entry_id=te.id
            JOIN working_days wd ON wd.id=tes.working_day_id
            JOIN time_slots ts ON ts.id=tes.time_slot_id
            WHERE te.timetable_id=? AND te.section_id=? AND wd.day_index=? AND ts.is_break=0
            GROUP BY te.id, te.section_id, te.subject_id, s.code, s.name
            HAVING COUNT(*)=MAX(te.periods_count)
        ) schedule ORDER BY schedule.start_time', [$dateString, $timetableId, $sectionId, (int)$date->format('N')]);
}

function record_completed_lecture(PDO $db, int $timetableId, int $sectionId, int $entryId, DateTimeImmutable $date, DateTimeImmutable $now): int
{
    $db->beginTransaction();
    try {
        $timetable = fetch_one($db, 'SELECT status, semester_id, academic_year_id FROM timetables WHERE id=? FOR UPDATE', [$timetableId]);
        if (($timetable['status'] ?? '') !== 'PUBLISHED') {
            throw new DomainException('Publish this timetable before recording lectures.');
        }
        // Serialize writes for the section, including reports from different timetable versions.
        $section = fetch_one($db, 'SELECT id FROM sections WHERE id=? AND semester_id=? FOR UPDATE', [$sectionId, $timetable['semester_id']]);
        $year = fetch_one($db, 'SELECT start_date, end_date FROM academic_years WHERE id=?', [$timetable['academic_year_id']]);
        $dateString = $date->format('Y-m-d');
        if (!$section || $dateString < $year['start_date'] || $dateString > $year['end_date']) {
            throw new DomainException('Choose a section and a lecture date within the timetable’s academic year.');
        }

        $lectures = array_column(scheduled_lectures($db, $timetableId, $sectionId, $date), null, 'id');
        $lecture = $lectures[$entryId] ?? null;
        if (!$lecture) {
            throw new DomainException('This lecture is not scheduled for the selected section and date.');
        }
        if ($dateString . ' ' . $lecture['end_time'] > $now->format('Y-m-d H:i:s')) {
            throw new DomainException('You can record this lecture after its scheduled end time.');
        }
        if ($lecture['already_recorded']) {
            throw new DomainException('A lecture is already recorded for this section at that time.');
        }
        $seconds = (int)$lecture['duration_seconds'];
        $db->prepare('INSERT INTO lecture_completions (section_id, subject_id, lecture_date, start_time, end_time, duration_seconds)
            VALUES (?, ?, ?, ?, ?, ?)')->execute([$sectionId, $lecture['subject_id'], $dateString, $lecture['start_time'], $lecture['end_time'], $seconds]);
        $db->commit();
        return $seconds;
    } catch (Throwable $exception) {
        $db->rollBack();
        throw $exception;
    }
}

function teaching_hours(int $seconds): string
{
    return rtrim(rtrim(number_format($seconds / 3600, 2, '.', ''), '0'), '.');
}
