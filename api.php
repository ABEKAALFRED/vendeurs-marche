<?php
/*
 * Vendeurs au marché : API PHP pour XAMPP (MySQL / MariaDB)
 *
 *   POST   api.php?action=login          se connecter (obligatoire pour tout le reste)
 *   POST   api.php?action=logout         se déconnecter
 *   GET    api.php?action=all            toutes les données
 *   POST   api.php?col=vendeurs          créer ou modifier (corps JSON avec "id")
 *   POST   api.php?col=config            enregistrer les réglages
 *   DELETE api.php?col=vendeurs&id=v01   supprimer
 *
 * Au premier appel, si la base n'existe pas, install.sql est exécuté
 * (création de la base, des tables et des données d'exemple).
 */

// Réglages de connexion : ceux de XAMPP par défaut
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'marche_vendeurs';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reply($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(string $msg, int $status = 400): void { reply(['error' => $msg], $status); }

/* Colonnes de chaque table : nom côté page => [colonne MySQL, type] */
const TABLES = [
    'etals' => [
        'id' => ['id', 's'], 'code' => ['code', 's'], 'zone' => ['zone', 's'],
        'surface' => ['surface', 'n'], 'tarif' => ['tarif', 'n'],
    ],
    'vendeurs' => [
        'id' => ['id', 's'], 'nom' => ['nom', 's'], 'telephone' => ['telephone', 's'],
        'carte' => ['carte', 's'], 'produit' => ['produit', 's'], 'etalId' => ['etal_id', 'null'],
        'debut' => ['debut', 'date'], 'statut' => ['statut', 's'], 'exemple' => ['exemple', 'b'],
    ],
    'paiements' => [
        'id' => ['id', 's'], 'vendeurId' => ['vendeur_id', 's'], 'date' => ['date', 'date'],
        'jours' => ['jours', 'n'], 'devise' => ['devise', 's'], 'montantDevise' => ['montant_devise', 'n'],
        'taux' => ['taux', 'n'], 'montant' => ['montant', 'n'], 'mode' => ['mode', 's'],
        'agent' => ['agent', 's'], 'recu' => ['recu', 's'], 'ts' => ['ts', 'i'],
    ],
    'controles' => [
        'id' => ['id', 's'], 'vendeurId' => ['vendeur_id', 's'], 'etal' => ['etal', 's'],
        'date' => ['date', 's'], 'resultat' => ['resultat', 's'], 'amende' => ['amende', 'n'],
        'note' => ['note', 's'], 'agent' => ['agent', 's'], 'situation' => ['situation', 's'],
    ],
    'config' => [
        'id' => ['id', 's'], 'nom' => ['nom', 's'], 'taux' => ['taux', 'n'],
        'tarif' => ['tarif', 'n'], 'ferme' => ['ferme', 'i'],
    ],
];

/* ---------- connexion, avec installation automatique ---------- */
function connect(): PDO {
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    try {
        return new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opt);
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? 0) !== 1049) {   // 1049 = base inconnue
            fail('Connexion à MySQL impossible. Démarrez MySQL dans le panneau XAMPP. (' . $e->getMessage() . ')', 500);
        }
    }
    $sqlFile = __DIR__ . '/install.sql';
    if (!is_readable($sqlFile)) fail('La base ' . DB_NAME . ' n’existe pas et install.sql est introuvable.', 500);
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $opt);
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($sqlFile));
    foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
        if (trim($stmt) !== '') $pdo->exec($stmt);
    }
    return $pdo;
}

/* ---------- conversions ---------- */
function toRow(string $col, array $in): array {
    $row = [];
    foreach (TABLES[$col] as $key => [$name, $type]) {
        if (!array_key_exists($key, $in)) {
            if ($type === 'b') $row[$name] = 0;       // case non cochée
            continue;
        }
        $v = $in[$key];
        switch ($type) {
            case 'n':    $row[$name] = is_numeric($v) ? (float)$v : 0; break;
            case 'i':    $row[$name] = is_numeric($v) ? (int)$v : 0; break;
            case 'b':    $row[$name] = $v ? 1 : 0; break;
            case 'null': $row[$name] = ($v === '' || $v === null) ? null : (string)$v; break;
            case 'date':
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v)) fail('Date invalide : ' . $v);
                $row[$name] = $v; break;
            default:     $row[$name] = mb_substr(trim((string)$v), 0, 2000);
        }
    }
    return $row;
}
function fromRow(string $col, array $row): array {
    $out = [];
    foreach (TABLES[$col] as $key => [$name, $type]) {
        if (!array_key_exists($name, $row)) continue;
        $v = $row[$name];
        if ($type === 'n') $v = (float)$v;
        elseif ($type === 'i') $v = (int)$v;
        elseif ($type === 'b') { if (!$v) continue; $v = true; }
        elseif ($type === 'null') $v = $v ?? '';
        else $v = $v ?? '';
        $out[$key] = $v;
    }
    return $out;
}

