$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$template = Get-Content -LiteralPath (Join-Path $root 'scripts/azure/windows-lab.template.json') -Raw -Encoding UTF8 | ConvertFrom-Json
$checks = 0
function Assert-Lab([bool]$Passed,[string]$Message) {
    if (!$Passed) { throw $Message }
    $script:checks++
    Write-Output ('PASS: ' + $Message)
}
$vm = $template.resources | Where-Object type -eq 'Microsoft.Compute/virtualMachines'
$nsg = $template.resources | Where-Object type -eq 'Microsoft.Network/networkSecurityGroups'
$shutdown = $template.resources | Where-Object type -eq 'Microsoft.DevTestLab/schedules'
Assert-Lab ($template.resources.Count -eq 6) 'Chi khai bao VM, mang rieng va lich tat; khong them dich vu tinh phi khac'
Assert-Lab ($template.variables.vmSize -eq 'Standard_B2als_v2') 'SKU lab 2 vCPU va 4 GiB da chot trong mau'
Assert-Lab ($vm.properties.priority -eq 'Regular') 'Khong dung Spot de tranh bi thu hoi luc bao cao'
Assert-Lab ($vm.properties.storageProfile.osDisk.diskSizeGB -eq 128 -and $vm.properties.storageProfile.osDisk.managedDisk.storageAccountType -eq 'StandardSSD_LRS') 'Disk Standard SSD 128 GiB, khong Premium'
Assert-Lab ($template.parameters.adminPassword.type -eq 'secureString' -and !$template.parameters.adminPassword.PSObject.Properties['defaultValue']) 'Mat khau la secureString, khong co gia tri mac dinh'
Assert-Lab (($template.outputs | ConvertTo-Json -Depth 10) -notmatch 'password') 'Output khong xuat mat khau'
$allows = @($nsg.properties.securityRules | Where-Object { $_.properties.access -eq 'Allow' -and $_.properties.direction -eq 'Inbound' })
Assert-Lab ($allows.Count -eq 1 -and $allows[0].properties.destinationPortRange -eq '3389' -and $allows[0].properties.sourceAddressPrefix -eq "[concat(parameters('adminIpv4'), '/32')]") 'RDP chi tu mot IP duoc phep'
Assert-Lab (@($nsg.properties.securityRules | Where-Object name -eq 'DenyOtherInbound').Count -eq 1) 'Chan cac inbound khac'
Assert-Lab (@($nsg.properties.securityRules | Where-Object name -eq 'DenyLabToProductionWeb').Count -eq 1) 'Co guard chan ket noi toi IP web production'
Assert-Lab ($shutdown.properties.dailyRecurrence.time -eq '2200' -and $shutdown.properties.timeZoneId -eq 'SE Asia Standard Time') 'Lich tat 22h gio Viet Nam trong mau, chua cai that'
Assert-Lab ($shutdown.properties.targetResourceId -eq "[resourceId('Microsoft.Compute/virtualMachines', parameters('vmName'))]") 'Lich chi tro toi VM lab trong deployment'
$preview = & (Join-Path $root 'scripts/preview-windows-lab.ps1')
Assert-Lab ($preview.PreviewOnly -and !$preview.AzureResourcesCreated -and $preview.EstimatedMonthlyUsd -eq 15.21) 'Preview khong tao tai nguyen, du toan 8h/tuan 15.21 USD/thang'
foreach ($invalid in @('*','0.0.0.0/0','198.51.100.0/24','999.1.2.3','0.0.0.0')) {
    $rejected = $false
    try { & (Join-Path $root 'scripts/preview-windows-lab.ps1') -AdminIpv4 $invalid | Out-Null }
    catch { $rejected = $true }
    Assert-Lab $rejected ('Tu choi IPv4 khong hop le: ' + $invalid)
}
$tokens = $null
$errors = $null
[System.Management.Automation.Language.Parser]::ParseFile((Join-Path $root 'scripts/preview-windows-lab.ps1'),[ref]$tokens,[ref]$errors) | Out-Null
Assert-Lab ($errors.Count -eq 0) 'Cu phap PowerShell preview dat'
Write-Output ($checks.ToString() + '/' + $checks.ToString() + ' checks passed; offline only')
