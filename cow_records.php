<?php
require __DIR__ . '/database.php';
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
$userId = (int) $_SESSION['user_id'];
$message = '';
$editCow = null;
if (isset($_POST['save_cow'])) {
    $cowTag = trim($_POST['cow_tag']);
    $name = trim($_POST['name']);
    $breed = trim($_POST['breed']);
    $birthDate = trim($_POST['birth_date']);
    $status = trim($_POST['status']);
    if ($breed === 'Other') {
        $breed = trim($_POST['custom_breed']);
    }
    if ($cowTag === '' || $name === '' || $breed === '') {
        $message = 'Cow tag, name, and breed are required.';
    } else {
        if (isset($_POST['cow_id']) && $_POST['cow_id'] !== '') {
            $cowId = (int) $_POST['cow_id'];
            $sql = "UPDATE cows SET cow_tag = ?, name = ?, breed = ?, birth_date = ?, status = ? WHERE id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cowTag, $name, $breed, $birthDate ?: null, $status, $cowId, $userId]);
        } else {
            $sql = "INSERT INTO cows (user_id, cow_tag, name, breed, birth_date, status) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $cowTag, $name, $breed, $birthDate ?: null, $status]);
        }
        header('Location: cow_records.php');
        exit;
    }
}
if (isset($_GET['delete'])) {
    $cowId = (int) $_GET['delete'];
    if ($cowId > 0) {
        $sql = "DELETE FROM cows WHERE id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cowId, $userId]);
    }
    header('Location: cow_records.php');
    exit;
}
if (isset($_GET['edit'])) {
    $cowId = (int) $_GET['edit'];
    $sql = "SELECT * FROM cows WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cowId, $userId]);
    $editCow = $stmt->fetch();
}
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $sql = "SELECT * FROM cows WHERE user_id = ? AND (cow_tag LIKE ? OR name LIKE ? OR breed LIKE ?) ORDER BY id ASC";
    $stmt = $pdo->prepare($sql);
    $searchValue = '%' . $search . '%';
    $stmt->execute([$userId, $searchValue, $searchValue, $searchValue]);
} else {
    $sql = "SELECT * FROM cows WHERE user_id = ? ORDER BY id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
}
$cows = $stmt->fetchAll();
$breeds = ['Holstein-Friesian', 'Jersey', 'Sahiwal', 'Brahman', 'Angus', 'Hereford', 'Simmental', 'Charolais', 'Brown Swiss', 'Native Philippine Cattle', 'Other'];
$activePage = 'cows';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cow Records | Moo Milk Tracker</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
    <?php include __DIR__ . '/header.php'; ?>
    <main class="main-content">
        <header class="topbar"><strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></header>
        <section class="page">
            <div class="page-heading">
                <h1>Cow Records</h1>
                <?php if (!$editCow): ?>
                    <button id="openCowModal" class="button primary" type="button">Add Cow</button>
                <?php endif; ?>
            </div>
            <div class="panel">
                <div class="panel-heading">
                    <h2>Registered Cows</h2>
                    <form method="get" action="cow_records.php">
                        <input class="search-input" name="search" type="search" placeholder="Search cows" value="<?php echo htmlspecialchars($search); ?>">
                    </form>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Cow Tag</th><th>Name</th><th>Breed</th><th>Birth Date</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if (count($cows) === 0): ?>
                            <tr><td class="empty-state" colspan="6">No cows registered.</td></tr>
                        <?php else: ?>
                            <?php foreach ($cows as $cow): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cow['cow_tag']); ?></td>
                                    <td><?php echo htmlspecialchars($cow['name']); ?></td>
                                    <td><?php echo htmlspecialchars($cow['breed']); ?></td>
                                    <td><?php echo htmlspecialchars($cow['birth_date'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($cow['status']); ?></td>
                                    <td>
                                        <a class="action-button" href="cow_records.php?edit=<?php echo (int) $cow['id']; ?>">Edit</a>
                                        <a class="delete-button" href="cow_records.php?delete=<?php echo (int) $cow['id']; ?>" onclick="return confirm('Delete this cow and its milk records?');">Delete</a>
                                    </td>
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
<div id="cowModal" class="modal <?php echo $editCow ? '' : 'hidden'; ?>">
    <div class="modal-card">
        <div class="modal-heading">
            <h2><?php echo $editCow ? 'Edit Cow' : 'Add Cow'; ?></h2>
            <button id="closeCowModal" class="close-button" type="button">Close</button>
        </div>
        <?php if ($message !== ''): ?><p class="message error"><?php echo htmlspecialchars($message); ?></p><?php endif; ?>
        <form method="post" action="cow_records.php" class="cow-form">
                    <?php if ($editCow): ?><input type="hidden" name="cow_id" value="<?php echo (int) $editCow['id']; ?>"><?php endif; ?>
                    <div class="field"><label for="cow_tag">Cow Tag</label><input id="cow_tag" name="cow_tag" type="text" required value="<?php echo htmlspecialchars($editCow['cow_tag'] ?? ''); ?>"></div>
                    <div class="field"><label for="name">Cow Name</label><input id="name" name="name" type="text" required value="<?php echo htmlspecialchars($editCow['name'] ?? ''); ?>"></div>
                    <?php
                    $knownBreed = false;
                    if ($editCow) {
                        foreach ($breeds as $breedOption) {
                            if ($breedOption !== 'Other' && $editCow['breed'] === $breedOption) {
                                $knownBreed = true;
                            }
                        }
                    }
                    ?>
                    <div class="field">
                        <label for="breed">Breed</label>
                        <select id="breed" name="breed" required>
                            <option value="">Select breed</option>
                            <?php foreach ($breeds as $breedOption): ?>
                                <?php
                                $selected = '';
                                if ($editCow && $editCow['breed'] === $breedOption) $selected = ' selected';
                                if ($editCow && $breedOption === 'Other' && !$knownBreed) $selected = ' selected';
                                ?>
                                <option value="<?php echo htmlspecialchars($breedOption); ?>"<?php echo $selected; ?>><?php echo htmlspecialchars($breedOption); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="customBreedWrap" class="field<?php echo ($editCow && !$knownBreed) ? '' : ' hidden'; ?>">
                        <label for="custom_breed">Custom Breed</label>
                        <input id="custom_breed" name="custom_breed" type="text" value="<?php echo ($editCow && !$knownBreed) ? htmlspecialchars($editCow['breed']) : ''; ?>"<?php echo ($editCow && !$knownBreed) ? ' required' : ''; ?>>
                    </div>
                    <div class="field"><label for="birth_date">Birth Date</label><input id="birth_date" name="birth_date" type="date" value="<?php echo htmlspecialchars($editCow['birth_date'] ?? ''); ?>"></div>
                    <div class="field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <?php foreach (['Active', 'Pregnant', 'Dry', 'Inactive'] as $status): ?>
                                <option<?php echo (($editCow['status'] ?? 'Active') === $status) ? ' selected' : ''; ?>><?php echo $status; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
            <div class="modal-actions">
                <button id="cancelCowModal" class="button secondary" type="button">Cancel</button>
                <button class="button primary" type="submit" name="save_cow">Save Cow</button>
            </div>
        </form>
    </div>
</div>
<script src="script.js"></script>
</body>
</html>