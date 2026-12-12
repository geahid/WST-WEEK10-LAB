<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

/**
 * Enrol a student in a subject AND use up one slot, as one unit of work.
 *
 * Two statements have to succeed together or not at all. Without a transaction, a failure
 * between them leaves the student enrolled while the slot count is still wrong (or the other way round).
 *
 * Returns 'ok', 'duplicate' (already enrolled), 'full' (no slots left) or 'unknown' (no such student or subject).
 * Any other database error is thrown after the rollback, for the handler in db.php to log.
 */
function enrol_student(PDO $pdo, int $studentId, int $subjectId): string
{
    $pdo->beginTransaction();
    try {
        $insert = $pdo->prepare('INSERT INTO enrolments (student_id, subject_id) VALUES (?, ?)');
        $insert->execute([$studentId, $subjectId]);

        // "AND slots_left > 0" makes the check and the decrement one atomic step.
        $update = $pdo->prepare('UPDATE subjects SET slots_left = slots_left - 1 WHERE id = ? AND slots_left > 0');
        $update->execute([$subjectId]);

        if ($update->rowCount() === 0) {      // the subject exists (the INSERT passed the foreign key) but is full
            $pdo->rollBack();                 // undo the enrolment row
            return 'full';
        }

        $pdo->commit();
        return 'ok';
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();                 // the first statement is undone too
        }
        return match (pdo_error_code($e)) {
            1062    => 'duplicate',           // uq_enrolment: already enrolled
            1452    => 'unknown',             // foreign key: that student or subject doesn't exist
            default => throw $e,
        };
    }
}
