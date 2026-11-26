@echo off
setlocal
set ROOT=%~dp0..
for /r "%ROOT%" %%F in (*.php) do (
  php -l "%%F" || exit /b 1
)
echo All PHP files passed syntax checks.
