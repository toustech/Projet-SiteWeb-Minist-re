<?php
/* Pied de page commun du portail — inclus par p_pied() */
if (!function_exists('p_pied')) { http_response_code(404); exit; }
?>
</main>

<footer class="pied">
  <div class="conteneur pied-grille">
    <div>
      <div class="pied-marque">
        <img src="<?= APP_BASE ?>/assets/logo-mi.png" alt="" width="44" height="44">
        <b>Ministère des Infrastructures</b>
      </div>
      <p>République du Sénégal</p>
    </div>
    <div>
      <h2>Nous contacter</h2>
      <?php if ($v = p_param('contact_adresse')): ?><p><?= e($v) ?></p><?php endif; ?>
      <?php if ($v = p_param('contact_tel')): ?><p><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $v)) ?>"><?= e($v) ?></a></p><?php endif; ?>
      <?php if ($v = p_param('contact_email')): ?><p><a href="mailto:<?= e($v) ?>"><?= e($v) ?></a></p><?php endif; ?>
    </div>
    <div>
      <h2>Le site</h2>
      <ul class="pied-plan">
        <?php foreach (P_MENU as [$libelle, $cible]):
          foreach (is_string($cible) ? [$cible => $libelle] : $cible as $page => $lib): ?>
          <li><a href="<?= e(p_url($page)) ?>"><?= e($lib) ?></a></li>
        <?php endforeach; endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="pied-bas">
    <div class="conteneur">
      <span>© <?= date('Y') ?> Ministère des Infrastructures — République du Sénégal</span>
      <a href="<?= APP_BASE ?>/api.php">Données ouvertes</a>
    </div>
  </div>
</footer>
</body>
</html>
