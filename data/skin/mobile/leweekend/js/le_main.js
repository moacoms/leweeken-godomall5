$(document).ready(function(){
	main_prd_rank();
	main_prd_sale();
	main_prd_new();
	main_review();
});
$(window).load(function(){
});

function main_prd_rank(){
	var swiper_length = $('.main_prd_rank .prd_title_swiper .swiper-slide').length;
	if(swiper_length>0){
		var rank_title_swiper = new Swiper(".main_prd_rank .rank_title_swiper", {
			spaceBetween: 0,
			slidesPerView: 'auto',
			freeMode: true,
			watchSlidesProgress: true,
			navigation: {
				nextEl: ".rank-swiper-button-next",
				prevEl: ".rank-swiper-button-prev",
			},
		});

		var thumb_active_index = 0;
		var max_translate_x = 0;
		
		var rank_prd_box_swiper = new Swiper(".main_prd_rank .rank_prd_swiper", {
			loop:false,
			spaceBetween: 0,
			thumbs: {
				swiper: rank_title_swiper,
			},		
			on: {
				init : function () {
					for (var i=0; i<swiper_length; i++){
						max_translate_x = max_translate_x + $(".main_prd_rank .rank_title_swiper .swiper-slide:nth-child("+(i+1)+")").width() + 20;
					}
					max_translate_x = max_translate_x - $(window).width() + 20;
				},
				slideChange: function () {
					if (thumb_active_index != $(".main_prd_rank .rank_title_swiper .swiper-slide-thumb-active").index()){
						thumb_active_index = $(".main_prd_rank .rank_title_swiper .swiper-slide-thumb-active").index();
						var translate_x = 0;
						for (var i=0; i<thumb_active_index; i++){
							translate_x	= translate_x + $(".main_prd_rank .rank_title_swiper .swiper-slide:nth-child("+(i+1)+")").width() + 20;
						}
						if(translate_x > max_translate_x) translate_x = max_translate_x;
						$(".main_prd_rank .rank_title_swiper .swiper-wrapper").css('transform','translate3d('+(-translate_x)+'px, 0px, 0px)');
					}
				}
			}	
		});
	}
}

function main_prd_sale(){
	var swiper_length = $('.main_prd_sale .prd_title_swiper .swiper-slide').length;
	if(swiper_length>0){
		var sale_title_swiper = new Swiper(".main_prd_sale .sale_title_swiper", {
			spaceBetween: 0,
			slidesPerView: 'auto',
			freeMode: true,
			watchSlidesProgress: true,
			navigation: {
				nextEl: ".rank-swiper-button-next",
				prevEl: ".rank-swiper-button-prev",
			},
		});

		var thumb_active_index = 0;
		var max_translate_x = 0;

		var sale_prd_box_swiper = new Swiper(".main_prd_sale .sale_prd_swiper", {
			loop:false,
			spaceBetween: 0,
			thumbs: {
				swiper: sale_title_swiper,
			},			
			on: {
				init : function () {
					for (var i=0; i<swiper_length; i++){
						max_translate_x = max_translate_x + $(".main_prd_sale .prd_title_swiper .swiper-slide:nth-child("+(i+1)+")").width() + 20;
					}
					max_translate_x = max_translate_x - $(window).width() + 20;
				},
				slideChange: function () {
					if (thumb_active_index != $(".main_prd_sale .prd_title_swiper .swiper-slide-thumb-active").index()){
						thumb_active_index = $(".main_prd_sale .prd_title_swiper .swiper-slide-thumb-active").index();
						var translate_x = 0;
						for (var i=0; i<thumb_active_index; i++){
							translate_x	= translate_x + $(".main_prd_sale .prd_title_swiper .swiper-slide:nth-child("+(i+1)+")").width() + 20;
						}
						if(translate_x > max_translate_x) translate_x = max_translate_x;
						$(".main_prd_sale .prd_title_swiper .swiper-wrapper").css('transform','translate3d('+(-translate_x)+'px, 0px, 0px)');
					}
				}
			}	
		});
	}
}

function main_prd_new(){
	var swiper_length = $('.main_prd_new .prd_title_swiper .swiper-slide').length;
	if(swiper_length>0){
		var new_title_swiper = new Swiper(".main_prd_new .new_title_swiper", {
			spaceBetween: 0,
			slidesPerView: 'auto',
			freeMode: true,
			watchSlidesProgress: true,
			navigation: {
				nextEl: ".rank-swiper-button-next",
				prevEl: ".rank-swiper-button-prev",
			},
		});

		var thumb_active_index = 0;
		var max_translate_x = 0;

		var new_prd_box_swiper = new Swiper(".main_prd_new .new_prd_swiper", {
			loop:false,
			spaceBetween: 0,
			thumbs: {
				swiper: new_title_swiper,
			},	
			on: {
				init : function () {
					for (var i=0; i<swiper_length; i++){
						max_translate_x = max_translate_x + $(".main_prd_new .prd_title_swiper .swiper-slide:nth-child("+(i+1)+")").width() + 20;
					}
					max_translate_x = max_translate_x - $(window).width() + 20;
				},
				slideChange: function () {
					if (thumb_active_index != $(".main_prd_new .prd_title_swiper .swiper-slide-thumb-active").index()){
						thumb_active_index = $(".main_prd_new .prd_title_swiper .swiper-slide-thumb-active").index();
						var translate_x = 0;
						for (var i=0; i<thumb_active_index; i++){
							translate_x	= translate_x + $(".main_prd_new .prd_title_swiper .swiper-slide:nth-child("+(i+1)+")").width() + 20;
						}
						if(translate_x > max_translate_x) translate_x = max_translate_x;
						$(".main_prd_new .prd_title_swiper .swiper-wrapper").css('transform','translate3d('+(-translate_x)+'px, 0px, 0px)');
					}
				}
			}			
		});
	}
}

function main_review(){
	if($('.main_review .review_swiper .swiper-slide').length>0){
		var review_swiper = new Swiper(".main_review .review_swiper", {
			pagination: {
			  el: ".review-swiper-pagination",
			  type: "fraction",
			},
			navigation: {
			  nextEl: ".review-swiper-button-next",
			  prevEl: ".review-swiper-button-prev",
			},
		});
	}
}