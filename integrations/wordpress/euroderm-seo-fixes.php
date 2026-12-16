<?php
/**
 * Plugin Name: Euroderm SEO fixes
 * Description: Самоссылочный canonical для архивов (блог/новости/рубрики/страницы пагинации),
 *              noindex и исключение из sitemap для служебной «авточерновки».
 *              Кладётся в wp-content/mu-plugins/. Рассчитан на Yoast SEO + WP Multilang.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Canonical архивов = собственный URL текущей страницы (с языковым префиксом /uk/),
 *    без query-параметров. Старый Yoast 13.3 вместе с WP Multilang подставляет сюда
 *    адрес случайной записи или «авточерновки».
 */
// Фильтр темы (priority 10) не должен обнулять canonical — наш priority 99 идёт после него.
add_filter( 'wpseo_canonical', function ( $canonical ) {
	if ( is_admin() || is_404() || is_search() ) {
		return $canonical;
	}
	// Для обычных страниц оставляем значение Yoast, но если оно пустое
	// (фильтр темы yoast_seo_canonical_change_woocom_shop возвращает null
	// без WooCommerce) — подставляем собственный адрес страницы.
	$is_archive = is_category() || is_tag() || is_tax() || is_home() || is_post_type_archive();
	if ( ! $is_archive && ! empty( $canonical ) ) {
		return $canonical;
	}
	$home = wp_parse_url( home_url() );
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	if ( empty( $home['host'] ) || ! is_string( $path ) || '' === $path ) {
		return $canonical;
	}
	$path = '/' . ltrim( $path, '/' );
	if ( substr( $path, -1 ) !== '/' ) {
		$path .= '/';
	}
	return ( is_ssl() ? 'https' : 'http' ) . '://' . $home['host'] . $path;
}, 99 );

/**
 * 2. «Авточерновка» (slug avtochernetka): noindex и исключение из sitemap.
 *    Лучше всего вообще удалить эту страницу в админке — тогда блок можно убрать.
 */
function euroderm_draft_slug() {
	return 'avtochernetka';
}

add_action( 'template_redirect', function () {
	if ( is_singular() ) {
		$obj = get_queried_object();
		if ( $obj && isset( $obj->post_name ) && euroderm_draft_slug() === $obj->post_name && ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, follow', true );
		}
	}
} );

add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	$ids  = is_array( $ids ) ? $ids : array();
	$post = get_page_by_path( euroderm_draft_slug() );
	if ( $post ) {
		$ids[] = (int) $post->ID;
	}
	return $ids;
} );
