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
namespace Component\Order;

use App;
use Component\Godo\NaverPayAPI;
use Component\Naver\NaverPay;
use Component\Database\DBTableField;
use Component\Deposit\Deposit;
use Component\Mileage\Mileage;
use Component\Cart\CartAdmin;
use Component\Delivery\OverseasDelivery;
use Exception;
use Framework\Utility\ArrayUtils;
use Framework\Utility\NumberUtils;
use Globals;
use Session;
use Component\Member\Manager;
use Component\Order\OrderSalesStatistics;
use Component\Sms\Code;

/**
 * 주문 재계산 class
 *
 * @author su
 */
class ReOrderCalculation extends \Bundle\Component\Order\ReOrderCalculation
{
    /*
 *
 * 상품상세 최초결제정보 노출
 * @param array $data 주문정보
 *
 * @return array $viewPriceArr 주문 결제정보
 */
    public function getOrderViewPriceInfo($data)
    {
        $viewPriceArr = [];
        //클레임 처리된 주문정보가 있다면 최초 주문건은 original 데이터를 가져온다.
        $originalData = $this->getOrderOriginalData($data['orderNo'], ['order', 'orderDelivery']);
        if ($originalData['orderDelivery']['sno']) {
            $totalDeliveryPolicyCharge = $originalData['orderDelivery']['deliveryPolicyCharge'];
            $totalDeliveryAreaCharge = $originalData['orderDelivery']['deliveryAreaCharge'];
        } else {
            $totalDeliveryPolicyCharge = array_sum(array_column($originalData['orderDelivery'], 'deliveryPolicyCharge'));
            $totalDeliveryAreaCharge = array_sum(array_column($originalData['orderDelivery'], 'deliveryAreaCharge'));
        }

        $viewPriceArr = [
            'totalGoodsPrice' => $originalData['order']['totalGoodsPrice'], //상품판매금액
            'totalDeliveryCharge' => $originalData['order']['totalDeliveryCharge'], //총 배송비
            'totalDeliveryPolicyCharge' => $totalDeliveryPolicyCharge, //배송비
            'totalDeliveryAreaCharge' => $totalDeliveryAreaCharge, //지역별 배송비
            'totalGoodsDcPrice' => $originalData['order']['totalGoodsDcPrice'], //총 상품할인
            'totalMemberDcPrice' => $originalData['order']['totalMemberDcPrice'], //총 회원할인
            'totalMemberOverlapDcPrice' => $originalData['order']['totalMemberOverlapDcPrice'], //총 회원중복할인
            'totalCouponOrderDcPrice' => $originalData['order']['totalCouponOrderDcPrice'], //총 주문쿠폰할인
            'totalCouponGoodsDcPrice' => $originalData['order']['totalCouponGoodsDcPrice'], //총 상품쿠폰할인
            'totalCouponDeliveryDcPrice' => $originalData['order']['totalCouponDeliveryDcPrice'], //총 배송쿠폰할인
            'totalMemberDeliveryDcPrice' => $originalData['order']['totalMemberDeliveryDcPrice'], //총 회원배송할인
            'totalEnuriDcPrice' => $originalData['order']['totalEnuriDcPrice'], //총 운영자 추가 할인
            'useDeposit' => $originalData['order']['useDeposit'], //총 예치금 금액
            'useMileage' => $originalData['order']['useMileage'], //총 마일리지 금액
            'totalDeliveryInsuranceFee' => $originalData['order']['totalDeliveryInsuranceFee'], //해외배송 보험료
            'settlePrice' => $originalData['order']['settlePrice'], //실 결제금액
            'overseasSettlePrice' => $originalData['order']['overseasSettlePrice'], //승인금액
            'totalMileage' => $originalData['order']['totalMileage'], //총 적립금액
            'totalGoodsMileage' => $originalData['order']['totalGoodsMileage'],
            'totalMemberMileage' => $originalData['order']['totalMemberMileage'],
            'totalCouponOrderMileage' => $originalData['order']['totalCouponOrderMileage'],
            'mileageGiveExclude' => $originalData['order']['mileageGiveExclude'],
        ];

        //총 마이앱 할인
        if ($this->myappUseFl) {
            $viewPriceArr['totalMyappDcPrice'] = $originalData['order']['totalMyappDcPrice'];
        }

        if ($data['orderChannelFl'] === 'naverpay') {
            $viewPriceArr['checkoutData'] = json_decode($originalData['order']['checkoutData'], true);
        }

        return $viewPriceArr;
    }

