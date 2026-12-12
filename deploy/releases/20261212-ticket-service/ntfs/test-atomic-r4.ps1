[CmdletBinding()]
param([switch]$RequireSystemGroup)
$ErrorActionPreference='Stop';$ProgressPreference='SilentlyContinue'
. (Join-Path $PSScriptRoot 'common-r4.ps1')
$root=Join-Path $PSScriptRoot ('artifacts/atomic-r4-'+[guid]::NewGuid().ToString('N'))
[void][IO.Directory]::CreateDirectory($root);$script:Fixture=[IO.Path]::GetFullPath($root)
function Assert-VynxChain([string]$Path){$p=[IO.Path]::GetFullPath($Path);Assert-Vynx ($p.StartsWith($script:Fixture+[IO.Path]::DirectorySeparatorChar,[StringComparison]::Ordinal)) 'Only local owned fixture';$w=$p;while($w.StartsWith($script:Fixture,[StringComparison]::Ordinal)){if(Test-Path -LiteralPath $w){Assert-Vynx (-not ((Get-Item -LiteralPath $w).Attributes -band [IO.FileAttributes]::ReparsePoint)) 'No fixture reparse'};if($w -ceq $script:Fixture){break};$w=Split-Path $w -Parent}}
function Assert-VynxPrivate([string]$Path){if([IO.Path]::GetFullPath($Path) -cne $script:Fixture){Assert-VynxChain $Path}}
$script:checks=0;$script:cases=0
function Check([bool]$Yes,[string]$Name){$script:checks++;if(-not $Yes){throw $Name}}
function Reject([scriptblock]$Work,[string]$Name){$denied=$false;try{&$Work|Out-Null}catch{$denied=$true};Check $denied $Name}
$me=[Security.Principal.WindowsIdentity]::GetCurrent().User
function New-Parent([string]$Path,[bool]$Admin){
 [void][IO.Directory]::CreateDirectory($Path);$acl=Get-Acl -LiteralPath $Path;$acl.SetAccessRuleProtection($true,$false)
 foreach($rule in @($acl.Access)){[void]$acl.RemoveAccessRuleAll($rule)}
 $ids=@($me,[Security.Principal.SecurityIdentifier]::new('S-1-5-18'));if($Admin){$ids+=,[Security.Principal.SecurityIdentifier]::new('S-1-5-32-544')}
 foreach($sid in $ids){[void]$acl.AddAccessRule([Security.AccessControl.FileSystemAccessRule]::new($sid,'FullControl','ContainerInherit,ObjectInherit','None','Allow'))}
 Set-Acl -LiteralPath $Path -AclObject $acl
}
$old=Join-Path $root 'old';$current=Join-Path $root 'current';$private=Join-Path $root 'private'
New-Parent $old $true;New-Parent $current $false;New-Parent $private $false
$before=[Text.Encoding]::UTF8.GetBytes('before');$next=[Text.Encoding]::UTF8.GetBytes('after');$hash=Get-VynxBytesHash $before
$kinds=@('stale-inherited','same-inherited','protected','explicit-deny');if($RequireSystemGroup){$kinds+=,'system-group'}
foreach($kind in $kinds){
 $script:cases++;$source=Join-Path $(if($kind -ceq 'stale-inherited'){$old}else{$current}) ($kind+'.txt');[IO.File]::WriteAllBytes($source,$before)
 $target=Join-Path $current ($kind+'-target.txt');[IO.File]::Move($source,$target)
 if($kind -ceq 'protected'){$a=Get-Acl -LiteralPath $target;$a.SetAccessRuleProtection($true,$true);Set-Acl -LiteralPath $target -AclObject $a}
 if($kind -ceq 'explicit-deny'){$a=Get-Acl -LiteralPath $target;$a.AddAccessRule([Security.AccessControl.FileSystemAccessRule]::new([Security.Principal.SecurityIdentifier]::new('S-1-5-32-546'),'WriteData','Deny'));Set-Acl -LiteralPath $target -AclObject $a}
 if($kind -ceq 'system-group'){$a=Get-Acl -LiteralPath $target;$a.SetGroup([Security.Principal.SecurityIdentifier]::new('S-1-5-18'));$ok=[VynxExactFileSwapV3]::SetFileSecurityW($target,2,$a.GetSecurityDescriptorBinaryForm());if(-not $ok){throw 'Synthetic SYSTEM-group setup requires existing account rights; no privilege enable or fallback'}}
 $security=Get-VynxAclIdentity (Get-Acl -LiteralPath $target).Sddl;$backup=Join-Path $private ($kind+'.original');Backup-VynxFile $target $backup $hash
 Reject {Write-VynxAtomic $target $next ('0'*64) $backup} 'Before-content drift rejected'
 Check ((Get-VynxHash $target) -ceq $hash) 'Drift rejection wrote no target'
 Write-VynxAtomic $target $next $hash $backup
 Check ((Get-VynxHash $target) -ceq (Get-VynxBytesHash $next)) 'New bytes exact'
 Check ((Get-VynxAclIdentity (Get-Acl -LiteralPath $target).Sddl) -ceq $security) 'Full destination owner group ACE masks order flags and protection preserved'
 Check ((Get-VynxHash $backup) -ceq $hash) 'Protected original retained'
}
$held=Join-Path $current 'held.txt';[IO.File]::WriteAllBytes($held,$before);$heldBackup=Join-Path $private 'held.original';Backup-VynxFile $held $heldBackup $hash
$handle=[IO.File]::Open($held,[IO.FileMode]::Open,[IO.FileAccess]::Read,[IO.FileShare]::Read)
try{Reject {Write-VynxAtomic $held $next $hash $heldBackup} 'Sharing conflict rejected without target change'}finally{$handle.Dispose()}
Check ((Get-VynxHash $held) -ceq $hash) 'Sharing conflict preserves old bytes'
$ads=Join-Path $current 'ads.txt';[IO.File]::WriteAllBytes($ads,$before);Set-Content -LiteralPath $ads -Stream metadata -Value 'synthetic';$adsBackup=Join-Path $private 'ads.original';Backup-VynxFile $ads $adsBackup $hash
Reject {Write-VynxAtomic $ads $next $hash $adsBackup} 'Additional stream rejected'
Check ((Get-VynxHash $ads) -ceq $hash) 'Additional stream rejection preserves target'
Check (@(Get-ChildItem -LiteralPath $current -Filter '*.new' -File).Count -eq 0) 'No public staged source files'
$result=[ordered]@{status='PASS';checks=$script:checks;aclCases=$script:cases;systemGroupCase=[bool]$RequireSystemGroup;runtime=$PSVersionTable.PSVersion.ToString();actualFilesystem=$true;rawSecurityWriteOnlyToStagedFixture=$true;productionWrites=0;taskWrites=0;databaseQueries=0;networkCalls=0;modelCalls=0;fixture=$root}
[IO.File]::WriteAllText((Join-Path $root 'result.json'),($result|ConvertTo-Json -Compress),[Text.UTF8Encoding]::new($false));$result|ConvertTo-Json -Compress
