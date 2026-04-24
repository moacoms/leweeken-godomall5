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
 * @link      http://www.godo.co.kr
 */
namespace Component\Order;

use App;
use Component\Mail\MailAutoObserver;
use Component\Godo\NaverPayAPI;
use Component\Member\Member;
use Component\Naver\NaverPay;
use Component\Database\DBTableField;
use Component\Delivery\OverseasDelivery;
use Component\Deposit\Deposit;
use Component\ExchangeRate\ExchangeRate;
use Component\Mail\MailMimeAuto;
use Component\Mall\Mall;
use Component\Mall\MallDAO;
use Component\Member\Manager;
use Component\Member\Util\MemberUtil;
use Component\Mileage\Mileage;
use Component\Policy\Policy;
use Component\Sms\Code;
use Component\Sms\SmsAuto;
use Component\Sms\SmsAutoCode;
use Component\Sms\SmsAutoObserver;
use Component\Validator\Validator;
use Component\Goods\SmsStock;
use Component\Goods\KakaoAlimStock;
use Component\Goods\MailStock;
use Encryptor;
use Exception;
use Framework\Application\Bootstrap\Log;
use Framework\Debug\Exception\AlertOnlyException;
use Framework\Debug\Exception\AlertRedirectException;
use Framework\Helper\MallHelper;
use Framework\Utility\ArrayUtils;
use Framework\Utility\ComponentUtils;
use Framework\Utility\NumberUtils;
use Framework\Utility\StringUtils;
use Framework\Utility\UrlUtils;
use Globals;
use Logger;
use LogHandler;
use Request;
use Session;
use Framework\Utility\DateTimeUtils;
use Framework\Utility\KafkaUtils;

/**
 * 주문 class
 * @author Shin Donggyu <artherot@godo.co.kr>
 */