    /**
     * getSelectOrderGoodsCancelData
     * 입금 전 부분 취소 시 취소되는 상품의 취소 예정 금액 계산
     * @param array $orderNo 취소할 주문 고유번호
     * @param array $arrOrderGoods ['sno'] 취소할 주문상품 고유번호
     * @param array $arrOrderGoods ['sno']['cnt'] 취소할 주문상품 수량
     *
     * @return array $cancelData 반환할 주문 상품 정보
     */
    public function getSelectOrderGoodsCancelData($orderNo, $arrOrderGoods)
    {
        // 반환할 주문 상품 정보
        $cancelData = [];
        $cancelOrderGoodsSno = array_keys($arrOrderGoods);

        // 취소 상품의 주문 정보
        $orderAdmin = App::load(\Component\Order\OrderAdmin::class);
        $orderGoodsData = $orderAdmin->getOrderGoodsData($orderNo, $cancelOrderGoodsSno);
        $orderDeliverySno = '';
        foreach ($orderGoodsData as $scmNo => $dataVal) {
            foreach ($dataVal as $goodsData) {
                // 상품 1개의 금액 (판가+옵가+텍옵)
                $goodsPrice = $goodsData['goodsPrice'] + $goodsData['optionPrice'] + $goodsData['optionTextPrice'];

                // 취소 상품 금액 (상품금액에 취소 수량 *)
                $cancelData['cancelGoodsPrice'][$goodsData['sno']] = $goodsPrice * $arrOrderGoods[$goodsData['sno']];

                // 모아컴즈 HD : 20221024 : 취소 관세 금액 (관세금액에 취소 수량 *)
                $cancelData['cancelGoodDutyPrice'][$goodsData['sno']] = $goodsData['goodsDuty'] * $arrOrderGoods[$goodsData['sno']];

                // 취소 상품 할인 금액 (상품할인에 취소 수량 *)
                $cancelData['cancelGoodsDcPrice'][$goodsData['sno']] = gd_number_figure($goodsData['goodsDcPrice'] * ($arrOrderGoods[$goodsData['sno']] / $goodsData['goodsCnt']), $this->truncPolicy['unitPrecision'], $this->truncPolicy['unitRound']);

                // 취소 상품 에누리 금액 (상품 에누리에 취소 수량 *)
                $cancelData['cancelGoodsEnuriPrice'][$goodsData['sno']] = gd_number_figure($goodsData['enuri'] * ($arrOrderGoods[$goodsData['sno']] / $goodsData['goodsCnt']), $this->truncPolicy['unitPrecision'], $this->truncPolicy['unitRound']);

                // 취소 회원 추가 할인 금액 (회원할인에 취소 수량 *)
                $cancelData['cancelMemberDcPrice'][$goodsData['sno']] = gd_number_figure($goodsData['memberDcPrice'] * ($arrOrderGoods[$goodsData['sno']] / $goodsData['goodsCnt']), $this->memberGroupPolicy['unitPrecision'], $this->memberGroupPolicy['unitRound']);

                // 취소 회원 중복 할인 금액 (회원할인에 취소 수량 *)
                $cancelData['cancelMemberOverlapDcPrice'][$goodsData['sno']] = gd_number_figure($goodsData['memberOverlapDcPrice'] * ($arrOrderGoods[$goodsData['sno']] / $goodsData['goodsCnt']), $this->memberGroupPolicy['unitPrecision'], $this->memberGroupPolicy['unitRound']);

                // 취소 상품 쿠폰 할인 금액 (상품쿠폰에 취소 수량 *)
                $cancelData['cancelGoodsCouponDcPrice'][$goodsData['sno']] = gd_number_figure($goodsData['couponGoodsDcPrice'] * ($arrOrderGoods[$goodsData['sno']] / $goodsData['goodsCnt']), $this->couponTruncPolicy['unitPrecision'], $this->couponTruncPolicy['unitRound']);

                // 취소 마이앱 할인 금액 (마이앱할인에 취소 수량 *)
                if ($this->myappUseFl) {
                    $cancelData['cancelMyappDcPrice'][$goodsData['sno']] = gd_number_figure($goodsData['myappDcPrice'] * ($arrOrderGoods[$goodsData['sno']] / $goodsData['goodsCnt']), $this->truncPolicy['unitPrecision'], $this->truncPolicy['unitRound']);
                }

                if ($goodsData['goodsDeliveryCollectFl'] == 'pre') {// 선불만 처리
                    $cancelData['totalCancelDelivery'][$goodsData['sno']] = $goodsData['orderDeliverySno'];
                    if ($orderDeliverySno != $goodsData['orderDeliverySno']) {
                        // 노출 이름을 $goodsData['goodsNm'] or $goodsData['deliveryMethod']
                        $cancelData['totalCancelDeliveryGoodsName'][$goodsData['orderDeliverySno']] = $goodsData['goodsNm'];// 취소상품의 배송비 조건에 따른 이름
                        $cancelData['totalCancelDeliveryPrice'][$goodsData['orderDeliverySno']] = $goodsData['deliveryPolicyCharge'];// 배송비 금액
                        $cancelData['totalCancelAreaDeliveryPrice'][$goodsData['orderDeliverySno']] = $goodsData['deliveryAreaCharge'];// 지역별 배송비 금액
                        $cancelData['totalCancelOverseaDeliveryPrice'][$goodsData['orderDeliverySno']] = $goodsData['deliveryInsuranceFee'];// 해외 배송비 보험료 금액
                        $deliveryPrice = $goodsData['deliveryPolicyCharge'] + $goodsData['deliveryAreaCharge'] + $goodsData['deliveryInsuranceFee'];
                        $cancelData['totalCancelDeliveryMemberDcPrice'][$goodsData['orderDeliverySno']] = $goodsData['divisionMemberDeliveryDcPrice'];// 취소 회원 배송비 무료 가능 금액
                        $cancelData['totalCancelDeliveryPriceSum'][$goodsData['orderDeliverySno']] = $deliveryPrice;// 배송비 합
                    }
                    $orderDeliverySno = $goodsData['orderDeliverySno'];
                }
            }
        }
        $cancelData['cancelGoodsPriceSum'] = array_sum($cancelData['cancelGoodsPrice']);//취소 상품 금액 합
        $cancelData['cancelGoodDutyPriceSum'] = array_sum($cancelData['cancelGoodDutyPrice']);// 모아컴즈 HD : 20221024 : 취소 관세 금액 합
        $cancelData['cancelGoodsDcPriceSum'] = array_sum($cancelData['cancelGoodsDcPrice']);//취소 상품 할인 합
        $cancelData['cancelGoodsEnuriPriceSum'] = array_sum($cancelData['cancelGoodsEnuriPrice']);//취소 상품 에누리 합
        $cancelData['cancelMemberDcPriceSum'] = array_sum($cancelData['cancelMemberDcPrice']);//취소 회원 추가 할인 합
        $cancelData['cancelMemberOverlapDcPriceSum'] = array_sum($cancelData['cancelMemberOverlapDcPrice']);//취소 회원 중복 할인 합
        $cancelData['cancelGoodsCouponDcPriceSum'] = array_sum($cancelData['cancelGoodsCouponDcPrice']);//취소 상품 쿠폰 할인 합

        if ($this->myappUseFl) {
            $cancelData['cancelMyappDcPriceSum'] = array_sum($cancelData['cancelMyappDcPrice']);//취소 상품 마이앱 할인 합
        }

        // 취소 상품혜택 할인 합
        $cancelData['totalCancelGoodsDcPriceSum'] = $cancelData['cancelGoodsDcPriceSum'] + $cancelData['cancelGoodsEnuriPriceSum'] + $cancelData['cancelMemberDcPriceSum'] + $cancelData['cancelMemberOverlapDcPriceSum'] + $cancelData['cancelGoodsCouponDcPriceSum'];
        if ($this->myappUseFl) {
            $cancelData['totalCancelGoodsDcPriceSum'] += $cancelData['cancelMyappDcPriceSum'];
        }

        // 주문 정보의 데이터
        $orderData = $this->getOrderData($orderNo);
        $cancelData['totalCancelOrderCouponDcPrice'] = $orderData['totalCouponOrderDcPrice'];// 취소 주문 쿠폰 가능 금액
        $cancelData['totalCancelDeliveryCouponDcPrice'] = $orderData['totalCouponDeliveryDcPrice'];// 취소 배송비 쿠폰 가능 금액
        $cancelData['totalCancelDeliveryMemberDcPrice'] = gd_isset(array_sum($cancelData['totalCancelDeliveryMemberDcPrice']), 0);// 취소 회원 배송비 무료 가능 금액

        // 조정 가능 배송비 합
        $cancelData['totalCancelDeliveryPriceFirst'] = array_sum($cancelData['totalCancelDeliveryPriceSum']);

        // 취소 배송비 할인혜택 가능 금액 합
        $cancelData['totalCancelDeliveryDcPrice'] = $cancelData['totalCancelDeliveryCouponDcPrice'] + $cancelData['totalCancelDeliveryMemberDcPrice'];

        $cancelData['totalCancelDepositPrice'] = $orderData['useDeposit'];// 취소 예치금 가능 금액
        $cancelData['totalCancelMileagePrice'] = $orderData['useMileage'];// 취소 마일리지 가능 금액

        // 기본 상품 취소 금액 (취소 상품금액 + 취소 상품할인혜택금액)
        $cancelData['totalCancelGoods'] = $cancelData['cancelGoodsPriceSum'] - $cancelData['totalCancelGoodsDcPriceSum'];

        $cancelData['totalCancelDelivery'] = $cancelData['totalCancelDeliveryPriceFirst'] - $cancelData['totalCancelDeliveryDcPrice'];

        // 남은 결제 예정 금액 (결제 금액 - 기본 취소 금액)
        // 모아컴즈 HD : 20221024 : 관세 추가 하기
        $cancelData['totalSettlePrice'] = $orderData['settlePrice'] - $cancelData['totalCancelPrice'] - $cancelData['totalCancelDeliveryPriceFirst'] - $cancelData['totalCancelDepositPrice'] - $cancelData['totalCancelMileagePrice'];
        // 변경 전 결제 금액
        $cancelData['settlePrice'] = $orderData['settlePrice'];

        return $cancelData;
    }


}