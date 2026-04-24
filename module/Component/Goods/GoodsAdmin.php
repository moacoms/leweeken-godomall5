<?php

/**
 * 상품 class
 *
 * 상품 관련 관리자 Class
 * @author artherot
 * @version 1.0
 * @since 1.0
 * @copyright Copyright (c), Godosoft
 */
namespace Component\Goods;

use Component\Member\Group\Util as GroupUtil;
use Component\Member\Manager;
use Component\Page\Page;
use Component\Storage\Storage;
use Component\Database\DBTableField;
use Component\Validator\Validator;
use Framework\Debug\Exception\AlertBackException;
use Framework\ObjectStorage\Service\ImageUploadService;
use Framework\Utility\ProducerUtils;
use Framework\Utility\StringUtils;
use Framework\Utility\ArrayUtils;
use Encryptor;
use Globals;
use LogHandler;
use UserFilePath;
use Request;
use Exception;
use Session;
use App;

class GoodsAdmin extends \Bundle\Component\Goods\GoodsAdmin
{

    /**
     * 상품 정보 저장
     *
     * @param array $arrData 저장할 정보의 배열
     */
    public function saveInfoGoods($arrData)
    {
        // 상품명 체크
        if (Validator::required(gd_isset($arrData['goodsNm'])) === false) {
            throw new \Exception(__('상품명은 필수 항목 입니다.'), 500);

        }

        // 상품명 NFC로 변경
        $arrData['goodsNm'] = StringUtils::convertStringToNFC($arrData['goodsNm']);
        if ($arrData['goodsNmFl'] == 'e') {
            if (empty($arrData['goodsNmMain']) === false) {
                $arrData['goodsNmMain'] = StringUtils::convertStringToNFC($arrData['goodsNmMain']);
            }
            if (empty($arrData['goodsNmList']) === false) {
                $arrData['goodsNmList'] = StringUtils::convertStringToNFC($arrData['goodsNmList']);
            }
            if (empty($arrData['goodsNmDetail']) === false) {
                $arrData['goodsNmDetail'] = StringUtils::convertStringToNFC($arrData['goodsNmDetail']);
            }
            if (empty($arrData['goodsNmPartner']) === false) {
                $arrData['goodsNmPartner'] = StringUtils::convertStringToNFC($arrData['goodsNmPartner']);
            }
        }

        $updateFl = "n";

        //기존정보 복사인경우 이미지 경로 초기화
        if($arrData['applyGoodsCopy']) {
            $arrData['imagePath'] = null;
            unset($arrData['optionY']['sno']);
            //unset($arrData['imageDB']['sno']);
            //unset($arrData['imageDB']['imageCode']);
        }
        // 공급자 아이디
        gd_isset($arrData['scmNo'], DEFAULT_CODE_SCMNO);

        if (empty($arrData['brandCdNm'])) unset($arrData['brandCd']);

        // 대표 카테고리 설정
        if (isset($arrData['cateCd']) == false && is_array($arrData['link'])) {
            foreach ($arrData['link']['cateCd'] as $key => $val) {
                if ($arrData['link']['cateLinkFl'][$key] == 'y') {
                    $arrData['cateCd'] = $val;
                    break;
                }
            }
        }

        // 매입처 삭제 체크시 매입처 초기화
        if ($arrData['purchaseNoDel'] == 'y') $arrData['purchaseNo'] = '';

        // 브랜드 삭제 체크시 브랜드 초기화
        if ($arrData['brandCdDel'] == 'y') $arrData['brandCd'] = '';

        // KC인증 정보 JSON처리
        foreach ($arrData['kcmarkInfo']['kcmarkNo'] as $kcMarkKey => $kcMarkValue) {
            $kcMark[$kcMarkKey]['kcmarkDt'] = $arrData['kcmarkDt'][$kcMarkKey];
            $kcMark[$kcMarkKey]['kcmarkFl'] = $arrData['kcmarkInfo']['kcmarkFl'];
            $kcMark[$kcMarkKey]['kcmarkNo'] = $arrData['kcmarkInfo']['kcmarkNo'][$kcMarkKey];
            $kcMark[$kcMarkKey]['kcmarkDivFl'] = $arrData['kcmarkInfo']['kcmarkDivFl'][$kcMarkKey];
        }
        unset($arrData['kcmarkInfo']['kcmarkFl']);
        unset($arrData['kcmarkDt']);
        $arrData['kcmarkInfo'] = json_encode($kcMark, JSON_FORCE_OBJECT);

        //대표 색상
        if (is_array($arrData['goodsColor'])) {
            $arrData['goodsColor'] = implode(STR_DIVISION, $arrData['goodsColor']);
        } else {
            $arrData['goodsColor'] = "";
        }

        //구매 가능 권한 설정
        if ($arrData['goodsPermission'] === 'group' && is_array($arrData['memberGroupNo'])) {
            $arrData['goodsPermissionGroup'] = implode(INT_DIVISION, $arrData['memberGroupNo']);
        } else $arrData['goodsPermissionGroup'] = '';

        //구매불가 고객 가격 대체문구 사용 사용안함일경우 초기화
        if (empty($arrData['goodsPermissionPriceStringFl'])) $arrData['goodsPermissionPriceStringFl'] = 'n';

        //접근 가능 권한 설정
        if ($arrData['goodsAccess'] === 'group' && is_array($arrData['accessMemberGroupNo'])) {
            $arrData['goodsAccessGroup'] = implode(INT_DIVISION, $arrData['accessMemberGroupNo']);
        } else $arrData['goodsAccessGroup'] = '';

        //미인증 고객 상품 노출함 사용안함일경우 초기화
        if (empty($arrData['onlyAdultDisplayFl'])) $arrData['onlyAdultDisplayFl'] = 'n';

        //미인증 고객 상품 이미지 노출함  사용안함일경우 초기화
        if (empty($arrData['onlyAdultImageFl'])) $arrData['onlyAdultImageFl'] = 'n';

        //접근불가 고객 상품 노출함 사용안함일경우 초기화
        if (empty($arrData['goodsAccessDisplayFl'])) $arrData['goodsAccessDisplayFl'] = 'n';

        //통합설정인 경우 개별설정값 초기화
        if ($arrData['mileageFl'] == 'c') $arrData['mileageGoods'] = '';

        //상품할인설정 사용안함일경우 초기화
        if ($arrData['goodsDiscountFl'] == 'n') $arrData['goodsDiscount'] = '';

        //pc모바일상세설명
        if (empty($arrData['goodsDescriptionSameFl'])) $arrData['goodsDescriptionSameFl'] = 'n';

        if (empty($arrData['optionImagePreviewFl'])) $arrData['optionImagePreviewFl'] = 'n';
        if (empty($arrData['optionImageDisplayFl'])) $arrData['optionImageDisplayFl'] = 'n';

        if (empty($arrData['restockFl'])) $arrData['restockFl'] = 'n';

        // 상품설명에 관리자 주소가 있는경우 제거
        if (gd_isset($arrData['goodsDescription'])) {
            $scheme = Request::getScheme() . '://';
            $getHost = $scheme . Request::getHost();
            if (strpos($arrData['goodsDescription'], $getHost) !== false) {
                $arrData['goodsDescription'] = str_replace($getHost, '', $arrData['goodsDescription']);
            }
        }

        // 모바일 상품설명에 관리자 주소가 있는경우 제거
        if (gd_isset($arrData['goodsDescriptionMobile'])) {
            $scheme = Request::getScheme() . '://';
            $getHost = $scheme . Request::getHost();
            if (strpos($arrData['goodsDescriptionMobile'], $getHost) !== false) {
                $arrData['goodsDescriptionMobile'] = str_replace($getHost, '', $arrData['goodsDescriptionMobile']);
            }
        }

        //추가상품
        if ($arrData['addGoodsFl'] == 'y' && is_array($arrData['goodsNoData'])) {
            $goodsNoData = [];
            if (is_array($arrData['goodsNoData'])) {
                if (gd_isset($arrData['addGoodsGroupTitle']) && is_array($arrData['addGoodsGroupTitle'])) {
                    $startGoodsNo = 0;
                    foreach ($arrData['addGoodsGroupCnt'] as $k => $v) {
                        $goodsNoData = array_slice($arrData['goodsNoData'], $startGoodsNo, $v);

                        $addGoods[$k]['title'] = $arrData['addGoodsGroupTitle'][$k];
                        if ($arrData['addGoodsGroupMustFl'][$k]) $addGoods[$k]['mustFl'] = 'y';
                        else  $addGoods[$k]['mustFl'] = 'n';
                        $addGoods[$k]['addGoods'] = $goodsNoData;

                        $startGoodsNo += $v;
                    }
                }
            }


            if ($addGoods) $arrData['addGoods'] = json_encode(gd_htmlspecialchars($addGoods), JSON_UNESCAPED_UNICODE);
        } else {
            $arrData['addGoods'] = "";
        }

        if ($arrData['payLimitFl'] == 'y') {

            $arrData['payLimit'] = implode(STR_DIVISION, $arrData['payLimit']);

            unset($payLimit);
            unset($payLimitArr);

        } else {
            $arrData['payLimit'] = "";
        }


        //판매기간
        if ($arrData['salesDateFl'] == 'y' && is_array($arrData['salesDate'])) {
            $arrData['salesStartYmd'] = $arrData['salesDate'][0];
            $arrData['salesEndYmd'] = $arrData['salesDate'][1];
        } else {
            $arrData['salesStartYmd'] = '';
            $arrData['salesEndYmd'] = '';
        }


        //외부 동영상
        if ($arrData['externalVideoSizeFl'] == 'y') {
            $arrData['externalVideoWidth'] = 0;
            $arrData['externalVideoHeight'] = 0;
        }

        // 상품 필수 정보 처리
        $arrData['goodsMustInfo'] = '';
        if (isset($arrData['addMustInfo']) && is_array($arrData['addMustInfo']) && is_array($arrData['addMustInfo']['infoTitle'])) {
            $tmpGoodsMustInfo = array();
            $i = 0;
            foreach ($arrData['addMustInfo']['infoTitle'] as $mKey => $mVal) {
                foreach ($mVal as $iKey => $iVal) {
                    $tmpGoodsMustInfo['line' . $i]['step' . $iKey]['infoTitle'] = $iVal;
                    $tmpGoodsMustInfo['line' . $i]['step' . $iKey]['infoValue'] = $arrData['addMustInfo']['infoValue'][$mKey][$iKey];
                }
                $i++;
            }

            $arrData['goodsMustInfo'] = json_encode(gd_htmlspecialchars($tmpGoodsMustInfo), JSON_UNESCAPED_UNICODE);

            unset($arrData['addMustInfo'], $tmpGoodsMustInfo, $tmpGoodsMustInfo);
        }

        // 옵션 사용여부에 따른 재정의 및 배열 삭제

        $optionType = gd_policy('goods.option_1903');
        if($optionType['use'] == 'y' && $arrData['optionFl'] == 'y' && $arrData['optionReged'] != 'y'){
        }else {
            if ($arrData['optionFl'] == 'y') {
                //옵션이 있었는지 확인 -> 원복함 sf2000 2019-06-03
                //$goodsCopyData = $this->getDataGoodsOption(gd_isset($arrData['applyNo']));
                //$goodsCopyData = $goodsCopyData['data'];
                // 신규 폼 + 상품 복사 + 원본 상품에 옵션이 있다면 기존 원본 상품의 옵션 복사
                //&& $goodsCopyData['optionFl'] == 'y' && empty($arrData['optionTempSession'])


                // 신규 폼 + 상품 복사라면
                if($optionType['use'] == 'y' && $arrData['applyGoodsCopy']){

                    // 옵션의 존재여부에 따른 체크
                    if (empty($arrData['optionY']['optionName']) === false && empty($arrData['optionY']['optionValue']) === false) {
                        unset($arrData['optionY']['optionNo']);
                        foreach ($arrData['optionY']['optionValueText'] as $k => $v) {
                            $arrData['optionY']['optionNo'][] = $k + 1;
                            $tmpOptionText = explode(STR_DIVISION, $v);
                            foreach ($tmpOptionText as $k1 => $v1) {
                                $arrData['optionY']['optionValue' . ($k1 + 1)][] = trim($v1);
                            }
                        }

                        unset($arrData['optionY']['optionValueText']);

                        $arrData['option'] = $arrData['optionY'];
                        $arrData['optionDisplayFl'] = $arrData['option']['optionDisplayFl'];
                        $arrData['optionName'] = implode(STR_DIVISION, $arrData['option']['optionName']);

                        if ($optionType['use'] == 'y' && $arrData['optionFl'] == 'y' && $arrData['optionReged'] != 'y') {
                            if (count($arrData['option']['optionCnt']) == 1) {
                                $arrData['optionDisplayFl'] = 's';
                            }
                        }

                        unset($arrData['option']['optionDisplayFl']);
                        unset($arrData['option']['optionName']);

                        foreach($arrData['option']['optionSellFl'] as $k => $v){
                            if($v != 'n' && $v != 'y'){
                                $arrData['option']['optionSellCode'][$k] = $arrData['option']['optionSellFl'][$k];
                                $arrData['option']['optionSellFl'][$k] = 't';
                            }
                        }
                        foreach($arrData['option']['optionDeliveryFl'] as $k => $v){
                            if($v != 'normal'){
                                $arrData['option']['optionDeliveryCode'][$k] = $arrData['option']['optionDeliveryFl'][$k];
                                $arrData['option']['optionDeliveryFl'][$k] = 't';
                            }
                        }
                    }else{
                        //복사 원본 상품 정보 가져오기
                        $goodsCopyData = $this->getDataGoodsOption(gd_isset($arrData['applyNo']), !empty($arrData['applyGoodsCopy']));
                        $goodsCopyData = $goodsCopyData['data'];
                        $arrData['option']['optionDisplayFl'] = $goodsCopyData['optionDisplayFl'];
                        $totalOptions = 1;
                        for($goodsCopyOptionIndex=1;$goodsCopyOptionIndex<=5;$goodsCopyOptionIndex++){
                            $cnt = count($goodsCopyData['option']['optVal'][$goodsCopyOptionIndex]);
                            if($cnt > 0){
                                $tmpOptionCnt[$goodsCopyOptionIndex] = $cnt;
                                $totalOptions *= $cnt;
                            }
                        }
                        $arrData['option']['optionCnt'] = $tmpOptionCnt;
                        $arrData['option']['optionName'] = $goodsCopyData['optionName'];

                        $optionKey = $optionVal = 0;
                        foreach($goodsCopyData['option']['optVal'] as $val){
                            foreach($val as $innerKey => $innerVal){
                                $arrData['option']['optionValue'][$optionKey][$optionVal] = $innerVal;
                                $optionVal ++;
                            }
                            $optionVal = 0;
                            $optionKey ++ ;
                        }

                        for($goodsCopyOptionIndex=0;$goodsCopyOptionIndex<$totalOptions;$goodsCopyOptionIndex++){
                            $arrData['option']['optionCostPrice'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionCostPrice'];
                            $arrData['option']['optionPrice'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionPrice'];
                            $arrData['option']['stockCnt'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['stockCnt'];
                            $arrData['option']['optionViewFl'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionViewFl'];
                            $arrData['option']['optionSellFl'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionSellFl'];
                            $arrData['option']['optionSellCode'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionSellCode'];
                            $arrData['option']['optionDeliveryFl'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionDeliveryFl'];
                            $arrData['option']['optionDeliveryCode'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionDeliveryCode'];
                            $arrData['option']['optionCode'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionCode'];
                            $arrData['option']['optionMemo'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionMemo'];
                            $arrData['option']['sno'][$goodsCopyOptionIndex] = '';
                            $arrData['option']['optionNo'][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionNo'];
                            for($goodsCopyOptioninnerIndex=1;$goodsCopyOptioninnerIndex<=count($arrData['option']['optionCnt']);$goodsCopyOptioninnerIndex++) {
                                $arrData['option']['optionValue'.$goodsCopyOptioninnerIndex][$goodsCopyOptionIndex] = $goodsCopyData['option'][$goodsCopyOptionIndex]['optionValue'.$goodsCopyOptioninnerIndex];
                            }
                        }

                        $arrData['optionDisplayFl'] = $goodsCopyData['optionDisplayFl'];
                        $arrData['optionImagePreviewFl'] = $goodsCopyData['optionImagePreviewFl'];
                        $arrData['optionImageDisplayFl'] = $goodsCopyData['optionImageDisplayFl'];
                        $arrData['optionName'] = implode(STR_DIVISION, $goodsCopyData['optionName']);

                        foreach($goodsCopyData['optionIcon'] as $key => $val){
                            $arrData['optionYIcon']['goodsImage'][0][$key] = '';
                            $arrData['optionYIcon']['goodsImageText'][0][$key] = '';
                            if (strtolower(substr($val['goodsImage'],0,4)) =='http' ) {
                                $arrData['optionYIcon']['goodsImageText'][0][$key] = $val['goodsImage'];
                            }else{
                                $arrData['optionYIcon']['goodsImage'][0][$key] = $val['goodsImage'];
                            }
                        }
                    }
                    //기존 폼 일 경우 또는 상품 복사가 아닌 경우
                } else {
                    // 옵션의 존재여부에 따른 체크
                    if (isset($arrData['optionY']) === false || isset($arrData['optionY']['optionName']) === false || isset($arrData['optionY']['optionValue']) === false) {
                        if ($optionType['use'] == 'y' && $arrData['optionFl'] == 'y' && $arrData['optionReged'] != 'y') {
                        } else {
                            throw new \Exception(__("옵션값을 확인해주세요."), 500);
                        }
                    }
                    unset($arrData['optionY']['optionNo']);
                    foreach ($arrData['optionY']['optionValueText'] as $k => $v) {
                        $arrData['optionY']['optionNo'][] = $k + 1;
                        $tmpOptionText = explode(STR_DIVISION, $v);
                        foreach ($tmpOptionText as $k1 => $v1) {
                            $arrData['optionY']['optionValue' . ($k1 + 1)][] = trim($v1);
                        }
                    }

                    unset($arrData['optionY']['optionValueText']);

                    $arrData['option'] = $arrData['optionY'];
                    $arrData['optionDisplayFl'] = $arrData['option']['optionDisplayFl'];
                    $arrData['optionName'] = implode(STR_DIVISION, $arrData['option']['optionName']);

                    if ($optionType['use'] == 'y' && $arrData['optionFl'] == 'y' && $arrData['optionReged'] != 'y') {
                        if (count($arrData['option']['optionCnt']) == 1) {
                            $arrData['optionDisplayFl'] = 's';
                        }
                    }

                    unset($arrData['option']['optionDisplayFl']);
                    unset($arrData['option']['optionName']);

                    foreach($arrData['option']['optionSellFl'] as $k => $v){
                        if($v != 'n' && $v != 'y'){
                            $arrData['option']['optionSellCode'][$k] = $arrData['option']['optionSellFl'][$k];
                            $arrData['option']['optionSellFl'][$k] = 't';
                        }
                    }
                    foreach($arrData['option']['optionDeliveryFl'] as $k => $v){
                        if($v != 'normal'){
                            $arrData['option']['optionDeliveryCode'][$k] = $arrData['option']['optionDeliveryFl'][$k];
                            $arrData['option']['optionDeliveryFl'][$k] = 't';
                        }
                    }
                }
            } else {

                $arrData['optionN']['stockCnt'][0] = $arrData['stockCnt'];
                $arrData['optionN']['optionPrice'][0] = 0;
                $arrData['optionN']['reset'][0] = true;
                $arrData['option'] = $arrData['optionN'];
                $arrData['optionName'] = "";
            }
        }
        unset($arrData['optionY']);
        unset($arrData['optionN']);


        // 텍스트 옵션 필수 여부 기본값 설정
        if ($arrData['optionTextFl'] == 'y') {
            // 텍스트 옵션 값이 있는 지를 체크함
            if (isset($arrData['optionText']) === false || empty($arrData['optionText']['optionName'][0]) === true) {
                // 옵션명이나 값이 없는 경우 사용안함 처리
                $arrData['optionTextFl'] = 'n';
                if (isset($arrData['optionText']) === true) {
                    unset($arrData['optionText']);
                }
            } else {
                for ($i = 0; $i < count($arrData['optionText']['optionName']); $i++) {
                    gd_isset($arrData['optionText']['mustFl'][$i], 'n');
                }
            }
        }

        // 최대 / 최소 수량
        if ($arrData['maxOrderChk'] == 'n') {
            $arrData['fixedOrderCnt'] = 'option';
            $arrData['maxOrderCnt'] = 0;
            $arrData['minOrderCnt'] = 1;
        }

        // goodsNo 처리
        if ($arrData['mode'] == 'register') {
            $arrData['goodsNo'] = $this->doGoodsNoInsert();
        } else {
            // goodsNo 체크
            if (Validator::required(gd_isset($arrData['goodsNo'])) === false) {
                throw new \Exception(__('상품번호는 필수 항목입니다.'), 500);
            }
        }
        $this->goodsNo = $arrData['goodsNo'];

        if(!Session::get('manager.isProvider')) { // 본사만 실행

            // 상품등록 및 수정시에 메인상품진열 저장
            $strWhere = "kind = ?";
            $this->db->bind_param_push($arrBind['bind'], 's', 'main');
            $strSQL = "SELECT sno, themeCd, sortAutoFl, goodsNo, fixGoodsNo, exceptGoodsNo FROM " . DB_DISPLAY_THEME . " WHERE " .$strWhere;
            $themeAllData = $this->db->query_fetch($strSQL, $arrBind['bind'], false);

            // 메인상품진열 루프
            foreach($themeAllData as $themeKey => $themeVal){
                $chkGoodsNo[0] = $arrData['goodsNo'];    // 상품값

                // 상품진열이 선택 되었다면
                if (in_array($themeVal['sno'], $arrData['displayThemeSno'])) {
                    $val = $themeVal['sno'];
                    $arrBind = [];
                    $strWhere = "sno = ?";
                    $this->db->bind_param_push($arrBind['bind'], 'i', $val);
                    $strSQL = "SELECT themeCd, sortAutoFl, goodsNo, exceptGoodsNo FROM " . DB_DISPLAY_THEME . " WHERE " . $strWhere;
                    $themeData = $this->db->query_fetch($strSQL, $arrBind['bind'], false);
                    unset($arrBind);

                    $arrBind = [];
                    $strWhere = "themeCd = ?";
                    $this->db->bind_param_push($arrBind['bind'], 's', $themeData['themeCd']);
                    $strSQL = "SELECT themeCd, displayType, detailSet FROM " . DB_DISPLAY_THEME_CONFIG . " WHERE " . $strWhere;
                    $themeConfData = $this->db->query_fetch($strSQL, $arrBind['bind'], false);
                    unset($arrBind);

                    $tmpThemeGoodsNo = [];
                    $tmpGoodsNo = explode(STR_DIVISION, $themeData['goodsNo']);
                    foreach ($tmpGoodsNo as $goodsNoData) {
                        $goodsNo = explode(INT_DIVISION, $goodsNoData);
                        $tmpThemeGoodsNo = array_merge($tmpThemeGoodsNo, $goodsNo);
                    }
                    $goodsNoArr = array_unique($tmpThemeGoodsNo);

                    // 탭진열형일때
                    if($themeConfData['displayType'] == '07' && ($themeConfData['themeCd'] == $themeData['themeCd'])){
                        if(!in_array($arrData['goodsNo'], $goodsNoArr)) {
                            $chkArrGoodsNo = explode(STR_DIVISION, $themeData['goodsNo']); // 탭구분기호로 나눔
                            $detailSet = stripslashes($themeConfData['detailSet']);  // 슬래시 제거
                            $tabSetCnt = unserialize($detailSet);   // 변환키신 후 탭개수 cnt

                            for ($i = 0; $i < $tabSetCnt[0]; $i++) {
                                $arrVal = $chkArrGoodsNo[$i];
                                $tabThemeGoodsNo = explode(INT_DIVISION, $arrVal);

                                if (!empty($tabThemeGoodsNo[0])) {
                                    $tabGoodsNo = array_unique(array_merge($chkGoodsNo, $tabThemeGoodsNo));
                                } else {
                                    $tabGoodsNo = $chkGoodsNo;
                                }
                                $impTabGoodsNo[] = implode(INT_DIVISION, $tabGoodsNo);
                            }

                            // 탭진열형 상태로 묶은 상품데이터
                            $newTabGoodsNo = implode(STR_DIVISION, $impTabGoodsNo);
                            $arrBind['param'][] = 'goodsNo = ?';
                            $this->db->bind_param_push($arrBind['bind'], 's', $newTabGoodsNo);
                            $this->db->set_update_db(DB_DISPLAY_THEME, $arrBind['param'], 'sno = "' . $val . '"', $arrBind['bind']);
                            unset($impTabGoodsNo);
                            unset($arrBind);
                        }
                    }else{
                        // 자동진열일때
                        if ($themeData['sortAutoFl'] == 'y') {
                            $newExceptGoodsNo = $themeData['exceptGoodsNo'] . INT_DIVISION . $arrData['goodsNo'];
                            $strExceptGoodsNo = explode(INT_DIVISION, $newExceptGoodsNo);
                            $newArrExceptGoodsNo = array_values(array_unique(array_diff($strExceptGoodsNo,$chkGoodsNo)));
                            $newStrExceptGoodsNo = implode(INT_DIVISION, $newArrExceptGoodsNo);
                            $arrBind['param'][] = 'exceptGoodsNo = ?';
                            $this->db->bind_param_push($arrBind['bind'], 's', $newStrExceptGoodsNo);
                            $this->db->set_update_db(DB_DISPLAY_THEME, $arrBind['param'], 'sno = "' . $val . '"', $arrBind['bind']);
                            unset($arrBind);
                            // 수동진열일때
                        } else {
                            if(!empty($themeData['goodsNo'])){
                                if(!in_array($arrData['goodsNo'], $goodsNoArr)) {
                                    $chkStrGoodsNo = implode(INT_DIVISION, $chkGoodsNo);
                                    $goodsNo = $chkStrGoodsNo . INT_DIVISION . $themeData['goodsNo'];
                                    $arrGoodsNo = explode(INT_DIVISION, $goodsNo);
                                    $newArrStrGoodsNo = array_unique($arrGoodsNo);
                                    $newStrGoodsNo = implode(INT_DIVISION, $newArrStrGoodsNo);

                                    $arrBind['param'][] = 'goodsNo = ?';
                                    $this->db->bind_param_push($arrBind['bind'], 's', $newStrGoodsNo);
                                    $this->db->set_update_db(DB_DISPLAY_THEME, $arrBind['param'], 'sno = "' . $val . '"', $arrBind['bind']);
                                    unset($arrBind);
                                }
                            }else {
                                $chkStrGoodsNo = implode(INT_DIVISION, $chkGoodsNo);
                                $arrGoodsNo = explode(INT_DIVISION, $chkStrGoodsNo);
                                $newArrStrGoodsNo = array_values(array_unique($arrGoodsNo));
                                $newStrGoodsNo = implode(INT_DIVISION, $newArrStrGoodsNo);

                                $arrBind['param'][] = 'goodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $newStrGoodsNo);
                                $this->db->set_update_db(DB_DISPLAY_THEME, $arrBind['param'], 'sno = "' . $val . '"', $arrBind['bind']);
                                unset($arrBind);
                            }
                        }
                    }
                } else {
                    $goodsNo = explode(INT_DIVISION, $themeVal['goodsNo']); // 선택되지 않은 메인상품진열의 상품코드값

                    $arrBind = [];
                    $strWhere = "themeCd = ?";
                    $this->db->bind_param_push($arrBind['bind'], 's', $themeVal['themeCd']);
                    $strSQL = "SELECT themeCd, displayType, detailSet FROM ".DB_DISPLAY_THEME_CONFIG." WHERE ".$strWhere;
                    $themeCnfData = $this->db->query_fetch($strSQL, $arrBind['bind'], false);
                    unset($arrBind);

                    // 탭진열형일때
                    if ($themeCnfData['displayType'] == '07' && ($themeCnfData['themeCd'] == $themeVal['themeCd'])) {
                        $nChkArrGoodsNo = explode(STR_DIVISION, $themeVal['goodsNo']); // 탭구분기호로 나눔
                        $detailSet = stripslashes($themeCnfData['detailSet']);  // 슬래시 제거
                        $tabSetCnt = unserialize($detailSet);   // 변환키신 후 탭개수 cnt

                        for ($i = 0; $i < $tabSetCnt[0]; $i++) {
                            $nChkGoodsNo = $nChkArrGoodsNo[$i];
                            $nChkTabThemeGoodsNo = explode(INT_DIVISION, $nChkGoodsNo);
                            $nChkTabArrGoodsNo = '';
                            if (!empty($nChkTabThemeGoodsNo[0])) {
                                $nChkTabArrGoodsNo = array_values(array_unique(array_diff($nChkTabThemeGoodsNo, $chkGoodsNo)));
                            }
                            $nChkTabStrGoodsNo[] = implode(INT_DIVISION, $nChkTabArrGoodsNo);
                        }

                        // 탭진열형 상태로 묶은 상품데이터
                        $nChkNewTabGoodsNo = implode(STR_DIVISION, $nChkTabStrGoodsNo);
                        $arrBind['param'][] = 'goodsNo = ?';
                        $this->db->bind_param_push($arrBind['bind'], 's', $nChkNewTabGoodsNo);
                        $this->db->set_update_db(DB_DISPLAY_THEME, $arrBind['param'], 'sno = "' . $themeVal['sno'] . '"', $arrBind['bind']);
                        unset($arrBind);
                        unset($nChkTabStrGoodsNo);
                    } else {
                        // 자동진열일때
                        if ($themeVal['sortAutoFl'] == 'y') {
                            $resetExceptGoodsNo = implode(INT_DIVISION, $chkGoodsNo);
                            if (!empty($themeVal['exceptGoodsNo'])) {
                                $nChkStrExceptGoodsNo = $themeVal['exceptGoodsNo'] . INT_DIVISION . $resetExceptGoodsNo;
                                $nChkOverlapExceptGoodsNo = explode(INT_DIVISION, $nChkStrExceptGoodsNo);
                                $nChkStrArrGoodsNo = array_values(array_unique($nChkOverlapExceptGoodsNo));
                                $nChkNewStrExceptGoodsNo = implode(INT_DIVISION,$nChkStrArrGoodsNo);
                                $arrBind['param'][] = 'exceptGoodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $nChkNewStrExceptGoodsNo);
                                $this->db->set_update_db(DB_DISPLAY_THEME, $arrBind['param'], 'sno = "' . $themeVal['sno'] . '"', $arrBind['bind']);
                                unset($arrBind);
                            } else {
                                $arrBind['param'][] = 'exceptGoodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $resetExceptGoodsNo);
                                $this->db->set_update_db(DB_DISPLAY_THEME, $arrBind['param'], 'sno = "' . $themeVal['sno'] . '"', $arrBind['bind']);
                                unset($arrBind);
                            }
                            // 수동진열일때
                        } else {
                            $fixGoodsNo = explode(INT_DIVISION, $themeVal['fixGoodsNo']);
                            $goodsNo =  explode(INT_DIVISION, $themeVal['goodsNo']);
                            if (!empty($themeVal['fixGoodsNo'])) {
                                $resetGoodsNo = array_unique(array_diff($goodsNo, $chkGoodsNo));
                                $newStrGoodsNo = trim(implode(INT_DIVISION, $resetGoodsNo));

                                $resetFixGoodsNo = array_unique(array_diff($fixGoodsNo, $chkGoodsNo)); // 고정값
                                $newFixGoodsNo = trim(implode(INT_DIVISION, $resetFixGoodsNo));

                                $arrBind['param'][] = 'goodsNo = ?';
                                $arrBind['param'][] = 'fixGoodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $newStrGoodsNo);
                                $this->db->bind_param_push($arrBind['bind'], 's', $newFixGoodsNo);
                                $this->db->set_update_db(DB_DISPLAY_THEME, $arrBind['param'], 'sno = "' . $themeVal['sno'] . '"', $arrBind['bind']);
                                unset($arrBind);
                            } else {
                                $nChkNewExceptGoodsNo = array_unique(array_diff($goodsNo, $chkGoodsNo));
                                $nChkStrGoodsNo = trim(implode(INT_DIVISION, $nChkNewExceptGoodsNo));
                                $arrBind['param'][] = 'goodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $nChkStrGoodsNo);
                                $this->db->set_update_db(DB_DISPLAY_THEME, $arrBind['param'], 'sno = "' . $themeVal['sno'] . '"', $arrBind['bind']);
                                unset($arrBind);
                            }
                        }
                    }
                }
            }

            $strSQL = "SELECT `sno`, `range`, `goodsNo`, `except_goodsNo` FROM " . DB_POPULATE_THEME;
            $populateThemeData = $this->db->query_fetch($strSQL, null, false);

            if (Validator::required(gd_isset($arrData['goodsNo'])) === false) {
                throw new \Exception(__('상품 정보가 없습니다.'), 500);

            }
            // 인기상품 노출관리 루프
            foreach($populateThemeData as $pthemeKey => $pthemeVal){
                $chkGoodsNo[0] = $arrData['goodsNo'];    // 상품값

                // 인기상품 노출명이 선택되었다면
                if (in_array($pthemeVal['sno'], $arrData['populateListSno'])) {

                    // 선택된 인기상품노출명 루프
                    foreach($arrData['populateListSno'] as $key => $val){
                        $arrBind = [];
                        $strWhere = "sno = ?";
                        $this->db->bind_param_push($arrBind['bind'], 'i', $val);
                        $strSQL = "SELECT `range`,`goodsNo`, `except_goodsNo` FROM " . DB_POPULATE_THEME . " WHERE " . $strWhere;
                        $chkPopulatethemeData = $this->db->query_fetch($strSQL, $arrBind['bind'], false);
                        unset($arrBind);

                        $exceptGoodsNo = explode(INT_DIVISION, $chkPopulatethemeData['except_goodsNo']); // 선택된 인기상품포함상태의 예외상품값

                        // 인기상품포함상태의 수집범위가 전체상품일떄
                        if($chkPopulatethemeData['range'] == 'all'){
                            if(!empty($chkPopulatethemeData['except_goodsNo'])) {
                                $newExceptGoodsNo = $chkPopulatethemeData['except_goodsNo'] . INT_DIVISION . $arrData['goodsNo'];
                                $strExceptGoodsNo = explode(INT_DIVISION, $newExceptGoodsNo);
                                $newArrExceptGoodsNo = array_unique(array_diff($strExceptGoodsNo, $chkGoodsNo));
                                $newStrExceptGoodsNo = implode(INT_DIVISION, $newArrExceptGoodsNo);
                                $arrBind['param'][] = 'except_goodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $newStrExceptGoodsNo);
                                $this->db->set_update_db(DB_POPULATE_THEME, $arrBind['param'], 'sno = "' . $val . '"', $arrBind['bind']);
                                unset($arrBind);
                            } else {
                                $arrBind['param'][] = 'except_goodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $arrData['goodsNo']);
                                $this->db->set_update_db(DB_POPULATE_THEME, $arrBind['param'], 'sno = "' . $val . '"', $arrBind['bind']);
                                unset($arrBind);
                            }
                        } else {
                            $chkNewExceptGoodsNo = $chkPopulatethemeData['except_goodsNo'] . INT_DIVISION . $arrData['goodsNo'];
                            $chkStrExceptGoodsNo = explode(INT_DIVISION, $chkNewExceptGoodsNo);
                            $chkNewArrExceptGoodsNo = array_values(array_unique(array_diff($chkStrExceptGoodsNo, $chkGoodsNo)));
                            $chkNewStrExceptGoodsNo = implode(INT_DIVISION, $chkNewArrExceptGoodsNo);

                            $arrBind['param'][] = 'except_goodsNo = ?';
                            $this->db->bind_param_push($arrBind['bind'], 's', $chkNewStrExceptGoodsNo);
                            $this->db->set_update_db(DB_POPULATE_THEME, $arrBind['param'], 'sno = "' . $val . '"', $arrBind['bind']);
                            unset($arrBind);

                            if(!empty($chkPopulatethemeData['goodsNo'])) {
                                $goodsNo = $arrData['goodsNo'] . INT_DIVISION . $chkPopulatethemeData['goodsNo'];
                                $arrGoodsNo = explode(INT_DIVISION, $goodsNo);
                                $newArrStrGoodsNo = array_values(array_unique($arrGoodsNo));
                                $newStrGoodsNo = implode(INT_DIVISION, $newArrStrGoodsNo);

                                $arrBind['param'][] = 'goodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $newStrGoodsNo);
                                $this->db->set_update_db(DB_POPULATE_THEME, $arrBind['param'], 'sno = "' . $val . '"', $arrBind['bind']);
                                unset($arrBind);
                            } else {
                                $arrBind['param'][] = 'goodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $arrData['goodsNo']);
                                $this->db->set_update_db(DB_POPULATE_THEME, $arrBind['param'], 'sno = "' . $val . '"', $arrBind['bind']);
                                unset($arrBind);
                            }
                        }
                    }
                } else {
                    // 선택되지않은 인기상품노출명의 수집번위가 전체 상품일때
                    if ($pthemeVal['range'] == 'all') {
                        if (!empty($pthemeVal['except_goodsNo'])) {
                            $nChkStrExceptGoodsNo = $pthemeVal['except_goodsNo'] . INT_DIVISION . $arrData['goodsNo'];
                            $nChkOverlapExceptGoodsNo = explode(INT_DIVISION, $nChkStrExceptGoodsNo);
                            $nChkStrArrGoodsNo = array_values(array_unique($nChkOverlapExceptGoodsNo));
                            $nChkNewStrExceptGoodsNo = implode(INT_DIVISION, $nChkStrArrGoodsNo);

                            $arrBind['param'][] = 'except_goodsNo = ?';
                            $this->db->bind_param_push($arrBind['bind'], 's', $nChkNewStrExceptGoodsNo);
                            $this->db->set_update_db(DB_POPULATE_THEME, $arrBind['param'], 'sno = "' . $pthemeVal['sno'] . '"', $arrBind['bind']);
                            unset($arrBind);
                        } else {
                            $arrBind['param'][] = 'except_goodsNo = ?';
                            $this->db->bind_param_push($arrBind['bind'], 's', $arrData['goodsNo']);
                            $this->db->set_update_db(DB_POPULATE_THEME, $arrBind['param'], 'sno = "' . $pthemeVal['sno'] . '"', $arrBind['bind']);
                            unset($arrBind);
                        }
                    } else {
                        $nChkGoodsNo = explode(INT_DIVISION, $pthemeVal['goodsNo']); // 선택되지 않은 인기상품노출명의 상품코드값

                        $newGoodsNo = array_values(array_unique(array_diff($nChkGoodsNo, $chkGoodsNo)));
                        $strGoodsNo = implode(INT_DIVISION, $newGoodsNo);
                        $arrBind['param'][] = 'goodsNo = ?';
                        $this->db->bind_param_push($arrBind['bind'], 's', $strGoodsNo);
                        $this->db->set_update_db(DB_POPULATE_THEME, $arrBind['param'], 'sno = "' . $pthemeVal['sno'] . '"', $arrBind['bind']);
                        unset($arrBind);

                        if($pthemeVal['range'] != 'goods') {
                            if (!empty($pthemeVal['except_goodsNo'])) {
                                $newNchkExceptGoodsNo = $pthemeVal['except_goodsNo'] . INT_DIVISION . $arrData['goodsNo'];
                                $overlapExceptGoodsNo = explode(INT_DIVISION, $newNchkExceptGoodsNo);
                                $strArrGoodsNo = array_values(array_unique($overlapExceptGoodsNo));
                                $newStrExceptGoodsNo = implode(INT_DIVISION, $strArrGoodsNo);

                                $arrBind['param'][] = 'except_goodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $newStrExceptGoodsNo);
                                $this->db->set_update_db(DB_POPULATE_THEME, $arrBind['param'], 'sno = "' . $pthemeVal['sno'] . '"', $arrBind['bind']);
                                unset($arrBind);
                            } else {
                                $arrBind['param'][] = 'except_goodsNo = ?';
                                $this->db->bind_param_push($arrBind['bind'], 's', $arrData['goodsNo']);
                                $this->db->set_update_db(DB_POPULATE_THEME, $arrBind['param'], 'sno = "' . $pthemeVal['sno'] . '"', $arrBind['bind']);
                                unset($arrBind);
                            }
                        }
                    }
                }
            }
        }

        // 이미지 저장 경로 설정
        $this->imagePath = $arrData['imagePath'];
        if (empty($arrData['imagePath']) && ($arrData['mode'] == 'register' || $arrData['applyGoodsCopy'])) {
            $this->imagePath = $arrData['imagePath'] = DIR_GOODS_IMAGE . $arrData['goodsNo'] . '/';
        }

        $getLink = $getBrand = $getAddInfo = $getOption = $getOptionText = $getOptionAddName = $getOptionAddValue = array();
        if ($arrData['mode'] == 'modify') {
            $getLink = $this->getGoodsLinkCategory($arrData['goodsNo']); // 카테고리 정보
            $getBrand = $this->getGoodsLinkBrand($arrData['goodsNo']); // 브랜드 정보
            $getAddInfo = $this->getGoodsAddInfo($arrData['goodsNo']); // 상품 추가 정보
            $getOption = $this->getGoodsOption($arrData['goodsNo'], $arrData); // 옵션/가격 정보
            if ($getOption) {
                foreach ($getOption as $k => $v) {
                    $getOption[$k]['optionPrice'] = gd_money_format($v['optionPrice'], false);
                }
            }

            $getOptionText = $this->getGoodsOptionText($arrData['goodsNo']); // 텍스트 옵션 정보
            if ($getOptionText) {
                foreach ($getOptionText as $k => $v) {
                    $getOption[$k]['addPrice'] = gd_money_format($v['addPrice'], false);
                }
            }

            $getGoods = $this->getGoodsInfo($arrData['goodsNo']); // 상품정보

            unset($getOption['optVal']); // 옵션값은 삭제
        }


        // 브랜드 설정
        if ((empty($arrData['brandCd']) && empty($arrData['brand']) === false) || gd_isset($arrData['brandSelect']) == 'y') {
            $arrData['brandCd'] = ArrayUtils::last($arrData['brand']);
        }
        $arrData['brandLink'] = array();
        if (gd_isset($arrData['brandCd'])) {
            $arrData['brandLink'] = $this->getGoodsBrandCheck($arrData['brandCd'], $getBrand, $arrData['goodsNo']);
        }

        $useCateCd = array_slice($arrData['link']['cateCd'], 0, count($arrData['link']['fixSort']));
        //카테고리 순서 관련
        $strSQL = "SELECT glc.cateCd, IF(MAX(glc.goodsSort) > 0, (MAX(glc.goodsSort) + 1), 1) AS sort,MIN(glc.goodsSort) - 1 as reSort, MAX(glc.fixSort) + 1 as fixSort, glc.cateCd,cg.sortAutoFl,cg.sortType FROM ".DB_GOODS_LINK_CATEGORY." AS glc INNER JOIN ".DB_CATEGORY_GOODS." AS cg ON cg.cateCd = glc.cateCd WHERE glc.cateCd IN  ('" . implode('\',\'', $arrData['link']['cateCd']) . "') GROUP BY glc.cateCd ORDER BY FIELD (glc.cateCd, '" . implode('\',\'', $arrData['link']['cateCd']) . "')";
        $result = $this->db->query($strSQL);
        while ($sortData = $this->db->fetch($result)) {

            // 상단고정
            if ($arrData['goodsSortTop'] == 'y' && in_array($sortData['cateCd'], $useCateCd) === false) {
                $arrData['link']['fixSort'][] = $sortData['fixSort'];
            }
            if ($sortData['sortAutoFl'] == 'y') $arrData['link']['goodsSort'][] = 0;
            else  {
                if ($sortData['sortType'] == 'bottom') $arrData['link']['goodsSort'][] = $sortData['reSort'];
                else $arrData['link']['goodsSort'][] = $sortData['sort'];
            }
        }
        // 카테고리 정보
        $compareLink = $this->db->get_compare_array_data($getLink, $arrData['link'],true,array_keys($arrData['link']));

        // 브랜드 정보
        $compareBrand = $this->db->get_compare_array_data($getBrand, $arrData['brandLink']);

        // 상품 추가 정보
        $compareAddInfo = $this->db->get_compare_array_data($getAddInfo, gd_isset($arrData['addInfo']));

        // 옵션 가격 정보
        $compareOption = $this->db->get_compare_array_data($getOption, $arrData['option'], true, array_keys($arrData['option']), 'tableGoodsOption');

        // 전체 재고량
        if($optionType['use'] == 'y' && $arrData['optionFl'] == 'y' && $arrData['optionReged'] != 'y') {
        }else{
            if (isset($arrData['option']['stockCnt'])) $arrData['totalStock'] = array_sum($arrData['option']['stockCnt']);
            else $arrData['totalStock'] = $arrData['stockCnt'];
        }

        // 텍스트 옵션 정보
        if ($arrData['optionTextFl'] != 'y') {
            unset($arrData['optionText']);
        }
        $compareOptionText = $this->db->get_compare_array_data($getOptionText, gd_isset($arrData['optionText']));

        // 공통 키값
        $arrDataKey = array('goodsNo' => $arrData['goodsNo']);
        $compareData = [];

        // 카테고리 정보 저장
        $cateLog = $this->db->set_compare_process(DB_GOODS_LINK_CATEGORY, $arrData['link'], $arrDataKey, $compareLink);
        if ($cateLog && $arrData['mode'] == 'modify') {
            $updateFl = "y";
            $this->setGoodsLog('category', $arrData['goodsNo'], $getLink, $cateLog);
        }

        // 브랜드 정보 저장
        $this->db->set_compare_process(DB_GOODS_LINK_BRAND, $arrData['brandLink'], $arrDataKey, $compareBrand);

        // 상품 추가정보 저장
        $addInfoLog = $this->db->set_compare_process(DB_GOODS_ADD_INFO, $arrData['addInfo'], $arrDataKey, $compareAddInfo);
        if ($addInfoLog && $arrData['mode'] == 'modify') {
            $updateFl = "y";
            $this->setGoodsLog('addInfo', $arrData['goodsNo'], $getAddInfo, $addInfoLog);
        }

        // 운영자 상품 재고 수정 권한에 따른 처리
        $optionUpdateData = null;
        if ($arrData['mode'] == 'modify' && Session::get('manager.functionAuth.goodsStockModify') != 'y') {
            $goodsOptionField = DBTableField::tableGoodsOption();
            foreach ($goodsOptionField as $oKey => $oVal) {
                if ($oVal['val'] != 'stockCnt') {
                    $optionUpdateData[] = $oVal['val'];
                }
            }
            unset($goodsOptionField);
        }

        if ($optionType['use'] == 'y' && $arrData['optionFl'] == 'y' && $arrData['optionReged'] != 'y') {
        }else{
            // 옵션 가격 정보
            $optionLog = $this->db->set_compare_process(DB_GOODS_OPTION, $arrData['option'], $arrDataKey, $compareOption, $optionUpdateData);
            if ($optionLog && $arrData['mode'] == 'modify') {
                $updateFl = "y";
                $this->setGoodsLog('option', $arrData['goodsNo'], $getOption, $optionLog);
            }
            unset($optionUpdateData);
        }

        // 텍스트 옵션 정보 저장
        $optionTextLog = $this->db->set_compare_process(DB_GOODS_OPTION_TEXT, $arrData['optionText'], $arrDataKey, $compareOptionText);
        if ($optionTextLog && $arrData['mode'] == 'modify') {
            $updateFl = "y";
            $this->setGoodsLog('optionText', $arrData['goodsNo'], $getOptionText, $optionTextLog);
        }

        // 상품배송일정 정보 저장
        $this->saveInfoDeliverySchedule($arrData, $arrData['goodsNo']);

        // SEO 데이터 처리
        $seoTagData = $arrData['seoTag'];
        $seoTag = \App::load('\\Component\\Policy\\SeoTag');
        if (empty($arrData['seoTagFl']) === false) {
            $seoTagData['sno'] = $arrData['seoTagSno'];
            $seoTagData['pageCode'] = $arrData['goodsNo'];
            $arrData['seoTagSno'] = $seoTag->saveSeoTagEach('goods',$seoTagData);
        }


        // 카테고리 삭제 시 카테고리 필드값 null처리
        if(empty($arrData['cateCd'])) $arrData['cateCd'] = '';

        //서로등록 수동 + 선택상품 사용함 이면
        //            if($arrData['relationFl'] == 'm'/* && $arrData['relationSameFl'] != 'n'*/) {
        $strSQL = ' SELECT goodsNo, relationGoodsNo, relationGoodsEach FROM ' . DB_GOODS . ' WHERE relationGoodsNo LIKE concat(\'%\',?,\'%\') AND concat (relationFl, relationSameFl) != \'mn\'';
        $this->db->bind_param_push($arrBind, 's', $arrData['goodsNo']);
        $res = $this->db->query_fetch($strSQL, $arrBind, false);
        if(empty($res[0])){
            $res[0] = $res;
        }
        unset($arrBind);

        foreach ($res as $k => $v) {
            $tmpRelatedGoodsList['original'] = $res[$k]['goodsNo'];
            $tmpRelatedGoodsList['goodsNo'] = array_filter(explode(INT_DIVISION, $res[$k]['relationGoodsNo']));
            if (empty($res['relationGoodsEach']) || count(explode(INT_DIVISION, $res[$k]['relationGoodsEach'])) != count($tmpRelatedGoodsList['goodsNo'])) {
                $res[$k]['relationGoodsEach'] = str_pad('', count($tmpRelatedGoodsList['goodsNo']) * 3, 'y' . STR_DIVISION);
            }
            $tmpRelatedGoodsList['each'] = array_filter(explode(STR_DIVISION, $res[$k]['relationGoodsEach']));

            foreach ($tmpRelatedGoodsList['goodsNo'] as $key => $value) {
                if ($value == $arrData['goodsNo']) {
                    unset($tmpRelatedGoodsList['goodsNo'][$key]);
                    unset($tmpRelatedGoodsList['each'][$key]);
                }
            }

            //업데이트 처리
            $this->db->set_update_db(DB_GOODS, "relationGoodsNo = '" . implode(INT_DIVISION, $tmpRelatedGoodsList['goodsNo']) . "', relationGoodsEach = '" . implode(STR_DIVISION, $tmpRelatedGoodsList['each']) . "'", "goodsNo = '{$tmpRelatedGoodsList['original']}'");
            unset($tmpRelatedGoodsList);
        }
        //            }
        // 관련 상품 설정
        if ($arrData['relationFl'] == 'm') {
            if (isset($arrData['relationGoodsNo'])) {

                $arrData['relationCnt'] = '0';

                foreach ($arrData['relationGoodsNo'] as $k => $v) {

                    if ($v == $arrData['goodsNo']) {
                        unset($arrData['relationGoodsNo'][$k]);
                    } else {
                        if (gd_isset($arrData['relationGoodsNoStartYmd'][$k])) {
                            $relationGoodsDate[$v]['startYmd'] = $arrData['relationGoodsNoStartYmd'][$k];
                        }
                        if (gd_isset($arrData['relationGoodsNoEndYmd'][$k])) {
                            $relationGoodsDate[$v]['endYmd'] = $arrData['relationGoodsNoEndYmd'][$k];
                        }

                        //서로 등록 관련
                        $strSQL = ' SELECT COUNT(*) AS cnt,relationGoodsNo FROM ' . DB_GOODS . ' WHERE relationGoodsNo LIKE concat(\'%\',?,\'%\') AND goodsNo = ?';
                        $this->db->bind_param_push($arrBind, 's', $arrData['goodsNo']);
                        $this->db->bind_param_push($arrBind, 's', $v);
                        $res = $this->db->query_fetch($strSQL, $arrBind, false);
                        unset($arrBind);
                        $tmpCnt = $res['cnt'];
                        $tmpRelationGoodsNo = $res['relationGoodsNo'];


                        //서로 등록인 경우
                        if ($arrData['relationSameFl'] == 'y' && $tmpCnt == 0) {
                            //상품수정일 변경유무 추가
                            if ($arrData['modDtUse'] == 'n' && $arrData['mode'] == 'modify') {
                                $this->db->setModDtUse(false);
                            }
                            $this->db->set_update_db(DB_GOODS, "relationFl = 'm', relationGoodsNo = concat(relationGoodsNo,if( CHAR_LENGTH(relationGoodsNo) = 0, '', '" . INT_DIVISION . "' ) ,'" . $arrData['goodsNo'] . "')", "goodsNo = '{$v}'");
                        }

                        //일부 상품 서로 등록인 경우
                        if ($arrData['relationSameFl'] == 's' || $arrData['relationSameFl'] == 'y') {
                            //$this->db->set_update_db(DB_GOODS, "relationFl = 'm', relationSameFl='s', relationGoodsNo = concat(relationGoodsNo,if( CHAR_LENGTH(relationGoodsNo) = 0, '', '" . INT_DIVISION . "' ) ,'" . $arrData['goodsNo'] . "'), relationGoodsEach = concat(relationGoodsEach,if( CHAR_LENGTH(relationGoodsEach) = 0, '', '" . INT_DIVISION . "' ) ,'" . $arrData['relationEach'][$k] . "')", "goodsNo = '{$v}'");
                            $tmpRelatedGoods['goodsNo'][] = $v;
                            $tmpRelatedGoods['each'][] = empty($arrData['relationEach'][$k]) ? 'y' : $arrData['relationEach'][$k];
                        }

                        //서로 등록이 아닌 경우
                        if ($arrData['relationSameFl'] == 'n' && $tmpCnt > 0) {
                            //$tmpRelationGoodsNo = str_replace(INT_DIVISION, '', str_replace($arrData['goodsNo'], "", $tmpRelationGoodsNo));
                            //$this->db->set_update_db(DB_GOODS, "relationFl = '" . $relationFl . "', relationGoodsNo = replace(relationGoodsNo,'" . $arrData['goodsNo'] . "','')", "goodsNo = '{$v}'");
                            //$this->db->set_update_db(DB_GOODS, "relationGoodsNo = replace(relationGoodsNo,'" . $arrData['goodsNo'] . "','')", "goodsNo = '{$v}'");
                        }
                    }
                }

                //관련상품 목록 처리
                if ($arrData['modDtUse'] == 'n' && $arrData['mode'] == 'modify') { //상품수정일 변경유무 추가
                    $this->db->setModDtUse(false);
                }
                $this->db->set_update_db(DB_GOODS, "relationFl = 'm', relationSameFl = 's', relationGoodsNo = '".implode(INT_DIVISION, $tmpRelatedGoods['goodsNo'])."', relationGoodsEach = '".implode(STR_DIVISION, $tmpRelatedGoods['each'])."'", "goodsNo = '{$arrData['goodsNo']}'");

                foreach($tmpRelatedGoods['goodsNo'] as $k => $v) {
                    $strSQL = ' SELECT relationGoodsNo, relationGoodsEach FROM ' . DB_GOODS . ' WHERE goodsNo = ?';
                    $this->db->bind_param_push($arrBind, 's', $v);
                    $res = $this->db->query_fetch($strSQL, $arrBind, false);
                    unset($arrBind);

                    $tmpRelatedGoodsList['goodsNo'] = array_filter(explode(INT_DIVISION, $res['relationGoodsNo']));
                    if(empty($res['relationGoodsEach']) || count(explode(INT_DIVISION, $res['relationGoodsEach'])) != count($tmpRelatedGoodsList['goodsNo'])){
                        $res['relationGoodsEach'] = str_pad('', count($tmpRelatedGoodsList['goodsNo']) * 3, 'y'.STR_DIVISION);
                    }
                    $tmpRelatedGoodsList['each'] = array_filter(explode(STR_DIVISION, $res['relationGoodsEach']));
                    if(!in_array($arrData['goodsNo'], $tmpRelatedGoodsList['goodsNo']) && $tmpRelatedGoods['each'][$k] == 'y'){
                        //사용함인데 상품이 등록되어 있지 않을 경우
                        $tmpRelatedGoodsList['goodsNo'][] = $arrData['goodsNo'];
                        $tmpRelatedGoodsList['each'][] = 'y';
                    }else if($tmpRelatedGoods['each'][$k] != 'y'){
                        foreach($tmpRelatedGoodsList['goodsNo'] as $key => $value){
                            if($value == $arrData['goodsNo']){
                                //사용안함이면 삭제 처리
                                unset($tmpRelatedGoodsList['goodsNo'][$key]);
                                unset($tmpRelatedGoodsList['each'][$key]);
                            }
                        }
                    }

                    //업데이트 처리
                    if ($arrData['modDtUse'] == 'n' && $arrData['mode'] == 'modify') { //상품수정일 변경유무 추가
                        $this->db->setModDtUse(false);
                    }
                    $this->db->set_update_db(DB_GOODS, "relationFl='m', relationSameFl='s'", "goodsNo = '{$v}' AND (relationFl='n' OR relationSameFl='n')");

                    if ($arrData['modDtUse'] == 'n' && $arrData['mode'] == 'modify') { //상품수정일 변경유무 추가
                        $this->db->setModDtUse(false);
                    }
                    $this->db->set_update_db(DB_GOODS, "relationGoodsNo = '" . implode(INT_DIVISION, $tmpRelatedGoodsList['goodsNo']) . "', relationGoodsEach = '" . implode(STR_DIVISION, $tmpRelatedGoodsList['each']) . "'", "goodsNo = '{$v}' AND relationFl='m'");
                    unset($tmpRelatedGoodsList);
                }

                //서로등록 설정 저장
                $relationEach = implode(STR_DIVISION, $arrData['relationEach']);
                $arrData['relationGoodsEach'] = $relationEach;
                if ($arrData['modDtUse'] == 'n' && $arrData['mode'] == 'modify') { //상품수정일 변경유무 추가
                    $this->db->setModDtUse(false);
                }
                $this->db->set_update_db(DB_GOODS, "relationGoodsEach = '" . $relationEach . "'", "goodsNo = '{$v}'");

                $arrData['relationGoodsDate'] = json_encode($relationGoodsDate);

                $arrData['relationGoodsNo'] = implode(INT_DIVISION, $arrData['relationGoodsNo']);

            } else {
                //$arrData['relationFl'] = 'n';
                $arrData['relationCnt'] = '0';
                $arrData['relationGoodsNo'] = null;
            }
        }
        if ($arrData['relationFl'] == 'a') {
            $strSQL = ' SELECT goodsNo, relationGoodsNo, relationGoodsEach FROM ' . DB_GOODS . ' WHERE relationGoodsNo LIKE concat(\'%\',?,\'%\')';
            $this->db->bind_param_push($arrBind, 's', $arrData['goodsNo']);
            $res = $this->db->query_fetch($strSQL, $arrBind, false);
            unset($arrBind);

            foreach($res as $resKey => $resValue){
                $tmpRelatedGoodsList['goodsNo'] = array_filter(explode(INT_DIVISION, $resValue['relationGoodsNo']));
                $tmpRelatedGoodsList['each'] = array_filter(explode(STR_DIVISION, $resValue['relationGoodsEach']));

                foreach($tmpRelatedGoodsList['goodsNo'] as $key => $value){
                    if($value == $arrData['goodsNo']){
                        unset($tmpRelatedGoodsList['goodsNo'][$key]);
                        unset($tmpRelatedGoodsList['each'][$key]);
                    }
                }
                //업데이트 처리
                if ($arrData['modDtUse'] == 'n' && $arrData['mode'] == 'modify') { //상품수정일 변경유무 추가
                    $this->db->setModDtUse(false);
                }
                $this->db->set_update_db(DB_GOODS, "relationGoodsNo = '" . implode(INT_DIVISION, $tmpRelatedGoodsList['goodsNo']) . "', relationGoodsEach = '" . implode(STR_DIVISION, $tmpRelatedGoodsList['each']) . "'", "goodsNo = '{$resValue['goodsNo']}'");
                unset($tmpRelatedGoodsList);
            }

            $arrData['relationCnt'] = '0';
            $arrData['relationGoodsNo'] = null;
        }
        if ($arrData['relationFl'] == 'n') {
            $arrData['relationCnt'] = '0';
            $arrData['relationGoodsNo'] = null;
        }

        if(isset($arrData['goodsIconCdPeriod']) || isset($arrData['goodsIconCd'])) { // 상품 정보에 기존 아이콘 정보 호출
            $originGoodsIconData = $this->getGoodsDetailIcon($arrData['goodsNo']);
            $originGoodsIconTableData = [];
            foreach($originGoodsIconData as $originIconKey => $originIconValue) {
                $originGoodsIconTableData['goodsIconCd'][] = $originIconValue['goodsIconCd'];
                $originGoodsIconTableData['goodsIconStartYmd'] = $originIconValue['goodsIconStartYmd'];
                $originGoodsIconTableData['goodsIconEndYmd'] = $originIconValue['goodsIconEndYmd'];
            }
        }

        // 아이콘 설정 (기간제한 아이콘)
        if (isset($arrData['goodsIconCdPeriod'])) {

            $this->setGoodsIcon($arrData['goodsIconCdPeriod'], 'pe', $arrData['goodsNo'], $arrData['goodsIconStartYmd'], $arrData['goodsIconEndYmd'], $arrData['benefitSno']);

        } else {
            $arrBind = [];
            $this->db->bind_param_push($arrBind, 's', $arrData['goodsNo']);
            $this->db->bind_param_push($arrBind, 's', 'pe');
            $this->db->set_delete_db(DB_GOODS_ICON, 'goodsNo = ? AND iconKind = ?', $arrBind);
            unset($arrBind);
        }

        // 아이콘 설정 (무제한 아이콘)
        if (isset($arrData['goodsIconCd'])) {
            $this->setGoodsIcon($arrData['goodsIconCd'], 'un', $arrData['goodsNo'], $arrData['goodsIconStartYmd'], $arrData['goodsIconEndYmd'], $arrData['benefitSno']);
        } else {
            $arrBind = [];
            $this->db->bind_param_push($arrBind, 's', $arrData['goodsNo']);
            $this->db->bind_param_push($arrBind, 's', 'un');
            $this->db->set_delete_db(DB_GOODS_ICON, 'goodsNo = ? AND iconKind = ?', $arrBind);
            unset($arrBind);
        }


        /* 아이콘 별도테이블 저장으로 인한 주석
        if (isset($arrData['goodsIconCdPeriod'])) {
            $arrData['goodsIconCdPeriod'] = implode(INT_DIVISION, $arrData['goodsIconCdPeriod']);
        } else {
            $arrData['goodsIconCdPeriod'] = "";
        }
        if (isset($arrData['goodsIconCd'])) {
            $arrData['goodsIconCd'] = implode(INT_DIVISION, $arrData['goodsIconCd']);
        } else {
            $arrData['goodsIconCd'] ="";
        }
        */

        //
        $arrData['mileageGroupMemberInfo'] = str_replace('\'', '', json_encode($arrData['mileageGroupMemberInfo'], JSON_UNESCAPED_UNICODE));
        $arrData['mileageGroupInfo'] = @implode(INT_DIVISION, $arrData['mileageGroupInfo']);
        $arrData['fixedGoodsDiscount'] = @implode(STR_DIVISION, $arrData['fixedGoodsDiscount']);
        $arrData['goodsDiscountGroupMemberInfo'] = str_replace('\'', '', json_encode($arrData['goodsDiscountGroupMemberInfo'], JSON_UNESCAPED_UNICODE));
        $arrData['exceptBenefit'] = @implode(STR_DIVISION, $arrData['exceptBenefit']);
        if (empty($arrData['exceptBenefit']) === true) $arrData['exceptBenefitGroup'] = '';
        if ($arrData['exceptBenefitGroup'] == 'group') {
            $arrData['exceptBenefitGroupInfo'] = @implode(INT_DIVISION, $arrData['exceptBenefitGroupInfo']);
        } else {
            $arrData['exceptBenefitGroupInfo'] = '';
        }

        //상품 혜택 정보
        if(!Session::get('manager.isProvider')) {
            $goodsBenefit = \App::load('\\Component\\Goods\\GoodsBenefit');
            if ($arrData['benefitSno'] > 0 && $arrData['goodsBenefitSetFl'] == 'y') {

                $benefitData = $goodsBenefit->getGoodsBenefit($arrData['benefitSno']);
                //종료가 된 혜택은 개별로 리셋
                if ($arrData['applyNo'] && $benefitData['benefitUseType'] == "periodDiscount" && strtotime($benefitData['periodDiscountEnd']) < strtotime("now")) {
                    $arrData['benefitSno'] = 0;
                    $arrData['goodsBenefitSetFl'] = 'n';
                }

                $exceptKey = array('sno', 'benefitNm', 'goodsIconCd', 'benefitScheduleNextSno', 'goodsDiscountFl', 'benefitScheduleFl', 'modDt', 'regDt');
                foreach (DBTableField::tableGoodsBenefit() as $value) {
                    if (in_array($value['val'], $exceptKey)) {
                        continue;
                    }
                    $arrData[$value['val']] = '';
                }
                $arrData['goodsDiscountFl'] = 'n';
                $goodsBenefit->addGoodsLink($arrData['benefitSno'], $arrData['goodsNo']);
            } else if ($arrData['goodsBenefitSetFl'] == 'n') { //상품 혜택 링크 삭제
                $goodsBenefit->delGoodsLink($arrData['goodsNo']);
            }
        }


        $arrData['hscode'] = array_filter(array_map('trim',$arrData['hscode']));

        if($arrData['hscode']) {
            $hscode = [];
            foreach($arrData['hscodeNation'] as $k => $v) {
                $hscode[$v] = $arrData['hscode'][$k];
            }
            $arrData['hscode'] = json_encode(gd_htmlspecialchars($hscode), JSON_UNESCAPED_UNICODE);
            unset($hscode);
        } else {
            $arrData['hscode'] = "";
        }

        if ($arrData['mode'] == 'modify') {

            DBTableField::setDefaultData('tableGoods', array_keys($arrData));

            $result = [];
            // 'orderGoodsCnt', 'cartCnt', 'wishCnt' 제외 추가
            // 모아컴즈 HD : 20220824 : , 'wishCnt' 제외 안되게 변경 처리
            $expectField = array('modDt', 'regDt', 'applyDt', 'applyFl', 'applyMsg', 'delDt', 'applyType', 'hitCnt', 'orderCnt', 'orderGoodsCnt', 'reviewCnt', 'cartCnt');

            if (Session::get('manager.functionAuth.goodsStockModify') != 'y') {
                $expectField[] = 'totalStock';
            }

            // 기존 정보를 변경
            foreach ($getGoods as $key => $val) {
                if ($val != $arrData[$key] && !in_array($key, $expectField)) {
                    $result[$key] = $arrData[$key];
                }
            }
            if(isset($arrData['goodsIconCdPeriod']) || isset($arrData['goodsIconCd'])) { // 상품 정보에 기존 아이콘 정보 호출
                $getGoods['goodsIconCd'] = $originGoodsIconTableData['goodsIconCd'];
                $getGoods['goodsIconStartYmd'] = $originGoodsIconTableData['goodsIconStartYmd'];
                $getGoods['goodsIconEndYmd'] = $originGoodsIconTableData['goodsIconEndYmd'];
            }

            if ($result) {
                $updateFl = "y";
                $this->setGoodsLog('goods', $arrData['goodsNo'], $getGoods, $result);
            }
        }


        //공급사이면서 자동승인이 아닌경우 상품 승인신청 처리
        if (Session::get('manager.isProvider') && (($arrData['mode'] == 'modify' && Session::get('manager.scmPermissionModify') == 'c') || ($arrData['mode'] == 'register' && Session::get('manager.scmPermissionInsert') == 'c'))) {
            if (($arrData['mode'] == 'modify' && $updateFl == 'y') || $arrData['mode'] == 'register') {
                $arrData['applyFl'] = 'a';
                $arrData['applyDt'] = date('Y-m-d H:i:s');
            }

            $arrData['applyType'] = strtolower(substr($arrData['mode'], 0, 1));

        } else  $arrData['applyFl'] = 'y';

        if(count($arrData['naverNpayAble']) == 2) $arrData['naverNpayAble'] = 'all';
        else if(count($arrData['naverNpayAble']) == 0) $arrData['naverNpayAble'] = 'no';
        else $arrData['naverNpayAble'] = $arrData['naverNpayAble'][0];

        if(count($arrData['naverNpayAcumAble']) == 2) $arrData['naverNpayAcumAble'] = 'all';
        else if(count($arrData['naverNpayAcumAble']) == 0) $arrData['naverNpayAcumAble'] = 'no';
        else $arrData['naverNpayAcumAble'] = $arrData['naverNpayAcumAble'][0];


        //'orderGoodsCnt', 'cartCnt', 'wishCnt' 제외 추가
        $arrExclude[] = 'hitCnt';
        $arrExclude[] = 'orderCnt';
        $arrExclude[] = 'orderGoodsCnt';
        $arrExclude[] = 'reviewCnt';
        $arrExclude[] = 'cartCnt';
        //$arrExclude[] = 'wishCnt';// 모아컴즈 HD : 20220824 : 제외 안되게 처리

        if(Session::get('manager.isProvider')) { // 공급사 일 때 제외 항목(제외하지 않으면 초기화됨)
            $arrExclude[] = 'displayThemeSno';
            $arrExclude[] = 'populateListSno';
            $arrExclude[] = 'payLimitFl';
            $arrExclude[] = 'payLimit';
            $arrExclude[] = 'mileageFl';
            $arrExclude[] = 'mileageGroup';
            $arrExclude[] = 'mileageGoods';
            $arrExclude[] = 'mileageGoodsUnit';
            $arrExclude[] = 'mileageGroupInfo';
            $arrExclude[] = 'mileageGroupMemberInfo';
            $arrExclude[] = 'goodsBenefitSetFl';
            $arrExclude[] = 'goodsDiscountFl';
            $arrExclude[] = 'benefitUseType';
            $arrExclude[] = 'newGoodsRegFl';
            $arrExclude[] = 'newGoodsDate';
            $arrExclude[] = 'newGoodsDateFl';
            $arrExclude[] = 'periodDiscountStart';
            $arrExclude[] = 'periodDiscountEnd';
            $arrExclude[] = 'goodsDiscountFl';
            $arrExclude[] = 'goodsDiscount';
            $arrExclude[] = 'goodsDiscountUnit';
            $arrExclude[] = 'fixedGoodsDiscount';
            $arrExclude[] = 'goodsDiscountGroup';
            $arrExclude[] = 'goodsDiscountGroupMemberInfo';
            $arrExclude[] = 'exceptBenefit';
            $arrExclude[] = 'exceptBenefitGroup';
            $arrExclude[] = 'exceptBenefitGroupInfo';
        }

        // 운영자 기능권한 처리
        if (Session::get('manager.functionAuthState') == 'check' && Session::get('manager.functionAuth.goodsSalesDate') != 'y') {
            $arrExclude[] = 'salesStartYmd';
            $arrExclude[] = 'salesEndYmd';
        }
        // 상품 정보 저장
        if ($arrData['mode'] == 'modify') {
            // 운영자 기능권한 처리
            if (Session::get('manager.functionAuthState') == 'check' && Session::get('manager.functionAuth.goodsCommission') != 'y') {
                $arrExclude[] = 'commission';
            }
            if (Session::get('manager.functionAuthState') == 'check' && Session::get('manager.functionAuth.goodsNm') != 'y') {
                $arrExclude[] = 'goodsNmFl';
                $arrExclude[] = 'goodsNm';
                $arrExclude[] = 'goodsNmMain';
                $arrExclude[] = 'goodsNmList';
                $arrExclude[] = 'goodsNmDetail';
            }
            if (Session::get('manager.functionAuthState') == 'check' && Session::get('manager.functionAuth.goodsPrice') != 'y') {
                $arrExclude[] = 'goodsPrice';
            }
            if (Session::get('manager.functionAuth.goodsStockModify') != 'y') {
                $arrExclude[] = 'totalStock';
            }
            $arrBind = $this->db->get_binding(DBTableField::getBindField('tableGoods', array_keys($arrData)), $arrData, 'update', null, $arrExclude);
        } else {
            // 운영자 기능권한 처리
            if (Session::get('manager.functionAuthState') == 'check' && Session::get('manager.functionAuth.goodsCommission') != 'y') {
                if ($arrData['scmNo'] != DEFAULT_CODE_SCMNO) {
                    $scm = \App::load('\\Component\\Scm\\ScmAdmin');
                    $scmInfo = $scm->getScmInfo($arrData['scmNo'], 'scmCommission');
                    $arrData['commission'] = $scmInfo['scmCommission'];
                }
            }
            $arrBind = $this->db->get_binding(DBTableField::getBindField('tableGoods', array_keys($arrData)), $arrData, 'update', null, $arrExclude);
        }

        if ($arrData['modDtUse'] == 'n' && $arrData['mode'] == 'modify') { //상품수정일 변경유무 추가
            $this->db->setModDtUse(false);
        }
        $this->db->bind_param_push($arrBind['bind'], 'i', $arrData['goodsNo']);
        $this->db->set_update_db(DB_GOODS, $arrBind['param'], 'goodsNo = ?', $arrBind['bind']);
        unset($arrBind);

        if($this->goodsDivisionFl) {
            if ($arrData['modDtUse'] == 'n' && $arrData['mode'] == 'modify') { //상품수정일 변경유무 추가
                $this->db->setModDtUse(false);
            }
            //검색테이블 업데이트
            $arrBind = $this->db->get_binding(DBTableField::getBindField('tableGoodsSearch', array_keys($arrData)), $arrData, 'update', null, $arrExclude);
            $this->db->bind_param_push($arrBind['bind'], 'i', $arrData['goodsNo']);
            $this->db->set_update_db(DB_GOODS_SEARCH, $arrBind['param'], 'goodsNo = ?', $arrBind['bind']);
            unset($arrBind);
        }

        if($this->gGlobal['isUse']) {

            $arrBind = [];
            $this->db->bind_param_push($arrBind, 's', $arrData['goodsNo']);
            $this->db->set_delete_db(DB_GOODS_GLOBAL, 'goodsNo = ?', $arrBind);
            unset($arrBind);

            if($arrData['globalData']) {
                foreach($arrData['globalData'] as $k => $v) {
                    if(array_filter(array_map('trim',$v))) {
                        $globalData = $v;
                        $globalData['mallSno'] = $k;
                        $globalData['goodsNo'] = $arrData['goodsNo'];

                        $arrBind = $this->db->get_binding(DBTableField::tableGoodsGlobal(), $globalData, 'insert');
                        $this->db->set_insert_db(DB_GOODS_GLOBAL, $arrBind['param'], $arrBind['bind'], 'y');
                        unset($arrBind);
                    }
                }
            }
        }
        // --- 상품 이미지 정보 저장
        if ($arrData['imageStorage'] == 'url') {
            $imageMode = $arrData['image'];
        } else {
            $imageMode = Request::files()->toArray()['image'];
        }

        if(GoodsImageHelper::isStorageTypeSupportImageCopy($arrData['imageStorage']) && $arrData['applyGoodsCopy'] && $arrData['applyGoodsimagePath']) {
            $this->db->set_delete_db(DB_GOODS_IMAGE, "goodsNo = '".$arrData['goodsNo']."'");
            Storage::disk(Storage::PATH_CODE_GOODS, $arrData['imageStorage'])->deleteDir($this->imagePath);
            Storage::copy(Storage::PATH_CODE_GOODS, $arrData['applyGoodsimageStorage'], $arrData['applyGoodsimagePath'], $arrData['imageStorage'], $this->imagePath);
        }

        $goodsImageMigrationLog = [
            'image' => [],
            'imageIcon' => [],
        ];

        $extraArrData = array(
            'originalGoodsNo' => $arrData['applyNo']
        );
        $this->imageUploadGoods($imageMode, $arrData['imageStorage'], $arrData['imageSize'], gd_isset($arrData['imageResize']), gd_isset($arrData['imageDB']), $arrData['goodsNo'],$arrData['mode'], $goodsImageMigrationLog, $extraArrData);

        if($arrData['mobileappFl'] === true){
            //모바일앱에서 접근시 상품이미지 처리
            $this->mobileapp_imageUploadGoods($arrData);
            //1시간이 지난 임시 이미지 삭제
            $this->mobileapp_removeTempImage();
        }

        // --- 상품 옵션 추가노출 저장
        if($optionType['use'] == 'y' && $arrData['optionFl'] == 'y' && $arrData['optionReged'] != 'y'){
        }else {
            if ($arrData['optionFl'] == 'y') {
                if ($arrData['option']['optionImageDeleteFl']) {
                    $arrGoodsOptionIconWhere = [];
                    foreach ($arrData['option']['optionImageDeleteFl'][0] as $k => $v) {
                        if ($v == 'y') {
                            $arrBind = [];
                            $this->db->bind_param_push($arrBind, 'i', $arrData['goodsNo']);
                            $this->db->bind_param_push($arrBind, 's', $arrData['option']['optionValue'][0][$k]);
                            $arrGoodsOptionIconWhere[] = $arrData['option']['optionValue'][0][$k];
                            unset($arrData['optionYIcon']['goodsImage'][0][$k]);
                            unset($arrBind);
                        }
                    }

                    // 상품아이콘 > obs 카프카 컨슈머 처리 start
                    // es_goodsOptionIcon 데이터 가져오기
                    if (in_array($arrData['imageStorage'], self::DEFAULT_STORAGE) && !empty($arrGoodsOptionIconWhere)) {
                        $strGoodsOptionIconWhere = implode('","', $arrGoodsOptionIconWhere);

                        $arrBind = [];
                        $strWhere = 'goodsNo = ? AND optionValue IN ("' . $strGoodsOptionIconWhere . '") ';
                        $this->db->bind_param_push($arrBind, 'i', $arrData['goodsNo']);
                        $strSQL = "SELECT sno, goodsNo, goodsImageUrl, goodsThumbImageUrl FROM " . DB_GOODS_OPTION_ICON . " WHERE " . $strWhere;
                        $getData = $this->db->query_fetch($strSQL, $arrBind, true);

                        $goodsIconImageMigrationDeleteLog = [];
                        foreach ($getData as $getDataKey => $getDataValue) {
                            $tmpGetData = [];
                            if (!empty($getDataValue['goodsImageUrl'])) {
                                $tmpGetData['goodsImageUrl'] = $getDataValue['goodsImageUrl'];
                            }
                            if (!empty($getDataValue['goodsThumbImageUrl'])) {
                                $tmpGetData['goodsThumbImageUrl'] = $getDataValue['goodsThumbImageUrl'];
                            }

                            if (!empty($tmpGetData)) {
                                $goodsIconImageMigrationDeleteLog[] = $tmpGetData;
                            }
                        }

                        $goodsImageMigrationLog['imageIcon']['imagePath'] = $this->imagePath;
                        $goodsImageMigrationLog['imageIcon']['prefixGoodsThumbnail'] = PREFIX_GOODS_THUMBNAIL;
                    }
                    // 상품아이콘 > obs 카프카 컨슈머 처리 end

                    if (!empty($arrGoodsOptionIconWhere)) {
                        // TODO 이슈 없을시 주석문 삭제
                        // $this->db->set_delete_db(DB_GOODS_OPTION_ICON, 'goodsNo = ? AND optionValue = ?', $arrBind);
                        $this->db->set_delete_db(DB_GOODS_OPTION_ICON, 'goodsNo = ' . $arrData['goodsNo'] . ' AND optionValue IN ("' . $strGoodsOptionIconWhere . '")');
                    }
                }

                //새창에서 파일을 등록할 경우 임시로 업로드 된 파일 처리
                if($optionType['use'] == 'y'){
                    //임시로 등록된 파일 가져오기
                    $arrBind = [];
                    $strWhere = 'session = ?';
                    $this->db->bind_param_push($arrBind['bind'], 's', $arrData['optionTempSession']);
                    $strSQL = "SELECT * FROM " . DB_GOODS_OPTION_ICON_TEMP . " WHERE " . $strWhere;
                    $getData = $this->db->query_fetch($strSQL, $arrBind['bind'], true);
                    foreach($getData as $key => $value){
                        if ((substr($value['goodsImage'], 0, 4) == 'http' || empty($value['goodsImage'])) && $value['isUpdated'] == 'y') {
                            //옵션 항목 수정
                            $strWhereOption = 'optionValue="'.$value['optionValue'].'" AND goodsNo="'.$arrData['goodsNo'].'"';
                            $strSQL = "SELECT count(*) cnt FROM " . DB_GOODS_OPTION_ICON . " WHERE " . $strWhereOption;
                            $getDataOrder = $this->db->query_fetch($strSQL, null, false);
                            if ($getDataOrder['cnt'] > 0) {
                                $arrBindOption['param'][] = 'goodsImage = ?';
                                $this->db->bind_param_push($arrBindOption['bind'], 's', $value['goodsImage']);
                                $strWhereOption = 'optionValue="'.$value['optionValue'].'" AND goodsNo="'.$arrData['goodsNo'].'"';
                                $this->db->set_update_db(DB_GOODS_OPTION_ICON, $arrBindOption['param'], $strWhereOption, $arrBindOption['bind']);
                            } else {
                                $arrBindOption['param'][] = 'goodsNo';
                                $arrBindOption['param'][] = 'optionValue';
                                $arrBindOption['param'][] = 'goodsImage';

                                $this->db->bind_param_push($arrBindOption['bind'], 's', $arrData['goodsNo']);
                                $this->db->bind_param_push($arrBindOption['bind'], 's', $value['optionValue']);
                                $this->db->bind_param_push($arrBindOption['bind'], 's', $value['goodsImage']);

                                $this->db->set_insert_db(DB_GOODS_OPTION_ICON, $arrBindOption['param'], $arrBindOption['bind'], 'y');
                            }
                            unset($arrBindOption);
                        }
                        $optionImgPath = App::getUserBasePath() . '/data/goods/option_temp';
                        $optionFile['name']['goodsImage'][0][$value['optionNo']]= $value['goodsImage'];
                        $optionFile['tmp_name']['goodsImage'][0][$value['optionNo']]= $optionImgPath.DIRECTORY_SEPARATOR.$value['goodsImage'];
                        $optionFile['type']['goodsImage'][0][$value['optionNo']]= mime_content_type($optionImgPath.DIRECTORY_SEPARATOR.$value['goodsImage']);
                        if(empty($value['goodsImage'])){
                            $iconTmpCode = '4';
                        }else{
                            $iconTmpCode = '0';
                        }
                        $optionFile['error']['goodsImage'][0][$value['optionNo']] = $iconTmpCode;
                        $optionFile['size']['goodsImage'][0][$value['optionNo']] = filesize($optionImgPath.DIRECTORY_SEPARATOR.$value['goodsImage']);
                    }
                } else {
                    $optionFile = Request::files()->get('optionYIcon');
                }
                if(!empty($optionFile)) {
                    $this->imageUploadIcon($optionFile, $arrData['optionYIcon'], $arrData['option']['optionValue'], $arrData['imageStorage'], $goodsImageMigrationLog);
                }
                if($optionType['use'] == 'y'){
                    foreach($getData as $key => $value){
                        @unlink($optionImgPath.DIRECTORY_SEPARATOR.$value['goodsImage']);
                    }
                    $this->db->bind_param_push($arrBind, 's', $arrData['optionTempSession']);
                    $this->db->set_delete_db(DB_GOODS_OPTION_ICON_TEMP, 'session = ?', $arrBind['bind']);
                    $this->db->set_delete_db(DB_GOODS_OPTION_TEMP, 'session = ?', $arrBind['bind']);
                    unset($arrBind);

                    //파일명에 맞춰 옵션명 변경
                    $tempOptionList = array_unique($arrData['option']['optionValue1']);

                    foreach($tempOptionList as $optionTempKey => $optionTempVal){
                        $optionUnique[] = $optionTempVal;
                    }
                    foreach($arrData['optionYIcon']['goodsImage'][0] as $iconKey => $iconVal){
                        $arrBind['param'][] = 'optionValue = ?';
                        $this->db->bind_param_push($arrBind['bind'], 's', $optionUnique[$iconKey]);
                        $strWhere = 'goodsImage="'.$iconVal.'" AND goodsNo="'.$arrData['goodsNo'].'"';
                        $this->db->set_update_db(DB_GOODS_OPTION_ICON, $arrBind['param'], $strWhere, $arrBind['bind']);
                        unset($arrBind);
                    }
                }
            } else {
                // 상품 옵션 아이콘 테이블 지우기
                $this->db->bind_param_push($arrBind, 'i', $arrData['goodsNo']);
                $this->db->set_delete_db(DB_GOODS_OPTION_ICON, 'goodsNo = ?', $arrBind);
                unset($arrBind);
            }
        }

        // 상품아이콘 > obs 카프카 컨슈머 처리 start (상품등록, 수정)
        $goodsObsConvertStatus = \App::load('\\Component\\Goods\\GoodsObsConvertStatus');

        // 상품이미지 > obs 카프카 컨슈머 처리 start (상품복사)
        if($arrData['applyGoodsCopy'] && in_array($arrData['imageStorage'], self::DEFAULT_STORAGE)) {
            $copiedGoodsData = ['goodsNo' => $arrData['applyNo'], 'newGoodsNo' => $arrData['goodsNo'], 'convertedType' => 'copy'];
            $kafka = new ProducerUtils();
            $result = $kafka->send($kafka::TOPIC_CONVERTED_GOODS_IMAGE, $kafka->makeData($copiedGoodsData, 'cgi'), $kafka::MODE_RESULT_CALLLBACK, true);
            \Logger::channel('kafka')->info('process sendMQ - return :', [$result, $copiedGoodsData]);
            if ($result['result'] == 'success') {
                // originGoodsNo, newGoodsNo obsConvertFl = N 업데이트 필요
                $goodsObsConvertStatus->updateObsConvertFl($arrData['applyNo']);
                $goodsObsConvertStatus->updateObsConvertFl($arrData['goodsNo']);
            }
        }
        // 상품이미지 > obs 카프카 컨슈머 처리 end

        if (!empty($goodsImageMigrationLog)) {
            if (count($goodsImageMigrationLog['image']) < 1) {
                unset($goodsImageMigrationLog['image']);
            }

            if (count($goodsImageMigrationLog['imageIcon']) < 1) {
                unset($goodsImageMigrationLog['imageIcon']);
            }

            if (!empty($goodsIconImageMigrationDeleteLog)) {
                $goodsImageMigrationLog['imageIcon']['delete'] = $goodsIconImageMigrationDeleteLog;
            }

            if (!empty($goodsImageMigrationLog)) {
                $goodsImageMigrationLog['convertedType'] = 'manage'; // 상품이미지 등록,수정,삭제

                $kafka = new ProducerUtils();
                $result = $kafka->send($kafka::TOPIC_CONVERTED_GOODS_IMAGE, $kafka->makeData($goodsImageMigrationLog, 'cgi'), $kafka::MODE_RESULT_CALLLBACK, true);
                \Logger::channel('kafka')->info('process sendMQ - return :', [$result, $goodsImageMigrationLog]);
                if ($result['result'] == 'success') {
                    // goodsNo obsConvertFl = N 업데이트 필요
                    $goodsObsConvertStatus->updateObsConvertFl($arrData['goodsNo'], $goodsImageMigrationLog);
                }
            }
        }
        // 상품아이콘 > obs 카프카 컨슈머 처리 end

        if($arrData['soldOutFl'] == 'y') {
            $arrData['applyFl'] = 'n';
        }

        if ($arrData['mode'] == 'register') {
            $this->setGoodsUpdateEp($arrData['applyFl'], $arrData['goodsNo'], true);
        } else {
            $this->setGoodsUpdateEp($arrData['applyFl'], $arrData['goodsNo']);
        }

        // 페이스북 제품 피드 설정 저장
        $fbImageMode = Request::files()->toArray()['imageFb'];
        $facebookAd = \App::load('\\Component\\Marketing\\FacebookAd');
        $fbImageArr = $this->imageUploadFbFeed($fbImageMode, $arrData['imageStorage'], gd_isset($arrData['imageFbDB']), $arrData['goodsNo'], $arrData['mode']); // 페이스북 피드 이미지 값.
        $facebookAd->setFacebookGoodsFeedData($arrData['goodsNo'], $arrData['fbUseFl'], $fbImageArr);

        // 네이버 브랜드 인증상품 여부 설정 저장
        $naverBrandCertification = \App::load('\\Component\\Goods\\NaverBrandCertification');
        $naverBrandCertification->setCertFl($arrData['goodsNo'], $arrData['brandCertFl']);

        // 네이버 도서 설정 저장
        $naverBook = \App::load('\\Component\\Goods\\NaverBook');
        gd_isset($arrData['naverbookFlag'], 'n');
        gd_isset($arrData['naverbookGoodsType'], 'P');
        $naverBook->setNaverBook($arrData['goodsNo'], $arrData['naverbookFlag'], $arrData['naverbookIsbn'], $arrData['naverbookGoodsType']);

        // 네이버 쇼핑 EP 저장
        if ($arrData['naverProductFlag'] == 'r') {
            $goodsNaver = [
                'shoppingPcRentalPay' => $arrData['naverShoppingPcRentalPay'],
                'shoppingMobileRentalPay' => $arrData['naverShoppingMobileRentalPay'],
                'shoppingTotalRentalPay' => $arrData['naverShoppingTotalRentalPay'],
                'naverProductFlagRentalPeriod' => $arrData['naverProductFlagRentalPeriod'],
            ];
        } else {
            $goodsNaver = [
                'shoppingPcRentalPay' => 0,
                'shoppingMobileRentalPay' => 0,
                'shoppingTotalRentalPay' => 0,
                'naverProductFlagRentalPeriod' => 0,
            ];
        }
        $this->setGoodsNaver($arrData['goodsNo'], $goodsNaver);

        // 상품 등록 및 수정에 의한 카테고리 상품 수 카운팅 MQ처리
        if ($arrData['applyFl'] == 'y') {
            $arrCateCd = $this->getCateCdsForKafka([$arrData['goodsNo']]);
            $this->sendKafkaByGoodsNo($arrCateCd);
        }
        return $arrData['applyFl'];
    }

    /**
     * 일괄 추가정보 변경
     * 모아컴즈 HD : 20220623 : 추가정보
     * @param array $arrGoodsNo 일괄 처리할 goodsNo 배열
     * @param array $fieldInfo 일괄 처리할 field 명 (string or array)
     * @param array $valueInfo 일괄 처리할 field 값 (string or array or null)
     */
    public function setBatchAddlong($getData)
    {
        //$arrGoodsNo = $this->setBatchGoodsNo(gd_isset($getData['batchAll']), gd_isset($getData['arrGoodsNo']), gd_isset($getData['queryAll']));

        // 일괄 변경 처리
        if ($getData['batchAll'] == 'y') {
            \Logger::channel('goods')->info(sprintf("검색된 상품 전체 %s 일괄 변경", $getData['type']), [__METHOD__, $getData['totalSearchGoodsNoList']]);
            $arrGoodsNo = explode(',', $getData['totalSearchGoodsNoList']);
        } else {
            \Logger::channel('goods')->info(sprintf("선택한 상품 %s 일괄 변경", $getData['type']), [__METHOD__, $getData['arrGoodsNo']]);
            $arrGoodsNo = $getData['arrGoodsNo'];
        }

        if($getData['add_longdesc'] && $getData['addlongFl'] == "1"){
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'add_longdesc', $getData['add_longdesc'], $getData['modDtUse']);
        }
        if($getData['add2_longdesc'] && $getData['addlongFl'] == "2"){
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'add2_longdesc', $getData['add2_longdesc'], $getData['modDtUse']);
        }
        if($getData['add3_longdesc'] && $getData['addlongFl'] == "3"){
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'add3_longdesc', $getData['add3_longdesc'], $getData['modDtUse']);
        }
        if($getData['add4_longdesc'] && $getData['addlongFl'] == "4"){
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'add4_longdesc', $getData['add4_longdesc'], $getData['modDtUse']);
        }
        if($getData['add5_longdesc'] && $getData['addlongFl'] == "5"){
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'add5_longdesc', $getData['add5_longdesc'], $getData['modDtUse']);
        }
        if($getData['add6_longdesc'] && $getData['addlongFl'] == "6"){
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'add6_longdesc', $getData['add6_longdesc'], $getData['modDtUse']);
        }

        return $applyFl;
    }

    /**
     * 일괄 관부가세 변경
     * 모아컴즈 HD : 20220623 : 관부가세
     * @param array $arrGoodsNo 일괄 처리할 goodsNo 배열
     * @param array $fieldInfo 일괄 처리할 field 명 (string or array)
     * @param array $valueInfo 일괄 처리할 field 값 (string or array or null)
     */
    public function setBatchDuty($getData)
    {
        //$arrGoodsNo = $this->setBatchGoodsNo(gd_isset($getData['batchAll']), gd_isset($getData['arrGoodsNo']), gd_isset($getData['queryAll']));

        // 일괄 변경 처리
        if ($getData['batchAll'] == 'y') {
            \Logger::channel('goods')->info(sprintf("검색된 상품 전체 %s 일괄 변경", $getData['type']), [__METHOD__, $getData['totalSearchGoodsNoList']]);
            $arrGoodsNo = explode(',', $getData['totalSearchGoodsNoList']);
        } else {
            \Logger::channel('goods')->info(sprintf("선택한 상품 %s 일괄 변경", $getData['type']), [__METHOD__, $getData['arrGoodsNo']]);
            $arrGoodsNo = $getData['arrGoodsNo'];
        }


        if(isset($getData['set_duty_open'])){
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'duty_open', $getData['set_duty_open'], $getData['modDtUse']);
        }

        if($getData['set_duty_type'] == "1"){
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'duty', $getData['duty'], $getData['modDtUse']);
        }
        if($getData['set_duty_type'] == "2" && isset($getData['duty_price'])){
            $this->setBatchGoods($arrGoodsNo, 'duty', "0", $getData['modDtUse']);
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'duty_price', $getData['duty_price'], $getData['modDtUse']);
        }

        return $applyFl;
    }

    /**
     * 일괄 B2B 변경
     * 모아컴즈 HD : 20220623 : B2B 정보 변경
     * @param array $arrGoodsNo 일괄 처리할 goodsNo 배열
     * @param array $fieldInfo 일괄 처리할 field 명 (string or array)
     * @param array $valueInfo 일괄 처리할 field 값 (string or array or null)
     */
    public function setBatchB2b($getData)
    {
        //$arrGoodsNo = $this->setBatchGoodsNo(gd_isset($getData['batchAll']), gd_isset($getData['arrGoodsNo']), gd_isset($getData['queryAll']));

        // 일괄 변경 처리
        if ($getData['batchAll'] == 'y') {
            \Logger::channel('goods')->info(sprintf("검색된 상품 전체 %s 일괄 변경", $getData['type']), [__METHOD__, $getData['totalSearchGoodsNoList']]);
            $arrGoodsNo = explode(',', $getData['totalSearchGoodsNoList']);
        } else {
            \Logger::channel('goods')->info(sprintf("선택한 상품 %s 일괄 변경", $getData['type']), [__METHOD__, $getData['arrGoodsNo']]);
            $arrGoodsNo = $getData['arrGoodsNo'];
        }

        if(isset($getData['b2b_type'])){
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'b2b_type', $getData['b2b_type'], $getData['modDtUse']);
        }

        if($getData['b2b_name']){
            $applyFl = $this->setBatchGoods($arrGoodsNo, 'b2b_name', $getData['b2b_name'], $getData['modDtUse']);
        }

        return $applyFl;
    }

    /**
     * 관리자 상품 순서 변경 리스트
     *
     * @param string $cateMode category, brand 구분
     * @param boolean $isPage 페이징 여부
     * @return array 상품 리스트 정보
     */
    public function getAdminListSort($cateMode = 'category', $isPage = true, $linkUse = 'n')
    {
        gd_isset($this->goodsTable,DB_GOODS);

        $getValue = Request::get()->toArray();

        // 카테고리 종류에 따른 설정
        if ($cateMode == 'category') {
            $dbTable = DB_GOODS_LINK_CATEGORY;
        } else {
            $dbTable = DB_GOODS_LINK_BRAND;
        }

        $goodsWhere = "g.delFl = 'n' AND g.applyFl = 'y'";

        // 모아컴즈 HD : 20230525 : 상품 검색 기능 추가
        $this->search['key'] = gd_isset($getValue['key']);
        $this->search['keyword'] = gd_isset(gd_htmlspecialchars_slashes($getValue['keyword'], 'add'));

        $fieldTypeGoods = DBTableField::getFieldTypes('tableGoods');

        // 키워드 검색
        if ($this->search['key'] && $this->search['keyword']) {
            if ($this->search['key'] == 'all') {
                $tmpWhere = array('goodsNm', 'goodsNo', 'goodsCd', 'goodsSearchWord');
                $arrWhereAll = array();
                foreach ($tmpWhere as $keyNm) {
                    $arrWhereAll[] = '(g.' . $keyNm . ' LIKE concat(\'%\',?,\'%\'))';
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$keyNm], $this->search['keyword']);
                }

                $this->arrWhere[] = '(' . implode(' OR ', $arrWhereAll) . ')';
                unset($tmpWhere);
            } else {

                if ($this->search['key'] == 'companyNm') {
                    $this->arrWhere[] = 's.' . $this->search['key'] . ' LIKE concat(\'%\',?,\'%\')';
                    $this->db->bind_param_push($this->arrBind, 's', $this->search['keyword']);
                } else if ($this->search['key'] == 'purchaseNm') {
                    $this->arrWhere[] = 'p.' . $this->search['key'] . ' LIKE concat(\'%\',?,\'%\')';
                    $this->db->bind_param_push($this->arrBind, 's', $this->search['keyword']);
                }
                else if($this->search['key'] == 'hscode'){
                    if($this->search['keyword']){
                        $this->arrWhere[] = " hscode != '' AND json_extract(hscode,'$.*') LIKE concat('%',?,'%')";
                        $this->db->bind_param_push($this->arrBind, 's', $this->search['keyword']);
                    }
                }
                else if($this->search['key'] != 'addInfo'){
                    $this->arrWhere[] = 'g.' . $this->search['key'] . ' LIKE concat(\'%\',?,\'%\')';
                    $this->db->bind_param_push($this->arrBind, $fieldTypeGoods[$this->search['key']], $this->search['keyword']);
                }

            }
            $this->arrWhere[] = "gl.fixSort=0";
        }
        // 모아컴즈 HD : 20230525 : 상품 검색 기능 추가 끝

