. (Join-Path $PSScriptRoot 'common.ps1')
if(-not ('VynxExactFileSwapV3' -as [type])){
    Add-Type -TypeDefinition @'
using System;
using System.Runtime.InteropServices;
public static class VynxExactFileSwapV3 {
    [DllImport("advapi32.dll", CharSet=CharSet.Unicode, SetLastError=true)]
    [return: MarshalAs(UnmanagedType.Bool)]
    public static extern bool SetFileSecurityW(string name, uint information, byte[] descriptor);
    [DllImport("kernel32.dll", CharSet=CharSet.Unicode, SetLastError=true)]
    [return: MarshalAs(UnmanagedType.Bool)]
    public static extern bool MoveFileExW(string source, string destination, uint flags);
}
'@
}

function Write-VynxAtomic([string]$Path,[byte[]]$Bytes,[string]$Expected,[string]$BackupPath) {
    Assert-VynxChain $Path;Assert-VynxPrivate $BackupPath
    Assert-Vynx ((Get-VynxHash $Path) -ceq $Expected -and (Get-VynxHash $BackupPath) -ceq $Expected) 'Exact target and protected backup'
    $pathRoot=[IO.Path]::GetPathRoot([IO.Path]::GetFullPath($Path));$backupRoot=[IO.Path]::GetPathRoot([IO.Path]::GetFullPath($BackupPath))
    Assert-Vynx ($pathRoot -ceq $backupRoot -and ([IO.DriveInfo]::new($pathRoot)).DriveFormat -ceq 'NTFS') 'Same local NTFS volume required'
    Assert-Vynx (-not ((Get-Item -LiteralPath $Path).Attributes -band ([IO.FileAttributes]::Encrypted -bor [IO.FileAttributes]::Compressed))) 'No special storage attribute'
    $streams=@(Get-Item -LiteralPath $Path -Stream *)
    Assert-Vynx ($streams.Count -eq 1 -and $streams[0].Stream -ceq ':$DATA') 'Only ordinary application data stream'
    $acl=Get-Acl -LiteralPath $Path;$identity=Get-VynxAclIdentity $acl.Sddl
    $temp=$BackupPath+'.'+[guid]::NewGuid().ToString('N')+'.new'
    Write-VynxNew $temp $Bytes
    $tempAcl=Get-Acl -LiteralPath $temp
    Assert-Vynx ($tempAcl.GetOwner([Security.Principal.SecurityIdentifier]).Value -ceq $acl.GetOwner([Security.Principal.SecurityIdentifier]).Value) 'Staged owner matches without ownership changes'
    if($tempAcl.GetGroup([Security.Principal.SecurityIdentifier]).Value -cne $acl.GetGroup([Security.Principal.SecurityIdentifier]).Value){
        $groupCopied=[VynxExactFileSwapV3]::SetFileSecurityW($temp,2,$acl.GetSecurityDescriptorBinaryForm())
        Assert-Vynx $groupCopied 'Copy exact original group to staged file using existing process rights'
    }
    $tempAcl=Get-Acl -LiteralPath $temp
    Assert-Vynx ($tempAcl.GetOwner([Security.Principal.SecurityIdentifier]).Value -ceq $acl.GetOwner([Security.Principal.SecurityIdentifier]).Value -and $tempAcl.GetGroup([Security.Principal.SecurityIdentifier]).Value -ceq $acl.GetGroup([Security.Principal.SecurityIdentifier]).Value) 'Exact staged owner and group readback'
    # This compatibility path preserves an already-existing stale inherited DACL.
    # The legacy API does not recalculate inherited ACEs; only the private staged
    # file receives the exact captured DACL. Live files are never Set-Acl targets.
    $ok=[VynxExactFileSwapV3]::SetFileSecurityW($temp,4,$acl.GetSecurityDescriptorBinaryForm())
    Assert-Vynx $ok 'Exact staged DACL write'
    Assert-Vynx ((Get-VynxAclIdentity (Get-Acl -LiteralPath $temp).Sddl) -ceq $identity -and (Get-VynxHash $temp) -ceq (Get-VynxBytesHash $Bytes)) 'Exact staged content and security'
    Assert-Vynx ((Get-VynxHash $Path) -ceq $Expected -and (Get-VynxHash $BackupPath) -ceq $Expected -and (Get-VynxAclIdentity (Get-Acl -LiteralPath $Path).Sddl) -ceq $identity) 'Fresh target content and security comparison'
    # Same-volume rename only: REPLACE_EXISTING | WRITE_THROUGH. Never permit
    # cross-volume copy, delayed reboot, or ACL-error suppression.
    $moved=[VynxExactFileSwapV3]::MoveFileExW($temp,$Path,9)
    Assert-Vynx $moved 'Exact same-volume replacement'
    Assert-VynxPrivate $BackupPath
    Assert-Vynx ((Get-VynxHash $BackupPath) -ceq $Expected -and (Get-VynxHash $Path) -ceq (Get-VynxBytesHash $Bytes)) 'Atomic content and private original readback'
    Assert-Vynx ((Get-VynxAclIdentity (Get-Acl -LiteralPath $Path).Sddl) -ceq $identity) 'Exact destination security identity'
}
