<?php

/**
 * This is commercial software, only users who have purchased a valid license
 * and accept to the terms of the License Agreement can install and use this
 * program.
 *
 * Do not edit or add to this file if you wish to upgrade Godomall5 to newer
 * versions in the future.
 *
 * @copyright ⓒ 2016, NHN godo: Corp.
 * @link http://www.godo.co.kr
 */
namespace Component\Goods;

use Component\PlusShop\PlusReview\PlusReviewConfig;
use Component\Database\DBTableField;
use Component\ExchangeRate\ExchangeRate;
use Component\Member\Group\Util;
use Component\Validator\Validator;
use Framework\Debug\Exception\AlertRedirectException;
use Cookie;
use Exception;
use Framework\Utility\ArrayUtils;
use Framework\Utility\SkinUtils;
use Framework\Utility\StringUtils;
use Globals;
use Request;
use Session;
use UserFilePath;
use Framework\Utility\DateTimeUtils;
use App;

/**
 * 상품 class
 */
class Goods extends \Bundle\Component\Goods\Goods
{
    private $_kcmarkUrl = 'http://www.safetykorea.kr/search/searchPop?certNum=';
    private $_nKcmarkUrl = 'https://rra.go.kr/ko/license/A_c_search.do';

    // 2022.06 상품리스트 및 상세 성능개선
    private $timeSaleInfo;
    private $optionStock;
    private $goodsListSortLinkFl;
    private $soldOutDisplayFl;
    private $goodsSortFl;
    private $coupon;
    private $couponConfig;
    private $goodsCouponDownList;

