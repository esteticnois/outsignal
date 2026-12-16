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
	return 'https://g.page/r/CcePBFUtSsoUEBM/review';
}

/**
 * Отзывы. Каждый: author, rating (1–5), date (ГГГГ-ММ-ДД), text_uk, text_ru.
 * Копировать только реальные отзывы с профиля, без правок смысла.
 */
function euroderm_reviews_list() {
	return array(
		array(
			'author' => 'Ольга Шевцова', 'rating' => 5, 'date_uk' => 'вересень 2026', 'date_ru' => 'сентябрь 2026',
			'orig'   => 'ru',
			'text_ru' => 'Огромное спасибо за помощь. Мою проблему решили. Отличная клиника. Всем рекомендую. Отдельная благодарность главврачу Глебу Михайловичу. Специалист высочайшего уровня! Персонал очень хороший- девочки медсестры очень внимательные. Администраторы - хорошие вежливые девушки. Моя оценка 10 из 5 возможных. Клинику буду рекомендовать всем !',
			'text_uk' => 'Величезне дякую за допомогу. Мою проблему вирішили. Чудова клініка. Всім рекомендую. Окрема подяка головному лікарю Глібу Михайловичу. Фахівець найвищого рівня! Персонал дуже хороший — медсестри дуже уважні. Адміністратори — хороші, ввічливі дівчата. Моя оцінка — 10 з 5 можливих. Клініку рекомендуватиму всім!',
		),
		array(
			'author' => 'Александр Анатольевич', 'rating' => 5, 'date_uk' => 'серпень 2026', 'date_ru' => 'август 2026',
			'orig'   => 'ru',
			'text_ru' => 'Все на высшем уровне. Врачи настоящие профессионалы. Персонал очень вежливый и приятный.',
			'text_uk' => 'Все на найвищому рівні. Лікарі — справжні професіонали. Персонал дуже ввічливий і приємний.',
		),
		array(
			'author' => 'Зритель просто Зритель', 'rating' => 5, 'date_uk' => 'травень 2026', 'date_ru' => 'май 2026',
			'orig'   => 'uk',
			'text_uk' => 'Завітала до клініки, враження лише позитивні! Лікарка провела обстеження дуже уважно, все докладно пояснила, дала рекомендації. Небажану родимку видалили швидко і безболісно!',
			'text_ru' => 'Побывала в клинике, впечатления только положительные! Врач провела обследование очень внимательно, всё подробно объяснила, дала рекомендации. Нежелательную родинку удалили быстро и безболезненно!',
		),
		array(
			'author' => 'Жанна Лозовая', 'rating' => 5, 'date_uk' => 'квітень 2026', 'date_ru' => 'апрель 2026',
			'orig'   => 'ru',
			'text_ru' => 'Сегодня удаляла родинку на лице радиоволновым методом. Дерматология работает с 8-ми утра, я пришла рано в пол восьмого, но было уже открыто, на ресепшене меня приняла приятная девушка администратор, напоили кофе с печеньем. Врач меня приняла ещё не было 8 утра. Операция прошла очень быстро и безболезненно, минуты за 3 или менее того. Всё было очень квалифицированно и грамотно. Очень благодарна всем. Чувствую себя обновлённой. Всем рекомендую этот Центр',
			'text_uk' => 'Сьогодні видаляла родимку на обличчі радіохвильовим методом. Дерматологія працює з 8-ї ранку, я прийшла рано, о пів на восьму, але вже було відчинено; на рецепції мене приязно зустріла адміністраторка, пригостили кавою з печивом. Лікарка прийняла мене ще до 8-ї ранку. Операція пройшла дуже швидко й безболісно, хвилини за 3 або менше. Все було дуже кваліфіковано й грамотно. Дуже вдячна всім. Почуваюся оновленою. Всім рекомендую цей Центр.',
		),
		array(
			'author' => 'наташа попадюк', 'rating' => 5, 'date_uk' => 'жовтень 2025', 'date_ru' => 'октябрь 2025',
			'orig'   => 'ru',
			'text_ru' => 'Добрый вечер.Посещала вашу клинику,остались только позитивные впечатления.Персонал очень хороший,вежливые,внимательные,заботливые,я очень довольна Спасибо 💛💙',
			'text_uk' => 'Добрий вечір. Відвідувала вашу клініку, залишилися лише позитивні враження. Персонал дуже хороший, ввічливий, уважний, турботливий, я дуже задоволена. Дякую 💛💙',
		),
		array(
			'author' => 'Лена Пенцова', 'rating' => 5, 'date_uk' => 'жовтень 2025', 'date_ru' => 'октябрь 2025',
			'orig'   => 'ru',
			'text_ru' => 'Делала криомассаж головы курсом этим летом, результат просто потрясающий 👌😃 Очень довольна клиникой и персоналом) Анна и Светлана очень опытные и ответственные, на рецепции всегда встречают и провожают с улыбкой 🙂 Всегда проконтролируют и всё подскажут! До этого была в другой клинике, это был кошмар, всё было наоборот (( Очень рада что нашла эту клинику, теперь только сюда! Очень рекомендую! Сейчас прохожу ещё один курс криомассажа , у меня диффузное выпадения волос.',
			'text_uk' => 'Робила кріомасаж голови курсом цього літа, результат просто приголомшливий 👌😃 Дуже задоволена клінікою та персоналом) Анна і Світлана дуже досвідчені та відповідальні, на рецепції завжди зустрічають і проводжають з усмішкою 🙂 Завжди проконтролюють і все підкажуть! До цього була в іншій клініці, це був жах, усе було навпаки (( Дуже рада, що знайшла цю клініку, тепер тільки сюди! Дуже рекомендую! Зараз проходжу ще один курс кріомасажу, у мене дифузне випадіння волосся.',
		),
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
	$out   = '<style>.euroderm-reviews{overflow:hidden}.euroderm-reviews__grid{display:grid!important;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(280px,100%),1fr))!important}.euroderm-reviews figure{min-width:0;margin:0}.euroderm-reviews blockquote{margin:10px 0 12px!important;padding:0!important;border:0!important;font-family:inherit!important;font-style:normal!important;font-size:15px!important;line-height:1.55!important;color:#333!important;overflow-wrap:anywhere;word-break:normal;hyphens:auto;max-width:none!important}.euroderm-reviews blockquote:before,.euroderm-reviews blockquote:after{content:none!important}.euroderm-reviews__btn{text-align:center;margin:24px 0 0}.euroderm-reviews__btn a{display:inline-block;padding:14px 32px;border:2px solid #9ccc1a;border-radius:40px;color:#333;font-family:inherit!important;font-size:16px!important;line-height:1.2;text-decoration:none;background:#fff}.euroderm-reviews__btn a:hover{background:#9ccc1a;color:#fff}</style><section class="testimonials_wr euroderm-reviews py-3"><div class="container">';
	$out  .= '<div class="title_2">' . esc_html( $h ) . '</div>';
	$out  .= '<p style="margin:0 0 20px;color:#666">' . esc_html( $sub ) . '</p>';
	$out  .= '<div class="euroderm-reviews__grid" style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">';
	foreach ( $reviews as $r ) {
		$lang = $is_uk ? 'uk' : 'ru';
		$text = $r[ 'text_' . $lang ] ?? ( $r['text_uk'] ?? '' );
		$date = $r[ 'date_' . $lang ] ?? ( $r['date'] ?? '' );
		$note = ( isset( $r['orig'] ) && $r['orig'] !== $lang )
			? ( $is_uk ? ' (переклад з російської)' : ' (перевод с украинского)' ) : '';
		$stars = str_repeat( '★', max( 1, min( 5, (int) $r['rating'] ) ) );
		$out  .= '<figure style="margin:0;padding:20px;background:#fff;border-radius:8px;box-shadow:0 1px 6px rgba(0,0,0,.08)">'
			. '<div aria-label="' . (int) $r['rating'] . ' / 5" style="color:#f5a623;font-size:18px;letter-spacing:2px">' . $stars . '</div>'
			. '<blockquote style="margin:10px 0 12px;font-size:16px;line-height:1.5">' . esc_html( $text ) . '</blockquote>'
			. '<figcaption style="color:#666;font-size:14px">' . esc_html( $r['author'] )
			. ( '' !== $date ? ' · ' . esc_html( $date ) : '' )
			. ( '' !== $note ? '<span style="display:block;font-size:12px;color:#999">' . esc_html( trim( $note ) ) . '</span>' : '' )
			. '</figcaption></figure>';
	}
	$out .= '</div>';
	$out .= '<p class="euroderm-reviews__btn"><a href="' . esc_url( $url )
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
