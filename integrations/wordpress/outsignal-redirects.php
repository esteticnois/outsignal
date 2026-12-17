<?php
/**
 * Plugin Name: OutSignal Redirects 301
 * Description: Простые 301-редиректы: «откуда → куда» в админке + www → без www.
 * Version: 1.0.0
 *
 * Установка: положить файл в wp-content/mu-plugins/
 * Админка: Инструменты → Редиректы 301
 */
if (!defined('ABSPATH')) { exit; }

const OSR_OPT_RULES = 'osr_rules';   // [ '/from/' => 'to' ]
const OSR_OPT_WWW   = 'osr_www';     // '1' | '0'

/* ---------- helpers ---------- */

function osr_rules() {
    $r = get_option(OSR_OPT_RULES, []);
    return is_array($r) ? $r : [];
}

/** Приводит «откуда» к пути вида /path/ (без домена, без query), в нижнем регистре. */
function osr_norm_from($s) {
    $s = trim((string) $s);
    if ($s === '') { return ''; }
    if (preg_match('#^https?://#i', $s)) { $s = (string) wp_parse_url($s, PHP_URL_PATH); }
    $s = strtok($s, '?#');
    $s = '/' . ltrim($s, '/');
    if ($s !== '/' && !preg_match('#\.[a-z0-9]{2,5}$#i', $s)) { $s = trailingslashit($s); }
    return strtolower(rawurldecode($s));
}

/** «Куда»: полный адрес или путь. */
function osr_norm_to($s) {
    $s = trim((string) $s);
    if ($s === '') { return ''; }
    if (preg_match('#^https?://#i', $s)) { return esc_url_raw($s); }
    return '/' . ltrim($s, '/');
}

function osr_add($from, $to) {
    $f = osr_norm_from($from);
    $t = osr_norm_to($to);
    if ($f === '' || $t === '' || $f === '/') { return false; }
    if (osr_norm_from($t) === $f) { return false; } // сам на себя
    $rules = osr_rules();
    $rules[$f] = $t;
    update_option(OSR_OPT_RULES, $rules, false);
    return true;
}

/* ---------- сами редиректы ---------- */

add_action('init', function () {
    if (is_admin() || (defined('WP_CLI') && WP_CLI) || wp_doing_cron()) { return; }
    $uri  = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower((string) $_SERVER['HTTP_HOST']) : '';

    // 1) www → без www (одним прыжком, сразу на https)
    if (get_option(OSR_OPT_WWW, '1') === '1' && strpos($host, 'www.') === 0) {
        wp_redirect('https://' . substr($host, 4) . $uri, 301);
        exit;
    }

    // 2) правила из админки
    $rules = osr_rules();
    if (!$rules) { return; }
    $path  = strtolower(rawurldecode((string) strtok($uri, '?')));
    $keys  = [$path, trailingslashit($path), untrailingslashit($path)];
    foreach ($keys as $k) {
        if ($k !== '' && isset($rules[$k])) {
            $to = $rules[$k];
            // сохраняем query-строку, если в «куда» её нет
            $qs = (string) wp_parse_url($uri, PHP_URL_QUERY);
            if ($qs !== '' && strpos($to, '?') === false) { $to .= '?' . $qs; }
            wp_redirect($to, 301);
            exit;
        }
    }
}, 0);

/* ---------- админка ---------- */

add_action('admin_menu', function () {
    add_management_page('Редиректы 301', 'Редиректы 301', 'manage_options', 'osr-redirects', 'osr_page');
});

function osr_page() {
    if (!current_user_can('manage_options')) { return; }
    $msg = '';

    if (!empty($_POST['osr_action']) && check_admin_referer('osr_save')) {
        $a = sanitize_key($_POST['osr_action']);

        if ($a === 'add') {
            $ok = osr_add(wp_unslash($_POST['from'] ?? ''), wp_unslash($_POST['to'] ?? ''));
            $msg = $ok ? 'Редирект добавлен.' : 'Не добавлено: проверьте поля (пусто, «/» или ведёт сам на себя).';
        } elseif ($a === 'bulk') {
            $n = 0;
            foreach (preg_split('/\R/', (string) wp_unslash($_POST['bulk'] ?? '')) as $line) {
                $parts = preg_split('/\s*(?:->|→|=>|\s)\s*/u', trim($line), 2);
                if (count($parts) === 2 && osr_add($parts[0], $parts[1])) { $n++; }
            }
            $msg = "Добавлено правил: $n.";
        } elseif ($a === 'delete') {
            $rules = osr_rules();
            unset($rules[wp_unslash($_POST['key'] ?? '')]);
            update_option(OSR_OPT_RULES, $rules, false);
            $msg = 'Удалено.';
        } elseif ($a === 'www') {
            update_option(OSR_OPT_WWW, !empty($_POST['www']) ? '1' : '0');
            $msg = 'Настройка www сохранена.';
        }
    }

    $rules = osr_rules();
    ksort($rules);
    $www = get_option(OSR_OPT_WWW, '1') === '1';
    ?>
    <div class="wrap">
        <h1>Редиректы 301</h1>
        <?php if ($msg) { echo '<div class="notice notice-info is-dismissible"><p>' . esc_html($msg) . '</p></div>'; } ?>

        <h2>Добавить</h2>
        <form method="post">
            <?php wp_nonce_field('osr_save'); ?>
            <input type="hidden" name="osr_action" value="add">
            <input type="text" name="from" class="regular-text" placeholder="/старая-страница/" required>
            →
            <input type="text" name="to" class="regular-text" placeholder="/новая-страница/ или https://…" required>
            <button class="button button-primary">Добавить</button>
        </form>

        <h2>Списком</h2>
        <form method="post">
            <?php wp_nonce_field('osr_save'); ?>
            <input type="hidden" name="osr_action" value="bulk">
            <textarea name="bulk" rows="5" class="large-text code" placeholder="/old-1/ /new-1/&#10;/old-2/ https://outsignal.com/new-2/"></textarea>
            <p class="description">Одна строка — одно правило. Между адресами пробел или стрелка.</p>
            <button class="button">Добавить все</button>
        </form>

        <h2>www → без www</h2>
        <form method="post">
            <?php wp_nonce_field('osr_save'); ?>
            <input type="hidden" name="osr_action" value="www">
            <label><input type="checkbox" name="www" value="1" <?php checked($www); ?>> Включить 301 с www на основной адрес (https://домен/)</label>
            <button class="button">Сохранить</button>
        </form>

        <h2>Правила (<?php echo count($rules); ?>)</h2>
        <table class="widefat striped">
            <thead><tr><th>Откуда</th><th>Куда</th><th style="width:90px"></th></tr></thead>
            <tbody>
            <?php if (!$rules) { echo '<tr><td colspan="3">Пока пусто.</td></tr>'; } ?>
            <?php foreach ($rules as $from => $to) : ?>
                <tr>
                    <td><code><?php echo esc_html($from); ?></code></td>
                    <td><code><?php echo esc_html($to); ?></code></td>
                    <td>
                        <form method="post" style="margin:0">
                            <?php wp_nonce_field('osr_save'); ?>
                            <input type="hidden" name="osr_action" value="delete">
                            <input type="hidden" name="key" value="<?php echo esc_attr($from); ?>">
                            <button class="button-link-delete" onclick="return confirm('Удалить?')">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
