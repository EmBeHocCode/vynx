param([switch]$Stop, [switch]$Payments, [switch]$GoLive, [switch]$Stability, [string]$RunDirectory, [string]$Php = 'C:/xampp/php/php.exe')
$ErrorActionPreference = 'Stop'
$source = Split-Path -Parent $PSScriptRoot
$temp = [IO.Path]::GetFullPath([IO.Path]::GetTempPath()).TrimEnd('\','/')
if ($Stop) {
    $run = (Resolve-Path -LiteralPath $RunDirectory).Path
    if ((Split-Path -Parent $run) -ne $temp -or (Split-Path -Leaf $run) -notmatch '^vynx-commerce-preview-[a-f0-9]{16}$') { throw 'Not a Commerce preview run folder' }
    $line = Get-Content -LiteralPath (Join-Path $run 'stdout.log') | Where-Object { $_ -like 'PREVIEW_ROOT=*' } | Select-Object -Last 1
    if (!$line) { throw 'Preview root not recorded' }
    $root = (Resolve-Path -LiteralPath $line.Substring(13)).Path
    if ((Split-Path -Parent $root) -ne $temp -or (Split-Path -Leaf $root) -notmatch '^vynx-http-[a-f0-9]{16}$') { throw 'Unsafe fixture root' }
    New-Item -ItemType File -Path (Join-Path $root 'stop-preview.flag') -Force | Out-Null
    Write-Output 'Stop requested. The test runner will close its server and remove only its own temporary database.'
    exit
}
if (!(Test-Path -LiteralPath $Php -PathType Leaf)) { throw 'PHP executable not found; pass -Php explicitly' }
$run = Join-Path $temp ('vynx-commerce-preview-' + [guid]::NewGuid().ToString('N').Substring(0,16))
New-Item -ItemType Directory -Path $run | Out-Null
$out = Join-Path $run 'stdout.log'
$err = Join-Path $run 'stderr.log'
$suite = if($GoLive -or $Stability){'--golive-only'}elseif($Payments){'--payments-only'}else{'--commerce-only'}
$suiteArgs = @('tests/checkout-http.php','--demo',$suite,'--commerce-preview')
if($Stability){$suiteArgs += '--payment-stability'}
$process = Start-Process -FilePath $Php -ArgumentList $suiteArgs -WorkingDirectory $source -WindowStyle Hidden -RedirectStandardOutput $out -RedirectStandardError $err -PassThru
for ($i=0; $i -lt 600; $i++) {
    Start-Sleep -Milliseconds 500
    $line = Get-Content -LiteralPath $out -ErrorAction SilentlyContinue | Where-Object { $_ -like 'PREVIEW_URL=*' } | Select-Object -Last 1
    if ($line) { Write-Output $line; Write-Output "RUN_DIRECTORY=$run"; Write-Output "RUNNER_PID=$($process.Id)"; exit }
    if ($process.HasExited) { throw "Preview exited; inspect $out and $err" }
}
throw "Preview still starting; inspect $out. No process was killed."