        // --- 검색 설정
        $this->search['cateGoods'] = ArrayUtils::last(gd_isset($getValue['cateGoods']));

        // 카테고리 검색
        if ($this->search['cateGoods']) {
            $this->arrWhere[] = 'gl.cateCd = ?';
            $this->arrWhere2[] = 'gl.cateCd = ?';
            $this->db->bind_param_push($this->arrBind, 's', $this->search['cateGoods']);
            $this->db->bind_param_push($this->arrBind2, 's', $this->search['cateGoods']);
            if ($linkUse == 'n') {
                $this->arrWhere[] = 'gl.cateLinkFl = ?';
                $this->arrWhere2[] = 'gl.cateLinkFl = ?';
                $this->db->bind_param_push($this->arrBind, 's', 'y');
                $this->db->bind_param_push($this->arrBind2, 's', 'y');
            }

        } else {
            return '';
        }

        if (empty($this->arrBind)) {
            $this->arrBind = null;
        }


        // --- 페이지 기본설정
        gd_isset($getValue['page'], 1);
        gd_isset($getValue['pageNum'], 10);
        gd_isset($getValue['sort'], "goodsNo desc");

        $page = \App::load('\\Component\\Page\\Page', $getValue['page']);
        $page->page['list'] = $getValue['pageNum']; // 페이지당 리스트 수
        $page->setPage();
        $page->setUrl(\Request::getQueryString());

