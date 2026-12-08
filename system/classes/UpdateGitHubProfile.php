<?php
namespace Geeklog;

/** Fixed GitHub sources for the isolated distribution laboratory.
 * Official URLs are reserved, not activated until trusted keys are approved.
 */
final class UpdateGitHubProfile
{
    const OFFICIAL = 'Geeklog-Core/geeklog';
    const LAB = 'hostellerie/geeklog-2.2.2';

    public static function catalogUrl($repository, $channel)
    {
        if (!in_array($repository, array(self::OFFICIAL, self::LAB), true) ||
            !in_array($channel, array('stable', 'preview'), true)) {
            throw new \RuntimeException('Unknown update distribution profile');
        }
        return 'https://raw.githubusercontent.com/' . $repository . '/updates/' . $channel . '.json';
    }

    public static function isReleaseUrl($url, $repository)
    {
        if (!in_array($repository, array(self::OFFICIAL, self::LAB), true) || !is_string($url)) {
            return false;
        }
        $prefix = 'https://github.com/' . $repository . '/releases/download/';
        if (strncmp($url, $prefix, strlen($prefix)) !== 0) {
            return false;
        }
        return preg_match('/^[A-Za-z0-9_-][A-Za-z0-9_.-]*\/[A-Za-z0-9_-][A-Za-z0-9_.-]*\.zip$/D',
            substr($url, strlen($prefix))) === 1;
    }

    /** Only an exact, HTTPS release asset host may receive an authorized GitHub redirect. */
    public static function isAssetRedirect($url)
    {
        if (!is_string($url) || strlen($url) > 8192 ||
            preg_match('/[\x00-\x20\x7f\\\\]/', $url) !== 0 ||
            strpos($url, 'https://release-assets.githubusercontent.com/') !== 0) {
            return false;
        }
        $parts = parse_url($url);
        return $parts !== false && isset($parts['scheme'], $parts['host'], $parts['path']) &&
            $parts['scheme'] === 'https' && $parts['host'] === 'release-assets.githubusercontent.com' &&
            !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port']) && !isset($parts['fragment']);
    }
}
