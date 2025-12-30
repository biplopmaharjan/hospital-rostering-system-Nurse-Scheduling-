@echo off
REM Hospital Staff Rostering System - Folder Reorganization Script
REM Run this from the php/ directory

echo ========================================
echo Reorganizing Folder Structure
echo ========================================
echo.

REM Create directories
echo Creating directories...
if not exist "sql" mkdir sql
if not exist "docs" mkdir docs
if not exist "utils" mkdir utils
if not exist "admin\docs" mkdir admin\docs
if not exist "nurse\docs" mkdir nurse\docs
echo Done.
echo.

REM Move SQL files
echo Moving SQL files to sql/...
move /Y database*.sql sql\ 2>nul
move /Y fix_*.sql sql\ 2>nul
echo Done.
echo.

REM Move documentation (except README.md)
echo Moving documentation to docs/...
move /Y INSTALLATION.md docs\ 2>nul
move /Y TROUBLESHOOTING.md docs\ 2>nul
move /Y TESTING_GUIDE.md docs\ 2>nul
move /Y QUICK_START.md docs\ 2>nul
move /Y QUICK_TEST.md docs\ 2>nul
move /Y HOME_PAGE_GUIDE.md docs\ 2>nul
move /Y FIX_LOGIN.md docs\ 2>nul
move /Y FIX_REGISTRATION_ERROR.md docs\ 2>nul
move /Y ADMIN_CREDENTIALS.md docs\ 2>nul
move /Y INSTALL_REQUESTS_TABLES.md docs\ 2>nul
move /Y FOLDER_STRUCTURE.md docs\ 2>nul
move /Y REORGANIZATION_GUIDE.md docs\ 2>nul
echo Done.
echo.

REM Move utility files
echo Moving utility files to utils/...
move /Y create_admin.php utils\ 2>nul
move /Y debug_*.php utils\ 2>nul
move /Y test*.php utils\ 2>nul
move /Y install_*.php utils\ 2>nul
echo Done.
echo.

REM Move admin documentation
echo Moving admin documentation...
move /Y admin\*.md admin\docs\ 2>nul
echo Done.
echo.

REM Move nurse documentation
echo Moving nurse documentation...
move /Y nurse\*.md nurse\docs\ 2>nul
echo Done.
echo.

echo ========================================
echo Reorganization Complete!
echo ========================================
echo.
echo Next steps:
echo 1. Review the moved files
echo 2. Update any hardcoded paths in PHP files
echo 3. Test the application
echo.
pause

