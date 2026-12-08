<?php
require_once dirname(__DIR__) . '/system/classes/UpdateCatalog.php';
require_once dirname(__DIR__) . '/system/classes/UpdatePackage.php';
require_once dirname(__DIR__) . '/system/classes/UpdateGitHubProfile.php';
use Geeklog\UpdateCatalog;
use Geeklog\UpdatePackage;
use Geeklog\UpdateGitHubProfile;

$dir = $argv[1];
function requireFixture($condition, $label)
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}
function readFixture($dir, $channel)
{
    return UpdateCatalog::fromSigned(file_get_contents($dir . '/' . $channel . '.json'),
        file_get_contents($dir . '/' . $channel . '.json.sig'),
        file_get_contents($dir . '/' . $channel . '-TEST-public.pem'),
        'github.com', time(), 0, '', $channel);
}
$preview = readFixture($dir, 'preview');
$stable = readFixture($dir, 'stable');
foreach (array('2.2.3b2' => '2.2.3b3', '2.2.3b3' => '2.2.3rc1') as $source => $target) {
    $updates = $preview->applicable($source, '2.2.3', PHP_VERSION, 'mysql');
    requireFixture(count($updates) === 1 && $updates[0]['version'] === $target, 'eligible transition ' . $source);
    $update = $updates[0];
    requireFixture(UpdateGitHubProfile::isReleaseUrl($update['package']['url'], UpdateGitHubProfile::LAB),
        'test repository release URL');
    UpdatePackage::verify($dir . '/' . basename($update['package']['url']), $update);
    requireFixture(count($stable->applicable($source, '2.2.3', PHP_VERSION, 'mysql')) === 0,
        'stable does not offer preview');
}
requireFixture(count($preview->applicable('2.2.3rc1', '2.2.3', PHP_VERSION, 'mysql')) === 0,
    'no downgrade after RC1');
try {
    UpdateCatalog::fromSigned(file_get_contents($dir . '/preview.json'),
        file_get_contents($dir . '/preview.json.sig'), file_get_contents($dir . '/stable-TEST-public.pem'),
        'github.com', time(), 0, '', 'preview');
    throw new RuntimeException('Wrong channel signing key accepted');
} catch (InvalidArgumentException $e) {
    echo "PASS: separate test keys\n";
}
