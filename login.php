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
            db()->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?")->execute([(int)$row['id']]);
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
<link rel="stylesheet" href="<?= APP_BASE ?>/assets/backoffice.css">
</head><body class="connexion">
<form class="box" method="post">
  <div class="bo-bande" aria-hidden="true"><i></i><i></i><i></i></div>
  <img class="logo-c" src="<?= APP_BASE ?>/assets/logo-mi.png" alt="Ministère des Infrastructures" width="64" height="64">
  <h1>Suivi des projets</h1>
  <p class="s">Back-office — Ministère des Infrastructures</p>
  <?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
  <?php foreach ($_SESSION['flash'] ?? [] as [$type, $msg]): ?><div class="err"><?= e($msg) ?></div><?php endforeach; unset($_SESSION['flash']); ?>
  <?= csrf_field() ?>
  <label for="u">Identifiant</label>
  <input id="u" name="username" autocomplete="username" required autofocus>
  <label for="p">Mot de passe</label>
  <input id="p" name="mdp" type="password" autocomplete="current-password" required>
  <button type="submit">Se connecter</button>
</form>
</body></html>
