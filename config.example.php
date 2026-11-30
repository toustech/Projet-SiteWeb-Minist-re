<?php
/**
 * config.example.php — Modèle de configuration. Copiez-le en config.php (non versionné)
 * PHP 8.x / MySQL (MariaDB). Crée la base et les tables au premier lancement.
 *
 * Connexion par défaut : WampServer (root, sans mot de passe, 127.0.0.1:3306).
 * Pour la production, renseignez un utilisateur dédié à droits limités.
 */
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'mi_projets';
const DB_USER = 'root';
const DB_PASS = '';

const APP_NOM  = 'Suivi des projets — Ministère des Infrastructures';
const APP_BASE = '/mi-projets';

/* ── Imagerie satellite (optionnel — Sentinel-2 via Copernicus Data Space) ──
 * Pour activer les vues satellite « avant / après » :
 *   1. Créez un compte gratuit sur https://dataspace.copernicus.eu
 *   2. Dans le tableau de bord Sentinel Hub, créez un client OAuth
 *      (« User settings » → « OAuth clients » → « Create »).
 *   3. Collez l'identifiant et le secret ci-dessous. Laissez vide pour désactiver.
 */
const SENTINEL_CLIENT_ID     = '';
const SENTINEL_CLIENT_SECRET = '';
const SENTINEL_TOKEN_URL   = 'https://identity.dataspace.copernicus.eu/auth/realms/CDSE/protocol/openid-connect/token';
const SENTINEL_PROCESS_URL = 'https://sh.dataspace.copernicus.eu/api/v1/process';

/* ── Compte administrateur initial ──
 * Utilisé UNE SEULE FOIS, à la création de la base, si aucun utilisateur n'existe.
 * L'administrateur devra le changer dès sa première connexion. */
const ADMIN_MDP_INITIAL = '';   // À RENSEIGNER avant le premier lancement (10 caractères min.)

/* Plafond d'appels à l'API Sentinel Hub par jour (protection du quota) */
const SENTINEL_QUOTA_JOUR = 300;

require_once __DIR__ . '/app.php';
