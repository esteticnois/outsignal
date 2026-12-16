<?php
/**
 * Plugin Name: Euroderm doctor photo
 * Description: Подмена тяжёлой миниатюры главного врача (337 КБ PNG) на сжатый файл
 *              wp-content/uploads/doctor-main.jpg, если он загружен по FTP. Если файла нет — ничего не меняется.
 *              Кладётся в wp-content/mu-plugins/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function euroderm_doctor_photo( $html ) {
	$file = WP_CONTENT_DIR . '/uploads/doctor-main.jpg';
	if ( false === strpos( $html, 'a89c9b68ece7a4b_522x718.png' ) || ! is_readable( $file ) ) {
		return $html;
	}
	$url = content_url( '/uploads/doctor-main.jpg' ) . '?v=' . filemtime( $file );
	return preg_replace( '#https?://[^"\'\s)]*/wp-content/cache/thumb/4b/a89c9b68ece7a4b_522x718\.png#', $url, $html );
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
		return;
	}
	ob_start( 'euroderm_doctor_photo' );
}, 3 );
