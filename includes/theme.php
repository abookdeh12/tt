<?php
function getThemeSettings() {
    // Check if user has custom theme settings
    if (isset($_SESSION['user_id'])) {
        global $conn;
        if (!isset($conn)) {
            $conn = getDBConnection();
        }
        
        $stmt = $conn->prepare("SELECT theme_settings FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $themeData = $stmt->fetchColumn();
        
        if ($themeData) {
            $theme = json_decode($themeData, true);
            if ($theme) {
                return $theme;
            }
        }
    }
    
    // Return default theme
    return [
        'primary' => '#4CAF50',
        'background' => '#f5f5f5',
        'text' => '#333333',
        'sidebar' => '#2c3e50',
        'accent' => '#e74c3c'
    ];
}

function renderThemeCSS() {
    $theme = getThemeSettings();
    
    echo "<style>
    :root {
        --primary-color: {$theme['primary']};
        --background-color: {$theme['background']};
        --text-primary: {$theme['text']};
        --sidebar-bg: {$theme['sidebar']};
        --accent-color: {$theme['accent']};
    }
    
    body {
        background-color: var(--background-color);
        color: var(--text-primary);
    }
    
    .sidebar {
        background: var(--sidebar-bg);
    }
    
    .btn-primary {
        background: var(--primary-color);
    }
    
    .btn-primary:hover {
        background: color-mix(in srgb, var(--primary-color) 80%, black);
    }
    
    .stat-box {
        background: var(--primary-color);
    }
    
    .nav-menu a:hover,
    .nav-menu a.active {
        background: var(--primary-color);
    }
    </style>";
}
?>
