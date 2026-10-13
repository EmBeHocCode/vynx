$ErrorActionPreference = 'Stop'
[Console]::OutputEncoding = New-Object System.Text.UTF8Encoding($false)
$os = Get-CimInstance -ClassName Win32_OperatingSystem -OperationTimeoutSec 2
$processors = @(Get-CimInstance -ClassName Win32_Processor -OperationTimeoutSec 2)
$cpu = $null
try {
    $counter = Get-CimInstance -ClassName Win32_PerfFormattedData_PerfOS_Processor -Filter "Name='_Total'" -OperationTimeoutSec 2
    if ($null -ne $counter) { $cpu = [double]$counter.PercentProcessorTime }
} catch { }
$cores = ($processors | Measure-Object -Property NumberOfCores -Sum).Sum
$threads = ($processors | Measure-Object -Property NumberOfLogicalProcessors -Sum).Sum
@{
    os = 'Windows'
    cpu_percent = $cpu
    cpu_cores = $cores
    cpu_threads = $threads
    memory_total_bytes = [double]$os.TotalVisibleMemorySize * 1024
    memory_available_bytes = [double]$os.FreePhysicalMemory * 1024
    processes = [int]$os.NumberOfProcesses
    uptime_seconds = [math]::Max(0, ((Get-Date) - $os.LastBootUpTime).TotalSeconds)
} | ConvertTo-Json -Compress
