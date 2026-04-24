
// 모아컴즈 : 20220629 : 클립보드 복사
function socialShare(url, title)
{
    $('.social_share').remove();

    $.ajax('../share/social_share.php', {
        data: {'shareUrl':url, title : title},
        method: "POST",
        success: function (data) {
            $('#wrap').append(data);
        }
    });
}

// url 파라미터값 변경
function gd_replace_url_param(url, paramName, paramValue){
    var pattern = new RegExp('\\b(' + paramName + '=).*?(&|$)');

    if (paramValue == null) {
        paramValue = '';
    }

    if (url.search(pattern) >= 0) {
        return url.replace(pattern,'$1' + paramValue + '$2');
    }

    return url + (url.indexOf('?') > 0 ? '&' : '?') + paramName + '=' + paramValue
}
