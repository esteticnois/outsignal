<?php
/**
 * Plugin Name: Euroderm lazy images
 * Description: Добавляет loading="lazy" и decoding="async" ко всем <img> страницы, кроме первых
 *              нескольких (логотип, главное фото/слайдер в первом экране). Тема выводит картинки
 *              через kama_thumb_src() без lazy-загрузки. Кладётся в wp-content/mu-plugins/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function euroderm_lazy_images( $html ) {
	if ( false === stripos( $html, '</html>' ) ) {
		return $html;
	}
	$skip = 8; // первые N картинок документа (иконки шапки и слайдер первого экрана) не трогаем
	$i    = 0;
	$out  = preg_replace_callback( '#<img\b[^>]*>#i', function ( $m ) use ( &$i, $skip ) {
		$i++;
		$tag = $m[0];
		if ( $i <= $skip || false !== strpos( $tag, 'major-doc' ) || preg_match( '#\sloading\s*=#i', $tag ) ) {
			return $tag;
		}
		$add = ' loading="lazy"';
		if ( ! preg_match( '#\sdecoding\s*=#i', $tag ) ) {
			$add .= ' decoding="async"';
		}
		return preg_replace( '#\s*/?>$#', $add . ' />', $tag );
	}, $html );
	return is_string( $out ) ? $out : $html;
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_robots() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
		return;
	}
	ob_start( 'euroderm_lazy_images' );
}, 1 );
