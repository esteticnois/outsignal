<?php
/**
 * Plugin Name: Euroderm H1 + UK menu
 * Description: (1) Добавляет H1 на страницы, где его нет (Ціни, Акції, Блог, Новини и т.п.),
 *              превращая уже существующий заголовок страницы в <h1> с теми же классами.
 *              (2) Переводит оставшиеся русские пункты меню на /uk/ и несколько жёстко прошитых
 *              в теме фраз («Поделиться статьёй», «Предыдущая статья», «Данные успешно отправлены»).
 *              Кладётся в wp-content/mu-plugins/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. H1. Заголовок страницы в теме выводится как <div class="title_1"> (а в архивах как
 *    <h2 class="mb-4 pb-xl-3">). Если на странице нет ни одного <h1>, заменяем первый такой
 *    элемент на <h1> с теми же классами/стилями (у h1 и .title_1 в теме одинаковые стили).
 */
function euroderm_ui_strings_uk( $html ) {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	if ( ! is_string( $path ) || 0 !== strpos( $path, '/uk' ) ) {
		return $html;
	}
	return strtr( $html, array(
		'Данные успешно отправлены' => 'Дані успішно відправлені',
		'Поделиться статьёй'        => 'Поділитися статтею',
		'Предыдущая статья'         => 'Попередня стаття',
		'Следующая статья'          => 'Наступна стаття',
	) );
}

function euroderm_h1_fix_html( $html ) {
	$html = euroderm_ui_strings_uk( $html );
	if ( false !== stripos( $html, '<h1' ) || false === stripos( $html, '</html>' ) ) {
		return $html;
	}
	$count = 0;
	$out   = preg_replace( '#<div class="title_1"([^>]*)>(.*?)</div>#s', '<h1 class="title_1"$1>$2</h1>', $html, 1, $count );
	if ( ! $count ) {
		$out = preg_replace( '#<h2 class="mb-4 pb-xl-3">(.*?)</h2>#s', '<h1 class="title_2 mb-4 pb-xl-3">$1</h1>', $html, 1, $count );
	}
	return ( $count && is_string( $out ) ) ? $out : $html;
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_404() || is_search() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || is_robots() ) {
		return;
	}
	ob_start( 'euroderm_h1_fix_html' );
}, 0 );

/**
 * 2. Пункты меню на /uk/, оставшиеся по-русски (точное совпадение названия).
 */
add_filter( 'wp_nav_menu_objects', function ( $items ) {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	if ( ! is_string( $path ) || 0 !== strpos( $path, '/uk' ) ) {
		return $items;
	}
	$map = array(
		'Удаление родинок'                => 'Видалення родимок',
		'Лечение угревой болезни (акне)'  => 'Лікування вугрової хвороби (акне)',
		'Лазерное удаление сосудов'       => 'Лазерне видалення судин',
		'Лазерное лечение купероза'       => 'Лазерне лікування куперозу',
		'Грибок стопы (микоз)'            => 'Грибок стопи (мікоз)',
	);
	foreach ( $items as $item ) {
		$t = trim( wp_strip_all_tags( $item->title ) );
		if ( isset( $map[ $t ] ) ) {
			$item->title = $map[ $t ];
		}
	}
	return $items;
}, 99 );
