<?php
declare(strict_types=1);
/*
 * Week 10 Lesson 2, Task 3 (transaction): proof that a failed second statement undoes the first.
 * It enrols a student, then runs the slot update with a deliberately misspelled column (slots_lef),
 * and prints a SELECT before, during and after. Nothing is kept. Localhost only. Delete before deploying.
 */
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('This page only runs on localhost.');
}

/** One student who is not yet enrolled in one subject, so the INSERT is a real one. */
$pair = $pdo->query(
    'SELECT s.id AS student_id, s.name, sub.id AS subject_id, sub.code
     FROM students AS s
     CROSS JOIN subjects AS sub
     WHERE NOT EXISTS (
         SELECT 1 FROM enrolments AS e WHERE e.student_id = s.id AND e.subject_id = sub.id
     )
     ORDER BY s.id, sub.id
     LIMIT 1'
)->fetch();

$log = [];

/** Show the two numbers that matter, with the SELECTs that produced them. */
$snapshot = function (string $label) use ($pdo, $pair, &$log): void {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM enrolments WHERE student_id = ? AND subject_id = ?');
    $stmt->execute([$pair['student_id'], $pair['subject_id']]);
    $rows = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT slots_left FROM subjects WHERE id = ?');
    $stmt->execute([$pair['subject_id']]);
    $slots = (int) $stmt->fetchColumn();

    $log[] = sprintf('%-34s enrolment rows: %d   slots_left: %d', $label, $rows, $slots);
};

if ($pair && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $snapshot('1. Before');

    $pdo->beginTransaction();
    $log[] = '   START TRANSACTION';
    try {
        $pdo->prepare('INSERT INTO enrolments (student_id, subject_id) VALUES (?, ?)')
            ->execute([$pair['student_id'], $pair['subject_id']]);
        $log[] = '   INSERT INTO enrolments ...            OK';
        $snapshot('2. Inside the transaction');

        // The typo is the point: there is no column called slots_lef.
        $pdo->prepare('UPDATE subjects SET slots_lef = slots_lef - 1 WHERE id = ?')
            ->execute([$pair['subject_id']]);
        $pdo->commit();                                  // never reached
        $log[] = '   COMMIT';
    } catch (PDOException $e) {
        $log[] = '   UPDATE subjects SET slots_lef ...     FAILED: ' . $e->getMessage();
        $pdo->rollBack();
        $log[] = '   ROLLBACK';
    }
    $snapshot('3. After the rollback');
}

page_start('Transaction demo');
?>
<h1>Transaction demo</h1>
<?php if (!$pair): ?>
  <p>Every student is already enrolled in every subject, so there is nothing to try. Delete one enrolment and reload.</p>
<?php else: ?>
  <p>This will try to enrol <strong><?= h($pair['name']) ?></strong> in <strong><?= h($pair['code']) ?></strong>,
     then break the second statement on purpose. Nothing is saved.</p>
  <form method="post"><button type="submit">Run the demo</button></form>
<?php endif; ?>

<?php if ($log): ?>
  <h2>Result</h2>
  <pre style="background:#f4f4f4;padding:.7rem;overflow-x:auto;white-space:pre-wrap"><?= h(implode("\n", $log)) ?></pre>
  <p>Step 2 shows the enrolment row inside the transaction. Step 3, a plain SELECT after the rollback, shows it is gone and the slot count is unchanged.
     (MySQL's AUTO_INCREMENT counter still moves on, so the next real enrolment gets a higher id. That is normal.)</p>
<?php endif; ?>
<?php page_end();
