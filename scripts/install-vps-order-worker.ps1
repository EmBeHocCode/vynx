[CmdletBinding(SupportsShouldProcess)]
# VYNX-FEATURE: VPS_FULFILLMENT | Bộ cài lịch worker có ShouldProcess/-WhatIf; sao chép script không có nghĩa task đã được đăng ký/chạy.
param(
    [Parameter(Mandatory)][string]$PhpPath,
    [string]$ProjectRoot = (Split-Path -Parent $PSScriptRoot)
)
$ErrorActionPreference = 'Stop'
$resolvedRoot = (Resolve-Path -LiteralPath $ProjectRoot).Path
$resolvedPhp = (Resolve-Path -LiteralPath $PhpPath).Path
$entry = Join-Path $resolvedRoot 'backend\jobs\cron\vps\orders.php'
if (!(Test-Path -LiteralPath $entry -PathType Leaf)) { throw 'Khong tim thay worker VPS.' }
$taskName = 'VynxVpsOrderWorker'
$existing = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
if ($existing) {
# VYNX-FEATURE: VPS_FULFILLMENT | Task trùng tên nhưng khác executable/argument bị từ chối thay vì ghi đè một worker khác.
    if ($existing.Actions.Count -ne 1 -or $existing.Actions[0].Execute -ne $resolvedPhp -or
        $existing.Actions[0].Arguments -ne ('-f "' + $entry + '"')) {
        throw 'Task cung ten dang chay lenh khac; khong ghi de.'
    }
}
if ($PSCmdlet.ShouldProcess($taskName, 'Dang ky worker VPS moi phut, khong restart web/database')) {
    $action = New-ScheduledTaskAction -Execute $resolvedPhp -Argument ('-f "' + $entry + '"') -WorkingDirectory $resolvedRoot
    $trigger = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 1)
    $startup = New-ScheduledTaskTrigger -AtStartup
    $settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 3) -StartWhenAvailable
    $principal = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount
    Register-ScheduledTask -TaskName $taskName -Action $action -Trigger @($trigger,$startup) -Settings $settings -Principal $principal -Force | Out-Null
    Get-ScheduledTask -TaskName $taskName | Select-Object TaskName,State
}
