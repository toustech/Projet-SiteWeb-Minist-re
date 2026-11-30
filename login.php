<?php
require_once __DIR__ . '/config.php';
if (utilisateur()) { header('Location: ' . APP_BASE . '/index.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = mb_substr(trim($_POST['username'] ?? ''), 0, 60);
    $mdp = (string)($_POST['mdp'] ?? '');
    $ip  = (string)($_SERVER['REMOTE_ADDR'] ?? '?');

    // Anti-force brute : 5 échecs / 15 min par identifiant, 20 par adresse IP
    $st = db()->prepare("SELECT
            SUM(username = ?) AS par_user,
            SUM(ip = ?)       AS par_ip
        FROM connexions_echecs
        WHERE le > NOW() - INTERVAL 15 MINUTE AND (username = ? OR ip = ?)");
    $st->execute([$username, $ip, $username, $ip]);
    $c = $st->fetch() ?: [];
    $bloque = (int)($c['par_user'] ?? 0) >= 5 || (int)($c['par_ip'] ?? 0) >= 20;

    if ($bloque) {
        $err = 'Trop de tentatives de connexion. Réessayez dans 15 minutes.';
    } else {
        $st = db()->prepare("SELECT * FROM utilisateurs WHERE username=? AND actif=1");
        $st->execute([$username]);
        $row = $st->fetch();
        if ($row && password_verify($mdp, $row['mdp_hash'])) {
            db()->prepare("DELETE FROM connexions_echecs WHERE username=?")->execute([$username]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id'=>(int)$row['id'],'nom'=>$row['nom'],'role'=>$row['role'],'username'=>$row['username']];
            $_SESSION['doit_changer_mdp'] = !empty($row['doit_changer_mdp']);
            $dest = $_SESSION['doit_changer_mdp'] ? '/compte.php' : '/index.php';
            header('Location: ' . APP_BASE . $dest); exit;
        }
        db()->prepare("INSERT INTO connexions_echecs (ip, username) VALUES (?, ?)")->execute([$ip, $username]);
        db()->exec("DELETE FROM connexions_echecs WHERE le < NOW() - INTERVAL 1 DAY");
        $err = 'Identifiant ou mot de passe incorrect.';
    }
    usleep(400000);
}
$title = 'Connexion';
?><!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion — Suivi des projets</title>
<link rel="icon" type="image/png" href="<?= APP_BASE ?>/assets/logo-mi.png">
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:radial-gradient(120% 90% at 80% -10%,#E7F1EA,transparent 60%),#F6F7F4;font:16px/1.5 "Segoe UI",system-ui,sans-serif;color:#0E1A14}
.box{width:min(400px,92vw);background:#fff;border:1px solid #DCE2D7;border-radius:16px;box-shadow:0 20px 50px -24px rgba(14,26,20,.3);padding:34px 30px}
.e{width:64px;height:64px;border-radius:13px;background:#fff;border:1px solid #DCE2D7;display:grid;place-items:center;margin-bottom:16px;overflow:hidden}
.e img{width:100%;height:100%;object-fit:contain;padding:3px}
h1{font-size:1.3rem;margin:0 0 4px}p.s{color:#5C6B61;margin:0 0 20px;font-size:.9rem}
label{display:block;font-weight:600;font-size:.86rem;margin:14px 0 6px}
input{width:100%;padding:11px 13px;border:1px solid #DCE2D7;border-radius:9px;font:inherit}
input:focus{outline:2px solid #0B6B3A;border-color:#0B6B3A}
button{width:100%;margin-top:20px;padding:12px;border:0;border-radius:9px;background:#0B6B3A;color:#fff;font-weight:700;font-size:.95rem;cursor:pointer}
button:hover{background:#064F2A}
.err{background:#FBE9E8;color:#9A3B38;padding:10px 13px;border-radius:9px;font-size:.88rem;margin-bottom:6px;font-weight:600}
.band{height:4px;display:flex;border-radius:4px;overflow:hidden;margin-bottom:22px}
.band i{flex:1}.band i:nth-child(1){background:#00853F}.band i:nth-child(2){background:#FDEF42}.band i:nth-child(3){background:#E31B23}
</style></head><body>
<form class="box" method="post">
  <div class="band"><i></i><i></i><i></i></div>
  <div class="e"><img src="<?= APP_BASE ?>/assets/logo-mi.png" alt="Logo Ministère des Infrastructures"></div>
  <h1>Suivi des projets</h1>
  <p class="s">Back-office — Ministère des Infrastructures</p>
  <?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label for="u">Identifiant</label>
  <input id="u" name="username" autocomplete="username" required autofocus>
  <label for="p">Mot de passe</label>
  <input id="p" name="mdp" type="password" autocomplete="current-password" required>
  <button type="submit">Se connecter</button>
</form>
</body></html>
