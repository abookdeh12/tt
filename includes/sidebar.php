<div class="sidebar">
    <div class="logo">
        <h2>🏋️ AB System</h2>
    </div>
    
    <nav class="nav-menu">
        <ul>
            <?php if (hasPermission('dashboard')): ?>
            <li><a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <span class="icon">📊</span> Dashboard
            </a></li>
            <?php endif; ?>
            
            <?php if (hasPermission('clients')): ?>
            <li><a href="clients.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'clients.php' ? 'active' : ''; ?>">
                <span class="icon">👥</span> Clients
            </a></li>
            <?php endif; ?>
            
            <?php if (hasPermission('gym')): ?>
            <li><a href="gym.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'gym.php' ? 'active' : ''; ?>">
                <span class="icon">🏋️</span> Gym
            </a></li>
            <?php endif; ?>
            
            <?php if (hasPermission('pos')): ?>
            <li><a href="pos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'pos.php' ? 'active' : ''; ?>">
                <span class="icon">🛒</span> POS
            </a></li>
            <?php endif; ?>
            
            <?php if (hasPermission('reports')): ?>
            <li><a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                <span class="icon">📈</span> Reports
            </a></li>
            <?php endif; ?>
            
            <?php if (hasPermission('packages')): ?>
            <li><a href="packages.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'packages.php' ? 'active' : ''; ?>">
                <span class="icon">📦</span> Packages & Items
            </a></li>
            <?php endif; ?>
            
            <?php if (hasPermission('social')): ?>
            <li><a href="social.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'social.php' ? 'active' : ''; ?>">
                <span class="icon">💬</span> Social Media
            </a></li>
            <?php endif; ?>
            
            <?php if (hasPermission('settings')): ?>
            <li><a href="settings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                <span class="icon">⚙️</span> Settings
            </a></li>
            <?php endif; ?>
        </ul>
    </nav>
    
    <div class="user-info">
        <p>Welcome, <?php echo $_SESSION['username']; ?></p>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>
