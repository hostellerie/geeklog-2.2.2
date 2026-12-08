<?php
require_once dirname(__DIR__) . '/system/classes/UpdateGitHubProfile.php';
use Geeklog\UpdateGitHubProfile as Profile;

function expectProfile($condition, $label)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $label . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}
expectProfile(Profile::catalogUrl(Profile::OFFICIAL, 'stable') ===
    'https://raw.githubusercontent.com/Geeklog-Core/geeklog/updates/stable.json', 'official stable');
expectProfile(Profile::catalogUrl(Profile::LAB, 'preview') ===
    'https://raw.githubusercontent.com/hostellerie/geeklog-2.2.2/updates/preview.json', 'isolated preview');
try {
    Profile::catalogUrl('unknown/repo', 'preview');
    expectProfile(false, 'unknown repository rejected');
} catch (RuntimeException $e) {
    expectProfile(true, 'unknown repository rejected');
}
try {
    Profile::catalogUrl(Profile::LAB, '../stable');
    expectProfile(false, 'unknown channel rejected');
} catch (RuntimeException $e) {
    expectProfile(true, 'unknown channel rejected');
}
expectProfile(Profile::isReleaseUrl('https://github.com/hostellerie/geeklog-2.2.2/releases/download/test-rc1/update.zip', Profile::LAB), 'lab release');
expectProfile(!Profile::isReleaseUrl('https://github.com/Geeklog-Core/geeklog/releases/download/test-rc1/update.zip', Profile::LAB), 'profile mismatch');
expectProfile(!Profile::isReleaseUrl('https://github.com/hostellerie/geeklog-2.2.2/releases/download/../update.zip', Profile::LAB), 'traversal rejected');
expectProfile(Profile::isAssetRedirect('https://release-assets.githubusercontent.com/github-production-release-asset/123?token=fixture'), 'signed asset redirect');
foreach (array('http://release-assets.githubusercontent.com/a', 'https://release-assets.githubusercontent.com.evil.test/a', 'https://release-assets.githubusercontent.com:443/a', 'https://release-assets.githubusercontent.com@evil.test/a', 'https://release-assets.githubusercontent.com/a#fragment', 'https://release-assets.githubusercontent.com/a\\b', 'https://release-assets.githubusercontent.com/a b', '//release-assets.githubusercontent.com/a') as $url) {
    expectProfile(!Profile::isAssetRedirect($url), 'invalid redirect refused: ' . $url);
}
