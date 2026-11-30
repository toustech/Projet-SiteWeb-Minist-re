<?php
require_once __DIR__ . '/config.php';
$u = utilisateur();
$title = $title ?? 'Suivi des projets';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — MI</title>
<link rel="icon" type="image/png" href="<?= APP_BASE ?>/assets/logo-mi.png">
<style>
:root{--ink:#0E1A14;--muted:#5C6B61;--paper:#F6F7F4;--surface:#fff;--line:#DCE2D7;
  --green:#0B6B3A;--green-d:#064F2A;--green-wash:#E7F1EA;--laterite:#C2622A;--laterite-wash:#FBEEE1;
  --st-livre:#0B6B3A;--st-cours:#C2622A;--st-plan:#4B6A86;--st-arret:#9A3B38;
  --radius:12px;--shadow:0 1px 2px rgba(14,26,20,.06),0 10px 30px -14px rgba(14,26,20,.18)}
*{box-sizing:border-box}
body{margin:0;background:var(--paper);color:var(--ink);font:16px/1.55 "Segoe UI",system-ui,sans-serif}
a{color:var(--green);text-decoration:none}a:hover{text-decoration:underline}
.top{background:var(--ink);color:#DfE8E0;font-size:.82rem}
.top .in{max-width:1180px;margin:auto;padding:8px 22px;display:flex;align-items:center;gap:12px}
.top .tag{margin-left:auto;background:var(--laterite);color:#fff;font-weight:700;padding:2px 9px;border-radius:999px;font-size:.72rem}
header.app{background:var(--surface);border-bottom:1px solid var(--line);position:sticky;top:0;z-index:20}
header.app .in{max-width:1180px;margin:auto;padding:12px 22px;display:flex;align-items:center;gap:16px}
.logo{display:flex;align-items:center;gap:11px;color:var(--ink)}
.logo .e{width:42px;height:42px;border-radius:10px;background:#fff;border:1px solid var(--line);display:grid;place-items:center;overflow:hidden}
.logo .e img{width:100%;height:100%;object-fit:contain;padding:2px}
.logo b{font-size:1rem;line-height:1.1;display:block}.logo span{font-size:.73rem;color:var(--muted)}
nav.app{margin-left:auto;display:flex;flex-wrap:wrap;gap:4px;justify-content:flex-end}
nav.app a{color:#2C3A32;font-weight:600;font-size:.9rem;padding:8px 13px;border-radius:8px}
nav.app a:hover,nav.app a.on{background:var(--green-wash);color:var(--green);text-decoration:none}
.who{display:flex;align-items:center;gap:10px;font-size:.84rem;color:var(--muted)}
.who b{color:var(--ink)}
.wrap{max-width:1180px;margin:26px auto;padding:0 22px}
.btn{display:inline-flex;align-items:center;gap:8px;font-weight:700;font-size:.92rem;padding:10px 17px;border-radius:9px;border:1px solid transparent;cursor:pointer;text-decoration:none}
.btn-pri{background:var(--green);color:#fff}.btn-pri:hover{background:var(--green-d);text-decoration:none}
.btn-o{background:var(--surface);border-color:var(--line);color:var(--ink)}.btn-o:hover{border-color:var(--green);color:var(--green);text-decoration:none}
.btn-danger{background:#fff;border-color:#E3B7B4;color:#9A3B38}.btn-danger:hover{background:#FBE9E8}
.card{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow)}
.flash{padding:12px 16px;border-radius:10px;margin-bottom:18px;font-weight:600}
.flash.ok{background:var(--green-wash);color:var(--green-d)}
.flash.err{background:#FBE9E8;color:#9A3B38}
table.grid{width:100%;border-collapse:collapse;font-size:.92rem}
table.grid th{text-align:left;font-size:.74rem;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);padding:12px 14px;border-bottom:1px solid var(--line)}
table.grid td{padding:12px 14px;border-bottom:1px solid var(--line);vertical-align:middle}
table.grid tr:hover td{background:#FAFBF8}
.tag2{font-size:.72rem;font-weight:700;padding:3px 9px;border-radius:999px;white-space:nowrap}
.s-livre{background:var(--green-wash);color:var(--st-livre)}.s-cours{background:var(--laterite-wash);color:var(--st-cours)}
.s-planifie{background:#E9EFF5;color:var(--st-plan)}.s-arret{background:#FBE9E8;color:var(--st-arret)}
.bar{height:7px;border-radius:999px;background:#EFF2EC;overflow:hidden;min-width:90px}
.bar i{display:block;height:100%;background:linear-gradient(90deg,var(--green),#17864A)}
label{display:block;font-weight:600;font-size:.86rem;margin:14px 0 6px}
input,select,textarea{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:9px;font:inherit;background:#fff}
input:focus,select:focus,textarea:focus{outline:2px solid var(--green);border-color:var(--green)}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.grid3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px}
.kpi{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);padding:16px 18px}
.kpi .n{font-size:1.8rem;font-weight:800;color:var(--green)}.kpi .l{font-size:.82rem;color:var(--muted)}
.filters{display:flex;gap:10px;flex-wrap:wrap;align-items:end;margin-bottom:18px}
.filters .f{flex:1;min-width:140px}
h1{font-size:1.5rem;margin:0}
.muted{color:var(--muted)}
@media(max-width:800px){.grid2,.grid3,.kpis{grid-template-columns:1fr}nav.app{display:none}table.grid{font-size:.84rem}}
</style>
</head>
<body>
<div class="top"><div class="in"><span>RÉPUBLIQUE DU SÉNÉGAL — Un Peuple, Un But, Une Foi</span><span class="tag">Back-office · DSSI</span></div></div>
<header class="app"><div class="in">
  <a class="logo" href="<?= APP_BASE ?>/index.php">
    <span class="e"><img src="<?= APP_BASE ?>/assets/logo-mi.png" alt="Logo Ministère des Infrastructures"></span>
    <span><b>Suivi des projets</b><span>Ministère des Infrastructures</span></span>
  </a>
  <?php if ($u): ?>
  <nav class="app">
    <?php $_cur = basename($_SERVER['PHP_SELF']); $_qt = $_GET['type'] ?? ''; ?>
    <a href="<?= APP_BASE ?>/index.php" class="<?= $_cur==='index.php'?'on':'' ?>">Projets</a>
    <a href="<?= APP_BASE ?>/reseau.php" class="<?= ($_cur==='reseau.php'||$_cur==='reseau_form.php')?'on':'' ?>">Réseau</a>
    <a href="<?= APP_BASE ?>/contenus.php?type=regions" class="<?= ($_cur==='contenus.php'||$_cur==='contenu_form.php')&&$_qt==='regions'?'on':'' ?>">Régions</a>
    <a href="<?= APP_BASE ?>/contenus.php?type=structures" class="<?= ($_cur==='contenus.php'||$_cur==='contenu_form.php')&&$_qt==='structures'?'on':'' ?>">Organigramme</a>
    <a href="<?= APP_BASE ?>/contenus.php?type=programmes" class="<?= ($_cur==='contenus.php'||$_cur==='contenu_form.php')&&$_qt==='programmes'?'on':'' ?>">Budget</a>
    <a href="<?= APP_BASE ?>/contenus.php?type=actualites" class="<?= ($_cur==='contenus.php'||$_cur==='contenu_form.php')&&$_qt==='actualites'?'on':'' ?>">Actualités</a>
    <a href="<?= APP_BASE ?>/contenus.php?type=demarches" class="<?= ($_cur==='contenus.php'||$_cur==='contenu_form.php')&&$_qt==='demarches'?'on':'' ?>">Démarches</a>
    <a href="<?= APP_BASE ?>/contenus.php?type=documents" class="<?= ($_cur==='contenus.php'||$_cur==='contenu_form.php')&&$_qt==='documents'?'on':'' ?>">Documents</a>
    <a href="<?= APP_BASE ?>/contenus.php?type=alertes" class="<?= ($_cur==='contenus.php'||$_cur==='contenu_form.php')&&$_qt==='alertes'?'on':'' ?>">Alertes</a>
    <a href="<?= APP_BASE ?>/contenus.php?type=verifications" class="<?= ($_cur==='contenus.php'||$_cur==='contenu_form.php')&&$_qt==='verifications'?'on':'' ?>">Vrai/Faux</a>
    <?php if (in_array($u['role'], ['admin', 'gestionnaire'], true)):
      $_nbNouv = (int)db()->query("SELECT COUNT(*) FROM messages WHERE statut='nouveau'")->fetchColumn(); ?>
    <a href="<?= APP_BASE ?>/messages.php" class="<?= in_array($_cur, ['messages.php', 'message.php'], true) ? 'on' : '' ?>">Messages<?= $_nbNouv > 0 ? ' (' . $_nbNouv . ')' : '' ?></a>
    <?php endif; ?>
    <a href="<?= APP_BASE ?>/parametres.php" class="<?= $_cur==='parametres.php'?'on':'' ?>">Paramètres</a>
    <a href="<?= APP_BASE ?>/compte.php" class="<?= $_cur==='compte.php'?'on':'' ?>">Mon compte</a>
  </nav>
  <span class="who"><span><b><?= e($u['nom']) ?></b><br><span style="font-size:.76rem"><?= e(ucfirst($u['role'])) ?></span></span>
    <a class="btn btn-o" href="<?= APP_BASE ?>/logout.php">Quitter</a></span>
  <?php endif; ?>
</div></header>
<div class="wrap">
<?php
if (!empty($_SESSION['flash'])) {
    foreach ($_SESSION['flash'] as $f) echo '<div class="flash ' . e($f[0]) . '">' . e($f[1]) . '</div>';
    unset($_SESSION['flash']);
}
