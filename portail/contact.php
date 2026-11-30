<?php
define('PORTAIL_PUBLIC', true);
require_once __DIR__ . '/_lib.php';

const P_CONTACT_MAX_PAR_JOUR = 5;
$champ = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$v = ['nom' => '', 'email' => '', 'telephone' => '', 'objet' => '', 'region' => '', 'message' => '', 'consentement' => ''];
$erreurs = [];          // champ => message
$alerte  = '';          // message général (jeton, limite)
$mailContact = p_param('contact_email', 'contact@infrastructures.gouv.sn');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = $champ($k);
    $v['message'] = str_replace("\r\n", "\n", $v['message']);   // un retour à la ligne = 1 caractère, comme dans le navigateur

    // 1. Champ piège rempli : un robot → faux succès, rien n'est enregistré
    // (nom sans signification pour que l'autoremplissage des navigateurs ne le remplisse jamais)
    if ($champ('zx_verif') !== '') {
        header('Location: ' . p_url('contact.php', ['envoye' => 'MI-MSG-0000-000000']), true, 302);
        exit;
    }
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

    // 2. Jeton signé et horodaté
    $erreurJeton = p_jeton_erreur($champ('jeton'));
    if ($erreurJeton !== null) {
        http_response_code(422);
        $alerte = $erreurJeton === 'trop_rapide'
            ? "Merci de patienter quelques secondes avant d'envoyer le formulaire, puis réessayez."
            : "Le formulaire a expiré ou n'est pas valide, merci de réessayer.";
    } else {
        // 3. Limite d'envois par adresse IP sur 24 h
        $st = db()->prepare("SELECT COUNT(*) FROM messages WHERE ip = ? AND cree_le > NOW() - INTERVAL 24 HOUR");
        $st->execute([$ip]);
        if ((int)$st->fetchColumn() >= P_CONTACT_MAX_PAR_JOUR) {
            http_response_code(429);
            $alerte = "Trop d'envois depuis votre connexion aujourd'hui. Réessayez demain ou écrivez-nous à $mailContact.";
        } else {
            // 4. Champs
            if ($v['nom'] === '') $erreurs['nom'] = "Merci d'indiquer votre nom.";
            elseif (mb_strlen($v['nom']) > 120) $erreurs['nom'] = 'Le nom ne doit pas dépasser 120 caractères.';
            if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['email']) > 190) $erreurs['email'] = 'Adresse e-mail invalide.';
            if (mb_strlen($v['telephone']) > 30) $erreurs['telephone'] = 'Le téléphone ne doit pas dépasser 30 caractères.';
            if (!in_array($v['objet'], MESSAGES_OBJETS, true)) $erreurs['objet'] = 'Objet invalide.';
            if ($v['region'] !== '' && !in_array($v['region'], REGIONS, true)) $erreurs['region'] = 'Région invalide.';
            $long = mb_strlen($v['message']);
            if ($long < 20 || $long > 5000) $erreurs['message'] = 'Le message doit contenir entre 20 et 5 000 caractères.';
            if ($v['consentement'] !== '1') $erreurs['consentement'] = 'Votre accord est nécessaire pour traiter la demande.';

            if ($erreurs) {
                http_response_code(422);
            } else {
                $db = db();
                $db->prepare("INSERT INTO messages (nom,email,telephone,objet,region,message,ip) VALUES (?,?,?,?,?,?,?)")
                   ->execute([$v['nom'], $v['email'], $v['telephone'] ?: null, $v['objet'], $v['region'] ?: null, $v['message'], $ip]);
                $id  = (int)$db->lastInsertId();
                $ref = sprintf('MI-MSG-%s-%06d', date('Y'), $id);
                $db->prepare("UPDATE messages SET reference = ? WHERE id = ?")->execute([$ref, $id]);
                header('Location: ' . p_url('contact.php', ['envoye' => $ref]), true, 302);
                exit;
            }
        }
    }
}

