/**
 * This is commercial software, only users who have purchased a valid license
 * and accept to the terms of the License Agreement can install and use this
 * program.
 *
 * Do not edit or add to this file if you wish to upgrade Godomall5 to newer
 * versions in the future.
 *
 * @copyright ⓒ 2016, NHN godo: Corp.
 * @link      http://www.godo.co.kr
 * @history
 *         2017-04-24 임명선 | 최초작성
 */


$(function(){

    $(window).on({
        'scroll':function(){
            if(resizeChk != 0){
                var sc = $(this).scrollTop();
                //var h_offset = $('.top_area').innerHeight();
				var h_offset = $('.le_app_notice').length>0 ? $('.le_app_notice').height() : 0;
                if(sc > h_offset){
                    $('#header_wrap header').addClass('h_on');
                    $('#header_wrap').css('padding-top',$('#header_wrap header').outerHeight());
                    $('.fixed_btn_top').show();
                }else{
                    $('#header_wrap header').removeClass('h_on');
                    $('#header_wrap').css('padding-top',0);
                    $('.fixed_btn_top').hide();
                }
            }
        }
    });

    // 우측 메뉴
    var posY; 
    var myScroll;
    var resizeChk = 0;
    var gd_right_menu = function(){
        if($('#wrap nav').css('display') == 'none'){
            $('#wrap nav').show();
            $('nav .bg').fadeIn();
            $('nav .bg').bind('touchmove', function(e){e.preventDefault()}); //모바일 스크롤 방지
            myScroll = new IScroll('.nav_bg_box .nav_iscroll_box', { mouseWheel: true, click: true });
            gd_menu_resize();
            gd_menu_motion('0');
        }else{
            $('nav .bg').fadeOut(function(){
                $('#wrap nav').hide();
                gd_menu_resize();
            });
            myScroll.destroy();
            gd_menu_motion('-290px');
        }
    }
    var gd_menu_motion = function(width_num){
        $('.nav_bg_box .nav_box').animate({
            'margin-left': width_num
        },'5000',function(){
        
        });
    }
    var gd_iscroll_re = function(){
        myScroll.refresh();
    }

    var gd_menu_resize = function(){
        if($('#wrap nav').css('display') != 'none'){
            if($('body').css('overflow') != 'hidden') posY = $('body').scrollTop();
            //$('nav .nav_bg_box .nav_box .nav_content_box').height($(window).innerHeight()).scrollTop(0);
            $('.nav_content_bbox').height($(window).innerHeight());
            $('#wrap').height($(window).innerHeight());
            $('#wrap').css('overflow-y','scroll');
            if($('body').css('overflow') != 'hidden') $('#wrap').scrollTop(posY);
            $('#wrap, body').css('overflow','hidden');
            resizeChk = 0;
        }else{
            $('#wrap, body').removeAttr('style');
            if(resizeChk == 0){
                $('body').scrollTop(posY);
                resizeChk = 1;
            }
        }
    }
    $(window).on('resize',gd_menu_resize);
    $('.side_menu, nav .bg, .left_close').on({
        'click':function(){
            gd_right_menu();
        }
    });
    gd_menu_resize();
    //gd_right_menu();
    
    /* 카테고리 메뉴 */
    $('.category_side li a').on({
        'click':function(){
            var sidedp = $(this).parent().find(' > ul').css('display');
            if(sidedp == 'none'){
                $(this).parent().find('> ul').slideDown('fast', function(){
                    gd_iscroll_re();
                });
                $(this).addClass('on');
            }else{
                $(this).parent().find(' > ul').slideUp('fast', function(){
                    gd_iscroll_re();
                });
                $(this).removeClass('on');
            }
        }
    });
    /* 좌측 탭메뉴 */
    var tabmenu_idx = 0;
    $('.nav_tabmenu_box .nav_tabmenu li').on({
        'click':function(){
            var idx = $(this).index();
            if(tabmenu_idx == idx) return; 
            tabmenu_idx = idx;
            $('.nav_tabmenu_box .nav_tabmenu li').removeClass('on');
            $(this).addClass('on');
            $('.nav_tabmenu_box .tab_menu0, .tab_menu1').hide();
            $('.nav_tabmenu_box .tab_menu'+idx).fadeIn('fast', function(){
                gd_iscroll_re();
            });
            
            
        }
    });

    // 장바구니 이동 레이어창 닫기 클릭
    $('body').on('click', '.add_cart_layer .btn_close', function(e) {
        $('#addCartLayer').addClass('dn');
        $('#layerDim').addClass('dn');
    });

    // 찜리스트 레이어창 닫기 클릭
    $('body').on('click', '.add_wish_layer .btn_close', function(e) {
        $('#addWishLayer').addClass('dn');
        $('#layerDim').addClass('dn');
    });
});