        $sort[] = "gl.fixSort desc , gl.goodsSort desc";
        if ($getValue['sort']) $sort[] = $getValue['sort'];


        // 현 페이지 결과
        $join[] = ' INNER JOIN ' . $this->goodsTable . ' as g ON gl.goodsNo = g.goodsNo AND '.$goodsWhere;

        $this->db->strField = 'gl.goodsSort, gl.fixSort, gl.goodsNo';
        $this->db->strJoin = implode('', $join);
        $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere));
        $this->db->strOrder = implode(',', $sort);
        if ($isPage) $this->db->strLimit = $page->recode['start'] . ',' . $getValue['pageNum'];

        $query = $this->db->query_complete();

        $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . $dbTable . ' gl ' . implode(' ', $query);

        // 빠른 이동/복사/삭제 인 경우 검색이 없으면 리턴
        if (empty($this->arrWhere) === true) {
            $data = null;
        } else {
            $data = $this->db->query_fetch($strSQL, $this->arrBind);

            /* 검색 count 쿼리 */
            $totalCountSQL =  ' SELECT COUNT(gl.goodsNo) AS totalCnt FROM ' . $dbTable . ' as gl '.implode('', $join).'  WHERE '.implode(' AND ', $this->arrWhere);
            $dataCount = $this->db->query_fetch($totalCountSQL, $this->arrBind,false);
            unset($this->arrBind, $this->arrWhere);
            // 모아컴즈 HD : 20230530 : 키워드 검색 없이 총 카테고리 상품 수
            $totalCount2SQL =  ' SELECT COUNT(gl.goodsNo) AS totalCnt FROM ' . $dbTable . ' as gl '.implode('', $join).'  WHERE '.implode(' AND ', $this->arrWhere2);
            $dataCount2 = $this->db->query_fetch($totalCount2SQL, $this->arrBind2,false);

            unset($this->arrBind2, $this->arrWhere2);

            // 검색 레코드 수
            $page->recode['total'] = $dataCount['totalCnt']; //검색 레코드 수
            $page->setPage();
            // 모아컴즈 HD : 20230530 : 키워드 검색 없이 총 카테고리 상품 수
            $getData['totalCount'] = $dataCount2['totalCnt'];
            // 아이콘  설정
            if (empty($data) === false) {
                $this->setAdminListGoods($data,",g.goodsBenefitSetFl");
            }

        }

        $getData['fixCount'] = $this->db->getCount($dbTable, 'goodsNo', 'WHERE fixSort > 0 AND cateLinkFl = "y" AND cateCd=\'' .$this->search['cateGoods'] . '\'');

        // 각 데이터 배열화
        $getData['data'] = gd_htmlspecialchars_stripslashes(gd_isset($data));
        $getData['search'] = gd_htmlspecialchars($this->search);

        return $getData;
    }


    /**
     * 관리자 상품 순서 변경 처리
     *
     * @param string $getData 변경 데이타
     */
    public function setGoodsSortChange($getData)
    {
        $displayConfig = \App::load('\\Component\\Display\\DisplayConfigAdmin');
        $navi = $displayConfig->getDateNaviDisplay();
        $getData['goodsNo'] = array_values($getData['goodsNoData']);

        /*gd_debug($getData['goodsSort']);
        gd_debug($getData['goodsOldSort']);
        gd_debug($getData['keyword']);
        foreach($getData['goodsSort'] as  $k => $v) {
            if($getData['keyword']){
                $getData['startNum'] = $getData['totalGoodsSort'] + 1 - $getData['goodsOldSort'][$k] + $getData['fixCount'];
                gd_debug("startNum:".$getData['startNum']);
            }
            if($getData['itemGoodsNo'][$k] == $getData['goodsNo'][$k] || $getData['keyword'] == "") {

                if ($v < $getData['startNum']) {
                    $prevSort[$v] = $getData['goodsNo'][$k];
                } else if ($v >= $getData['startNum'] + $getData['pagePnum']) {
                    $nextSort[$v] = $getData['goodsNo'][$k];
                }
            }
        }
        gd_debug($prevSort);
        gd_debug($nextSort);
        gd_debug($getData['itemGoodsNo']);
        $totalGoodsSort = $getData['totalGoodsSort']+1;
        ksort($prevSort);
        krsort($nextSort);
        if($prevSort) {
            $sortCnt = 0;
            foreach($prevSort as $k => $v) {
                gd_debug($totalGoodsSort-$k);
                gd_debug($totalGoodsSort-$sortCnt-$getData['pagePnum']);
                $sortCnt++;
            }
        }
        exit;*/
        // 데이타 체크
        if (isset($getData['goodsNo']) === false || isset($getData['cateCd']) === false) {
            throw new \Exception(__('조건에 대해 처리중 오류가 발생했습니다.'), 500);
        }

        // 카테고리 종류에 따른 설정
        if ($getData['cateMode'] == 'category') {
            $dbTable = DB_GOODS_LINK_CATEGORY;
        } else {
            $dbTable = DB_GOODS_LINK_BRAND;
        }

        $addWhere = '';
        if ($getData['cateMode'] == 'category' || ($getData['cateMode'] == 'brand' && $navi['data']['brand']['linkUse'] != 'y')) {
            $addWhere = ' AND cateLinkFl = "y" ';
        }

        //기존 잘못연결된 n 링크 삭제
        /*$strSQL = 'DELETE FROM ' . $dbTable . ' where cateLinkFl = "n" AND cateCd=\'' . $getData['cateCd'] . '\'';
        $this->db->query($strSQL);*/

        if ($getData['sortAutoFl'] == 'y') { //자동 진열인 경우

            if ($getData['pageNow'] > 1) {
                $strSQL = 'UPDATE ' . $dbTable . ' SET goodsSort = 0  where cateCd=\'' . $getData['cateCd'] . '\'';
                $this->db->query($strSQL);
            } else {
                $strSQL = 'UPDATE ' . $dbTable . ' SET goodsSort = 0 ,fixSort = 0  where cateCd=\'' . $getData['cateCd'] . '\'';
                $this->db->query($strSQL);
            }

            if ($getData['sortFix']) {
                foreach ($getData['sortFix'] as $key => $val) {
                    $tmpField[] = 'WHEN \'' . $val . '\' THEN \'' . sprintf('%05s', $key+1) . '\'';
                }

                $strSetSQL = 'SET @newSort := 0;';
                $this->db->query($strSetSQL);

                $sortField = ' CASE goodsNo ' . implode(' ', $tmpField) . ' ELSE \'\' END ';

                $strSQL = 'UPDATE '.$dbTable.' SET fixSort = ( @newSort := @newSort+1 )
                            WHERE  cateCd="'.$getData['cateCd'].'"  AND (goodsNo = \'' . implode('\' OR goodsNo = \'', $getData['sortFix']) . '\') ' . $addWhere . ' ORDER BY (' . $sortField . ') DESC';
                $this->db->query($strSQL);

            }

        } else { //수동정렬인 경우

            //1.해당 카테고리 진열상품 재 정렬
            $strSetSQL = 'SET @newSort := 0;';
            $this->db->query($strSetSQL);

            $strSQL = 'UPDATE '.$dbTable.' SET goodsSort = ( @newSort := @newSort+1 )
                                WHERE goodsNo
                                IN
                                (
                                  SELECT goodsNo
                                  FROM '.$this->goodsTable.'
                                  WHERE delFl = "n" AND applyFl = "y"

                                ) AND cateCd="'.$getData['cateCd'].'" ' . $addWhere . ' ORDER BY goodsSort ASC';

            $this->db->query($strSQL);


            //2.해당 카테고리 미진열 상품 정렬 수정
            $strSQL = "SELECT @newSort";
            $maxGoodsSort = $this->db->query_fetch($strSQL,null,false)['@newSort'];

            $strSetSQL = 'SET @newSort := '.$maxGoodsSort.';';
            $this->db->query($strSetSQL);

            $strSQL = 'UPDATE '.$dbTable.' SET goodsSort = ( @newSort := @newSort+1 )
                                WHERE goodsNo
                                NOT IN
                                (
                                  SELECT goodsNo
                                  FROM '.$this->goodsTable.'
                                  WHERE delFl = "n" AND applyFl = "y"
                                ) AND cateCd="'.$getData['cateCd'].'" ORDER BY goodsSort ASC';

            $this->db->query($strSQL);

            //3.현재 페이지 카테고리 정렬값 변경
            $totalGoodsSort = $getData['totalGoodsSort']+1;

            $nextSort =  $prevSort = [];
            $fixCount = count($getData['sortFix']);
            $keyGoods = false; //
            foreach($getData['goodsSort'] as  $k => $v) {
                if($getData['keyword']){
                    // 모아컴즈 HD : 20230607 : 검색시에는 변경 상품별로 시작 순서를 계산되게 처리
                    $getData['startNum'] = $getData['totalGoodsSort'] + 1 - $getData['goodsOldSort'][$k] + $getData['fixCount'];
                }
                // 모아컴즈 HD : 20230607 : 검색용 선택한 상품과 동일한지 체크
                $keyGoods = false;
                foreach($getData['itemGoodsNo'] as $ki => $vi){
                    if($getData['goodsNo'][$k] == $vi) $keyGoods = true;
                }
                if($keyGoods || $getData['keyword'] == "") { // 모아컴즈 HD : 20230607 : 검색할 경우에는 이동할 상품만 처리
                    $strWhere = "goodsNo = '" . $getData['goodsNo'][$k] . "' AND cateCd='" . $getData['cateCd'] . "'";
                    if (is_array($getData['sortFix']) && in_array($getData['goodsNo'][$k], $getData['sortFix'])) {
                        $fixSort = $fixCount;
                        $fixCount--;
                    } else {
                        $fixSort = "0";
                    }

                    $this->db->set_update_db($dbTable, array("goodsSort = '" . ($totalGoodsSort - $v) . "',fixSort = '" . $fixSort . "'"), $strWhere);

                    if ($v < $getData['startNum']) {
                        $prevSort[$v] = $getData['goodsNo'][$k];
                    } else if ($v >= $getData['startNum'] + $getData['pagePnum']) {
                        $nextSort[$v] = $getData['goodsNo'][$k];
                    }
                }
            }
            ksort($prevSort);
            krsort($nextSort);

            if($prevSort) {
                $sortCnt = 0;
                foreach($prevSort as $k => $v) {
                    $strWhere = "goodsNo NOT IN ('" . implode("','", $prevSort) . "') AND cateCd='".$getData['cateCd']."' AND goodsSort <= ".($totalGoodsSort-$k)." AND goodsSort >= ".($totalGoodsSort-$sortCnt-$getData['pagePnum']);
                    $this->db->set_update_db($dbTable, array("goodsSort = goodsSort-1 "), $strWhere);
                    $sortCnt++;
                }
            }

            if($nextSort) {
                $sortCnt = 0;
                foreach($nextSort as $k => $v) {
                    $strWhere = "goodsNo NOT IN ('" . implode("','", $nextSort) . "') AND cateCd='".$getData['cateCd']."' AND goodsSort < ".($totalGoodsSort-($getData['pagePnum']-$sortCnt))." AND goodsSort >= ".($totalGoodsSort-$k);
                    $this->db->set_update_db($dbTable, array("goodsSort = goodsSort+1 "), $strWhere);
                    $sortCnt++;
                }
            }
        }

        if ($getData['pageNow'] > 1 && $getData['sortFix']) {
            $strSQL = "UPDATE " . $dbTable . " SET fixSort = fixSort+".count($getData['sortFix'])."  where cateCd='" . $getData['cateCd'] . "' AND fixSort > 0 AND goodsNo NOT IN ('" . implode("','", $getData['sortFix']) . "') ";
            $this->db->query($strSQL);
        }
    }
    // 모아컴즈 HD : 20240806 : 없어진 함수 다시 추가 함
    public function setBatchGoodsNo($batchAll = null, $arrGoodsNo = null, $queryAll = null)
    {
        // where 문 설정
        if (gd_isset($batchAll) == 'y') {
            if (!is_array($queryAll)) {
                throw new \Exception(__('조건에 대해 처리중 오류가 발생했습니다.1'), 500);
            }


            foreach ($queryAll as $key => $val) {
                if ($key == 'bind') {
                    $query[$key] = json_decode(Encryptor::decrypt($val));
                } else {
                    $query[$key] = Encryptor::decrypt($val);
                }
            }

            $strSQL = 'SELECT g.goodsNo FROM ' . DB_GOODS . ' g ' . $query['join'] . ' WHERE ' . $query['where'] . ' ORDER BY g.goodsNo ASC';
            $data = $this->db->query_fetch($strSQL, $query['bind']);
            unset($query);

            $arrGoodsNo = array();
            foreach ($data as $key => $val) {
                $arrGoodsNo[] = $val['goodsNo'];
            }
        } else {
            if (!is_array($arrGoodsNo)) {
                throw new \Exception(__('조건에 대해 처리중 오류가 발생했습니다.2'), 500);
            }
        }

        return $arrGoodsNo;
    }
}