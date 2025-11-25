# Fix all paths in PHP files
$baseDir = "c:\Users\NEED-CO\Desktop\ab"

function Update-PathsInFile {
    param (
        [string]$filePath,
        [string]$relativePathToRoot
    )
    
    $content = Get-Content -Path $filePath -Raw -ErrorAction SilentlyContinue
    if (-not $content) { return }
    
    $originalContent = $content
    
    # Update require/include paths
    $content = $content -replace "(require|include)(_once)?\s*['\"]config/database\\.php['\"]", "`$1`$2 __DIR__ . '$relativePathToRoot/config/database.php'"
    $content = $content -replace "(require|include)(_once)?\s*[\"']includes/([^\"']+)[\"']", "`$1`$2 __DIR__ . '$relativePathToRoot/includes/`$3'"
    
    # Update asset paths (CSS, JS, images)
    $content = $content -replace '(["''])(?!http)([^"'']+)?assets/([^"'']+)(["''])', '${1}/assets/${3}${4}'
    
    # Only write if content changed
    if ($content -ne $originalContent) {
        Write-Host "Updating paths in: $filePath"
        Set-Content -Path $filePath -Value $content -NoNewline
    }
}

# Process root PHP files
Get-ChildItem -Path $baseDir -Filter "*.php" -File | ForEach-Object {
    Update-PathsInFile -filePath $_.FullName -relativePathToRoot ''
}

# Process pages directory
Get-ChildItem -Path "$baseDir\pages" -Recurse -Filter "*.php" -File | ForEach-Object {
    $relativeDepth = ($_.DirectoryName -replace [regex]::Escape($baseDir), '' -split '[\\/]' | Where-Object { $_ }).Count
    $relativePath = '../' * $relativeDepth
    Update-PathsInFile -filePath $_.FullName -relativePathToRoot $relativePath
}

# Process includes directory
Get-ChildItem -Path "$baseDir\includes" -Filter "*.php" -File | ForEach-Object {
    Update-PathsInFile -filePath $_.FullName -relativePathToRoot '..'
}

Write-Host "All paths have been updated successfully!"
