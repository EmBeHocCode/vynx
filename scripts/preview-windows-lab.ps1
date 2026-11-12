[CmdletBinding()]
param(
    [string]$AdminIpv4 = '198.51.100.10',
    [string]$ProtectedWebIpv4 = '203.0.113.10',
    [ValidateRange(0,168)][double]$HoursPerWeek = 8
)
$ErrorActionPreference = 'Stop'
foreach ($value in @($AdminIpv4,$ProtectedWebIpv4)) {
    $parsed = $null
    if ($value -notmatch '^\d{1,3}(\.\d{1,3}){3}$' -or
        ![System.Net.IPAddress]::TryParse($value,[ref]$parsed) -or
        $parsed.AddressFamily -ne [System.Net.Sockets.AddressFamily]::InterNetwork -or
        $value -in @('0.0.0.0','255.255.255.255')) {
        throw 'Can IPv4 cua mot may cu the; khong nhan wildcard hoac CIDR.'
    }
}
$templatePath = Join-Path $PSScriptRoot 'azure/windows-lab.template.json'
$template = Get-Content -LiteralPath $templatePath -Raw -Encoding UTF8 | ConvertFrom-Json
$vm = $template.resources | Where-Object type -eq 'Microsoft.Compute/virtualMachines'
if ($template.variables.vmSize -ne 'Standard_B2als_v2' -or
    $vm.properties.storageProfile.osDisk.managedDisk.storageAccountType -ne 'StandardSSD_LRS') {
    throw 'Mau lab da doi; can tra lai gia truoc khi du toan.'
}
# Chỉ dùng bản ghi giá bán lẻ tham khảo. Script không gọi Azure hoặc tạo tài nguyên.
$monthlyHours = $HoursPerWeek * 730 / (7 * 24)
[pscustomobject][ordered]@{
    PreviewOnly = $true
    AzureResourcesCreated = $false
    PriceSnapshotDate = '2026-10-13'
    Location = $template.parameters.location.defaultValue
    VmName = $template.parameters.vmName.defaultValue
    VmSize = $template.variables.vmSize
    Cpu = 2
    RamGiB = 4
    DiskGiB = $vm.properties.storageProfile.osDisk.diskSizeGB
    RdpAllowedHost = $AdminIpv4 + '/32'
    DeniedProductionHost = $ProtectedWebIpv4 + '/32'
    HoursPerWeek = $HoursPerWeek
    EstimatedMonthlyUsd = [math]::Round(9.60 + 0.005 * 730 + 0.0564 * $monthlyHours,2)
    EstimateExcludes = 'Tax, disk IO, data transfer, RDS licenses, extra services'
    PlannedShutdown = '22:00 Asia/Ho_Chi_Minh; not installed'
    LabReviewDate = '2027-01-24; not an automatic deletion'
    DeploymentStatus = 'Not deployed or validated by Azure; cost approval required'
}
