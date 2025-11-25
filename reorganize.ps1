# Create main directories
$directories = @(
    "pages/admin",
    "pages/clients",
    "pages/gym",
    "pages/pos",
    "pages/reports",
    "pages/settings",
    "pages/packages",
    "pages/social",
    "pages/dashboard",
    "assets/js",
    "assets/css",
    "assets/img",
    "includes",
    "config"
)

foreach ($dir in $directories) {
    if (!(Test-Path $dir)) {
        New-Item -ItemType Directory -Force -Path $dir
        Write-Host "Created directory: $dir"
    }
}
# Move admin files
Move-Item -Path "admin-access.php" -Destination "pages/admin/access.php" -ErrorAction SilentlyContinue
Move-Item -Path "admin-database.php" -Destination "pages/admin/database.php" -ErrorAction SilentlyContinue
Move-Item -Path "admin-setup.php" -Destination "pages/admin/setup.php" -ErrorAction SilentlyContinue
Move-Item -Path "manage-staff.php" -Destination "pages/admin/manage-staff.php" -ErrorAction SilentlyContinue
# Move client files
if (Test-Path "clients.php") {
    Move-Item -Path "clients.php" -Destination "pages/clients/index.php" -Force
}
if (Test-Path "search_clients.php") {
    Move-Item -Path "search_clients.php" -Destination "pages/clients/search.php" -Force
}
if (Test-Path "get_client.php") {
    Move-Item -Path "get_client.php" -Destination "pages/clients/get.php" -Force
}
# Move other main pages
if (Test-Path "gym") {
    Move-Item -Path "gym" -Destination "pages/gym/index.php" -Force
}

$pages = @{
    "pos.php" = "pages/pos/index.php"
    "reports.php" = "pages/reports/index.php"
    "packages.php" = "pages/packages/index.php"
    "social.php" = "pages/social/index.php"
    "dashboard.php" = "pages/dashboard/index.php"
}

foreach ($file in $pages.GetEnumerator()) {
    if (Test-Path $file.Key) {
        Move-Item -Path $file.Key -Destination $file.Value -Force
        Write-Host "Moved $($file.Key) to $($file.Value)"
    }
}
# Move JavaScript files
Get-ChildItem -Path "*.js" -Exclude "node_modules" | ForEach-Object {
    Move-Item -Path $_.FullName -Destination "assets/js/" -Force
    Write-Host "Moved $($_.Name) to assets/js/"
}
# Move database and config
if (Test-Path "database.php") {
    Move-Item -Path "database.php" -Destination "config/" -Force
}

# Move includes
if (Test-Path "sidebar.php") {
    Move-Item -Path "sidebar.php" -Destination "includes/" -Force
}
if (Test-Path "theme.php") {
    Move-Item -Path "theme.php" -Destination "includes/" -Force
}
# Create/Update index.php
$indexContent = @"
<?php
require_once 'pages/dashboard/index.php';
?>
"@

$indexContent | Set-Content -Path "index.php" -Force
# Create .htaccess
$htaccessContent = @"
RewriteEngine On
RewriteBase /

# Redirect to dashboard
RewriteRule ^$ pages/dashboard/ [L]

# Handle requests to /admin, /clients, etc.
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^([^/]+)/?$ pages/$1/ [L]

# Handle requests to /admin/anything, /clients/anything, etc.
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^([^/]+)/(.*)$ pages/$1/$2 [L]
"@

$htaccessContent | Set-Content -Path ".htaccess" -Force
# Remove any empty directories
Get-ChildItem -Path . -Recurse -Directory | 
    Where-Object { $_.GetFiles().Count -eq 0 -and $_.GetDirectories().Count -eq 0 } | 
    Remove-Item -Force -Recurse