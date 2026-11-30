<?php
/**
 * lib_contenus.php — Moteur générique de gestion de contenus éditoriaux
 * (actualités, démarches, documents). Un seul schéma pilote les tables,
 * les formulaires du back-office et l'API publique.
 */
declare(strict_types=1);

/** Définition des ressources : champs = [nom, libellé, type, requis, options] */
function ressources(): array {
    return [
        'actualites' => [
            'label' => 'Actualités', 'singulier' => 'actualité', 'icone' => '📰',
            'champs' => [
                ['titre', 'Titre', 'text', true, null],
                ['categorie', 'Catégorie', 'select', true, ['Communiqué','Chantier','Agenda','Nomination','Partenariat']],
                ['date_pub', 'Date de publication', 'date', true, null],
                ['chapo', 'Chapô (résumé)', 'textarea', false, null],
                ['corps', "Corps de l'article", 'textarea', false, null],
                ['image_url', 'Photo de l’actualité', 'image', false, null],
                ['statut', 'Statut', 'select', true, ['publie'=>'Publié','brouillon'=>'Brouillon']],
            ],
            'liste' => ['titre','categorie','date_pub','statut'],
            'tri' => 'date_pub DESC, id DESC',
        ],
        'demarches' => [
            'label' => 'Démarches', 'singulier' => 'démarche', 'icone' => '🗂️',
            'champs' => [
                ['titre', 'Intitulé de la démarche', 'text', true, null],
                ['public_cible', 'Public concerné', 'text', false, null],
                ['pieces', 'Pièces à fournir', 'textarea', false, null],
                ['cout', 'Coût', 'text', false, null],
                ['delai', 'Délai', 'text', false, null],
                ['en_ligne', 'Réalisable en ligne', 'checkbox', false, null],
                ['description', 'Description', 'textarea', false, null],
                ['statut', 'Statut', 'select', true, ['publie'=>'Publié','brouillon'=>'Brouillon']],
            ],
            'liste' => ['titre','public_cible','delai','statut'],
            'tri' => 'titre ASC',
        ],
        'documents' => [
            'label' => 'Documents & textes', 'singulier' => 'document', 'icone' => '📄',
            'champs' => [
                ['titre', 'Titre', 'text', true, null],
                ['type_doc', 'Type', 'select', true, ['Communiqué','Loi','Décret','Arrêté','Rapport','Guide',"Appel d'offres"]],
                ['annee', 'Année', 'number', false, null],
                ['date_limite', 'Date limite de soumission (appels d’offres)', 'date', false, null],
                ['url', 'Fichier (PDF / communiqué)', 'fichier', false, null],
                ['mots_cles', 'Mots-clés', 'text', false, null],
                ['description', 'Description', 'textarea', false, null],
                ['statut', 'Statut', 'select', true, ['publie'=>'Publié','brouillon'=>'Brouillon']],
            ],
            'liste' => ['titre','type_doc','annee','statut'],
            'tri' => 'annee DESC, titre ASC',
        ],
        'alertes' => [
            'label' => 'Alertes / Info trafic', 'singulier' => 'alerte', 'icone' => '📣',
            'champs' => [
                ['message', 'Message affiché', 'textarea', true, null],
                ['niveau', 'Niveau', 'select', true, ['info'=>'Information','travaux'=>'Travaux / déviation','urgent'=>'Urgent']],
                ['lien', 'Lien (facultatif)', 'url', false, null],
                ['date_debut', "Début d'affichage", 'date', true, null],
                ['date_fin', "Fin d'affichage", 'date', true, null],
                ['statut', 'Statut', 'select', true, ['publie'=>'Active','brouillon'=>'Inactive']],
            ],
            'liste' => ['message','niveau','date_debut','date_fin','statut'],
            'tri' => 'date_debut DESC, id DESC',
        ],
        'verifications' => [
            'label' => 'Vrai ou faux', 'singulier' => 'vérification', 'icone' => '✅',
            'champs' => [
                ['affirmation', 'Affirmation vérifiée', 'textarea', true, null],
                ['verdict', 'Verdict', 'select', true, ['vrai'=>'Vrai','faux'=>'Faux','trompeur'=>'Trompeur']],
                ['reponse', 'Réponse officielle', 'textarea', true, null],
                ['code', 'Code de vérification', 'text', false, null],
                ['date_pub', 'Date', 'date', true, null],
                ['statut', 'Statut', 'select', true, ['publie'=>'Publié','brouillon'=>'Brouillon']],
            ],
            'liste' => ['affirmation','verdict','date_pub','statut'],
            'tri' => 'date_pub DESC, id DESC',
        ],
        'regions' => [
            'label' => 'Régions (DRI)', 'singulier' => 'région', 'icone' => '📍',
            'champs' => [
                ['nom', 'Région', 'text', true, null],
                ['chef_lieu', 'Chef-lieu', 'text', false, null],
                ['directeur', 'Directeur régional', 'text', false, null],
                ['telephone', 'Téléphone', 'text', false, null],
                ['email', 'Adresse e-mail', 'text', false, null],
                ['investissement_md', 'Investissement (Md FCFA)', 'number', false, null],
                ['km_suivis', 'Réseau suivi (km)', 'number', false, null],
                ['ordre', 'Ordre d’affichage', 'number', false, null],
                ['statut', 'Statut', 'select', true, ['publie'=>'Publié','brouillon'=>'Masqué']],
            ],
            'liste' => ['nom','chef_lieu','directeur','statut'],
            'tri' => 'ordre ASC, nom ASC',
        ],
        'structures' => [
            'label' => 'Organigramme', 'singulier' => 'structure', 'icone' => '🏛️',
            'champs' => [
                ['sigle', 'Sigle', 'text', true, null],
                ['nom', 'Dénomination', 'text', true, null],
                ['programme', 'Programme / rattachement', 'select', true, ['direction'=>'Cabinet / Secrétariat général','1581'=>'Pilotage & coordination','2172'=>'Routes & rail','2174'=>'Social & administratif','2171'=>'Portuaire & aéroportuaire','2132'=>'Équité territoriale']],
                ['description', 'Sous-titre', 'text', false, null],
                ['mission', 'Missions', 'textarea', false, null],
                ['responsable', 'Responsable', 'text', false, null],
                ['ordre', 'Ordre d’affichage', 'number', false, null],
                ['statut', 'Statut', 'select', true, ['publie'=>'Publié','brouillon'=>'Masqué']],
            ],
            'liste' => ['sigle','nom','programme','statut'],
            'tri' => 'ordre ASC, id ASC',
        ],
        'programmes' => [
            'label' => 'Budget (programmes)', 'singulier' => 'ligne budgétaire', 'icone' => '💰',
            'champs' => [
                ['libelle', 'Libellé du programme', 'text', true, null],
                ['budget_md', 'Budget (Md FCFA)', 'decimal', true, null],
                ['couleur', 'Couleur (hex)', 'text', false, null],
                ['ordre', 'Ordre d’affichage', 'number', false, null],
                ['statut', 'Statut', 'select', true, ['publie'=>'Publié','brouillon'=>'Masqué']],
            ],
            'liste' => ['libelle','budget_md','statut'],
            'tri' => 'ordre ASC, budget_md DESC',
        ],
    ];
}

