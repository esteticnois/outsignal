<?php
/**
 * Plugin Name: Euroderm internal links to Dermatology
 * Description: Добавляет на страницы-доноры короткую строку с внутренней ссылкой на страницу
 *              «Дерматология» (/uslugi/dermatologiya/ и /uk/uslugi/dermatologiya/). Анкоры чередуются
 *              по адресу страницы (4 варианта), чтобы не было одинакового анкора на каждой странице.
 *              Кладётся в wp-content/mu-plugins/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Адреса страниц-доноров (префиксы после /uk, если есть). */
function euroderm_il_donor( $path ) {
	if ( '/' === $path || '/tseny/' === $path || '/uslugi/' === $path ) {
		return true;
	}
	foreach ( array(
		'/uslugi/dermatologiya/',
		'/uslugi/dermatoonkologiya/',
		'/uslugi/detskaya-dermatologiya-2/',
		'/uslugi/kosmetologiya/',
		'/uslugi/lazernaya-hirurgiya/',
		'/uslugi/trihologiya/',
		'/uslugi/podologiya/',
		'/uslugi/polovye-infektsii/',
		'/nash-tsentr/vrachi/',
	) as $prefix ) {
		if ( 0 === strpos( $path, $prefix ) && $path !== '/uslugi/dermatologiya/' ) {
			return true;
		}
	}
	return false;
}

function euroderm_il_block( $path, $is_uk ) {
	$target = ( $is_uk ? '/uk' : '' ) . '/uslugi/dermatologiya/';
	$url    = esc_url( home_url( $target ) );
	$n      = abs( crc32( $path ) ) % 4;
	if ( $is_uk ) {
		$v = array(
			'Потрібен <a href="%s">дерматолог Харків</a>? Запишіться на консультацію в медичному центрі «Європейська дерматологія».',
			'Шукаєте, де приймає <a href="%s">найкращий дерматолог Харкова</a>? Познайомтеся з лікарями відділення та запишіться на прийом.',
			'<a href="%s">Консультація дерматолога в Харкові</a>: запис на прийом онлайн або за телефоном.',
			'Записатися на прийом до <a href="%s">дерматолога в Харкові</a> можна онлайн.',
		);
	} else {
		$v = array(
			'Нужен <a href="%s">дерматолог Харьков</a>? Запишитесь на консультацию в медицинском центре «Европейская дерматология».',
			'Ищете, где принимает <a href="%s">лучший дерматолог Харькова</a>? Познакомьтесь с врачами отделения и запишитесь на приём.',
			'<a href="%s">Консультация дерматолога в Харькове</a>: запись на приём онлайн или по телефону.',
			'Записаться на приём к <a href="%s">дерматологу в Харькове</a> можно онлайн.',
		);
	}
	return '<section class="euroderm-il"><div class="container"><p style="font-size:18px;margin:0 0 30px;text-align:center">'
		. sprintf( $v[ $n ], $url ) . '</p></div></section>' . "\n";
}

function euroderm_il_filter( $html ) {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	if ( ! is_string( $path ) || false === stripos( $html, '</html>' ) ) {
		return $html;
	}
	$is_uk = ( 0 === strpos( $path, '/uk/' ) || '/uk' === $path );
	$p     = $is_uk ? substr( $path, 3 ) : $path;
	$p     = '' === $p ? '/' : $p;
	if ( '/' !== substr( $p, -1 ) ) {
		$p .= '/';
	}
	if ( ! euroderm_il_donor( $p ) ) {
		return $html;
	}
	$block = euroderm_il_block( $p, $is_uk );
	foreach ( array( '<section class="block_newsletter_wr', '</div><!-- END wrap_page -->' ) as $marker ) {
		$pos = strpos( $html, $marker );
		if ( false !== $pos ) {
			return substr( $html, 0, $pos ) . $block . substr( $html, $pos );
		}
	}
	return $html;
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_404() || is_search() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
		return;
	}
	ob_start( 'euroderm_il_filter' );
}, 2 );
