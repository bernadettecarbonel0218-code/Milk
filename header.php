<?php
require_once __DIR__ . '/database.php';
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
$activePage = $activePage ?? '';
$pageName = $_SESSION['user_name'] ?? '';
?>
<aside id="sidebar" class="sidebar">
    <div class="brand">
        <span>Moo Milk Tracker</span>
    </div>
    <nav id="navigation">
        <a class="nav-item <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php" title="Dashboard">
            <span class="nav-text">Dashboard</span>
        </a>
        <a class="nav-item <?php echo $activePage === 'cows' ? 'active' : ''; ?>" href="cow_records.php" title="Cow Records">
            <span class="nav-text">Cow Records</span>
        </a>
        <a class="nav-item <?php echo $activePage === 'milk' ? 'active' : ''; ?>" href="milk_inventory.php" title="Milk Inventory">
            <span class="nav-text">Milk Inventory</span>
        </a>
        <a class="nav-item <?php echo $activePage === 'reports' ? 'active' : ''; ?>" href="production_reports.php" title="Production Reports">
            <span class="nav-text">Production Reports</span>
        </a>
    </nav>
    <div class="sidebar-bottom">
        <a id="logoutLink" class="nav-item logout" href="logout.php" title="Log Out">
            <span class="nav-text">Log Out</span>
        </a>
    </div>
</aside>