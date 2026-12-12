<?php
declare(strict_types=1);

// Validation and the form markup, shared by add-student.php and edit-student.php.

/**
 * Check submitted student fields.
 * Returns [values, errors]: values are trimmed strings (used to refill the form),
 * errors maps a field name to its message.
 */
function validate_student(array $input): array
{
    $values = [
        'name'       => trim((string) ($input['name'] ?? '')),
        'email'      => trim((string) ($input['email'] ?? '')),
        'year_level' => trim((string) ($input['year_level'] ?? '')),
    ];
    $errors = [];

    if ($values['name'] === '') {
        $errors['name'] = 'Name is required.';
    } elseif (mb_strlen($values['name']) > 100) {
        $errors['name'] = 'Name must be 100 characters or fewer.';
    }

    if ($values['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (mb_strlen($values['email']) > 120 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address (up to 120 characters).';
    }

    $year = filter_var($values['year_level'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    if ($year === false) {
        $errors['year_level'] = 'Choose a year level from 1 to 5.';
    }

    return [$values, $errors];
}

function render_student_form(array $values, array $errors, string $buttonLabel): void
{
    // No action attribute: the form posts back to the same URL, query string included.
    echo '<form method="post" novalidate>';
    if (isset($errors['form'])) {
        echo '<p class="error" role="alert">', h($errors['form']), '</p>';
    }

    foreach (['name' => ['Name', 'text'], 'email' => ['Email', 'email']] as $field => [$label, $type]) {
        $err = $errors[$field] ?? null;
        echo '<label for="', $field, '">', $label, '</label>',
             '<input id="', $field, '" name="', $field, '" type="', $type, '" value="', h($values[$field]), '"',
             $err ? ' aria-invalid="true" aria-describedby="' . $field . '-error"' : '', '>';
        if ($err) {
            echo '<p class="error" id="', $field, '-error">', h($err), '</p>';
        }
    }

    $err = $errors['year_level'] ?? null;
    echo '<label for="year_level">Year level</label>',
         '<select id="year_level" name="year_level"',
         $err ? ' aria-invalid="true" aria-describedby="year_level-error"' : '', '>';
    foreach ([1, 2, 3, 4, 5] as $y) {
        echo '<option value="', $y, '"', $values['year_level'] === (string) $y ? ' selected' : '', '>', $y, '</option>';
    }
    echo '</select>';
    if ($err) {
        echo '<p class="error" id="year_level-error">', h($err), '</p>';
    }

    echo '<div><button type="submit">', h($buttonLabel), '</button></div></form>';
}
