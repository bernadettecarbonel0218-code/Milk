<?php
require __DIR__ . '/database.php';
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$today = new DateTime();
$todayString = $today->format('Y-m-d');
$weekDay = (int) $today->format('N');
$daysSinceMonday = $weekDay - 1;
$weekStart = clone $today;
$weekStart->modify('-' . $daysSinceMonday . ' days');
$weekEnd = clone $weekStart;
$weekEnd->modify('+6 days');

$sql = "SELECT COUNT(*) FROM cows WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$cowCount = (int) $stmt->fetchColumn();

$sql = "SELECT
        COALESCE(SUM(CASE WHEN record_date = ? THEN morning_liters ELSE 0 END), 0) AS morning_today,
        COALESCE(SUM(CASE WHEN record_date = ? THEN evening_liters ELSE 0 END), 0) AS evening_today,
        COALESCE(SUM(CASE WHEN record_date >= ? AND record_date <= ? THEN morning_liters + evening_liters ELSE 0 END), 0) AS week_total
        FROM milk_records
        WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    $todayString,
    $todayString,
    $weekStart->format('Y-m-d'),
    $weekEnd->format('Y-m-d'),
    $userId
]);
$stats = $stmt->fetch();

$sql = "SELECT m.record_date, m.morning_liters, m.evening_liters,
        (m.morning_liters + m.evening_liters) AS total_liters,
        c.cow_tag, c.name AS cow_name
        FROM milk_records m
        JOIN cows c ON c.id = m.cow_id
        WHERE m.user_id = ?
        ORDER BY m.record_date DESC, m.id DESC
        LIMIT 8";
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$recentRecords = $stmt->fetchAll();

$chartStart = clone $today;
$chartStart->modify('-6 days');
$sql = "SELECT record_date, SUM(morning_liters + evening_liters) AS daily_total
        FROM milk_records
        WHERE user_id = ? AND record_date >= ? AND record_date <= ?
        GROUP BY record_date";
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId, $chartStart->format('Y-m-d'), $todayString]);
$dailyRows = $stmt->fetchAll();
$dailyTotals = [];
foreach ($dailyRows as $row) {
    $dailyTotals[$row['record_date']] = (float) $row['daily_total'];
}

$weekDays = [];
$maxMilk = 0;
for ($i = 6; $i >= 0; $i--) {
    $date = clone $today;
    $date->modify('-' . $i . ' days');
    $dateString = $date->format('Y-m-d');
    $total = $dailyTotals[$dateString] ?? 0;
    $weekDays[] = [
        'label' => $date->format('D'),
        'total' => $total
    ];
    $maxMilk = max($maxMilk, $total);
}

$activePage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Moo Milk Tracker</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
    <?php include __DIR__ . '/header.php'; ?>
    <main class="main-content">
        <header class="topbar"><strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></header>
        <section class="page">
            <div class="page-heading"><h1>Dashboard</h1></div>
            <div class="stat-grid">
                <article class="stat-card">
                    <span>Registered Cows</span>
                    <strong><?php echo $cowCount; ?></strong>
                </article>
                <article class="stat-card">
                    <span>Morning Today</span>
                    <strong><?php echo number_format((float) $stats['morning_today'], 2); ?> L</strong>
                </article>
                <article class="stat-card">
                    <span>Evening Today</span>
                    <strong><?php echo number_format((float) $stats['evening_today'], 2); ?> L</strong>
                </article>
                <article class="stat-card">
                    <span>This Week</span>
                    <strong><?php echo number_format((float) $stats['week_total'], 2); ?> L</strong>
                </article>
            </div>
            <div class="panel weekly-chart-panel">
                <h2>Weekly Milk Production</h2>
                <div class="weekly-chart">
                    <?php foreach ($weekDays as $day): ?>
                        <?php
                        $height = $maxMilk > 0 && $day['total'] > 0
                            ? (int) (($day['total'] / $maxMilk) * 150)
                            : 4;
                        ?>
                        <div class="weekly-chart-day">
                            <span class="weekly-total"><?php echo number_format($day['total'], 1); ?> L</span>
                            <div class="weekly-bar" style="height: <?php echo $height; ?>px;"></div>
                            <span class="weekly-label"><?php echo htmlspecialchars($day['label']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="panel">
                <h2>Recent Milk Records</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Cow Tag</th>
                                <th>Cow</th>
                                <th>Morning (L)</th>
                                <th>Evening (L)</th>
                                <th>Total (L)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($recentRecords) === 0): ?>
                                <tr><td class="empty-state" colspan="6">No milk production records.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentRecords as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['record_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['cow_tag']); ?></td>
                                        <td><?php echo htmlspecialchars($row['cow_name']); ?></td>
                                        <td><?php echo number_format((float) $row['morning_liters'], 2); ?></td>
                                        <td><?php echo number_format((float) $row['evening_liters'], 2); ?></td>
                                        <td><strong><?php echo number_format((float) $row['total_liters'], 2); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>
<script src="script.js"></script>
</body>
</html>
