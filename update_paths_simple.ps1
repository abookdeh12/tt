# Simple script to update paths in PHP files
$baseDir = "c:\Users\NEED-CO\Desktop\ab"

# Function to update a single file
function Update-File {
    param($filePath, $relativePath)
    
    $content = Get-Content $filePath -Raw
    $original = $content
    
    # Update database includes
    $content = $content -replace "require_once 'config/database.php'", "require_once __DIR__ . '$relativePath/config/database.php'"
    $content = $content -replace 'require_once "config/database.php"', "require_once __DIR__ . '$relativePath/config/database.php'"
    
    # Update other includes
    $content = $content -replace "include 'includes/([^']+)'", "include __DIR__ . '$relativePath/includes/`$1'"
    $content = $content -replace 'include "includes/([^"]+)"', "include __DIR__ . '$relativePath/includes/`$1'"
    
    # Update asset paths
    $content = $content -replace '(["''])(?!http)([^"'']+)?assets/([^"'']+)(["''])', '$1/assets/$3$4'
    
    if ($content -ne $original) {
        Write-Host "Updating: $filePath"
        $content | Set-Content -Path $filePath -NoNewline
    }
}

# Process root PHP files
Get-ChildItem -Path $baseDir -Filter "*.php" -File | ForEach-Object {
    Update-File -filePath $_.FullName -relativePath ''
}

# Process pages directory
Get-ChildItem -Path "$baseDir\pages" -Recurse -Filter "*.php" -File | ForEach-Object {
    $depth = ($_.DirectoryName -replace [regex]::Escape($baseDir), '' -split '[\\/]' | Where-Object { $_ }).Count
    $relativePath = '../' * $depth
    Update-File -filePath $_.FullName -relativePath $relativePath
}

# Process includes directory
Get-ChildItem -Path "$baseDir\includes" -Filter "*.php" -File | ForEach-Object {
    Update-File -filePath $_.FullName -relativePath '..'
}

Write-Host "Path updates complete!"