/* ---------- connexion des agents ---------- */
function openSession(): void {
    ini_set('session.use_strict_mode', '1');
    session_name('marche_session');
    session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
}
// Crée la table des comptes ; si elle est vide, y ajoute le compte de config.local.php
function prepareAccounts(PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS utilisateurs (
        identifiant  VARCHAR(60)  NOT NULL PRIMARY KEY,
        hash         VARCHAR(255) NOT NULL,
        echecs       INT          NOT NULL DEFAULT 0,
        bloque_jusqu DATETIME     NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    if ($pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn() > 0) return;
    $file = __DIR__ . '/config.local.php';
    if (!is_file($file)) fail('Aucun compte n’est défini : créez config.local.php (voir README.md).', 500);
    $account = require $file;
    $pdo->prepare('INSERT INTO utilisateurs (identifiant, hash) VALUES (?, ?)')
        ->execute([$account['identifiant'], $account['hash']]);
}
function login(PDO $pdo): void {
    $in = json_decode(file_get_contents('php://input'), true);
    $name = trim((string)($in['identifiant'] ?? ''));
    prepareAccounts($pdo);
    $q = $pdo->prepare('SELECT *, (bloque_jusqu > NOW()) AS bloque FROM utilisateurs WHERE identifiant = ?');
    $q->execute([$name]);
    $user = $q->fetch();
    if ($user && $user['bloque']) fail('Trop d’essais. Attendez une minute avant de recommencer.', 429);
    if (!$user || !password_verify((string)($in['motdepasse'] ?? ''), $user['hash'])) {
        // À partir de 5 échecs, le compte est bloqué une minute après chaque erreur
        $pdo->prepare('UPDATE utilisateurs SET echecs = echecs + 1,
            bloque_jusqu = IF(echecs >= 5, NOW() + INTERVAL 1 MINUTE, NULL) WHERE identifiant = ?')->execute([$name]);
        fail('Nom d’utilisateur ou mot de passe incorrect.', 403);
    }
    $pdo->prepare('UPDATE utilisateurs SET echecs = 0, bloque_jusqu = NULL WHERE identifiant = ?')->execute([$user['identifiant']]);
    session_regenerate_id(true);
    $_SESSION['identifiant'] = $user['identifiant'];
    reply(['ok' => true]);
}

/* ---------- requête ---------- */
try {
    openSession();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    $col = $_GET['col'] ?? '';

    if ($method === 'POST' && $action === 'logout') {
        $_SESSION = [];
        session_destroy();
        reply(['ok' => true]);
    }
    if ($method === 'POST' && $action === 'login') login(connect());
    if (empty($_SESSION['identifiant'])) fail('Connectez-vous pour continuer.', 401);
    session_write_close();

    $pdo = connect();

    if ($method === 'GET' && ($_GET['action'] ?? '') === 'all') {
        $out = [];
        foreach (['etals', 'vendeurs', 'paiements', 'controles'] as $t) {
            $out[$t] = array_map(fn($r) => fromRow($t, $r), $pdo->query("SELECT * FROM `$t`")->fetchAll());
        }
        $cfg = $pdo->query("SELECT * FROM config WHERE id = 'marche'")->fetch();
        if ($cfg) { $out['cfg'] = fromRow('config', $cfg); unset($out['cfg']['id']); }
        reply($out);
    }

    if (!isset(TABLES[$col])) fail('Table inconnue.');

    if ($method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true);
        if (!is_array($in)) fail('Données reçues illisibles.');
        if ($col === 'config') $in['id'] = 'marche';
        if (empty($in['id']) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string)$in['id'])) fail('Identifiant invalide.');
        $row = toRow($col, $in);
        $cols = array_keys($row);
        $sql = sprintf('INSERT INTO `%s` (%s) VALUES (%s) ON DUPLICATE KEY UPDATE %s', $col,
            implode(',', array_map(fn($c) => "`$c`", $cols)),
            implode(',', array_map(fn($c) => ":$c", $cols)),
            implode(',', array_map(fn($c) => "`$c` = VALUES(`$c`)", array_diff($cols, ['id']))));
        try {
            $pdo->prepare($sql)->execute($row);
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) fail('Ce code d’étal existe déjà.');
            throw $e;
        }
        reply(['ok' => true, 'id' => $row['id']]);
    }

    if ($method === 'DELETE') {
        $id = $_GET['id'] ?? '';
        $pdo->prepare("DELETE FROM `$col` WHERE id = ?")->execute([$id]);
        reply(['ok' => true]);
    }

    fail('Méthode non prise en charge.', 405);
} catch (Throwable $e) {
    fail('Erreur du serveur : ' . $e->getMessage(), 500);
}