class Order extends \Bundle\Component\Order\Order
{
    /**
     * 해당 주문번호 상품상세내역 출력
     * 추가상품 및 옵션정보등 모든 정보를 배열형태로 담는다.
     * 간단하게 상품정보만 가져와서 사용할 것이라면 self::getOrderGoods() 를 사용하면 된다.
     *
     * @param integer $orderNo       주문 번호
     * @param mixed   $orderGoodsNo  특정 주문상품만 출력
     * @param string  $handleSno     특정 취소코드만 출력
     * @param string  $userHandleSno 특정 반품/교환/환불코드만 출력
     * @param string  $status        상태값 (admin, user, null)
     * @param boolean $scmFl         scm별 출력 여부 (기본 true)
     * @param boolean $stockFl       재고 출력 여부 (기본 false)
     * @param string  $statusMode    반품/교환/환불 상태 모드 값 (r, b, e)
     * @param array   $excludeStatus 제외할 주문상태 값
     * @param boolean $mailFl 메일발송데이터 여부
     * @param boolean $useMultiShippingKey 데이터 배열의 key를 복수배송지의 키 (order info sno)로 사용할 것인지에 대한 flat값
     *
     * @return array 해당 주문 상품 정보
     */
    public function getOrderGoodsData($orderNo, $orderGoodsNo = null, $handleSno = null, $userHandleSno = null, $status = null, $scmFl = true, $stockFl = false, $statusMode = null, $excludeStatus = null, $mailFl = false, $useMultiShippingKey = false)
    {
        $orderData = $this->getOrderData($orderNo);
        $arrExclude = [];
        $arrIncludeOg = [
            'apiOrderGoodsNo',
            'mallSno',
            'orderStatus',
            'invoiceCompanySno',
            'invoiceNo',
            'orderCd',
            'orderGroupCd',
            'userHandleSno',
            'handleSno',
            'orderDeliverySno',
            'goodsType',
            'parentMustFl',
            'parentGoodsNo',
            'goodsNo',
            'goodsCd',
            'goodsNm',
            'goodsNmStandard',
            'goodsCnt',
            'goodsPrice',
            'costPrice',
            'taxSupplyGoodsPrice',
            'taxVatGoodsPrice',
            'taxFreeGoodsPrice',
            'realTaxSupplyGoodsPrice',
            'realTaxVatGoodsPrice',
            'realTaxFreeGoodsPrice',
            'divisionUseDeposit',
            'divisionUseMileage',
            'divisionGoodsDeliveryUseDeposit',
            'divisionGoodsDeliveryUseMileage',
            'divisionCouponOrderDcPrice',
            'divisionCouponOrderMileage',
            'addGoodsPrice',
            'optionPrice',
            'optionCostPrice',
            'optionTextPrice',
            'goodsDcPrice',
            'memberDcPrice',
            'memberOverlapDcPrice',
            'couponGoodsDcPrice',
            'goodsDeliveryCollectPrice',
            'goodsMileage',
            'memberMileage',
            'couponGoodsMileage',
            'goodsDeliveryCollectFl',
            'minusDepositFl',
            'minusRestoreDepositFl',
            'minusMileageFl',
            'minusRestoreMileageFl',
            'plusMileageFl',
            'plusRestoreMileageFl',
            'couponMileageFl',
            'optionSno',
            'optionInfo',
            'optionTextInfo',
            'goodsTaxInfo',
            'checkoutData',
            'timeSaleFl',
            'statisticsOrderFl',
            'statisticsGoodsFl',
            'deliveryMethodFl',
            'deliveryDt',
            'paymentDt',
            'deliveryCompleteDt',
            'finishDt',
            'taxVatGoodsPrice',
            'hscode',
            'brandCd',
            'goodsModelNo',
            'cancelDt',
            'goodsTaxInfo',
            'makerNm',
            'deliveryCompleteDt',
            'commission',
            'enuri',
            'goodsDiscountInfo',
            'goodsMileageAddInfo',
            'visitAddress',
            'goodsDutySum', // 모아컴즈 HD : 20220902 : 상품별 총 관세 금액
            'goodsDuty' // 모아컴즈 HD : 20220902 : 상품별 관세 금액
        ];
        $arrIncludeG = [
            'cateCd',
            'imagePath',
            'imageStorage',
            'stockFl',
            'goodsSellFl',
            'goodsSellMobileFl',
        ];
        $arrIncludeGi = [
            'imageSize',
            'imageName',
            'imageRealSize',
        ];
        $arrIncludeSm = [
            'scmNo',
            'companyNm',
        ];

        $arrIncludeOh = [
            'beforeStatus',
            'handleMode',
            'handleCompleteFl',
            'handleReason',
            'handleDetailReason',
            'handleDetailReasonShowFl',
            'handleDt',
            'refundGroupCd',
            'refundMethod',
            'refundBankName',
            'refundAccountNumber',
            'refundDepositor',
            'refundPrice',
            'refundUseDeposit',
            'refundUseMileage',
            'refundDeliveryUseDeposit',
            'refundDeliveryUseMileage',
            'refundDeliveryCharge',
            'refundGiveMileage',
            'refundCharge',
            'refundUseDepositCommission',
            'refundUseMileageCommission',
            'refundDeliveryInsuranceFee',
            'completeCashPrice',
            'completePgPrice',
            'completeDepositPrice',
            'completeMileagePrice',
            'refundDeliveryCoupon',
            'handleGroupCd',
        ];
        $arrIncludeOuh = [
            'sno',
            'userHandleMode',
            'userHandleFl',
            'userHandleGoodsNo',
            'userHandleGoodsCnt',
            'userRefundMethod',
            'userRefundBankName',
            'userRefundAccountNumber',
            'userRefundDepositor',
            'userHandleReason',
            'userHandleDetailReason',
            'adminHandleReason',
        ];
        $arrIncludeOd = [
            'deliverySno',
            'deliveryCharge',
            'taxSupplyDeliveryCharge',
            'taxVatDeliveryCharge',
            'taxFreeDeliveryCharge',
            'realTaxSupplyDeliveryCharge',
            'realTaxVatDeliveryCharge',
            'realTaxFreeDeliveryCharge',
            'deliveryPolicyCharge',
            'deliveryAreaCharge',
            'divisionDeliveryUseDeposit',
            'divisionDeliveryUseMileage',
            'divisionDeliveryCharge',
            'divisionMemberDeliveryDcPrice',
            'deliveryInsuranceFee',
            'deliveryMethod',
            'deliveryWeightInfo',
            'deliveryTaxInfo',
            'goodsDeliveryFl',
            'orderInfoSno',
            'deliveryPolicy',
        ];
        $arrIncludeM = [
            'managerId',
            'managerNm',
        ];
        $arrIncludeO = [
            'memNo',
            'orderChannelFl',
            'apiOrderNo',
            'mileageGiveExclude',
            'totalMemberDeliveryDcPrice',
            'multiShippingFl',
        ];

        // 마이앱 사용에 따른 분기 처리
        if ($this->useMyapp) {
            array_push($arrIncludeOg, 'myappDcPrice');
        }

        $tmpField[] = DBTableField::setTableField('tableOrderGoods', $arrIncludeOg, $arrExclude, 'og');
        $tmpField[] = DBTableField::setTableField('tableOrderDelivery', $arrIncludeOd, ['scmNo'], 'od');
        $tmpField[] = DBTableField::setTableField('tableOrderHandle', $arrIncludeOh, null, 'oh');
        $tmpField[] = DBTableField::setTableField('tableOrderUserHandle', $arrIncludeOuh, null, 'ouh');
        $tmpField[] = DBTableField::setTableField('tableGoods', $arrIncludeG, null, 'g');
        $tmpField[] = DBTableField::setTableField('tableGoodsImage', $arrIncludeGi, null, 'gi');
        $tmpField[] = DBTableField::setTableField('tableScmManage', $arrIncludeSm, null, 'sm');

        $tmpField[] = DBTableField::setTableField('tableManager', $arrIncludeM, null, 'm');
        $tmpField[] = DBTableField::setTableField('tableOrder', $arrIncludeO, null, 'o');

        if(gd_is_plus_shop(PLUSSHOP_CODE_PURCHASE) === true && gd_is_provider() === false) {
            $arrIncludePu = [
                'purchaseNo',
                'purchaseNm',
            ];
            $tmpField[] = DBTableField::setTableField('tablePurchase', $arrIncludePu, null, 'pu');
        }

        //복수배송지 사용시
        if($useMultiShippingKey === true){
            $arrIncludeOi = [
                'receiverName',
                'receiverZonecode',
                'receiverZipcode',
                'receiverAddress',
                'receiverAddressSub',
                'receiverPhone',
                'receiverCellPhone',
                'orderInfoCd',
            ];
            $tmpField[] = DBTableField::setTableField('tableOrderInfo', $arrIncludeOi, null, 'oi');
            $tmpField[] = ['oi.sno AS orderInfoSno'];
            $this->orderGoodsOrderBy = 'od.orderInfoSno asc, og.regDt desc, og.scmNo asc, og.orderCd asc';
        }

        $tmpKey = array_keys($tmpField);
        $arrField = [];
        foreach ($tmpKey as $key) {
            $arrField = array_merge($arrField, $tmpField[$key]);
        }

        $req = Request::get()->toArray();

        // 모아컴즈 : 20220525 : 브랜드명 출력
        $arrField[] = '(SELECT cateNm FROM es_categoryBrand WHERE cateCd=g.brandCd) brandNm';
        // 모아컴즈 : 20220525 : 작성된 리뷰가 존재하는지 체크
        $arrField[] = '(SELECT count(*) FROM es_bd_goodsreview WHERE orderNo=og.orderNo AND goodsNo=og.goodsNo) as reviewCnt';
        // 모아컴즈 : 20220525 : 리뷰 작성 가능한 주문건만 출력
        if($req['writable'] == 'y') {
            $arrWhere[] = '(og.orderNo, og.goodsNo) NOT IN (SELECT orderNo, goodsNo FROM es_bd_goodsreview WHERE memNo = ?)';
            $this->db->bind_param_push($arrBind, 'i', Session::get('member.memNo'));
        }

        unset($tmpField, $tmpKey);

        // where 절
        $arrWhere[] = 'og.orderNo = ?';
        $this->db->bind_param_push($arrBind, 's', $orderNo);

        if ($statusMode !== null) {
            $arrWhere[] = 'LEFT(og.orderStatus, 1) = ? ';
            $this->db->bind_param_push($arrBind, 's', $statusMode);
        }
        if ($excludeStatus !== null && is_array($excludeStatus)) {
            foreach($excludeStatus as $val){
                $bindQuery[] = '?';
                $this->db->bind_param_push($arrBind, 's', $val);
            }
            $arrWhere[] = 'og.orderStatus NOT IN (' . implode(',', $bindQuery) . ')';
        }
        if ($handleSno !== null) {
            $arrWhere[] = 'og.handleSno = ? ';
            $this->db->bind_param_push($arrBind, 'i', $handleSno);
        }
        if ($userHandleSno !== null) {
            $arrWhere[] = 'ouh.sno = ? ';
            $this->db->bind_param_push($arrBind, 'i', $userHandleSno);
        }
        if ($orderGoodsNo !== null) {
            $arrBindParam = null;
            if (is_array($orderGoodsNo)) {
                foreach ($orderGoodsNo as $sno) {
                    $this->db->bind_param_push($arrBind, 'i', $sno);
                    $arrBindParam[] = '?';
                }
                $arrWhere[] = 'og.sno IN (' . implode(',', $arrBindParam) . ')';
            } else {
                $arrWhere[] = 'og.sno = ? ';
                $this->db->bind_param_push($arrBind, 'i', $orderGoodsNo);
            }
        }

        // join 문
        $join[] = ' LEFT JOIN ' . DB_GOODS . ' g ON og.goodsNo = g.goodsNo ';
        $join[] = ' LEFT JOIN ' . DB_GOODS_IMAGE . ' gi ON og.goodsNo = gi.goodsNo AND gi.imageKind = \'list\' ';
        $join[] = ' LEFT JOIN ' . DB_ADD_GOODS . ' ag ON og.goodsNo = ag.addGoodsNo ';
        $join[] = ' LEFT JOIN ' . DB_ORDER_DELIVERY . ' od ON og.orderDeliverySno = od.sno ';
        $join[] = ' LEFT JOIN ' . DB_ORDER_HANDLE . ' oh ON og.orderNo = oh.orderNo AND og.handleSno = oh.sno ';
        if ($userHandleSno !== null) {
            $join[] = ' LEFT JOIN ' . DB_ORDER_USER_HANDLE . ' ouh ON og.orderNo = ouh.orderNo AND (ouh.sno = og.userHandleSno || ouh.userHandleGoodsNo = og.sno) ';
        } else {
            $join[] = ' LEFT JOIN ' . DB_ORDER_USER_HANDLE . ' ouh ON og.orderNo = ouh.orderNo AND og.userHandleSno = ouh.sno ';
        }
        $join[] = ' LEFT JOIN ' . DB_SCM_MANAGE . ' sm ON og.scmNo = sm.scmNo ';
        if(gd_is_plus_shop(PLUSSHOP_CODE_PURCHASE) === true && gd_is_provider() === false) {
            $join[] = ' LEFT JOIN ' . DB_PURCHASE . ' pu ON og.purchaseNo = pu.purchaseNo ';
        }
        //복수배송지 사용시
        if($useMultiShippingKey === true){
            $join[] = ' LEFT JOIN ' . DB_ORDER_INFO . ' oi ON (og.orderNo = oi.orderNo)  
                        AND (CASE WHEN od.orderInfoSno > 0 THEN od.orderInfoSno = oi.sno ELSE oi.orderInfoCd = 1 END) ';
        }
        else {
            $join[] = ' LEFT JOIN ' . DB_ORDER_INFO . ' oi ON og.orderNo = oi.orderNo AND oi.orderInfoCd = 1 ';
        }
        $join[] = ' LEFT JOIN ' . DB_MANAGER . ' m ON ouh.managerNo = m.sno ';
        $join[] = ' LEFT JOIN ' . DB_ORDER . ' o ON og.orderNo = o.orderNo ';

        $this->db->strJoin = implode('', $join);
        $this->db->strWhere = implode(' AND ', $arrWhere);
        if($useMultiShippingKey === true){
            $this->db->strOrder = $this->orderGoodsMultiShippingOrderBy;
        }
        else {
            $this->db->strOrder = $this->orderGoodsOrderBy;
        }
        $this->db->strField = 'o.regDt, og.sno, oh.regDt AS handleRegDt, ouh.regDt AS userHandleRegDt, og.modDt, ' . implode(', ', $arrField);

        // addGoods 필드 변경 처리 (goods와 동일해서)
        $this->db->strField .= ', ag.imagePath AS addImagePath, ag.imageStorage AS addImageStorage, ag.imageNm AS addImageName, ag.stockUseFl AS addStockFl, ag.stockCnt AS addStockCnt';

        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . DB_ORDER_GOODS . ' og ' . implode(' ', $query);
        $getData = $this->db->query_fetch($strSQL, $arrBind);

        // !중요! 해외상점인 경우 배열을 배송비가 높은 우선 순으로 재정렬 처리 (이로 인해 원하는 정렬로 나오지 않을 수는 있슴)
        // 본 처리를 무시하면 UI에서 배송비가 0원으로 나오는 케이스가 발생할 수 있슴
        if ($getData[0]['mallSno'] > DEFAULT_MALL_NUMBER) {
            $tmpData = [];
            foreach ($getData as $key => $val) {
                if ($val['deliveryCharge'] > 0) {
                    array_unshift($tmpData, $val);
                } else {
                    array_push($tmpData, $val);
                }
            }
            $getData = $tmpData;
            unset($tmpData);
        }

        // 데이타 출력 + 데이타 갱신
        if (count($getData) > 0) {
            // 배송비 중복 계산 방지용 변수 (동일조건을 한번만 더함)
            $orderDeliverySno = 0;
            if ($orderData['orderChannelFl'] == 'naverpay') {
                $naverPay = new NaverPay();
            }

            if(!is_object($delivery)){
                $delivery = \App::load('\\Component\\Delivery\\Delivery');
            }
            $delivery->setDeliveryMethodCompanySno();
            $orderInfoSno = $orderInfoKey = '';
            foreach ($getData as $key => $val) {
                if($useMultiShippingKey === true || $val['multiShippingFl'] == 'y') {
                    if ($val['multiShippingFl'] == 'y') {
                        if (empty($orderInfoSno) === true || $orderInfoSno != $val['orderInfoSno']) {
                            $orderInfoSno = $val['orderInfoSno'];
                            $orderInfoKey = $key;
                            $getData[$orderInfoKey]['orderInfoRow'] = 1;
                        } else {
                            $getData[$orderInfoKey]['orderInfoRow'] += 1;
                        }
                    } else {
                        if ($key == 0) {
                            $getData[0]['orderInfoRow'] = 1;
                        } else {
                            $getData[0]['orderInfoRow'] += 1;
                        }
                    }
                    if ($val['orderInfoCd'] > 1) {
                        $getData[$key]['orderInfoTit'] = '추가배송지' . ($val['orderInfoCd'] - 1);
                    } else {
                        $getData[$key]['orderInfoTit'] = '메인배송지';
                    }
                }
                if (gd_str_length($getData[$key]['refundAccountNumber']) > 50) {
                    $getData[$key]['refundAccountNumber'] = \Encryptor::decrypt($getData[$key]['refundAccountNumber']);
                }
                if (gd_str_length($getData[$key]['userRefundAccountNumber']) > 50) {
                    $getData[$key]['userRefundAccountNumber'] = \Encryptor::decrypt($getData[$key]['userRefundAccountNumber']);
                }

                // 태그제거
                $getData[$key]['goodsNm'] = StringUtils::stripOnlyTags($getData[$key]['goodsNm']);
                // 주문상태 텍스트로 변경
                $getData[$key]['orderStatusStr'] = $this->_getOrderStatus($val['orderStatus'], ($status !== null ? $status : 'user'));

                if ($val['orderChannelFl'] == 'naverpay') {
                    $checkoutData = json_decode($val['checkoutData'], true);
                    $getData[$key]['checkoutData'] = $checkoutData;
                    //TODO:네이버페이상태체크
                    //발송지연
                    $naverpayStatus = $naverPay->getStatus($checkoutData,$val['handleSno']);
                    foreach($checkoutData as $nval){
                        if($nval['RequestChannel']){
                            $naverpayStatus['requestChannel'] = $nval['RequestChannel'];
                            break;
                        }
                    }

                    $getData[$key]['naverpayStatus'] = $naverpayStatus;
                }

                if (isset($getData[$key]['beforeStatus'])) {
                    $getData[$key]['beforeStatusStr'] = $this->getOrderStatusAdmin($getData[$key]['beforeStatus']);
                }

                // 반품/교환/환불신청 상태
                if ($val['userHandleSno']) {
                    $getData[$key]['userHandleFlStr'] = $this->getUserHandleMode($val['userHandleMode'], $val['userHandleFl']);
                }

                // 옵션 처리
                $getData[$key]['optionInfo'] = [];
                if (empty($val['optionInfo']) === false) {
                    $option = json_decode(gd_htmlspecialchars_stripslashes($val['optionInfo']), true);
                    if (empty($option) === false) {
                        foreach ($option as $oKey => $oVal) {
                            $getData[$key]['optionInfo'][$oKey]['optionName'] = $oVal[0];
                            $getData[$key]['optionInfo'][$oKey]['optionValue'] = $oVal[1];
                            $getData[$key]['optionInfo'][$oKey]['optionCode'] = $oVal[2];
                            $getData[$key]['optionInfo'][$oKey]['optionRealPrice'] = $oVal[3];
                            $getData[$key]['optionInfo'][$oKey]['deliveryInfoStr'] = $oVal[4];
                        }
                        unset($option);
                    }
                }

                // 텍스트 옵션 처리
                if (empty($val['optionTextInfo']) === false) {
                    $option = json_decode($val['optionTextInfo'], true);
                    unset($getData[$key]['optionTextInfo']);
                    if (empty($option) === false) {
                        foreach ($option as $oKey => $oVal) {
                            $getData[$key]['optionTextInfo'][$oKey]['optionName'] = gd_htmlspecialchars_stripslashes($oVal[0]);
                            $getData[$key]['optionTextInfo'][$oKey]['optionValue'] = gd_htmlspecialchars_stripslashes($oVal[1]);
                            $getData[$key]['optionTextInfo'][$oKey]['optionTextPrice'] = gd_htmlspecialchars_stripslashes($oVal[2]);
                        }
                    }
                    unset($option);
                }

                // 사은품 처리
                $getData[$key]['gift'] = $this->getOrderGift($orderNo, $oVal['scmNo'], 40);

                // 추가상품 처리
                $getData[$key]['addGoods'] = $this->getOrderAddGoods(
                    $orderNo,
                    $val['orderCd'],
                    [
                        'sno',
                        'addGoodsNo',
                        'goodsNm',
                        'goodsCnt',
                        'goodsPrice',
                        'stockUseFl',
                        'stockCnt',
                        'addMemberDcPrice',
                        'addMemberOverlapDcPrice',
                        'addCouponGoodsDcPrice',
                        'addGoodsMileage',
                        'addMemberMileage',
                        'addCouponGoodsMileage',
                        'taxSupplyAddGoodsPrice',
                        'taxVatAddGoodsPrice',
                        'taxFreeAddGoodsPrice',
                        'realTaxSupplyAddGoodsPrice',
                        'realTaxVatAddGoodsPrice',
                        'realTaxFreeAddGoodsPrice',
                        'goodsTaxInfo',
                        'divisionAddUseDeposit',
                        'divisionAddUseMileage',
                        'divisionAddCouponOrderDcPrice',
                        'divisionAddCouponOrderMileage',
                        'optionNm',
                        'goodsImage',
                    ]
                );

                // 추가상품 수량 (테이블 UI 처리에 필요)
                if (!isset($getData[$key]['addGoodsCnt'])) {
                    $getData[$key]['addGoodsCnt'] = empty($getData[$key]['addGoods']) ? 0 : count($getData[$key]['addGoods']);
                }

                // 상품 이미지 처리
                if ($getData[$key]['goodsType'] === 'addGoods') {
                    $getData[$key]['goodsImage'] = gd_html_add_goods_image($val['goodsNo'], $val['addImageName'], $val['addImagePath'], $val['addImageStorage'], 50, $val['goodsNm'], '_blank');
                } else {
                    $getData[$key]['goodsImage'] = gd_html_preview_image($val['imageName'], $val['imagePath'], $val['imageStorage'], 50, 'goods', $val['goodsNm'], null, false, false);
                }

                // 세금정보 처리
                $getData[$key]['goodsTaxInfo'] = explode(STR_DIVISION, $val['goodsTaxInfo']);

                // 재고 출력
                if ($stockFl === true) {
                    if ($getData[$key]['goodsType'] === 'addGoods') {
                        if ($val['addStockFl'] == 1) {
                            $getData[$key]['stockCnt'] = number_format($val['addStockCnt']);
                        } else {
                            $getData[$key]['stockCnt'] = '∞';
                        }
                    } else {
                        // 유한 재고 인 경우
                        if ($val['stockFl'] == 'y') {
                            $getData[$key]['stockCnt'] = number_format($this->getOrderGoodsStock($val['goodsNo'], $val['optionInfo']));
                            // 무한 재고 인 경우
                        } else {
                            $getData[$key]['stockCnt'] = '∞';
                        }
                    }
                }

                // 주문상품 할인/적립 안분 금액을 포함한 총 금액 (최종 상품별 적립/할인 금액 + 추가상품별 적립/할인 금액)
                $getData[$key]['totalMemberDcPrice'] = $val['memberDcPrice'];
                $getData[$key]['totalMemberOverlapDcPrice'] = $val['memberOverlapDcPrice'];
                $getData[$key]['totalCouponGoodsDcPrice'] = $val['couponGoodsDcPrice'];
                // 마이앱 사용에 따른 분기 처리
                if ($this->useMyapp) {
                    $getData[$key]['totalMyappDcPrice'] = $val['myappDcPrice'];
                }
                $getData[$key]['totalGoodsMileage'] = $val['goodsMileage'];
                $getData[$key]['totalMemberMileage'] = $val['memberMileage'];
                $getData[$key]['totalCouponGoodsMileage'] = $val['couponGoodsMileage'];
                $getData[$key]['totalDivisionCouponOrderDcPrice'] = $val['divisionCouponOrderDcPrice'];
                $getData[$key]['totalDivisionCouponOrderMileage'] = $val['divisionCouponOrderMileage'];
                $getData[$key]['totalDivisionUseDeposit'] = $val['divisionUseDeposit'];
                $getData[$key]['totalDivisionUseMileage'] = $val['divisionUseMileage'];

                // 실제 적립된 마일리지만 산출
                if ($val['plusMileageFl'] == 'y') {
                    $getData[$key]['totalRealGoodsMileage'] = $val['goodsMileage'];
                    $getData[$key]['totalRealMemberMileage'] = $val['memberMileage'];
                    $getData[$key]['totalRealCouponGoodsMileage'] = $val['couponGoodsMileage'];
                    $getData[$key]['totalRealDivisionCouponOrderMileage'] = $val['divisionCouponOrderMileage'];
                }

                if (!empty($getData[$key]['addGoods'])) {
                    foreach ($getData[$key]['addGoods'] as $aVal) {
                        $getData[$key]['totalMemberDcPrice'] += $aVal['addMemberDcPrice'];
                        $getData[$key]['totalMemberOverlapDcPrice'] += $aVal['addMemberOverlapDcPrice'];
                        $getData[$key]['totalCouponGoodsDcPrice'] += $aVal['addCouponGoodsDcPrice'];
                        $getData[$key]['totalGoodsMileage'] += $aVal['addGoodsMileage'];
                        $getData[$key]['totalMemberMileage'] += $aVal['addMemberMileage'];
                        $getData[$key]['totalCouponGoodsMileage'] += $aVal['addCouponGoodsMileage'];
                        $getData[$key]['totalDivisionUseDeposit'] += $aVal['divisionAddUseDeposit'];
                        $getData[$key]['totalDivisionUseMileage'] += $aVal['divisionAddUseMileage'];
                        $getData[$key]['totalDivisionCouponOrderDcPrice'] += $aVal['divisionAddCouponOrderDcPrice'];
                        $getData[$key]['totalDivisionCouponOrderMileage'] += $aVal['divisionAddCouponOrderMileage'];

                        if ($val['plusMileageFl'] == 'y') {
                            $getData[$key]['totalRealGoodsMileage'] += $aVal['addGoodsMileage'];
                            $getData[$key]['totalRealMemberMileage'] += $aVal['addMemberMileage'];
                            $getData[$key]['totalRealCouponGoodsMileage'] += $aVal['addCouponGoodsMileage'];
                            $getData[$key]['totalRealDivisionCouponOrderMileage'] += $aVal['divisionAddCouponOrderMileage'];
                        }
                    }
                }

                // 검색 조건에 따른 실제 총 결제금액 합산 (배송비 안분 예치금/마일리지 제외)
                $discountPrice = $val['goodsDcPrice'] + $getData[$key]['totalMemberDcPrice'] + $getData[$key]['totalMemberOverlapDcPrice'] + $getData[$key]['totalCouponGoodsDcPrice'] + $getData[$key]['totalDivisionUseDeposit'] + $getData[$key]['totalDivisionUseMileage'] + $getData[$key]['totalDivisionCouponOrderDcPrice'] + $getData[$key]['enuri'];

                if ($this->useMyapp) { // 마이앱 사용에 따른 분기 처리
                    $discountPrice += $getData[$key]['totalMyappDcPrice'];
                }

                $getData[$key]['settlePrice'] = (($val['goodsPrice'] + $val['optionPrice'] + $val['optionTextPrice']) * $val['goodsCnt']) + $val['addGoodsPrice'];
                if ($mailFl === false) {
                    $getData[$key]['settlePrice'] -= $discountPrice;
                }

                // 취소가능 상품리스트
                if (in_array(substr($val['orderStatus'], 0, 1), $this->statusClaimCode['c']) === true) {
                    $getData[$key]['canCancel'] = true;
                }
                if ($val['orderChannelFl'] == 'naverpay') {  //네이버페이는 입금대기인경우 취소안됨
                    if (substr($orderData['orderStatus'], 0, 1) == 'd' || substr($orderData['orderStatus'], 0, 1) == 'o') {
                        $getData[$key]['canCancel'] = false;
                    }
                }

                // 환불가능 상품리스트
                if (in_array(substr($val['orderStatus'], 0, 1), $this->statusClaimCode['r']) === true) {
                    $getData[$key]['canRefund'] = true;
                }
                if ($val['orderChannelFl'] == 'naverpay') {  //네이버페이는 배송중,배송완료일 경우 환불안됨
                    if (substr($orderData['orderStatus'], 0, 1) == 'd') {
                        $getData[$key]['canRefund'] = false;
                    }
                }

                // 반품가능 상품리스트
                if (in_array(substr($val['orderStatus'], 0, 1), $this->statusClaimCode['b']) === true) {
                    $getData[$key]['canBack'] = true;
                }

                // 교환가능 상품리스트
                if (in_array(substr($val['orderStatus'], 0, 1), ['o', 'p', 's', 'g', 'd']) === true) {
                    $getData[$key]['canExchange'] = true;
                }
                if ($val['orderChannelFl'] == 'naverpay') {  //네이버페이는 배송중,배송완료일 경우 환불안됨
                    if (in_array(substr($orderData['orderStatus'], 0, 1), ['d'])) {
                        $getData[$key]['canExchange'] = false;
                    }
                }

                //네이버페이는 배송중,배송완료일 경우 환불안됨
                if ($val['orderChannelFl'] == 'naverpay') {
                    if (in_array(substr($orderData['orderStatus'], 0, 1), ['s'])) {
                        $getData[$key]['canExchange'] = false;
                        $getData[$key]['canBack'] = false;
                    }
                }

                // 주문상품까지의 예치금/마일리지 총 합 처리
                $getData[$key]['totalGoodsDivisionUseDeposit'] += $getData[$key]['totalDivisionUseDeposit'];
                $getData[$key]['totalGoodsDivisionUseMileage'] += $getData[$key]['totalDivisionUseMileage'];

                // 배송비에 안분된 예치금/마일리지를 상품별로 재 안분된 금액으로 추가 시켜 전체 할인된 예치금/마일리지 금액을 산출
                $getData[$key]['totalDivisionUseDeposit'] += $val['divisionGoodsDeliveryUseDeposit'];
                $getData[$key]['totalDivisionUseMileage'] += $val['divisionGoodsDeliveryUseMileage'];

                if($val['deliveryMethodFl']){
                    $getData[$key]['deliveryMethodFlText'] = gd_get_delivery_method_display($val['deliveryMethodFl']);
                    $getData[$key]['deliveryMethodFlSno'] = $delivery->deliveryMethodList['sno'][$val['deliveryMethodFl']];
                }

                // 관리자-주문 상세 - 쿠폰/할인/혜택 - 주문 상품 할인 데이터
                if(empty($val['goodsDiscountInfo']) === false && $val['goodsDiscountInfo'] != null) {
                    $getData[$key]['goodsDiscountInfo'] = json_decode($val['goodsDiscountInfo'], true);
                }
                // 관리자-주문 상세 - 쿠폰/할인/혜택 - 주문 상품 적립 데이터
                if(empty($val['goodsMileageAddInfo']) === false && $val['goodsMileageAddInfo'] != null) {
                    $getData[$key]['goodsMileageAddInfo'] = json_decode($val['goodsMileageAddInfo'], true);
                }
            }

            // 전체주문의 배송비 조건별 남아있는 금액 산출
            $realDeliveryCharge = $this->getRealDeliveryCharge($orderNo);

            // 실제 남은 배송비 계산 및 scm 별 데이터 저장
            foreach ($getData as $key => $val) {
                // 실제 남은 배송비 설정
                $getData[$key]['realDeliveryCharge'] = $realDeliveryCharge[$val['orderDeliverySno']];

                // settle에 배송비 안분된 마일리지/예치금을 빼줘 최종 settle을 만듬
                if ($mailFl === false) {
                    $getData[$key]['settlePrice'] -= ($val['divisionGoodsDeliveryUseDeposit'] + $val['divisionGoodsDeliveryUseMileage']);
                }

                // SCM 별로 데이터 설정
                if ($scmFl === true) {
                    //복수배송지 사용시 scm no 를 order info sno 로 대체한다.
                    if($useMultiShippingKey === true){
                        $setData[$val['orderInfoSno']][] = $getData[$key];
                    }
                    else {
                        $setData[$val['scmNo']][] = $getData[$key];
                    }
                } else {
                    $setData[$key] = $getData[$key];
                }
            }

            $setData = gd_htmlspecialchars_stripslashes($setData);

            if (($handleSno !== null || $orderGoodsNo !== null || $userHandleSno !== null) && ($scmFl !== true && is_array($orderGoodsNo) === false)) {
                return $setData[0];
            } else {
                return $setData;
            }
        } else {
            return false;
        }
    }

