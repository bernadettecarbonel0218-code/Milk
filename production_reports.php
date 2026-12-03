<?php
require __DIR__ . '/database.php';
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
$userId = (int) $_SESSION['user_id'];
$reportGenerated = false;
$reportMessage = '';
$cowId = 0;
$period = 'all';
$startDate = '';
$endDate = '';
$periodLabel = 'All Dates';
$cowLabel = 'All Cows';
$sql = "SELECT id, cow_tag, name FROM cows WHERE user_id = ? ORDER BY id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$cows = $stmt->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportGenerated = true;
    $cowId = (int) ($_POST['cow_id'] ?? 0);
    $period = $_POST['period'] ?? 'all';
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    if ($cowId < 0) {
        $cowId = 0;
    }
    if ($cowId > 0) {
        $validCow = false;
        foreach ($cows as $cow) {
            if ((int) $cow['id'] === $cowId) {
                $validCow = true;
                $cowLabel = $cow['cow_tag'] . ' - ' . $cow['name'];
            }
        }
        if (!$validCow) {
            $cowId = 0;
            $reportMessage = 'Choose a valid cow.';
        }
    }
    $conditions = "m.user_id = ?";
    $values = [$userId];
    if ($cowId > 0) {
        $conditions .= " AND m.cow_id = ?";
        $values[] = $cowId;
    }
    $today = new DateTime();
    $todayString = $today->format('Y-m-d');
    if ($period === 'today') {
        $conditions .= " AND m.record_date = ?";
        $values[] = $todayString;
        $periodLabel = 'Today';
    } elseif ($period === 'week') {
        $weekDay = (int) $today->format('N');
        $weekStart = clone $today;
        $weekStart->modify('-' . ($weekDay - 1) . ' days');
        $weekEnd = clone $weekStart;
        $weekEnd->modify('+6 days');
        $conditions .= " AND m.record_date >= ? AND m.record_date <= ?";
        $values[] = $weekStart->format('Y-m-d');
        $values[] = $weekEnd->format('Y-m-d');
        $periodLabel = 'This Week';
    } elseif ($period === 'month') {
        $monthStart = new DateTime($today->format('Y-m-01'));
        $monthEnd = new DateTime($today->format('Y-m-t'));
        $conditions .= " AND m.record_date >= ? AND m.record_date <= ?";
        $values[] = $monthStart->format('Y-m-d');
        $values[] = $monthEnd->format('Y-m-d');
        $periodLabel = 'This Month';
    } elseif ($period === 'custom') {
        $startValid = validDate($startDate);
        $endValid = validDate($endDate);
        if (!$startValid || !$endValid) {
            $reportMessage = 'Choose a valid start date and end date.';
        } elseif ($startDate > $endDate) {
            $reportMessage = 'Start date must not be after end date.';
        } else {
            $conditions .= " AND m.record_date >= ? AND m.record_date <= ?";
            $values[] = $startDate;
            $values[] = $endDate;
            $periodLabel = 'Custom Date Range';
        }
    } else {
        $period = 'all';
        $periodLabel = 'All Dates';
    }
    $summary = [
        'record_count' => 0,
        'morning_total' => 0,
        'evening_total' => 0,
        'overall_total' => 0
    ];
    $records = [];
    $cowSummary = [];
    if ($reportMessage === '') {
        $sql = "SELECT
                COUNT(*) AS record_count,
                COALESCE(SUM(m.morning_liters), 0) AS morning_total,
                COALESCE(SUM(m.evening_liters), 0) AS evening_total,
                COALESCE(SUM(m.morning_liters + m.evening_liters), 0) AS overall_total,
                COUNT(DISTINCT m.cow_id) AS cow_count
                FROM milk_records m
                JOIN cows c ON c.id = m.cow_id
                WHERE " . $conditions;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        $summaryRow = $stmt->fetch();
        if ($summaryRow) {
            $summary['record_count'] = (int) $summaryRow['record_count'];
            $summary['morning_total'] = (float) $summaryRow['morning_total'];
            $summary['evening_total'] = (float) $summaryRow['evening_total'];
            $summary['overall_total'] = (float) $summaryRow['overall_total'];
        }
        $sql = "SELECT c.cow_tag, c.name AS cow_name,
                COALESCE(SUM(m.morning_liters), 0) AS morning_total,
                COALESCE(SUM(m.evening_liters), 0) AS evening_total,
                COALESCE(SUM(m.morning_liters + m.evening_liters), 0) AS overall_total
                FROM milk_records m
                JOIN cows c ON c.id = m.cow_id
                WHERE " . $conditions . "
                GROUP BY c.id, c.cow_tag, c.name
                ORDER BY c.name ASC, c.cow_tag ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        $cowSummary = $stmt->fetchAll();
        $sql = "SELECT m.record_date, c.cow_tag, c.name AS cow_name,
                m.morning_liters, m.evening_liters,
                (m.morning_liters + m.evening_liters) AS total_liters
                FROM milk_records m
                JOIN cows c ON c.id = m.cow_id
                WHERE " . $conditions . "
                ORDER BY m.record_date DESC, c.name ASC, c.cow_tag ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        $records = $stmt->fetchAll();
    }
}
function validDate($date)
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $parts = explode('-', $date);
    return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}
