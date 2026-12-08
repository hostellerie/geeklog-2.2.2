<?php
// Explicitly opt in to an isolated, backed-up, offline test installation.

use Geeklog\UpdateCatalogStateLab;
use Geeklog\UpdateHistoryLab;
use Geeklog\UpdateRunnerLab;
use Geeklog\UpdateSchemaLab;
use Geeklog\UpdateSiteVersionLab;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require_once dirname(__DIR__) . '/classes/UpdateRunnerLab.php';
try {
    if (($argc !== 7 && $argc !== 9) ||
        !in_array($argv[1], array('check', 'install'), true) ||
        ($argv[1] === 'check' ? $argc !== 7 : $argc !== 9)) {
        throw new RuntimeException('Usage: php core-update-lab.php check ROOT CATALOG SIGNATURE PUBLIC_KEY HOST; install ROOT CATALOG SIGNATURE PUBLIC_KEY HOST ID CATALOG_SHA256');
    }
    $root = realpath($argv[2]);
    if ($root === false || is_link(rtrim($argv[2], '/'))) {
        throw new RuntimeException('Invalid lab root');
    }
    $inputs = array();
    foreach (array(3 => 524288, 4 => 16384, 5 => 16384) as $index => $limit) {
        $path = $argv[$index];
        if (!is_file($path) || is_link($path) || filesize($path) > $limit) {
            throw new RuntimeException('Invalid trusted input file');
        }
        $inputs[] = file_get_contents($path);
    }
    list($json, $signature, $key) = $inputs;
    $now = time();
    $catalog = UpdateCatalogStateLab::accept($root, $json, $signature, $key, $argv[6], $now, 'preview');
    if ($argv[1] === 'install' && $catalog->getDigest() !== $argv[8]) {
        throw new RuntimeException('Catalog differs from approved digest');
    }
    $pdo = new PDO(getenv('GL_LAB_DSN'), getenv('GL_LAB_DB_USER'), getenv('GL_LAB_DB_PASSWORD'),
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
    $probe = new UpdateSchemaLab($pdo, getenv('GL_LAB_VARS_TABLE'));
    if ($argv[1] === 'check') {
        $code = UpdateSiteVersionLab::read($root);
        $schema = $probe->read();
        $updates = $catalog->applicable($code, $schema, PHP_VERSION, $probe->driver(),
            UpdateHistoryLab::applied(UpdateHistoryLab::read($root)));
        $eligible = array();
        foreach ($updates as $update) {
            if ($update['schema'] === $schema) {
                $eligible[] = $update;
            }
        }
        echo json_encode(array('code' => $code, 'schema' => $schema, 'channel' => 'preview',
            'catalog_sha256' => $catalog->getDigest(), 'updates' => $eligible), JSON_PRETTY_PRINT) . PHP_EOL;
    } else {
        $result = UpdateRunnerLab::install($root, $json, $signature, $key, $argv[6], $now,
            $argv[7], $probe, 'preview', $argv[8]);
        echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
        exit($result['status'] === 'finalized' ? 0 : 1);
    }
} catch (Exception $error) {
    // PDO exceptions may disclose DB connection details.
    fwrite(STDERR, ($error instanceof PDOException ? 'Database connection failed' : $error->getMessage()) . PHP_EOL);
    exit(1);
}
