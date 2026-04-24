$(document).ready(function(){
    $('.more_btn_box button').click(function(){
        var page = parseInt($(this).data('page')) + 1;
        var mode = $(this).data("mode");
        var searchPeriod = parseInt($('.check_option_inner').val());
        $.get('./list.php?bdId=goodsreview&mypageFl=y&writable=y', {'listMode' : 'data', 'page' : page, 'mode' : mode, 'searchPeriod' : searchPeriod}, function (data) {
            if ($(data).find("div.my_goods.no").length) {
                alert("더이상 주문내역이 없습니다.");
            } else {
                var html = $(data);
                $('#orderlist_more', html).remove();
                $('#orderlist_more').append($('#mypageOrderlist', html).html());
                $('.more_btn_box button').data('page', page);
            }
        });
    })
    // 검색기간 선택
    if ($('.check_option_inner').length) {
        $('.check_option_inner').change(function (e) {
            $('#frmDateSearch').submit();
        });
    }
});