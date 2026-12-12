$ErrorActionPreference='Stop'
$ProgressPreference='SilentlyContinue'

function Assert-Vynx([bool]$Condition,[string]$Reason) { if(-not $Condition){throw [InvalidOperationException]::new($Reason)} }
function Get-VynxHash([string]$Path) { (Get-FileHash -LiteralPath $Path -Algorithm SHA256).Hash.ToLowerInvariant() }
function Get-VynxBytesHash([byte[]]$Bytes) {
    $h=[Security.Cryptography.SHA256]::Create()
    try {([BitConverter]::ToString($h.ComputeHash($Bytes))).Replace('-','').ToLowerInvariant()} finally {$h.Dispose()}
}
function Get-VynxAclIdentity([string]$Sddl) {
    $raw=[Security.AccessControl.RawSecurityDescriptor]::new($Sddl)
    # ReplaceFile may add AI without changing owner, group, ACEs or protection.
    $flags=[int]$raw.ControlFlags -band (-bnot [int][Security.AccessControl.ControlFlags]::DiscretionaryAclAutoInherited)
    $raw.SetFlags([Security.AccessControl.ControlFlags]$flags)
    $raw.GetSddlForm([Security.AccessControl.AccessControlSections]::All)
}
function ConvertTo-VynxBytes($Value) { ,([Text.UTF8Encoding]::new($false).GetBytes((ConvertTo-Json -InputObject $Value -Depth 32 -Compress))) }
function Assert-VynxKeys($Value,[string[]]$Names) {
    Assert-Vynx ($Value -is [pscustomobject]) 'Closed object required'
    $keys=@($Value.PSObject.Properties.Name|Sort-Object -CaseSensitive)
    Assert-Vynx ($keys.Count -eq $Names.Count -and ($keys -join '|') -ceq (($Names|Sort-Object -CaseSensitive)-join '|')) 'Closed keys required'
}
function Assert-VynxChain([string]$Path) {
    $full=[IO.Path]::GetFullPath($Path)
    Assert-Vynx ($full.StartsWith('C:\Sites\',[StringComparison]::Ordinal)) 'Fixed Sites containment'
    $walk=$full
    while($walk){
        if(Test-Path -LiteralPath $walk){Assert-Vynx (-not ((Get-Item -LiteralPath $walk -Force).Attributes -band [IO.FileAttributes]::ReparsePoint)) 'Reparse ancestor'}
        $next=Split-Path $walk -Parent;if($next -eq $walk){break};$walk=$next
    }
}
function Assert-VynxPrivate([string]$Path) {
    Assert-VynxChain $Path
    $anchor='C:\Sites\VynxCloud-secrets';$full=[IO.Path]::GetFullPath($Path)
    Assert-Vynx ($full -ceq $anchor -or $full.StartsWith($anchor+'\',[StringComparison]::Ordinal)) 'Private containment'
    $allowed=@('S-1-5-18','S-1-5-32-544',[Security.Principal.WindowsIdentity]::GetCurrent().User.Value)
    while($full -ceq $anchor -or $full.StartsWith($anchor+'\',[StringComparison]::Ordinal)){
        $acl=Get-Acl -LiteralPath $full
        Assert-Vynx ($acl.GetOwner([Security.Principal.SecurityIdentifier]).Value -in $allowed) 'Private owner'
        foreach($ace in $acl.GetAccessRules($true,$true,[Security.Principal.SecurityIdentifier])){
            if($ace.AccessControlType -eq 'Allow'){Assert-Vynx ($ace.IdentityReference.Value -in $allowed) 'Private DACL'}
        }
        $full=Split-Path $full -Parent
    }
}
function Read-VynxJson([string]$Path,[int]$Max=65536) {
    Assert-VynxPrivate $Path
    Assert-Vynx ((Get-Item -LiteralPath $Path).Length -le $Max) 'JSON bound'
    Get-Content -LiteralPath $Path -Raw -Encoding UTF8|ConvertFrom-Json
}
function New-VynxPrivateDirectory([string]$Path) {
    Assert-VynxChain $Path;Assert-VynxPrivate (Split-Path $Path -Parent)
    Assert-Vynx (-not (Test-Path -LiteralPath $Path)) 'New directory exists'
    [void][IO.Directory]::CreateDirectory($Path);Assert-VynxPrivate $Path
}
function Write-VynxNew([string]$Path,[byte[]]$Bytes) {
    Assert-VynxChain $Path;Assert-VynxPrivate (Split-Path $Path -Parent)
    Assert-Vynx (-not (Test-Path -LiteralPath $Path)) 'New file exists'
    $f=[IO.File]::Open($Path,[IO.FileMode]::CreateNew,[IO.FileAccess]::Write,[IO.FileShare]::None)
    try {Assert-VynxPrivate $Path;$f.Write($Bytes,0,$Bytes.Length);$f.Flush($true)}finally{$f.Dispose()}
    Assert-Vynx ((Get-VynxHash $Path) -ceq (Get-VynxBytesHash $Bytes)) 'New file readback'
}
function Write-VynxAtomic([string]$Path,[byte[]]$Bytes,[string]$Expected,[string]$BackupPath) {
    Assert-VynxChain $Path;Assert-VynxPrivate $BackupPath
    Assert-Vynx ((Get-VynxHash $Path) -ceq $Expected) 'Compare before replacement'
    $acl=Get-Acl -LiteralPath $Path;$sddl=$acl.Sddl;$aclIdentity=Get-VynxAclIdentity $sddl
    Assert-Vynx ((Get-VynxHash $BackupPath) -ceq $Expected) 'Protected original backup required'
    $temp=$Path+'.'+[guid]::NewGuid().ToString('N')+'.new'
    Assert-Vynx (-not (Test-Path -LiteralPath $temp)) 'Atomic temp exists'
    $f=[IO.File]::Open($temp,[IO.FileMode]::CreateNew,[IO.FileAccess]::Write,[IO.FileShare]::None)
    try {$f.Write($Bytes,0,$Bytes.Length);$f.Flush($true)}finally{$f.Dispose()}
    if((Get-VynxAclIdentity (Get-Acl -LiteralPath $temp).Sddl) -cne $aclIdentity){Set-Acl -LiteralPath $temp -AclObject $acl}
    Assert-Vynx ((Get-VynxAclIdentity (Get-Acl -LiteralPath $temp).Sddl) -ceq $aclIdentity) 'Staged ACL preservation'
    Assert-Vynx ((Get-VynxHash $temp) -ceq (Get-VynxBytesHash $Bytes) -and (Get-VynxHash $Path) -ceq $Expected) 'Atomic compare guard'
    # The verified private backup already exists. A ReplaceFile backup of a
    # public app file would retain its public DACL inside private storage.
    [IO.File]::Replace($temp,$Path,[NullString]::Value)
    Assert-VynxPrivate $BackupPath
    Assert-Vynx ((Get-VynxHash $BackupPath) -ceq $Expected -and (Get-VynxHash $Path) -ceq (Get-VynxBytesHash $Bytes)) 'Atomic content readback'
    Assert-Vynx ((Get-VynxAclIdentity (Get-Acl -LiteralPath $Path).Sddl) -ceq $aclIdentity) 'Target ACL/owner changed'
}
function Backup-VynxFile([string]$Source,[string]$Backup,[string]$Expected) {
    Assert-VynxChain $Source;Assert-VynxPrivate (Split-Path $Backup -Parent)
    Assert-Vynx ((Get-VynxHash $Source) -ceq $Expected) 'Backup source drift'
    Write-VynxNew $Backup ([IO.File]::ReadAllBytes($Source))
    Assert-Vynx ((Get-VynxHash $Source) -ceq $Expected -and (Get-VynxHash $Backup) -ceq $Expected) 'Backup comparison'
}
function Read-VynxTask([string]$Name) {
    Assert-Vynx ($Name -cin @('VynxTicketIncidentAutoSupport','VynxAdminReferenceRefresh')) 'Closed task name'
    $service=$null;$folder=$null;$task=$null
    try {
        $service=New-Object -ComObject Schedule.Service;$service.Connect();$folder=$service.GetFolder('\');$task=$folder.GetTask($Name)
        [pscustomobject]@{name=$Name;xml=[string]$task.Xml;sddl=[string]$task.GetSecurityDescriptor(7);state=[int]$task.State;enabled=[bool]$task.Enabled;lastResult=[int]$task.LastTaskResult;lastRunUtc=$task.LastRunTime.ToUniversalTime().ToString('o');nextRunUtc=$task.NextRunTime.ToUniversalTime().ToString('o')}
    }finally{foreach($obj in @($task,$folder,$service)){if($null -ne $obj){[void][Runtime.InteropServices.Marshal]::FinalReleaseComObject($obj)}}}
}
function Get-VynxTaskFingerprint($Read) {
    Assert-Vynx (-not [string]::IsNullOrWhiteSpace($Read.sddl) -and $Read.xml -notmatch '<!DOCTYPE|<!ENTITY') 'Task XML/SDDL required'
    $xml=[xml]$Read.xml;$ns=[Xml.XmlNamespaceManager]::new($xml.NameTable);$ns.AddNamespace('t','http://schemas.microsoft.com/windows/2004/02/mit/task')
    Assert-Vynx ($xml.DocumentElement.LocalName -ceq 'Task' -and $xml.DocumentElement.NamespaceURI -ceq 'http://schemas.microsoft.com/windows/2004/02/mit/task') 'Official task root'
    $settings=$xml.SelectNodes('/t:Task/t:Settings',$ns);$actions=$xml.SelectNodes('/t:Task/t:Actions',$ns)
    Assert-Vynx ($settings.Count -eq 1 -and $actions.Count -eq 1 -and $actions[0].ChildNodes.Count -eq 1 -and $actions[0].FirstChild.LocalName -ceq 'Exec') 'One direct task action'
    $enabled=$xml.SelectNodes('/t:Task/t:Settings/t:Enabled',$ns);Assert-Vynx ($enabled.Count -le 1) 'Task enabled duplication'
    if($enabled.Count -eq 1){[void]$settings[0].RemoveChild($enabled[0])}
    foreach($tag in @('Arguments','WorkingDirectory')){
        $n=$xml.SelectNodes('/t:Task/t:Actions/t:Exec/t:'+$tag,$ns);Assert-Vynx ($n.Count -eq 1) 'Direct action field';$n[0].InnerText='__UPGRADE__'
    }
    Get-VynxBytesHash ([Text.Encoding]::UTF8.GetBytes($xml.OuterXml+"`n"+$Read.sddl))
}
function Get-VynxTaskAction($Read) {
    $xml=[xml]$Read.xml;$ns=[Xml.XmlNamespaceManager]::new($xml.NameTable);$ns.AddNamespace('t','http://schemas.microsoft.com/windows/2004/02/mit/task')
    $node=$xml.SelectSingleNode('/t:Task/t:Actions/t:Exec',$ns);Assert-Vynx ($null -ne $node) 'Task Exec required'
    [pscustomobject]@{execute=[string]$node.Command;arguments=[string]$node.Arguments;workingDirectory=[string]$node.WorkingDirectory}
}
function Get-VynxCore {
    @(Get-CimInstance Win32_Process|Where-Object {$_.Name -in @('caddy.exe','mysqld.exe','mariadbd.exe') -or ($_.Name -eq 'php.exe' -and $_.CommandLine -match ' -S ')}|ForEach-Object {[pscustomobject]@{pid=$_.ProcessId;name=$_.Name;created=$_.CreationDate.ToUniversalTime().ToString('o')}}|Sort-Object pid)
}
function Format-VynxCore($Rows) {
    $lines=@();foreach($r in $Rows){
        Assert-Vynx (($r.pid -is [int] -or $r.pid -is [long] -or $r.pid -is [uint32]) -and [long]$r.pid -gt 0 -and [long]$r.pid -le 4294967295) 'Core PID shape'
        Assert-Vynx ($r.name -cin @('caddy.exe','mysqld.exe','mariadbd.exe','php.exe') -and $r.created -is [string]) 'Core metadata shape'
        $lines+=([string]$r.pid+'|'+$r.name+'|'+$r.created)
    }
    Assert-Vynx ($lines.Count -gt 0 -and @($lines|Select-Object -Unique).Count -eq $lines.Count) 'Core identity set'
    ($lines|Sort-Object -CaseSensitive)-join "`n"
}
function Assert-VynxCore($Expected) {Assert-Vynx ((Format-VynxCore (Get-VynxCore)) -ceq (Format-VynxCore $Expected)) 'Persistent core drift'}
function Get-VynxWorkerProcesses {
    @(Get-CimInstance Win32_Process -Filter "Name='php.exe'"|Where-Object {$_.CommandLine -match '(?i)ticket-deep-[a-f0-9]{12}[\\/]worker\.php' -and $_.CommandLine -match ' --once '})
}
function Acquire-VynxWorkerLock([string]$Directory) {
    $path=Join-Path $Directory 'worker.lock';Assert-VynxPrivate $path
    $f=[IO.File]::Open($path,[IO.FileMode]::Open,[IO.FileAccess]::ReadWrite,[IO.FileShare]::ReadWrite)
    try {$f.Lock(0,1);$f} catch {$f.Dispose();throw}
}
function Release-VynxWorkerLock($Lock) {if($null -ne $Lock){try{$Lock.Unlock(0,1)}finally{$Lock.Dispose()}}}
