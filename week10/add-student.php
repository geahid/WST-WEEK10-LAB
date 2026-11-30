<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/student-form.php';

$values = ['name' => '', 'email' => '', 'year_level' => '1'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = validate_student($_POST);   // $values keeps what they typed (sticky form)

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO students (name, email, year_level) VALUES (?, ?, ?)');
            $stmt->execute([$values['name'], $values['email'], (int) $values['year_level']]);
            $newId = (int) $pdo->lastInsertId();

            // Redirect after a successful POST, so refreshing the page can't save the form twice.
            flash_set('Student added.');
            redirect('student.php?id=' . $newId);
        } catch (PDOException $e) {
            if (pdo_error_code($e) === 1062) {
                $errors['email'] = 'That email is already registered.';
            } else {
                error_log((string) $e);
                $errors['form'] = 'Could not save the student. Please try again.';
            }
        }
    }
}

page_start('Add student');
echo '<h1>Add student</h1>';
render_student_form($values, $errors, 'Add student');
page_end();
