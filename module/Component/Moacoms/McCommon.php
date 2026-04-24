<?php

namespace Component\Moacoms;

use Component\Database\DBTableField;
use Cookie;
use Exception;
use Globals;
use Request;
use Session;

// 모아컴즈 : 공통함수
class McCommon extends \Component\AbstractComponent
{
    // 암호화
    static public function AES256($plainText, $encode = true)
    {
        $password = 'bigcoffee1234567';
        $password = substr(hash('sha256', $password, true), 0, 32);

        $iv = chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0) . chr(0x0);

        if($encode)
            return base64_encode(openssl_encrypt($plainText, 'aes-256-cbc', $password, OPENSSL_RAW_DATA, $iv));
        else
            return openssl_decrypt(base64_decode($plainText), 'aes-256-cbc', $password, OPENSSL_RAW_DATA, $iv);
    }

    static public function uuid() {
        // Generate 128 bit random sequence
        $randmax_bits = strlen(base_convert(mt_getrandmax(), 10, 2));  // how many bits is mt_getrandmax()
        $x = '';
        while (strlen($x) < 128) {
            $maxbits = (128 - strlen($x) < $randmax_bits) ? 128 - strlen($x) :  $randmax_bits;
            $x .= str_pad(base_convert(mt_rand(0, pow(2,$maxbits)), 10, 2), $maxbits, "0", STR_PAD_LEFT);
        }

        // break into fields
        $a = array();
        $a['time_low_part'] = substr($x, 0, 32);
        $a['time_mid'] = substr($x, 32, 16);
        $a['time_hi_and_version'] = substr($x, 48, 16);
        $a['clock_seq'] = substr($x, 64, 16);
        $a['node_part'] =  substr($x, 80, 48);

        // Apply bit masks for "random or pseudo-random" version per RFC
        $a['time_hi_and_version'] = substr_replace($a['time_hi_and_version'], '0100', 0, 4);
        $a['clock_seq'] = substr_replace($a['clock_seq'], '10', 0, 2);

        // Format output
        return sprintf('%s-%s-%s-%s-%s',
            str_pad(base_convert($a['time_low_part'], 2, 16), 8, "0", STR_PAD_LEFT),
            str_pad(base_convert($a['time_mid'], 2, 16), 4, "0", STR_PAD_LEFT),
            str_pad(base_convert($a['time_hi_and_version'], 2, 16), 4, "0", STR_PAD_LEFT),
            str_pad(base_convert($a['clock_seq'], 2, 16), 4, "0", STR_PAD_LEFT),
            str_pad(base_convert($a['node_part'], 2, 16), 12, "0", STR_PAD_LEFT));
    }

    // 모아컴즈 : 20200418 : 추천인 가입 쿠폰 발급 여부(회원선택쿠폰)
    public function getMemberChoiceCoupon($member)
    {
        $recommPolicy = gd_policy('member.joinRecommBenefit');
        if($member['mc_recommCouponFl'] == 'y' && $recommPolicy['me']['memberChoiceCouponFl'] == 'y') {
            // 선택 가능한 개수
            return $recommPolicy['me']['memberChoiceCouponAllowCount'];
        }
        else return '';
    }

    // 모아컴즈 : 20200713 : Controller의 Page값을 Array화 함(중간 Componet 함수의 Page 사용 충돌 방지)
    static public function getJsonPage($_this)
    {
        return json_decode(json_encode($_this->getData('page'), JSON_UNESCAPED_UNICODE), true);
    }

    // 모아컴즈 : 20200713 : Controller의 Array화 한 Page값을 원상 복귀 함(중간 Componet 함수의 Page 사용 충돌 방지)
    static public function setJsonPage($_this, $pageInfo)
    {
        $page = $_this->getData('page');
        $page->page = $pageInfo['page'];
        $page->recode = $pageInfo['recode'];
        $page->block = $pageInfo['block'];
        $page->icon = $pageInfo['icon'];
        $page->design = $pageInfo['design'];
    }

    // 모아컴즈 : 20200814 : 회원선택쿠폰 배너 노출용, 로그인한 적이 없고, 다른 루트를 통해 들어온 경우만 접속 카운트 기록
    static public function setNewMemberBanner($currentController, $allowBanner = false)
    {
        // 초기화
//        Cookie::set('mc_existSignin', '');
//        Cookie::set('mc_connectCount', '');
//        Cookie::set('mc_popupNewMemberClosed','');


        $fileUri = Request::getFileUri();
        if($fileUri == '') $fileUri = 'index.php';
        $currentController->setData('fileuri', $fileUri);

        //echo Request::getFileUri();
        if($allowBanner || in_array($fileUri, array('index.php', 'goods_list.php', 'goods_view.php', 'goods_search.php', 'coupon_book.php')))
        {

            $memberChoiceConfig = gd_policy('coupon.memberChoice');

            if(gd_is_login()) {
                // 회원가입일로부터 X일 이내에만 회원선택쿠폰 배너 표시
                $regDt = date('Y-m-d H:i:s', strtotime(\Session::get('member.memberRegDt').'+'.$memberChoiceConfig['bannerExpireDays'].' day'));
                //if($regDt > date('Y-m-d H:i:s')) {
                $currentController->setData('mc_allowBanner', 'signin');
                //}
            }
            // 로그인 이력이 없는 신규유입 사용자
            else if(!Cookie::get('mc_existSignin')) {
//            else if(Cookie::get('mc_existSignin')) {

                // 접속 횟수가 X회 이하인 경우만 배너 표시
                if(Cookie::get('mc_connectCount') <= $memberChoiceConfig['bannerConnectCount']) {
                    // 이전 페이지가 빅커피 페이지 아닌 경우만 카운트 함
                    if(!strpos(Request::getReferer(), 'bigcoffee.')) {
                        $connectCount = Cookie::get('mc_connectCount');
                        Cookie::set('mc_connectCount', ++$connectCount, 0);
                    }

                    // 비회원
                    $currentController->setData('mc_allowBanner', 'signout');
                }
            }
        }
    }

    // App User Agent 정보 조회
    static public function getAppInfo()
    {
        $json = null;
        if(strpos(\Request::server()->get('HTTP_USER_AGENT'), 'jsWebView=')) {
            $userAgent = explode(',',\Request::server()->get('HTTP_USER_AGENT'));
            foreach($userAgent as $val) {
                if(strpos($val, 'jsWebView=')) {
                    $val = substr($val, strlen('jsWebView='), strlen($val));
                    $json = json_decode(base64_decode($val), true);
                }
            }

            try {
                if($json['data']) $json['data'] = json_decode($json['data'], true);
            } catch (\Exception $e) {}

            // 메인 배너 표시 여부
            gd_isset(\Cookie::get('showMainBannerFl'), true);
            $json['showMainBannerFl'] = \Cookie::get('showMainBannerFl');

            // 앱 최초 설치 보상 팝업
            $json['showFirstSigninBenefitFl'] = Session::get('member.showFirstSigninBenefitFl');
            gd_isset($json['showFirstSigninBenefitFl'], '');
            if(\Request::server()->get('REQUEST_URI') == '/') {
                Session::set('member.showFirstSigninBenefitFl', '');
            }
        }

        return $json;
    }

    //         McCommon::logger("order.test", "중복 구매 확인", $memberInfo);
    static public function logger($filename="logger", $logMsg="logger", $logData=""){
        $log  = date("Y-m-d H:i:s")." [".Request::getRemoteAddress()."] || $logMsg : ".print_r($logData,1).PHP_EOL;
        file_put_contents(\App::getUserBasePath().'/data/log/moacoms/'.$filename.'.'.date("Ymd").'.log', $log, FILE_APPEND);
    }
}