# VYNX-FEATURE: WINDOWS_DEPLOYMENT | Cài task Caddy có dừng process/ghi cấu hình; không chạy chỉ để kiểm chú thích, cần duyệt vận hành riêng.
$caddyExe = 'C:\Tools\caddy\caddy.exe'
$caddyfile = 'C:\Caddy\Caddyfile'

Stop-Process -Name caddy -Force -ErrorAction SilentlyContinue

& $caddyExe fmt --overwrite $caddyfile
& $caddyExe validate --config $caddyfile --adapter caddyfile
if ($LASTEXITCODE -ne 0) {
    throw 'Caddyfile validation failed.'
}

# VYNX-FEATURE: WINDOWS_DEPLOYMENT | Task SYSTEM chạy lúc khởi động, không chứa xử lý thanh toán hoặc truy vấn DB.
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
