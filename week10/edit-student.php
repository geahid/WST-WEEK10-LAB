<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/student-form.php';

$id = id_from(INPUT_GET, 'id');
$student = $id === null ? null : find_student($pdo, $id);
if ($student === null) {
    not_found('Student');
}

// Start with the saved row; a failed POST replaces it with what they typed.
$values = [
    'name'       => $student['name'],
    'email'      => $student['email'],
    'year_level' => (string) $student['year_level'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = validate_student($_POST);

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('UPDATE students SET name = ?, email = ?, year_level = ? WHERE id = ?');
            $stmt->execute([$values['name'], $values['email'], (int) $values['year_level'], $student['id']]);

            flash_set('Student updated.');
            redirect('student.php?id=' . $student['id']);
        } catch (PDOException $e) {
            if (pdo_error_code($e) === 1062) {
                $errors['email'] = 'That email is already registered.';
            } else {
                error_log((string) $e);
                $errors['form'] = 'Could not save the changes. Please try again.';
            }
        }
    }
}

page_start('Edit ' . $student['name']);
echo '<h1>Edit student</h1>';
render_student_form($values, $errors, 'Save changes');
echo '<p><a href="student.php?id=', (int) $student['id'], '">Cancel</a></p>';
page_end();
