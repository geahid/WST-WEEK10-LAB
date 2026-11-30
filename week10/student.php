<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

$id = id_from(INPUT_GET, 'id');
$student = $id === null ? null : find_student($pdo, $id);
if ($student === null) {
    not_found('Student');   // sends a 404 status and a friendly message
}

$stmt = $pdo->prepare(
    'SELECT sub.code, sub.title, e.grade
     FROM enrolments AS e
     JOIN subjects AS sub ON sub.id = e.subject_id
     WHERE e.student_id = ?
     ORDER BY sub.code'
);
$stmt->execute([$student['id']]);
$enrolments = $stmt->fetchAll();

// Subjects this student is not enrolled in yet, for the enrol form.
$stmt = $pdo->prepare(
    'SELECT id, code, title, slots_left
     FROM subjects
     WHERE id NOT IN (SELECT subject_id FROM enrolments WHERE student_id = ?)
     ORDER BY code'
);
$stmt->execute([$student['id']]);
$available = $stmt->fetchAll();

page_start($student['name']);
?>
<h1><?= h($student['name']) ?></h1>
<p>Email: <?= h($student['email']) ?><br>Year level: <?= (int) $student['year_level'] ?></p>

<h2>Enrolments</h2>
<?php if (!$enrolments): ?>
  <p>Not enrolled in any subject.</p>
<?php else: ?>
  <table>
    <thead><tr><th scope="col">Code</th><th scope="col">Subject</th><th scope="col">Grade</th></tr></thead>
    <tbody>
      <?php foreach ($enrolments as $e): ?>
        <tr>
          <td><?= h($e['code']) ?></td>
          <td><?= h($e['title']) ?></td>
          <td><?= $e['grade'] === null ? 'Not graded yet' : h($e['grade']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<h2>Enrol in a subject</h2>
<?php if (!$available): ?>
  <p>Already enrolled in every subject.</p>
<?php else: ?>
  <form method="post" action="enrol-student.php">
    <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
    <label for="subject_id">Subject</label>
    <select id="subject_id" name="subject_id">
      <?php foreach ($available as $sub): ?>
        <option value="<?= (int) $sub['id'] ?>"<?= (int) $sub['slots_left'] === 0 ? ' disabled' : '' ?>>
          <?= h($sub['code']) ?> &ndash; <?= h($sub['title']) ?> (<?= (int) $sub['slots_left'] === 0 ? 'full' : (int) $sub['slots_left'] . ' slots left' ?>)
        </option>
      <?php endforeach; ?>
    </select>
    <div><button type="submit">Enrol</button></div>
  </form>
<?php endif; ?>

<p><a href="edit-student.php?id=<?= (int) $student['id'] ?>">Edit</a> &middot; <a href="students.php">Back to the list</a></p>

<form method="post" action="delete-student.php" onsubmit="return confirm('Delete this student?');">
  <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
  <button type="submit" class="danger">Delete student</button>
</form>
<?php page_end();
