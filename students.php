<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

$q = mb_substr(trim(get_string('q')), 0, 100);

// Sorting. ORDER BY takes a column NAME, and a bound ? can only stand in for a VALUE,
// so a column name cannot be a placeholder. The safe way is an allow-list:
// the visitor sends a KEY, and we look up the SQL text ourselves.
// Nothing the visitor typed ever reaches the query.
$sortColumns = [
    'name'  => 'name',
    'email' => 'email',
    'year'  => 'year_level',
];
$sort = get_string('sort');
if (!array_key_exists($sort, $sortColumns)) {
    $sort = 'name';                                  // junk, empty or missing: fall back to the default
}
$dir = get_string('dir') === 'desc' ? 'desc' : 'asc';  // only the exact word "desc" is honoured
$orderBy = $sortColumns[$sort] . ($dir === 'desc' ? ' DESC' : ' ASC') . ', id ASC';   // id keeps ties in a stable order

// The wildcards go in the bound value, never in the SQL text.
// addcslashes() makes any %, _ or \ the visitor typed match literally.
$like = '%' . addcslashes($q, '\\%_') . '%';

$stmt = $pdo->prepare(
    'SELECT id, name, email, year_level
     FROM students
     WHERE name LIKE ? OR email LIKE ?
     ORDER BY ' . $orderBy      // safe: built only from the allow-list above
);
$stmt->execute([$like, $like]);
$students = $stmt->fetchAll();

/** A column heading that links to the same list sorted by that column (click again to reverse). */
function sort_heading(string $label, string $key, string $currentSort, string $currentDir, string $q): string
{
    $isCurrent = $key === $currentSort;
    $params = ['sort' => $key, 'dir' => ($isCurrent && $currentDir === 'asc') ? 'desc' : 'asc'];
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
<?php page_end();
