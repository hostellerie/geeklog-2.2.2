<?php
require_once __DIR__ . '/../system/classes/Resource.php';
$r = new ReflectionClass('Geeklog\\Resource');
$o = $r->newInstanceWithoutConstructor();
$m = $r->getMethod('checkCssAttributes');
$m->setAccessible(true);
$tag = $r->getMethod('buildLinkTag');
$tag->setAccessible(true);
$css = 'sha384-nA7usz4cMKo7RylsCZnpe0V9qx5X7sa011o0OrDzrKUE7Ero1gB48Fjaw6SFxVZe';
$js = 'sha384-xLPjH6nqG4p/2mu1KJ1t+4KqcvkyXVwBucQtyGK65lDNfKzECxGY/QEYWR+Wompr';
$attrs = $m->invoke($o, array('integrity'=>$css, 'crossorigin'=>'anonymous'));
if (!isset($attrs['integrity'], $attrs['crossorigin']) ||
    $attrs['integrity'] !== $css || $attrs['crossorigin'] !== 'anonymous') exit(1);
$html = $tag->invoke($o, 'https://cdn.jsdelivr.net/npm/cookieconsent@3.1.1/build/cookieconsent.min.css', $attrs);
if (strpos($html, 'integrity="'.$css.'"') === false || strpos($html, 'crossorigin="anonymous"') === false) exit(2);
$bad = $m->invoke($o, array('integrity'=>'bad" onload="alert(1)', 'crossorigin'=>'bad"'));
if (isset($bad['integrity']) || isset($bad['crossorigin'])) exit(3);
$s = file_get_contents(__DIR__.'/../public_html/lib-common.php');
if (substr_count($s,$css)!==2 || substr_count($s,$js)!==2 || strpos($s,'cookieconsent@3/build/')!==false) exit(4);
echo "CookieConsent resource contract passed\n";
