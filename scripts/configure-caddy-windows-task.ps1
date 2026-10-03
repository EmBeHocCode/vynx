$caddyExe = 'C:\Tools\caddy\caddy.exe'
$caddyfile = 'C:\Caddy\Caddyfile'

Stop-Process -Name caddy -Force -ErrorAction SilentlyContinue

& $caddyExe fmt --overwrite $caddyfile
& $caddyExe validate --config $caddyfile --adapter caddyfile
if ($LASTEXITCODE -ne 0) {
    throw 'Caddyfile validation failed.'
}

$action = New-ScheduledTaskAction `
    -Execute $caddyExe `
    -Argument "run --config $caddyfile --adapter caddyfile" `
    -WorkingDirectory 'C:\Caddy'
$trigger = New-ScheduledTaskTrigger -AtStartup
$principal = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -RunLevel Highest
$settings = New-ScheduledTaskSettingsSet `
    -ExecutionTimeLimit ([TimeSpan]::Zero) `
    -AllowStartIfOnBatteries `
    -DontStopIfGoingOnBatteries

Register-ScheduledTask `
    -TaskName 'VynxCloudCaddy' `
    -Action $action `
    -Trigger $trigger `
    -Principal $principal `
    -Settings $settings `
    -Force | Out-Null

Start-ScheduledTask -TaskName 'VynxCloudCaddy'
