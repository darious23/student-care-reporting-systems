<?php
session_start();
include "db.php";
include "includes/helpers.php";
require_once "includes/formal_complaint.php";

require_once "includes/auth.php";
require_staff();

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';
$formalFilter = !empty($_GET['formal']) || !empty($_GET['ferpa']);
$view = $_GET['view'] ?? 'cards';
$allowedStatus = ['Pending', 'In Progress', 'Resolved'];
$allowedPriority = ['Low', 'Medium', 'High'];

if ($statusFilter !== '' && !in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = '';
}
if ($priorityFilter !== '' && !in_array($priorityFilter, $allowedPriority, true)) {
    $priorityFilter = '';
}
if (!in_array($view, ['cards', 'list'], true)) {
    $view = 'cards';
}

$sql = "SELECT concerns.*, users.name
        FROM concerns
        JOIN users ON concerns.user_id = users.id
        WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $like = '%' . $search . '%';
    $sql .= " AND (concerns.title LIKE ? OR concerns.type LIKE ? OR concerns.description LIKE ? OR users.name LIKE ? OR users.email LIKE ?)";
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
    $types .= 'sssss';
}
if ($statusFilter !== '') {
    $sql .= " AND concerns.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}
if ($priorityFilter !== '') {
    $sql .= " AND concerns.priority = ?";
    $params[] = $priorityFilter;
    $types .= 's';
}
if ($formalFilter) {
    $sql .= " AND (concerns.is_ferpa = 1 OR concerns.type = ? OR concerns.type = ?)";
    $params[] = FORMAL_COMPLAINT_TYPE;
    $params[] = 'FERPA / Education Records Privacy';
    $types .= 'ss';
}

$sql .= " ORDER BY FIELD(concerns.priority, 'High', 'Medium', 'Low'), concerns.id DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

$reports = [];
$summary = ['total' => 0, 'pending' => 0, 'progress' => 0, 'resolved' => 0, 'high_open' => 0];
while ($row = $res->fetch_assoc()) {
    $reports[] = $row;
    $summary['total']++;
    if ($row['status'] === 'In Progress') {
        $summary['progress']++;
    } elseif ($row['status'] === 'Resolved') {
        $summary['resolved']++;
    } else {
        $summary['pending']++;
    }
    if (($row['priority'] ?? '') === 'High' && $row['status'] !== 'Resolved') {
        $summary['high_open']++;
    }
}

$flash = '';
if (!empty($_GET['deleted'])) {
    $flash = 'Report deleted successfully.';
}
if (!empty($_GET['updated'])) {
    $flash = 'Report updated successfully.';
}

$hasFilters = $search !== '' || $statusFilter !== '' || $priorityFilter !== '' || $formalFilter;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Manage Reports - Student Care</title>
</head>
<body>
    <?php include "includes/admin_nav.php"; ?>
    <div class="main">
        <div class="hero-banner hero-banner--admin">
            <h2>Report Command Center</h2>
            <p>Every card is a student concern waiting for your care. Filter, review, and respond—all in one place.</p>
        </div>

        <div class="stats-grid stats-grid--compact">
            <div class="stat-card">
                <div class="num"><?= $summary['total'] ?></div>
                <div class="label"><?= $hasFilters ? 'Matching reports' : 'Total reports' ?></div>
            </div>
            <div class="stat-card pending">
                <div class="num"><?= $summary['pending'] ?></div>
                <div class="label">Pending</div>
            </div>
            <div class="stat-card progress">
                <div class="num"><?= $summary['progress'] ?></div>
                <div class="label">In Progress</div>
            </div>
            <div class="stat-card resolved">
                <div class="num"><?= $summary['resolved'] ?></div>
                <div class="label">Resolved</div>
            </div>
            <div class="stat-card stat-card--urgent">
                <div class="num"><?= $summary['high_open'] ?></div>
                <div class="label">High priority open</div>
            </div>
        </div>

        <div class="card">
            <div class="page-toolbar">
                <div>
                    <h1 style="margin:0;">Manage Reports</h1>
                    <p class="page-subtitle">Showing <?= $summary['total'] ?> report<?= $summary['total'] === 1 ? '' : 's' ?></p>
                </div>
                <div class="view-toggle">
                    <a href="<?= htmlspecialchars(manage_reports_url(['view' => 'cards'])) ?>" class="view-toggle-btn <?= $view === 'cards' ? 'active' : '' ?>" title="Card view">▦ Cards</a>
                    <a href="<?= htmlspecialchars(manage_reports_url(['view' => 'list'])) ?>" class="view-toggle-btn <?= $view === 'list' ? 'active' : '' ?>" title="List view">☰ List</a>
                </div>
            </div>

            <?php if ($flash): ?>
                <p class="alert alert-success"><?= htmlspecialchars($flash) ?></p>
            <?php endif; ?>

            <div class="quick-filters">
                <span class="quick-filters-label">Quick filter:</span>
                <a href="<?= htmlspecialchars(manage_reports_url(['status' => '', 'priority' => ''])) ?>" class="chip <?= $statusFilter === '' && $priorityFilter === '' ? 'active' : '' ?>">All</a>
                <?php foreach ($allowedStatus as $s): ?>
                    <a href="<?= htmlspecialchars(manage_reports_url(['status' => $s])) ?>" class="chip chip--<?= strtolower(str_replace(' ', '-', $s)) ?> <?= $statusFilter === $s ? 'active' : '' ?>"><?= htmlspecialchars($s) ?></a>
                <?php endforeach; ?>
                <a href="<?= htmlspecialchars(manage_reports_url(['priority' => 'High'])) ?>" class="chip chip--high <?= $priorityFilter === 'High' ? 'active' : '' ?>">🔥 High priority</a>
                <a href="<?= htmlspecialchars(manage_reports_url(['formal' => '1', 'status' => '', 'priority' => ''])) ?>" class="chip chip--formal <?= $formalFilter ? 'active' : '' ?>">📋 Formal only</a>
            </div>

            <form method="GET" class="filter-bar">
                <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
                <input type="text" name="search" placeholder="Search title, type, description, student…" value="<?= htmlspecialchars($search) ?>">
                <select name="status">
                    <option value="">All statuses</option>
                    <?php foreach ($allowedStatus as $s): ?>
                        <option value="<?= htmlspecialchars($s) ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="priority">
                    <option value="">All priorities</option>
                    <?php foreach ($allowedPriority as $p): ?>
                        <option value="<?= htmlspecialchars($p) ?>" <?= $priorityFilter === $p ? 'selected' : '' ?>><?= htmlspecialchars($p) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Apply</button>
                <?php if ($hasFilters): ?>
                    <a href="<?= htmlspecialchars(manage_reports_url(['search' => '', 'status' => '', 'priority' => ''])) ?>" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>

            <?php if (count($reports) === 0): ?>
                <div class="empty-state empty-state--cards">
                    <span class="empty-icon">📭</span>
                    <p>No reports match your filters.</p>
                    <?php if ($hasFilters): ?>
                        <a href="<?= htmlspecialchars(manage_reports_url(['search' => '', 'status' => '', 'priority' => ''])) ?>" class="btn btn-primary">Show all reports</a>
                    <?php endif; ?>
                </div>
            <?php elseif ($view === 'list'): ?>
                <div class="table-wrap">
                    <table>
                        <tr>
                            <th>Student</th>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Action</th>
                        </tr>
                        <?php foreach ($reports as $row): ?>
                            <?php
                            $displayName = !empty($row['is_anonymous']) ? 'Anonymous' : htmlspecialchars($row['name']);
                            ?>
                            <tr>
                                <td><?= $displayName ?></td>
                                <td><?= htmlspecialchars($row['title'] ?? 'Concern Report') ?></td>
                                <td><?= htmlspecialchars($row['type']) ?></td>
                                <td><span class="badge <?= priority_badge_class($row['priority'] ?? 'Medium') ?>"><?= htmlspecialchars($row['priority'] ?? 'Medium') ?></span></td>
                                <td><span class="badge <?= status_badge_class($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                                <td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                                <td class="table-actions">
                                    <a href="report_detail.php?id=<?= (int) $row['id'] ?>" class="btn btn-primary btn-sm">Review</a>
                                    <a href="delete_report.php?id=<?= (int) $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Permanently delete this report?')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php else: ?>
                <div class="report-cards-grid">
                    <?php foreach ($reports as $row): ?>
                        <?php
                        $id = (int) $row['id'];
                        $priority = $row['priority'] ?? 'Medium';
                        $isAnon = !empty($row['is_anonymous']);
                        $studentLabel = $isAnon ? 'Anonymous Student' : htmlspecialchars($row['name']);
                        $hasResponse = !empty(trim($row['admin_response'] ?? ''));
                        $rowFormal = is_formal_complaint($row);
                        ?>
                        <article class="report-card <?= report_priority_card_class($priority) ?> <?= $rowFormal ? 'report-card--formal' : '' ?>">
                            <div class="report-card__accent"></div>
                            <header class="report-card__header">
                                <span class="report-card__icon" aria-hidden="true"><?= concern_type_icon($row['type']) ?></span>
                                <div class="report-card__titles">
                                    <h3 class="report-card__title">
                                        <a href="report_detail.php?id=<?= $id ?>"><?= htmlspecialchars($row['title'] ?? 'Concern Report') ?></a>
                                    </h3>
                                    <p class="report-card__id">#<?= $id ?> · <?= date('M d, Y', strtotime($row['created_at'])) ?></p>
                                </div>
                            </header>

                            <div class="report-card__student">
                                <span class="report-card__avatar"><?= $isAnon ? '🎭' : '👤' ?></span>
                                <span><?= $studentLabel ?></span>
                                <?php if ($isAnon): ?><span class="anon-tag">Anonymous</span><?php endif; ?>
                            </div>

                            <p class="report-card__type"><?= htmlspecialchars($row['type']) ?></p>
                            <p class="report-card__excerpt"><?= truncate_text($row['description'], 120) ?></p>

                            <div class="report-card__badges">
                                <?php if ($rowFormal): ?>
                                    <span class="badge badge--formal"><?= htmlspecialchars(formal_process_stages()[$row['ferpa_stage'] ?? 'Submitted']['short'] ?? 'Formal') ?></span>
                                <?php endif; ?>
                                <span class="badge <?= priority_badge_class($priority) ?>"><?= htmlspecialchars($priority) ?></span>
                                <span class="badge <?= status_badge_class($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span>
                                <?php if ($hasResponse): ?>
                                    <span class="badge badge--replied">✓ Replied</span>
                                <?php endif; ?>
                            </div>

                            <footer class="report-card__footer">
                                <a href="report_detail.php?id=<?= $id ?>" class="btn btn-primary btn-sm">Review &amp; Respond</a>
                                <a href="delete_report.php?id=<?= $id ?>" class="btn btn-ghost btn-sm" onclick="return confirm('Permanently delete this report?')">Delete</a>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
