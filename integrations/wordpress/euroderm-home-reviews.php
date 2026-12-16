<?php
/**
 * Plugin Name: Euroderm home reviews (Google)
 * Description: Заменяет на главной старый блок отзывов (section.testimonials_wr) лёгким статичным блоком
 *              из 5–8 отобранных отзывов Google + кнопка «Залишити відгук» на профиль клиники.
 *              Пока массив $reviews пуст ИЛИ не задана ссылка на профиль, плагин ничего не меняет.
 *              Кладётся в wp-content/mu-plugins/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Ссылка на профиль клиники в Google для кнопки «Оставить отзыв» (https://g.page/r/…/review или ссылка Google Maps). */
function euroderm_reviews_profile_url() {
	return '';
}

/**
 * Отзывы. Каждый: author, rating (1–5), date (ГГГГ-ММ-ДД), text_uk, text_ru.
 * Копировать только реальные отзывы с профиля, без правок смысла.
 */
function euroderm_reviews_list() {
	return array(
		// array( 'author' => 'Имя', 'rating' => 5, 'date' => '2026-01-01', 'text_uk' => '…', 'text_ru' => '…' ),
	);
}

/** Вырезает первый <section class="testimonials_wr …">…</section> с учётом вложенных <section>. */
function euroderm_reviews_cut( $html, &$start, &$end ) {
	$start = strpos( $html, '<section class="testimonials_wr' );
	if ( false === $start ) {
		return false;
	}
	$depth = 0;
	$pos   = $start;
	while ( preg_match( '#<(/?)section\b#i', $html, $m, PREG_OFFSET_CAPTURE, $pos ) ) {
		$depth += ( '/' === $m[1][0] ) ? -1 : 1;
		$pos    = $m[0][1] + 1;
		if ( 0 === $depth ) {
			$close = strpos( $html, '>', $m[0][1] );
			$end   = false === $close ? false : $close + 1;
			return false !== $end;
		}
	}
	return false;
}

function euroderm_reviews_block( $is_uk, $url, $reviews ) {
	$h     = $is_uk ? 'Відгуки пацієнтів' : 'Отзывы пациентов';
	$sub   = $is_uk ? 'Відгуки з Google' : 'Отзывы из Google';
	$btn   = $is_uk ? 'Залишити відгук' : 'Оставить отзыв';
	$out   = '<section class="testimonials_wr euroderm-reviews py-3"><div class="container">';
	$out  .= '<div class="title_2">' . esc_html( $h ) . '</div>';
	$out  .= '<p style="margin:0 0 20px;color:#666">' . esc_html( $sub ) . '</p>';
	$out  .= '<div class="euroderm-reviews__grid" style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">';
	foreach ( $reviews as $r ) {
		$text = $is_uk ? ( $r['text_uk'] ?? '' ) : ( $r['text_ru'] ?? '' );
		if ( '' === trim( $text ) ) {
			$text = $r['text_uk'] ?? ( $r['text_ru'] ?? '' );
		}
		$stars = str_repeat( '★', max( 1, min( 5, (int) $r['rating'] ) ) );
		$out  .= '<figure style="margin:0;padding:20px;background:#fff;border-radius:8px;box-shadow:0 1px 6px rgba(0,0,0,.08)">'
			. '<div aria-label="' . (int) $r['rating'] . ' / 5" style="color:#f5a623;font-size:18px;letter-spacing:2px">' . $stars . '</div>'
			. '<blockquote style="margin:10px 0 12px;font-size:16px;line-height:1.5">' . esc_html( $text ) . '</blockquote>'
			. '<figcaption style="color:#666;font-size:14px">' . esc_html( $r['author'] )
			. ( ! empty( $r['date'] ) ? ' · ' . esc_html( $r['date'] ) : '' ) . '</figcaption></figure>';
	}
	$out .= '</div>';
	$out .= '<p style="text-align:center;margin:24px 0 0"><a class="btn-primary btn-lg" href="' . esc_url( $url )
		. '" target="_blank" rel="noopener">' . esc_html( $btn ) . '</a></p>';
	$out .= '</div></section>';
	return $out;
}

function euroderm_reviews_filter( $html ) {
	$url     = euroderm_reviews_profile_url();
	$reviews = euroderm_reviews_list();
	if ( '' === $url || empty( $reviews ) || false === stripos( $html, '</html>' ) ) {
		return $html;
	}
	$start = $end = 0;
	if ( ! euroderm_reviews_cut( $html, $start, $end ) ) {
		return $html;
	}
	$path  = wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );
	$is_uk = ( 0 === strpos( (string) $path, '/uk' ) );
	return substr( $html, 0, $start ) . euroderm_reviews_block( $is_uk, $url, $reviews ) . substr( $html, $end );
}

add_action( 'template_redirect', function () {
	if ( ! is_front_page() || is_admin() ) {
		return;
	}
	ob_start( 'euroderm_reviews_filter' );
}, 4 );
