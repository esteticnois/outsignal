/**
 * OutSignalRedirects — плагин MODX Revolution: простые 301-редиректы.
 * Событие: OnWebPageInit. Код вставляется БЕЗ открывающего <?php.
 *
 * Правила: Система → Системные настройки → поле «outsignal_redirects»
 * (создаётся само при первой загрузке любой страницы сайта).
 * Одна строка — одно правило:   /старый-адрес/  /новый-адрес/
 * Можно полный адрес вместо «куда» и стрелку между адресами. Строки с # — комментарий.
 *
 * www → без www: настройка «outsignal_redirects_www» (1 — включено, по умолчанию).
 */
if ($modx->event->name !== 'OnWebPageInit') { return; }
if (php_sapi_name() === 'cli') { return; }

// 0) первый запуск: создаём настройки, чтобы они появились в админке
if ($modx->getOption('outsignal_redirects', null, null) === null) {
    $defs = array(
        'outsignal_redirects'     => array('textarea', ''),
        'outsignal_redirects_www' => array('combo-boolean', '1'),
    );
    foreach ($defs as $key => $d) {
        if (!$modx->getObject('modSystemSetting', $key)) {
            $s = $modx->newObject('modSystemSetting');
            $s->fromArray(array(
                'key' => $key, 'xtype' => $d[0], 'value' => $d[1],
                'namespace' => 'core', 'area' => 'redirects',
            ), '', true, true);
            $s->save();
        }
    }
    $modx->cacheManager->refresh(array('system_settings' => array()));
    return;
}

$uri  = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
$host = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';
$go = function ($url) use ($modx) {
    $modx->sendRedirect($url, array('responseCode' => 'HTTP/1.1 301 Moved Permanently'));
    exit;
};

// 1) www → без www (одним прыжком, сразу на https)
if ($modx->getOption('outsignal_redirects_www', null, '1') === '1' && strpos($host, 'www.') === 0) {
    $go('https://' . substr($host, 4) . $uri);
}

// 2) правила из поля
$text = (string) $modx->getOption('outsignal_redirects', null, '');
if (trim($text) === '') { return; }

$norm = function ($p) {
    $p = trim($p);
    if (preg_match('#^https?://[^/]+#i', $p)) { $p = preg_replace('#^https?://[^/]+#i', '', $p); }
    $p = strtok($p, '?#');
    $p = '/' . ltrim($p, '/');
    return strtolower(rawurldecode($p));
};

$rules = array();
foreach (preg_split('/\R/', $text) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#') { continue; }
    $parts = preg_split('/\s*(?:->|→|=>|\s)\s*/u', $line, 2);
    if (count($parts) !== 2 || $parts[1] === '') { continue; }
    $to = preg_match('#^https?://#i', $parts[1]) ? $parts[1] : '/' . ltrim($parts[1], '/');
    $rules[rtrim($norm($parts[0]), '/') . '/'] = $to;
}

$path = rtrim($norm($uri), '/') . '/';
if (isset($rules[$path]) && $norm($rules[$path]) !== $path) {
    $to = $rules[$path];
    $qs = (string) parse_url($uri, PHP_URL_QUERY);
    if ($qs !== '' && strpos($to, '?') === false) { $to .= '?' . $qs; }
    $go($to);
}
