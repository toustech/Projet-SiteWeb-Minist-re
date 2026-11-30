<?php
// Paramètres : photo d'accueil et photo du Ministre ; téléversement partagé
$racine = dirname(__DIR__);
$val = fn(string $cle) => (string)t_db()->query("SELECT valeur FROM parametres WHERE cle=" . t_db()->quote($cle))->fetchColumn();
$disque = fn(string $url) => $racine . substr($url, strlen('/mi-projets'));

t_connexion_admin();

// Envoi de la photo d'accueil
$r = t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php'), 'hero_titre' => 'Titre test'], ['hero_image' => t_image_png(1920, 600)]);
t_egal(302, $r['code'], 'enregistrement redirige');
$url = $val('hero_image');
t_vrai(str_starts_with($url, '/mi-projets/uploads/images/'), "photo d'accueil enregistrée ($url)");
t_vrai($url !== '' && t_fichier_existe($disque($url)), 'fichier présent sur le disque');
t_egal('Titre test', $val('hero_titre'), 'les textes restent enregistrés');
t_contient(e($url), t_http('GET', 'parametres.php')['corps'], 'aperçu de la photo actuelle');

// Photo du Ministre
t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php')], ['ministre_photo' => t_image_png(300, 300)]);
t_vrai(str_starts_with($val('ministre_photo'), '/mi-projets/uploads/images/'), 'photo du Ministre enregistrée');
t_egal($url, $val('hero_image'), 'la photo d\'accueil est conservée quand on ne la renvoie pas');

// Remplacement : l'ancien fichier est supprimé
t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php')], ['hero_image' => t_image_png(800, 300)]);
$url2 = $val('hero_image');
t_vrai($url2 !== $url && t_fichier_existe($disque($url2)), 'nouvelle photo enregistrée');
t_vrai(!t_fichier_existe($disque($url)), 'ancienne photo supprimée du disque');

// Retrait
t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php'), 'hero_image_suppr' => '1']);
t_egal('', $val('hero_image'), 'photo retirée');
t_vrai(!t_fichier_existe($disque($url2)), 'fichier retiré du disque');

// Refus d'un faux PNG
$faux = tempnam(sys_get_temp_dir(), 't') . '.png'; file_put_contents($faux, 'pas une image');
t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php')], ['hero_image' => $faux]);
t_contient('non autorisé', t_http('GET', 'parametres.php')['corps'], 'faux PNG refusé');
t_egal('', $val('hero_image'), 'faux PNG non enregistré');

// Refus > 3 Mo (PNG valide mais trop lourd)
if (function_exists('imagecreatetruecolor')) {
    $gros = tempnam(sys_get_temp_dir(), 'g') . '.png';
    $im = imagecreatetruecolor(1400, 1000);
    for ($y = 0; $y < 1000; $y++) for ($x = 0; $x < 1400; $x += 2) imagesetpixel($im, $x, $y, random_int(0, 0xFFFFFF));
    imagepng($im, $gros, 0); imagedestroy($im);
    t_vrai(filesize($gros) > 3 * 1024 * 1024, 'fichier de test > 3 Mo');
    t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php')], ['hero_image' => $gros]);
    t_contient('trop volumineux', t_http('GET', 'parametres.php')['corps'], 'photo > 3 Mo refusée');
    t_egal('', $val('hero_image'), 'photo > 3 Mo non enregistrée');
} else {
    echo "  (GD absent : cas > 3 Mo non testé)\n";
}

// La valeur « actuelle » ne vient jamais du formulaire
t_http('POST', 'parametres_save.php', ['csrf' => t_csrf('parametres.php'), 'hero_image_actuel' => 'javascript:alert(1)']);
t_absent('javascript:', $val('hero_image'), 'valeur forgée ignorée');

// Non-régression : une actualité avec image s'enregistre toujours
t_http('POST', 'contenu_save.php', ['csrf' => t_csrf('contenu_form.php?type=actualites'), 'type' => 'actualites', 'id' => '0',
    'titre' => 'Avec image', 'categorie' => 'Chantier', 'date_pub' => '2026-11-20', 'statut' => 'publie'], ['image_url' => t_image_png()]);
t_vrai((bool)t_db()->query("SELECT COUNT(*) FROM actualites WHERE titre='Avec image' AND image_url LIKE '/mi-projets/uploads/images/%'")->fetchColumn(), 'actualité avec image enregistrée');

// Nettoyage des fichiers téléversés par ce test
foreach (['ministre_photo'] as $c) if ($val($c)) @unlink($disque($val($c)));
foreach (t_db()->query("SELECT image_url FROM actualites WHERE titre='Avec image'")->fetchAll(PDO::FETCH_COLUMN) as $u) if ($u) @unlink($disque($u));
t_db()->exec("UPDATE parametres SET valeur='' WHERE cle IN ('hero_image','ministre_photo')");
t_db()->exec("UPDATE parametres SET valeur='Chaque chantier, à la vue de tous.' WHERE cle='hero_titre'");
t_db()->exec("DELETE FROM actualites WHERE titre='Avec image'");
