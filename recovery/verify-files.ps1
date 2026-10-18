param([string]$Root = (Split-Path -Parent $PSScriptRoot))
$ErrorActionPreference = 'Stop'
$rootPath = (Resolve-Path -LiteralPath $Root).Path.TrimEnd('\', '/')
$manifest = Get-Content -Raw -LiteralPath (Join-Path $rootPath 'recovery/FILE_MANIFEST.json') | ConvertFrom-Json
$expected = @{}
$expected['recovery/FILE_MANIFEST.json'] = $true
$failures = 0
$sha256 = [Security.Cryptography.SHA256]::Create()
foreach ($entry in $manifest.entries) {
    $file = [IO.Path]::GetFullPath((Join-Path $rootPath $entry.path))
    if (-not $file.StartsWith($rootPath + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase)) { throw 'Unsafe manifest path' }
    $expected[$entry.path] = $true
    if (-not (Test-Path -LiteralPath $file -PathType Leaf)) { Write-Output "MISSING: $($entry.path)"; $failures++; continue }
    $item = Get-Item -LiteralPath $file
    $stream = [IO.File]::OpenRead($file)
    try { $hash = [BitConverter]::ToString($sha256.ComputeHash($stream)).Replace('-', '').ToLowerInvariant() }
    finally { $stream.Dispose() }
    if ($item.Length -ne $entry.bytes -or $hash -ne $entry.sha256) { Write-Output "MISMATCH: $($entry.path)"; $failures++ }
}
Get-ChildItem -LiteralPath $rootPath -Recurse -File -Force | ForEach-Object {
    $relative = $_.FullName.Substring($rootPath.Length + 1).Replace('\', '/')
    if (-not $relative.StartsWith('.git/') -and -not $expected.ContainsKey($relative)) { Write-Output "EXTRA: $relative"; $failures++ }
}
$sha256.Dispose()
if ($failures -gt 0) { Write-Output "FAIL: $failures differences"; exit 1 }
Write-Output "PASS: $($manifest.files) file hashes verified; no missing or extra source files"
