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

    /** Fetch catalog bytes only from the isolated public GitHub test repository. */
    public static function fetchLabCatalog($channel)
    {
        $base = self::catalogUrl(self::LAB, $channel);
        return array(self::fetch($base, 524288), self::fetch($base . '.sig', 16384));
    }

    private static function fetch($url, $limit)
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Curl unavailable');
        }
        $bytes = '';
        $curl = curl_init($url);
        try {
            if ($curl === false || !curl_setopt_array($curl, array(
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_PROXY => '',
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTPHEADER => array('Accept-Encoding: identity'),
                CURLOPT_WRITEFUNCTION => function ($handle, $chunk) use (&$bytes, $limit) {
                    if (strlen($chunk) > $limit - strlen($bytes)) {
                        return 0;
                    }
                    $bytes .= $chunk;
                    return strlen($chunk);
                }
            )) || curl_exec($curl) !== true || curl_getinfo($curl, CURLINFO_HTTP_CODE) !== 200 ||
                $bytes === '') {
                throw new \RuntimeException('GitHub catalog download failed');
            }
            return $bytes;
        } finally {
            if ($curl !== false && PHP_VERSION_ID < 80500) {
                curl_close($curl);
            }
        }
    }
}
