@echo off
echo Removing unnecessary files...

REM Remove test files
del test_*.html
del debug_*.html
del test_*.php

REM Remove duplicate/old files
del order.html
del order_backup.html
del script_new.js
del Registration.html

REM Remove fix files
del fix_*.*

echo Cleanup complete!
pause
