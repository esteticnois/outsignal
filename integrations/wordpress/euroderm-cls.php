<?php
/**
 * Plugin Name: Euroderm CLS fixes
 * Description: Убирает «прыжки» вёрстки (Core Web Vitals / CLS):
 *              (1) резервирует место под карусель .advantages на главной до её инициализации (owl-carousel);
 *              (2) резервирует высоту главного слайдера (flexslider) до его запуска;
 *              (3) при прилипании шапки (#masthead.fixed) держит её место, чтобы контент не дёргался.
 *              Кладётся в wp-content/mu-plugins/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_head', function () {
	?>
<style id="euroderm-cls">
.owl-carousel.advantages:not(.owl-loaded){display:block!important;height:525px;overflow:hidden;visibility:hidden}
@media (min-width:992px){.owl-carousel.advantages:not(.owl-loaded){height:277px}}

.home_slider_wr{min-height:100vw}
@media (min-width:768px){.home_slider_wr{min-height:42.7vw}}
</style>
	<?php
}, 99 );

add_action( 'wp_footer', function () {
	?>
<script id="euroderm-cls-js">
(function(){
	var h=document.getElementById('masthead');
	if(!h||!window.MutationObserver){return;}
	var parent=h.parentNode,base=h.offsetHeight;
	new MutationObserver(function(){
		if(h.classList.contains('fixed')){parent.style.paddingTop=base+'px';}
		else{parent.style.paddingTop='';base=h.offsetHeight||base;}
	}).observe(h,{attributes:true,attributeFilter:['class']});
})();
</script>
	<?php
}, 99 );
