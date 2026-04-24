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
use Framework\SimpleCache\SimpleCache;
use Framework\SimpleCache\SimpleCacheException;
use Framework\Utility\ArrayUtils;
use Framework\Utility\ComponentUtils;
use Framework\Utility\KafkaUtils;
use Framework\Utility\NumberUtils;
use Framework\Utility\OrderGoodsUtils;
use Framework\Utility\ProducerUtils;
use Framework\Utility\StringUtils;
use Framework\Utility\UrlUtils;
use Globals;
use Logger;
use LogHandler;
use Origin\Service\Order\OrderInfoService;
use Origin\Service\WebHook\OrderWebHookService;
use Request;
use Session;
use Framework\Utility\DateTimeUtils;

/**
 * 주문 class
 * @author Shin Donggyu <artherot@godo.co.kr>
 */
class OrderNew extends \Bundle\Component\Order\OrderNew
{
    /**
     * 주문 정보 저장
     *
     * @param array   $cartInfo     장바구니 상품 정보
     * @param array   $orderInfo    주문자, 수취인 정보 (폼 데이터)
     * @param array   $order   가격 및 할인 정보
     * @param boolean $checkSumData false 면 동울주문 체크를 안함
     *
     * @return boolean
     * @throws Exception
     * @todo 모바일앱 appOs, pushCode 체크
     */
    public function saveOrderInfo($cartInfo, $orderInfo, $order, $checkSumData = true)
    {
        // 동일 주문 체크
        if ($checkSumData) {
            $checkOrder = $this->setOrderCheckByChecksumData($cartInfo, $orderInfo, $order);
        }
        // 체크섬 데이터
        $order['checksumData'] = $checkOrder['data'];

        // 주문서 기본 저장 변수
        $order['memNo'] = Session::get('member.memNo');

        // 모바일 주문 체크
        if (Request::isMobile() && Request::isMobileDevice()) {
            $order['orderTypeFl'] = 'mobile';
            // 마이앱 주문시 OS 체크
            if (Request::isFromMyapp()) {
                $userAgent = Request::getUserAgent();
                $appOs = '';

                if (preg_match('/iPhone|iPad|iPod/', $userAgent)) {
                    $appOs = 'ios';
                } else if (strpos($userAgent, 'Android')) {
                    $appOs = 'android';
                }
                $order['appOs'] = $appOs;
            }
            if ($this->useMyapp && Request::isMyapp()) {
                $myapp = \App::load('Bundle\\Component\\Myapp\\Myapp');
                $myappConnectOs = $myapp->getMyappOsAgent();
                // 푸시코드
                if (\Cookie::get('MyApp-PushId')) {
                    $pushCode = \Cookie::get('MyApp-PushId');
                } else {
                    // UserAgent
                    $getUserAgent = Request::getUserAgent();
                    $myAppPushId = explode('/', strstr($getUserAgent, 'MyApp-PushId/'));
                    $pushCode = trim($myAppPushId[1]);
                }
                $order['appOs'] = $myappConnectOs;
                $order['pushCode'] = $pushCode;
            }
        } else {
            $order['orderTypeFl'] = 'pc';
        }

        // 바이앱스 주문 (주문유형 : mobile / 앱 주문시 휴대폰 OS : ios, android, etc)
        if (Request::isByapps() && Request::isMobileDevice()) {
            $order['orderTypeFl'] = 'mobile';
            preg_match("/Android|iPhone|iPad|iPod/", Request::getUserAgent(), $matches);
            if (empty($matches) === false) {
                $order['appOs'] = (in_array(current($matches), ['iPhone','iPad','iPod'])) ? 'ios' : 'android';
            } else {
                $order['appOs'] = "etc"; // 반응형 웹
            }
        }

        // 주문상품이 없는 경우 처리
        if (empty($cartInfo) === true) {
            throw new Exception(__('주문하실 상품이 없습니다.'));
        }

        // 주문로그 저장
        \Logger::channel('order')->info(__METHOD__ . 'ORDER NO : ' . $this->orderNo, $orderInfo);

        // 주문정보 설정에서 재설정됨
        $this->orderGoodsName = __('주문상품');

        // 결제 금액이 0원인 경우 결제수단을 전액할인(gz)으로 강제 적용 및 주문 채널을 shop 으로 고정
        if ($order['settlePrice'] == 0) {
            $orderInfo['settleKind'] = self::SETTLE_KIND_ZERO;
            $orderInfo['orderChannelFl'] = 'shop';
        }

        // 결제 수단 존재 여부
        if ($orderInfo['orderChannelFl'] != 'naverpay' && empty($orderInfo['settleKind'])) {
            \Logger::channel('order')->warning(__METHOD__ . '[' . __LINE__ . '], ' . ' Payment method does not exist');
            throw new Exception(__('결제수단을 선택 해주세요.'));
        }

        // guest세션과 member세션이 없는 경우 비정상 주문건으로 튕겨 #dooray-776
        if ($orderInfo['orderChannelFl'] === 'shop') {
            if (!Session::has('guest') && !Session::has('member.memNo')) {
                throw new AlertRedirectException(__('주문이 존재하지 않습니다.'), null, null, '../main/index.php', 'top');
            }
        }

        // 결제 방법에 따른 주문 단계 설정
        if ($orderInfo['settleKind'] == 'gb') {
            $orderStatusPre = 'o1'; // 무통장입금인 경우 입금대기 상태로
        } elseif ($orderInfo['settleKind'] == self::SETTLE_KIND_ZERO) {
            $orderStatusPre = 'p1'; // 전액할인인 경우 결제완료 상태로
        } else {
            $orderStatusPre = 'f1'; // PG 결제의 경우 결제시도 상태로
        }

        // 회원이 아닌 경우 적립마일리지 0원 처리
        if (empty($order['memNo']) === true || $order['memNo'] == 0) {
            $order['totalGoodsMileage'] = 0;// 총 상품 적립 마일리지
            $order['totalMemberMileage'] = 0;// 총 회원 적립 마일리지
            $order['totalCouponGoodsMileage'] = 0;// 총 상품쿠폰 적립 마일리지
            $order['totalCouponOrderMileage'] = 0;// 총 주문쿠폰 적립 마일리지
            $order['totalMileage'] = 0;
        }

        // 주문 추가 필드 정보
        if ($orderInfo['addFieldConf'] == 'y') {
            $addFieldData = $this->getOrderAddFieldSaveData($orderInfo['addField']);
        }

        // 주문 추가 필드 정보 json 으로 기본 json타입 빈값 처리를 위한 if 밖 처리
        $order['addField'] = json_encode($addFieldData, JSON_UNESCAPED_UNICODE);

        // 장바구니 상품 정보 저장 설정을 위한 초기화
        $orderGoodsCnt = 0;
        $this->arrGoodsName = [];
        $this->arrGoodsNo = [];
        $this->arrGoodsAmt = [];
        $this->arrGoodsCnt = [];
        $goodsCouponInfo = [];

        // 주문할인 금액 안분을 위한 데이터 초기화
        $order['divisionUseMileage'] = 0;
        $order['divisionUseDeposit'] = 0;
        $order['divisionCouponDcPrice'] = 0;
        $order['divisionCouponMileage'] = 0;

        // 절사 내용
        // $truncPolicy = Globals::get('gTrunc.goods');

        // 쿠폰 정책
        $couponPolicy = gd_policy('coupon.config');

        // 쿠폰 정책에서 쿠폰만사용일때 회원등급 할인 적립금 제거 처리
        $setMemberDcMileageZero = 'F';
        if ($order['totalCouponOrderDcPrice'] > 0 || $order['totalCouponDeliveryDcPrice'] > 0 || $order['totalCouponOrderMileage'] > 0) {
            if ($couponPolicy['couponUseType'] == 'y' && $couponPolicy['chooseCouponMemberUseType'] == 'coupon') {
                $setMemberDcMileageZero = 'T';
            }
        }

        // 배송비에 안분되어야 할 부가결제금액 (0원의 -를 막기위해 차감처리를 위한 변수)
        $tmpMinusDivisionDeliveryUseDeposit = 0;
        $tmpMinusDivisionDeliveryUseMileage = 0;

        // 안분해야 할 데이터 초기화
        $tmpDivisionGoodsUseDepositSum = 0;
        $tmpDivisionGoodsUseMileageSum = 0;
        $tmpDivisionGoodsCouponOrderDcPriceSum = 0;
        $tmpDivisionCouponDeliveryDcPriceSum = 0;
        $tmpDivisionGoodsCouponMileageSum = 0;
        $divisionUseDeposit = $order['useDeposit'];
        $divisionUseMileage = $order['useMileage'];
        $divisionCouponOrderDcPrice = $order['totalCouponOrderDcPrice'];
        $divisionCouponDeliveryDcPrice = $order['totalCouponDeliveryDcPrice'];
        $divisionCouponOrderMileage = $order['totalCouponOrderMileage'];

        // 주문할인 금액 안분 작업
        foreach ($cartInfo as $sKey => $sVal) {
            foreach ($sVal as $dKey => $dVal) {
                $totalOriginGoodsPrice[$dKey] = 0;
                foreach ($dVal as $gKey => $gVal) {
                    // 순수 할인된 상품의 결제금액 (추가상품 제외)
                    $originGoodsPrice = $gVal['price']['goodsPriceSubtotal'];
                    if (is_numeric($gVal['price']['goodsPriceTotal']) === true) {
                        $originGoodsPrice = $gVal['price']['goodsPriceTotal'];
                    }

                    // 최종 배송비의 안분된 예치금/마일리지를 다시 상품으로 안분하기 위한 기준 금액
                    $totalOriginGoodsPrice[$dKey] += $originGoodsPrice;

                    // 전체 순수할인된 상품금액 대비 비율 산정 (소수점까지 표현)
                    $goodsDcRate = ($originGoodsPrice / $order['settleTotalGoodsPrice']);

                    // 사용주문쿠폰 주문할인 안분 금액
                    //$tmpDivisionGoodsCouponOrderDcPrice = NumberUtils::getNumberFigure($divisionCouponOrderDcPrice * $goodsDcRate, $truncPolicy['unitPrecision'], 'round');
                    $tmpDivisionGoodsCouponOrderDcPrice = $gVal['price']['couponOrderDcPrice'];
                    $cartInfo[$sKey][$dKey][$gKey]['price']['divisionCouponOrderDcPrice'] = $tmpDivisionGoodsCouponOrderDcPrice;
                    $tmpDivisionGoodsCouponOrderDcPriceSum += $tmpDivisionGoodsCouponOrderDcPrice;

                    // 예치금, 마일리지는 모든 할인들이 반영된 순수금액 내에서 사용 가능하므로 주문쿠폰 할인을 반영하여 계산한다.
                    $goodsDcRateWithDelivery = (($originGoodsPrice - (int)$tmpDivisionGoodsCouponOrderDcPrice) / $order['settleTotalGoodsPriceWithDelivery']);

                    // 상품번호에 따른 기획전 sno 가져오기
                    // TODO 추후 기획전 검색 들어갈때 작업 예정
                    //                    $arrBindTheme = [];
                    //                    $strWhere = 'goodsNo LIKE concat(\'%\',?,\'%\') AND kind = ?';
                    //                    $this->db->bind_param_push($arrBindTheme, 'i', $gVal['goodsNo']);
                    //                    $this->db->bind_param_push($arrBindTheme, 's', 'event');
                    //                    $strSQL = 'SELECT sno FROM ' . DB_DISPLAY_THEME . ' WHERE ' . $strWhere . ' ORDER BY sno DESC LIMIT 0, 1';
                    //                    $getData = $this->db->query_fetch($strSQL, $arrBindTheme, false);
                    //                    $gVal['evnetSno'] = $getData['sno'];
                    //                    unset($arrBindTheme);


					if (isset($orderInfo['mileageUseDeliveryFl']) && $orderInfo['mileageUseDeliveryFl'] === 'n') {
                        // 사용예치금 주문할인 안분 금액
                        $tmpDivisionGoodsUseDeposit = NumberUtils::getNumberFigure($divisionUseDeposit * $goodsDcRate, '0.1', 'round');
                        $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseDeposit'] = $tmpDivisionGoodsUseDeposit;
                        $tmpDivisionGoodsUseDepositSum += $tmpDivisionGoodsUseDeposit;
 
                        // 사용마일리지 주문할인 안분 금액
                        $tmpDivisionGoodsUseMileage = NumberUtils::getNumberFigure($divisionUseMileage * $goodsDcRate, '0.1', 'round');
                        $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseMileage'] = $tmpDivisionGoodsUseMileage;
                        $tmpDivisionGoodsUseMileageSum += $tmpDivisionGoodsUseMileage;
                    } else {
                        // 사용예치금 주문할인 안분 금액
                        $tmpDivisionGoodsUseDeposit = NumberUtils::getNumberFigure($divisionUseDeposit * $goodsDcRateWithDelivery, '0.1', 'round');
                        $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseDeposit'] = $tmpDivisionGoodsUseDeposit;
                        $tmpDivisionGoodsUseDepositSum += $tmpDivisionGoodsUseDeposit;
 
                        // 사용마일리지 주문할인 안분 금액
                        $tmpDivisionGoodsUseMileage = NumberUtils::getNumberFigure($divisionUseMileage * $goodsDcRateWithDelivery, '0.1', 'round');
                        $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseMileage'] = $tmpDivisionGoodsUseMileage;
                        $tmpDivisionGoodsUseMileageSum += $tmpDivisionGoodsUseMileage;
                    }

                    // 적립주문쿠폰 주문적립 안분 금액
                    $tmpDivisionGoodsCouponOrderMileage = NumberUtils::getNumberFigure($divisionCouponOrderMileage * $goodsDcRate, '0.1', 'round');
                    $cartInfo[$sKey][$dKey][$gKey]['price']['divisionCouponOrderMileage'] = $tmpDivisionGoodsCouponOrderMileage;
                    $tmpDivisionGoodsCouponMileageSum += $tmpDivisionGoodsCouponOrderMileage;

                    // 복합과세 계산을 위해 주문할인 금액까지 모두 할인 적용된 상품의 실 결제금액
                    $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] = $originGoodsPrice - ($tmpDivisionGoodsUseDeposit + $tmpDivisionGoodsUseMileage + $tmpDivisionGoodsCouponOrderDcPrice);

                    if ($setMemberDcMileageZero == 'T') {
                        $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] += ($cartInfo[$sKey][$dKey][$gKey]['price']['memberDcPrice'] + $cartInfo[$sKey][$dKey][$gKey]['price']['memberOverlapDcPrice']);
                    }

                    // 주문상품의 갯수 카운트
                    $orderGoodsCnt++;
                }

                // 배송비 할인쿠폰 안분 작업
                $tmpDivisionCouponDeliveryDcPrice = 0;
                $tmpDivisionMemberDeliveryDcPrice = 0;
                if ($order['totalDeliveryCharge'] > 0) {
                    $totalDeliveryCharge = $order['totalDeliveryCharge'];
                    // 전체배송비(배송비 할인쿠폰이 적용된 금액) 대비 비율 산정하며 소수점까지 표현한다.
                    $deliveryCharge = $order['totalGoodsDeliveryAreaCharge'][$dKey];
                    if ($order['totalMemberDeliveryDcPrice'] <= 0) {
                        $deliveryCharge += $order['totalGoodsDeliveryPolicyCharge'][$dKey];
                    } else {
                        $totalDeliveryCharge -= $order['totalMemberDeliveryDcPrice'];
                    }
                    $deliveryDcRate = ($deliveryCharge / ($totalDeliveryCharge));

                    // 배송비쿠폰 주문할인 안분 금액
                    $tmpDivisionCouponDeliveryDcPrice = NumberUtils::getNumberFigure($divisionCouponDeliveryDcPrice * $deliveryDcRate, '0.1', 'round');

                    // 회원 배송비 무료 할인 금액
                    if($order['totalMemberDeliveryDcPrice'] > 0){
                        // 회원 배송비 무료 할인은 정책 배송비 금액에만 적용됨.
                        $tmpDivisionMemberDeliveryDcPrice = $order['totalGoodsDeliveryPolicyCharge'][$dKey];
                    }
                }

                // 회원 배송비 무료 할인 금액
                $order['divisionMemberDeliveryDcPrice'][$dKey] = $tmpDivisionMemberDeliveryDcPrice;

                // 나머지 금액 계산을 위한 총합 구하기
                $order['divisionDeliveryCharge'][$dKey] = $tmpDivisionCouponDeliveryDcPrice;
                $tmpDivisionCouponDeliveryDcPriceSum += $tmpDivisionCouponDeliveryDcPrice;

                // 배송비 예치금/마일리지 안분 작업
                $tmpDivisionDeliveryUseDeposit = 0;
                $tmpDivisionDeliveryUseMileage = 0;
                if ($order['settleTotalDeliveryCharge'] > 0) {
                    // 배송비 - 배송비 할인쿠폰 - 회원배송비무료가 적용된 금액을 기준으로 남은 실결제금액을 안분처리 한다.
                    $deliveryDcRateWithDelivery = (($order['totalGoodsDeliveryPolicyCharge'][$dKey] + $order['totalGoodsDeliveryAreaCharge'][$dKey] - $tmpDivisionCouponDeliveryDcPrice - $tmpDivisionMemberDeliveryDcPrice) / $order['settleTotalGoodsPriceWithDelivery']);

                    if (isset($orderInfo['mileageUseDeliveryFl']) && $orderInfo['mileageUseDeliveryFl'] === 'n') {
                        // 배송비 사용예치금 주문할인 안분 금액
                        $tmpDivisionDeliveryUseDeposit = 0;
                        $order['divisionDeliveryUseDeposit'][$dKey] = $tmpDivisionDeliveryUseDeposit;
                        $tmpDivisionGoodsUseDepositSum += $tmpDivisionDeliveryUseDeposit;

                        // 배송비 사용마일리지 주문할인 안분 금액
                        $tmpDivisionDeliveryUseMileage = 0;
                        $order['divisionDeliveryUseMileage'][$dKey] = $tmpDivisionDeliveryUseMileage;
                        $tmpDivisionGoodsUseMileageSum += $tmpDivisionDeliveryUseMileage;
                    } else {
                    // 배송비 사용예치금 주문할인 안분 금액
                    $tmpDivisionDeliveryUseDeposit = NumberUtils::getNumberFigure($divisionUseDeposit * $deliveryDcRateWithDelivery, '0.1', 'round');
                    $order['divisionDeliveryUseDeposit'][$dKey] = $tmpDivisionDeliveryUseDeposit;
                    $tmpDivisionGoodsUseDepositSum += $tmpDivisionDeliveryUseDeposit;

                    // 배송비 사용마일리지 주문할인 안분 금액
                    $tmpDivisionDeliveryUseMileage = NumberUtils::getNumberFigure($divisionUseMileage * $deliveryDcRateWithDelivery, '0.1', 'round');
                    $order['divisionDeliveryUseMileage'][$dKey] = $tmpDivisionDeliveryUseMileage;
                    $tmpDivisionGoodsUseMileageSum += $tmpDivisionDeliveryUseMileage;
                    }
                }

                // 복합과세 적용 가능한 실제 배송비 금액 (이미 실 배송비는 구해짐)
                $order['taxableDeliveryCharge'][$dKey] = $order['totalGoodsDeliveryPolicyCharge'][$dKey] + $order['totalGoodsDeliveryAreaCharge'][$dKey] - $tmpDivisionCouponDeliveryDcPrice - $tmpDivisionMemberDeliveryDcPrice - $tmpDivisionDeliveryUseDeposit - $tmpDivisionDeliveryUseMileage;

                // !중요! 배송비로 안분된 마일리지/예치금을 다시 상품쪽 예치금/마일리지로 환원하기 위한 루프 돌리기
                $tmpDivisionDeliveryUseDepositForGoodsSum = 0;
                $tmpDivisionDeliveryUseMileageForGoodsSum = 0;
                $tmpMinusDivisionDeliveryUseDeposit = $tmpDivisionDeliveryUseDeposit;
                $tmpMinusDivisionDeliveryUseMileage = $tmpDivisionDeliveryUseMileage;
                $divisionGoodsDeliveryKey = 0;
                foreach ($dVal as $gKey => $gVal) {
                    if (empty($order['totalGoodsDeliveryPolicyCharge'][$dKey] + $order['totalGoodsDeliveryAreaCharge'][$dKey]) === false) {
                        $divisionGoodsDeliveryKey = $gKey;
                    }
                    $originGoodsPrice = $gVal['price']['goodsPriceSubtotal'];
                    $deliveryForGoodsDcRate = $originGoodsPrice / $totalOriginGoodsPrice[$dKey];

                    // 배송비 사용예치금 주문할인 안분 금액
                    $tmpDivisionDeliveryUseDepositForGoods = NumberUtils::getNumberFigure($tmpDivisionDeliveryUseDeposit * $deliveryForGoodsDcRate, '0.1', 'round');
                    // 0 원의 주문상품이 마이너스 부가결제 금액을 할당받는 것에 대한 방지
                    if($tmpMinusDivisionDeliveryUseDeposit >= $tmpDivisionDeliveryUseDepositForGoods){
                        $tmpMinusDivisionDeliveryUseDeposit -= $tmpDivisionDeliveryUseDepositForGoods;
                    }
                    else {
                        $tmpDivisionDeliveryUseDepositForGoods = $tmpMinusDivisionDeliveryUseDeposit;
                        $tmpMinusDivisionDeliveryUseDeposit = 0;
                    }
                    $cartInfo[$sKey][$dKey][$divisionGoodsDeliveryKey]['price']['divisionGoodsDeliveryUseDeposit'] = $tmpDivisionDeliveryUseDepositForGoods;
                    $tmpDivisionDeliveryUseDepositForGoodsSum += $tmpDivisionDeliveryUseDepositForGoods;

                    // 배송비 사용마일리지 주문할인 안분 금액
                    $tmpDivisionDeliveryUseMileageForGoods = NumberUtils::getNumberFigure($tmpDivisionDeliveryUseMileage * $deliveryForGoodsDcRate, '0.1', 'round');
                    // 0 원의 주문상품이 마이너스 부가결제 금액을 할당받는 것에 대한 방지
                    if($tmpMinusDivisionDeliveryUseMileage >= $tmpDivisionDeliveryUseMileageForGoods){
                        $tmpMinusDivisionDeliveryUseMileage -= $tmpDivisionDeliveryUseMileageForGoods;
                    }
                    else {
                        $tmpDivisionDeliveryUseMileageForGoods = $tmpMinusDivisionDeliveryUseMileage;
                        $tmpMinusDivisionDeliveryUseMileage = 0;
                    }
                    $cartInfo[$sKey][$dKey][$divisionGoodsDeliveryKey]['price']['divisionGoodsDeliveryUseMileage'] = $tmpDivisionDeliveryUseMileageForGoods;
                    $tmpDivisionDeliveryUseMileageForGoodsSum += $tmpDivisionDeliveryUseMileageForGoods;
                }
                $cartInfo[$sKey][$dKey][$divisionGoodsDeliveryKey]['price']['divisionGoodsDeliveryUseDeposit'] += ($tmpDivisionDeliveryUseDeposit - $tmpDivisionDeliveryUseDepositForGoodsSum);
                $cartInfo[$sKey][$dKey][$divisionGoodsDeliveryKey]['price']['divisionGoodsDeliveryUseMileage'] += ($tmpDivisionDeliveryUseMileage - $tmpDivisionDeliveryUseMileageForGoodsSum);
            }
        }

        // 주문할인 금액 안분 작업
        foreach ($cartInfo as $sKey => $sVal) {
            foreach ($sVal as $dKey => $dVal) {
                foreach ($dVal as $gKey => $gVal) {
                    // 상품금액 비율로 처리 후 금액이 안맞는 부분 마지막 상품에 +/- 처리
                    if ($tmpDivisionGoodsUseDepositSum != $divisionUseDeposit) { //안분된 예치금의 합계와 사용된 예치금이 다르면
                        if ($divisionUseDeposit - $tmpDivisionGoodsUseDepositSum > 0) { // 사용된예치금에서 안분된예치금의 합계를 빼서 아직 안분되고 남은 잔여 사용예치금이 있으면
                            if ($cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] > 0) {
                                if ($cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] >= ($divisionUseDeposit - $tmpDivisionGoodsUseDepositSum)) {
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseDeposit'] += ($divisionUseDeposit - $tmpDivisionGoodsUseDepositSum);
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] -= ($divisionUseDeposit - $tmpDivisionGoodsUseDepositSum);
                                    $tmpDivisionGoodsUseDepositSum += ($divisionUseDeposit - $tmpDivisionGoodsUseDepositSum);
                                } else {
                                    $tmpDivisionGoodsUseDepositSum += $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'];
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseDeposit'] += $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'];
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] = 0;
                                }
                            }
                        }
                        if ($divisionUseDeposit - $tmpDivisionGoodsUseDepositSum < 0) { // 사용된예치금에서 안분된예치금의 합계를 빼서 안분된예치금이 사용된 예치금보다 많은경우
                            if ($cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseDeposit'] > 0) {
                                if ($cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseDeposit'] >= -($divisionUseDeposit - $tmpDivisionGoodsUseDepositSum)) {
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseDeposit'] += ($divisionUseDeposit - $tmpDivisionGoodsUseDepositSum);
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] -= ($divisionUseDeposit - $tmpDivisionGoodsUseDepositSum);
                                    $tmpDivisionGoodsUseDepositSum += ($divisionUseDeposit - $tmpDivisionGoodsUseDepositSum);
                                } else {
                                    $tmpDivisionGoodsUseDepositSum -= $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseDeposit'];
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] += $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseDeposit'];
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseDeposit'] = 0;
                                }
                            }
                        }
                    }
                    if ($tmpDivisionGoodsUseMileageSum != $divisionUseMileage) { //안분된 마일리지의 합계와 사용된 마일리지가 다르면
                        if ($divisionUseMileage - $tmpDivisionGoodsUseMileageSum > 0) { // 사용된마일리지에서 안분된마일리지의 합계를 빼서 아직 안분되고 남은 잔여 사용마일리지가 있으면
                            if ($cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] > 0) {
                                if ($cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] >= ($divisionUseMileage - $tmpDivisionGoodsUseMileageSum)) {
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseMileage'] += ($divisionUseMileage - $tmpDivisionGoodsUseMileageSum);
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] -= ($divisionUseMileage - $tmpDivisionGoodsUseMileageSum);
                                    $tmpDivisionGoodsUseMileageSum += ($divisionUseMileage - $tmpDivisionGoodsUseMileageSum);
                                } else {
                                    $tmpDivisionGoodsUseMileageSum += $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'];
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseMileage'] += $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'];
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] = 0;
                                }
                            }
                        }
                        if ($divisionUseMileage - $tmpDivisionGoodsUseMileageSum < 0) { // 사용된마일리지에서 안분된마일리지의 합계를 빼서 안분된마일리지가 사용된 마일리지보다 많은경우
                            if ($cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseMileage'] > 0) {
                                if ($cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseMileage'] >= -($divisionUseMileage - $tmpDivisionGoodsUseMileageSum)) {
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseMileage'] += ($divisionUseMileage - $tmpDivisionGoodsUseMileageSum);
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] -= ($divisionUseMileage - $tmpDivisionGoodsUseMileageSum);
                                    $tmpDivisionGoodsUseMileageSum += ($divisionUseMileage - $tmpDivisionGoodsUseMileageSum);
                                } else {
                                    $tmpDivisionGoodsUseMileageSum -= $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseMileage'];
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] += $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseMileage'];
                                    $cartInfo[$sKey][$dKey][$gKey]['price']['divisionUseMileage'] = 0;
                                }
                            }
                        }
                    }
                    if ($tmpDivisionGoodsCouponMileageSum != $divisionCouponOrderMileage) {
                        $cartInfo[$sKey][$dKey][$gKey]['price']['divisionCouponOrderMileage'] += ($divisionCouponOrderMileage - $tmpDivisionGoodsCouponMileageSum);
                        //            $cartInfo[$sKey][$dKey][$gKey]['price']['taxableGoodsPrice'] -= ($divisionCouponOrderMileage - $tmpDivisionGoodsCouponMileageSum);
                    }
                }
            }
        }

        // 배송비조건 비율로 처리 후 금액이 안맞는 부분 마지막 배송비에 +/- 처리
        if ($tmpDivisionCouponDeliveryDcPriceSum != $divisionCouponDeliveryDcPrice) {
            $order['divisionDeliveryCharge'][$dKey] += ($divisionCouponDeliveryDcPrice - $tmpDivisionCouponDeliveryDcPriceSum);
            $order['taxableDeliveryCharge'][$dKey] += ($divisionCouponDeliveryDcPrice - $tmpDivisionCouponDeliveryDcPriceSum);
        }

        $member = \App::load('\\Component\\Member\\Member');
        if (MemberUtil::checkLogin() == 'member') {
            if (empty($order['memNo']) == true) {
                throw new AlertRedirectException(__('잘못된 접근입니다. 다시 시도해주세요.'), null, null, '../order/cart.php', 'top');
            }

            $memberInfo = $member->getMemberInfo();
            $memberData = $member->getMember($order['memNo'], 'memNo', '*');
        }

        // 배송 콤포넌트 호출
        $delivery = App::load(\Component\Delivery\DeliveryCart::class);
        $delivery->setDeliveryMethodCompanySno();

        //공급사 수수료 컴포넌트 호출
        if(gd_use_provider() === true) {
            if(!is_object($scmCommission)) {
                $scmCommission = App::load(\Component\Scm\ScmCommission::class);
            }
        }

        // 해외배송 기본 정책
        $overseasDeliveryPolicy = null;
        $onlyOneOverseasDelivery = false;
        if (Globals::get('gGlobal.isFront')) {
            $overseasDelivery = new OverseasDelivery();
            $overseasDeliveryPolicy = $overseasDelivery->getBasicData(\Component\Mall\Mall::getSession('sno'), 'mallSno');
        }

        //상품 호출
        $goods = \App::load('\\Component\\Goods\\Goods');

        // 과세/면세 총 합을 위한 변수 초기화
        $taxSupplyPrice = 0;
        $taxVatPrice = 0;
        $taxFreePrice = 0;

        $orderCd = 1;

        if (\Cookie::has('inflow_goods') === true) {
            $inflowGoods = json_decode(\Cookie::get('inflow_goods'), true);
            $inflowDiffGoods = [];
        }

        // saveOrder로 전달할 데이터
        $aCartData = [];
        $deliveryInfo = [];
        $deliveryInfoNum = 0;

        foreach ($cartInfo as $sKey => $sVal) {
            foreach ($sVal as $dKey => $dVal) {
                $onlyOneDelivery = true;
                $deliveryPolicy = $delivery->getDataDeliveryWithGoodsNo([$dKey]);
                $deliveryMethodFl = '';
                foreach ($dVal as $gKey => $gVal) {
                    if (empty($gVal['goodsNo']) === true) continue;
                    // 공급사 수수료 일정 Convert 실행
                    if(gd_use_provider() === true) {
                        if($sKey > DEFAULT_CODE_SCMNO) {
                            $scmCommissionConvertData = $scmCommission->frontConvertScmCommission($sKey, $gVal);
                            if($scmCommissionConvertData['scmCommission']) {
                                $gVal['commission'] = $scmCommissionConvertData['scmCommission'];
                            }
                        }
                    }
                    $gVal['orderNo'] = $this->orderNo;
                    $gVal['mallSno'] = gd_isset(Mall::getSession('sno'), 1);
                    $gVal['orderCd'] = $orderCd;
                    $gVal['goodsNm'] = $gVal['goodsNm'];
                    $gVal['goodsNmStandard'] = $gVal['goodsNmStandard'];
                    $gVal['orderStatus'] = $orderStatusPre;
                    $gVal['deliveryMethodFl'] = empty($gVal['deliveryMethodFl']) === true ? 'delivery' : $gVal['deliveryMethodFl']; //배송방식
                    $gVal['goodsDeliveryCollectFl'] = $gVal['goodsDeliveryCollectFl'];
                    $gVal['cateAllCd'] = json_encode($gVal['cateAllCd'], JSON_UNESCAPED_UNICODE);
                    // 상품별 배송비조건인 경우 선불/착불 금액 기록 (배송비조건별인 경우 orderDelivery에 저장)
                    // orderDelivery에 각 상품별 선/착불 데이터를 저장하기 애매해서 이와 같이 처리 함
                    if ($gVal['goodsDeliveryFl'] === 'n') {
                        $gVal['goodsDeliveryCollectPrice'] = $gVal['goodsDeliveryCollectFl'] == 'pre' ? $gVal['price']['goodsDeliveryPrice'] : $gVal['price']['goodsDeliveryCollectPrice'];
                    }

                    //조건별 배송비 일때
                    if($deliveryPolicy[$dKey]['goodsDeliveryFl'] === 'y'){
                        //조건별 배송비 사용 일 경우 배송방식을 모두 변환한다.
                        if (trim($deliveryMethodFl) === '') {
                            $deliveryMethodFl = empty($gVal['deliveryMethodFl']) === true ? 'delivery' : $gVal['deliveryMethodFl']; //배송방식
                        }
                        $gVal['deliveryMethodFl'] = $deliveryMethodFl;
                    }
                    else {
                        $deliveryMethodFl = '';
                    }

                    if($gVal['deliveryMethodFl'] && $gVal['deliveryMethodFl'] !== 'delivery'){
                        $gVal['invoiceCompanySno'] = $delivery->deliveryMethodList['sno'][$gVal['deliveryMethodFl']];
                    }

                    $gVal['goodsPrice'] = $gVal['price']['goodsPrice'];
                    // 모아컴즈 HD : 20220827 : 주문상품정보에 관세 추가
                    $gVal['goodsDuty'] = $gVal['price']['goodsDuty']; // 관세
                    $gVal['goodsDutySum'] = $gVal['price']['goodsDutySum'];// 관세 합(수량을 곱)

                    $gVal['addGoodsCnt'] = count(gd_isset($gVal['addGoods']));

                    // 자연수가 아닐 경우 예외 발생
                    NumberUtils::checkNaturalNumber($gVal['addGoodsCnt']);
                    // 기존 추가상품의 계산로직 레거시 보장을 위해 0으로 변경 처리
                    $gVal['addGoodsPrice'] = 0;
                    $gVal['optionPrice'] = $gVal['price']['optionPrice'];
                    $gVal['optionCostPrice'] = $gVal['price']['optionCostPrice'];
                    $gVal['optionTextPrice'] = $gVal['price']['optionTextPrice'];
                    $gVal['fixedPrice'] = $gVal['price']['fixedPrice'];
                    $gVal['costPrice'] = $gVal['price']['costPrice'];
                    $gVal['goodsDcPrice'] = $gVal['price']['goodsDcPrice'];
                    // 쿠폰 정책에 따른 쿠폰만사용설정시 회원혜택 제거
                    if ($setMemberDcMileageZero == 'T') {
                        $gVal['memberDcPrice'] = 0;
                        $gVal['memberMileage'] = 0;
                    } else {
                        $gVal['memberDcPrice'] = $gVal['price']['goodsMemberDcPrice'];
                        $gVal['memberMileage'] = $gVal['mileage']['memberMileage'];
                    }
                    $gVal['memberOverlapDcPrice'] = $gVal['price']['goodsMemberOverlapDcPrice'];
                    $gVal['couponGoodsDcPrice'] = $gVal['price']['goodsCouponGoodsDcPrice'];

                    // 마이앱 사용에 따른 분기 처리
                    if ($this->useMyapp) {
                        $gVal['myappDcPrice'] = $gVal['price']['myappDcPrice'];
                    }

                    $gVal['goodsMileage'] = $gVal['mileage']['goodsMileage'];
                    $gVal['couponGoodsMileage'] = $gVal['mileage']['couponGoodsMileage'];
                    $gVal['goodsTaxInfo'] = $gVal['taxFreeFl'] . STR_DIVISION . $gVal['taxPercent'];// 상품 세금 정보
                    $gVal['divisionUseDeposit'] = $gVal['price']['divisionUseDeposit'];
                    $gVal['divisionUseMileage'] = $gVal['price']['divisionUseMileage'];
                    $gVal['divisionGoodsDeliveryUseDeposit'] = $gVal['price']['divisionGoodsDeliveryUseDeposit'];
                    $gVal['divisionGoodsDeliveryUseMileage'] = $gVal['price']['divisionGoodsDeliveryUseMileage'];
                    $gVal['divisionCouponOrderDcPrice'] = $gVal['price']['divisionCouponOrderDcPrice'];
                    $gVal['divisionCouponOrderMileage'] = $gVal['price']['divisionCouponOrderMileage'];
                    if($gVal['hscode']) $gVal['hscode'] = $gVal['hscode'];
                    if($gVal['timeSaleFl']) $gVal['timeSaleFl'] = 'y';
                    else $gVal['timeSaleFl'] = 'n';

                    // 배송비 테이블 데이터 설정으로 foreach구문에서 최초 한번만 실행된다.
                    if ($onlyOneDelivery === true) {
                        // 배송정책내 부가세율 관련 정보 설정
                        $deliveryTaxFreeFl = $gVal['goodsDeliveryTaxFreeFl'];
                        $deliveryTaxPercent = $gVal['goodsDeliveryTaxPercent'];

                        // 상단에서 계산된 금액으로 배송비 복합과세 처리
                        $tmpDeliveryTaxPrice = NumberUtils::taxAll($order['taxableDeliveryCharge'][$dKey], $deliveryTaxPercent, $deliveryTaxFreeFl);

                        // 초기화
                        $taxDeliveryCharge['supply'] = 0;
                        $taxDeliveryCharge['tax'] = 0;
                        $taxDeliveryCharge['free'] = 0;
                        if ($deliveryTaxFreeFl == 't') {
                            // 배송비 과세처리
                            $taxDeliveryCharge['supply'] = $tmpDeliveryTaxPrice['supply'];
                            $taxDeliveryCharge['tax'] = $tmpDeliveryTaxPrice['tax'];

                            // 주문의 총 과세에 합산
                            $taxSupplyPrice += $tmpDeliveryTaxPrice['supply'];
                            $taxVatPrice += $tmpDeliveryTaxPrice['tax'];
                        } else {
                            // 배송비 면세처리
                            $taxDeliveryCharge['free'] = $tmpDeliveryTaxPrice['supply'];

                            // 주문의 총 면세에 합산
                            $taxFreePrice += $tmpDeliveryTaxPrice['supply'];
                        }

                        // 공급사 수수료 일정 Convert 실행
                        if(gd_use_provider() === true) {
                            if($sKey > DEFAULT_CODE_SCMNO) {
                                $scmCommissionConvertData = $scmCommission->frontConvertScmCommission($sKey, $gVal);
                            }
                        }
                        $deliveryInfo[$deliveryInfoNum] = [
                            'orderNo'                     => $this->orderNo,
                            'scmNo'                       => $sKey,
                            'commission'                  => ($scmCommissionConvertData['scmCommissionDelivery']) ? $scmCommissionConvertData['scmCommissionDelivery'] : $deliveryPolicy[$dKey]['scmCommissionDelivery'],
                            'deliverySno'                 => $dKey,
                            'deliveryCharge'              => $order['totalGoodsDeliveryPolicyCharge'][$dKey] + $order['totalGoodsDeliveryAreaCharge'][$dKey],
                            'taxSupplyDeliveryCharge'     => $taxDeliveryCharge['supply'],
                            'taxVatDeliveryCharge'        => $taxDeliveryCharge['tax'],
                            'taxFreeDeliveryCharge'       => $taxDeliveryCharge['free'],
                            'realTaxSupplyDeliveryCharge' => $taxDeliveryCharge['supply'],
                            'realTaxVatDeliveryCharge'    => $taxDeliveryCharge['tax'],
                            'realTaxFreeDeliveryCharge'   => $taxDeliveryCharge['free'],
                            'deliveryPolicyCharge'        => $order['totalGoodsDeliveryPolicyCharge'][$dKey],
                            'deliveryAreaCharge'          => $order['totalGoodsDeliveryAreaCharge'][$dKey],
                            'deliveryFixFl'               => $gVal['goodsDeliveryFixFl'],
                            'divisionDeliveryUseDeposit'  => $order['divisionDeliveryUseDeposit'][$dKey],
                            'divisionDeliveryUseMileage'  => $order['divisionDeliveryUseMileage'][$dKey],
                            'divisionDeliveryCharge'      => $order['divisionDeliveryCharge'][$dKey],
                            'divisionMemberDeliveryDcPrice' => $order['divisionMemberDeliveryDcPrice'][$dKey],
                            'deliveryInsuranceFee'        => $order['totalDeliveryInsuranceFee'],
                            'goodsDeliveryFl'             => $gVal['goodsDeliveryFl'],
                            'deliveryTaxInfo'             => $deliveryTaxFreeFl . STR_DIVISION . $deliveryTaxPercent,
                            'deliveryWeightInfo'          => $order['totalDeliveryWeight'],
                            'deliveryPolicy'              => json_encode($deliveryPolicy[$dKey], JSON_UNESCAPED_UNICODE),
                            'overseasDeliveryPolicy'      => json_encode($overseasDeliveryPolicy, JSON_UNESCAPED_UNICODE),
                            'deliveryCollectFl'           => $gVal['goodsDeliveryCollectFl'],
                            'deliveryCollectPrice'        => $order['totalDeliveryCollectPrice'][$dKey],
                            // 배송비조건별인 경우만 금액을 넣는다.
                            'deliveryMethod'              => $gVal['goodsDeliveryMethod'],
                            'deliveryWholeFreeFl'         => $gVal['goodsDeliveryWholeFreeFl'],
                            'deliveryWholeFreePrice'      => ($gVal['price']['goodsDeliveryWholeFreePrice'] > 0 ?: $order['totalDeliveryWholeFreePrice'][$dKey]),
                            // 배송비 조건별/상품별에 따라서 금액을 받아온다.
                            'deliveryLog'                 => '',
                        ];

                        // !중요!
                        // 해외배송은 설정에 따라서 무조건 하나의 배송비조건만 가지고 계산된다.
                        // 따라서 공급사의 경우 기본적으로 공급사마다 별도의 배송비조건을 가지게 되기때문에 아래와 같이
                        // 본사/공급사 구분없이 최초 배송비조건만 할당하고 나머지 배송비는 0원으로 처리해 이를 처리한다.
                        if (Globals::get('gGlobal.isFront') && $onlyOneOverseasDelivery === true) {
                            $deliveryInfo[$deliveryInfoNum]['deliveryCharge'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['taxSupplyDeliveryCharge'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['taxVatDeliveryCharge'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['taxFreeDeliveryCharge'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['realTaxSupplyDeliveryCharge'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['realTaxVatDeliveryCharge'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['realTaxFreeDeliveryCharge'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['deliveryPolicyCharge'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['deliveryAreaCharge'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['divisionDeliveryUseDeposit'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['divisionDeliveryUseMileage'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['divisionDeliveryCharge'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['deliveryInsuranceFee'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['deliveryCollectPrice'] = 0;
                            $deliveryInfo[$deliveryInfoNum]['deliveryWholeFreePrice'] = 0;
                        }

                        // 한번만 실행
                        $onlyOneDelivery = false;
                        $onlyOneOverseasDelivery = true;
                    }

                    // 옵션 설정
                    if (empty($gVal['option']) === true) {
                        $gVal['optionInfo'] = '';
                    } else {
                        foreach ($gVal['option'] as $oKey => $oVal) {
                            $tmp[] = [
                                $oVal['optionName'],
                                $oVal['optionValue'],
                                $oVal['optionCode'],
                                floatval($oVal['optionPrice']),
                                $oVal['optionDeliveryStr'],
                            ];
                        }
                        $gVal['optionInfo'] = json_encode($tmp, JSON_UNESCAPED_UNICODE);
                        unset($tmp);
                    }

                    // 텍스트 옵션
                    if (empty($gVal['optionText']) === true) {
                        $gVal['optionTextInfo'] = '';
                    } else {
                        foreach ($gVal['optionText'] as $oKey => $oVal) {
                            $tmp[$oVal['optionSno']] = [
                                $oVal['optionName'],
                                $oVal['optionValue'],
                                floatval($oVal['optionTextPrice']),
                            ];
                        }
                        $gVal['optionTextInfo'] = json_encode($tmp, JSON_UNESCAPED_UNICODE);
                        unset($tmp);
                    }

                    // 상품할인정보
                    if (empty($gVal['goodsDiscountInfo']) === true) {
                        $gVal['goodsDiscountInfo'] = '';
                    } else {
                        $gVal['goodsDiscountInfo'] = json_encode($gVal['goodsDiscountInfo'], JSON_UNESCAPED_UNICODE);
                    }
                    // 상품적립정보
                    if (empty($gVal['goodsMileageAddInfo']) === true) {
                        $gVal['goodsMileageAddInfo'] = '';
                    } else {
                        $gVal['goodsMileageAddInfo'] = json_encode($gVal['goodsMileageAddInfo'], JSON_UNESCAPED_UNICODE);
                    }

                    // 상품의 복합과세 금액 산출 및 주문상품에 저장할 필드 설정
                    $tmpGoodsTaxPrice = NumberUtils::taxAll($gVal['price']['taxableGoodsPrice'], $gVal['taxPercent'], $gVal['taxFreeFl']);
                    if ($gVal['taxFreeFl'] == 't') {
                        $gVal['taxSupplyGoodsPrice'] = $gVal['realTaxSupplyGoodsPrice'] = gd_isset($tmpGoodsTaxPrice['supply'], 0);
                        $gVal['taxVatGoodsPrice'] = $gVal['realTaxVatGoodsPrice'] = gd_isset($tmpGoodsTaxPrice['tax'], 0);
                        $taxSupplyPrice += $gVal['taxSupplyGoodsPrice'];
                        $taxVatPrice += $gVal['taxVatGoodsPrice'];
                    } else {
                        $gVal['taxFreeGoodsPrice'] = $gVal['realTaxFreeGoodsPrice'] = gd_isset($tmpGoodsTaxPrice['supply'], 0);
                        $taxFreePrice += $gVal['taxFreeGoodsPrice'];
                    }

                    // 상품 쿠폰 정보 (하단 별도의 테이블에 담는 정보)
                    if ($gVal['couponGoodsDcPrice'] > 0 || $gVal['couponGoodsMileage'] > 0) {
                        foreach ($gVal['coupon'] as $memberCouponNo => $couponVal) {
                            $goodsCouponInfo[] = [
                                'orderNo'        => $this->orderNo,
                                'orderCd'        => $orderCd,
                                'goodsNo'        => $gVal['goodsNo'],
                                'memberCouponNo' => $memberCouponNo,
                                'expireSdt'      => $couponVal['memberCouponStartDate'],
                                'expireEdt'      => $couponVal['memberCouponEndDate'],
                                'couponNm'       => $couponVal['couponNm'],
                                'couponPrice'    => $couponVal['couponGoodsDcPrice'],
                                'couponMileage'  => $couponVal['couponGoodsMileage'],
                            ];
                        }
                    }

                    if (empty($inflowGoods) === false && in_array($gVal['goodsNo'], $inflowGoods) === true) {
                        $gVal['inflow'] = \Cookie::get('inflow');
                        $inflowDiffGoods[] = $gVal['goodsNo']; // 상품 기준(옵션 달라도 하나로 묶음)
                    }

                    // 주문 상품명
                    if ($orderCd == 1) {
                        $orderGoodsNm = $gVal['goodsNm'];
                        $orderGoodsNmStandard =  $gVal['goodsNmStandard'];
                    }

                    $gVal['visitAddress'] = $delivery->getVisitAddress($dKey, true);

                    // PG 처리를 위한 상품 정보
                    $this->arrGoodsName[] = gd_htmlspecialchars($gVal['goodsNm']);
                    $this->arrGoodsNo[] = $gVal['goodsNo'];
                    $this->arrGoodsAmt[] = $gVal['goodsPrice'] + $gVal['optionPrice'] + $gVal['optionTextPrice'];
                    $this->arrGoodsCnt[] = $gVal['goodsCnt'];

                    $gVal['deliveryInfoKey'] = $deliveryInfoNum;

                    $aCartData[] = $gVal;

                    $orderCd++;
                    unset($arrBind);
                }
                $deliveryInfoNum++;
            }
        }

        if (\Cookie::has('inflow_goods') === true) {
            $inflowGoods = array_diff($inflowGoods, $inflowDiffGoods); // 상품 기준(옵션 달라도 하나로 묶음)
            $inflowGoods = json_encode($inflowGoods);
            \Cookie::set('inflow_goods', $inflowGoods);
        }

        // 주문서 저장용 데이터 설정
        $order['orderChannelFl'] = gd_isset($orderInfo['orderChannelFl'], 'shop');
        $order['totalMinusMileage'] = $orderInfo['useMileage'];
        $order['orderNo'] = $this->orderNo;
        $order['orderStatus'] = $orderStatusPre;
        $order['orderIp'] = Request::getRemoteAddress();
        $order['orderEmail'] = is_array($orderInfo['orderEmail']) ? implode('@', $orderInfo['orderEmail']) : $orderInfo['orderEmail'];
        $order['settleKind'] = $orderInfo['settleKind'];
        $order['receiptFl'] = gd_isset($orderInfo['receiptFl'], 'n');
        $order['orderGoodsNm'] = $this->orderGoodsName = $orderGoodsNm . ($orderGoodsCnt > 1 ? __(' 외 ') . ($orderGoodsCnt - 1) . __(' 건') : '');

        // 한글 저장하는 것으로 번역 처리 하면 안됩니다.
        $order['orderGoodsNmStandard'] = $orderGoodsNmStandard . ($orderGoodsCnt > 1 ? ' 외 ' . ($orderGoodsCnt - 1) . ' 건' : '');

        $order['orderGoodsCnt'] = $orderGoodsCnt;
        $order['bankSender'] = gd_isset($orderInfo['bankSender']);

        // 멀티상점 정보 추가 (없으면 1)
        $order['mallSno'] = gd_isset(Mall::getSession('sno'), 1);

        // 해외배송을 위한 배송 총 무게
        $order['totalDeliveryWeight'] = $order['totalDeliveryWeight']['total'];

        // 최종 상품 + 배송비 결제금액에 대한 복합과세 금액
        $order['taxSupplyPrice'] = $order['realTaxSupplyPrice'] = $taxSupplyPrice;
        $order['taxVatPrice'] = $order['realTaxVatPrice'] = $taxVatPrice;
        $order['taxFreePrice'] = $order['realTaxFreePrice'] = $taxFreePrice;

        // 주문완료 시점의 정책 저장
        $order['depositPolicy'] = json_encode(gd_policy('member.depositConfig'), JSON_UNESCAPED_UNICODE);//예치금정책
        if (isset($orderInfo['mileageUseDeliveryFl'])) {
            $mileagPolicy = gd_mileage_give_info();
            $mileagPolicy['use']['mileageUseDeliveryFl'] = $orderInfo['mileageUseDeliveryFl'];
            $order['mileagePolicy'] = json_encode($mileagPolicy, JSON_UNESCAPED_UNICODE);//마일리지정책
        } else {
            $order['mileagePolicy'] = json_encode(gd_mileage_give_info(), JSON_UNESCAPED_UNICODE);//마일리지정책
        }
        $order['statusPolicy'] = json_encode($this->getOrderStatusPolicy(), JSON_UNESCAPED_UNICODE);//주문상태 정책
        $order['memberPolicy'] = json_encode($memberInfo, JSON_UNESCAPED_UNICODE);
        $order['couponPolicy'] = json_encode($couponPolicy, JSON_UNESCAPED_UNICODE);

        // 환율 정책 저장
        if (Globals::get('gGlobal.isFront')) {
            $exchangeRate = new ExchangeRate();
            $order['currencyPolicy'] = json_encode(reset($exchangeRate->getGlobalCurrency(\Component\Mall\Mall::getSession('currencyConfig.isoCode'), 'isoCode')), JSON_UNESCAPED_UNICODE);
            $order['exchangeRatePolicy'] = json_encode($exchangeRate->getExchangeRate(), JSON_UNESCAPED_UNICODE);
        }

        // 주문완료 시점의 마이앱 추가 혜택 정책 저장
        if ($this->useMyapp) {
            $myappConfig = gd_policy('myapp.config');
            $order['myappPolicy'] = json_encode($myappConfig['benefit']['orderAdditionalBenefit'], JSON_UNESCAPED_UNICODE);
        }

        // 무통장입금 데이터 재포맷
        if ($orderInfo['settleKind'] == 'gb') {
            $bankInfo = $this->getBankInfo($orderInfo['bankAccount']);
            $order['bankAccount'] = $bankInfo['bankName'] . STR_DIVISION . $bankInfo['accountNumber'] . STR_DIVISION . $bankInfo['depositor'];
        } else {
            $order['bankAccount'] = '';
        }

        // orderInfo 전화번호/휴대폰번호 재설정
        $orderInfo['orderPhone'] = StringUtils::numberToPhone(str_replace('-', '', $orderInfo['orderPhone']));
        $orderInfo['orderCellPhone'] = StringUtils::numberToPhone(str_replace('-', '', $orderInfo['orderCellPhone']));
        $orderInfo['receiverPhone'] = StringUtils::numberToPhone(str_replace('-', '', $orderInfo['receiverPhone']));
        $orderInfo['receiverCellPhone'] = StringUtils::numberToPhone(str_replace('-', '', $orderInfo['receiverCellPhone']));

        // 해외배송 국가코드를 텍스트로 전환
        $orderInfo['receiverCountry'] = $this->getCountryName($orderInfo['receiverCountryCode']);

        // 해외전화번호 숫자 변환해서 해당 필드 추가 처리
        $orderInfo['orderPhonePrefix'] = $this->getCountryCallPrefix($orderInfo['orderPhonePrefixCode']);
        $orderInfo['orderCellPhonePrefix'] = $this->getCountryCallPrefix($orderInfo['orderCellPhonePrefixCode']);
        $orderInfo['receiverPhonePrefix'] = $this->getCountryCallPrefix($orderInfo['receiverPhonePrefixCode']);
        $orderInfo['receiverCellPhonePrefix'] = $this->getCountryCallPrefix($orderInfo['receiverCellPhonePrefixCode']);

        // orderInfo 이메일
        $orderInfo['orderEmail'] = $order['orderEmail'];

        //간편결제 관련 데이터 설정
        if ($orderInfo['fintechData']) {
            $order['fintechData'] = $orderInfo['fintechData'];
        }

        $order['multiShippingFl'] = $orderInfo['multiShippingFl'];
        if (Session::has('trackingKey')) {
            $order['trackingKey'] = Session::get('trackingKey');
        } else {
            $order['trackingKey'] = $orderInfo['trackingKey'];
        }

        // 채널타입 데이터 설정
        $orderInfoService = \App::getInstance(OrderInfoService::class);
        $order['channelType'] = $orderInfoService->getChannelType($orderInfo);

        // 최초결제 결제히스토리 저장
        $history = [
            'orderNo' => $this->orderNo,// 주문번호
            'type' => 'fs', //타입 (setOrderProcessLog의 payHistoryType 참조)
            'settlePrice' => $order['settlePrice'],// 실결제금액
            'totalGoodsPrice' => $order['totalGoodsPrice'],// 상품판매금액
            'totalDeliveryCharge' => $order['totalDeliveryCharge'],// 배송비 (지역별배송비 포함)
            'totalDeliveryInsuranceFee' => $order['totalDeliveryInsuranceFee'],// 해외배송보험료
            'totalGoodsDcPrice' => $order['totalGoodsDcPrice'],// 상품할인
            'totalMemberDcPrice' => $order['totalMemberDcPrice'],// 회원추가할인(상품)
            'totalMemberOverlapDcPrice' => $order['totalMemberOverlapDcPrice'],// 회원중복할인(상품)
            'totalMemberDeliveryDcPrice' => $order['totalMemberDeliveryDcPrice'],// 회원할인(배송비)
            'totalCouponGoodsDcPrice' => $order['totalCouponGoodsDcPrice'],// 쿠폰할인(상품)
            'totalCouponOrderDcPrice' => $order['totalCouponOrderDcPrice'],// 쿠폰할인(주문)
            'totalCouponDeliveryDcPrice' => $order['totalCouponDeliveryDcPrice'],// 쿠폰할인(배송비)
            'useDeposit' => $order['useDeposit'],// 예치금 useDeposit
            'useMileage' => $order['useMileage'],// 마일리지 useMileage
            'totalMileage' => $order['totalMileage'],// 총적립금액 totalMileage
            'memo' => '', //설명
        ];
        // 마이앱 사용에 따른 분기 처리
        if ($this->useMyapp) {
            $history['totalMyappDcPrice'] = $order['totalMyappDcPrice'];// 마이앱할인(상품)
        }

        // 주문쿠폰 정보
        $couponInfo = $goodsCouponInfo;
        $goodsPriceArr = [
            'goodsPriceSum'      => $order['totalSumGoodsPrice']['goodsPrice'],
            'optionPriceSum'     => $order['totalSumGoodsPrice']['optionPrice'],
            'optionTextPriceSum' => $order['totalSumGoodsPrice']['optionTextPrice'],
            'addGoodsPriceSum'   => $order['totalSumGoodsPrice']['addGoodsPrice'],
        ];
        if (empty($orderInfo['couponApplyOrderNo']) === false) {
            $orderCouponNos = explode(INT_DIVISION, $orderInfo['couponApplyOrderNo']);
            $coupon = \App::load('\\Component\\Coupon\\Coupon');

            foreach ($orderCouponNos as $orderCouponNo) {
                if ($orderCouponNo) { // 적용쿠폰번호가 있을 경우 DB 삽입
                    // 장바구니에 사용된 회원쿠폰의 정율도 정액으로 계산된 금액
                    $realOrderCouponPriceData = $coupon->getMemberCouponPrice($goodsPriceArr, $orderCouponNo);
                    if ($realOrderCouponPriceData['memberCouponAlertMsg'][$orderCouponNo] == 'LIMIT_MIN_PRICE') {
                        // @todo 'LIMIT_MIN_PRICE' 일때 구매금액 제한에 걸려 사용 못하는 쿠폰 처리
                        // @todo 적용된 쿠폰 제거?
                        // @todo 수량 변경 시 구매금액 제한에 걸림
                        true;
                    }
                    $arrTmp = $coupon->getMemberCouponInfo($orderCouponNo, 'c.couponUseType, c.couponNm, c.couponUseType, mc.memberCouponStartDate, mc.memberCouponEndDate');
                    $orderCouponInfo = [
                        'orderNo' => $this->orderNo,
                        'orderCd' => '',
                        'goodsNo' => '',
                        'memberCouponNo' => $orderCouponNo,
                        'expireSdt' => $arrTmp['memberCouponStartDate'],
                        'expireEdt' => $arrTmp['memberCouponEndDate'],
                        'couponNm' => $arrTmp['couponNm'],
                        'couponUseType' => $arrTmp['couponUseType'],
                    ];

                    // 주문할인 쿠폰 금액 적용
                    if ($order['totalCouponOrderDcPrice'] > 0 && $realOrderCouponPriceData['memberCouponSalePrice'][$orderCouponNo] > 0) {
                        if ($order['totalCouponOrderDcPrice'] < $realOrderCouponPriceData['memberCouponSalePrice'][$orderCouponNo]) {
                            $orderCouponInfo['couponPrice'] = $order['totalCouponOrderDcPrice'];
                        } else {
                            $orderCouponInfo['couponPrice'] = array_shift($realOrderCouponPriceData['memberCouponSalePrice']);
                        }
                    }

                    // 배송비 쿠폰 금액 적용
                    if ($order['totalCouponDeliveryDcPrice'] > 0 && $realOrderCouponPriceData['memberCouponDeliveryPrice'][$orderCouponNo] > 0) {
                        if ($order['totalCouponDeliveryDcPrice'] < $realOrderCouponPriceData['memberCouponDeliveryPrice'][$orderCouponNo]) {
                            $orderCouponInfo['couponPrice'] = $order['totalCouponDeliveryDcPrice'];
                        } else {
                            $orderCouponInfo['couponPrice'] = array_shift($realOrderCouponPriceData['memberCouponDeliveryPrice']);
                        }
                    }

                    // 마일리지 적립 쿠폰 금액 적용
                    if ($order['totalCouponOrderMileage'] > 0 && $realOrderCouponPriceData['memberCouponAddMileage'][$orderCouponNo] > 0) {
                        if ($order['totalCouponOrderMileage'] < $realOrderCouponPriceData['memberCouponAddMileage'][$orderCouponNo]) {
                            $orderCouponInfo['couponMileage'] = $order['totalCouponOrderMileage'];
                        } else {
                            $orderCouponInfo['couponMileage'] = array_shift($realOrderCouponPriceData['memberCouponAddMileage']);
                        }
                    }

                    array_push($couponInfo, $orderCouponInfo);
                }
            }
        }

        $taxPrice['taxSupplyPrice'] = $taxSupplyPrice;
        $taxPrice['taxVatPrice'] = $taxVatPrice;
        $taxPrice['taxFreePrice'] = $taxFreePrice;

        if (empty($couponInfo) === true) {
            $couponInfo = 'empty';
        }

        return [$orderInfo, $order, $memberData, $deliveryInfo, $aCartData, $history, $couponInfo, $taxPrice];
    }

    /**
     * getOrderAddFieldSaveData
     *
     * @param $postAddField
     *
     * @return mixed
     * @throws Exception
     * @author su
     */
    public function getOrderAddFieldSaveData($postAddField)
    {
        // 설정된 주문추가정보의 고유번호, 필수여부, 노출유형, 노출유형설정
        $getOrderAddFieldCheckField = $this->getOrderAddFieldCheckField();
        // 설정된 주문추가정보의 고유번호를 key 로 array 생성
        $checkArr = [];
        foreach ($getOrderAddFieldCheckField as $checkKey => $checkVal) {
            $checkArr[$checkVal['orderAddFieldNo']] = $getOrderAddFieldCheckField[$checkKey];
        }
        // 주문하기에서 입력한 추가정보 데이터 가공
        foreach ($postAddField as $addFieldKey => $addFieldVal) {
            // 설정된 주문추가정보의 필수여부로 주문하기에서 넘어온 추가정보의 필수 체크
            if ($checkArr[$addFieldVal['no']]['orderAddFieldRequired'] == 'y') {
                if ($addFieldVal['type'] == 'checkbox') {
                    if ($addFieldVal['process'] == 'goods') {
                        $checkGoodsNumber = count($addFieldVal['goodsNm']);
                    } else {
                        $checkGoodsNumber = 1;
                    }

                    if (count($addFieldVal['data']) < $checkGoodsNumber) { // 공통한번, 상품별에 상관 없이 checked 를 하지 않으면 data가 안넘어옴
                        throw new Exception(sprintf($addFieldVal['name'] . '%s', __('은 필수 항목입니다.')));
                    }
                } else {
                    if(($addFieldVal['pccc'] == 'y' && $addFieldKey == 1) || $addFieldKey > 1) { // 모아컴즈 HD : 20220908 : 나중에 입력하기 일경우 체크 안되게 처리
                        if (!$addFieldVal['data']) {
                            throw new Exception(sprintf($addFieldVal['name'] . '%s', __('은 필수 항목입니다.')));
                        }
                    }
                }
            }
            // 설정된 주문추가정보의 노출유형이 text 이고 암호화, 마스킹 처리에 따른 값 저장
            if ($checkArr[$addFieldVal['no']]['orderAddFieldType'] == 'text') {
                $options = json_decode($checkArr[$addFieldVal['no']]['orderAddFieldOption'], true);
                if ($options['encryptor'] == 'y') {
                    $postAddField[$addFieldKey]['encryptor'] = 'y';
                }
                if ($options['password'] == 'y') {
                    $postAddField[$addFieldKey]['password'] = 'y';
                }
            }
            // 입력 방법이 공통한번, 상품별 입력에 따른 데이터 가공
            if ($addFieldVal['process'] == 'goods') {
                // 상품별은 data 안에 상품명을 key로 한 데이터
                foreach ($addFieldVal['data'] as $addDataKey => $addDataVal) {
                    if ($addFieldVal['type'] == 'checkbox') { // 체크박스는 , 구분하여 값 저장
                        $addVal = implode(', ', $addDataVal);
                    } else {
                        $addVal = $addDataVal;
                    }
                    $addVal = htmlentities($addVal, ENT_QUOTES);
                    $addVal = stripslashes($addVal); // 역슬래시 제거
                    $addVal = trim(preg_replace('/(\r\n)|\n|\r/', '<br/>', $addVal));
                    if ($addFieldVal['type'] == 'text' && $postAddField[$addFieldKey]['encryptor'] == 'y') { // 암호화 저장
                        if (($postAddField[$addFieldKey]['password'] == 'y') && !preg_match("/^[A-Za-z0-9]*$/", $addVal)) { // 마스킹은 영문, 숫자만 가능
                            throw new Exception(sprintf($addFieldVal['name'] . '%s', __('은 영문, 숫자만 가능합니다.')));
                        }
                        if ($addVal) {
                            $addVal = Encryptor::encrypt($addVal);
                        }
                    }
                    $postAddField[$addFieldKey]['data'][$addDataKey] = $addVal;
                    if (!$postAddField[$addFieldKey]['data'][$addDataKey]) {
                        unset($postAddField[$addFieldKey]['data'][$addDataKey]);
                    }
                }
            } else {
                if ($addFieldVal['type'] == 'checkbox') {
                    $addVal = implode(', ', $addFieldVal['data']); // 체크박스는 , 구분하여 값 저장
                } else {
                    $addVal = $addFieldVal['data'];
                }
                $addVal = htmlentities($addVal, ENT_QUOTES);
                $addVal = stripslashes($addVal); // 역슬래시 제거
                $addVal = trim(preg_replace('/(\r\n)|\n|\r/', '<br/>', $addVal));
                if ($addFieldVal['type'] == 'text' && $postAddField[$addFieldKey]['encryptor'] == 'y') { // 암호화 저장
                    if (($postAddField[$addFieldKey]['password'] == 'y') && !preg_match("/^[A-Za-z0-9]*$/", $addVal)) { // 마스킹은 영문, 숫자만 가능
                        throw new Exception(sprintf($addFieldVal['name'] . '%s', __('은 영문, 숫자만 가능합니다.')));
                    }
                    if ($addVal) {
                        $addVal = Encryptor::encrypt($addVal);
                    }
                }
                $postAddField[$addFieldKey]['data'] = $addVal;
            }
            if (!$postAddField[$addFieldKey]['data']) {
                unset($postAddField[$addFieldKey]);
            }
        }

        return $postAddField;
    }

}