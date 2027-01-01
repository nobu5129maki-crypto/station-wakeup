# エックスサーバー public_html/station-wakeup/ のみへアップロード（他フォルダは触らない）
$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot
$KeySrc = "$env:USERPROFILE\.grok\agent-host-daemon\cursor_agent_stores\u317137523\files\xserver\ninsougaku_xserver_rsa2048"
$Remote = 'xs519923@xs519923.xsrv.jp'
$RemoteDir = '/home/xs519923/xs519923.xsrv.jp/public_html/station-wakeup'
$XserverDir = Join-Path $Root 'xserver'

if (-not (Test-Path $KeySrc)) { Write-Error 'SSH 鍵が見つかりません。' }
if (-not (Test-Path $XserverDir)) { Write-Error "xserver/ がありません。" }

$key = Join-Path $env:TEMP "stnwakeup-deploy-$([Guid]::NewGuid().ToString('N')).key"
Copy-Item $KeySrc $key -Force
icacls $key /inheritance:r | Out-Null
icacls $key /grant:r "${env:USERNAME}:(R)" | Out-Null

$sshBase = @('-i', $key, '-p', '10022', '-o', 'BatchMode=yes', '-o', 'StrictHostKeyChecking=accept-new')

function Scp-ToRemote($localPath, $remotePath) {
  & scp -i $key -P 10022 -o BatchMode=yes -o StrictHostKeyChecking=accept-new $localPath "${Remote}:${remotePath}"
  if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

try {
  & ssh @sshBase $Remote "mkdir -p $RemoteDir/icons $RemoteDir/downloads"
  if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

  foreach ($name in @('.htaccess', 'auth.php', 'gate.php', 'index.php')) {
    Scp-ToRemote (Join-Path $XserverDir $name) "$RemoteDir/$name"
  }

  foreach ($name in @('index.html', 'manifest.json', 'sw.js', 'download.html', 'icon.png', 'icon.svg')) {
    $local = Join-Path $Root $name
    if (Test-Path $local) { Scp-ToRemote $local "$RemoteDir/$name" }
  }

  Get-ChildItem (Join-Path $Root 'icons') -File | ForEach-Object {
    Scp-ToRemote $_.FullName "$RemoteDir/icons/$($_.Name)"
  }

  Get-ChildItem (Join-Path $Root 'downloads') -File | ForEach-Object {
    Scp-ToRemote $_.FullName "$RemoteDir/downloads/$($_.Name)"
  }

  & ssh @sshBase $Remote "find $RemoteDir -type d -exec chmod 755 {} \; ; find $RemoteDir -type f -exec chmod 644 {} \;"
  if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}
finally {
  if (Test-Path $key) {
    icacls $key /grant:r "${env:USERNAME}:(F)" | Out-Null
    Remove-Item -Force $key -ErrorAction SilentlyContinue
  }
}

Write-Host 'Xserver upload finished. https://xs519923.xsrv.jp/station-wakeup/'