# Reorganize PHP Folder Structure
# Run this PowerShell script to organize files

# Create directories
New-Item -ItemType Directory -Force -Path "docs"
New-Item -ItemType Directory -Force -Path "sql"
New-Item -ItemType Directory -Force -Path "utils"
New-Item -ItemType Directory -Force -Path "admin\docs"
New-Item -ItemType Directory -Force -Path "nurse\docs"

# Move SQL files
Move-Item -Path "database*.sql" -Destination "sql\" -Force -ErrorAction SilentlyContinue
Move-Item -Path "fix_availability_table.sql" -Destination "sql\" -Force -ErrorAction SilentlyContinue

# Move documentation files (root)
Move-Item -Path "*.md" -Destination "docs\" -Force -ErrorAction SilentlyContinue

# Move utility files
Move-Item -Path "create_admin.php" -Destination "utils\" -Force -ErrorAction SilentlyContinue
Move-Item -Path "debug*.php" -Destination "utils\" -Force -ErrorAction SilentlyContinue
Move-Item -Path "test*.php" -Destination "utils\" -Force -ErrorAction SilentlyContinue
Move-Item -Path "install_requests_tables.php" -Destination "utils\" -Force -ErrorAction SilentlyContinue

# Move admin documentation
Move-Item -Path "admin\*.md" -Destination "admin\docs\" -Force -ErrorAction SilentlyContinue

# Move nurse documentation
Move-Item -Path "nurse\*.md" -Destination "nurse\docs\" -Force -ErrorAction SilentlyContinue

Write-Host "Folder structure reorganized successfully!"
Write-Host "Next: Update all file paths in PHP files"