$activePage = 'reports';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Production Reports | Moo Milk Tracker</title>
    <link rel="stylesheet" href="style.css?v=5">
</head>
<body>
<div class="app">
    <?php include __DIR__ . '/header.php'; ?>
    <main class="main-content">
        <header class="topbar"><strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></header>
        <section class="page">
            <div class="page-heading">
                <h1>Production Reports</h1>
                <?php if ($reportGenerated && $reportMessage === '' && count($records) > 0): ?>
                    <button id="printReportBtn" class="button secondary no-print" type="button">Print Report</button>
                <?php endif; ?>
            </div>
            <div class="panel no-print">
                <form method="post" action="production_reports.php" class="filter-grid">
                    <div class="field compact">
                        <label for="cow_id">Cow</label>
                        <select id="cow_id" name="cow_id">
                            <option value="0" <?php echo $cowId === 0 ? 'selected' : ''; ?>>All Cows</option>
                            <?php foreach ($cows as $cow): ?>
                                <option value="<?php echo (int) $cow['id']; ?>" <?php echo $cowId === (int) $cow['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cow['cow_tag'] . ' - ' . $cow['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field compact">
                        <label for="period">Report Period</label>
                        <select id="period" name="period">
                            <option value="all" <?php echo $period === 'all' ? 'selected' : ''; ?>>All Dates</option>
                            <option value="today" <?php echo $period === 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="week" <?php echo $period === 'week' ? 'selected' : ''; ?>>This Week</option>
                            <option value="month" <?php echo $period === 'month' ? 'selected' : ''; ?>>This Month</option>
                            <option value="custom" <?php echo $period === 'custom' ? 'selected' : ''; ?>>Custom Date Range</option>
                        </select>
                    </div>
                    <div id="customDateFields" class="custom-date-fields <?php echo $period === 'custom' ? '' : 'hidden'; ?>">
                        <div class="field compact">
                            <label for="start_date">Start Date</label>
                            <input id="start_date" name="start_date" type="date" value="<?php echo htmlspecialchars($startDate); ?>">
                        </div>
                        <div class="field compact">
                            <label for="end_date">End Date</label>
                            <input id="end_date" name="end_date" type="date" value="<?php echo htmlspecialchars($endDate); ?>">
                        </div>
                    </div>
                    <button class="button primary" type="submit">Generate Report</button>
                </form>
                <?php if ($reportMessage !== ''): ?>
                    <p class="message error"><?php echo htmlspecialchars($reportMessage); ?></p>
                <?php endif; ?>
            </div>
            <?php if ($reportGenerated && $reportMessage === ''): ?>
                <div id="reportPrintArea">
                    <h2 class="print-title">Moo Milk Tracker Production Report</h2>
                    <p class="print-info"><strong>Cow:</strong> <?php echo htmlspecialchars($cowLabel); ?> &nbsp; <strong>Period:</strong> <?php echo htmlspecialchars($periodLabel); ?></p>
                    <?php if (count($records) === 0): ?>
                        <div class="panel">
                            <p class="empty-state">No milk production records found for the selected filters.</p>
                        </div>
                    <?php else: ?>
                        <div class="stat-grid report-summary">
                            <article class="stat-card">
                                <span>Total Milk Production</span>
                                <strong><?php echo number_format($summary['overall_total'], 2); ?> L</strong>
                            </article>
                            <article class="stat-card">
                                <span>Morning Production</span>
                                <strong><?php echo number_format($summary['morning_total'], 2); ?> L</strong>
                            </article>
                            <article class="stat-card">
                                <span>Evening Production</span>
                                <strong><?php echo number_format($summary['evening_total'], 2); ?> L</strong>
                            </article>
                            <article class="stat-card">
                                <span>Number of Records</span>
                                <strong><?php echo $summary['record_count']; ?></strong>
                            </article>
                        </div>
                        <div class="panel">
                            <h2>Production Summary by Cow</h2>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Cow Tag</th>
                                            <th>Cow Name</th>
                                            <th>Total Morning Milk (L)</th>
                                            <th>Total Evening Milk (L)</th>
                                            <th>Overall Milk Production (L)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cowSummary as $row): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['cow_tag']); ?></td>
                                                <td><?php echo htmlspecialchars($row['cow_name']); ?></td>
                                                <td><?php echo number_format((float) $row['morning_total'], 2); ?></td>
                                                <td><?php echo number_format((float) $row['evening_total'], 2); ?></td>
                                                <td><strong><?php echo number_format((float) $row['overall_total'], 2); ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="panel">
                            <h2>Daily Production Breakdown</h2>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Cow Tag</th>
                                            <th>Cow Name</th>
                                            <th>Morning (L)</th>
                                            <th>Evening (L)</th>
                                            <th>Total (L)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($records as $row): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['record_date']); ?></td>
                                                <td><?php echo htmlspecialchars($row['cow_tag']); ?></td>
                                                <td><?php echo htmlspecialchars($row['cow_name']); ?></td>
                                                <td><?php echo number_format((float) $row['morning_liters'], 2); ?></td>
                                                <td><?php echo number_format((float) $row['evening_liters'], 2); ?></td>
                                                <td><strong><?php echo number_format((float) $row['total_liters'], 2); ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>
<script src="script.js"></script>
</body>
</html>