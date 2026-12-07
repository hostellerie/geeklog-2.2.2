<?php
require_once dirname(__DIR__) . '/system/classes/UpdateSiteVersionLab.php';

use Geeklog\UpdateSiteVersionLab;
use Geeklog\UpdateTransactionLab;

function versionTest1291($label, $ok)
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
    echo "PASS: $label\n";
}

function versionFixture1291($root, $name, $bytes)
{
    $lab = $root . '/' . $name;
    mkdir($lab . '/public_html', 0700, true);
    file_put_contents($lab . '/.geeklog-update-lab', UpdateTransactionLab::MARKER);
    file_put_contents($lab . '/public_html/siteconfig.php', $bytes);
    chmod($lab . '/public_html/siteconfig.php', 0640);
    return $lab;
}

$root = $argv[1];
if (!mkdir($root, 0700) || realpath($root) !== $root) {
    throw new RuntimeException('New canonical fixture directory required');
}
$template = "<?php\r\n// Keep comments and line endings.\r\n" .
    "if (!defined('LB')) {\r\n  define('LB', \"\\n\");\r\n}\r\n" .
    "if (!defined('VERSION')) {\r\n  define('VERSION', '2.2.3b2');\r\n}\r\n" .
    "\$_CONF['path'] = '/example/private/';\r\n";
$site = versionFixture1291($root, 'guarded', $template);
versionTest1291('siteconfig emitted by the installer is accepted', UpdateSiteVersionLab::read($site) === '2.2.3b2');
UpdateSiteVersionLab::write($site, '2.2.3b2', '2.2.3b3');
$expected = str_replace("'2.2.3b2'", "'2.2.3b3'", $template);
$cfg = $site . '/public_html/siteconfig.php';
clearstatcache();
versionTest1291('only the version literal changed and mode was preserved',
    file_get_contents($cfg) === $expected && (fileperms($cfg) & 0777) === 0640);
UpdateSiteVersionLab::write($site, '2.2.3b2', '2.2.3b3');
versionTest1291('version write is idempotent', file_get_contents($cfg) === $expected);
$plain = versionFixture1291($root, 'plain', "<?php\ndefine('VERSION', '2.2.3b2');\n");
versionTest1291('unconditional legacy declaration remains supported', UpdateSiteVersionLab::read($plain) === '2.2.3b2');

foreach (array(
    'duplicate' => $template . "define('VERSION', '2.2.3b2');\r\n",
    'ambiguous' => $template . "\$name = 'VERSION';\r\n",
    'noncanonical-guard' => str_replace("!defined('VERSION')", "defined('VERSION')", $template),
) as $name => $bytes) {
    $site = versionFixture1291($root, $name, $bytes);
    $refused = false;
    try {
        UpdateSiteVersionLab::write($site, '2.2.3b2', '2.2.3b3');
    } catch (RuntimeException $error) {
        $refused = true;
    }
    versionTest1291($name . ' rejected without changes',
        $refused && file_get_contents($site . '/public_html/siteconfig.php') === $bytes);
}
echo "TOTAL: 7/7 siteconfig cases passed\n";
