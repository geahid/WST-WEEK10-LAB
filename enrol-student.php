<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/enrolment.php';

// Enrolling changes data, so it only accepts POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    page_start('Method not allowed');
    echo '<h1>Not allowed</h1><p>Use the enrol form on the student page.</p>',
         '<p><a href="students.php">Back to the student list</a></p>';
    page_end();
    exit;
}

$studentId = id_from(INPUT_POST, 'student_id');
$subjectId = id_from(INPUT_POST, 'subject_id');
$student = $studentId === null ? null : find_student($pdo, $studentId);
if ($student === null) {
    not_found('Student');
}
if ($subjectId === null) {
    flash_set('Choose a subject to enrol in.');
    redirect('student.php?id=' . $student['id']);
}

$result = enrol_student($pdo, $student['id'], $subjectId);

flash_set(match ($result) {
    'ok'        => $student['name'] . ' is enrolled.',
    'duplicate' => $student['name'] . ' is already enrolled in that subject.',
    'full'      => 'That subject has no slots left.',
    default     => 'That subject was not found.',
});
redirect('student.php?id=' . $student['id']);
