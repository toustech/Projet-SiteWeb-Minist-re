<?php
require_once __DIR__ . '/config.php';
require_role(['admin','gestionnaire']);

$id = (int)($_GET['id'] ?? 0);
$p = ['id'=>0,'intitule'=>'','secteur'=>'route','region'=>'Dakar','localisation'=>'','latitude'=>'','longitude'=>'',
      'mo_delegue'=>'','entreprise'=>'','cout_fcfa'=>'','cout_texte'=>'','bailleurs'=>'','date_demarrage'=>'','date_livraison'=>'',
      'avancement_physique'=>0,'avancement_financier'=>0,'statut'=>'planifie','description'=>'','doc_url'=>'',
      'trace'=>'','longueur_km'=>''];
$hist = [];
if ($id) {
    $st = db()->prepare("SELECT * FROM projets WHERE id=?"); $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) { http_response_code(404); exit('Projet introuvable.'); }
    $h = db()->prepare("SELECT * FROM historique WHERE projet_id=? ORDER BY le DESC LIMIT 20");
    $h->execute([$id]); $hist = $h->fetchAll();
}
$title = $id ? 'Modifier un projet' : 'Nouveau projet';
require __DIR__ . '/header.php';
?>
<div style="margin-bottom:16px"><a href="<?= APP_BASE ?>/index.php" class="muted">← Retour à la liste</a></div>
<h1><?= $id ? 'Modifier la fiche' : 'Nouvelle fiche projet' ?></h1>

