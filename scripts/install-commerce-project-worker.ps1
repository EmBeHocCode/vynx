[CmdletBinding(SupportsShouldProcess)]
param(
    [Parameter(Mandatory)][string]$PhpPath,
    [Parameter(Mandatory)][string]$ProjectRoot
)
$ErrorActionPreference='Stop'
$root=(Resolve-Path -LiteralPath $ProjectRoot).Path
$php=(Resolve-Path -LiteralPath $PhpPath).Path
$entry=Join-Path $root 'scripts/process-commerce.php'
if(!(Test-Path -LiteralPath $entry -PathType Leaf)){throw 'Commerce worker is missing'}
$arguments='"'+$entry+'" --root="'+$root+'" --approved-project'
$name='VynxCommerceProjectWorker'
$existing=Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue
if($existing -and ($existing.Actions.Count -ne 1 -or $existing.Actions[0].Execute -ne $php -or $existing.Actions[0].Arguments -ne $arguments)){throw 'Task name is already used by a different command'}
# Chỉ đọc trạng thái: script PHP tự từ chối mode không phải project hoặc schema chưa sẵn sàng.
& $php $entry ('--root='+$root) --approved-project --status | Out-Null
if($LASTEXITCODE -ne 0){throw 'Project worker status preflight failed'}
if($PSCmdlet.ShouldProcess($name,'Register project Commerce worker every minute without restarting web or database')){
    $action=New-ScheduledTaskAction -Execute $php -Argument $arguments -WorkingDirectory $root
    $trigger=New-ScheduledTaskTrigger -Once -At (Get-Date).AddSeconds(20) -RepetitionInterval (New-TimeSpan -Minutes 1)
    $startup=New-ScheduledTaskTrigger -AtStartup
    $settings=New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Seconds 55) -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
    $principal=New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount
    Register-ScheduledTask -TaskName $name -Action $action -Trigger @($trigger,$startup) -Settings $settings -Principal $principal -Force|Out-Null
    Get-ScheduledTask -TaskName $name|Select-Object TaskName,State
}
