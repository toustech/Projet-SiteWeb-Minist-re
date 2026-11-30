<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) p_404();
$st = db()->prepare("SELECT * FROM projets WHERE id = ?");
$st->execute([$id]);
$p = $st->fetch();
if (!$p) p_404();

$avP = max(0, min(100, (int)$p['avancement_physique']));
$avF = max(0, min(100, (int)$p['avancement_financier']));
$cout = $p['cout_texte'] ?: ($p['cout_fcfa'] !== null ? fcfa((float)$p['cout_fcfa']) . ' FCFA' : '');
$longueur = $p['longueur_km'] !== null && (float)$p['longueur_km'] > 0
    ? rtrim(rtrim(number_format((float)$p['longueur_km'], 2, ',', ' '), '0'), ',') . ' km' : '';

// Encadré « Fiche » : seuls les champs renseignés sont affichés
$fiche = array_filter([
    'Secteur'                  => SECTEURS[$p['secteur']] ?? $p['secteur'],
    'Région'                   => $p['region'],
    'Localisation'             => $p['localisation'],
    'Coût'                     => $cout,
    'Bailleurs'                => $p['bailleurs'],
    "Maître d'ouvrage délégué" => $p['mo_delegue'],
    'Entreprise'               => $p['entreprise'],
    'Démarrage'                => p_date($p['date_demarrage']),
    'Livraison prévue'         => p_date($p['date_livraison']),
    'Longueur'                 => $longueur,
], fn($v) => trim((string)$v) !== '');
$document = url_sure($p['doc_url']);
$aCarte = (bool)p_donnees_carte([$p]);

p_entete($p['intitule'], $p['description'] ?: ($p['intitule'] . ' — ' . ($fiche['Secteur'] ?? '') . ', ' . $p['region']), 'projets', $aCarte);
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane">
      <a href="<?= e(p_url('')) ?>">Accueil</a> › <a href="<?= e(p_url('projets.php')) ?>">Projets</a> › <?= e($p['intitule']) ?>
    </nav>
    <span class="surtitre"><?= e($fiche['Secteur'] ?? '') ?> · <?= e($p['region']) ?></span>
    <h1><?= e($p['intitule']) ?></h1>
    <p><span class="pastille s-<?= e($p['statut']) ?>"><?= e(STATUTS[$p['statut']] ?? $p['statut']) ?></span></p>

    <div class="fiche">
      <div>
        <div class="bloc" style="margin-bottom:24px">
          <h2 style="font-size:1.15rem">Avancement</h2>
          <p class="meta" style="margin:0 0 4px">Physique</p>
          <div class="avancement"><div class="barre"><i style="width:<?= $avP ?>%"></i></div><b><?= $avP ?> %</b></div>
          <p class="meta" style="margin:14px 0 4px">Financier</p>
          <div class="avancement"><div class="barre financier"><i style="width:<?= $avF ?>%"></i></div><b><?= $avF ?> %</b></div>
        </div>
        <?php if ($p['description']): ?>
          <h2 style="font-size:1.15rem">Le projet</h2>
          <p><?= nl2br(e($p['description'])) ?></p>
        <?php endif; ?>
        <?php if ($aCarte): ?>
          <h2 style="font-size:1.15rem;margin-top:24px">Localisation</h2>
          <?= p_carte([$p], 'carte-projet', 360) ?>
        <?php endif; ?>
      </div>
      <aside class="bloc">
        <h2 style="font-size:1.15rem">Fiche</h2>
        <dl>
          <?php foreach ($fiche as $lib => $val): ?><dt><?= e($lib) ?></dt><dd><?= e((string)$val) ?></dd><?php endforeach; ?>
        </dl>
        <?php if ($document): ?>
          <p style="margin:18px 0 0"><a class="bouton clair" href="<?= e($document) ?>" rel="noopener" target="_blank">Consulter le document</a></p>
        <?php endif; ?>
        <p class="meta" style="margin:16px 0 0">Dernière mise à jour le <?= e(p_date($p['maj_le'])) ?></p>
      </aside>
    </div>
  </div>
</section>
<?php p_pied();
