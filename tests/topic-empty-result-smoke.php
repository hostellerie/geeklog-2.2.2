<?php
/**
 * Standalone regression for topic selector handling of an empty query.
 * Run from checkout: php tests/topic-empty-result-smoke.php
 * Optional first argument: an absolute path to system/lib-topic.php.
 */
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$_TABLES = array('topics' => 'gl_topics', 'topic_assignments' => 'gl_topic_assignments');
$mockTopicRows = array();

function COM_isEnableDeveloperModeLog($component)
{
    return false;
}

function DB_query($sql)
{
    global $mockTopicRows;

    if (strpos($sql, 'gl_topics') === false) {
        throw new RuntimeException('Unexpected topic query');
    }

    return new ArrayIterator($mockTopicRows);
}

function DB_numRows($result)
{
    return $result->count();
}

function DB_fetchArray($result)
{
    if (!$result->valid()) {
        return false;
    }

    $row = $result->current();
    $result->next();

    return $row;
}

$source = isset($argv[1]) ? $argv[1] : dirname(__DIR__) . '/system/lib-topic.php';
require $source;

try {
    $empty = TOPIC_getOtherListSelect('article', '', 'dummy', array());
    if ($empty !== '') {
        throw new RuntimeException('Expected an empty selector for no matched topics.');
    }

    $mockTopicRows = array(
        array('tid' => 'General', 'topic' => 'General News'),
        array('tid' => 'Geeklog', 'topic' => 'Geeklog')
    );
    $full = TOPIC_getOtherListSelect('article', '', 'General', array('General', 'Geeklog'));
    $expected = '<option value="General" selected="selected">General News</option>' .
        '<option value="Geeklog">Geeklog</option>';
    if ($full !== $expected) {
        throw new RuntimeException('Matched topic selector changed.');
    }

    echo "PASS: empty and populated TOPIC_getOtherListSelect\n";
} catch (Exception $exception) {
    fwrite(STDERR, "FAIL: " . $exception->getMessage() . "\n");
    exit(1);
}
