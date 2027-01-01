# station-wakeup 購入者用 ID を htpasswd に追加（既存行は削除しない）
param(
  [string]$Label = "note購入者"
)

$ErrorActionPreference = "Stop"
$KeySrc = "$env:USERPROFILE\.grok\agent-host-daemon\cursor_agent_stores\u317137523\files\xserver\ninsougaku_xserver_rsa2048"
$Remote = "xs519923@xs519923.xsrv.jp"
$HtpasswdPath = "/home/xs519923/station-wakeup.htpasswd"
$OutDir = "$env:USERPROFILE\.grok\agent-host-daemon\cursor_agent_stores\u317137523\files\station-wakeup-credentials"
$CredFile = Join-Path $OutDir "latest.txt"

if (-not (Test-Path $KeySrc)) { Write-Error "SSH鍵が見つかりません" }
if (-not (Test-Path $OutDir)) { New-Item -ItemType Directory -Path $OutDir -Force | Out-Null }

function New-RandomPassword([int]$Length = 12) {
  $chars = "abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789"
  -join ((1..$Length) | ForEach-Object { $chars[(Get-Random -Maximum $chars.Length)] })
}

function New-LoginId() {
  $chars = "abcdefghjkmnpqrstuvwxyz23456789"
  $suffix = -join ((1..8) | ForEach-Object { $chars[(Get-Random -Maximum $chars.Length)] })
  return "wakeup" + $suffix
}

$loginId = New-LoginId
$plainPassword = New-RandomPassword 12
$passB64 = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($plainPassword))
$labelEsc = $Label.Replace("'", "\\'")

$remoteScript = @"
#!/bin/bash
set -e
HP='$HtpasswdPath'
ID='$loginId'
LABEL='$labelEsc'
PLAIN=`$(printf '%s' '$passB64' | base64 -d)
if grep -qF "`${ID}:" "`$HP" 2>/dev/null; then
  echo duplicate login_id >&2
  exit 2
fi
HASH=`$(printf '%s' "`$PLAIN" | /usr/bin/openssl passwd -apr1 -stdin)
unset PLAIN
printf '# %s %s %s\n%s:%s\n' "`$(date +%F)" "`$LABEL" "`$ID" "`$ID" "`$HASH" >> "`$HP"
chmod 600 "`$HP"
echo ok
"@
$remoteScript = $remoteScript -replace "`r`n", "`n"

$localSh = Join-Path $env:TEMP "stnwakeup-provision.sh"
[System.IO.File]::WriteAllText($localSh, $remoteScript, [Text.UTF8Encoding]::new($false))

$key = Join-Path $env:TEMP "stnwakeup-prov-$([Guid]::NewGuid().ToString('N')).key"
Copy-Item $KeySrc $key -Force
icacls $key /inheritance:r | Out-Null
icacls $key /grant:r "${env:USERNAME}:(R)" | Out-Null
try {
  & scp -i $key -P 10022 -o BatchMode=yes -o StrictHostKeyChecking=accept-new $localSh "${Remote}:/tmp/stnwakeup-provision.sh"
  if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
  & ssh -i $key -p 10022 -o BatchMode=yes -o StrictHostKeyChecking=accept-new $Remote "bash /tmp/stnwakeup-provision.sh && rm -f /tmp/stnwakeup-provision.sh"
  if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}
finally {
  Remove-Item $localSh -Force -ErrorAction SilentlyContinue
  if (Test-Path $key) { Remove-Item -Force $key -ErrorAction SilentlyContinue }
}

$publicUrl = "https://xs519923.xsrv.jp/station-wakeup/"
$body = @"
公開URL: $publicUrl
ログインID: $loginId
パスワード: $plainPassword
作成: $(Get-Date -Format 'yyyy-MM-dd HH:mm')
ラベル: $Label
"@
Set-Content -Path $CredFile -Value $body -Encoding UTF8
Write-Host $body
Write-Host "資格情報を保存: $CredFile"