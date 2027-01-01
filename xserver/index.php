<?php
require __DIR__ . '/auth.php';
wakeup_session_start();

if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$error = '';
$postedId = '';
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedId = isset($_POST['login_id']) ? trim((string) $_POST['login_id']) : '';
    $postedPassword = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $postedToken = isset($_POST['csrf']) ? (string) $_POST['csrf'] : '';
    $tokenOk = is_string($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $postedToken);
    if ($tokenOk && wakeup_check_login($postedId, $postedPassword)) {
        session_regenerate_id(true);
        $_SESSION['wakeup_user'] = $postedId;
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
        $next = wakeup_cookie_path();
        if ($next !== '/') {
            $next .= '/';
        }
        header('Location: ' . $next, true, 303);
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        exit;
    }
    $error = 'IDまたはパスワードが違います';
}

if (wakeup_logged_in()) {
    $app = __DIR__ . '/index.html';
    if (!is_file($app)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "画面を読み込めません\n";
        exit;
    }
    $html = file_get_contents($app);
    if (!is_string($html)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "画面を読み込めません\n";
        exit;
    }
    $save = <<<'HTML'
<script>(function(){try{var i=sessionStorage.getItem("stationwakeup_pending_id");var p=sessionStorage.getItem("stationwakeup_pending_password");if(i&&p){localStorage.setItem("stationwakeup_login_id",i);localStorage.setItem("stationwakeup_login_password",p);sessionStorage.removeItem("stationwakeup_pending_id");sessionStorage.removeItem("stationwakeup_pending_password");}}catch(e){}})();</script>
<script>if("serviceWorker" in navigator){navigator.serviceWorker.register("./sw.js",{scope:"./"}).catch(function(){});}</script>
HTML;
    $html = preg_replace('/<\\/head>/', $save . '</head>', $html, 1);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-Content-Type-Options: nosniff');
    echo $html;
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Content-Type-Options: nosniff');
http_response_code(200);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <meta name="robots" content="noindex, nofollow">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="WakeUp">
    <meta name="description" content="車内アナウンスを聞き取り、目的地の手前で起こします">
    <link rel="manifest" href="./manifest.json">
    <link rel="icon" type="image/png" sizes="192x192" href="./icons/icon-192.png">
    <link rel="apple-touch-icon" href="./icons/icon-192.png">
    <title>ログイン｜Station WakeUp</title>
    <script>
        if ("serviceWorker" in navigator) {
            navigator.serviceWorker.register("./sw.js", { scope: "./" }).catch(function () {});
        }
    </script>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body {
            font-family: system-ui, -apple-system, "Hiragino Sans", "Noto Sans JP", sans-serif;
            color: #e2e8f0;
            background: #0f172a;
        }
        main { max-width: 28rem; margin: 0 auto; padding: 48px 18px 56px; }
        header { text-align: center; }
        .mark {
            width: 84px;
            height: 84px;
            border-radius: 22px;
            box-shadow: 0 10px 30px rgba(30, 58, 138, 0.55);
        }
        h1 { margin: 16px 0 0; font-size: 1.85rem; color: #60a5fa; letter-spacing: 0.01em; }
        .lead { margin: 8px 0 0; color: #94a3b8; line-height: 1.7; }
        form {
            margin-top: 22px;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 24px;
            padding: 20px;
        }
        label { display: block; font-size: 0.85rem; font-weight: 700; color: #e2e8f0; margin-bottom: 6px; }
        .field { margin-bottom: 14px; }
        input {
            width: 100%;
            border: 1px solid #475569;
            background: #0f172a;
            border-radius: 12px;
            padding: 12px 14px;
            font: inherit;
            color: #f8fafc;
        }
        .password-row { display: flex; gap: 8px; }
        .password-row input { min-width: 0; }
        button, .toggle { font: inherit; cursor: pointer; }
        .toggle {
            flex: 0 0 auto;
            border-radius: 12px;
            border: 1px solid #93c5fd;
            background: transparent;
            color: #dbeafe;
            padding: 0 14px;
            font-weight: 700;
        }
        .submit {
            width: 100%;
            border: none;
            border-radius: 15px;
            background: #2563eb;
            color: #fff;
            font-weight: 800;
            padding: 14px;
            font-size: 1.05rem;
        }
        .error {
            margin: 0 0 14px;
            padding: 10px 12px;
            border-radius: 12px;
            background: #450a0a;
            color: #fecaca;
            font-size: 0.95rem;
            font-weight: 700;
        }
        [hidden] { display: none !important; }
        .install-card {
            margin-top: 20px;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 20px;
            padding: 18px;
        }
        .install-card h2 { margin: 0 0 8px; font-size: 1rem; color: #93c5fd; }
        .install-card p { margin: 0 0 12px; font-size: 0.9rem; color: #94a3b8; line-height: 1.65; }
        .install-actions { display: flex; flex-direction: column; gap: 8px; }
        .install-secondary {
            width: 100%;
            border-radius: 14px;
            border: 1px solid #475569;
            background: transparent;
            color: #e2e8f0;
            font-weight: 700;
            padding: 12px;
        }
        .install-hint { margin: 10px 0 0; font-size: 0.78rem; color: #64748b; line-height: 1.55; }
        .modal {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.86);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 50;
        }
        .modal-card {
            max-width: 22rem;
            background: #1e293b;
            border: 1px solid #475569;
            border-radius: 18px;
            padding: 20px;
        }
        .modal-card h2 { margin: 0 0 12px; font-size: 1.05rem; color: #f8fafc; }
        .modal-card ol { margin: 0 0 16px; padding-left: 1.25rem; color: #cbd5e1; line-height: 1.7; }
    </style>
</head>
<body>
    <main>
        <header>
            <img class="mark" src="./icons/icon-192.png" alt="" width="84" height="84">
            <h1>Station WakeUp</h1>
            <p class="lead">入るには ID とパスワードが必要です</p>
        </header>
        <section class="install-card" aria-labelledby="installTitle">
            <h2 id="installTitle">ホーム画面に追加</h2>
            <p>スマホのアイコンから開けます。ログインの前でも、インストールに必要なファイルは取得できます。</p>
            <div class="install-actions">
                <button type="button" class="submit" id="installAppBtn" hidden>インストール（Android）</button>
                <button type="button" class="install-secondary" id="installIosBtn">iPhone の手順を見る</button>
            </div>
            <p class="install-hint">Android は「インストール」、iPhone は Safari で共有 → ホーム画面に追加</p>
        </section>
        <form method="post" action="" autocomplete="off">
            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8'); ?>">
            <p id="loginError" class="error" role="alert"<?php echo $error === '' ? ' hidden' : ''; ?>><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="field">
                <label for="login_id">ID</label>
                <input id="login_id" name="login_id" type="text" inputmode="latin" autocapitalize="none" autocorrect="off" spellcheck="false" autocomplete="username" required maxlength="64" value="<?php echo htmlspecialchars($postedId, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="field">
                <label for="password">パスワード</label>
                <div class="password-row">
                    <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="128">
                    <button type="button" class="toggle" id="togglePassword" aria-controls="password" aria-pressed="false">表示</button>
                </div>
            </div>
            <button type="submit" class="submit">入る</button>
        </form>
    </main>
    <script>
        var idKey = "stationwakeup_login_id";
        var passwordKey = "stationwakeup_login_password";
        var form = document.querySelector("form");
        var idInput = document.getElementById("login_id");
        var passwordInput = document.getElementById("password");
        var errorBox = document.getElementById("loginError");

        document.getElementById("togglePassword").addEventListener("click", function () {
            var showing = passwordInput.type === "text";
            passwordInput.type = showing ? "password" : "text";
            this.textContent = showing ? "表示" : "隠す";
            this.setAttribute("aria-pressed", showing ? "false" : "true");
        });

        form.addEventListener("submit", function () {
            try {
                sessionStorage.setItem("stationwakeup_pending_id", idInput.value.trim());
                sessionStorage.setItem("stationwakeup_pending_password", passwordInput.value);
            } catch (err) {}
        });

        try {
            var failed = errorBox && !errorBox.hasAttribute("hidden") && errorBox.textContent;
            if (failed) {
                localStorage.removeItem(passwordKey);
                sessionStorage.removeItem("stationwakeup_pending_id");
                sessionStorage.removeItem("stationwakeup_pending_password");
            }
            var savedId = localStorage.getItem(idKey) || "";
            var savedPassword = localStorage.getItem(passwordKey) || "";
            if (!failed && savedId && savedPassword) {
                idInput.value = savedId;
                passwordInput.value = savedPassword;
                try {
                    sessionStorage.setItem("stationwakeup_pending_id", savedId);
                    sessionStorage.setItem("stationwakeup_pending_password", savedPassword);
                } catch (err) {}
                form.submit();
            } else if (savedId && !idInput.value) {
                idInput.value = savedId;
            }
        } catch (err) {}

        var deferredInstall = null;
        window.addEventListener("beforeinstallprompt", function (event) {
            event.preventDefault();
            deferredInstall = event;
            var btn = document.getElementById("installAppBtn");
            if (btn) btn.hidden = false;
        });
        document.getElementById("installAppBtn").addEventListener("click", function () {
            if (!deferredInstall) return;
            deferredInstall.prompt();
            deferredInstall.userChoice.then(function () {
                deferredInstall = null;
            });
        });
        var iosModal = null;
        document.getElementById("installIosBtn").addEventListener("click", function () {
            if (!iosModal) {
                iosModal = document.createElement("div");
                iosModal.className = "modal";
                iosModal.innerHTML = "<div class=\"modal-card\" role=\"dialog\" aria-labelledby=\"iosInstallTitle\"><h2 id=\"iosInstallTitle\">ホーム画面に追加（iPhone）</h2><ol><li><strong>Safari</strong> でこのページを開く</li><li>画面下の共有ボタン（□に↑）を押す</li><li><strong>ホーム画面に追加</strong> を選ぶ</li></ol><button type=\"button\" class=\"submit\" id=\"closeIosInstall\">OK</button></div>";
                document.body.appendChild(iosModal);
                iosModal.querySelector("#closeIosInstall").addEventListener("click", function () {
                    iosModal.hidden = true;
                });
            }
            iosModal.hidden = false;
        });
    </script>
</body>
</html>
