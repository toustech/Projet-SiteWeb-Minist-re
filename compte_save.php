<?php
require_once __DIR__ . '/config.php';
require_role(['admin']);
exiger_post_csrf();

$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$moi    = (int)utilisateur()['id'];
$db     = db();
$txt    = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$retour = function (string $page): never { header('Location: ' . APP_BASE . '/' . $page); exit; };
$messageMdp = fn(string $u, string $m) => "Mot de passe provisoire de « $u » : $m — à transmettre à la personne ; il devra être changé à la première connexion.";
/* Nombre d'administrateurs actifs autres que $id */
$autresAdmins = function (int $id) use ($db): int {
    $st = $db->prepare("SELECT COUNT(*) FROM utilisateurs WHERE role='admin' AND actif=1 AND id <> ?");
    $st->execute([$id]);
    return (int)$st->fetchColumn();
};

if ($action === 'creer') {
    $nom  = mb_substr($txt('nom'), 0, 200);
    $user = mb_strtolower($txt('username'));
    $role = $txt('role');
    $errs = [];
    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 120) $errs[] = 'Nom invalide (2 à 120 caractères).';
    if (!preg_match('/^[a-z0-9._-]{3,60}$/', $user)) $errs[] = 'Identifiant invalide (3 à 60 caractères : lettres, chiffres, point, tiret, souligné).';
    if (!isset(ROLES[$role])) $errs[] = 'Rôle invalide.';
    if (!$errs) {
        $st = $db->prepare("SELECT COUNT(*) FROM utilisateurs WHERE username = ?");
        $st->execute([$user]);
        if ((int)$st->fetchColumn() > 0) $errs[] = 'Cet identifiant est déjà utilisé.';
    }
    if ($errs) {
        flash('err', implode(' ', $errs));
        $_SESSION['form_compte'] = ['nom' => $nom, 'username' => $user, 'role' => $role];
        $retour('comptes.php');
    }
    $mdp = mdp_provisoire();
    $db->prepare("INSERT INTO utilisateurs (username, mdp_hash, nom, role, actif, doit_changer_mdp) VALUES (?, ?, ?, ?, 1, 1)")
       ->execute([$user, password_hash($mdp, PASSWORD_DEFAULT), $nom, $role]);
    unset($_SESSION['form_compte']);
    flash('ok', "Compte « $user » créé. " . $messageMdp($user, $mdp));
    $retour('comptes.php');
}

// Les autres actions portent sur un compte existant
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$st = $db->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$st->execute([$id === false ? 0 : $id]);
$cible = $st->fetch();
if (!$cible) { http_response_code(404); exit('Compte introuvable.'); }
$id = (int)$cible['id'];
$page = "compte_edit.php?id=$id";

switch ($action) {
    case 'modifier':
        $nom  = mb_substr($txt('nom'), 0, 200);
        $role = $txt('role');
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 120) { flash('err', 'Nom invalide (2 à 120 caractères).'); $retour($page); }
        if (!isset(ROLES[$role])) { flash('err', 'Rôle invalide.'); $retour($page); }
        if ($id === $moi && $role !== 'admin') { flash('err', "Vous ne pouvez pas retirer votre propre rôle d'administrateur."); $retour($page); }
        if ($cible['role'] === 'admin' && $role !== 'admin' && (int)$cible['actif'] && $autresAdmins($id) === 0) {
            flash('err', 'Il doit rester au moins un administrateur actif.'); $retour($page);
        }
        $db->prepare("UPDATE utilisateurs SET nom = ?, role = ? WHERE id = ?")->execute([$nom, $role, $id]);
        flash('ok', 'Compte mis à jour.');
        break;

    case 'reinitialiser':
        $mdp = mdp_provisoire();
        $db->prepare("UPDATE utilisateurs SET mdp_hash = ?, doit_changer_mdp = 1 WHERE id = ?")->execute([password_hash($mdp, PASSWORD_DEFAULT), $id]);
        flash('ok', $messageMdp($cible['username'], $mdp));
        break;

    case 'desactiver':
        if ($id === $moi) { flash('err', 'Vous ne pouvez pas désactiver votre propre compte.'); $retour($page); }
        if ($cible['role'] === 'admin' && $autresAdmins($id) === 0) { flash('err', 'Il doit rester au moins un administrateur actif.'); $retour($page); }
        $db->prepare("UPDATE utilisateurs SET actif = 0 WHERE id = ?")->execute([$id]);
        flash('ok', 'Compte désactivé : la personne ne peut plus se connecter.');
        break;

    case 'activer':
        $db->prepare("UPDATE utilisateurs SET actif = 1 WHERE id = ?")->execute([$id]);
        flash('ok', 'Compte réactivé.');
        break;

    default:
        http_response_code(400); exit('Action inconnue.');
}
$retour($page);
