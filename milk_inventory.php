<?php
require __DIR__ . '/database.php';
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
$userId = (int) $_SESSION['user_id'];
$message = '';
$editRecord = null;
if (isset($_POST['save_milk'])) {
    $cowId = (int) $_POST['cow_id'];
    $recordDate = trim($_POST['record_date']);
    $morning = trim($_POST['morning_liters']);
    $evening = trim($_POST['evening_liters']);
    if ($cowId > 0 && $recordDate !== '' && $morning !== '' && $evening !== '' &&
        is_numeric($morning) && is_numeric($evening) && $morning >= 0 && $evening >= 0) {
        $sql = "SELECT id FROM cows WHERE id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cowId, $userId]);
        if ($stmt->fetch()) {
            if (isset($_POST['milk_id']) && $_POST['milk_id'] !== '') {
                $milkId = (int) $_POST['milk_id'];
                $sql = "UPDATE milk_records SET cow_id = ?, record_date = ?, morning_liters = ?, evening_liters = ? WHERE id = ? AND user_id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$cowId, $recordDate, $morning, $evening, $milkId, $userId]);
            } else {
                $sql = "INSERT INTO milk_records (user_id, cow_id, record_date, morning_liters, evening_liters) VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$userId, $cowId, $recordDate, $morning, $evening]);
            }
            header('Location: milk_inventory.php');
            exit;
        }
    }
    $message = 'Enter valid milk record information.';
}
if (isset($_POST['save_bulk'])) {
    $recordDate = trim($_POST['record_date']);
    $saved = 0;
    if ($recordDate !== '' && isset($_POST['rows']) && is_array($_POST['rows'])) {
        foreach ($_POST['rows'] as $cowId => $values) {
            $morningText = isset($values['morning']) ? trim($values['morning']) : '';
            $eveningText = isset($values['evening']) ? trim($values['evening']) : '';
            if ($morningText === '' && $eveningText === '') {
                continue;
            }
            $morning = $morningText === '' ? 0 : (float) $morningText;
            $evening = $eveningText === '' ? 0 : (float) $eveningText;
            if (($morningText !== '' && (!is_numeric($morningText) || $morning < 0)) ||
                ($eveningText !== '' && (!is_numeric($eveningText) || $evening < 0))) {
                continue;
            }
            $sql = "SELECT id FROM cows WHERE id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([(int) $cowId, $userId]);
            if (!$stmt->fetch()) {
                continue;
            }
            $sql = "SELECT id FROM milk_records WHERE user_id = ? AND cow_id = ? AND record_date = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, (int) $cowId, $recordDate]);
            $existing = $stmt->fetch();
            if ($existing) {
                $sql = "UPDATE milk_records SET morning_liters = ?, evening_liters = ? WHERE id = ? AND user_id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$morning, $evening, (int) $existing['id'], $userId]);
            } else {
                $sql = "INSERT INTO milk_records (user_id, cow_id, record_date, morning_liters, evening_liters) VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$userId, (int) $cowId, $recordDate, $morning, $evening]);
            }
            $saved++;
        }
    }
    header('Location: milk_inventory.php');
    exit;
}
if (isset($_GET['delete'])) {
    $milkId = (int) $_GET['delete'];
    $sql = "DELETE FROM milk_records WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$milkId, $userId]);
    header('Location: milk_inventory.php');
    exit;
}
if (isset($_GET['edit'])) {
    $milkId = (int) $_GET['edit'];
    $sql = "SELECT * FROM milk_records WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$milkId, $userId]);
    $editRecord = $stmt->fetch();
}
$sql = "SELECT id, cow_tag, name FROM cows WHERE user_id = ? ORDER BY id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$cows = $stmt->fetchAll();
$search = (int) ($_GET['search'] ?? 0);
$period = $_GET['period'] ?? 'all';
$specificDate = $_GET['date'] ?? '';
$conditions = "m.user_id = ?";
$values = [$userId];
if ($search > 0) {
    $conditions .= " AND c.id = ?";
    $values[] = $search;
}
if ($period === 'day') {
    $conditions .= " AND m.record_date = CURDATE()";
}
if ($period === 'date' && $specificDate !== '') {
    $conditions .= " AND m.record_date = ?";
    $values[] = $specificDate;
}
if ($period === 'week') {
    $conditions .= " AND m.record_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)";
}
if ($period === 'month') {
    $conditions .= " AND m.record_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
}
$sql = "SELECT m.*, c.cow_tag, c.name AS cow_name,
        (m.morning_liters + m.evening_liters) AS total_liters
        FROM milk_records m
        JOIN cows c ON c.id = m.cow_id
        WHERE " . $conditions . "
        ORDER BY m.record_date DESC, m.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($values);