// 체크박스 처리 로직 초기화
function gd_init_checkbox_ui() {
    $(document).on('click', 'input[type=radio]', function(e){
        $(this).parents('form:first').find("input[name='" + $(this).prop("name") + "']").each(function() {
            if ($(this).prop("checked")) {
                $("label[for=" + $(this).attr("id") + "]").addClass("on");
            } else {
                $("label[for=" + $(this).attr("id") + "]").removeClass("on");
            }
        });
    });

    $(document).on('click', 'input[type=checkbox]', function(e){
        if($(this).prop('readonly') === false) {
            if($(this).prop("checked")) {
                $("label[for="+$(this).attr("id")+"]").addClass("on");
            } else {
                $("label[for="+$(this).attr("id")+"]").removeClass("on");
            }
        } else {
            e.preventDefault();
        }
    });
}

// 함수 호출
$(document).ready(function() {
    gd_init_checkbox_ui();

	le_swiper_cate();	
	le_filter_layer();
});

$(window).load(function(){	
	le_scroll();	
	le_goods_img();
});

function le_swiper_cate(){
	if($('.le_swiper_cate .swiper-slide').length>3){
		var swiper = new Swiper(".le_swiper_cate", {
			slidesPerView: "auto",
			spaceBetween: 20,
			freeMode: true,
			navigation: {
				nextEl: ".swiper-button-next",
				prevEl: ".swiper-button-prev",
			},
		});
	}
}

function le_scroll(){
	var before_y = document.documentElement.scrollTop;

	$(window).scroll(function (e) {
		var scroll_y = $(window).scrollTop();

		if (scroll_y > 50) {
			if(before_y < scroll_y ){	
				$('body').removeClass('scroll_up');
				$('body').addClass('scroll_down');			
			} else {					
				$('body').removeClass('scroll_down');
				$('body').addClass('scroll_up');
			}
		} else {
			$('body').removeClass('scroll_up');
			$('body').removeClass('scroll_down');
		}
		before_y = scroll_y;
	}).scroll();
}

function le_magazine_recommend(bdId, sno) {
    $.get('../board/board_ps.php', {
        'mode': 'recommend',
        'bdId': bdId,
        'sno': sno
    }, function (data, status) {
        if (status == 'success') {
            alert(data['message']);
            $('#PJ_board_recommend_'+bdId+'_'+sno).html(data['recommendCount']);
        }
        else {
            alert('request fail. ajax status (' + status + ')');
        }
    }, 'json');
}

function le_copy_url(){
	var dummy   = document.createElement("input");
	var text    = location.href;
	
	document.body.appendChild(dummy);
	dummy.value = text;
	dummy.select();
	document.execCommand("copy");
	document.body.removeChild(dummy);

	alert("URL이 클립보드에 복사되었습니다"); 
}

function le_move_top(){
    $('body,html').animate({scrollTop:0},400);
}

function le_filter_layer(){
	$('.goods_arr_box .goods_sort .goods_filter li a').click(function(e){
		$('#le_filter_layer').addClass('show');
		$('#le_filter_layer').find('.filter_box.'+$(this).data('target')).animate({
            'right': 0
        },'5000',function(){
		});
	});

	$('#le_filter_layer .btn_close').click(function(e){
		$('#le_filter_layer .filter_box').each(function(){
			$('#le_filter_layer').removeClass('show');
			if($(this).css('right') == '0px'){
				$(this).animate({
					'right': '-120%'
				},'5000',function(){
				});
				console.log('if:'+$(this).css('margin-right'));
			} else {
				console.log('else:'+$(this).css('margin-right'));
			}
		});		
	});
}								  
							  
function le_goods_img(){

    if($('.goods_prd_img .img_box .img').length>0){
        console.log($('.goods_prd_img .img_box .img').length);
        $('.goods_prd_img .img_box .img').each(function(){
			$(this).css('background-image','url('+$(this).find('img').attr('src')+')');
		});		
	}
}