$(document).ready(function(){
	main_bn_list();

	main_prd_rank();
	main_prd_live();
	main_prd_sale();
	main_prd_new();

	main_magazine();
	main_selecterior();
	main_review();
});
$(window).load(function(){
});

function main_bn_list(){
	if($('.main_bn_list .bn_swiper .swiper-slide').length>0){
		var bn_swiper = new Swiper(".main_bn_list .bn_swiper", {
			slidesPerView: 6,
			spaceBetween: 40,
			loop: true,
			navigation: {
			  nextEl: ".bn-swiper-button-next",
			  prevEl: ".bn-swiper-button-prev",
			},
		});
	}
}

var rank_title_swiper=null;
var rank_prd_box_swiper=null;
function main_prd_rank(){
	var swiper_length = $('.main_prd_rank .prd_title_swiper .swiper-slide').length;
	if(swiper_length>0){
		rank_title_swiper = new Swiper(".main_prd_rank .rank_title_swiper", {
			spaceBetween: 0,
			slidesPerView: 'auto',
			//freeMode: true,
			watchSlidesProgress: true,
			navigation: {
				nextEl: ".rank-swiper-button-next",
				prevEl: ".rank-swiper-button-prev",
			},
		});

		var thumb_active_index = 0;
		var max_translate_x = 0;
		
		rank_prd_box_swiper = new Swiper(".main_prd_rank .rank_prd_swiper", {
			loop:false,
			spaceBetween: 0,
			navigation: {
				nextEl: ".rank-prd-swiper-button-next",
				prevEl: ".rank-prd-swiper-button-prev",
			},
			thumbs: {
				swiper: rank_title_swiper,
				//autoScrollOffset:1,
			},
			on: {
				init : function () {
					/*for (var i=0; i<swiper_length; i++){
						max_translate_x = max_translate_x + $(".main_prd_rank .rank_title_swiper .swiper-slide:nth-child("+(i+1)+")").width() + 20;
					}
					max_translate_x = max_translate_x - $(".rank_prd_swiper").width();*/
				},
				slideChange: function () {
					/*if (thumb_active_index != $(".main_prd_rank .rank_title_swiper .swiper-slide-thumb-active").index()){
						thumb_active_index = $(".main_prd_rank .rank_title_swiper .swiper-slide-thumb-active").index();
						var translate_x = 0;
						for (var i=0; i<thumb_active_index; i++){
							translate_x	= translate_x + $(".main_prd_rank .rank_title_swiper .swiper-slide:nth-child("+(i+1)+")").width() + 20;
						}
						if(translate_x > max_translate_x) translate_x = max_translate_x;
						$(".main_prd_rank .rank_title_swiper .swiper-wrapper").css('transform','translate3d('+(-translate_x)+'px, 0px, 0px)');
					}*/
				}
			}	
		});
	}
}

var live_title_swiper=null;
function main_prd_live(){
	var swiper_length = $('.main_prd_live .prd_title_swiper .swiper-slide').length;
	if(swiper_length>0){
		live_title_swiper = new Swiper(".main_prd_live .live_title_swiper", {
			spaceBetween: 0,
			slidesPerView: 'auto',
			freeMode: true,
			watchSlidesProgress: true,
			navigation: {
				nextEl: ".live-swiper-button-next",
				prevEl: ".live-swiper-button-prev",
			},
		});

		var thumb_active_index = 0;
		var max_translate_x = 0;
		
		var live_prd_box_swiper = new Swiper(".main_prd_live .live_prd_swiper", {
			loop:false,
			spaceBetween: 0,
			thumbs: {
				swiper: live_title_swiper,
			},		
			on: {
				init : function () {
					for (var i=0; i<swiper_length; i++){
						max_translate_x = max_translate_x + $(".main_prd_live .live_title_swiper .swiper-slide:nth-child("+(i+1)+")").width() + 20;
					}
					max_translate_x = max_translate_x - $(window).width() + 20;
				},
				slideChange: function () {
					if (thumb_active_index != $(".main_prd_live .live_title_swiper .swiper-slide-thumb-active").index()){
						thumb_active_index = $(".main_prd_live .live_title_swiper .swiper-slide-thumb-active").index();
						var translate_x = 0;
						for (var i=0; i<thumb_active_index; i++){
							translate_x	= translate_x + $(".main_prd_live .live_title_swiper .swiper-slide:nth-child("+(i+1)+")").width() + 20;
						}
						if(translate_x > max_translate_x) translate_x = max_translate_x;
						$(".main_prd_live .live_title_swiper .swiper-wrapper").css('transform','translate3d('+(-translate_x)+'px, 0px, 0px)');
					}
				}
			}	
		});
	}
}

var sale_title_swiper=null;
function main_prd_sale(){
	var swiper_length = $('.main_prd_sale .prd_title_swiper .swiper-slide').length;
	if(swiper_length>0){
		sale_title_swiper = new Swiper(".main_prd_sale .sale_title_swiper", {
			spaceBetween: 0,
			slidesPerView: 'auto',
			freeMode: true,
			watchSlidesProgress: true,
			navigation: {
				nextEl: ".sale-swiper-button-next",
				prevEl: ".sale-swiper-button-prev",
			},
		});

		var thumb_active_index = 0;
		var max_translate_x = 0;

		var sale_prd_box_swiper = new Swiper(".main_prd_sale .sale_prd_swiper", {
			loop:false,
			spaceBetween: 0,
			navigation: {
				nextEl: ".sale-prd-swiper-button-next",
				prevEl: ".sale-prd-swiper-button-prev",
			},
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

var new_title_swiper=null;
function main_prd_new(){
	var swiper_length = $('.main_prd_new .prd_title_swiper .swiper-slide').length;
	if(swiper_length>0){
		new_title_swiper = new Swiper(".main_prd_new .new_title_swiper", {
			spaceBetween: 0,
			slidesPerView: 'auto',
			freeMode: true,
			watchSlidesProgress: true,
			navigation: {
				nextEl: ".new-swiper-button-next",
				prevEl: ".new-swiper-button-prev",
			},
		});

		var thumb_active_index = 0;
		var max_translate_x = 0;

		var new_prd_box_swiper = new Swiper(".main_prd_new .new_prd_swiper", {
			loop:false,
			spaceBetween: 0,
			navigation: {
				nextEl: ".new-prd-swiper-button-next",
				prevEl: ".new-prd-swiper-button-prev",
			},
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

function main_magazine(){
	if($('.main_magazine .magazine_swiper .swiper-slide').length>0){
		var review_swiper = new Swiper(".main_magazine .magazine_swiper", {
			slidesPerView: 3,
			spaceBetween: 40,
			navigation: {
			  nextEl: ".magazine-swiper-button-next",
			  prevEl: ".magazine-swiper-button-prev",
			},
		});
	}
}

function main_selecterior(){
	if($('.main_magazine .selecterior_swiper .swiper-slide').length>0){
		var review_swiper = new Swiper(".main_magazine .selecterior_swiper", {
			slidesPerView: 3,
			spaceBetween: 40,
			navigation: {
			  nextEl: ".selecterior-swiper-button-next",
			  prevEl: ".selecterior-swiper-button-prev",
			},
		});
	}
}

function main_review(){
	if($('.main_review .review_swiper .swiper-slide').length>0){
		var review_swiper = new Swiper(".main_review .review_swiper", {
			slidesPerView: 5,
			spaceBetween: 40,
			navigation: {
			  nextEl: ".review-swiper-button-next",
			  prevEl: ".review-swiper-button-prev",
			},
		});
	}
}