$milkRecords = $stmt->fetchAll();
$activePage = 'milk';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Milk Inventory | Moo Milk Tracker</title>
    <link rel="stylesheet" href="style.css?v=3">
</head>
<body>
<div class="app">
    <?php include __DIR__ . '/header.php'; ?>
    <main class="main-content">
        <header class="topbar"><strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></header>
        <section class="page">
            <div class="page-heading">
                <h1>Milk Inventory</h1>
                <div class="actions">
                    <button id="openMilkModal" class="button primary" type="button">Add Milk Record</button>
                    <button id="openBulkModal" class="button secondary" type="button">Bulk Entry</button>
                </div>
            </div>
            <div class="panel">
                <form method="get" action="milk_inventory.php" class="filter-grid milk-filter-grid">
                    <div class="field compact">
                        <label for="search">Search Cow</label>
                        <select id="search" name="search">
                            <option value="0">All Cows</option>
                            <?php foreach ($cows as $cow): ?>
                                <option value="<?php echo (int) $cow['id']; ?>" <?php echo $search === (int) $cow['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cow['cow_tag'] . ' - ' . $cow['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field compact">
                        <label for="period">Date Filter</label>
                        <select id="period" name="period">
                            <option value="all" <?php echo $period === 'all' ? 'selected' : ''; ?>>All Dates</option>
                            <option value="day" <?php echo $period === 'day' ? 'selected' : ''; ?>>Today</option>
                            <option value="date" <?php echo $period === 'date' ? 'selected' : ''; ?>>Specific Day</option>
                            <option value="week" <?php echo $period === 'week' ? 'selected' : ''; ?>>This Week</option>
                            <option value="month" <?php echo $period === 'month' ? 'selected' : ''; ?>>This Month</option>
                        </select>
                    </div>
                    <div id="specificDateWrap" class="field compact <?php echo $period === 'date' ? '' : 'hidden'; ?>">
                        <label for="date">Date</label><input id="date" name="date" type="date" value="<?php echo htmlspecialchars($specificDate); ?>">
                    </div>
                </form>
                <?php if ($message !== ''): ?><p class="message error"><?php echo htmlspecialchars($message); ?></p><?php endif; ?>
                <h2>Milk Inventory Records</h2>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Cow Tag</th><th>Cow</th><th>Morning (L)</th><th>Evening (L)</th><th>Total (L)</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if (count($milkRecords) === 0): ?>
                            <tr><td class="empty-state" colspan="7">No milk production records.</td></tr>
                        <?php else: ?>
                            <?php foreach ($milkRecords as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['record_date']); ?></td>
                                    <td><?php echo htmlspecialchars($row['cow_tag']); ?></td>
                                    <td><?php echo htmlspecialchars($row['cow_name']); ?></td>
                                    <td><?php echo number_format((float) $row['morning_liters'], 2); ?></td>
                                    <td><?php echo number_format((float) $row['evening_liters'], 2); ?></td>
                                    <td><strong><?php echo number_format((float) $row['total_liters'], 2); ?></strong></td>
                                    <td><a class="action-button" href="milk_inventory.php?edit=<?php echo (int) $row['id']; ?>">Edit</a> <a class="delete-button" href="milk_inventory.php?delete=<?php echo (int) $row['id']; ?>" onclick="return confirm('Delete this milk record?');">Delete</a></td>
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
<div id="milkModal" class="modal <?php echo $editRecord ? '' : 'hidden'; ?>">
    <div class="modal-card">
        <div class="modal-heading"><h2><?php echo $editRecord ? 'Edit Milk Record' : 'Add Milk Record'; ?></h2><button id="closeMilkModal" class="close-button" type="button">Close</button></div>
        <form method="post" action="milk_inventory.php">
            <?php if ($editRecord): ?><input type="hidden" name="milk_id" value="<?php echo (int) $editRecord['id']; ?>"><?php endif; ?>
            <div class="field"><label for="cow_id">Cow</label><select id="cow_id" name="cow_id" required>
                <?php foreach ($cows as $cow): ?><option value="<?php echo (int) $cow['id']; ?>" <?php echo (($editRecord['cow_id'] ?? 0) == $cow['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cow['cow_tag'] . ' - ' . $cow['name']); ?></option><?php endforeach; ?>
            </select></div>
            <div class="field"><label for="milk_date">Production Date</label><input id="milk_date" name="record_date" type="date" required value="<?php echo htmlspecialchars($editRecord['record_date'] ?? date('Y-m-d')); ?>"></div>
            <div class="modal-grid">
                <div class="field"><label for="morning">Morning (Liters)</label><input id="morning" name="morning_liters" type="number" min="0" step="0.01" required value="<?php echo htmlspecialchars($editRecord['morning_liters'] ?? ''); ?>"></div>
                <div class="field"><label for="evening">Evening (Liters)</label><input id="evening" name="evening_liters" type="number" min="0" step="0.01" required value="<?php echo htmlspecialchars($editRecord['evening_liters'] ?? ''); ?>"></div>
            </div>
            <p id="milkTotalPreview" class="milk-total-preview">Total: 0 L</p>
            <div class="modal-actions"><button class="button secondary" id="cancelMilkModal" type="button">Cancel</button><button class="button primary" type="submit" name="save_milk">Save Milk Record</button></div>
        </form>
    </div>
</div>
<div id="bulkModal" class="modal hidden">
    <div class="modal-card bulk-modal-card">
        <div class="modal-heading"><h2>Bulk Daily Entry</h2><button id="closeBulkModal" class="close-button" type="button">Close</button></div>
        <form method="post" action="milk_inventory.php">
            <div class="field compact"><label for="bulk_date">Production Date</label><input id="bulk_date" name="record_date" type="date" required value="<?php echo date('Y-m-d'); ?>"></div>
            <div class="table-wrap bulk-rows-scroll">
                <table class="bulk-table">
                    <thead><tr><th>Cow Tag</th><th>Cow Name</th><th>Morning (L)</th><th>Evening (L)</th><th>Total (L)</th></tr></thead>
                    <tbody>
                    <?php foreach ($cows as $cow): ?>
                        <tr class="bulk-row">
                            <td><?php echo htmlspecialchars($cow['cow_tag']); ?></td>
                            <td><?php echo htmlspecialchars($cow['name']); ?></td>
                            <td><input type="number" name="rows[<?php echo (int) $cow['id']; ?>][morning]" min="0" step="0.01"></td>
                            <td><input type="number" name="rows[<?php echo (int) $cow['id']; ?>][evening]" min="0" step="0.01"></td>
                            <td><strong class="bulk-total">-</strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="modal-actions"><button id="cancelBulkModal" class="button secondary" type="button">Cancel</button><button class="button primary" type="submit" name="save_bulk">Save All Entries</button></div>
        </form>
    </div>
</div>
<script src="script.js?v=4"></script>
</body>
</html>