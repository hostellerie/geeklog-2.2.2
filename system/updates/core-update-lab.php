<?php
// Explicitly opt in to an isolated, backed-up, offline test installation.

use Geeklog\UpdateCatalogStateLab;
use Geeklog\UpdateCatalog;
use Geeklog\UpdateGitHubProfile;
use Geeklog\UpdateTransactionLab;
use Geeklog\UpdateHistoryLab;
use Geeklog\UpdateRunnerLab;
use Geeklog\UpdateSchemaLab;
use Geeklog\UpdateSiteVersionLab;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require_once dirname(__DIR__) . '/classes/UpdateRunnerLab.php';
try {
    $command = isset($argv[1]) ? $argv[1] : '';
    $remote = in_array($command, array('check-github', 'install-github'), true);
    $install = in_array($command, array('install', 'install-github'), true);
    if (!in_array($command, array('check', 'install', 'check-github', 'install-github'), true) ||
        $argc !== ($remote ? ($install ? 7 : 5) : ($install ? 9 : 7))) {
        throw new RuntimeException('Usage: php core-update-lab.php check ROOT CATALOG SIGNATURE PUBLIC_KEY HOST; install ROOT CATALOG SIGNATURE PUBLIC_KEY HOST ID CATALOG_SHA256; check-github ROOT CHANNEL TEST_PUBLIC_KEY; install-github ROOT CHANNEL TEST_PUBLIC_KEY ID CATALOG_SHA256');
    }
    $root = realpath($argv[2]);
    if ($root === false || is_link(rtrim($argv[2], '/'))) {
        throw new RuntimeException('Invalid lab root');
    }
    $channel = 'preview';
    if ($remote) {
        $marker = $root . '/.geeklog-update-lab';
        if (is_link($marker) || !is_file($marker) || file_get_contents($marker) !== UpdateTransactionLab::MARKER) {
            throw new RuntimeException('Disposable laboratory required');
        }
        $channel = $argv[3];
        $keyPath = $argv[4];
        if (!is_file($keyPath) || is_link($keyPath) || filesize($keyPath) > 16384) {
            throw new RuntimeException('Invalid test public key');
        }
        $key = file_get_contents($keyPath);
        list($json, $signature) = UpdateGitHubProfile::fetchLabCatalog($channel);
        $host = 'github.com';
        // Authenticate before inspecting package origins; enforce test repository only.
        UpdateCatalog::fromSigned($json, $signature, $key, $host, time(), 0, '', $channel);
        $records = json_decode($json, true);
        foreach ($records['updates'] as $record) {
            if (!UpdateGitHubProfile::isReleaseUrl($record['package']['url'], UpdateGitHubProfile::LAB)) {
                throw new RuntimeException('Package outside isolated test repository');
            }
        }
        $id = $install ? $argv[5] : null;
        $approved = $install ? $argv[6] : null;
    } else {
        $inputs = array();
        foreach (array(3 => 524288, 4 => 16384, 5 => 16384) as $index => $limit) {
            $path = $argv[$index];
            if (!is_file($path) || is_link($path) || filesize($path) > $limit) {
                throw new RuntimeException('Invalid trusted input file');
            }
            $inputs[] = file_get_contents($path);
        }
        list($json, $signature, $key) = $inputs;
        $host = $argv[6];
        $id = $install ? $argv[7] : null;
        $approved = $install ? $argv[8] : null;
    }
    $now = time();
    $catalog = UpdateCatalogStateLab::accept($root, $json, $signature, $key, $host, $now, $channel);
    if ($install && $catalog->getDigest() !== $approved) {
        throw new RuntimeException('Catalog differs from approved digest');
    }
    $pdo = new PDO(getenv('GL_LAB_DSN'), getenv('GL_LAB_DB_USER'), getenv('GL_LAB_DB_PASSWORD'),
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
    $probe = new UpdateSchemaLab($pdo, getenv('GL_LAB_VARS_TABLE'));
    if (!$install) {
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
        echo json_encode(array('code' => $code, 'schema' => $schema, 'channel' => $channel,
            'catalog_sha256' => $catalog->getDigest(), 'updates' => $eligible), JSON_PRETTY_PRINT) . PHP_EOL;
    } else {
        $result = UpdateRunnerLab::install($root, $json, $signature, $key, $host, $now,
            $id, $probe, $channel, $approved);
        echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
        exit($result['status'] === 'finalized' ? 0 : 1);
    }
} catch (Exception $error) {
    // PDO exceptions may disclose DB connection details.
    fwrite(STDERR, ($error instanceof PDOException ? 'Database connection failed' : $error->getMessage()) . PHP_EOL);
    exit(1);
}
