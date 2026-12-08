<?php
// Backward-compatible source checkout entry point; runtime CLI is distributed.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/updates/core-update-lab.php';
