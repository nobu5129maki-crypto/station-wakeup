# エックスサーバー配布（購入者専用）

- 公開URL: https://xs519923.xsrv.jp/station-wakeup/
- 配置先: `/home/xs519923/xs519923.xsrv.jp/public_html/station-wakeup/` のみ
- 認証: `/home/xs519923/station-wakeup.htpasswd`（リポジトリ外）

## コマンド

```powershell
# 反映（静的＋PHP）
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/upload-xserver.ps1

# 購入者ID追加（既存IDは消さない）
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/provision-purchaser.ps1
```

購入者向け送付文のひな形: `docs/note-purchaser-delivery.md`