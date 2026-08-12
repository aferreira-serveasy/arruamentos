<?php
declare(strict_types=1);

$verify_origin=false;

$allowed_origins = [
    'http://example.com',
    'http://www.example.com',
    'http://subdomain.example.com',
    // adicione outros subdomínios
];

// Obter a origem do request
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

// Validar
if (!in_array($origin, $allowed_origins) AND $verify_origin) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Acesso negado: origem não permitida']);
    exit;
}

// Se passou, devolve os headers CORS para o domínio permitido

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: " . ($origin ?? '*'));
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$dbHost = '127.0.0.1';
$dbName = 'arruamentos_pt';
$dbUser = 'root';
$dbPass = '';

function jsonResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function normalizePostalCode(?string $value): ?string
{
    if ($value === null) {
        return null;
    }

    $digits = preg_replace('/\D+/', '', $value);
    if ($digits === null || strlen($digits) !== 7) {
        return null;
    }

    return $digits;
}

function readInputPostalCode(): ?string
{
    if (isset($_GET['codigo_postal'])) {
        return normalizePostalCode((string) $_GET['codigo_postal']);
    }
    if (isset($_GET['cp'])) {
        return normalizePostalCode((string) $_GET['cp']);
    }

    if (isset($_POST['codigo_postal'])) {
        return normalizePostalCode((string) $_POST['codigo_postal']);
    }
    if (isset($_POST['cp'])) {
        return normalizePostalCode((string) $_POST['cp']);
    }

    $raw = file_get_contents('php://input');
    if ($raw !== false && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            if (isset($decoded['codigo_postal'])) {
                return normalizePostalCode((string) $decoded['codigo_postal']);
            }
            if (isset($decoded['cp'])) {
                return normalizePostalCode((string) $decoded['cp']);
            }
        }
    }

    return null;
}

$normalized = readInputPostalCode();
if ($normalized === null) {
    jsonResponse([
        'erro' => 'Código postal invalido. Use 7 dígitos (ex.: 4410078 ou 4410-078).'
    ], 400);
}

$cp4 = substr($normalized, 0, 4);
$cp3 = substr($normalized, 4, 3);

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $sql = "
        SELECT
            c.cp4,
            c.cp3,
            c.cpalf,
            c.dd AS codigo_distrito,
            c.localidade,
            co.nome AS concelho,
            d.nome AS distrito,
            TRIM(
                CONCAT_WS(' ',
                    NULLIF(c.art_tipo, ''),
                    NULLIF(c.pri_prep, ''),
                    NULLIF(c.art_titulo, ''),
                    NULLIF(c.seg_prep, ''),
                    NULLIF(c.art_desig, ''),
                    NULLIF(c.art_local, '')
                )
            ) AS morada
        FROM codigos_postais c
        LEFT JOIN concelhos co ON co.dd = c.dd AND co.cc = c.cc
        LEFT JOIN distritos d ON d.dd = c.dd
        WHERE c.cp4 = :cp4
          AND c.cp3 = :cp3
        ORDER BY morada ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':cp4' => $cp4,
        ':cp3' => $cp3,
    ]);

    $rows = $stmt->fetchAll();
    if (!$rows) {
        jsonResponse([
            'erro' => 'Código postal não encontrado.'
        ], 404);
    }

    $moradasMap = [];
    $localidade = null;
    $concelho = null;
    $distrito = null;
    $codigoDistrito = null;
    $cpalf = null;

    foreach ($rows as $row) {
        if ($cpalf === null && !empty($row['cpalf'])) {
            $cpalf = trim((string) $row['cpalf']);
        }
        if ($localidade === null && !empty($row['localidade'])) {
            $localidade = trim((string) $row['localidade']);
        }
        if ($concelho === null && !empty($row['concelho'])) {
            $concelho = trim((string) $row['concelho']);
        }
        if ($distrito === null && !empty($row['distrito'])) {
            $distrito = trim((string) $row['distrito']);
        }
        if ($codigoDistrito === null && !empty($row['codigo_distrito'])) {
            $codigoDistrito = (int) $row['codigo_distrito'];
        }

        $morada = trim((string) ($row['morada'] ?? ''));
        $morada = trim($morada);
        if ($morada !== '') {
            $moradasMap[$morada] = true;
        }
    }

    $resultado = [];
    $id = 1;
    foreach (array_keys($moradasMap) as $morada) {
        $resultado[] = [
            'ID' => $id++,
            'CodigoPostal' => sprintf('%s-%s', $cp4, $cp3),
            'Morada' => $morada,
            'Localidade' => $localidade,
            'Freguesia' => $localidade,
            'Concelho' => $concelho,
            'CodigoDistrito' => $codigoDistrito,
            'Distrito' => $distrito,
        ];
    }

    jsonResponse($resultado);
} catch (PDOException $e) {
    jsonResponse([
        'erro' => 'Erro de base de dados.',
        'detalhe' => $e->getMessage()
    ], 500);
}
