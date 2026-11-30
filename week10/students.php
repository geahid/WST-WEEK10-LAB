<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);

// The wildcards go in the bound value, never in the SQL text.
// addcslashes() makes any %, _ or \ the visitor typed match literally.
$like = '%' . addcslashes($q, '\\%_') . '%';

$stmt = $pdo->prepare(
    'SELECT id, name, email, year_level
     FROM students
     WHERE name LIKE ? OR email LIKE ?
     ORDER BY name'
);
$stmt->execute([$like, $like]);
$students = $stmt->fetchAll();

page_start('Students');
?>
<h1>Students</h1>

<form method="get" role="search">
  <label for="q">Search by name or email</label>
  <input id="q" name="q" type="search" value="<?= h($q) ?>">
  <button type="submit">Search</button>
</form>

<?php if (!$students): ?>
  <?php if ($q !== ''): ?>
    <p>No students match &ldquo;<?= h($q) ?>&rdquo;. <a href="students.php">Clear the search</a></p>
  <?php else: ?>
    <p>No students yet. <a href="add-student.php">Add the first one</a>.</p>
  <?php endif; ?>
<?php else: ?>
  <table>
    <thead>
      <tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Year</th></tr>
    </thead>
    <tbody>
      <?php foreach ($students as $s): ?>
        <tr>
          <td><a href="student.php?id=<?= (int) $s['id'] ?>"><?= h($s['name']) ?></a></td>
          <td><?= h($s['email']) ?></td>
          <td><?= (int) $s['year_level'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<?php page_end();