    public function __construct()
    {
        parent::__construct();

        // 상품 대표색상 (2022.06 상품리스트 및 상세 성능개선)
        $this->goodsColorList = $this->getGoodsColorList(true);

        // 쿠폰 설정 정보 (2022.06 상품리스트 및 상세 성능개선)
        $this->couponConfig = gd_policy('coupon.config');

        // 상품의 해당 쿠폰 리스트용 전체 쿠폰 리스트 (2022.06 상품리스트 및 상세 성능개선)
        if ($this->couponConfig['couponUseType'] == 'y') {
            $this->coupon = \App::load('\\Component\\Coupon\\Coupon');
            $this->goodsCouponDownList = $this->coupon->getGoodsCouponDownListAll();
        }
    }
    /**
     * 상품 정보 출력 (상품 상세)
     *
     * @param string $goodsNo 상품 번호
     *
     * @return array 상품 정보
     * @throws Except
     */
    public function getGoodsView($goodsNo)
    {
        $mallBySession = SESSION::get(SESSION_GLOBAL_MALL);

        // Validation - 상품 코드 체크
        if (Validator::required($goodsNo, true) === false) {
            throw new Exception(__('상품 코드를 확인해주세요.'));
        }

        // 필드 설정
        $arrExcludeGoods = ['goodsIconStartYmd', 'goodsIconEndYmd', 'goodsIconCdPeriod', 'goodsIconCd', 'memo'];
        $arrFieldGoods = DBTableField::setTableField('tableGoods', null, $arrExcludeGoods, 'g');
        $this->db->strField = implode(', ', $arrFieldGoods) . ',
            ( if (g.soldOutFl = \'y\' , \'y\', if (g.stockFl = \'y\' AND g.totalStock <= 0, \'y\', \'n\') ) ) as soldOut,
            ( if (g.' . $this->goodsSellFl . ' = \'y\', g.' . $this->goodsSellFl . ', \'n\')  ) as orderPossible';

        // 조건절 설정
        //if(!Session::has('manager.managerId')) $arrWhere[] = 'g.' . $this->goodsDisplayFl . ' = \'y\'';
        $arrWhere[] = 'g.delFl = \'n\'';
        $arrWhere[] = 'g.applyFl = \'y\'';

        $this->db->strWhere = implode(' AND ', $arrWhere);

        // 상품 기본 정보
        $getData = $this->getGoodsInfo($goodsNo);

        // 삭제된 상품에 접근시 예외 처리
        if(empty($getData)) {
            throw new Exception(__('해당 상품은 현재 구매가 불가한 상품입니다.'));
        }

        // 모아컴즈 HD : 20220408 : 관부가세
        if($getData['duty_open']){
            $dutyClass = \App::load('\\Component\\Moacoms\\McDuty');
            $duty = $dutyClass->getDutyList();
            $duty = $duty['data'][$getData['duty']-1];


            if($duty['dutyType1']){
                //$dutyType1 기준가격 1
                if($duty['dutyType1'] == 'price1'){//판매가격
                    $dutyType1 = $getData['goodsPrice'];
                }else if($duty['dutyType1'] == 'price2'){//소비자가격
                    $dutyType1 = $getData['fixedPrice'];
                }else if($duty['dutyType1'] == 'price3'){//매입가격
                    $dutyType1 = $getData['costPrice'];
                }else if($duty['dutyType1'] == 'price4'){//공급가격
                    $dutyType1 = $getData['goodsPrice'];
                }

                $dutyType1 = floor($dutyType1/100) * 100; // 소수점 삭제

                if($dutyType1 >= $duty['price1']){
                    if($duty['dutyType2'] == 'price1'){//판매가격
                        $dutyType2 = $getData['goodsPrice'];
                    }else if($duty['dutyType2'] == 'price2'){//소비자가격
                        $dutyType2 = $getData['fixedPrice'];
                    }else if($duty['dutyType2'] == 'price3'){//매입가격
                        $dutyType2 = $getData['costPrice'];
                    }else if($duty['dutyType2'] == 'price4'){//공급가격
                        $dutyType2 = $getData['goodsPrice'];
                    }
                }else{ //기준가격이 미달일 경우 0원 처리
                    $dutyType2 = 0;
                }
                if($getData['duty'] == 0){
                    $getData['goods_duty'] = $getData['duty_price'];
                }else{
                    $getData['goods_duty'] = floor( ($dutyType2*($duty['percent']/100)) / 1000 ) * 1000;  ;
                }
            }else{
                $getData['goods_duty'] = $getData['duty_price'];
            }
        }
        // 관부가세 끝

        // 아이콘 테이블 분리로 인한 추가
        $tmpGoodsIcon = [];
        $iconList = $this->getGoodsDetailIcon($goodsNo);
        foreach ($iconList as $iconKey => $iconVal) {
            if ($iconVal['iconKind'] == 'pe') {
                if (empty($iconVal['goodsIconStartYmd']) === false && empty($iconVal['goodsIconEndYmd']) === false && empty($iconVal['goodsIconCd']) === false && strtotime($iconVal['goodsIconStartYmd']) <= time() && strtotime($iconVal['goodsIconEndYmd']) >= time()) {
                    $tmpGoodsIcon[] = $iconVal['goodsIconCd'];
                }
            }

            if ($iconVal['iconKind'] == 'un') {
                $tmpGoodsIcon[] = $iconVal['goodsIconCd'];
            }
        }

        $getData['goodsIcon'] = implode(INT_DIVISION,$tmpGoodsIcon);

        //상품 혜택 정보
        $goodsBenefit = \App::load('\\Component\\Goods\\GoodsBenefit');
        $getData = $goodsBenefit->goodsDataFrontConvert($getData,null,'goodsIcon');

        if (empty($getData) === true && !Session::has('manager.managerId')) {
            throw new Exception(__('해당 상품은 쇼핑몰 노출안함 상태로 검색되지 않습니다.'));
        }

        // 승인중인 상품에 대한 접근 예외 처리
        if ($getData['applyFl'] != 'y') {
            throw new Exception(__('본 상품은 접근이 불가능 합니다.'));
        }

        // 브랜드 정보
        if (empty($getData['brandCd']) === false) {
            $brand = \App::load('\\Component\\Category\\Brand');
            $getData['brandNm'] = $brand->getCategoryData($getData['brandCd'], null, 'cateNm')[0]['cateNm'];
        } else {
            $getData['brandNm'] = '';
        }

        if($mallBySession) {
            $arrFieldGoodsGlobal = DBTableField::setTableField('tableGoodsGlobal',null,['mallSno']);
            $strSQLGlobal = "SELECT gg." . implode(', gg.', $arrFieldGoodsGlobal) . " FROM ".DB_GOODS_GLOBAL." as gg WHERE   gg.goodsNo  = ".$getData['goodsNo']." AND gg.mallSno = ".$mallBySession['sno'];
            $tmpData = $this->db->query_fetch($strSQLGlobal,null,false);
            if($tmpData) $getData = array_replace_recursive($getData, array_filter(array_map('trim',$tmpData)));
        }
        //카테고리 정보
        $cate = \App::load('\\Component\\Category\\Category');
        $tmpCategoryList = $cate->getCateCd($getData['goodsNo']);
        if($tmpCategoryList) {
            foreach($tmpCategoryList as $k => $v) {
                $categoryList[$v] = gd_htmlspecialchars_decode($cate->getCategoryPosition($v));
            }
        }
        if($categoryList) $getData['categoryList'] = $categoryList;

        // 대표카테고리명 정보
        if (empty($getData['cateCd']) === false) {
            $getData['cateNm'] = $cate->getCategoryData($getData['cateCd'], null, 'cateNm')[0]['cateNm'];
        } else {
            $getData['cateNm'] = '';
        }

        // 추가항목 정보
        $getData['addInfo'] = $this->getGoodsAddInfo($goodsNo); // 추가항목 정보

        // 이미지 정보
        $tmp['image'] = $this->getGoodsImage($goodsNo, ['detail', 'magnify']);

        // 상품 아이콘
        if ($getData['goodsIcon']) {
            $tmp['goodsIcon'] = $this->getGoodsIcon($getData['goodsIcon']);
        }

        // 상품 아이콘
        if ($getData['goodsBenefitIconCd']) {
            $tmp['goodsBenefitIconCd'] = $this->getGoodsIcon($getData['goodsBenefitIconCd']);
        }

        $imgConfig = gd_policy('goods.image');

        //품절상품 설정
        if(Request::isMobile()) {
            $soldoutDisplay = gd_policy('soldout.mobile');
        } else {
            $soldoutDisplay = gd_policy('soldout.pc');
        }

        // 상품 이미지 처리
        $getData['magnifyImage'] = 'n';
        if (empty($tmp['image'])) {
            $getData['image']['detail'][0] = '';
            $getData['image']['thumb'][0] = '';
        } else {
            foreach ($tmp['image'] as $key => $val) {
                $imageHeightSize = '';
                if ($imgConfig['imageType'] == 'fixed') {
                    foreach ($imgConfig[$val['imageKind']] as $k => $v) {
                        if (stripos($k, 'size') === 0) {
                            if ($val['imageSize'] == $v) {
                                $imageHeightSize = $imgConfig[$val['imageKind']]['h' . $k];
                                break;
                            }
                        }
                    }
                }

                // 이미지 사이즈가 없는 경우
                if (empty($val['imageSize']) === true) {
                    $imageSize = $imgConfig[$val['imageKind']]['size1'];
                } else {
                    $imageSize = $val['imageSize'];
                }

                //실제 이미지 사이즈가 있는 경우
                if($val['imageRealSize']) {
                    $imageSize = explode(",",$val['imageRealSize'])[0];
                }

                // 모바일샵 접속인 경우
                if (Request::isMobile()) {
                    $imageSize = 140;
                    $imageHeightSize = '';
                }

                $getData['image'][$val['imageKind']]['img'][] = gd_html_preview_image($val['imageName'], $getData['imagePath'], $getData['imageStorage'], $imageSize, 'goods', $getData['goodsNm'], null, false, false, $imageHeightSize);

                $getData['image'][$val['imageKind']]['thumb'][] = gd_html_preview_image($val['imageName'], $getData['imagePath'], $getData['imageStorage'], 68, 'goods', $getData['goodsNm'], null, false, true);

                if ($val['imageKind'] == 'magnify') {
                    $getData['magnifyImage'] = 'y';
                }
            }
            if (isset($getData['image']) === false) {
                $getData['image']['detail'][0] = '';
                $getData['image']['thumb'][0] = '';
            }
        }

        // 소셜 공유용 이미지 처리(이미지 없는경우 빈 이미지 출력되도록 수정)
        $socialShareImage = SkinUtils::imageViewStorageConfig($tmp['image'][0]['imageName'], $getData['imagePath'], $getData['imageStorage'], $imageSize, 'goods');
        $getData['social'] = $socialShareImage[0];


        // 상품 혜택 아이콘 처리
        $getData['goodsIcon'] = '';
        $getData['goodsBenefitIconCd'] = '';
        if (empty($tmp['goodsBenefitIconCd']) === false) {
            foreach ($tmp['goodsBenefitIconCd'] as $key => $val) {
                $getData['goodsIcon'] .= gd_html_image(UserFilePath::icon('goods_icon', $val['iconImage'])->www(), $val['iconNm']) . ' ';
            }
        }

        // 상품 아이콘 처리
        if (empty($tmp['goodsIcon']) === false) {
            foreach ($tmp['goodsIcon'] as $key => $val) {
                $getData['goodsIcon'] .= gd_html_image(UserFilePath::icon('goods_icon', $val['iconImage'])->www(), $val['iconNm']) . ' ';
            }
        }


        // 옵션 체크, 옵션 사용인 경우
        if ($getData['optionFl'] === 'y') {
            // 옵션 & 가격 정보
            $getData['option'] = gd_htmlspecialchars($this->getGoodsOption($goodsNo, $getData));
            if($getData['option']) {
                $getData['optionEachCntFl'] = 'many'; // 옵션 개수
                if (empty($getData['option']['optVal'][2]) === true) {
                    $getData['optionEachCntFl'] = 'one'; // 옵션 개수

                    // 분리형 옵션인데 옵션이 하나인 경우 일체형으로 변경
                    if ($getData['optionDisplayFl'] == 'd') {
                        $getData['optionDisplayFl'] = 's';
                    }
                }


                // 상품 옵션 아이콘
                $tmp['optionIcon'] = $this->getGoodsOptionIcon($goodsNo);

                if (empty($tmp['optionIcon']) === false) {
                    $imageSize = $imgConfig['detail'];
                    foreach ($tmp['optionIcon'] as $key => $val) {
                        if (empty($val['goodsImage']) === false) {
                            $getData['optionIcon']['goodsImage'][$val['optionValue']] =SkinUtils::imageViewStorageConfig($val['goodsImage'], $getData['imagePath'], $getData['imageStorage'], '100', 'goods')[0];
                            if( $getData['optionImageDisplayFl'] =='y') {
                                $optionImagePreview = gd_html_preview_image($val['goodsImage'], $getData['imagePath'], $getData['imageStorage'], $imageSize, 'goods', $getData['goodsNm'], null, false, false);;
                                $getData['image']['detail']['img'][] =$optionImagePreview;
                                $getData['image']['detail']['thumb'][] = $optionImagePreview;
                            }
                        }
                    }
                    // 옵션 값을 json_encode 처리함
                    //$getData['optionIcon'] = json_encode($getData['optionIcon']);
                }
                // 분리형 옵션인 경우
                if ($getData['optionDisplayFl'] == 'd') {
                    // 옵션명
                    $getData['optionName'] = explode(STR_DIVISION, $getData['optionName']);

                    // 첫번째 옵션 값
                    $getData['optionDivision'] = $getData['option']['optVal'][1];

                    // 분리형 다중옵션 경우 첫번째 옵션의 재고량 및 옵션품절상태 조회
                    if (method_exists($this, 'getOptionValueStock') && is_array($getData['optionDivision']) === true) {
                        foreach ($getData['optionDivision'] as $key => $value) {
                            $getData['optionDivisionStock'][$key] = $this->getOptionValueStock($goodsNo, [$value]);
                        }
                    }

                    unset($getData['option']['optVal']);
                    // 일체형 옵션인 경우
                } else if ($getData['optionDisplayFl'] == 's') {
                    unset($getData['option']['optVal']);

                    // 옵션명
                    $getData['optionName'] = str_replace(STR_DIVISION, '/', $getData['optionName']);

                    foreach ($getData['option'] as $key => $val) {

                        if($getData['optionIcon']['goodsImage'][$val['optionValue1']]) {
                            $getData['option'][$key]['optionImage'] = $getData['optionIcon']['goodsImage'][$val['optionValue1']];
                        }

                        $optionValue[$key] = [];
                        for ($i = 1; $i <= DEFAULT_LIMIT_OPTION; $i++) {
                            if (is_null($val['optionValue' . $i]) === false && strlen($val['optionValue' . $i]) > 0) {
                                $optionValue[$key][] = $val['optionValue' . $i];
                            }
                            unset($getData['option'][$key]['optionValue' . $i]);
                        }
                        $getData['option'][$key]['optionValue'] = implode('/', $optionValue[$key]);
                    }
                }

                $getData['stockCnt'] = $getData['option'][0]['stockCnt'];

            } else {
                throw new Exception(__('상품 옵션을 확인해주세요.'));
            }
        } else {
            $getData['option'] = gd_htmlspecialchars($this->getGoodsOption($goodsNo, $getData));
            $getData['stockCnt'] = $getData['totalStock'];
            if($getData['option'][0]['optionPrice'] > 0) $getData['option'][0]['optionPrice'] = 0; //옵션사용안함으로 가격 없음
            if($getData['stockFl'] =='y' && $getData['minOrderCnt'] > $getData['totalStock'])  $getData['orderPossible'] = 'n';
        }

        //상품 상세 설명 관련
        if($getData['goodsDescriptionSameFl'] =='y') {
            $getData['goodsDescriptionMobile'] = $getData['goodsDescription'];
        }

        /* 타임 세일 관련 */
        $getData['timeSaleFl'] = false;
        if (gd_is_plus_shop(PLUSSHOP_CODE_TIMESALE) === true) {
            $timeSale = \App::load('\\Component\\Promotion\\TimeSale');
            $timeSaleInfo = $timeSale->getGoodsTimeSale($goodsNo);
            if($timeSaleInfo) {
                $getData['timeSaleFl'] = true;
                if($timeSaleInfo['timeSaleCouponFl'] =='n') $couponConfig['couponUseType']  = "n";
                $timeSaleInfo['timeSaleDuration'] = strtotime($timeSaleInfo['endDt'])- time();
                if($timeSaleInfo['orderCntDisplayFl'] =='y' ) { //타임세일 진행기준 판매개수
                    $arrTimeSaleBind = [];
                    $strTimeSaleSQL = "SELECT sum(orderCnt) as orderCnt FROM " . DB_GOODS_STATISTICS . " WHERE goodsNo = ?";
                    $this->db->bind_param_push($arrTimeSaleBind, 'i', $goodsNo);
                    if($timeSaleInfo['orderCntDateFl'] =='y' ) {
                        $strTimeSaleSQL .= " AND UNIX_TIMESTAMP(regDt) <  ? AND  UNIX_TIMESTAMP(regDt)  > ?";
                        $this->db->bind_param_push($arrTimeSaleBind, 'i', strtotime($timeSaleInfo['endDt']));
                        $this->db->bind_param_push($arrTimeSaleBind, 'i', strtotime($timeSaleInfo['startDt']));
                    }
                    $timeSaleInfo['orderCnt'] = $this->db->query_fetch($strTimeSaleSQL, $arrTimeSaleBind, false)['orderCnt'];
                    unset($arrTimeSaleBind,$strTimeSaleSQL);
                }

                $getData['timeSaleInfo'] = $timeSaleInfo;
                if($getData['goodsPrice'] > 0 ) {
                    $getData['oriGoodsPrice'] = $getData['goodsPrice'] ;
                    $getData['goodsPrice'] = gd_number_figure($getData['goodsPrice'] - (($timeSaleInfo['benefit'] / 100) * $getData['goodsPrice']), $this->trunc['unitPrecision'], $this->trunc['unitRound']);
                }

                //상품 옵션가(일체형) 타임세일 할인율 적용 ( 텍스트 옵션가 / 추가상품가격 제외)
                if($getData['optionFl'] === 'y'){
                    foreach ($getData['option'] as $key => $val){
                        $getData['option'][$key]['optionPrice'] = gd_number_figure($val['optionPrice'] - (($timeSaleInfo['benefit'] / 100) * $val['optionPrice']), $this->trunc['unitPrecision'], $this->trunc['unitRound']);
                    }
                }
            }
        }
        $couponConfig = $this->couponConfig;
        // 쿠폰가 회원만 노출
        if ($couponConfig['couponDisplayType'] == 'member') {
            if (gd_check_login()) {
                $couponPriceYN = true;
            } else {
                $couponPriceYN = false;
            }
        } else {
            $couponPriceYN = true;
        }

        // 혜택제외 체크 (쿠폰)
        $exceptBenefit = explode(STR_DIVISION, $getData['exceptBenefit']);
        $exceptBenefitGroupInfo = explode(INT_DIVISION, $getData['exceptBenefitGroupInfo']);
        if (in_array('coupon', $exceptBenefit) === true && ($getData['exceptBenefitGroup'] == 'all' || ($getData['exceptBenefitGroup'] == 'group') && in_array(Session::get('member.memNo'), $exceptBenefitGroupInfo) === true)) {
            $couponPriceYN = false;
        }

        // 쿠폰 할인 금액
        if ($couponConfig['couponUseType'] == 'y' && $couponPriceYN  && $getData['goodsPrice'] > 0 && empty($getData['goodsPriceString']) === true) {
            // 해당 상품의 모든 쿠폰
            $couponArrData = $this->coupon->getGoodsCouponDownList($getData['goodsNo'], Session::get('member.memNo'), Session::get('member.groupSno'), null, null, $getData['scmNo'], $getData['brandCd']);

            // 상품의 해당 쿠폰 리스트 저장 (2022.06 상품리스트 및 상세 성능개선)
            if (count($couponArrData) > 0) {
                $this->coupon->setGoodsCouponDownInfo($couponArrData);
            }

            // 해당 상품의 쿠폰가
            $getData['couponDcPrice'] = $couponSalePrice = $this->coupon->getGoodsCouponDisplaySalePrice($couponArrData, $getData['goodsPrice']);
            if ($couponSalePrice) {
                $getData['couponPrice'] = $getData['goodsPrice'] - $couponSalePrice;
                $getData['couponSalePrice'] = $couponSalePrice;
                if ($getData['couponPrice'] < 0) {
                    $getData['couponPrice'] = 0;
                }
            }
        }

        //내 쿠폰적용가 추가 (회원 별 보유중인 상품 적용 쿠폰(마일리지X) 중 최고 할인가로 노출)
        //$couponConfig['couponUseType'] : 쿠폰 사용 유무,  $getData['goodsPrice'] : 판매가, $getData['goodsPriceString'] : 가격대체문구
        if (gd_check_login() === 'member' && $couponConfig['couponUseType'] == 'y' && $getData['goodsPrice'] > 0 && empty($getData['goodsPriceString']) === true) {
            //상품에 적용 가능한 쿠폰 리스트 가져오기
            $myCouponArrData = $this->coupon->getGoodsMemberCouponList($getData['goodsNo'], Session::get('member.memNo'), $this->_memInfo['groupSno'], null, null, 'goods', false, [], ['sale']);
            // 위에서 추출한 데이터를 가지고 최대 할인가를 구함.
            $myCouponSalePrice = $this->coupon->getGoodsCouponDisplaySalePrice($myCouponArrData, $getData['goodsPrice']);
            if ($myCouponSalePrice > 0) {
                $getData['myCouponSalePrice']   = $getData['goodsPrice'] - $myCouponSalePrice;
                $getData['myCouponPrice']       = $myCouponSalePrice;
                if ($getData['myCouponSalePrice'] < 0) { $getData['myCouponPrice'] = 0; }
            }
            unset($myCouponArrData);
            unset($myCouponSalePrice);
        }

        $getData['displayCouponPrice'] = 'n'; //쿠폰적용가 노출 여부
        if ($getData['myCouponSalePrice'] > 0 || $getData['couponPrice'] > 0) {
            $getData['displayCouponPrice'] = 'y';
        }

        //추가 상품 정보
        if ($getData['addGoodsFl'] === 'y' && empty($getData['addGoods']) === false) {

            $getData['addGoods'] = json_decode(gd_htmlspecialchars_stripslashes($getData['addGoods']), true);

            //필수 추가상품 중 승인완료가 아닌 상품이 있는 경우 구매 불가
            $addGoods = \App::load('\\Component\\Goods\\AddGoods');
            if ($getData['addGoods']) {
                foreach ($getData['addGoods'] as $k => $v) {

                    if($v['addGoods']) {
                        if($v['mustFl'] =='n') $addGoods->arrWhere[] = "applyFl = 'y'";
                        else {
                            $applyCheckCnt = $this->db->getCount(DB_ADD_GOODS, 'addGoodsNo', 'WHERE applyFl !="y"  AND addGoodsNo IN ("' . implode('","', $v['addGoods']) . '")');
                            if($applyCheckCnt > 0 ) {
                                $getData['orderPossible'] = 'n';
                                break;
                            } else {
                                $addGoods->arrWhere[] = "applyFl != ''";
                            }
                        }

                        foreach ($v['addGoods']as $k1 => $v1) {
                            $tmpField[] = 'WHEN \'' . $v1 . '\' THEN \'' . sprintf("%0".strlen(count($v['addGoods']))."d",$k1) . '\'';
                        }

                        $sortField = ' CASE ag.addGoodsNo ' . implode(' ', $tmpField) . ' ELSE \'\' END ';
                        unset($tmpField);

                        $getData['addGoods'][$k]['addGoodsList'] = $addGoods->getInfoAddGoodsGoods($v['addGoods'],null,$sortField,"viewFl = 'y' ");
                        $getData['addGoods'][$k]['addGoodsImageFl'] = "n";
                        if($getData['addGoods'][$k]['addGoodsList']) {
                            foreach($getData['addGoods'][$k]['addGoodsList'] as $k1 => $v1) {
                                // strip_tags 처리를 통해 결제오류 수정
                                $getData['addGoods'][$k]['addGoodsList'][$k1]['goodsNm'] = htmlentities(stripslashes(StringUtils::stripOnlyTags($getData['addGoods'][$k]['addGoodsList'][$k1]['goodsNm'])));
                                $getData['addGoods'][$k]['addGoodsList'][$k1]['optionNm'] = htmlentities(stripslashes(StringUtils::stripOnlyTags($getData['addGoods'][$k]['addGoodsList'][$k1]['optionNm'])));

                                //추가 상품등록페이지 - 추가 상품명
                                if($v1['globalGoodsNm']) $getData['addGoods'][$k]['addGoodsList'][$k1]['goodsNm'] = htmlentities(stripslashes(StringUtils::stripOnlyTags($v1['globalGoodsNm'])));
                                if($v1['imageNm']) {
                                    $getData['addGoods'][$k]['addGoodsList'][$k1]['imageSrc'] = SkinUtils::imageViewStorageConfig($v1['imageNm'], $v1['imagePath'], $v1['imageStorage'], '50', 'add_goods')['0'];
                                    $getData['addGoods'][$k]['addGoodsImageFl'] = "y";
                                }
                            }
                        }
                    }
                }
            }
        }


        // 텍스트 옵션 정보
        if ($getData['optionTextFl'] === 'y') {
            $getData['optionText'] = gd_htmlspecialchars($this->getGoodsOptionText($goodsNo));
        }

        // QR코드
        if (gd_is_plus_shop(PLUSSHOP_CODE_QRCODE) === true) {
            $qrcode = gd_policy('promotion.qrcode'); // QR코드 설정
            if ($qrcode['useGoods'] !== 'y') {
                $getData['qrCodeFl'] = 'n';
            }
        } else {
            $getData['qrCodeFl'] = 'n';
        }

        // 상품 정보 처리
        $getData['goodsNmDetail'] = StringUtils::htmlSpecialCharsStripSlashes($this->getGoodsName($getData['goodsNmDetail'], $getData['goodsNm'], $getData['goodsNmFl'])); // 상품 상세 페이지 -  상품명
        if (Validator::date($getData['makeYmd'], true) === false) { // 제조일 체크
            $getData['makeYmd'] = null;
        }
        if (Validator::date($getData['launchYmd'], true) === false) { // 출시일 체크
            $getData['launchYmd'] = null;
        }

        //배송비 관련
        if ($getData['deliverySno']) {
            $delivery = \App::load('\\Component\\Delivery\\Delivery');
            $deliveryData = $delivery->getDataSnoDelivery($getData['deliverySno']);
            if ($deliveryData['basic']['areaFl'] == 'y' && gd_isset($deliveryData['basic']['areaGroupNo'])) {
                $deliveryData['areaDetail'] = $delivery->getSnoDeliveryArea($deliveryData['basic']['areaGroupNo']);
            }

            $deliveryData['basic']['fixFlText'] = $delivery->getFixFlText($deliveryData['basic']['fixFl']);
            $deliveryData['basic']['goodsDeliveryFlText'] = $delivery->getGoodsDeliveryFlText($deliveryData['basic']['goodsDeliveryFl']);
            $deliveryData['basic']['collectFlText'] = $delivery->getCollectFlText($deliveryData['basic']['collectFl']);
            $deliveryData['basic']['areaFlText'] = $delivery->getAddFlText($deliveryData['basic']['areaFl']);
            $deliveryData['basic']['pricePlusStandard'] = explode(STR_DIVISION, $deliveryData['basic']['pricePlusStandard']);
            $deliveryData['basic']['priceMinusStandard'] = explode(STR_DIVISION, $deliveryData['basic']['priceMinusStandard']);
            // 가공된 배송 방식 데이터
            $deliveryData['basic']['deliveryMethodFlData'] = [];
            $deliveryMethodFlArr = array_values(array_filter(explode(STR_DIVISION, $deliveryData['basic']['deliveryMethodFl'])));
            if($deliveryMethodFlArr > 0){
                foreach($deliveryMethodFlArr as $key => $value){
                    if($value === 'etc'){
                        $deliveryMethodListName = gd_get_delivery_method_etc_name();
                    }
                    else {
                        $deliveryMethodListName = $delivery->deliveryMethodList['name'][$value];
                    }
                    $deliveryData['basic']['deliveryMethodFlData'][$value] = $deliveryMethodListName;

                    if($key === 0){
                        $deliveryData['basic']['deliveryMethodFlFirst'] = [
                            'code' => $value,
                            'name' => $deliveryMethodListName,
                        ];
                    }
                }
            }
            //배송방식 방문수령지
            if($deliveryData['basic']['dmVisitTypeDisplayFl'] !== 'y'){
                $deliveryData['basic']['deliveryMethodVisitArea'] = $delivery->getVisitAddress($getData['deliverySno'], true);
            }

            $getData['delivery'] = $deliveryData;

            // 상품판매가를 기준으로 배송비 선택해서 charge의 키를 저장한다.
            $getData['selectedDeliveryPrice'] = 0;
            if (in_array($deliveryData['basic']['fixFl'], ['price', 'weight'])) {
                // 비교할 필드값 설정
                $compareField = $getData['goods' . ucfirst($deliveryData['basic']['fixFl'])];
                foreach ($getData['delivery']['charge'] as $dKey => $dVal) {
                    // 금액 or 무게가 범위에 없으면 통과
                    if (floatval($dVal['unitEnd']) > 0) {
                        if (floatval($dVal['unitStart']) <= floatval($compareField) && floatval($dVal['unitEnd']) > floatval($compareField)) {
                            $getData['selectedDeliveryPrice'] = $dKey;
                            break;
                        }
                    } else {
                        if (floatval($dVal['unitStart']) <= floatval($compareField)) {
                            $getData['selectedDeliveryPrice'] = $dKey;
                            break;
                        }
                    }
                }
            }

            /*
             * 수량별 배송비 이면서 범위 반복 설정을 사용 할 경우 수량1의 기준으로 배송비 노출
             * @todo 추후 금액별, 무게별 배송비의 범위 반복 설정 사용일 경우도 계산해서 노출해야 하므로 임시로 노출시킨다.
             */
            if ($deliveryData['basic']['fixFl'] === 'count' && $deliveryData['basic']['rangeRepeat'] === 'y') {
                if((int)$deliveryData['charge'][0]['unitEnd'] <= 1){
                    $getData['selectedDeliveryPrice'] = 1;
                }
            }
        }

        // 상품 필수 정보
        $getData['goodsMustInfo'] = json_decode(gd_htmlspecialchars_stripslashes($getData['goodsMustInfo']), true);

        // KC인증 정보 (해외몰 적용X)
        if (Globals::get('gGlobal.isFront') == false) {
            $this->getKcmarkInfo($getData['kcmarkInfo']);
        }

        // 마일리지 설정
        $mileage = gd_mileage_give_info();

        $getData['goodsMileageFl'] = 'y';
        // 통합 설정인 경우 마일리지 설정
        if ($getData['mileageFl'] == 'c' && $mileage['give']['giveFl'] == 'y') {
            $mileagePercent = $mileage['give']['goods'] / 100;

            // 상품 기본 마일리지 정보
            $getData['mileageBasic'] = gd_number_figure($getData['goodsPrice'] * $mileagePercent, $mileage['trunc']['unitPrecision'], $mileage['trunc']['unitRound']);

            // 상품 옵션 마일리지 정보
            if ($getData['optionFl'] === 'y') {
                foreach ($getData['option'] as $key => $val) {
                    $getData['option'][$key]['mileageOption'] = gd_number_figure($val['optionPrice'] * $mileagePercent, $mileage['trunc']['unitPrecision'], $mileage['trunc']['unitRound']);
                }
            }


            // 추가 상품 마일리지 정보
            if ($getData['addGoodsFl'] === 'y' && empty($getData['addGoods']) === false && empty($getData['addGoodsGoodsNo']) === false) {
                foreach ($getData['addGoods'] as $key => $val) {
                    $getData['addGoods'][$key]['mileageAddGoods'] = gd_number_figure($val['goodsPrice'] * $mileagePercent, $mileage['trunc']['unitPrecision'], $mileage['trunc']['unitRound']);
                }
            }


            // 상품 텍스트 옵션 마일리지 정보
            if ($getData['optionTextFl'] === 'y') {
                foreach ($getData['optionText'] as $key => $val) {
                    $getData['optionText'][$key]['mileageOptionText'] = gd_number_figure($val['addPrice'] * $mileagePercent, $mileage['trunc']['unitPrecision'], $mileage['trunc']['unitRound']);
                }
            }

            // 개별 설정인 경우 마일리지 설정
        } else if ($getData['mileageFl'] == 'g') {
            $mileagePercent = $getData['mileageGoods'] / 100;

            // 상품 기본 마일리지 정보
            if ($getData['mileageGoodsUnit'] === 'percent') {
                $getData['mileageBasic'] = gd_number_figure($getData['goodsPrice'] * $mileagePercent, $mileage['trunc']['unitPrecision'], $mileage['trunc']['unitRound']);
            } else {
                // 정액인 경우 해당 설정된 금액으로
                $getData['mileageBasic'] = $getData['mileageGoods'];
            }

            // 상품 옵션 마일리지 정보
            if ($getData['optionFl'] === 'y') {
                foreach ($getData['option'] as $key => $val) {
                    if ($getData['mileageGoodsUnit'] === 'percent') {
                        $getData['option'][$key]['mileageOption'] = gd_number_figure($val['optionPrice'] * $mileagePercent, $mileage['trunc']['unitPrecision'], $mileage['trunc']['unitRound']);
                    } else {
                        // 정액인 경우 0 (상품 기본에만 있음)
                        $getData['option'][$key]['mileageOption'] = 0;
                    }
                }
            }

            // 추가 상품 마일리지 정보
            if ($getData['addGoodsFl'] === 'y' && empty($getData['addGoods']) === false && empty($getData['addGoodsGoodsNo']) === false) {
                foreach ($getData['addGoods'] as $key => $val) {
                    if ($getData['mileageGoodsUnit'] === 'percent') {
                        $getData['addGoods'][$key]['mileageAddGoods'] = gd_number_figure($val['goodsPrice'] * $mileagePercent, $mileage['trunc']['unitPrecision'], $mileage['trunc']['unitRound']);
                    } else {
                        // 정액인 경우 0 (상품 기본에만 있음)
                        $getData['addGoods'][$key]['mileageAddGoods'] = 0;
                    }
                }
            }

            // 상품 텍스트 옵션 마일리지 정보
            if ($getData['optionTextFl'] === 'y') {
                foreach ($getData['optionText'] as $key => $val) {
                    if ($getData['mileageGoodsUnit'] === 'percent') {
                        $getData['optionText'][$key]['mileageOptionText'] = gd_number_figure($val['addPrice'] * $mileagePercent, $mileage['trunc']['unitPrecision'], $mileage['trunc']['unitRound']);
                    } else {
                        // 정액인 경우 0 (상품 기본에만 있음)
                        $getData['optionText'][$key]['mileageOptionText'] = 0;
                    }
                }
            }
        } else {
            $getData['goodsMileageFl'] = 'n';
        }


        $getData['mileageConf'] = $mileage;

        //상품 가격 노출 관련
        $goodsPriceDisplayFl = gd_policy('goods.display')['priceFl'];
        $getData['goodsPriceDisplayFl'] = 'y';


        //상품별할인
        if ($getData['goodsDiscountFl'] == 'y') {
            if ($getData['goodsDiscountUnit'] == 'price') $getData['goodsDiscountPrice'] = $getData['goodsPrice'] - $getData['goodsDiscount'];
            else $getData['goodsDiscountPrice'] = $getData['goodsPrice'] - (($getData['goodsDiscount'] / 100) * $getData['goodsPrice']);
        }

        //회원관련
        if (gd_is_login() === true) {
            // 회원 그룹 설정
            $memberGroup = \App::load('\\Component\\Member\\MemberGroup');
            $getData['memberDc'] = $memberGroup->getGroupForSale($goodsNo, $getData['cateCd']);

            //회원 할인가
            if ($getData['memberDc'] && $getData['dcLine'] && $getData['dcPrice']) {
                $getData['memberDcPriceFl'] = 'y';
                if ($getData['memberDc']['dcType'] == 'price') $getData['memberDcPrice'] = $getData['memberDc']['dcPrice'];
                else $getData['memberDcPrice'] = (($getData['memberDc']['dcPercent'] / 100) * $getData['goodsPrice']);

            } else $getData['memberDcPriceFl'] = 'n';


            //회원 적립
            if ($getData['memberDc'] && $getData['mileageLine'] && $getData['mileageLine']) $getData['memberMileageFl'] = 'y';
            else $getData['memberMileageFl'] = 'n';

            //결제수한제단 체크
            if ($getData['payLimitFl'] == 'y' && gd_isset($getData['payLimit'])) {
                $getData['memberDc']['settleGb'] = Util::matchSettleGbDataToString($getData['memberDc']['settleGb']);
                $payLimit = array_intersect($getData['memberDc']['settleGb'], explode(STR_DIVISION, $getData['payLimit']));

                if(count($payLimit) == 0) {
                    $getData['orderPossible'] = 'n';
                }
            }

        } else {
            $getData['memberDcPriceFl'] = 'n';
            $getData['memberMileageFl'] = 'n';
        }

        // 구매 가능여부 체크
        if ($getData['soldOut'] == 'y') {
            $getData['orderPossible'] = 'n';
            if($goodsPriceDisplayFl =='n' && $soldoutDisplay['soldout_price'] !='price') $getData['goodsPriceDisplayFl'] = 'n';
        }

        //구매불가 대체 문구 관련
        if($getData['goodsPermission'] !='all' && (($getData['goodsPermission'] =='member'  && gd_is_login() === false) || ($getData['goodsPermission'] =='group'  && !in_array(Session::get('member.groupSno'),explode(INT_DIVISION,$getData['goodsPermissionGroup']))))) {
            if($getData['goodsPermissionPriceStringFl'] =='y' ) $getData['goodsPriceString'] = $getData['goodsPermissionPriceString'];
            $getData['orderPossible'] = 'n';
        }

        if (((gd_isset($getData['salesStartYmd']) != '' && gd_isset( $getData['salesEndYmd']) != '') && ($getData['salesStartYmd'] != '0000-00-00 00:00:00' && $getData['salesEndYmd'] != '0000-00-00 00:00:00')) && (strtotime($getData['salesStartYmd']) > time() || strtotime($getData['salesEndYmd']) < time())) {
            $getData['orderPossible'] = 'n';
        }

        if ($getData['goodsMileageFl'] == 'y' || $getData['memberMileageFl'] == 'y' || $getData['goodsDiscountFl'] == 'y' || $getData['memberDcPriceFl'] == 'y') {
            $getData['benefitPossible'] = 'y';
        } else $getData['benefitPossible'] = 'n';

        //판매기간 사용자 노출
        if (((gd_isset($getData['salesStartYmd']) != '' && gd_isset( $getData['salesEndYmd']) != '') && ($getData['salesStartYmd'] != '0000-00-00 00:00:00' && $getData['salesEndYmd'] != '0000-00-00 00:00:00'))) {
            $getData['salesData'] = $getData['salesStartYmd']." ~ ".$getData['salesEndYmd'];
        } else {
            $getData['salesData'] = __('제한없음');
        }

        // 관련 상품
        $getData['relation']['relationFl'] = $getData['relationFl'];
        $getData['relation']['relationCnt'] = $getData['relationCnt'];
        $getData['relation']['relationGoodsNo'] = $getData['relationGoodsNo'];
        $getData['relation']['cateCd'] = $getData['cateCd'];
        unset($getData['relationFl'], $getData['relationCnt'], $getData['relationGoodsNo']);

        // 상품 이용 안내
        $getData['detailInfo']['detailInfoDelivery'] = $getData['detailInfoDelivery'];
        $getData['detailInfo']['detailInfoAS'] = $getData['detailInfoAS'];
        $getData['detailInfo']['detailInfoRefund'] = $getData['detailInfoRefund'];
        $getData['detailInfo']['detailInfoExchange'] = $getData['detailInfoExchange'];
        unset($getData['detailInfoDelivery'], $getData['detailInfoAS'], $getData['detailInfoRefund'], $getData['detailInfoExchange']);

        // 가격 대체 문구가 있는 경우 주문금지
        if (empty($getData['goodsPriceString']) === false) {
            $getData['orderPossible'] = 'n';
            if($goodsPriceDisplayFl =='n') $getData['goodsPriceDisplayFl'] = 'n';
        }


        //최소구매수량 관련
        if ($getData['fixedSales'] != 'goods' && gd_isset($getData['salesUnit'], 0) > $getData['minOrderCnt']) {
            $getData['minOrderCnt'] = $getData['salesUnit'];
        }

        //초기상품수량
        $getData['goodsCnt'] = 1;
        if ($getData['fixedSales'] != 'goods') {
            if ($getData['salesUnit'] > 1) {
                $getData['goodsCnt'] = $getData['salesUnit'];
            } else {
                if ($getData['fixedOrderCnt'] == 'option') {
                    $getData['goodsCnt'] = $getData['minOrderCnt'];
                }
            }
        }

        //
        if (gd_is_plus_shop(PLUSSHOP_CODE_COMMONCONTENT) === true) {
            $commonContent = \App::load('\\Component\\Goods\\CommonContent');
            $getData['commonContent'] = $commonContent->getCommonContent($getData['goodsNo'], $getData['scmNo']);
        }

        //상품 재입고 노출여부
        if (gd_is_plus_shop(PLUSSHOP_CODE_RESTOCK) === true) {
            $getData['restockUsableFl'] = $this->setRestockUsableFl($getData);
        }

        // 재고량 체크
        $getData['stockCnt'] = $this->getOptionStock($goodsNo, null, $getData['stockFl'], $getData['soldOutFl']);

        $getData['multipleDeliveryFl'] = false;
        if ($getData['delivery']['basic']['fixFl'] != 'free' && $getData['delivery']['basic']['deliveryConfigType'] == 'etc' && (count($getData['delivery']['basic']['deliveryMethodFlData']) <= 1) === false) {
            $getData['multipleDeliveryFl'] = true;
        }

        //할인가 기본 세팅
        $getData['goodsDcPrice'] = $this->getGoodsDcPrice($getData);

        // 상품혜택관리 치환코드 생성
        $getData = $goodsBenefit->goodsDataFrontReplaceCode($getData);

        return $getData;
    }

    /**
     * 상품 정보 출력
     * 완성된 쿼리문은 $db->strField , $db->strJoin , $db->strWhere , $db->strGroup , $db->strOrder , $db->strLimit 멤버 변수를
     * 이용할수 있습니다.
     *
     * @param string $goodsNo 상품 번호 (기본 null)
     * @param string $goodsField 출력할 필드명 (기본 null)
     * @param array $arrBind bind 처리 배열 (기본 null)
     * @param bool $dataArray return 값을 배열처리 (기본값 false)
     * @param boolean $usePage paging 사용여부 (기본값 false)
     * @return array 상품 정보
     */
    public function getGoodsInfo($goodsNo = null, $goodsField = null, $arrBind = null, $dataArray = false, $usePage = false)
    {
        if (is_null($arrBind)) {
            // $arrBind = array();
        }
        if (isset($goodsNo)) {
            if ($this->db->strWhere) {
                $this->db->strWhere = " g.goodsNo = ? AND " . $this->db->strWhere;
            } else {
                $this->db->strWhere = " g.goodsNo = ?";
            }
            $this->db->bind_param_push($arrBind, 'i', $goodsNo);
        }
        if ($goodsField) {
            if ($this->db->strField) {
                $this->db->strField = $goodsField . ', ' . $this->db->strField;
            } else {
                $this->db->strField = $goodsField;
            }
        }

        /* 검색 count 쿼리 */
        if ($usePage === true) {
            $totalCountSQL =  ' SELECT COUNT(DISTINCT g.goodsNo) AS totalCnt FROM '.DB_GOODS.' as g  WHERE ' . $this->db->strWhere;
            $dataCount = $this->db->slave()->query_fetch($totalCountSQL, $arrBind,false);
            $page = \App::load('\\Component\\Page\\Page');
            $page->recode['total'] = $dataCount['totalCnt']; //검색 레코드 수
            $page->setPage();
        }

        $query = $this->db->query_complete();
        // 모아컴즈 HD : 20220422 : 선택 좋아요 체크 되게 처리

        $strSQL = 'SELECT ' . array_shift($query) .",(case when g.wishCnt >= 500 then '500+' when g.wishCnt <= 9 then '' when g.wishCnt <= 49 then '10+' when g.wishCnt <= 99 then '50+' when g.wishCnt <= 499 then '100+' end) as wishCntView, (SELECT max(goodsNo) FROM es_wish WHERE memNo = '".Session::get('member.memNo')."' and goodsNo = g.goodsNo) as yesCk". ' FROM ' . DB_GOODS . ' g ' . implode(' ', $query);
        $getData = $this->db->slave()->query_fetch($strSQL, $arrBind);

        if (count($getData) == 1 && $dataArray === false) {
            return gd_htmlspecialchars_stripslashes($getData[0]);
        }
        return gd_htmlspecialchars_stripslashes($getData);
    }

    /**
     * 상품 리스트용 필드
     */
    protected function setGoodsListField()
    {
        // 모아컴즈 HD : 2022-05-29 : 좋아요 수량 필드 추가
        $this->goodsListField = 'g.goodsNo, g.cateCd, g.scmNo, g.brandCd, g.goodsNmFl, g.goodsNmMain, g.goodsNmList, g.goodsNm, g.mileageFl, g.goodsPriceString, g.optionName, \'\' as optionValue,g.optionFl,g.minOrderCnt , g.stockFl,g.goodsModelNo,g.onlyAdultFl,g.onlyAdultImageFl,g.orderCnt,
            g.makerNm, g.shortDescription, g.imageStorage, g.imagePath,g.goodsCd,g.soldOutFl,
            ( if (g.soldOutFl = \'y\' , \'y\', if (g.stockFl = \'y\' AND g.totalStock <= 0, \'y\', \'n\') ) ) as soldOut,
            ( if (g.' . $this->goodsDisplayFl . ' = \'y\' , if (g.' . $this->goodsSellFl . ' = \'y\', g.' . $this->goodsSellFl . ', \'n\') , \'n\' ) ) as orderPossible,
            g.goodsPrice, g.fixedPrice, g.mileageGoods, g.mileageGoodsUnit, g.hitCnt, g.goodsDiscountFl, g.goodsDiscount, g.goodsDiscountUnit, g.goodsPermission, g.goodsPermissionGroup, g.goodsPermissionPriceStringFl, g.goodsPermissionPriceString, g.mileageGroup, g.mileageGroupInfo, g.mileageGroupMemberInfo, g.fixedGoodsDiscount, g.goodsDiscountGroup, g.goodsDiscountGroupMemberInfo, g.exceptBenefit, g.exceptBenefitGroup, g.exceptBenefitGroupInfo, g.salesUnit, g.fixedSales, g.fixedOrderCnt,
            g.goodsBenefitSetFl,g.benefitUseType,g.newGoodsRegFl,g.newGoodsDate,g.newGoodsDateFl,g.periodDiscountStart,g.periodDiscountEnd,g.regDt,g.modDt, g.goodsColor, g.reviewCnt + g.naverReviewCnt as reviewCnt,
            g.likeCnt, (case when g.wishCnt >= 500 then \'500+\' when g.wishCnt <= 9 then \'\' when g.wishCnt <= 49 then \'10+\' when g.wishCnt <= 99 then \'50+\' when g.wishCnt <= 499 then \'100+\' end) as wishCnt 
            ';
        // ( if (g.stockFl = \'y\' , if (g.totalStock = 0, \'y\', \'n\') , if (g.soldOutFl = \'y\', \'y\', \'n\') ) ) as soldOut,
    }

    /**
     * 상품 정보 출력 (상품 리스트)
     *
     * @param string $cateCd 카테고리 코드
     * @param string $cateMode 카테고리 모드 (category, brand)
     * @param int $pageNum 페이지 당 리스트수 (default 10)
     * @param string $displayOrder 상품 기본 정렬 - 'sort asc', Category::getSort() 참고
     * @param string $imageType 이미지 타입 - 기본 'main'
     * @param boolean $optionFl 옵션 출력 여부 - true or false (기본 false)
     * @param boolean $soldOutFl 품절상품 출력 여부 - true or false (기본 true)
     * @param boolean $brandFl 브랜드 출력 여부 - true or false (기본 true)
     * @param boolean $couponPriceFl 쿠폰가격 출력 여부 - true or false (기본 false)
     * @param integer $imageViewSize 이미지 크기 (기본 "0" - 0은 원래 크기)
     * @param integer $displayCnt 상품 출력 갯수 - 기본 10개
     * @return array 상품 정보
     * @throws Exception
     */
    // 모아컴즈 HD : 20220825 : $displayOrder = 'sort asc' 기본정렬을 wishCnt desc로 변경
    public function getGoodsList($cateCd, $cateMode = 'category', $pageNum = 10, $displayOrder = 'g.wishCnt desc', $imageType = 'list', $optionFl = false, $soldOutFl = true, $brandFl = false, $couponPriceFl = false, $imageViewSize = 0, $displayCnt = 10)
    {

        $delivery = \App::load('\\Component\\Delivery\\Delivery');

        $display = \App::load('\\Component\\Display\\DisplayConfigAdmin');
        $displayNavi = $display->getDateNaviDisplay();

        gd_isset($this->goodsTable,DB_GOODS);
        $mallBySession = SESSION::get(SESSION_GLOBAL_MALL);
        // Validation - 상품 코드 체크
        if (Validator::required($cateCd, true) === false) {
            throw new Exception(self::ERROR_VIEW . self::TEXT_NOT_EXIST_CATECD);
        }

        $getValue = Request::get()->toArray();

        // --- 정렬 설정
        if (gd_isset($getValue['sort'])) {
            $dSort = $getValue['sort'];
            if (method_exists($this, 'getSortMatch')) {
                $dSort = $this->getSortMatch($dSort);
            }

            // 품절상품 정렬 추가 (정렬시 최우선)
            if (strpos($dSort, "soldOut asc") === false) {
                $dSort = 'soldOut asc, '.$dSort;
            }

            $sort[] = $dSort;

        } else {

            if ($displayOrder) {
                if (is_array($displayOrder)) $sort[] = implode(",", $displayOrder);
                else $sort[] = $displayOrder;

            } else {
                $sort[] = "gl.goodsSort desc";
            }

        }
        $sort = implode(',', $sort);
        if($sort) {
            if(strpos($sort, "regDt") !== false) $sort = str_replace("regDt","goodsNo",$sort);
            if(strpos($sort, "goodsNo") === false) $sort = $sort.', goodsNo desc ';
        }

        if(strpos($displayOrder, "soldOut") !== false) $addField = ",( if (g.soldOutFl = 'y' , 'y', if (g.stockFl = 'y' AND g.totalStock <= 0, 'y', 'n') ) ) as soldOut";

        // --- 페이지 기본설정
        gd_isset($getValue['page'], 1);

        // 배수 설정
        $getData['multiple'] = range($displayCnt, $displayCnt * 4, $displayCnt);

        $page = \App::load('\\Component\\Page\\Page', $getValue['page']);
        $page->page['list'] = $pageNum; // 페이지당 리스트 수
        $page->block['cnt'] = Request::isMobile() ? 5 : 10; // 블록당 리스트 개수
        $page->setPage();
        $page->setUrl(\Request::getQueryString());

        // --- 검색 설정 // 모아컴즈 HD : 20220607 : 검색 기능 가능하게 추가
        $terms = gd_policy('search.terms');
        $this->setSearchGoodsList(null, $terms);

        // 조인 설정
        $arrJoin[] = ' INNER JOIN '.$this->goodsTable.' g ON gl.goodsNo = g.goodsNo ';

        // 카테고리 종류에 따른 설정
        if ($cateMode == 'category') {
            $dbTable = DB_GOODS_LINK_CATEGORY;
            $viewName="goods";
            // 모아컴즈 HD : 20220607 : 검색 기능 가능하게 추가
            $arrJoin[] = ' LEFT JOIN ' . DB_GOODS_LINK_BRAND . ' glb ON g.goodsNo = glb.goodsNo AND glb.cateLinkFl != \'n\'';
            $arrJoin[] = ' LEFT JOIN ' . DB_CATEGORY_BRAND . ' cb ON g.brandCd = cb.cateCd  ';
        } else {
            $dbTable = DB_GOODS_LINK_BRAND;
            $viewName="brand";
        }

        // 조건절 설정
        $this->db->bind_param_push($this->arrBind, 's', $cateCd);
        $this->arrWhere[] = 'gl.cateCd = ?';
        if ($cateMode == 'category' || ($cateMode == 'brand' && $displayNavi['data']['brand']['linkUse'] != 'y')) {
            $this->arrWhere[] = 'gl.cateLinkFl = \'y\'';
        }
        $this->arrWhere[] = 'g.delFl = \'n\'';
        $this->arrWhere[] = 'g.applyFl = \'y\'';
        $this->arrWhere[] = 'g.' . $this->goodsDisplayFl . ' = \'y\'';
        $this->arrWhere[] = '(UNIX_TIMESTAMP(g.goodsOpenDt) IS NULL  OR UNIX_TIMESTAMP(g.goodsOpenDt) = 0 OR UNIX_TIMESTAMP(g.goodsOpenDt) < UNIX_TIMESTAMP())';

        //접근권한 체크
        if (gd_check_login()) {
            $this->arrWhere[] = '(g.goodsAccess !=\'group\'  OR (g.goodsAccess=\'group\' AND FIND_IN_SET(\''.Session::get('member.groupSno').'\', REPLACE(g.goodsAccessGroup,"'.INT_DIVISION.'",","))) OR (g.goodsAccess=\'group\' AND !FIND_IN_SET(\''.Session::get('member.groupSno').'\', REPLACE(g.goodsAccessGroup,"'.INT_DIVISION.'",",")) AND g.goodsAccessDisplayFl =\'y\'))';
        } else {
            $this->arrWhere[] = '(g.goodsAccess=\'all\' OR (g.goodsAccess !=\'all\' AND g.goodsAccessDisplayFl =\'y\'))';
        }

        //성인인증안된경우 노출체크 상품은 노출함
        if (gd_check_adult() === false) {
            $this->arrWhere[] = '(onlyAdultFl = \'n\' OR (onlyAdultFl = \'y\' AND onlyAdultDisplayFl = \'y\'))';
        }

        if ($soldOutFl === false) { // 품절 처리 여부
            $this->arrWhere[] = 'NOT(g.stockFl = \'y\' AND g.totalStock = 0) AND NOT(g.soldOutFl = \'y\')';
        }

        // 필드 설정
        $this->setGoodsListField(); // 상품 리스트용 필드
        if($this->goodsDivisionFl) {
            $this->db->strField = 'STRAIGHT_JOIN g.goodsNo'.gd_isset($addField);
        } else {
            $this->db->strField = 'STRAIGHT_JOIN ' . $this->goodsListField . gd_isset($addField);
        }

        $this->db->strJoin = implode('', $arrJoin);
        $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere));
        $this->db->strOrder = $sort;
        $this->db->strLimit = $page->recode['start'] . ',' . $pageNum;

        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . $dbTable . ' gl ' . implode(' ', $query);

        $data = $this->db->slave()->query_fetch($strSQL, $this->arrBind);

        if($data) {
            if($this->goodsDivisionFl) {
                /* 상품 테이블에서 정보 가져옴 */
                // 모아컴즈 HD : 20220422 : 선택 좋아요 체크 되게 처리
                $strGoodsSQL = 'SELECT ' . $this->goodsListField." ,(SELECT max(goodsNo) FROM es_wish WHERE memNo = '".Session::get('member.memNo')."' and goodsNo = g.goodsNo) as yesCk" . ' FROM ' . DB_GOODS . ' g WHERE goodsNo IN ("' . implode('","', array_column($data, 'goodsNo')) . '") ORDER BY FIELD(g.goodsNo,' . implode(',', array_column($data, 'goodsNo')) . ')';
                //gd_debug($sort);
                $data = $this->db->query_fetch($strGoodsSQL);
            }
            // 모아컴즈 HD : 20220603 : 브랜드 검색 기능
            $brandDisplayFl = true;
            if ($brandDisplayFl) {
                //현재 그룹 정보
                $myGroup = \Session::get('member.groupSno');
                if ($mallBySession) {
                    $tmpJoin[] = ' INNER JOIN ' . DB_GOODS_LINK_BRAND . ' glb ON g.goodsNo = glb.goodsNo';
                    $tmpJoin[] = ' LEFT JOIN ' . DB_GOODS_LINK_CATEGORY . ' gl ON g.goodsNo = gl.goodsNo';
                    $tmpJoin[] = ' LEFT JOIN ' . DB_CATEGORY_BRAND . ' cb ON g.brandCd = cb.cateCd AND FIND_IN_SET(' . $mallBySession['sno'] . ', cb.mallDisplay)';
                    $tmpJoin[] = ' LEFT JOIN ' . DB_CATEGORY_BRAND_GLOBAL . ' cbg ON cb.cateCd = cbg.cateCd AND mallSno = '.$mallBySession['sno'];
                    $tmpJoin[] = ' LEFT JOIN ' . DB_GOODS_GLOBAL . ' gg ON g.goodsNo = gg.goodsNo AND gg.mallSno = '.$mallBySession['sno'];
                    $this->db->strJoin .= implode('', $tmpJoin);
                } else {
                    // 모아컴즈 HD : 20220606 : 카테고리 검색 가능하게 추가
                    $this->db->strJoin = ' INNER JOIN ' . DB_GOODS_LINK_BRAND . ' glb ON g.goodsNo = glb.goodsNo LEFT JOIN ' . DB_GOODS_LINK_CATEGORY . ' gl ON g.goodsNo = gl.goodsNo  LEFT JOIN ' . DB_CATEGORY_BRAND . ' cb ON g.brandCd = cb.cateCd';
                }
                if (in_array('glc', $this->useTable) === true) {
                    $this->db->strJoin .= ' INNER JOIN ' . DB_GOODS_LINK_CATEGORY . ' glc ON g.goodsNo = glc.goodsNo ';
                }

                //상품 혜택에서 현재 진행중인 아이콘 검색
                if ($this->search['goodsIcon']) {
                    if($goodsBenefitUse == 'y') {
                        $this->db->strJoin .= ' LEFT JOIN
                        (
                        select t1.goodsNo,t1.benefitSno,t1.goodsIconCd
                        from ' . DB_GOODS_LINK_BENEFIT . ' as t1,
                        (select goodsNo, min(linkPeriodStart) as min_start from ' . DB_GOODS_LINK_BENEFIT . ' where ((benefitUseType=\'periodDiscount\' or benefitUseType=\'newGoodsDiscount\') AND linkPeriodStart < NOW() AND linkPeriodEnd > NOW()) or benefitUseType=\'nonLimit\'  group by goodsNo) as t2
                        where t1.linkPeriodStart = t2.min_start and t1.goodsNo = t2.goodsNo
                        ) as gbs on g.goodsNo = gbs.goodsNo ';
                    }

                    //상품 아이콘 테이블추가
                    if ($this->search['goodsIconCdPeriod'] && !$this->search['goodsIconCd']) {
                        $this->db->strJoin .= ' LEFT JOIN ' . DB_GOODS_ICON . ' as gi ON g.goodsNo = gi.goodsNo ';
                    } else {
                        if($goodsBenefitUse == 'y') {
                            $this->db->strJoin .= ' LEFT JOIN ' . DB_GOODS_ICON . ' as gi ON g.goodsNo = gi.goodsNo OR (gbs.benefitSno = gi.benefitSno AND gi.iconKind = \'pr\')';
                        }else{
                            $this->db->strJoin .= ' LEFT JOIN ' . DB_GOODS_ICON . ' as gi ON g.goodsNo = gi.goodsNo ';
                        }
                    }
                }

                //접근권한 체크
                if (gd_check_login()) {
                    $brandArrWhere = '(catePermission !=\'2\'  OR (catePermission=\'2\' AND FIND_IN_SET(\''.Session::get('member.groupSno').'\', REPLACE(catePermissionGroup,"'.INT_DIVISION.'",","))) OR (catePermission=\'2\' AND !FIND_IN_SET(\''.Session::get('member.groupSno').'\', REPLACE(catePermissionGroup,"'.INT_DIVISION.'",",")) AND catePermissionDisplayFl =\'y\'))';
                } else {
                    $brandArrWhere = '(catePermission=\'all\' OR (catePermission !=\'all\' AND catePermissionDisplayFl =\'y\'))';
                }

                if (gd_check_adult() === false) {
                    $brandArrWhere .= ' AND (cateOnlyAdultFl = \'n\' OR (cateOnlyAdultFl = \'y\' AND cateOnlyAdultDisplayFl = \'y\'))';
                }

                $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere))." AND glb.cateLinkFl='y' AND ".$brandArrWhere;
                $this->db->strGroup = "g.brandCd";
                $this->db->strField = 'cb.cateNm as brandNm , count(cb.cateCd) as brandCnt , cb.cateCd as brandCd ,cb.catePermission,cb.catePermissionGroup,cb.cateOnlyAdultFl';
                $query = $this->db->query_complete();
                $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . $this->goodsTable . ' g ' . implode(' ', $query);

                $brandSearchList = $this->db->query_fetch($strSQL, $this->arrBind);
                $brandSearchList = array_combine(array_column($brandSearchList, 'brandCd'), $brandSearchList);

                if($mallBySession) {
                    $bindQuery = $arrBind = null;
                    foreach(array_column($brandSearchList, 'brandCd') as $val){
                        $bindQuery[] = '?';
                        $this->db->bind_param_push($arrBind,'s',$val);
                    }
                    if (empty($bindQuery) === false) {
                        $cateCdWhere = 'cateCd IN (' . implode(",", $bindQuery) . ')';
                    } else {
                        $cateCdWhere = '1';
                    }
                    $strSQLGlobal = "SELECT cateNm as brandNm, cateCd as brandCd FROM " . DB_CATEGORY_BRAND_GLOBAL . "  WHERE " . $cateCdWhere . " AND mallSno = " . $mallBySession['sno'];
                    $tmpData = $this->db->query_fetch($strSQLGlobal,$arrBind);
                    $brandData = array_combine(array_column($tmpData, 'brandCd'), $tmpData);
                    if($brandData) {
                        $brandSearchList = array_replace_recursive($brandSearchList,$brandData);
                    }
                }

                foreach($brandSearchList as $k => $v) {

                    $disabledFl = false;
                    if ($v['cateOnlyAdultFl'] =='y' && gd_check_adult() === false) {
                        $disabledFl = true;
                    }

                    // 현 카테고리의 권한 정보
                    if ($v['catePermission'] > 0) {
                        // 현재 카테고리 권한에 따른 정보 카테고리 체크
                        if (gd_is_login() === false) {
                            $disabledFl = true;
                        }

                        if($v['catePermission'] =='2' && $v['catePermissionGroup'] && !in_array( $myGroup,explode(INT_DIVISION,$v['catePermissionGroup']))) {
                            $disabledFl = true;
                        }
                    }

                    $brandSearchList[$k]['disabledFl'] = $disabledFl;
                }
                $this->search['brandSearchList'] = $brandSearchList;
                unset($this->db->strGroup, $this->db->strField);
            }
            //모아컴즈 HD : 튜닝 끝

            /* 검색 count 쿼리 */
            $totalCountSQL =  ' SELECT COUNT(gl.goodsNo) AS totalCnt FROM ' . $dbTable . ' as gl '.implode('', $arrJoin).'  WHERE '.implode(' AND ', $this->arrWhere);
            $dataCount = $this->db->slave()->query_fetch($totalCountSQL, $this->arrBind,false);
            unset($this->arrBind, $this->arrWhere);

            // 검색 레코드 수
            $page->recode['total'] = $dataCount['totalCnt']; //검색 레코드 수
            $page->setPage();
            // 상품 정보 세팅
            if (empty($data) === false) {
                $this->setGoodsListInfo($data, $imageType, $optionFl, $couponPriceFl, $imageViewSize,$viewName,$brandFl);
            }
        }

        unset($this->arrBind, $this->arrWhere);

        // 배송비 유형 설정
        //        foreach($data as $key => $goodInfo) {
        //            $goodsView = $this->getGoodsView($goodInfo['goodsNo']);
        //            $deliveryInfo = $delivery->getDeliveryType($goodsView['deliverySno']);
        //            $data[$key]['deliveryType'] = $deliveryInfo['deliveryType'];
        //            $data[$key]['deliveryMethod'] = $deliveryInfo['method'];
        //            $data[$key]['deliveryDes'] = $deliveryInfo['description'];
        //        }

        // 각 데이터 배열화
        $getData['listData'] = gd_htmlspecialchars_stripslashes(gd_isset($data));
        //gd_debug($getData['listData']);
        $getData['listSort'] = $displayOrder;
        $getData['listSearch'] = gd_htmlspecialchars($this->search);
        unset($this->search);
        return $getData;

    }

    /**
     * 상품 검색 정보 출력
     *
     * @param string  $searchData    검색 데이타
     * @param integer $displayCnt    상품 출력 갯수 - 기본 10개
     * @param string  $displayOrder  상품 기본 정렬 - 'sort asc', Category::getSort() 참고
     * @param string  $imageType     이미지 타입 - 기본 'main'
     * @param boolean $optionFl      옵션 출력 여부 - true or false (기본 false)
     * @param boolean $soldOutFl     품절상품 출력 여부 - true or false (기본 true)
     * @param boolean $brandFl       브랜드 출력 여부 - true or false (기본 false)
     * @param boolean $couponPriceFl 쿠폰가격 출력 여부 - true or false (기본 false)
     * @param boolean $usePage       paging 사용여부
     * @param integer $limit         상품수
     * @param array $goodsNo         상품번호
     *
     * @return array 상품 정보
     */
    public function getGoodsSearchList($pageNum = 10, $displayOrder = 'g.regDt asc', $imageType = 'list', $optionFl = false, $soldOutFl = true, $brandFl = false, $couponPriceFl = false, $displayCnt = 10, $brandDisplayFl = false, $usePage = true, $limit = null,array $goodsNo = null)
    {
        gd_isset($this->goodsTable,DB_GOODS);
        $arrBind = null;
        $mallBySession = SESSION::get(SESSION_GLOBAL_MALL);

        $getValue = Request::get()->toArray();
        // 모아컴즈 HD : 20220825 : 정렬이 기본 판매량 높은 상품 위로 정렬일 경우 좋아요 순으로 되게 처리
        if($displayOrder == 'orderCnt desc'){
            $displayOrder = 'g.wishCnt desc';
        }
        // --- 정렬 설정
        if (gd_isset($getValue['sort'])) {
            $sort = $getValue['sort'];
            if (method_exists($this, 'getSortMatch')) {
                $sort = $this->getSortMatch($sort);
            }
        } else {
            $sort = $displayOrder;
        }

        // --- 페이지 기본설정
        gd_isset($getValue['page'], 1);

        // 배수 설정
        $getData['multiple'] = range($displayCnt, $displayCnt * 4, $displayCnt);


        if ($usePage === true) {
            $page = \App::load('\\Component\\Page\\Page', $getValue['page']);
            $page->page['list'] = $pageNum; // 페이지당 리스트 수
            $page->block['cnt'] = !Request::isMobile() ? 10 : 5; // 블록당 리스트 개수
            $page->setPage();
            $page->setUrl(\Request::getQueryString());
        }

        // --- 검색 설정
        $terms = gd_policy('search.terms');
        $this->setSearchGoodsList(null, $terms);

        if (in_array('glb', $this->useTable) === true) {
            $arrJoin[] = ' LEFT JOIN ' . DB_GOODS_LINK_BRAND . ' glb ON g.goodsNo = glb.goodsNo AND glb.cateLinkFl != \'n\'';
            if($mallBySession){
                $arrJoin[] = ' LEFT JOIN ' . DB_CATEGORY_BRAND . ' cb ON g.brandCd = cb.cateCd AND  FIND_IN_SET('.$mallBySession['sno'].',cb.mallDisplay)';
                $arrJoin[] = ' LEFT JOIN ' . DB_CATEGORY_BRAND_GLOBAL . ' cbg ON cb.cateCd = cbg.cateCd AND mallSno = '.$mallBySession['sno'];
            }
            else $arrJoin[] = ' LEFT JOIN ' . DB_CATEGORY_BRAND . ' cb ON g.brandCd = cb.cateCd   ';
        }

        if (in_array('glc', $this->useTable) === true) {
            $arrJoin[] = ' INNER JOIN ' . DB_GOODS_LINK_CATEGORY . ' glc ON g.goodsNo = glc.goodsNo ';
        }

        $goodsBenefit = \App::load('\\Component\\Goods\\GoodsBenefit');
        $goodsBenefitUse = $goodsBenefit->getConfig();

        //상품 혜택에서 현재 진행중인 아이콘 검색
        if ($this->search['goodsIcon']) {
            if($goodsBenefitUse == 'y') {
                $arrJoin[] = 'LEFT JOIN
                (
                select t1.goodsNo,t1.benefitSno,t1.goodsIconCd
                from ' . DB_GOODS_LINK_BENEFIT . ' as t1,
                (select goodsNo, min(linkPeriodStart) as min_start from ' . DB_GOODS_LINK_BENEFIT . ' where ((benefitUseType=\'periodDiscount\' or benefitUseType=\'newGoodsDiscount\') AND linkPeriodStart < NOW() AND linkPeriodEnd > NOW()) or benefitUseType=\'nonLimit\'  group by goodsNo) as t2
                where t1.linkPeriodStart = t2.min_start and t1.goodsNo = t2.goodsNo
                ) as gbs on g.goodsNo = gbs.goodsNo ';
            }

            //상품 아이콘 테이블추가
            if ($this->search['goodsIconCdPeriod'] && !$this->search['goodsIconCd']) {
                $arrJoin[] = ' LEFT JOIN ' . DB_GOODS_ICON . ' as gi ON g.goodsNo = gi.goodsNo ';
            } else {
                if($goodsBenefitUse == 'y') {
                    $arrJoin[] = ' LEFT JOIN ' . DB_GOODS_ICON . ' as gi ON g.goodsNo = gi.goodsNo OR (gbs.benefitSno = gi.benefitSno AND gi.iconKind = \'pr\')';
                }else{
                    $arrJoin[] = ' LEFT JOIN ' . DB_GOODS_ICON . ' as gi ON g.goodsNo = gi.goodsNo ';
                }

            }

            // 검색 조건에 아이콘 검색이 있는 경우 group by 추가
            $this->db->strGroup = "g.goodsNo ";
            $goodsIconStrGroup = " GROUP BY g.goodsNo";
        }

        // 기본 조건절 설정
        $this->arrWhere[] = 'g.' . $this->goodsDisplayFl . ' = \'y\'';
        $this->arrWhere[] = 'g.delFl = \'n\'';
        $this->arrWhere[] = 'g.applyFl = \'y\'';
        $this->arrWhere[] = '(UNIX_TIMESTAMP(g.goodsOpenDt) IS NULL  OR UNIX_TIMESTAMP(g.goodsOpenDt) = 0 OR UNIX_TIMESTAMP(g.goodsOpenDt) < UNIX_TIMESTAMP())';

        if(is_array($goodsNo)){
            $bindQuery = null;
            foreach($goodsNo as $val){
                $bindQuery[] = '?';
                $this->db->bind_param_push($this->arrBind,'i',$val);
            }
            $this->arrWhere[]  = " g.goodsNo in (".implode(',',$bindQuery).")";
        }

        //접근권한 체크
        if (gd_check_login()) {
            $this->arrWhere[] = '(g.goodsAccess !=\'group\'  OR (g.goodsAccess=\'group\' AND FIND_IN_SET(\''.Session::get('member.groupSno').'\', REPLACE(g.goodsAccessGroup,"'.INT_DIVISION.'",","))) OR (g.goodsAccess=\'group\' AND !FIND_IN_SET(\''.Session::get('member.groupSno').'\', REPLACE(g.goodsAccessGroup,"'.INT_DIVISION.'",",")) AND g.goodsAccessDisplayFl =\'y\'))';
        } else {
            $this->arrWhere[] = '(g.goodsAccess=\'all\' OR (g.goodsAccess !=\'all\' AND g.goodsAccessDisplayFl =\'y\'))';
        }

        //성인인증안된경우 노출체크 상품은 노출함
        if (gd_check_adult() === false) {
            $this->arrWhere[] = '(onlyAdultFl = \'n\' OR (onlyAdultFl = \'y\' AND onlyAdultDisplayFl = \'y\'))';
        }

        if ($soldOutFl === false) { // 품절 처리 여부
            $this->arrWhere[] = 'NOT(g.stockFl = \'y\' AND g.totalStock = 0) AND NOT(g.soldOutFl = \'y\')';
        }

        // 필드 설정
        $this->setGoodsListField(); // 상품 리스트용 필드

        if($mallBySession) {
            $arrJoin[] = ' LEFT JOIN ' . DB_GOODS_GLOBAL . ' gg ON g.goodsNo = gg.goodsNo AND gg.mallSno = '.$mallBySession['sno'];
        }

        if($sort) {
            if(strpos($sort, "regDt") !== false) $sort = str_replace("regDt","goodsNo",$sort);
            if(strpos($sort, "goodsNo") === false) $sort = $sort.', goodsNo desc ';
            if(strpos($sort, "goodsNm") !== false) $sort = str_replace("goodsNm","g.goodsNm",$sort); //글로벌과 동시에 선언시 필드모호성때문에 추가
        } else {
            $sort = "goodsNo desc";
        }

        if(strpos($sort, "soldOut") !== false) $addField = ",( if (g.soldOutFl = 'y' , 'y', if (g.stockFl = 'y' AND g.totalStock <= 0, 'y', 'n') ) ) as soldOut";

        $this->db->strJoin = implode('', $arrJoin);
        if($this->goodsDivisionFl) {
            $this->db->strField = 'g.goodsNo' . gd_isset($addField);
            $this->db->strGroup = 'g.goodsNo';
        } else {
            $this->db->strField = $this->goodsListField . gd_isset($addField);
        }

        $this->db->strOrder = $sort;  //$sort가 null인경우가 있어서 검색조건 추가
        $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere));
        if ($usePage === true) {
            $this->db->strLimit = $page->recode['start'] . ',' . $pageNum;
        }else {
            if (empty($limit) === false) {
                $this->db->strLimit = '0,' . $limit;
            } else {
                $this->db->strLimit = '0,' . $pageNum;
            }
        }
        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . $this->goodsTable . ' g ' . implode(' ', $query);
        $data = $this->db->query_fetch($strSQL, $this->arrBind);

        if($data) {
            if($this->goodsDivisionFl) {
                //검색테이블에서 검색 후 상품정보 가져옴
                // 모아컴즈 HD : 20220422 : 선택 좋아요 체크 되게 처리
                $strSQL = 'SELECT ' . $this->goodsListField .",(SELECT max(goodsNo) FROM es_wish WHERE memNo = '".Session::get('member.memNo')."' and goodsNo = g.goodsNo) as yesCk" .' FROM ' . DB_GOODS . ' g WHERE ';

                $bindQuery = $arrBind = null;
                foreach(array_column($data, 'goodsNo') as $val){
                    $bindQuery[] = '?';
                    $this->db->bind_param_push($arrBind,'i',$val);
                }
                $strSQL .= " goodsNo IN  (".implode(',',$bindQuery).")";
                $strSQL .=' ORDER BY ' . $sort;
                $tmpGoodsData = $this->db->query_fetch($strSQL, $arrBind);

                $data = array_combine(array_column($tmpGoodsData, 'goodsNo'), $tmpGoodsData);
            }

            if ($brandDisplayFl) {
                //현재 그룹 정보
                $myGroup = \Session::get('member.groupSno');

                if ($mallBySession) {
                    $tmpJoin[] = ' INNER JOIN ' . DB_GOODS_LINK_BRAND . ' glb ON g.goodsNo = glb.goodsNo';
                    $tmpJoin[] = ' LEFT JOIN ' . DB_CATEGORY_BRAND . ' cb ON g.brandCd = cb.cateCd AND FIND_IN_SET(' . $mallBySession['sno'] . ', cb.mallDisplay)';
                    $tmpJoin[] = ' LEFT JOIN ' . DB_CATEGORY_BRAND_GLOBAL . ' cbg ON cb.cateCd = cbg.cateCd AND mallSno = '.$mallBySession['sno'];
                    $tmpJoin[] = ' LEFT JOIN ' . DB_GOODS_GLOBAL . ' gg ON g.goodsNo = gg.goodsNo AND gg.mallSno = '.$mallBySession['sno'];
                    $this->db->strJoin .= implode('', $tmpJoin);
                } else {
                    $this->db->strJoin = ' INNER JOIN ' . DB_GOODS_LINK_BRAND . ' glb ON g.goodsNo = glb.goodsNo  LEFT JOIN ' . DB_CATEGORY_BRAND . ' cb ON g.brandCd = cb.cateCd';
                }
                if (in_array('glc', $this->useTable) === true) {
                    $this->db->strJoin .= ' INNER JOIN ' . DB_GOODS_LINK_CATEGORY . ' glc ON g.goodsNo = glc.goodsNo ';
                }

                //상품 혜택에서 현재 진행중인 아이콘 검색
                if ($this->search['goodsIcon']) {
                    if($goodsBenefitUse == 'y') {
                        $this->db->strJoin .= ' LEFT JOIN
                        (
                        select t1.goodsNo,t1.benefitSno,t1.goodsIconCd
                        from ' . DB_GOODS_LINK_BENEFIT . ' as t1,
                        (select goodsNo, min(linkPeriodStart) as min_start from ' . DB_GOODS_LINK_BENEFIT . ' where ((benefitUseType=\'periodDiscount\' or benefitUseType=\'newGoodsDiscount\') AND linkPeriodStart < NOW() AND linkPeriodEnd > NOW()) or benefitUseType=\'nonLimit\'  group by goodsNo) as t2
                        where t1.linkPeriodStart = t2.min_start and t1.goodsNo = t2.goodsNo
                        ) as gbs on g.goodsNo = gbs.goodsNo ';
                    }

                    //상품 아이콘 테이블추가
                    if ($this->search['goodsIconCdPeriod'] && !$this->search['goodsIconCd']) {
                        $this->db->strJoin .= ' LEFT JOIN ' . DB_GOODS_ICON . ' as gi ON g.goodsNo = gi.goodsNo ';
                    } else {
                        if($goodsBenefitUse == 'y') {
                            $this->db->strJoin .= ' LEFT JOIN ' . DB_GOODS_ICON . ' as gi ON g.goodsNo = gi.goodsNo OR (gbs.benefitSno = gi.benefitSno AND gi.iconKind = \'pr\')';
                        }else{
                            $this->db->strJoin .= ' LEFT JOIN ' . DB_GOODS_ICON . ' as gi ON g.goodsNo = gi.goodsNo ';
                        }
                    }
                }

                //접근권한 체크
                if (gd_check_login()) {
                    $brandArrWhere = '(catePermission !=\'2\'  OR (catePermission=\'2\' AND FIND_IN_SET(\''.Session::get('member.groupSno').'\', REPLACE(catePermissionGroup,"'.INT_DIVISION.'",","))) OR (catePermission=\'2\' AND !FIND_IN_SET(\''.Session::get('member.groupSno').'\', REPLACE(catePermissionGroup,"'.INT_DIVISION.'",",")) AND catePermissionDisplayFl =\'y\'))';
                } else {
                    $brandArrWhere = '(catePermission=\'all\' OR (catePermission !=\'all\' AND catePermissionDisplayFl =\'y\'))';
                }

                if (gd_check_adult() === false) {
                    $brandArrWhere .= ' AND (cateOnlyAdultFl = \'n\' OR (cateOnlyAdultFl = \'y\' AND cateOnlyAdultDisplayFl = \'y\'))';
                }

                $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere))." AND glb.cateLinkFl='y' AND ".$brandArrWhere;
                $this->db->strGroup = "g.brandCd";
                $this->db->strField = 'cb.cateNm as brandNm , count(cb.cateCd) as brandCnt , cb.cateCd as brandCd ,cb.catePermission,cb.catePermissionGroup,cb.cateOnlyAdultFl';
                $query = $this->db->query_complete();
                $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . $this->goodsTable . ' g ' . implode(' ', $query);
                $brandSearchList = $this->db->query_fetch($strSQL, $this->arrBind);
                $brandSearchList = array_combine(array_column($brandSearchList, 'brandCd'), $brandSearchList);

                if($mallBySession) {
                    $bindQuery = $arrBind = null;
                    foreach(array_column($brandSearchList, 'brandCd') as $val){
                        $bindQuery[] = '?';
                        $this->db->bind_param_push($arrBind,'s',$val);
                    }
                    if (empty($bindQuery) === false) {
                        $cateCdWhere = 'cateCd IN (' . implode(",", $bindQuery) . ')';
                    } else {
                        $cateCdWhere = '1';
                    }
                    $strSQLGlobal = "SELECT cateNm as brandNm, cateCd as brandCd FROM " . DB_CATEGORY_BRAND_GLOBAL . "  WHERE " . $cateCdWhere . " AND mallSno = " . $mallBySession['sno'];
                    $tmpData = $this->db->query_fetch($strSQLGlobal,$arrBind);
                    $brandData = array_combine(array_column($tmpData, 'brandCd'), $tmpData);
                    if($brandData) {
                        $brandSearchList = array_replace_recursive($brandSearchList,$brandData);
                    }
                }

                foreach($brandSearchList as $k => $v) {

                    $disabledFl = false;
                    if ($v['cateOnlyAdultFl'] =='y' && gd_check_adult() === false) {
                        $disabledFl = true;
                    }

                    // 현 카테고리의 권한 정보
                    if ($v['catePermission'] > 0) {
                        // 현재 카테고리 권한에 따른 정보 카테고리 체크
                        if (gd_is_login() === false) {
                            $disabledFl = true;
                        }

                        if($v['catePermission'] =='2' && $v['catePermissionGroup'] && !in_array( $myGroup,explode(INT_DIVISION,$v['catePermissionGroup']))) {
                            $disabledFl = true;
                        }
                    }

                    $brandSearchList[$k]['disabledFl'] = $disabledFl;
                }
                $this->search['brandSearchList'] = $brandSearchList;
                unset($this->db->strGroup, $this->db->strField);
            }


            /* 검색 count 쿼리 */
            if ($usePage === true) {
                if ($this->search['goodsIcon']) {
                    $totalCountSQL =  ' SELECT COUNT(1) as totalCnt FROM ( SELECT g.goodsNo FROM '.$this->goodsTable.' as g  '.implode('', $arrJoin).'  WHERE '.implode(' AND ', $this->arrWhere) . $goodsIconStrGroup . ') AS tbl';
                } else {
                    $totalCountSQL =  ' SELECT COUNT(DISTINCT g.goodsNo) AS totalCnt FROM '.$this->goodsTable.' as g  '.implode('', $arrJoin).'  WHERE '.implode(' AND ', $this->arrWhere);
                }
                $dataCount = $this->db->slave()->query_fetch($totalCountSQL, $this->arrBind,false);
                $page->recode['total'] = $dataCount['totalCnt']; //검색 레코드 수

                if ($getValue['offsetGoodsNum'] && $page->recode['total'] > $getValue['offsetGoodsNum']) {
                    $page->recode['total'] = $getValue['offsetGoodsNum'];
                }

                $page->setPage();
            }

            // 상품 정보 세팅
            if (empty($data) === false) {
                if($getValue['isMain']) $this->setGoodsListInfo($data, $imageType, $optionFl, $couponPriceFl, null,'main',$brandFl, $getValue['mainLinkData']);
                else $this->setGoodsListInfo($data, $imageType, $optionFl, $couponPriceFl, null,null,$brandFl);
            }

        }

        unset($this->arrBind, $this->arrWhere);

        // 각 데이터 배열화
        $getData['listData'] = gd_htmlspecialchars_stripslashes(gd_isset($data));
        $getData['listSearch'] = gd_htmlspecialchars($this->search);
        unset($this->search);

        return $getData;
    }

    /**
     * 상품 정렬 코드를 필드로 변경
     * @param $sort
     * @return mixed
     */
    public function getSortMatch($sort)
    {
        $sortCode = [
            'sellcnt' => 'g.wishCnt desc,g.regDt desc', // 판매인기순
            'price_asc' => 'goodsPrice asc,g.regDt desc', // 낮은가격순
            'price_dsc' => 'goodsPrice desc,g.regDt desc', // 높은가격순
            'review' => 'reviewCnt desc,g.regDt desc', // 상품평순
            'date' => 'g.regDt desc', // 등록일순
            'wishCnt' => 'g.wishCnt desc', // 모아컴즈 HD : 20220602 : 찜하기(좋아요) 높은 순
            'likeLatestDt' => 'g.likeLatestDt desc,g.regDt desc', // 모아컴즈 HD : 20220602 : 찜하기(좋아요) 높은 순
        ];

        if (isset($sortCode[$sort]) === true) {
            return $sortCode[$sort];
        } else {
            return $sort;
        }
    }

    /**
     * setCartCount
     * 상품의 장바구니 / 관심상품 상품갯수 - 관리자 상품리스트 조회용
     * 장바구니 담기, 변경, 삭제, 찜하기 사용 - 담은 카운트 값을 삽입
     * @param string $mode cart/wish 분기처리
     * @param int $goodsNo 상품번호
     * @return boolean
     */
    public function setCartWishCount($mode, $goodsNo)
    {
        $eventConfig = \App::getConfig('event')->toArray();
        if ($eventConfig['goodsCartCntStatistics'] === 'y') {
            // 상품 장바구니 수량 통계 저장 안함
            return true;
        }
        // 장바구니 관심상품 분기
        if($mode == 'cart') {
            $tableName = DB_CART;
            $cntName = 'cartCnt';
        } else {
            $tableName = DB_WISH;
            $cntName = 'wishCnt';
        }
        if($goodsNo) {
            // 장바구니 상품갯수 추출 goodsNo 기준
            $arrBind = [];
            $strSQL = 'SELECT goodsNo, sum(goodsCnt) as goodsCnt FROM ' . $tableName . ' WHERE goodsNo = ? ';
            $this->db->bind_param_push($arrBind, 'i', $goodsNo);
            $getData = $this->db->query_fetch($strSQL, $arrBind, false);

            // 상품 갯수가 없을 경우 0
            if(!$getData['goodsCnt']) $getData['goodsCnt'] = 0;

            // 상품 장바구니갯수 처리시작
            $this->db->setModDtUse(false);
            // 모아컴즈 HD : 20220602 : 찜하기(좋아요) 수량을 다시 수집 하지 않고 +1
            if($cntName == 'wishCnt'){
                $this->db->set_update_db(DB_GOODS, 'wishCnt=wishCnt+1, likeLatestDt=now()', 'goodsNo = ?', $arrBind);
                //$query = "UPDATE ".DB_GOODS." SET ".$cntName. " WHERE goodsNo = ?";
                //$this->db->bind_query($query, $arrBind);
            }else{
                $this->db->set_update_db(DB_GOODS, $cntName ." =  " . $getData['goodsCnt'], 'goodsNo = ?', $arrBind);
            }
            if ($this->goodsDivisionFl) {
                $this->db->setModDtUse(false);
                if($cntName == 'wishCnt'){
                    $this->db->set_update_db(DB_GOODS_SEARCH,'wishCnt=wishCnt+1, likeLatestDt=now()', 'goodsNo = ?', $arrBind);
                }else{
                    $this->db->set_update_db(DB_GOODS_SEARCH, $cntName ." = " . $getData['goodsCnt'], 'goodsNo = ?', $arrBind);
                }
            }
            return true;
        }
    }

    /**
     * 프론트 상품 리스트를 위한 검색 정보
     *
     * @param null $getValue
     * @param null $searchTerms
     */
    protected function setSearchGoodsList($getValue = null, $searchTerms = null)
    {
        if (is_null($getValue)) $getValue = Request::get()->toArray();
        $searchTerms = $searchTerms['settings'] == null ? ['goodsNm'] : $searchTerms['settings']; // 통합 검색 조건
        $getValue = $this->getDataSort($getValue);

        // 통합 검색
        $this->search['combineSearch'] = [
            'all'             => __('=통합검색='),
            'goodsNm'         => __('상품명'),
            'goodsNo'         => __('상품코드'),
            'goodsCd'         => __('자체상품코드'),
            'makerNm'         => __('제조사'),
            'originNm'        => __('원산지'),
            'goodsSearchWord' => __('검색키워드'),
        ];

        // 검색을 위한 bind 정보
        $fieldTypeGoods = DBTableField::getFieldTypes('tableGoods');
        $fieldTypeOption = DBTableField::getFieldTypes('tableGoodsOption');
        $fieldTypeLinkC = DBTableField::getFieldTypes('tableGoodsLinkCategory');
        $fieldTypeLinkB = DBTableField::getFieldTypes('tableGoodsLinkBrand');

        // 플러스리뷰 관련 설정
        if (gd_is_plus_shop(PLUSSHOP_CODE_REVIEW) === true) {
            // 예외 상품
            if ($getValue['isPlusReview'] === 'y') {
                $plusReviewConfigClass = new PlusReviewConfig();
                $plusReviewConfig = $plusReviewConfigClass->getConfig();
                if ($plusReviewConfig['exceptGoodsFl'] === 'y' && is_array($plusReviewConfig['exceptGoods'])) {
                    $getValue['exceptGoodsNo'] = $plusReviewConfig['exceptGoods'];
                }
            }
            // 상품 카테고리 검색
            if (empty($getValue['cateGoods']) && empty($getValue['plusReviewCateGoods']) === false) {
                $getValue['cateGoods'] = $getValue['plusReviewCateGoods'];
            }
        }

        // --- 검색 설정
        $this->search['detailSearch'] = gd_isset($getValue['detailSearch']);
        $this->search['key'] = gd_isset($getValue['key'], 'all');
        $this->search['keyword'] = gd_isset(gd_htmlspecialchars_slashes($getValue['keyword'], 'add'));
        $this->search['reSearchKeyword'] = gd_isset(array_values($getValue['reSearchKeyword']));
        $this->search['reSearchKey'] = gd_isset(array_values($getValue['reSearchKey']));
        $this->search['reSearch'] = gd_isset($getValue['reSearch']);

        $this->search['cateGoods'] = ArrayUtils::last(gd_isset($getValue['cateGoods']));
        $this->search['brand'] = gd_isset($getValue['brand']);
        $this->search['quickBrandGoods'] = gd_isset($getValue['quickBrandGoods']);


        $this->search['goodsPrice'][] = gd_isset($getValue['goodsPrice'][0]);
        $this->search['goodsPrice'][] = gd_isset($getValue['goodsPrice'][1]);

        $this->search['goodsColor'] = gd_isset($getValue['goodsColor']);
        $this->search['goodsIcon'] = gd_isset($getValue['goodsIcon']);
        $this->search['freeDelivery'] = gd_isset($getValue['freeDelivery']);
        $this->search['newGoods'] = gd_isset($getValue['newGoods']);
        $this->search['goodsNo'] = gd_isset($getValue['goodsNo']);

        $this->search['exceptGoodsNo'] = gd_isset($getValue['exceptGoodsNo']);
        $this->search['exceptCateCd'] = gd_isset($getValue['exceptCateCd']);
        $this->search['exceptBrandCd'] = gd_isset($getValue['exceptBrandCd']);
        $this->search['exceptScmNo'] = gd_isset($getValue['exceptScmNo']);

        $mallBySession = SESSION::get(SESSION_GLOBAL_MALL);

        // 모아컴즈 HD : 20220630 : 금액 검색 기능
        $this->search['goodsFilterPrice'] = gd_isset($getValue['goodsFilterPrice']);
        if(gd_isset($getValue['goodsFilterPrice'])) {

            foreach ($this->search['goodsFilterPrice'] as $keyNm) {
                if($keyNm == "10"){
                    $getValue['mc_goodsPrice'][0] = 0;
                    $getValue['mc_goodsPrice'][1] = 100000;

                    $arrWhereAll[] = 'g.goodsPrice BETWEEN ? AND ?';
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $getValue['mc_goodsPrice'][0]);
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $getValue['mc_goodsPrice'][1]);
                }
                if($keyNm == "30"){
                    $getValue['mc_goodsPrice'][0] = 100001;
                    $getValue['mc_goodsPrice'][1] = 300000;

                    $arrWhereAll[] = 'g.goodsPrice BETWEEN ? AND ?';
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $getValue['mc_goodsPrice'][0]);
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $getValue['mc_goodsPrice'][1]);
                }
                if($keyNm == "50"){
                    $getValue['mc_goodsPrice'][0] = 300001;
                    $getValue['mc_goodsPrice'][1] = 500000;

                    $arrWhereAll[] = 'g.goodsPrice BETWEEN ? AND ?';
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $getValue['mc_goodsPrice'][0]);
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $getValue['mc_goodsPrice'][1]);
                }
                if($keyNm == "100"){
                    $getValue['mc_goodsPrice'][0] = 500001;
                    $getValue['mc_goodsPrice'][1] = 1000000;

                    $arrWhereAll[] = 'g.goodsPrice BETWEEN ? AND ?';
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $getValue['mc_goodsPrice'][0]);
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $getValue['mc_goodsPrice'][1]);
                }
                if($keyNm == "and"){
                    $getValue['mc_goodsPrice'][0] = 1000001;
                    $getValue['mc_goodsPrice'][1] = 999999999;

                    $arrWhereAll[] = 'g.goodsPrice BETWEEN ? AND ?';
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $getValue['mc_goodsPrice'][0]);
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $getValue['mc_goodsPrice'][1]);
                }


            }

            $this->arrWhere[] = '(' . implode(' OR ', $arrWhereAll) . ')';
            unset($arrWhereAll);
        }
        // 키워드 검색
        if ($this->search['key'] && $this->search['keyword']) {
            if ($this->search['key'] == 'all') {
                $arrWhereAll = [];
                foreach($searchTerms as $termsVal) {
                    if($termsVal == 'brandNm') {
                        $this->useTable[] = 'glb';
                        if ($mallBySession) {
                            $arrWhereAll[] = 'IFNULL(cbg.cateNm, cb.cateNm) LIKE concat(\'%\',?,\'%\')'; // 모아컴즈 HD : 20220926 : 한글 브랜드명 검색 추가
                        } else {
                            $arrWhereAll[] = 'cb.cateNm LIKE concat(\'%\',?,\'%\')';
                            $arrWhereAll[] = 'cb.cateKNm LIKE concat(\'%\',?,\'%\')';
                        }
                        $this->db->bind_param_push($this->arrBind, 's', $this->search['keyword']);
                        $this->db->bind_param_push($this->arrBind, 's', $this->search['keyword']);
                    } else if($termsVal == 'goodsNm') {
                        if($mallBySession) {
                            $arrWhereAll[] = 'IF(gg.' . $termsVal . ' = \'\' OR gg.' . $termsVal . ' IS NULL , g.' . $termsVal . ' LIKE concat(\'%\',?,\'%\'), gg.' . $termsVal . ' LIKE concat(\'%\',?,\'%\'))';
                            $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$termsVal], $this->search['keyword']);
                        } else {
                            $arrWhereAll[] = '(REPLACE(g.' . $termsVal . ', \' \', \'\') LIKE concat(\'%\',?,\'%\') OR g.' . $termsVal . ' LIKE concat(\'%\',?,\'%\'))';
                            $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$termsVal], $this->search['keyword']);
                        }
                        $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$termsVal], $this->search['keyword']);
                    } else {
                        $arrWhereAll[] = 'g.' . $termsVal . ' LIKE concat(\'%\',?,\'%\')';
                        $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$termsVal], $this->search['keyword']);
                    }
                }
                $this->arrWhere[] = '(' . implode(' OR ', $arrWhereAll) . ')';
            } else {
                if($mallBySession && $this->search['key'] =='goodsNm') {
                    $this->arrWhere[] = 'IF(gg.goodsNm <> "",gg.goodsNm,g.goodsNm) LIKE concat(\'%\',?,\'%\')';
                } elseif ($this->search['key'] =='brandNm') {
                    $this->useTable[] = 'glb';
                    $fieldTypeGoods[$this->search['key']] = 's';
                    if ($mallBySession) {
                        $this->arrWhere[] = 'IFNULL(cbg.cateNm, cb.cateNm) LIKE concat(\'%\',?,\'%\')';
                    } else {
                        $this->arrWhere[] = 'cb.cateNm LIKE concat(\'%\',?,\'%\')';
                    }
                } else {
                    $this->arrWhere[] = '(REPLACE(g.' . $this->search['key'] . ', \' \', \'\') LIKE concat(\'%\',?,\'%\') OR g.' . $this->search['key'] . ' LIKE concat(\'%\',?,\'%\'))';
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$this->search['key']], $this->search['keyword']);
                }
                $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$this->search['key']], $this->search['keyword']);
            }
        }

        //재검색
        if ($this->search['key'] && $this->search['reSearchKeyword'] && $this->search['reSearch'] == 'y') {

            // 이전 검색어들
            $arrWhereAll = [];
            foreach($this->search['reSearchKey'] as $oldKey => $oldKeyword) {
                if($oldKeyword == 'all') { // 이전 검색어가 통합검색어일때
                    foreach($searchTerms as $termsVal) {
                        if($termsVal == 'brandNm') {
                            $this->useTable[] = 'glb';
                            if ($mallBySession) {
                                $arrWhereAll[] = 'IFNULL(cbg.cateNm, cb.cateNm) LIKE concat(\'%\',?,\'%\')';
                            } else {
                                $arrWhereAll[] = 'cb.cateNm LIKE concat(\'%\',?,\'%\')';
                            }
                            $this->db->bind_param_push($this->arrBind, 's', $this->search['reSearchKeyword'][$oldKey]);
                        } else if($termsVal == 'goodsNm') {
                            if($mallBySession) {
                                $arrWhereAll[] = 'IF(gg.' . $termsVal . ' = \'\' OR gg.' . $termsVal . ' IS NULL , g.' . $termsVal . ' LIKE concat(\'%\',?,\'%\'), gg.' . $termsVal . ' LIKE concat(\'%\',?,\'%\'))';
                                $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$termsVal], $this->search['keyword']);
                            } else {
                                $arrWhereAll[] = '(REPLACE(g.' . $termsVal . ', \' \', \'\') LIKE concat(\'%\',?,\'%\') OR g.' . $termsVal . ' LIKE concat(\'%\',?,\'%\'))';
                                $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$termsVal], $this->search['reSearchKeyword'][$oldKey]);
                            }
                            $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$termsVal], $this->search['reSearchKeyword'][$oldKey]);
                        } else {
                            $arrWhereAll[] = 'g.' . $termsVal . ' LIKE concat(\'%\',?,\'%\')';
                            $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$termsVal], $this->search['reSearchKeyword'][$oldKey]);
                        }
                    }
                    $this->arrWhere[] = '(' . implode(' OR ', $arrWhereAll) . ')';
                } else {
                    if ($oldKeyword == 'brandNm') {
                        $this->useTable[] = 'glb';
                        if ($mallBySession) {
                            $this->arrWhere[] = 'IFNULL(cbg.cateNm, cb.cateNm) LIKE concat(\'%\',?,\'%\')';
                        } else {
                            $this->arrWhere[] = 'cb.cateNm LIKE concat(\'%\',?,\'%\')';
                        }
                        $this->db->bind_param_push($this->arrBind, 's', $this->search['reSearchKeyword'][$oldKey]);
                    } else {
                        $this->arrWhere[] = '(REPLACE(g.' . $oldKeyword . ', \' \', \'\')  LIKE concat(\'%\',?,\'%\') OR g.' . $oldKeyword . ' LIKE concat(\'%\',?,\'%\'))';
                        $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$oldKeyword], $this->search['reSearchKeyword'][$oldKey]);
                        $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$oldKeyword], $this->search['reSearchKeyword'][$oldKey]);
                    }
                }
            }
        } else {
            unset($this->search['reSearchKeyword']);
            unset($this->search['reSearchKey']);
        }

        if ($this->search['goodsNo']) {
            if (is_array($this->search['goodsNo'])) {
                foreach ($this->search['goodsNo'] as $key => $val) {
                    $this->db->bind_param_push($this->arrBind, 'i', $val);
                    $goodsNoTmp[] = '?';
                }
                $this->arrWhere[] =  'g.goodsNo IN (' . implode(',', $goodsNoTmp) . ')';
            } else {
                $this->arrWhere[] = 'g.goodsNo = ?';
                $this->db->bind_param_push($this->arrBind,$fieldTypeGoods['goodsNo'], $this->search['goodsNo']);
            }
        }

        // 카테고리 검색
        if ($this->search['cateGoods']) {
            $this->arrWhere[] = 'glc.cateCd = ?';
            $this->db->bind_param_push($this->arrBind, $fieldTypeLinkC['cateCd'], $this->search['cateGoods']);
            $this->useTable[] = 'glc';
        }
        // 브랜드 검색
        if ($this->search['brand']) {
            if (is_array($this->search['brand'])) {
                $arrWhereAll = [];
                foreach ($this->search['brand'] as $keyNm) {
                    $arrWhereAll[] = 'glb.cateCd = ? AND glb.cateLinkFl = "y"';
                    $this->db->bind_param_push($this->arrBind, $fieldTypeLinkB['cateCd'], $keyNm);
                    $this->useTable[] = 'glb';
                }
                $this->arrWhere[] = '(' . implode(' OR ', $arrWhereAll) . ')';

            } else {
                $this->arrWhere[] = 'glb.cateCd = ? AND glb.cateLinkFl = "y"';
                $this->db->bind_param_push($this->arrBind, $fieldTypeLinkB['cateCd'], $this->search['brand']);
                $this->useTable[] = 'glb';
            }

        }

        // 상품가격 검색
        if ($this->search['goodsPrice'][1]) {
            if($mallBySession) {
                $exchangeRate = new ExchangeRate();
                $number = $exchangeRate->getExchangeRate()['exchangeRate'.$mallBySession['currencyConfig']['isoCode']];

                $this->arrWhere[] = 'g.goodsPrice BETWEEN ? AND ?';
                $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $this->search['goodsPrice'][0]*$number);
                $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $this->search['goodsPrice'][1]*$number);

            } else {
                $this->arrWhere[] = 'g.goodsPrice BETWEEN ? AND ?';
                $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $this->search['goodsPrice'][0]);
                $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsPrice'], $this->search['goodsPrice'][1]);
            }
        }

        //색깔 검색
        if ($this->search['goodsColor']) {
            $arrWhereAll = [];
            foreach ($this->search['goodsColor'] as $keyNm) {
                $arrWhereAll[] = '(g.goodsColor LIKE concat(\'%\',?,\'%\'))';
                $this->db->bind_param_push($this->arrBind, $fieldTypeGoods['goodsColor'], $keyNm);
            }
            $this->arrWhere[] = '(' . implode(' OR ', $arrWhereAll) . ')';
            unset($arrWhereAll);
        }

        //최근 검색 / 등록일 30일 기준
        if ($this->search['newGoods']) {

            $startRegDt = date('Y-m-d', strtotime('-1 month'));
            $endRegDt = date('Y-m-d');

            $this->arrWhere[] = 'g.regDt BETWEEN ? AND ?';
            $this->db->bind_param_push($this->arrBind, 's', $startRegDt . ' 00:00:00');
            $this->db->bind_param_push($this->arrBind, 's', $endRegDt . ' 23:59:59');
        }


        //무료배송
        if ($this->search['freeDelivery']) {

            $tmpWhere = [];

            $delivery = \App::load('\\Component\\Delivery\\Delivery');
            $deliveryData = $delivery->getDeliveryGoods(['goodsDeliveryFixFl' => ['free']]);

            if (is_array($deliveryData)) {
                foreach ($deliveryData as $val) {
                    $tmpWhere[] = 'g.deliverySno = ?';
                    $this->db->bind_param_push($this->arrBind, 's', $val['sno']);
                }
                $this->arrWhere[] = '(' . implode(' OR ', $tmpWhere) . ')';
                unset($tmpWhere);
            }
        }

        //제외 상품
        if ($this->search['exceptGoodsNo']) {
            $this->arrWhere[] = 'g.goodsNo NOT IN (\'' . implode('\',\'', $this->search['exceptGoodsNo']) . '\')';
        }

        //제외 카테고리
        if ($this->search['exceptCateCd']) {
            $this->arrWhere[] = 'g.cateCd NOT IN (\'' . implode('\',\'', $this->search['exceptCateCd']) . '\')';
        }

        //제외 브랜드
        if ($this->search['exceptBrandCd']) {
            $this->arrWhere[] = 'g.brandCd NOT IN (\'' . implode('\',\'', $this->search['exceptBrandCd']) . '\')';
        }

        //제외 공급사
        if ($this->search['exceptScmNo']) {
            $this->arrWhere[] = 'g.scmNo NOT IN (\'' . implode('\',\'', $this->search['exceptScmNo']) . '\')';
        }

        if ($this->search['goodsIcon']) {
            $arrWhereAll = [];
            foreach ($this->search['goodsIcon'] as $periodFl => $value) {
                switch ($periodFl) {
                    case 'y': //기간제한 아이콘
                        foreach ($value as $icon) {
                            $arrWhereAll[] = '(gi.goodsIconCd = ? AND gi.iconKind = \'pe\' AND (? BETWEEN gi.goodsIconStartYmd AND gi.goodsIconEndYmd))';
                            $this->db->bind_param_push($this->arrBind, 's', $icon);
                            $this->db->bind_param_push($this->arrBind, 's', gd_date_format('Y-m-d', 'now'));
                        }
                        break;
                    case 'n': //무제한 아이콘  + 상품 혜택 아이콘 검색 추가
                        foreach ($value as $icon) {
                            $arrWhereAll[] = 'gi.goodsIconCd = ? AND gi.iconKind = \'un\'';
                            $this->db->bind_param_push($this->arrBind, 's', $icon);
                            if($goodsBenefitUse == 'y') {
                                $arrWhereAll[] = 'gi.goodsIconCd = ? AND gi.iconKind = \'pr\'';
                                $this->db->bind_param_push($this->arrBind, 's', $icon); //상품 혜택 아이콘 검색
                            }
                        }
                        break;
                }
            }
            $this->arrWhere[] = '(' . implode(' OR ', $arrWhereAll) . ')';
            unset($arrWhereAll);
        }

        if (empty($this->arrBind)) {
            $this->arrBind = null;
        }
    }

    /**
     * 위젯용 상품 정보 출력
     *
     * @param string  $getMethod     상품 추출 방법 - 모든 상품(all), 카테고리(category), 상품테마(theme), 이벤트(event), 관련 상품(relation_a,
     *                               relation_m), 상품 번호별 출력(goods)
     * @param string  $extractKey    상품 추출키 (null, 카테고리코드, 상품테마코드, 상품 번호)
     * @param integer $displayCnt    상품 출력 갯수 - 기본 10개
     * @param string  $displayOrder  상품 기본 정렬 - 'sort asc', Category::getSort() 참고
     * @param string  $imageType     이미지 타입 - 기본 'main'
     * @param boolean $optionFl      옵션 출력 여부 - true or false (기본 false)
     * @param boolean $soldOutFl     품절상품 출력 여부 - true or false (기본 true)
     * @param boolean $brandFl       브랜드 출력 여부 - true or false (기본 false)
     * @param boolean $couponPriceFl 쿠폰가격 출력 여부 - true or false (기본 false)
     * @param integer $viewWidthSize 실제 출력할 이미지 사이즈 (기본 null)
     * @param boolean $usePage       paging 사용여부 (타임세일 더보기로 인해 추가)
     * @param integer $goodsNo       관련상품 자동진열시 상세접속한 상품제외 (기본 null)
     *
     * @return array 상품 정보
     */
    // 모아컴즈 HD : 20220825 : $displayOrder = 'sort asc' 기본정렬을 wishCnt desc로 변경
    public function goodsDataDisplay($getMethod = 'all', $extractKey = null, $displayCnt = 10, $displayOrder = 'wishCnt desc', $imageType = 'main', $optionFl = false, $soldOutFl = true, $brandFl = false, $couponPriceFl = false, $viewWidthSize = null, $usePage = false, $goodsNo = null)
    {
        $mallBySession = SESSION::get(SESSION_GLOBAL_MALL);

        $where = [];
        $join = [];
        $arrBind = [];
        $sortField = '';
        $viewName = "";

        // --- 상품 추출 방법에 따른 처리
        switch ($getMethod) {

            // --- 모든 상품
            case 'all':

                // 정렬 처리
                if ($displayOrder == 'sort asc') {
                    $displayOrder = 'g.goodsNo desc';
                } else if ($displayOrder == 'sort desc') {
                    $displayOrder = 'g.goodsNo asc';
                }

                break;

            // --- 카테고리
            case 'category':

                // 카테고리 코드가 없는 경우 리턴
                if (is_null($extractKey)) {
                    return;
                }

                // 정렬 처리
                if ($displayOrder == 'sort asc') {
                    $displayOrder = 'gl.goodsSort desc';
                } else if ($displayOrder == 'sort desc') {
                    $displayOrder = 'gl.goodsSort asc';
                }

                $this->db->bind_param_push($arrBind, 's', $extractKey);
                $join[] = ' INNER JOIN ' . DB_GOODS_LINK_CATEGORY . ' gl ON g.goodsNo = gl.goodsNo ';
                $where[] = 'gl.cateCd = ?';

                break;

            // --- 브랜드
            case 'brand':

                // 카테고리 코드가 없는 경우 리턴
                if (is_null($extractKey)) {
                    return;
                }

                // 정렬 처리
                if ($displayOrder == 'sort asc') {
                    $displayOrder = 'gl.goodsSort desc';
                } else if ($displayOrder == 'sort desc') {
                    $displayOrder = 'gl.goodsSort asc';
                }

                $this->db->bind_param_push($arrBind, 's', $extractKey);
                $join[] = ' INNER JOIN ' . DB_GOODS_LINK_BRAND . ' gl ON g.goodsNo = gl.goodsNo ';
                $where[] = 'gl.cateCd = ?';

                break;

            // --- 상품테마
            case 'theme':

                // 상품테마 코드가 없는 경우 리턴
                if (is_null($extractKey)) {
                    return;
                }

                // 상품 테마 테이타
                $data = $this->getDisplayThemeInfo($extractKey);

                // 데이타가 없으면 리턴
                if (empty($data['goodsNo'])) {
                    return;
                }

                // 쿼리 생성
                $queryData = $this->setGoodsListQueryForGoodsno($data['goodsNo'], $displayOrder, $displayCnt, $arrBind);
                $sortField = $queryData['sortField'];
                $where[] = $queryData['where'];
                unset($queryData);

                break;

            // --- 관련 상품
            case 'relation_a':
            case 'relation_m':

                // 코드(카테고리 코드 및 상품 코드)가 없는 경우 리턴
                if (is_null($extractKey)) {
                    return;
                }

                $relationMode = explode('_', $getMethod);


                // 자동인 경우
                if ($relationMode[1] == 'a') {

                    // 정렬 설정
                    $displayOrder = 'rand()';

                    // 관련 상품 출력 갯수 체크
                    if (is_null($displayCnt)) {
                        return;
                    }
                    $this->db->bind_param_push($arrBind, 's', $extractKey);
                    $join[] = ' INNER JOIN (SELECT g.goodsNo FROM '.DB_GOODS_LINK_CATEGORY.' glc INNER JOIN '.DB_GOODS.' g ON glc.goodsNo=g.goodsNo AND g.delFl=\'n\' WHERE glc.cateCd=? limit 0,1000) gl ON g.goodsNo = gl.goodsNo ';

                    // 수동인 경우
                } else if ($relationMode[1] == 'm') {

                    // 쿼리 생성
                    $queryData = $this->setGoodsListQueryForGoodsno($extractKey, $displayOrder, $displayCnt, $arrBind);
                    $sortField = $queryData['sortField'];
                    $where[] = $queryData['where'];
                    unset($queryData);
                }

                break;

            // --- 상품 번호별 출력
            case 'goods':

                if ($usePage === true) {
                    $page = \App::load('\\Component\\Page\\Page');
                    $page->page['list'] = $displayCnt; // 페이지당 리스트 수
                    $page->block['cnt'] = !Request::isMobile() ? 10 : 5; // 블록당 리스트 개수
                    $page->setPage();
                    $page->setUrl(\Request::getQueryString());
                }


                // 상품 코드가 없는 경우 리턴
                if (is_null($extractKey)) {
                    return;
                }


                $viewName = "main";

                // 쿼리 생성
                $queryData = $this->setGoodsListQueryForGoodsno($extractKey, $displayOrder, $displayCnt, $arrBind);
                $sortField = gd_isset($queryData['sortField']);
                $where[] = $queryData['where'];
                unset($queryData);

                break;

            // --- 상품 번호별 출력
            case 'event':

                $tmpKey = explode(MARK_DIVISION, $extractKey);

                // 상품 코드가 없는 경우 리턴
                if (is_null($tmpKey[0])) {
                    return;
                }

                $arrGoodsNo = explode(STR_DIVISION, $tmpKey[0]);
                $displayCnt = count($arrGoodsNo);

                // 쿼리 생성
                $queryData = $this->setGoodsListQueryForGoodsno($tmpKey[0], $displayOrder, $displayCnt, $arrBind);
                $sortField = gd_isset($queryData['sortField']);
                $where[] = $queryData['where'];

                if (empty($tmpKey[1]) === false) {
                    $this->db->bind_param_push($arrBind, 's', $tmpKey[1]);
                    $where[] = 'g.cateCd LIKE concat(?,\'%\')';
                }
                if (empty($tmpKey[2]) === false) {
                    $this->db->bind_param_push($arrBind, 's', $tmpKey[2]);
                    $where[] = 'g.brandCd LIKE concat(?,\'%\')';
                }
                unset($queryData);

                break;

            // 그외는 리턴
            default:
                return;
                break;
        }

        // 품절 처리 여부
        if ($soldOutFl === false) {
            $where[] = 'NOT(g.stockFl = \'y\' AND g.totalStock = 0) AND NOT(g.soldOutFl = \'y\')';
        }


        //접근권한 체크
        if (gd_check_login()) {
            $where[] = '(g.goodsAccess !=\'group\'  OR (g.goodsAccess=\'group\' AND FIND_IN_SET(\''.Session::get('member.groupSno').'\', REPLACE(g.goodsAccessGroup,"'.INT_DIVISION.'",","))) OR (g.goodsAccess=\'group\' AND !FIND_IN_SET(\''.Session::get('member.groupSno').'\', REPLACE(g.goodsAccessGroup,"'.INT_DIVISION.'",",")) AND g.goodsAccessDisplayFl =\'y\'))';
        } else {
            $where[] = '(g.goodsAccess=\'all\' OR (g.goodsAccess !=\'all\' AND g.goodsAccessDisplayFl =\'y\'))';
        }

        //성인인증안된경우 노출체크 상품은 노출함
        if (gd_check_adult() === false) {
            $where[]= '(onlyAdultFl = \'n\' OR (onlyAdultFl = \'y\' AND onlyAdultDisplayFl = \'y\'))';
        }


        // 출력 여부
        $where[] = 'g.' . $this->goodsDisplayFl . ' = \'y\'';
        $where[] = 'g.delFl = \'n\'';
        $where[] = 'g.applyFl = \'y\'';
        $where[] = '(UNIX_TIMESTAMP(g.goodsOpenDt) IS NULL  OR UNIX_TIMESTAMP(g.goodsOpenDt) = 0 OR UNIX_TIMESTAMP(g.goodsOpenDt) < UNIX_TIMESTAMP())';

        if(strpos($displayOrder, "goodsNo") === false) $displayOrder = $displayOrder.', goodsNo desc ';
        if(strpos($displayOrder, "soldOut") !== false) $addField = ",( if (g.soldOutFl = 'y' , 'y', if (g.stockFl = 'y' AND g.totalStock <= 0, 'y', 'n') ) ) as soldOut";

        if ($usePage === true) {
            $this->db->strLimit = $page->recode['start'] . ',' . $displayCnt;
        } else {
            if (is_null($displayCnt) === false) {
                $this->db->strLimit = '0, ' . $displayCnt;
            }
        }
        // 상품 데이타 처리
        $this->setGoodsListField(); // 상품 리스트용 필드
        $this->db->strField = $this->goodsListField . gd_isset($addField) . $sortField;
        $this->db->strJoin = implode('', $join);
        $this->db->strWhere = implode(' AND ', $where);
        $this->db->strOrder = $displayOrder;

        if($getMethod =='relation_a') {
            $goodsNo = ($goodsNo) ? $goodsNo : null;
            $getData = $this->getGoodsAutoRelation($goodsNo, null, $arrBind, true, $getMethod);
        } else {
            $getData = $this->getGoodsInfo(null, null, $arrBind, true, $usePage);
        }

        if (empty($getData)) {
            return;
        }
        // 상품 정보 세팅
        if (empty($getData) === false) {
            $this->setGoodsListInfo($getData, $imageType, $optionFl, $couponPriceFl, $viewWidthSize, $viewName,$brandFl);
        }

        // 모아컴즈 HD : 20220629 : 브랜드 정보 불러오기
        if(count($getData) > 0) {
            $bindQuery = $arrBind = null;
            foreach (array_column($getData, 'brandCd') as $val) {
                $bindQuery[] = '?';
                $this->db->bind_param_push($arrBind, 's', $val);
            }
            $strSQLGlobal = "SELECT cateNm,cateCd FROM " . DB_CATEGORY_BRAND . "  WHERE cateCd IN (" . implode(",", $bindQuery) . ")";

            $tmpData = $this->db->query_fetch($strSQLGlobal, $arrBind);
            $brandData = array_combine(array_column($tmpData, 'cateCd'), $tmpData);

            foreach ($getData as $k => $v){
                if($brandData) {
                    $getData[$k]['brandNm'] = $brandData[$v['brandCd']]['cateNm'];
                }
            }
        }
        // 모아컴즈 HD 끝

        return gd_htmlspecialchars_stripslashes($getData);
    }

}