    /**
     * 마이페이지 > 주문리스트에서 사용하며, 회원/비회원 데이터를 모두 출력해준다.
     * @todo 쿼리 리팩 필요 (현재 ORDER리스트를 가져온 후 별도로 ORDER_GOODS를 바인딩 처리)
     *
     * @param int     $pageNum    페이지당 출력할 갯수
     * @param null    $dates      시작날짜와 끝날짜의 배열
     * @param boolean $statusMode 취소상태 표기 여부
     *
     * @return string
     * @throws AlertRedirectException
     */
    public function getOrderList($pageNum = 10, $dates = null, $statusMode = null, $reviewWritable = null)
    {
        // 배열 선언
        $arrBind = $arrWhere = [];

        // 모아컴즈 : 20220525 : 작성 가능한 리뷰만 조회
        if($reviewWritable) {
            $arrWhere[] = '(og.orderNo, og.goodsNo) NOT IN (SELECT orderNo, goodsNo FROM es_bd_goodsreview WHERE memNo = ?)';
            $this->db->bind_param_push($arrBind, 'i', Session::get('member.memNo'));
            $arrWhere[] = 'og.goodsType="goods"';
            $arrWhere[] = 'LEFT(og.orderStatus, 1) IN ("s")';
        }

        // 상품혜택관리 치환코드 생성
        if(!is_object($goodsBenefit)){
            $goodsBenefit = \App::load('\\Component\\Goods\\GoodsBenefit');
        }

        // 회원 or 비회원 패스워드 체크
        if (MemberUtil::checkLogin() == 'member') {
            $arrWhere[] = 'o.memNo = ?';
            $this->db->bind_param_push($arrBind, 'i', Session::get('member.memNo'));
        } else {
            throw new AlertRedirectException(__('로그인 정보가 존재하지 않습니다.'), null, null, '../member/login.php');
        }

        // 기간 설정
        if (null !== $dates && is_array($dates) && $dates[0] != '' && $dates[1] != '') {
            $arrWhere[] = 'o.regDt BETWEEN ? AND ?'; // 한달 이내쿼리로 조작';
            $this->db->bind_param_push($arrBind, 's', $dates[0] . ' 00:00:00');
            $this->db->bind_param_push($arrBind, 's', $dates[1] . ' 23:59:59');
        }
        else {  //빈값으로 넘어오면 1년범위 검색
            $dates[0] = date('Y-m-d', strtotime('-365 days'));
            $dates[1] = date('Y-m-d');
            $arrWhere[] = 'o.regDt BETWEEN ? AND ?'; // 한달 이내쿼리로 조작';
            $this->db->bind_param_push($arrBind, 's', $dates[0] . ' 00:00:00');
            $this->db->bind_param_push($arrBind, 's', $dates[1] . ' 23:59:59');
        }

        // 주문 테이블 필드
        $arrInclude = [
            'orderNo',
            'orderChannelFl',
            'settlePrice',
            'settleKind',
            'orderGoodsCnt',
            'orderTypeFl',
            'orderGoodsCnt',
            'multiShippingFl'
        ];
        if (Globals::get('gGlobal.isFront')) {
            array_push($arrInclude,'currencyPolicy','exchangeRatePolicy');
        }

        $tmpField[] = DBTableField::setTableField('tableOrder', $arrInclude, null, 'o');

        // 조인
        $arrJoin[] = ' LEFT JOIN ' . DB_ORDER_GOODS . ' og ON o.orderNo = og.orderNo ';

        // 결제실패를 제외하고 전부 출력
        $arrWhere[] = 'og.orderStatus != ?';
        $this->db->bind_param_push($arrBind, 's', 'f1');

        // 주문 or 취소 리스트 조건
        switch ($statusMode) {
            // 주문관련 리스트만
            case 'order':
                $tmpField[] = DBTableField::setTableField('tableOrderUserHandle', ['userHandleFl'], null, 'ouh');
                $arrJoin[] = ' LEFT JOIN ' . DB_ORDER_USER_HANDLE . ' ouh ON og.userHandleSno = ouh.sno AND og.orderNo = ouh.orderNo ';
                $arrWhere[] = 'og.handleSno<=0 AND LEFT(og.orderStatus, 1) NOT IN (\'' . implode('\',\'', $this->statusExcludeCd) . '\')';
                break;

            // 기본 프로퍼티에서 반품(r) 제거
            case 'cancel':
                $statusExcludeCd = [];
                foreach ($this->statusExcludeCd as $key => $val) {
                    if ($val != 'r') {
                        $statusExcludeCd[$key] = $val;
                    }
                }
                $tmpField[] = DBTableField::setTableField('tableOrderGoods', ['handleSno'], null, 'og');
                $arrWhere[] = '((og.handleSno > 0) OR (LEFT(og.orderStatus, 1) IN (\'' . implode('\',\'', $statusExcludeCd) . '\')))';
                break;

            // 교환, 반품 신청 및 거절 상태
            case 'cancelRequest':
                // 사용자 클레임 승인 코드에서 승인(y) 제거
                $statusClaimHandleCode = [];
                foreach ($this->statusClaimHandleCode as $key => $val) {
                    if ($val != 'y') {
                        $statusClaimHandleCode[$key] = $val;
                    }
                }

                // 사용자 클레임 신청 코드에서 환불(r) 제거
                $statusUserClaimRequestCode = [];
                foreach ($this->statusUserClaimRequestCode as $key => $val) {
                    if ($val != 'r') {
                        $statusUserClaimRequestCode[$key] = $val;
                    }
                }

                $tmpField[] = DBTableField::setTableField('tableOrderUserHandle', ['userHandleFl'], null, 'ouh');
                $arrJoin[] = ' LEFT JOIN ' . DB_ORDER_USER_HANDLE . ' ouh ON og.orderNo = ouh.orderNo AND (og.userHandleSno = ouh.sno || (og.sno = ouh.userHandleGoodsNo && left(og.orderStatus, 1) NOT IN (\'' . implode('\',\'', $statusUserClaimRequestCode) . '\')))';
                $arrWhere[] = 'ouh.userHandleFl IN (\'' . implode('\',\'', $statusClaimHandleCode) . '\') AND ouh.userHandleMode IN (\'' . implode('\',\'', $statusUserClaimRequestCode) . '\') AND LEFT(og.orderStatus, 1) IN (\'' . implode('\',\'', $this->statusClaimCode['b']) . '\')';
                break;

            // 반품만
            case 'refund':
                $arrJoin[] = ' LEFT JOIN ' . DB_ORDER_USER_HANDLE . ' ouh ON og.userHandleSno = ouh.sno AND og.orderNo = ouh.orderNo AND ouh.userHandleFl = \'y\'';
                $arrWhere[] = 'LEFT(og.orderStatus, 1) IN (\'r\')';
                break;

            // 환불 신청 및 거절 상태
            case 'refundRequest':
                // 사용자 클레임 승인 코드에서 승인(y) 제거
                $statusClaimHandleCode = [];
                foreach ($this->statusClaimHandleCode as $key => $val) {
                    if ($val != 'y') {
                        $statusClaimHandleCode[$key] = $val;
                    }
                }

                // 사용자 클레임 신청 코드에서 반품, 교환(b, e) 제거
                $statusUserClaimRequestCode = [];
                foreach ($this->statusUserClaimRequestCode as $key => $val) {
                    if ($val != 'b' && $val != 'e') {
                        $statusUserClaimRequestCode[$key] = $val;
                    }
                }

                $tmpField[] = DBTableField::setTableField('tableOrderUserHandle', ['userHandleFl'], null, 'ouh');
                $arrJoin[] = ' LEFT JOIN ' . DB_ORDER_USER_HANDLE . ' ouh ON og.orderNo = ouh.orderNo AND (og.userHandleSno = ouh.sno || (og.sno = ouh.userHandleGoodsNo && left(og.orderStatus, 1) NOT IN (\'' . implode('\',\'', $statusUserClaimRequestCode) . '\')))';
                $arrWhere[] = 'ouh.userHandleFl IN (\'' . implode('\',\'', $statusClaimHandleCode) . '\') AND ouh.userHandleMode IN (\'' . implode('\',\'', $statusUserClaimRequestCode) . '\') AND LEFT(og.orderStatus, 1) IN (\'' . implode('\',\'', $this->statusReceiptApprovalPossible) . '\')';
                break;

            // 모바일 프론트에서 사용
            case 'mobile':
                break;
        }

        // 필드 정리
        $tmpKey = array_keys($tmpField);
        $arrField = [];
        foreach ($tmpKey as $key) {
            $arrField = array_merge($arrField, $tmpField[$key]);
        }
        unset($tmpField, $tmpKey);

        // 페이지 기본설정
        $pageNo = Request::get()->get('page', 1);
        $page = \App::load('\\Component\\Page\\Page', $pageNo);
        $page->page['list'] = $pageNum; // 페이지당 리스트 수
        $page->block['cnt'] = 5;
        $page->setPage();
        $page->setUrl(Request::getQueryString());

        // 현 페이지 결과
        $this->db->strJoin = implode('', $arrJoin);
        $this->db->strField = implode(', ', $arrField) . ', o.regDt';
        $this->db->strWhere = implode(' AND ', gd_isset($arrWhere));
        $this->db->strOrder = 'og.orderNo desc';
        $this->db->strLimit = $page->recode['start'] . ',' . $pageNum;
        $this->db->strGroup = 'og.orderNo';

        if (empty($arrBind)) {
            $arrBind = null;
        }
        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . DB_ORDER . ' o ' . implode(' ', $query);
        $data = $this->db->query_fetch($strSQL, $arrBind);

        // 현 페이지 검색 결과
        unset($query['group'], $query['order'], $query['limit']);
        $strCntSQL = 'SELECT COUNT(DISTINCT og.orderNo) AS cnt FROM ' . DB_ORDER . ' AS o ' . implode(' ', $query);
        $total = $this->db->query_fetch($strCntSQL, $arrBind, false)['cnt'];

        // 검색 레코드 수
        $page->recode['total'] = $total;
        $page->setPage();

        // 결제방법 과 처리 상태 설정
        if (gd_isset($data)) {
            foreach ($data as $key => $val) {
                $useMultiShippingKey = false;
                if (\Component\Order\OrderMultiShipping::isUseMultiShipping() == true) {
                    $useMultiShippingKey = true;
                }

                $val['goods'] = $this->getOrderGoodsData($val['orderNo'], null, null, null, null, false, false, null, null, false, $useMultiShippingKey);
                $val['orderInfo'] = $this->getOrderInfo($val['orderNo'], false);
                $val['orderGoodsCnt'] = gd_isset(count($val['goods']), 0);
                $val['settleName'] = $this->getSettleKind($val['settleKind']);

                // 멀티상점 환율 기본 정보
                if (Globals::get('gGlobal.isFront')) {
                    $val['currencyPolicy'] = json_decode($val['currencyPolicy'], true);
                    $val['exchangeRatePolicy'] = json_decode($val['exchangeRatePolicy'], true);
                    $val['currencyIsoCode'] = $val['currencyPolicy']['isoCode'];
                    $val['exchangeRate'] = $val['exchangeRatePolicy']['exchangeRate' . $val['currencyPolicy']['isoCode']];
                }

                // 주문상품 loop
                if (isset($val['goods']) && empty($val['goods']) === false) {
                    foreach ($val['goods'] as $aKey => $aVal) {
                        $addGoodsCnt = gd_isset($aVal['addGoodsCnt'], 0);
                        //상품혜택 사용시 해당 변수 재설정
                        $val['goods'][$aKey] = $goodsBenefit->goodsDataFrontReplaceCode($aVal, 'mypage');
                        // 리스트에서 각 모드별로 불필요한 row를 제거
                        switch ($statusMode) {
                            case 'order':
                                if (in_array(substr($aVal['orderStatus'], 0, 1), $this->statusExcludeCd)) {
                                    $val['orderGoodsCnt'] -= 1;
                                    unset($val['goods'][$aKey]);
                                } else {
                                    $val['orderAddGoodsCnt'] += $addGoodsCnt;
                                }
                                break;

                            case 'cancel':
                                $includeOrderGoods = false;
                                if (in_array(substr($aVal['orderStatus'], 0, 1), $statusExcludeCd)) {
                                    $includeOrderGoods = true;
                                }
                                if ((int)$aVal['handleSno'] > 0) {
                                    $includeOrderGoods = true;
                                }

                                if($includeOrderGoods === true){
                                    $val['orderAddGoodsCnt'] += $addGoodsCnt;
                                    $val['goods'][$aKey]['orderInfoRow'] = 1;
                                }
                                else {
                                    $val['orderGoodsCnt'] -= 1;
                                    unset($val['goods'][$aKey]);
                                }
                                break;

                            case 'cancelRequest':
                                if ($aVal['userHandleSno'] <= 0 || in_array(substr($aVal['orderStatus'], 0, 1), $this->statusClaimCode['r']) || in_array(substr($aVal['orderStatus'], 0 , 1), $statusUserClaimRequestCode)) {
                                    $val['orderGoodsCnt'] -= 1;
                                    unset($val['goods'][$aKey]);
                                } else {
                                    $val['orderAddGoodsCnt'] += $addGoodsCnt;
                                    $val['goods'][$aKey]['orderInfoRow'] = 1;
                                }
                                break;

                            case 'refund':
                                if (!in_array(substr($aVal['orderStatus'], 0, 1), ['r'])) {
                                    $val['orderGoodsCnt'] -= 1;
                                    unset($val['goods'][$aKey]);
                                } else {
                                    $val['orderAddGoodsCnt'] += $addGoodsCnt;
                                    $val['goods'][$aKey]['orderInfoRow'] = 1;
                                }
                                break;

                            case 'refundRequest':
                                if ($aVal['userHandleSno'] <= 0 || in_array(substr($aVal['orderStatus'], 0, 1), ['r'])) {
                                    $val['orderGoodsCnt'] -= 1;
                                    unset($val['goods'][$aKey]);
                                } else {
                                    $val['orderAddGoodsCnt'] += $addGoodsCnt;
                                    $val['goods'][$aKey]['orderInfoRow'] = 1;
                                }
                                break;
                        }
                    }
                }

                // 데이터 재가공
                $data[$key] = $val;
            }
        }
        // 배열 인덱스 정리
        foreach ($data as $key => $val) {
            $data[$key]['goods'] = array_values($data[$key]['goods']);
        }

        return gd_htmlspecialchars_stripslashes($data);
    }
}