function ressource(string $t): ?array { return ressources()[$t] ?? null; }

/** Type SQL d'un champ selon son type de formulaire */
function _sql_type(string $type): string {
    return match ($type) {
        'textarea' => 'TEXT',
        'date'     => 'DATE DEFAULT NULL',
        'number'   => 'INT DEFAULT NULL',
        'decimal'  => 'DECIMAL(14,2) DEFAULT NULL',
        'checkbox' => 'TINYINT(1) NOT NULL DEFAULT 0',
        default    => 'VARCHAR(255) DEFAULT NULL',
    };
}

/** Crée les tables de contenus (idempotent) et insère des exemples au premier lancement */
function contenus_installer(PDO $pdo): void {
    foreach (ressources() as $t => $r) {
        $cols = [];
        foreach ($r['champs'] as [$nom,, $type]) $cols[] = "`$nom` " . _sql_type($type);
        $pdo->exec("CREATE TABLE IF NOT EXISTS `$t` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            " . implode(",\n", $cols) . ",
            cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            maj_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // Auto-migration : ajoute les colonnes manquantes si un champ a été ajouté au schéma.
        // Exécutée automatiquement : la signature du schéma (schema_signature() dans app.php)
        // inclut une empreinte de ressources(), donc toute modification ici relance installer().
        if (function_exists('ensure_column')) {
            foreach ($r['champs'] as [$nom,, $type]) ensure_column($pdo, $t, $nom, _sql_type($type));
        }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM actualites")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO actualites (titre,categorie,date_pub,chapo,corps,statut) VALUES (?,?,?,?,?, 'publie')");
        $st->execute(["100 km de l'autoroute Mbour–Fatick–Kaolack mis en circulation",'Communiqué','2026-11-24',
            "Le tronçon désenclave le centre du pays et le corridor vers le sud.","Le Ministère des Infrastructures a procédé à la mise en circulation de 100 km d'autoroute reliant Mbour, Fatick et Kaolack, au titre du programme 2172."]);
        $st->execute(["Pont de Rosso : l'ouvrage franchit 60 % d'avancement",'Chantier','2026-11-15',
            "Le pont transfrontalier sur le fleuve Sénégal progresse conformément au calendrier.","Les travaux du pont de Rosso, reliant le Sénégal à la Mauritanie, ont dépassé 60 % d'avancement physique."]);
        $st->execute(["Lancement des travaux de l'aéroport de Saint-Louis",'Agenda','2026-11-02',
            "Une plateforme modernisée pour le nord du pays, attendue en 2027.","Le ministère a procédé au lancement officiel des travaux de modernisation de l'aéroport de Saint-Louis."]);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM demarches")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO demarches (titre,public_cible,pieces,cout,delai,en_ligne,description,statut) VALUES (?,?,?,?,?,?,?, 'publie')");
        $st->execute(["Agrément d'entreprise BTP","Entreprises","Registre de commerce, attestation fiscale, références, statuts, pièce du gérant","Gratuit","30 jours",1,"Agrément requis pour soumissionner aux marchés de travaux publics.",]);
        $st->execute(["Autorisation d'occupation du domaine routier","Particuliers · Entreprises","Demande motivée, plan de situation, pièce d'identité, justificatif","Variable","15 jours",0,"Autorisation d'occuper temporairement l'emprise du domaine public routier.",]);
        $st->execute(["Demande d'accès à l'information","Tout citoyen","Formulaire de demande","Gratuit","Délai légal",1,"Au titre de la loi n° 2025-15 relative à l'accès à l'information.",]);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO documents (titre,type_doc,annee,url,mots_cles,description,statut) VALUES (?,?,?,?,?,?, 'publie')");
        $st->execute(["Loi n° 2025-15 relative à l'accès à l'information",'Loi',2025,'','transparence, redevabilité, information',"Cadre légal de l'accès des citoyens à l'information publique."]);
        $st->execute(["Rapport d'activité du secteur des infrastructures 2026",'Rapport',2026,'','bilan, routes, ponts, budget',"Bilan annuel des réalisations du ministère."]);
        $st->execute(["Guide du soumissionnaire aux marchés de travaux",'Guide',2026,'',"marchés publics, appels d'offres, BTP","Procédure et pièces pour répondre aux appels d'offres."]);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM alertes")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO alertes (message,niveau,lien,date_debut,date_fin,statut) VALUES (?,?,?,?,?, 'publie')");
        $st->execute(["Déviation sur la RN1 à hauteur de Sébikotane du 2 au 9 décembre — itinéraire conseillé par Pout.",'travaux','','2026-12-02','2026-12-09']);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM verifications")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO verifications (affirmation,verdict,reponse,code,date_pub,statut) VALUES (?,?,?,?,?, 'publie')");
        $st->execute(["« Des radars automatiques vont être installés sur l'autoroute. »",'faux',"Aucune installation de radars n'a été décidée ni annoncée par le ministère. Information infondée relayée sur les réseaux sociaux.",'MI-VF-2026-071','2026-07-18']);
        $st->execute(["« L'aéroport de Ziguinchor a rouvert au trafic commercial. »",'vrai',"Confirmé : la plateforme a été remise en service en 2026 après travaux de réhabilitation.",'MI-VF-2026-066','2026-07-05']);
        $st->execute(["« Le péage de l'autoroute Mbour–Kaolack passe à 5 000 FCFA. »",'faux',"Le tarif évoqué est erroné. La grille tarifaire officielle est publiée dans la rubrique Démarches et n'a pas été modifiée.",'MI-VF-2026-103','2026-11-03']);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM regions")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO regions (nom,chef_lieu,investissement_md,km_suivis,ordre,statut) VALUES (?,?,?,?,?, 'publie')");
        foreach ([
            ['Dakar','Dakar',168,62],['Thiès','Thiès',96,140],['Diourbel','Diourbel',34,85],
            ['Fatick','Fatick',118,160],['Kaolack','Kaolack',52,95],['Kaffrine','Kaffrine',29,110],
            ['Louga','Louga',41,130],['Saint-Louis','Saint-Louis',132,175],['Matam','Matam / Ourossogui',58,120],
            ['Tambacounda','Tambacounda',47,210],['Kédougou','Kédougou',22,90],['Kolda','Kolda',31,115],
            ['Sédhiou','Sédhiou',19,78],['Ziguinchor','Ziguinchor',88,96],
        ] as $i => $r) { $st->execute([$r[0],$r[1],$r[2],$r[3],$i+1]); }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM structures")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO structures (sigle,nom,programme,description,mission,responsable,ordre,statut) VALUES (?,?,?,?,?,?,?, 'publie')");
        foreach ([
            ['CAB','Cabinet du Ministre','direction','Impulsion et coordination politique',"Assiste le Ministre dans la définition et l'impulsion de la politique des infrastructures.",'Le Directeur de Cabinet'],
            ['SG','Secrétariat général','direction','Coordination administrative',"Coordonne l'action des directions et agences et assure la continuité administrative du ministère.",'Le Secrétaire général'],
            ['DAGE','Administration générale & Équipement','1581','Budget, moyens, patrimoine',"Gère les ressources humaines, financières et matérielles du ministère.",'Le Directeur'],
            ['DSSI',"Statistiques & Système d'Information",'1581','Données, numérique, ce portail',"Produit les statistiques du secteur, pilote la transformation numérique et le présent portail.",'Le Directeur'],
            ['DPSP','Planification & Suivi des Projets','1581','Programmation, suivi-évaluation',"Planifie, programme et suit l'exécution physique et financière des projets.",'Le Directeur'],
            ['DQHSE','Qualité, Hygiène, Sécurité, Environnement','1581','Normes et conformité',"Veille au respect des normes de qualité, de sécurité et d'environnement sur les chantiers.",'Le Directeur'],
            ['DRI','Directions régionales (×14)','1581','Relais dans les 14 régions',"Représentent le ministère dans chaque région, suivent les chantiers de proximité et traitent les signalements.",'Les Directeurs régionaux'],
            ['DGIRD','Infrastructures routières & Désenclavement','2172','Routes, autoroutes, pistes',"Conçoit et met en œuvre la politique routière et de désenclavement du territoire.",'Le Directeur général'],
            ['DIF','Infrastructures ferroviaires','2172','Réseau ferré',"Développe et réhabilite les infrastructures ferroviaires nationales.",'Le Directeur'],
            ['AGEROUTE','Agence des travaux et de gestion des routes','2172',"Agence · maître d'ouvrage délégué","Maître d'ouvrage délégué pour la construction et l'entretien du réseau routier classé.",'Le Directeur général'],
            ['FERA',"Fonds d'entretien routier autonome",'2172','Agence · financement entretien',"Mobilise et gère les ressources dédiées à l'entretien routier.",'Le Directeur général'],
            ['LNR-BTP','Laboratoire national de référence BTP','2172','Agence · contrôle qualité',"Réalise les essais géotechniques et le contrôle qualité des ouvrages.",'Le Directeur'],
            ['CFPTP','Centre de formation aux travaux publics','2172','Agence · métiers & formation',"Forme les techniciens et ouvriers des travaux publics.",'Le Directeur'],
            ['DGC','Direction générale des Constructions','2174','Hôpitaux, écoles, tribunaux, stades…',"Pilote, via ses six directions, les bâtiments de justice, d'éducation, de santé et de sport.",'Le Directeur général'],
            ['ACBEP','Agence de construction des bâtiments publics','2174','Agence · maîtrise d\'ouvrage déléguée',"Maître d'ouvrage délégué pour les grands bâtiments de l'État.",'Le Directeur général'],
            ['DIP','Infrastructures portuaires','2171','Ports et infrastructures maritimes',"Développe les infrastructures portuaires et maritimes.",'Le Directeur'],
            ['DIA','Infrastructures aéroportuaires','2171','Aéroports et aérodromes',"Construit et modernise les plateformes aéroportuaires du pays.",'Le Directeur'],
            ['PUDC',"Programme d'urgence de développement communautaire",'2132','Programme · pistes, eau, électricité rurales',"Réalise des infrastructures de base en milieu rural (pistes, hydraulique, électrification).",'Le Coordonnateur national'],
            ['PUMA','Programme de modernisation des territoires frontaliers','2132','Programme · zones frontalières',"Équipe les territoires frontaliers et périphériques en infrastructures.",'Le Coordonnateur national'],
            ['PROMOVILLES','Programme de modernisation des villes','2132','Programme · voirie urbaine',"Modernise la voirie, l'assainissement et l'éclairage des villes.",'Le Coordonnateur national'],
        ] as $i => $r) { $st->execute([$r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$i+1]); }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM programmes")->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO programmes (libelle,budget_md,couleur,ordre,statut) VALUES (?,?,?,?, 'publie')");
        foreach ([
            ['Routes & rail (2172)',349.21,'#0B6B3A'],
            ['Social & administratif (2174)',183.76,'#C2622A'],
            ['Équité territoriale (2132)',64.72,'#4B6A86'],
            ['Portuaire & aéroportuaire (2171)',2.42,'#E08A3C'],
            ['Pilotage & coordination (1581)',1.16,'#8AA194'],
        ] as $i => $r) { $st->execute([$r[0],$r[1],$r[2],$i+1]); }
    }
}

/** Nettoyage d'une valeur de formulaire selon son type */
function contenu_nettoyer(string $type, $v) {
    $v = is_string($v) ? trim($v) : $v;
    return match ($type) {
        'checkbox' => !empty($v) ? 1 : 0,
        'number'   => ($v === '' || $v === null) ? null : (int)$v,
        'decimal'  => ($v === '' || $v === null || !is_numeric($v)) ? null : round((float)$v, 2),
        'date'     => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) ? $v : null,
        'textarea' => ($v === '') ? null : mb_substr((string)$v, 0, 20000),
        'url'      => (mb_strlen((string)$v) > 255) ? null : url_sure((string)$v),
        default    => ($v === '') ? null : mb_substr((string)$v, 0, 255),
    };
}
