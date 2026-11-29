@echo off
title Kahani - Auto Post Scheduler
rem Jis folder me ye .bat hai wahi project folder (shortcut / Task Scheduler se bhi chale)
cd /d "%~dp0"
echo ==========================================
echo   Auto-Post scheduler chal raha hai.
echo   Ye tabhi post karega jab:
echo     - Instagram page par Auto Post ON ho
echo     - abhi kisi time-window ke andar ho
echo   Isko chalu rakho (band mat karo).
echo ==========================================
php artisan schedule:work
pause
