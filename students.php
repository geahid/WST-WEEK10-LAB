
<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

$q = mb_substr(trim(get_string('q')), 0, 100);

$sortColumns = [
    'name'  => 'name',
    'email' => 'email',
    'year'  => 'year_level',
];

$sort = get_string('sort');
if (!array_key_exists($sort, $sortColumns)) {
    $sort = 'name';
}

$dir = get_string('dir') === 'desc' ? 'desc' : 'asc';
$orderBy = $sortColumns[$sort] . ($dir === 'desc' ? ' DESC' : ' ASC') . ', id ASC';

$like = '%' . addcslashes($q, '\\%_') . '%';

$stmt = $pdo->prepare(
    'SELECT id, name, email, year_level
     FROM students
     WHERE name LIKE ? OR email LIKE ?
     ORDER BY ' . $orderBy
);
$stmt->execute([$like, $like]);
$students = $stmt->fetchAll();

function sort_heading(string $label, string $key, string $currentSort, string $currentDir, string $q): string
{
    $isCurrent = $key === $currentSort;
    $params = [
        'sort' => $key,
        'dir' => ($isCurrent && $currentDir === 'asc') ? 'desc' : 'asc'
    ];

    if ($q !== '') {
        $params['q'] = $q;
    }

    $arrow = $isCurrent ? ($currentDir === 'asc' ? ' &#9650;' : ' &#9660;') : '';
    $aria = $isCurrent ? ($currentDir === 'asc' ? ' aria-sort="ascending"' : ' aria-sort="descending"') : '';

    return '<th scope="col"' . $aria . '><a href="students.php?' . h(http_build_query($params)) . '">'
         . h($label) . $arrow . '</a></th>';
}

page_start('Students');
?>

<h1>Student Directory</h1>

<form method="get" role="search">
  <label for="q">Search by name or email</label>
  <input id="q" name="q" type="search" value="<?= h($q) ?>">
  <input type="hidden" name="sort" value="<?= h($sort) ?>">
  <input type="hidden" name="dir" value="<?= h($dir) ?>">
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
      <tr>
        <?= sort_heading('Name', 'name', $sort, $dir, $q) ?>
        <?= sort_heading('Email', 'email', $sort, $dir, $q) ?>
        <?= sort_heading('Year', 'year', $sort, $dir, $q) ?>
      </tr>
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

<?php page_end(); ?>
