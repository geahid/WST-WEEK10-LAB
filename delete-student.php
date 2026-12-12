<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

// Deleting changes data, so it only accepts POST. A link (GET) must never delete.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    page_start('Method not allowed');
    echo '<h1>Not allowed</h1><p>Use the Delete button on the student page.</p>',
         '<p><a href="students.php">Back to the student list</a></p>';
    page_end();
    exit;
}

$id = id_from(INPUT_POST, 'id');
$student = $id === null ? null : find_student($pdo, $id);
if ($student === null) {
    not_found('Student');
}

try {
    $stmt = $pdo->prepare('DELETE FROM students WHERE id = ?');
    $stmt->execute([$student['id']]);
} catch (PDOException $e) {
    if (pdo_error_code($e) === 1451) {
        // enrolments.student_id is ON DELETE RESTRICT, so the database refuses.
        flash_set($student['name'] . ' still has enrolments, so they cannot be deleted. Remove the enrolments first.');
        redirect('student.php?id=' . $student['id']);
    }
    throw $e;   // anything else is unexpected: the handler in db.php logs it
}

flash_set('Student deleted.');
redirect('students.php');
