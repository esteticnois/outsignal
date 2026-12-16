<?php
/**
 * Plugin Name: Euroderm lazy images
 * Description: (1) Добавляет loading="lazy" и decoding="async" ко всем <img> страницы, кроме первых
 *              нескольких (логотип, главное фото/слайдер в первом экране). Тема выводит картинки
 *              через kama_thumb_src() без lazy-загрузки.
 *              (2) Проставляет width/height картинкам, у которых их нет (берёт из имени файла
 *              миниатюры вида _522x718.jpg или из самого файла) — это убирает сдвиги вёрстки (CLS).
 *              Кладётся в wp-content/mu-plugins/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Размеры картинки: из имени миниатюры (_WxH.ext) или из файла на диске (с кешем). */
function euroderm_img_size( $src ) {
	if ( preg_match( '#_(\d{2,4})x(\d{2,4})\.(?:jpe?g|png|webp|gif)(?:\?.*)?$#i', $src, $m ) ) {
		return array( (int) $m[1], (int) $m[2] );
	}
	$base = trailingslashit( home_url() );
	if ( 0 !== strpos( $src, $base ) ) {
		return null;
	}
	$rel  = ltrim( wp_parse_url( $src, PHP_URL_PATH ), '/' );
	$file = ABSPATH . $rel;
	if ( false !== strpos( $rel, '..' ) || ! is_readable( $file ) ) {
		return null;
	}
	$key = 'eud_' . md5( $file . filemtime( $file ) );
	$val = get_transient( $key );
	if ( false === $val ) {
		$info = @getimagesize( $file );
		$val  = $info ? array( (int) $info[0], (int) $info[1] ) : array( 0, 0 );
		set_transient( $key, $val, 30 * DAY_IN_SECONDS );
	}
	return ( $val[0] > 0 && $val[1] > 0 ) ? $val : null;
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
		if ( ! preg_match( '#\swidth\s*=#i', $tag ) && ! preg_match( '#\sheight\s*=#i', $tag )
			&& preg_match( '#\ssrc\s*=\s*"([^"]+)"#i', $tag, $sm ) ) {
			$size = euroderm_img_size( html_entity_decode( $sm[1] ) );
			if ( $size ) {
				$tag = preg_replace( '#\s*/?>$#', ' width="' . $size[0] . '" height="' . $size[1] . '" />', $tag );
			}
		}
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

// Атрибуты width/height не должны сжимать картинки: высота подстраивается под ширину (специфичность 0, правила темы главнее).
add_action( 'wp_head', function () {
	echo '<style id="euroderm-img-fix">:where(img[width][height]){height:auto}</style>' . "\n";
}, 99 );