<div style="display:grid;grid-template-columns:1fr 320px;gap:22px;margin-top:18px;align-items:start">
<form class="card" style="padding:24px" method="post" action="<?= APP_BASE ?>/projet_save.php">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

  <label for="intitule">Intitulé du projet *</label>
  <input id="intitule" name="intitule" maxlength="200" required value="<?= e($p['intitule']) ?>">

  <div class="grid3">
    <div><label>Secteur *</label><select name="secteur">
      <?php foreach (SECTEURS as $k=>$v): ?><option value="<?= $k ?>"<?= $p['secteur']===$k?' selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div><label>Région *</label><select name="region">
      <?php foreach (REGIONS as $r): ?><option value="<?= e($r) ?>"<?= $p['region']===$r?' selected':'' ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
    <div><label>Statut *</label><select name="statut">
      <?php foreach (STATUTS as $k=>$v): ?><option value="<?= $k ?>"<?= $p['statut']===$k?' selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  </div>

  <label>Localisation (texte)</label>
  <input name="localisation" maxlength="200" value="<?= e($p['localisation']) ?>" placeholder="Ex. : Rosso, traversée du fleuve">

  <link rel="stylesheet" href="<?= APP_BASE ?>/assets/leaflet/leaflet.css">
  <label>Localisation géographique</label>
  <p class="muted" style="font-size:.84rem;margin:0 0 8px">Pour un ouvrage ponctuel (pont, port, bâtiment…), placez un point. Pour une route, tracez l'itinéraire : la longueur se calcule automatiquement et le site colorera la portion réalisée selon l'avancement.</p>
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px">
    <button type="button" class="btn btn-o" id="btnPoint"><?= icone_svg('point') ?> Placer le point</button>
    <button type="button" class="btn btn-o" id="btnRoute"><?= icone_svg('route') ?> Tracer la route</button>
    <button type="button" class="btn btn-o" id="btnUndo">↶ Annuler le dernier point</button>
    <button type="button" class="btn btn-o" id="btnClear">Effacer</button>
    <button type="button" class="btn btn-o" id="btnGPS"><?= icone_svg('gps') ?> Ma position (GPS)</button>
  </div>
  <div id="pickmap" style="height:330px;border:1px solid var(--line);border-radius:10px;overflow:hidden"></div>
  <p id="geoInfo" class="muted" style="font-size:.84rem;margin:8px 0 0"></p>
  <div class="grid3" style="margin-top:6px">
    <div><label>Latitude</label><input name="latitude" id="f_lat" value="<?= e((string)$p['latitude']) ?>" placeholder="14.6937"></div>
    <div><label>Longitude</label><input name="longitude" id="f_lng" value="<?= e((string)$p['longitude']) ?>" placeholder="-17.4441"></div>
    <div><label>Longueur (km)</label><input name="longueur_km" id="f_len" type="number" step="0.01" min="0" value="<?= e((string)$p['longueur_km']) ?>" placeholder="auto"></div>
  </div>
  <input type="hidden" name="trace" id="f_trace" value='<?= e((string)$p['trace']) ?>'>

  <div class="grid2">
    <div><label>Maître d'ouvrage délégué</label><input name="mo_delegue" maxlength="120" value="<?= e($p['mo_delegue']) ?>" placeholder="AGEROUTE, DGC…"></div>
    <div><label>Entreprise titulaire</label><input name="entreprise" maxlength="160" value="<?= e($p['entreprise']) ?>"></div>
  </div>

  <div class="grid2">
    <div><label>Coût (FCFA, chiffre)</label><input name="cout_fcfa" type="number" min="0" step="1" value="<?= e((string)$p['cout_fcfa']) ?>" placeholder="540000000000"></div>
    <div><label>Coût (affichage libre)</label><input name="cout_texte" maxlength="80" value="<?= e($p['cout_texte']) ?>" placeholder="≈ 540 Md"></div>
  </div>

  <label>Bailleurs / financement</label>
  <input name="bailleurs" maxlength="200" value="<?= e($p['bailleurs']) ?>" placeholder="État · BOAD · BAD">

  <div class="grid2">
    <div><label>Date de démarrage</label><input name="date_demarrage" type="date" value="<?= e((string)$p['date_demarrage']) ?>"></div>
    <div><label>Livraison prévue</label><input name="date_livraison" type="date" value="<?= e((string)$p['date_livraison']) ?>"></div>
  </div>

  <div class="grid2">
    <div><label>Avancement physique (%)</label><input name="avancement_physique" type="number" min="0" max="100" value="<?= (int)$p['avancement_physique'] ?>"></div>
    <div><label>Avancement financier (%)</label><input name="avancement_financier" type="number" min="0" max="100" value="<?= (int)$p['avancement_financier'] ?>"></div>
  </div>

  <label>Description</label>
  <textarea name="description" rows="4"><?= e($p['description']) ?></textarea>

  <label>Lien document (étude d'impact, convention…)</label>
  <input name="doc_url" maxlength="255" value="<?= e($p['doc_url']) ?>" placeholder="https://…">

  <?php if ($id): ?>
  <label>Source / note de cette mise à jour</label>
  <input name="maj_source" maxlength="120" placeholder="Ex. : rapport de chantier DPSP du 15/11">
  <?php endif; ?>

  <div style="margin-top:22px;display:flex;gap:10px">
    <button class="btn btn-pri" type="submit"><?= $id ? 'Enregistrer les modifications' : 'Créer la fiche' ?></button>
    <a class="btn btn-o" href="<?= APP_BASE ?>/index.php">Annuler</a>
  </div>
</form>

<aside>
  <div class="card" style="padding:18px">
    <b>Historique</b>
    <?php if (!$id): ?>
      <p class="muted" style="font-size:.86rem;margin:10px 0 0">L'historique des mises à jour apparaîtra ici après la création (date et source de chaque modification — CDC §6.3).</p>
    <?php elseif (!$hist): ?>
      <p class="muted" style="font-size:.86rem;margin:10px 0 0">Aucune modification enregistrée pour l'instant.</p>
    <?php else: ?>
      <ul style="list-style:none;padding:0;margin:12px 0 0;font-size:.85rem">
        <?php foreach ($hist as $h): ?>
        <li style="padding:9px 0;border-bottom:1px solid var(--line)">
          <b><?= e($h['action']) ?></b> <span class="muted">· <?= e(date_fr($h['le'], true)) ?></span><br>
          <?php if ($h['resume']): ?><span class="muted"><?= e($h['resume']) ?></span><br><?php endif; ?>
          <?php if ($h['source']): ?><span class="muted" style="font-size:.78rem">Source : <?= e($h['source']) ?></span> <?php endif; ?>
          <span class="muted" style="font-size:.78rem"><?= e($h['par_user']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</aside>
</div>

<script src="<?= APP_BASE ?>/assets/leaflet/leaflet.js"></script>
<script>
(function(){
  var info=document.getElementById('geoInfo');
  if(!window.L){ info.textContent="Carte indisponible (bibliothèque non chargée)."; return; }
  var LINEAR=['route','autoroute','rail','piste'];
  var latEl=document.getElementById('f_lat'), lngEl=document.getElementById('f_lng'),
      lenEl=document.getElementById('f_len'), trEl=document.getElementById('f_trace'),
      secEl=document.querySelector('[name=secteur]');
  var map=L.map('pickmap',{scrollWheelZoom:true}).setView([14.6,-14.6],6);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(map);
  setTimeout(function(){ map.invalidateSize(); }, 200);

  var mode='point', pt=null, verts=[], line=null, vmarks=[];

  function hav(a,b){ var R=6371, r=Math.PI/180,
    dLat=(b[0]-a[0])*r, dLng=(b[1]-a[1])*r,
    s=Math.sin(dLat/2)*Math.sin(dLat/2)+Math.cos(a[0]*r)*Math.cos(b[0]*r)*Math.sin(dLng/2)*Math.sin(dLng/2);
    return 2*R*Math.asin(Math.sqrt(s)); }
  function lenKm(){ var t=0; for(var i=1;i<verts.length;i++) t+=hav(verts[i-1],verts[i]); return t; }

  function writePoint(la,lo){ latEl.value=(+la).toFixed(6); lngEl.value=(+lo).toFixed(6);
    trEl.value=''; lenEl.value=''; info.textContent="Point : "+latEl.value+", "+lngEl.value; }
  function setPoint(latlng){ if(pt) map.removeLayer(pt);
    pt=L.marker(latlng,{draggable:true}).addTo(map);
    pt.on('dragend',function(){ var q=pt.getLatLng(); writePoint(q.lat,q.lng); });
    writePoint(latlng.lat,latlng.lng); }

  function drawRoute(){
    if(line) map.removeLayer(line);
    vmarks.forEach(function(m){ map.removeLayer(m); }); vmarks=[];
    if(verts.length){
      line=L.polyline(verts,{color:'#0B6B3A',weight:5,opacity:.9}).addTo(map);
      verts.forEach(function(v){ vmarks.push(L.circleMarker(v,{radius:5,color:'#fff',weight:2,fillColor:'#C2622A',fillOpacity:1}).addTo(map)); });
    }
    if(verts.length>=2){
      trEl.value=JSON.stringify(verts.map(function(v){ return [+v[0].toFixed(5),+v[1].toFixed(5)]; }));
      var L2=lenKm(); lenEl.value=L2.toFixed(2);
      var mid=verts[Math.floor(verts.length/2)];
      latEl.value=mid[0].toFixed(6); lngEl.value=mid[1].toFixed(6);
      info.textContent=verts.length+" points · "+L2.toFixed(1)+" km";
    } else { trEl.value=''; lenEl.value='';
      info.textContent=verts.length? "Ajoutez un 2e point pour former la route." : "Mode route : cliquez pour tracer."; }
  }
  function clearRoute(){ verts=[]; if(line){ map.removeLayer(line); line=null; } vmarks.forEach(function(m){ map.removeLayer(m); }); vmarks=[]; }

  map.on('click',function(e){
    if(mode==='point'){ setPoint(e.latlng); }
    else { verts.push([e.latlng.lat,e.latlng.lng]); drawRoute(); }
  });

  document.getElementById('btnPoint').onclick=function(){ mode='point'; clearRoute(); info.textContent="Mode point : cliquez sur la carte pour placer le projet."; };
  document.getElementById('btnRoute').onclick=function(){ mode='route'; if(pt){ map.removeLayer(pt); pt=null; } info.textContent="Mode route : cliquez pour ajouter les points de l'itinéraire."; };
  document.getElementById('btnUndo').onclick=function(){ if(mode==='route'&&verts.length){ verts.pop(); drawRoute(); } };
  document.getElementById('btnClear').onclick=function(){ clearRoute(); if(pt){ map.removeLayer(pt); pt=null; } latEl.value=''; lngEl.value=''; lenEl.value=''; trEl.value=''; info.textContent="Effacé."; };
  document.getElementById('btnGPS').onclick=function(){
    if(!navigator.geolocation){ info.textContent="Géolocalisation non disponible sur cet appareil."; return; }
    info.textContent="Localisation en cours…";
    navigator.geolocation.getCurrentPosition(function(pos){
      var ll=[pos.coords.latitude,pos.coords.longitude]; map.setView(ll,14);
      if(mode==='point'){ setPoint(L.latLng(ll[0],ll[1])); } else { verts.push(ll); drawRoute(); }
    },function(){ info.textContent="Position GPS indisponible (autorisation refusée ?)."; });
  };
  secEl.addEventListener('change',function(){
    if(verts.length===0 && !pt){ mode=LINEAR.indexOf(secEl.value)>=0?'route':'point';
      info.textContent=mode==='route'?"Mode route activé pour ce secteur linéaire.":"Mode point activé."; }
  });

  // Chargement de l'existant
  (function load(){
    var tr=(trEl.value||'').trim();
    if(tr){ try{ var arr=JSON.parse(tr); if(Array.isArray(arr)&&arr.length){ mode='route'; verts=arr.map(function(v){ return [+v[0],+v[1]]; }); drawRoute(); map.fitBounds(L.polyline(verts).getBounds(),{padding:[30,30]}); return; } }catch(e){} }
    var la=parseFloat(latEl.value), lo=parseFloat(lngEl.value);
    if(!isNaN(la)&&!isNaN(lo)){ mode='point'; setPoint(L.latLng(la,lo)); map.setView([la,lo],11); return; }
    mode=LINEAR.indexOf(secEl.value)>=0?'route':'point';
    info.textContent=mode==='route'?"Mode route : cliquez pour tracer l'itinéraire.":"Mode point : cliquez pour placer le projet.";
  })();
})();
</script>
<?php require __DIR__ . '/footer.php';
