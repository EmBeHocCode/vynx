@echo off
if exist "%~dp0..\VynxCloud-secrets\sepay-env.cmd" call "%~dp0..\VynxCloud-secrets\sepay-env.cmd"
cd /d C:\Sites\VynxCloud
C:\Tools\php82\php.exe -S 127.0.0.1:8080 scripts\windows-php-router.php 1>> C:\Sites\VynxCloud\logs\php-task.out.log 2>> C:\Sites\VynxCloud\logs\php-task.err.log
