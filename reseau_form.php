<?php
require_once __DIR__ . '/config.php';
require_role(['admin','gestionnaire']);

$a = ['id'=>0,'numero'=>'','nom'=>'','etat'=>'ouvert','trace'=>'','longueur_km'=>'','commentaire'=>''];
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $st = db()->prepare("SELECT * FROM reseau WHERE id=?"); $st->execute([$id]);
    $row = $st->fetch();
    if ($row) $a = $row;
}
$title = $a['id'] ? 'Modifier un axe' : 'Nouvel axe du réseau';
require __DIR__ . '/header.php';
?>
<div style="display:flex;align-items:center;gap:12px;margin-bottom:18px">
  <a class="btn btn-o" href="<?= APP_BASE ?>/reseau.php">← Réseau</a>
  <h1><?= e($title) ?></h1>
</div>

<form method="post" action="<?= APP_BASE ?>/reseau_save.php" class="card" style="padding:22px;max-width:860px">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">

  <div class="grid2">
    <div><label>Numéro de l'axe</label><input name="numero" value="<?= e((string)$a['numero']) ?>" placeholder="RN1, RN2, A1…"></div>
    <div><label>État</label>
      <select name="etat">
        <?php foreach (ETATS_RESEAU as $k=>$lib): ?>
          <option value="<?= e($k) ?>" <?= $a['etat']===$k?'selected':'' ?>><?= e($lib) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <label>Dénomination</label>
  <input name="nom" value="<?= e((string)$a['nom']) ?>" placeholder="Dakar – Thiès – Kaolack…" required>

  <link rel="stylesheet" href="<?= APP_BASE ?>/assets/leaflet/leaflet.css">
  <label style="margin-top:16px">Tracé de l'axe</label>
  <p class="muted" style="font-size:.84rem;margin:0 0 8px">Cliquez sur la carte pour tracer l'itinéraire de l'axe, point par point. La longueur se calcule automatiquement.</p>
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px">
    <button type="button" class="btn btn-o" id="btnUndo">↶ Annuler le dernier point</button>
    <button type="button" class="btn btn-o" id="btnClear">Effacer le tracé</button>
  </div>
  <div id="pickmap" style="height:340px;border:1px solid var(--line);border-radius:10px;overflow:hidden"></div>
  <p id="geoInfo" class="muted" style="font-size:.84rem;margin:8px 0 0"></p>
  <div class="grid2" style="margin-top:6px">
    <div><label>Longueur (km)</label><input name="longueur_km" id="f_len" type="number" step="0.01" min="0" value="<?= e((string)$a['longueur_km']) ?>" placeholder="auto"></div>
    <div></div>
  </div>
  <input type="hidden" name="trace" id="f_trace" value='<?= e((string)$a['trace']) ?>'>

  <label style="margin-top:16px">Commentaire (affiché au public)</label>
  <textarea name="commentaire" rows="2" placeholder="Ex. Travaux entre X et Y : ralentissements."><?= e((string)$a['commentaire']) ?></textarea>

  <div style="margin-top:20px;display:flex;gap:10px">
    <button class="btn btn-pri" type="submit">Enregistrer</button>
    <a class="btn btn-o" href="<?= APP_BASE ?>/reseau.php">Annuler</a>
  </div>
</form>

<script src="<?= APP_BASE ?>/assets/leaflet/leaflet.js"></script>
<script>
(function(){
  var info=document.getElementById('geoInfo');
  if(!window.L){ info.textContent="Carte indisponible (bibliothèque non chargée)."; return; }
  var lenEl=document.getElementById('f_len'), trEl=document.getElementById('f_trace');
  var map=L.map('pickmap',{scrollWheelZoom:true}).setView([14.4,-14.6],6);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(map);
  setTimeout(function(){ map.invalidateSize(); },200);
  var verts=[], line=null, vmarks=[];
  function hav(a,b){var R=6371,r=Math.PI/180,dLat=(b[0]-a[0])*r,dLng=(b[1]-a[1])*r,
    s=Math.sin(dLat/2)*Math.sin(dLat/2)+Math.cos(a[0]*r)*Math.cos(b[0]*r)*Math.sin(dLng/2)*Math.sin(dLng/2);
    return 2*R*Math.asin(Math.sqrt(s));}
  function lenKm(){var t=0;for(var i=1;i<verts.length;i++)t+=hav(verts[i-1],verts[i]);return t;}
  function draw(){
    if(line) map.removeLayer(line);
    vmarks.forEach(function(m){map.removeLayer(m);}); vmarks=[];
    if(verts.length){ line=L.polyline(verts,{color:'#0B6B3A',weight:5,opacity:.9}).addTo(map);
      verts.forEach(function(v){vmarks.push(L.circleMarker(v,{radius:5,color:'#fff',weight:2,fillColor:'#C2622A',fillOpacity:1}).addTo(map));}); }
    if(verts.length>=2){ trEl.value=JSON.stringify(verts.map(function(v){return [+v[0].toFixed(5),+v[1].toFixed(5)];}));
      var L2=lenKm(); lenEl.value=L2.toFixed(2); info.textContent=verts.length+" points · "+L2.toFixed(1)+" km"; }
    else { trEl.value=''; info.textContent=verts.length?"Ajoutez un 2e point.":"Cliquez pour tracer l'axe."; }
  }
  map.on('click',function(e){ verts.push([e.latlng.lat,e.latlng.lng]); draw(); });
  document.getElementById('btnUndo').onclick=function(){ if(verts.length){ verts.pop(); draw(); } };
  document.getElementById('btnClear').onclick=function(){ verts=[]; draw(); lenEl.value=''; };
  (function load(){
    var tr=(trEl.value||'').trim();
    if(tr){ try{ var arr=JSON.parse(tr); if(Array.isArray(arr)&&arr.length){ verts=arr.map(function(v){return [+v[0],+v[1]];}); draw(); map.fitBounds(L.polyline(verts).getBounds(),{padding:[30,30]}); return; } }catch(e){} }
    info.textContent="Cliquez pour tracer l'axe.";
  })();
})();
</script>
<?php require __DIR__ . '/footer.php';
