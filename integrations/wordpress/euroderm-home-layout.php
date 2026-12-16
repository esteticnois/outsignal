<?php
/**
 * Plugin Name: Euroderm home layout
 * Description: Главная: сворачивает длинную таблицу регалий врача (убирает пустоту под фото) с кнопкой «Показать полностью».
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_footer', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	$uk  = ( 0 === strpos( $uri, '/uk' ) );
	$more = $uk ? 'Показати повністю' : 'Показать полностью';
	$less = $uk ? 'Згорнути' : 'Свернуть';
	?>
<style id="euroderm-home-layout">
.index-doctor-description .ab table.ed-collapsed tr.ed-hide{display:none!important}
.ed-toggle{display:inline-block;margin:12px 0 0;padding:8px 22px;border:2px solid #9ccc1a;border-radius:30px;background:#fff;color:#333;font:inherit;font-size:14px;cursor:pointer}
.ed-toggle:hover{background:#9ccc1a;color:#fff}
</style>
<script id="euroderm-home-layout-js">
(function(){
	var more=<?php echo wp_json_encode( $more ); ?>,less=<?php echo wp_json_encode( $less ); ?>;
	function init(){
		document.querySelectorAll('.index-doctor-description .ab table').forEach(function(t){
			if(t.dataset.edDone||t.rows.length<7){return;}
			t.dataset.edDone='1';
			t.classList.add('ed-collapsed');
			for(var i=4;i<t.rows.length;i++){t.rows[i].classList.add('ed-hide');}
			function apply(c){for(var j=4;j<t.rows.length;j++){t.rows[j].style.setProperty('display',c?'none':'table-row','important');}}
			apply(true);
			var b=document.createElement('button');
			b.type='button';b.className='ed-toggle';b.textContent=more;
			b.addEventListener('click',function(){
				var c=t.classList.toggle('ed-collapsed');apply(c);
				b.textContent=c?more:less;
			});
			t.parentNode.insertBefore(b,t.nextSibling);
		});
	}
	if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',init);}else{init();}
	window.addEventListener('load',init);
})();
</script>
	<?php
}, 99 );