$envoye = is_string($_GET['envoye'] ?? null) && preg_match('/^MI-MSG-\d{4}-\d{6}$/', $_GET['envoye']) ? $_GET['envoye'] : '';
$regions = db()->query("SELECT nom, directeur, telephone, email FROM regions WHERE statut='publie' ORDER BY ordre IS NULL, ordre, nom")->fetchAll();
$err = fn(string $k) => isset($erreurs[$k]) ? '<p class="champ-erreur" id="err-' . $k . '">' . e($erreurs[$k]) . '</p>' : '';
$aria = fn(string $k) => isset($erreurs[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';

p_entete('Contact', "Contacter le Ministère des Infrastructures : formulaire, coordonnées et directions régionales.", 'contact');
?>
<section class="section">
  <div class="conteneur">
    <nav class="fil" aria-label="Fil d'Ariane"><a href="<?= e(p_url('')) ?>">Accueil</a> › Contact</nav>
    <h1>Contacter le ministère</h1>
    <p class="chapeau">Une question, un signalement sur un chantier, une demande d'accès à l'information ? Écrivez-nous : chaque message reçoit une référence et est suivi par nos services.</p>

    <div class="fiche">
      <div class="bloc">
        <?php if ($envoye): ?>
          <div class="confirmation" role="status">
            <h2>Message reçu</h2>
            <p>Merci, votre message a bien été transmis à nos services. Référence : <b><?= e($envoye) ?></b></p>
            <p class="meta">Conservez cette référence si vous devez nous recontacter à ce sujet.</p>
            <a class="bouton clair" href="<?= e(p_url('contact.php')) ?>">Envoyer un autre message</a>
          </div>
        <?php else: ?>
          <h2>Écrire au ministère</h2>
          <?php if ($alerte): ?><p class="alerte-formulaire" role="alert"><?= e($alerte) ?></p><?php endif; ?>
          <?php if ($erreurs): ?><p class="alerte-formulaire" role="alert">Merci de corriger les champs signalés.</p><?php endif; ?>
          <form method="post" action="<?= e(p_url('contact.php')) ?>" class="formulaire" novalidate>
            <input type="hidden" name="jeton" value="<?= e(p_jeton()) ?>">
            <div class="champ-piege" aria-hidden="true">
              <label for="c-zx">Ne pas remplir ce champ</label>
              <input id="c-zx" name="zx_verif" type="text" tabindex="-1" autocomplete="new-password" value="">
            </div>
            <div class="grille-champs">
              <div><label for="c-nom">Nom et prénom *</label>
                <input id="c-nom" name="nom" maxlength="120" autocomplete="name" required value="<?= e($v['nom']) ?>"<?= $aria('nom') ?>><?= $err('nom') ?></div>
              <div><label for="c-email">Adresse e-mail *</label>
                <input id="c-email" name="email" type="email" maxlength="190" autocomplete="email" required value="<?= e($v['email']) ?>"<?= $aria('email') ?>><?= $err('email') ?></div>
              <div><label for="c-tel">Téléphone</label>
                <input id="c-tel" name="telephone" type="tel" maxlength="30" autocomplete="tel" value="<?= e($v['telephone']) ?>"<?= $aria('telephone') ?>><?= $err('telephone') ?></div>
              <div><label for="c-region">Région concernée</label>
                <select id="c-region" name="region"<?= $aria('region') ?>><option value="">—</option>
                  <?php foreach (REGIONS as $r): ?><option value="<?= e($r) ?>"<?= $v['region'] === $r ? ' selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                </select><?= $err('region') ?></div>
            </div>
            <label for="c-objet">Objet *</label>
            <select id="c-objet" name="objet" required<?= $aria('objet') ?>><option value="">Choisir…</option>
              <?php foreach (MESSAGES_OBJETS as $o): ?><option value="<?= e($o) ?>"<?= $v['objet'] === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?>
            </select><?= $err('objet') ?>
            <label for="c-msg">Votre message * <span class="meta">(20 à 5 000 caractères)</span></label>
            <textarea id="c-msg" name="message" rows="7" maxlength="5000" required<?= $aria('message') ?>><?= e($v['message']) ?></textarea><?= $err('message') ?>
            <label class="case"><input type="checkbox" name="consentement" value="1"<?= $v['consentement'] === '1' ? ' checked' : '' ?><?= $aria('consentement') ?>>
              J'accepte que ces informations soient utilisées pour traiter ma demande. *</label><?= $err('consentement') ?>
            <p class="meta">Vos informations sont utilisées uniquement pour traiter votre demande et ne sont jamais publiées.</p>
            <button class="bouton" type="submit">Envoyer le message</button>
          </form>
        <?php endif; ?>
      </div>

      <aside>
        <div class="bloc" style="margin-bottom:22px">
          <h2 style="font-size:1.15rem">Nos coordonnées</h2>
          <dl class="coordonnees">
            <?php if ($a = p_param('contact_adresse')): ?><dt>Adresse</dt><dd><?= e($a) ?></dd><?php endif; ?>
            <?php if ($t = p_param('contact_tel')): ?><dt>Téléphone</dt><dd><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $t)) ?>"><?= e($t) ?></a></dd><?php endif; ?>
            <dt>E-mail</dt><dd><a href="mailto:<?= e($mailContact) ?>"><?= e($mailContact) ?></a></dd>
          </dl>
        </div>
        <?php if ($regions): ?>
        <div class="bloc">
          <h2 style="font-size:1.15rem">Directions régionales</h2>
          <ul class="liste-dri">
            <?php foreach ($regions as $r): ?>
              <li><b><?= e($r['nom']) ?></b>
                <?php if ($r['directeur']): ?><span><?= e($r['directeur']) ?></span><?php endif; ?>
                <?php if ($r['telephone']): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $r['telephone'])) ?>"><?= e($r['telephone']) ?></a><?php endif; ?>
                <?php if ($r['email']): ?><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>
<?php p_pied();
