<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $studentId = filter_var($_POST['student_id'] ?? '', FILTER_VALIDATE_INT);
    if (!$studentId || $studentId < 1 || $studentId === $admin['id']) {
        flash('danger', 'The selected student account cannot be changed.');
        redirect('admin/students.php');
    }
    $update = $pdo->prepare("UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = ? AND role = 'student'");
    $update->execute([$studentId]);
    if (!$update->rowCount()) {
        flash('warning', 'No student account was changed.');
    } else {
        $state = $pdo->prepare('SELECT is_active FROM users WHERE id = ?');
        $state->execute([$studentId]);
        $active = (int) $state->fetchColumn();
        notify($pdo, $studentId, 'Your student account was ' . ($active ? 'enabled' : 'disabled') . ' by an administrator.');
        flash('success', 'Student account ' . ($active ? 'enabled' : 'disabled') . '.');
    }
    redirect('admin/students.php');
}

$students = $pdo->query(
    "SELECT u.id, u.name, u.email, u.phone, u.is_active, u.created_at, COUNT(i.id) AS report_count
     FROM users u LEFT JOIN items i ON i.user_id = u.id WHERE u.role = 'student'
     GROUP BY u.id ORDER BY u.created_at DESC"
)->fetchAll();
page_header('Manage students');
?>
<div class="mb-4"><div class="eyebrow">Administration</div><h1 class="section-heading">Student accounts</h1><p class="text-secondary mb-0">Review registrations and enable or disable student access.</p></div>
<?php if (!$students): ?>
    <div class="empty-state">There are no student accounts yet.</div>
<?php else: ?>
<div class="panel table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Student</th><th>Phone</th><th>Reports</th><th>Joined</th><th>Account</th><th>Action</th></tr></thead>
    <tbody><?php foreach ($students as $student): ?><tr>
        <td><strong><?= e($student['name']) ?></strong><div class="small text-secondary"><?= e($student['email']) ?></div></td>
        <td><?= e($student['phone'] ?: '—') ?></td><td><?= (int) $student['report_count'] ?></td><td><?= e($student['created_at']) ?></td>
        <td><span class="badge text-bg-<?= $student['is_active'] ? 'success' : 'secondary' ?>"><?= $student['is_active'] ? 'Active' : 'Disabled' ?></span></td>
        <td><form method="post" data-confirm="Change access for this student account?"><?= csrf_field() ?><input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>"><button class="btn btn-sm btn-outline-<?= $student['is_active'] ? 'danger' : 'success' ?>" type="submit"><?= $student['is_active'] ? 'Disable' : 'Enable' ?></button></form></td>
    </tr><?php endforeach; ?></tbody>
</table></div>
<?php endif; ?>
<?php page_footer(); ?>
