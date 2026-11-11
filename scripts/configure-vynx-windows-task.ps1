# VYNX-FEATURE: WINDOWS_DEPLOYMENT | Script dừng mọi process php trước tạo launcher/task; không dùng như restart chọn lọc hoặc kiểm chú thích.
Stop-Process -Name php -Force -ErrorAction SilentlyContinue

$root = 'C:\Sites\VynxCloud'
$runFile = Join-Path $root 'run-vynx.cmd'
$lines = @(
# VYNX-FEATURE: WINDOWS_DEPLOYMENT | Launcher nạp môi trường bí mật ngoài webroot rồi chạy PHP loopback; không đưa file secrets vào Git.
    '@echo off',
    'if exist "%~dp0..\VynxCloud-secrets\sepay-env.cmd" call "%~dp0..\VynxCloud-secrets\sepay-env.cmd"',
    'cd /d C:\Sites\VynxCloud',
    'C:\Tools\php82\php.exe -S 127.0.0.1:8080 scripts\windows-php-router.php 1>> C:\Sites\VynxCloud\logs\php-task.out.log 2>> C:\Sites\VynxCloud\logs\php-task.err.log'
)

Set-Content -Path $runFile -Value $lines -Encoding ASCII

$action = New-ScheduledTaskAction `
    -Execute 'cmd.exe' `
    -Argument '/c C:\Sites\VynxCloud\run-vynx.cmd' `
    -WorkingDirectory $root
$trigger = New-ScheduledTaskTrigger -AtStartup
$principal = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -RunLevel Highest
$settings = New-ScheduledTaskSettingsSet `
    -ExecutionTimeLimit ([TimeSpan]::Zero) `
    -AllowStartIfOnBatteries `
    -DontStopIfGoingOnBatteries

Register-ScheduledTask `
    -TaskName 'VynxCloudPHP' `
    -Action $action `
    -Trigger $trigger `
    -Principal $principal `
    -Settings $settings `
    -Force | Out-Null

Start-ScheduledTask -TaskName 'VynxCloudPHP'
