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
use Component\Bankda\BankdaOrder;
use Component\Database\DBTableField;
use Component\Delivery\Delivery;
use Component\Deposit\Deposit;
use Component\Godo\MyGodoSmsServerApi;
use Component\Godo\NaverPayAPI;
use Component\Mail\MailMimeAuto;
use Component\Mall\Mall;
use Component\Member\Manager;
use Component\Mileage\Mileage;
use Component\Naver\NaverPay;
use Component\Sms\Code;
use Component\Validator\Validator;
use Exception;
use Framework\Debug\Exception\AlertBackException;
use Framework\Debug\Exception\Except;
use Framework\Debug\Exception\LayerNotReloadException;
use Framework\Debug\Exception\AlertRedirectException;
use Framework\StaticProxy\Proxy\UserFilePath;
use Framework\Utility\ArrayUtils;
use Framework\Utility\DateTimeUtils;
use Framework\Utility\NumberUtils;
use Framework\Utility\StringUtils;
use Globals;
use LogHandler;
use Request;
use Session;
use Vendor\Spreadsheet\Excel\Reader as SpreadsheetExcelReader;
use Component\Page\Page;

/**
 * 주문 class
 * 주문 관련 관리자 Class
 *
 * @package Bundle\Component\Order
 * @author  Jong-tae Ahn <qnibus@godo.co.kr>
 */
class OrderAdmin extends \Bundle\Component\Order\OrderAdmin
{
    /**
     * 관리자 주문 리스트
     * 반품/교환/환불 정보까지 한번에 가져올 수 있게 되어있다.
     *
     * @param string  $searchData   검색 데이타
     * @param string  $searchPeriod 기본 조회 기간
     * @param boolean $isUserHandle
     *
     * @return array 주문 리스트 정보
     */
    public function getOrderListForAdmin($searchData, $searchPeriod, $isUserHandle = false)
    {
        if(trim($searchData['orderAdminGridMode']) !== ''){
            //주문리스트 그리드 설정
            $orderAdminGrid = \App::load('\\Component\\Order\\OrderAdminGrid');
            $this->orderGridConfigList = $orderAdminGrid->getSelectOrderGridConfigList($searchData['orderAdminGridMode']);
        }

        // --- 검색 설정
        $this->_setSearch($searchData, $searchPeriod, $isUserHandle);

        // 주문번호별로 보기
        $isDisplayOrderGoods = ($this->search['view'] !== 'order');// view모드가 orderGoods & orderGoodsSimple이 아닌 경우 true
        $this->search['searchPeriod'] = gd_isset($searchData['searchPeriod']);

        // --- 페이지 기본설정
        gd_isset($searchData['page'], 1);
        gd_isset($searchData['pageNum'], 20);
        $page = \App::load('\\Component\\Page\\Page', $searchData['page'],0,0,$searchData['pageNum']);
        $page->setCache(true)->setUrl(\Request::getQueryString()); // 페이지당 리스트 수

        // 주문상태 정렬 예외 케이스 처리
        if ($searchData['sort'] == 'og.orderStatus asc') {
            $searchData['sort'] = 'case LEFT(og.orderStatus, 1) when \'o\' then \'01\' when \'p\' then \'02\' when \'g\' then \'03\' when \'d\' then \'04\' when \'s\' then \'05\' when \'e\' then \'06\' when \'b\' then \'07\' when \'r\' then \'08\' when \'c\' then \'09\' when \'f\' then \'10\' else \'11\' end';
        } elseif ($searchData['sort'] == 'og.orderStatus desc') {
            $searchData['sort'] = 'case LEFT(og.orderStatus, 1) when \'f\' then \'01\' when \'c\' then \'02\' when \'r\' then \'03\' when \'b\' then \'04\' when \'e\' then \'05\' when \'s\' then \'06\' when \'d\' then \'07\' when \'g\' then \'08\' when \'p\' then \'09\' when \'o\' then \'10\' else \'11\' end';
        }

        if($isDisplayOrderGoods){
            if(trim($searchData['sort']) !== ''){
                $orderSort = $searchData['sort'] . ', og.orderDeliverySno asc';
            }
            else {
                if($this->isUseMultiShipping === true){
                    $orderSort = $this->orderGoodsMultiShippingOrderBy;
                }
                else {
                    $orderSort = $this->orderGoodsOrderBy;
                }
            }
        }
        else {
            $orderSort = gd_isset($searchData['sort'], 'og.orderNo desc');
        }

        //상품준비중 리스트에서 묶음배송 정렬 기준
        if(preg_match("/packetCode/", $orderSort)){
            if(preg_match("/desc/", $orderSort)){
                $orderSort = "oi.packetCode desc, og.orderNo desc";
            }
            else {
                $orderSort = "oi.packetCode desc, og.orderNo asc";
            }
        }
        //복수배송지 사용시 배송지별 묶음
        if($this->isUseMultiShipping === true){
            if(!preg_match("/orderInfoCd/", $orderSort)){
                $orderSort = $orderSort . ", oi.orderInfoCd asc";
            }
        }

        $arrIncludeOh = [
            'handleMode',
            'beforeStatus',
            'refundMethod',
            'handleReason',
            'handleDetailReason',
            'regDt AS handleRegDt',
            'handleDt',
        ];
        $arrIncludeOi = [
            'orderName',
            'receiverName',
            'orderMemo',
            'orderCellPhone',
            'packetCode',
            'smsFl',
        ];


        $tmpField[] = ['oh.regDt AS handleRegDt'];
        $tmpField[] = DBTableField::setTableField('tableOrderHandle', $arrIncludeOh, null, 'oh');
        $tmpField[] = DBTableField::setTableField('tableOrderInfo', $arrIncludeOi, null, 'oi');
        $tmpField[] = ['oi.sno AS orderInfoSno'];

        // join 문
        $join[] = ' LEFT JOIN ' . DB_ORDER . ' o ON o.orderNo = og.orderNo ';
        $join[] = ' LEFT JOIN ' . DB_ORDER_HANDLE . ' oh ON og.handleSno = oh.sno AND og.orderNo = oh.orderNo ';
        $join[] = ' LEFT JOIN ' . DB_ORDER_DELIVERY . ' od ON og.orderDeliverySno = od.sno ';
        $join[] = ' LEFT JOIN ' . DB_ORDER_INFO . ' oi ON (og.orderNo = oi.orderNo)   
                    AND (CASE WHEN od.orderInfoSno > 0 THEN od.orderInfoSno = oi.sno ELSE oi.orderInfoCd = 1 END)';

        if(($this->search['key'] =='all' && empty($this->search['keyword']) === false)  || $this->search['key'] =='sm.companyNm' || strpos($orderSort, "sm.companyNm ") !== false || $this->multiSearchScmJoinFl) {
            $join[] = ' LEFT JOIN ' . DB_SCM_MANAGE . ' sm ON og.scmNo = sm.scmNo ';

        }

        if((($this->search['key'] =='all' && empty($this->search['keyword']) === false)  || $this->search['key'] =='pu.purchaseNm') && gd_is_plus_shop(PLUSSHOP_CODE_PURCHASE) === true && gd_is_provider() === false || $this->multiSearchPurchaseJoinFl) {
            $join[] = ' LEFT JOIN ' . DB_PURCHASE . ' pu ON og.purchaseNo = pu.purchaseNo ';
        }

        if(($this->search['key'] =='all' && empty($this->search['keyword']) === false) || $this->search['key'] =='m.nickNm' || $this->search['key'] =='m.memId' || ($this->search['memFl'] =='y' && empty($this->search['memberGroupNo']) === false ) || $this->multiSearchMemberJoinFl) {
            $join[] = ' LEFT JOIN ' . DB_MEMBER . ' m ON o.memNo = m.memNo AND m.memNo > 0 ';
        }

        //상품 브랜드 코드 검색
        if(empty($this->search['brandCd']) === false || empty($this->search['brandNoneFl'])=== false) {
            $join[] = ' LEFT JOIN ' . DB_GOODS . ' as g ON og.goodsNo = g.goodsNo ';
        }

        //택배 예약 상태에 따른 검색
        if ($this->search['invoiceReserveFl']) {
            $join[] = ' LEFT JOIN ' . DB_ORDER_GODO_POST . ' ogp ON ogp.invoiceNo = og.invoiceNo ';
        }

        // 쿠폰검색시만 join
        if ($this->search['couponNo'] > 0) {
            $join[] = ' LEFT JOIN ' . DB_ORDER_COUPON . ' oc ON o.orderNo = oc.orderNo ';
            $join[] = ' LEFT JOIN ' . DB_MEMBER_COUPON . ' mc ON mc.memberCouponNo = oc.memberCouponNo ';
        }

        // 반품/교환/환불신청 사용에 따른 리스트 별도 처리 (조건은 검색 메서드 참고)
        if ($isUserHandle) {

            $arrIncludeOuh = [
                'sno',
                'userHandleMode',
                'userHandleFl',
                'userHandleGoodsNo',
                'userHandleGoodsCnt',
                'userHandleReason',
                'userHandleDetailReason',
                'adminHandleReason',
            ];
            $tmpField[] = ['ouh.regDt AS userHandleRegDt','ouh.sno AS userHandleNo'];
            $tmpField[] = DBTableField::setTableField('tableOrderUserHandle', $arrIncludeOuh, null, 'ouh');
            $joinOrderStatusArray = $this->getExcludeOrderStatus($this->orderStatus, $this->statusUserClaimRequestCode);
            $join[] = ' LEFT JOIN ' . DB_ORDER_USER_HANDLE . ' ouh ON (og.userHandleSno = ouh.sno || (og.sno = ouh.userHandleGoodsNo && og.orderStatus IN (\'' . implode('\',\'', array_keys($joinOrderStatusArray)) . '\')))';
        }
        // @kookoo135 고객 클레임 신청 주문 제외
        if ($this->search['userHandleViewFl'] == 'y') {
            if (!$isDisplayOrderGoods) {
                $this->arrWhere[] = ' NOT EXISTS (SELECT 1 FROM ' . DB_ORDER_USER_HANDLE . ' WHERE o.orderNo = orderNo AND userHandleFl = \'r\')';
            } else {
                $this->arrWhere[] = ' NOT EXISTS (SELECT 1 FROM ' . DB_ORDER_USER_HANDLE . ' WHERE (og.userHandleSno = sno OR og.sno = userHandleGoodsNo) AND userHandleFl = \'r\')';
            }
        }

        // 상품º주문번호별 메모 검색시
        if($this->search['withAdminMemoFl'] == 'y'){
            $join[] = ' LEFT JOIN ' . DB_ADMIN_ORDER_GOODS_MEMO . ' aogm ON o.orderNo = aogm.orderNo ';
        }

        // 쿼리용 필드 합침
        $tmpKey = array_keys($tmpField);
        $arrField = [];
        foreach ($tmpKey as $key) {
            $arrField = array_merge($arrField, $tmpField[$key]);
        }
        unset($tmpField, $tmpKey);

        // 현 페이지 결과
        $this->db->strField = 'og.sno,og.orderNo,og.goodsNo,og.scmNo ,og.mallSno ,og.purchaseNo ,o.memNo, o.trackingKey, o.orderTypeFl, o.appOs, o.pushCode ,' . implode(', ', $arrField) . ',og.orderDeliverySno';
        // addGoods 필드 변경 처리 (goods와 동일해서)

        $this->db->strJoin = implode('', $join);
        $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere));
        $this->db->strOrder = $orderSort;
        if (!$isDisplayOrderGoods) {
            if($searchData['statusMode'] === 'o'){
                // 입금대기리스트 > 주문번호별 에서 '주문상품명' 을 입금대기 상태의 주문상품명만으로 노출시키기 위해 개수를 구함
                $this->db->strField .= ', SUM(IF(LEFT(og.orderStatus, 1)=\'o\', 1, 0)) AS noPay';
            }
            $this->db->strField .= ', o.regDt, SUM(IF(LEFT(og.orderStatus, 1)=\'o\' OR LEFT(og.orderStatus, 1)=\'p\' OR LEFT(og.orderStatus,1)=\'g\', 1, 0)) AS noDelivery';
            $this->db->strField .= ', SUM(IF(LEFT(og.orderStatus, 1)=\'d\' AND og.orderStatus != \'d2\', 1, 0)) AS deliverying';
            $this->db->strField .= ', SUM(IF(og.orderStatus=\'d2\' OR LEFT(og.orderStatus, 1)=\'s\', 1, 0)) AS deliveryed';
            $this->db->strField .= ', SUM(IF(LEFT(og.orderStatus, 1)=\'c\', 1, 0)) AS cancel';
            $this->db->strField .= ', SUM(IF(LEFT(og.orderStatus, 1)=\'e\', 1, 0)) AS exchange';
            $this->db->strField .= ', SUM(IF(LEFT(og.orderStatus, 1)=\'b\', 1, 0)) AS back';
            $this->db->strField .= ', SUM(IF(LEFT(og.orderStatus, 1)=\'r\', 1, 0)) AS refund';

            $this->db->strGroup = 'og.orderNo';
        } else if($this->search['withAdminMemoFl'] == 'y'){
            // 상품º주문번호별 메모 검색시
            $this->db->strGroup = 'og.sno';
        }

        gd_isset($searchData['useStrLimit'], true);
        if ($searchData['useStrLimit']) {
            $this->db->strLimit = $page->recode['start'] . ',' . $searchData['pageNum'];
        }

        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . DB_ORDER_GOODS . ' og ' . implode(' ', $query);
        $getData = $this->db->query_fetch($strSQL, $this->arrBind);

        // 검색 레코드 수
        $query['group'] = 'GROUP BY og.orderNo';
        unset($query['order']);
        if($page->hasRecodeCache('total') === false) {
            if (Manager::isProvider()) {
                // 검색된 주문의 개수
                $total = $this->db->query_fetch('SELECT COUNT(distinct(og.sno)) AS cnt FROM ' . DB_ORDER_GOODS . ' og ' . implode(' ', str_ireplace('limit ' . $page->recode['start'] . ',' . $searchData['pageNum'], '', $query)), $this->arrBind, true);

                // 검색된 주문 총 배송비 금액
                $priceDeliveryQuery = $query;
                if(trim($query['group']) !== ''){
                    $priceDeliveryQuery['group'] = $query['group'] . ', og.orderDeliverySno';
                }
                else {
                    $priceDeliveryQuery['group'] = 'GROUP BY og.orderNo, og.orderDeliverySno';
                }

                $providerPriceQueryArr = [];
                $providerPriceQueryArr[] = 'SELECT';
                $providerPriceQueryArr[] = '(od.realTaxSupplyDeliveryCharge + od.realTaxVatDeliveryCharge + od.realTaxFreeDeliveryCharge + od.divisionDeliveryUseDeposit + od.divisionDeliveryUseMileage) AS deliveryPrice';
                $providerPriceQueryArr[] = 'FROM ' . DB_ORDER_GOODS . ' og';
                $providerPriceQueryArr[] = implode(' ', str_ireplace('limit ' . $page->recode['start'] . ',' . $searchData['pageNum'], '', $priceDeliveryQuery));
                $providerPriceQuery = implode(' ', $providerPriceQueryArr);
                $providerTotalDeliveryPrice = $this->db->query_fetch($providerPriceQuery, $this->arrBind, true);
                if(count($total) > 0){
                    $total[0]['price'] += array_sum(array_column($providerTotalDeliveryPrice, 'deliveryPrice'));
                }

                // 검색된 주문 총 상품 금액
                $priceQuery = $query;
                if(trim($query['where']) !== ''){
                    $priceQuery['where'] = str_replace("WHERE ", "WHERE og.orderStatus != 'r3' AND ", $query['where']);
                }
                else {
                    $priceQuery['where'] = "WHERE og.orderStatus != 'r3'";
                }

                $providerPriceQueryArr = [];
                $providerPriceQueryArr[] = 'SELECT';
                $providerPriceQueryArr[] = 'SUM((og.goodsPrice + og.optionPrice + og.optionTextPrice) * og.goodsCnt) AS price';
                $providerPriceQueryArr[] = 'FROM ' . DB_ORDER_GOODS . ' og';
                $providerPriceQueryArr[] = implode(' ', str_ireplace('limit ' . $page->recode['start'] . ',' . $searchData['pageNum'], '', $priceQuery));
                $providerPriceQuery = implode(' ', $providerPriceQueryArr);
                $providerTotalPrice = $this->db->query_fetch($providerPriceQuery, $this->arrBind, true);

                if(count($total) > 0){
                    $total[0]['price'] += array_sum(array_column($providerTotalPrice, 'price'));
                }
            }
            else {
                $total = $this->db->query_fetch('SELECT (o.realTaxSupplyPrice + o.realTaxFreePrice + o.realTaxVatPrice) AS price, COUNT(distinct(og.sno)) AS cnt FROM ' . DB_ORDER_GOODS . ' og ' . implode(' ', str_ireplace('limit ' . $page->recode['start'] . ',' . $searchData['pageNum'], '', $query)), $this->arrBind, true);
            }

            $page->recode['totalPrice'] = array_sum(array_column($total, 'price'));
        }

        if ($isDisplayOrderGoods) {
            $ogSno = 'og.sno';
            $groupby = '';
            $page->recode['total'] = array_sum(array_column($total, 'cnt'));
            $this->search['deliveryFl'] = true;
        } else {
            $ogSno = 'og.orderNo';
            $groupby = ' GROUP BY og.orderNo';
            $page->recode['total'] = count($total);
        }

        // 주문상태에 따른 전체 갯수
        if($page->hasRecodeCache('amount') === false) {
            if (Manager::isProvider()) {
                if ($this->search['statusMode'] !== null) {
                    $total = $this->db->query_fetch('SELECT COUNT(' . $ogSno . ') as total FROM ' . DB_ORDER_GOODS . ' og WHERE og.scmNo=' . Session::get('manager.scmNo') . ' AND (og.orderStatus LIKE concat(\'' . $this->search['statusMode'] . '\',\'%\'))' . $groupby, null, true);
                } else {
                    $total = $this->db->query_fetch('SELECT COUNT(' . $ogSno . ') as total FROM ' . DB_ORDER_GOODS . ' og WHERE og.scmNo=' . Session::get('manager.scmNo') . ' AND LEFT(og.orderStatus, 1) NOT IN (\'o\', \'c\') AND og.orderStatus != \'' . $this->arrBind[1] . '\'' . $groupby, null, true);
                }
            } else {
                if ($this->search['statusMode'] !== null) {
                    $total = $this->db->query_fetch('SELECT COUNT(' . $ogSno . ') as total FROM ' . DB_ORDER_GOODS . ' og WHERE (og.orderStatus LIKE concat(\'' . $this->search['statusMode'] . '\',\'%\'))' . $groupby, null, true);
                } else if ($searchData['navTabs'] && $searchData['memNo']) { // CRM 주문관리 회원일련번호기준 갯수
                    $total = $this->db->query_fetch('SELECT COUNT(' . $ogSno . ') as total FROM ' . DB_ORDER_GOODS . ' og LEFT JOIN ' . DB_ORDER . ' o ON o.orderNo = og.orderNo WHERE o.memNo = ' . $searchData['memNo'] . ' AND (og.orderStatus != \'' . $this->arrBind[1] . '\') AND og.orderStatus != \'f1\'' . $groupby, null, true);
                } else {
                    $total = $this->db->query_fetch('SELECT COUNT(' . $ogSno . ') as total FROM ' . DB_ORDER_GOODS . ' og WHERE (og.orderStatus != \'' . $this->arrBind[1] . '\') AND og.orderStatus != \'f1\'' . $groupby, null, true);
                }
            }
        }

        // 주문상태/상품주분번호별 쿼리에 따른 전체갯수 처리
        if ($isDisplayOrderGoods) {
            $total = array_shift($total);
        } else {
            $total['total'] = count($total);
        }

        $page->recode['amount'] = $total['total'];

        $page->setPage(null,['totalPrice']);

        return $this->setOrderListForAdmin($getData, $isUserHandle, $isDisplayOrderGoods, true, $searchData['statusMode']);
    }

    /**
     * 쿼리한 데이터를 실제 리스트에서 사용할 수 있도록 가공 처리
     *
     * @param array $getData
     * @param boolean $isUserHandle
     * @param boolean $isDisplayOrderGoods
     * @param boolean $setInfoFl
     * @param string $searchStatusMode
     *
     * @return mixed
     * @author Jong-tae Ahn <qnibus@godo.co.kr>
     */
    public function setOrderListForAdmin($getData, $isUserHandle = false, $isDisplayOrderGoods = false, $setInfoFl = false, $searchStatusMode = '')
    {
        $delivery = new Delivery();
        $delivery->setDeliveryMethodCompanySno();
        $orderBasic = gd_policy('order.basic');
        if (($orderBasic['userHandleAdmFl'] == 'y' && $orderBasic['userHandleScmFl'] == 'y') === false) {
            unset($orderBasic['userHandleScmFl']);
        }

        //정보가 없을경우 다시 가져올수 있도록 수정
        if(empty($getData[0]['orderGoodsNm']) === true) $setInfoFl = true;
        if($setInfoFl) {
            // 사용 필드
            $arrIncludeOg = [
                'sno',
                'apiOrderGoodsNo',
                'commission',
                'goodsType',
                'orderCd',
                'userHandleSno',
                'handleSno',
                'orderStatus',
                'goodsNm',
                'goodsNmStandard',
                'goodsCnt',
                'goodsPrice',
                'optionPrice',
                'optionTextPrice',
                'addGoodsPrice',
                'divisionUseDeposit',
                'divisionUseMileage',
                'divisionCouponOrderDcPrice',
                'goodsDcPrice',
                'memberDcPrice',
                'memberOverlapDcPrice',
                'couponGoodsDcPrice',
                'goodsDeliveryCollectPrice',
                'goodsDeliveryCollectFl',
                'optionInfo',
                'optionTextInfo',
                'invoiceCompanySno',
                'invoiceNo',
                'addGoodsCnt',
                'paymentDt',
                'cancelDt',
                'timeSaleFl',
                'checkoutData',
                'og.regDt',
                'LEFT(og.orderStatus, 1) as statusMode',
                'deliveryMethodFl',
                'deliveryScheduleFl',
                'goodsCd',
                'taxVatGoodsPrice',
                'hscode',
                'brandCd',
                'goodsModelNo',
                'costPrice',
                'cancelDt',
                'goodsTaxInfo',
                'makerNm',
                'deliveryDt',
                'deliveryCompleteDt',
                'goodsDutySum', // 모아컴즈 HD : 20221007 : 주문상품 관세
            ];

            $arrIncludeO = [
                'orderNo',
                'apiOrderNo',
                'mallSno',
                'orderGoodsNm',
                'orderGoodsNmStandard',
                'orderGoodsCnt',
                'settlePrice',
                'totalGoodsPrice',
                'settleKind',
                'receiptFl',
                'bankSender',
                'bankAccount',
                'escrowDeliveryFl',
                'orderTypeFl',
                'appOs',
                'pushCode',
                'orderChannelFl',
                'firstSaleFl',
                //'adminMemo',
                'o.memNo AS memNoCheck',
                'LEFT(o.orderStatus, 1) as totalStatus',
                'totalDeliveryCharge',
                'useMileage',
                'useDeposit',
                'totalGoodsDcPrice',
                'totalMemberDcPrice',
                'totalMemberOverlapDcPrice',
                'totalCouponGoodsDcPrice',
                'totalCouponOrderDcPrice',
                'totalMemberDeliveryDcPrice',
                'totalCouponDeliveryDcPrice',
                'totalEnuriDcPrice',
                'currencyPolicy',
                'exchangeRatePolicy',
                'useMileage',
                'useDeposit',
                'multiShippingFl',
                'realTaxSupplyPrice',
                'realTaxVatPrice',
                'realTaxFreePrice',
                'checkoutData',
                'totalGoodsDuty',// 모아컴즈 HD : 20221007 : 충 관세
            ];

            // 마이앱 사용에 따른 분기 처리
            if ($this->useMyapp) {
                array_push($arrIncludeO, 'totalMyappDcPrice');
            }

            //주문상품정보
            $strField = implode(",",$arrIncludeOg);
            $strSQL = 'SELECT ' . $strField . ' FROM ' . DB_ORDER_GOODS . ' og  WHERE sno IN (' . (empty($getData) === false ? implode(',', array_unique(array_column($getData, 'sno'))) : '""') . ')'.gd_isset($strGroup,"");
            $tmpOrderGoodsData = $this->db->query_fetch($strSQL, null);
            $orderGoodsData = array_combine(array_column($tmpOrderGoodsData, 'sno'), $tmpOrderGoodsData);

            //주문정보
            $strSQL = 'SELECT ' . implode(",",$arrIncludeO) . ' FROM ' . DB_ORDER . ' o  WHERE o.orderNo IN ("' . implode('","', array_unique(array_column($getData, 'orderNo'))) . '")';
            $tmpOrderData = $this->db->query_fetch($strSQL, null);
            $orderData = array_combine(array_column($tmpOrderData, 'orderNo'), $tmpOrderData);

            //상품정보
            $strField = "g.goodsNo,g.imagePath,g.imageStorage,g.stockFl, IF(gi.goodsImageStorage = 'obs', gi.imageUrl, gi.imageName) as imageName, gi.goodsImageStorage";
            $strSQL = 'SELECT ' . $strField . ' FROM ' . DB_GOODS . ' g LEFT JOIN ' . DB_GOODS_IMAGE . ' gi ON gi.goodsNo = g.goodsNo AND gi.imageKind = \'list\' WHERE g.goodsNo IN (' . (empty($getData) === false ? implode(',', array_unique(array_column($getData, 'goodsNo'))) : '""') . ')';
            $tmpGoodsData = $this->db->query_fetch($strSQL, null);
            $goodsData = array_combine(array_column($tmpGoodsData, 'goodsNo'), $tmpGoodsData);

            //추가상품 정보
            $strField = "addGoodsNo,ag.imagePath AS addImagePath, ag.imageStorage AS addImageStorage, ag.imageNm AS addImageName";
            $strSQL = 'SELECT ' . $strField . ' FROM ' . DB_ADD_GOODS . ' ag  WHERE addGoodsNo IN (' . (empty($getData) === false ? implode(',', array_unique(array_column($getData, 'goodsNo'))) : '""') . ')';
            $tmpAddGoodsData = $this->db->query_fetch($strSQL, null);
            $addGoodsData = array_combine(array_column($tmpAddGoodsData, 'addGoodsNo'), $tmpAddGoodsData);

            //공급사 정보
            $strScmSQL = 'SELECT scmNo,companyNm FROM ' . DB_SCM_MANAGE . ' g  WHERE scmNo IN (' . (empty($getData) === false ? implode(',', array_unique(array_column($getData, 'scmNo'))) : '""') . ')';
            $tmpScmData = $this->db->query_fetch($strScmSQL);
            $scmData = array_combine(array_column($tmpScmData, 'scmNo'), array_column($tmpScmData, 'companyNm'));

            //몰정보
            $strMallSQL = 'SELECT domainFl,mallName,sno FROM ' . DB_MALL . ' mm  WHERE sno IN (' . (empty($getData) === false ? implode(',', array_unique(array_column($getData, 'mallSno'))) : '""') . ')';
            $tmpMallData = $this->db->query_fetch($strMallSQL);
            $mallData = array_combine(array_column($tmpMallData, 'sno'), $tmpMallData);

            //매입처 정보
            if (gd_is_provider() === false && gd_is_plus_shop(PLUSSHOP_CODE_PURCHASE) === true) {
                $strPurchaseSQL = 'SELECT purchaseNo,purchaseNm FROM ' . DB_PURCHASE . ' g  WHERE delFl = "n" AND purchaseNo IN (' . (empty($getData) === false ? implode(',', array_unique(array_column($getData, 'purchaseNo'))) : '""') . ')';
                $tmpPurchaseData = $this->db->query_fetch($strPurchaseSQL);
                $purchaseData = array_combine(array_column($tmpPurchaseData, 'purchaseNo'), array_column($tmpPurchaseData, 'purchaseNm'));
            }

            //회원정보
            $strField = "memId,nickNm,groupSno,cellPhone,memNo as memNoUnique,cellPhone,groupNm";
            $strSQL = 'SELECT ' . $strField . ' FROM ' . DB_MEMBER . ' m LEFT JOIN ' . DB_MEMBER_GROUP . ' mg ON  m.groupSno = mg.sno  WHERE m.memNo > 0 AND m.memNo IN (' . (empty($getData) === false ? implode(',', array_unique(array_column($getData, 'memNo'))) : '""') . ')';
            $tmpMemberData = $this->db->query_fetch($strSQL, null);
            $memberData = array_combine(array_column($tmpMemberData, 'memNoUnique'), $tmpMemberData);

            //배송정보
            $strField = "sno,deliverySno,deliveryCharge,deliveryPolicyCharge,deliveryAreaCharge,deliveryMethod,divisionDeliveryUseMileage,divisionDeliveryUseDeposit,scmNo,orderInfoSno,realTaxSupplyDeliveryCharge,realTaxVatDeliveryCharge,realTaxFreeDeliveryCharge";
            $strSQL = 'SELECT ' . $strField . ' FROM ' . DB_ORDER_DELIVERY . ' od WHERE od.sno IN (' . (empty($getData) === false ? implode(',', array_unique(array_column($getData, 'orderDeliverySno'))) : '""') . ')';
            $tmpDeliaveryData = $this->db->query_fetch($strSQL, null);
            $deliveryData = array_combine(array_column($tmpDeliaveryData, 'sno'), $tmpDeliaveryData);

            //주문정보 - 배송정보 - 수령자정보
            $strField = "sno, receiverName, receiverZonecode, receiverZipcode, receiverAddress, receiverAddressSub, orderInfoCd, orderNo, orderMemo";
            $infoWhere = '';
            if (Manager::isProvider()) {
                if($isDisplayOrderGoods){
                    //상품주문번호별
                    $infoWhere = ' AND sno IN ("' . implode('","', array_unique(array_column($getData, 'orderInfoSno'))) . '") ';
                }
                else {
                    //주문번호별
                    $strSQL = 'SELECT orderInfoSno, orderNo FROM ' . DB_ORDER_DELIVERY . ' WHERE scmNo = '.Session::get('manager.scmNo').' AND orderNo IN ("' . implode('","', array_unique(array_column($getData, 'orderNo'))) . '")';
                    $tmpAllOrderDeliveryData = $this->db->query_fetch($strSQL, null);
                    $infoWhere = ' AND sno IN ("' . implode('","', array_unique(array_column($tmpAllOrderDeliveryData, 'orderInfoSno'))) . '") ';
                }
            }
            $strSQL = 'SELECT ' . $strField . ' FROM ' . DB_ORDER_INFO . ' WHERE orderNo IN ("' . implode('","', array_unique(array_column($getData, 'orderNo'))) . '") '.$infoWhere.' ORDER BY orderInfoCd ASC';

            $tmpOrderInfoData = $this->db->query_fetch($strSQL, null);
            $orderInfoData = array_combine(array_column($tmpOrderInfoData, 'sno'), $tmpOrderInfoData);
            $orderInfoCountData = array_count_values(array_column($orderInfoData, 'orderNo'));
            $orderMemoData = $orderReceiverNameData = [];
            if(count($orderInfoData) > 0){
                //주문번호별 리스트에서 배송지, 수령자의 메인배송지 정보를 알려줌과 동시에 카운트를 알려주기 위해 처리
                $reverseOrderInfoData = $orderInfoData;
                rsort($reverseOrderInfoData);
                foreach($reverseOrderInfoData as $key => $value){
                    if($value['orderMemo']){
                        $orderMemoData[$value['orderNo']]['orderMemo'] = $value['orderMemo'];
                        $orderMemoData[$value['orderNo']]['orderMemoCount'] += 1;
                    }
                    if($value['receiverName']){
                        $orderReceiverNameData[$value['orderNo']]['receiverName'] = $value['receiverName'];
                        $orderReceiverNameData[$value['orderNo']]['receiverNameCount'] += 1;
                    }
                }
                unset($reverseOrderInfoData, $tmpOrderInfoData);
            }

            //리스트 그리드 항목에 브랜드가 있을경우 브랜드 정보 포함
            if(array_key_exists('brandNm', $this->orderGridConfigList)){
                $brandData = [];
                $brand = \App::load('\\Component\\Category\\Brand');
                $brandOriginalData = $brand->getCategoryData(null, null, 'cateNm');
                if(count($brandOriginalData) > 0){
                    $brandData = array_combine(array_column($brandOriginalData, 'cateCd'), array_column($brandOriginalData, 'cateNm'));
                }
            }
        }

        if (gd_isset($getData)) {
            $giftList = [];
            // 주문번호에 따라 배열 처리
            if($setInfoFl) {
                foreach ($getData as $key => &$val) {
                    //상품정보
                    if($orderData[$val['orderNo']]) $val = $val+$orderData[$val['orderNo']];
                    if($orderGoodsData[$val['sno']]) $val = $val+$orderGoodsData[$val['sno']];
                    if($goodsData[$val['goodsNo']]) $val = $val+$goodsData[$val['goodsNo']];
                    if($addGoodsData[$val['goodsNo']]) $val = $val+$addGoodsData[$val['goodsNo']];
                    if($deliveryData[$val['orderDeliverySno']]) $val = $val+$deliveryData[$val['orderDeliverySno']];
                    if($orderInfoData[$val['orderInfoSno']]) $val = $val+$orderInfoData[$val['orderInfoSno']];

                    if($mallData[$val['mallSno']]) $val = $val+$mallData[$val['mallSno']];
                    if($memberData[$val['memNo']]) $val = $val+$memberData[$val['memNo']];
                    $val['smsCellPhone'] = $val['memNo'] > 0 ? $val['cellPhone'] : $val['receiverCellPhonec'];
                    $val['memNo'] = is_null($val['memNo']) ?  0 : $val['memNoUnique'];

                    $val['companyNm']= $scmData[$val['scmNo']];
                    $val['purchaseNm']= $purchaseData[$val['purchaseNo']];
                    $val['brandNm'] = $brandData[$val['brandCd']];

                    // 주문유형
                    if ($val['orderTypeFl'] == 'pc') {
                        $val['orderTypeFlNm'] = 'PC쇼핑몰';
                    } else if ($val['orderTypeFl'] == 'mobile') {
                        if (empty($val['appOs']) === true && empty($val['pushCode']) === true) {
                            $val['orderTypeFlNm'] = '모바일쇼핑몰<br>(WEB)';
                        } else {
                            $val['orderTypeFlNm'] = '모바일쇼핑몰<br>(APP)';
                        }
                    } else {
                        $val['orderTypeFlNm'] = '수기주문';
                    }

                    if (empty($val['orderNo']) === false) {
                        // json형태의 경우 json값안에 "이있는경우 stripslashes처리가 되어 json_decode에러가 나므로 json값중 "이 들어갈수있는경우 $aCheckKey에 해당 필드명을 추가해서 처리해주세요
                        $aCheckKey = ['optionTextInfo'];
                        foreach ($val as $k => $v) {
                            if (!in_array($k, $aCheckKey)) {
                                $val[$k] = gd_htmlspecialchars_stripslashes($v);
                            }
                        }
                        if ($orderBasic['userHandleFl'] == 'y' && (!Manager::isProvider() && $orderBasic['userHandleAdmFl'] == 'y') || (Manager::isProvider() && $orderBasic['userHandleScmFl'] == 'y')) {
                            if ($this->search['userHandleViewFl'] != 'y') {
                                if ($isDisplayOrderGoods) {
                                    $val['userHandleInfo'] = $this->getUserHandleInfo($val['orderNo'], $val['sno'], [$this->search['userHandleMode']]);
                                } else {
                                    $val['userHandleInfo'] = $this->getUserHandleInfo($val['orderNo'], null, [$this->search['userHandleMode']]);
                                }

                            }
                        }
                        // 상품º주문번호별 메모 등록여부 초기화
                        $data[$val['orderNo']]['goods'][] = $val;
                        $data[$val['orderNo']]['adminOrdGoodsMemo'] = false;

                        // 탈퇴회원의 개인정보 데이터
                        $withdrawnMembersOrderData = $this->getWithdrawnMembersOrderViewByOrderNo($val['orderNo']);
                        $withdrawnMembersPersonalData = $withdrawnMembersOrderData['personalInfo'][0];
                        $data[$val['orderNo']]['withdrawnMembersPersonalData'] = $withdrawnMembersPersonalData;
                    }
                }

                        // 상품º주문번호별 메모 등록여부 체크
                $strSQL = 'SELECT orderNo, content FROM ' . DB_ADMIN_ORDER_GOODS_MEMO . ' WHERE orderNo IN ("' . implode('","', array_unique(array_column($getData, 'orderNo'))) . '") AND delFl = "n" Order By regDt desc';
                $adminOrderGoodsMemoData = $this->db->query_fetch($strSQL);
                foreach ($adminOrderGoodsMemoData as $mVal) {
                    $data[$mVal['orderNo']]['adminOrdGoodsMemo'][] = stripcslashes($mVal['content']);
                }
            } else {
                foreach ($getData as $key => $val) {
                    if (empty($val['orderNo']) === false) {
                        // json형태의 경우 json값안에 "이있는경우 stripslashes처리가 되어 json_decode에러가 나므로 json값중 "이 들어갈수있는경우 $aCheckKey에 해당 필드명을 추가해서 처리해주세요
                        $aCheckKey = ['optionTextInfo'];
                        foreach ($val as $k => $v) {
                            if (!in_array($k, $aCheckKey)) {
                                $val[$k] = gd_htmlspecialchars_stripslashes($v);
                            }
                        }
                        if ($orderBasic['userHandleFl'] == 'y' && (!Manager::isProvider() && $orderBasic['userHandleAdmFl'] == 'y') || (Manager::isProvider() && $orderBasic['userHandleScmFl'] == 'y')) {
                            if ($isDisplayOrderGoods) {
                                $val['userHandleInfo'] = $this->getUserHandleInfo($val['orderNo'], $val['sno'], [$this->search['userHandleMode']]);
                            } else {
                                $val['userHandleInfo'] = $this->getUserHandleInfo($val['orderNo'], null, [$this->search['userHandleMode']]);
                            }
                        }
                        $data[$val['orderNo']]['goods'][] = $val;
                    }
                }
            }


            //복수배송지 사용 여부에 따라 페이지 노출시 scmNo 의 키를 order info sno 로 교체한다.
            $orderMultiShipping = App::load('\\Component\\Order\\OrderMultiShipping');
            $useMultiShippingKey = $orderMultiShipping->checkChangeOrderListKey();

            // 택배사 sno에 매핑된 택배사 회사명 배열 가져오기
            $invoiceCompanyNameData = $this->getInvoiceCompanyNames();

            // 결제방법과 처리 상태 설정
            foreach ($data as $key => &$val) {
                $orderGoods = $val['goods'];
                unset($val['goods']);
                foreach ($orderGoods as $oKey => &$oVal) {
                    if($oVal['deliveryMethodFl']){
                        $oVal['deliveryMethodFlText'] = $delivery->deliveryMethodList['name'][$oVal['deliveryMethodFl']];
                        $oVal['deliveryMethodFlSno'] = $delivery->deliveryMethodList['sno'][$oVal['deliveryMethodFl']];
                    }
                    // 상품명 태그 제거
                    $oVal['orderGoodsNm'] = StringUtils::stripOnlyTags(html_entity_decode($oVal['orderGoodsNm']));
                    $oVal['goodsNm'] = StringUtils::stripOnlyTags(html_entity_decode($oVal['goodsNm']));

                    // 리스트에서 무조건 해외상점 몰 이름이 한글로 나오도록 강제 변환
                    if ($oVal['mallSno'] > DEFAULT_MALL_NUMBER) {
                        //리스트에 해외몰 주문건에대한 주문상품명르 노출시키기 위해 해외몰 주문상품명유지
                        $oVal['orderGoodsNmGlobal'] = $oVal['orderGoodsNm'];
                        $oVal['goodsNmGlobal'] = $oVal['goodsNm'];

                        if (empty($oVal['orderGoodsNmStandard']) === false) {
                            $oVal['orderGoodsNm'] = StringUtils::stripOnlyTags(html_entity_decode($oVal['orderGoodsNmStandard']));
                        }
                        if (empty($oVal['goodsNmStandard']) === false) {
                            $oVal['goodsNm'] = StringUtils::stripOnlyTags(html_entity_decode($oVal['goodsNmStandard']));
                        }
                    }

                    if(!$isDisplayOrderGoods && $searchStatusMode === 'o') {
                        // 입금대기리스트 > 주문번호별 에서 '주문상품명' 을 입금대기 상태의 주문상품명만 구성
                        $noPay = (int)$oVal['noPay'] - 1;
                        if($noPay > 0){
                            $oVal['orderGoodsNmStandard'] = $oVal['orderGoodsNm'] = $oVal['goodsNm'] . ' 외 ' . $noPay . ' 건';
                        }
                        else {
                            $oVal['orderGoodsNmStandard'] = $oVal['orderGoodsNm'] = $oVal['goodsNm'];
                        }

                        if ($oVal['mallSno'] > DEFAULT_MALL_NUMBER) {
                            if($noPay > 0){
                                $oVal['orderGoodsNmGlobal'] = $oVal['goodsNmGlobal'] . ' ' . __('외') . ' ' . $noPay . ' ' . __('건');
                            }
                            else {
                                $oVal['orderGoodsNmGlobal'] = $oVal['goodsNmGlobal'];
                            }
                        }
                    }

                    //상품진열시에만 실행

                    if($isDisplayOrderGoods) {

                        // 옵션처리
                        // 현재 foreach문의 $data를 할당하면서 이미 gd_htmlspecialchars_stripslashes처리를 하기때문에 여기서는 처리할필요가없음
                        $options = json_decode($oVal['optionInfo'], true);

                        $oVal['optionInfo'] = $options;
                        if ($oVal['orderChannelFl'] == 'naverpay') {
                            $naverPay = new NaverPay();
                            $oVal['checkoutData'] = json_decode($oVal['checkoutData'], true);
                            if ($oVal['checkoutData']['returnData']['ReturnReason']) {
                                $oVal['handleReason'] = $naverPay->getClaimReasonCode($oVal['checkoutData']['returnData']['ReturnReason'], 'back');
                            } else if ($oVal['checkoutData']['exchangeData']['ExchangeReason']) {
                                $oVal['handleReason'] = $naverPay->getClaimReasonCode($oVal['checkoutData']['exchangeData']['ExchangeReason'], 'back');
                            } else if ($oVal['checkoutData']['cancelData']['CancelReason']) {
                                $oVal['handleReason'] = $naverPay->getClaimReasonCode($oVal['checkoutData']['cancelData']['CancelReason'], 'back');
                            }
                        }

                        // 텍스트옵션
                        $textOptions = json_decode($oVal['optionTextInfo'], true);
                        $oVal['optionTextInfo'] = $textOptions;

                        // 배송 택배사 설정
                        $oVal['invoiceCompanyNm'] = $invoiceCompanyNameData[$oVal['invoiceCompanySno']];
                    }

                    //복수배송지를 사용 중이며 리스트에서 노출시킬 목적으로만 사용중이면 사은품은 단 한번만 저장시킨다.
                    if($useMultiShippingKey === true){
                        if(!$giftList[$key][$oVal['scmNo']]){
                            $oVal['gift'] = $this->getOrderGift($key, $oVal['scmNo'], 40);
                            $giftList[$key][$oVal['scmNo']] = $oVal['gift'];
                        }
                    }
                    else {
                        // 사은품
                        if($giftList[$key]) {
                            $oVal['gift'] = $giftList[$key];
                        }  else {
                            $oVal['gift'] = $this->getOrderGift($key, $oVal['scmNo'], 40);
                            $giftList[$key] = $oVal['gift'];
                        }
                    }

                    // 추가상품
                    $oVal['addGoods'] = $this->getOrderAddGoods(
                        $key,
                        $oVal['orderCd'],
                        [
                            'sno',
                            'addGoodsNo',
                            'goodsNm',
                            'goodsCnt',
                            'goodsPrice',
                            'optionNm',
                            'goodsImage',
                            'addMemberDcPrice',
                            'addMemberOverlapDcPrice',
                            'addCouponGoodsDcPrice',
                            'addGoodsMileage',
                            'addMemberMileage',
                            'addCouponGoodsMileage',
                            'divisionAddUseDeposit',
                            'divisionAddUseMileage',
                            'divisionAddCouponOrderDcPrice',
                        ]
                    );

                    // 추가상품 할인/적립 안분 금액을 포함한 총 금액 (상품별 적립/할인 금액 + 추가상품별 적립/할인 금액)
                    $oVal['totalMemberDcPrice'] = $oVal['memberDcPrice'];
                    $oVal['totalMemberOverlapDcPrice'] = $oVal['memberOverlapDcPrice'];
                    $oVal['totalCouponGoodsDcPrice'] = $oVal['couponGoodsDcPrice'];
                    $oVal['totalGoodsMileage'] = $oVal['goodsMileage'];
                    $oVal['totalMemberMileage'] = $oVal['memberMileage'];
                    $oVal['totalCouponGoodsMileage'] = $oVal['couponGoodsMileage'];
                    $oVal['totalDivisionUseDeposit'] = $oVal['divisionUseDeposit'];
                    $oVal['totalDivisionUseMileage'] = $oVal['divisionUseMileage'];
                    $oVal['totalDivisionCouponOrderDcPrice'] = $oVal['divisionCouponOrderDcPrice'];
                    if (!empty($oVal['addGoods'])) {
                        foreach ($oVal['addGoods'] as $aVal) {
                            $oVal['totalMemberDcPrice'] += $aVal['addMemberDcPrice'];
                            $oVal['totalMemberOverlapDcPrice'] += $aVal['addMemberOverlapDcPrice'];
                            $oVal['totalCouponGoodsDcPrice'] += $aVal['addCouponGoodsDcPrice'];
                            $oVal['totalGoodsMileage'] += $aVal['addGoodsMileage'];
                            $oVal['totalMemberMileage'] += $aVal['addMemberMileage'];
                            $oVal['totalCouponGoodsMileage'] += $aVal['addCouponGoodsMileage'];
                            $oVal['totalDivisionUseDeposit'] += $aVal['divisionAddUseDeposit'];
                            $oVal['totalDivisionUseMileage'] += $aVal['divisionAddUseMileage'];
                            $oVal['totalDivisionCouponOrderDcPrice'] += $aVal['divisionAddCouponOrderDcPrice'];
                        }
                    }

                    // 추가상품 수량 (테이블 UI 처리에 필요)
                    $oVal['addGoodsCnt'] = empty($oVal['addGoods']) ? 0 : count($oVal['addGoods']);

                    // 주문 상태명 설정
                    $oValOrderStatus = $oVal['orderStatus'];
                    if (gd_isset($oValOrderStatus)) {
                        $oVal['beforeStatusStr'] = $this->getOrderStatusAdmin($oVal['beforeStatus']);
                        $oVal['totalStatusStr'] = $this->getOrderStatusAdmin($oVal['totalStatus']);
                        $oVal['settleKindStr'] = $this->printSettleKind($oVal['settleKind']);
                        $oVal['escrowFl'] = substr($oVal['settleKind'], 0, 1);

                        // 반품/교환/환불신청인 경우 해당 상태를 출력
                        if ($isUserHandle) {
                            $oVal['orderStatusStr'] = $this->getUserHandleMode($oVal['userHandleMode'], $oVal['userHandleFl']);
                        } else {
                            $oVal['orderStatusStr'] = $this->getOrderStatusAdmin($oVal['orderStatus']);
                        }
                    }

                    //총 할인금액
                    $totalDcPriceArray = [
                        $orderData[$oVal['orderNo']]['totalGoodsDcPrice'],
                        $orderData[$oVal['orderNo']]['totalMemberDcPrice'],
                        $orderData[$oVal['orderNo']]['totalMemberOverlapDcPrice'],
                        $orderData[$oVal['orderNo']]['totalCouponGoodsDcPrice'],
                        $orderData[$oVal['orderNo']]['totalCouponOrderDcPrice'],
                        $orderData[$oVal['orderNo']]['totalMemberDeliveryDcPrice'],
                        $orderData[$oVal['orderNo']]['totalCouponDeliveryDcPrice'],
                        $orderData[$oVal['orderNo']]['totalEnuriDcPrice'],
                    ];

                    // 마이앱 사용에 따른 분기 처리
                    if ($this->useMyapp) {
                        array_push($totalDcPriceArray, $orderData[$oVal['orderNo']]['totalMyappDcPrice']);
                    }

                    $oVal['totalDcPrice'] = array_sum($totalDcPriceArray);

                    //총 부가결제 금액
                    $oVal['totalUseAddedPrice'] = $orderData[$oVal['orderNo']]['useMileage']+$orderData[$oVal['orderNo']]['useDeposit'];

                    //총 주문 금액 : 총 상품금액 + 총 관세 +총 배송비 - 총 할인금액
                    // 모아컴즈 HD : 20221012 : 총관세 추가
                    $oVal['totalOrderPrice'] = $orderData[$oVal['orderNo']]['totalGoodsPrice'] + $orderData[$oVal['orderNo']]['totalGoodsDuty'] + $orderData[$oVal['orderNo']]['totalDeliveryCharge'] - $oVal['totalDcPrice'];

                    //총 실 결제금액
                    if($oVal['orderChannelFl'] === 'naverpay'){
                        $checkoutData = json_decode($orderData[$oVal['orderNo']]['checkoutData'], true);
                        // 네이버페이 포인트를 사용한 경우 realtax 에 값이 담기지 않아 실금액을 구할 수 없으므로 checkoutData 를 이용한다.
                        if($isDisplayOrderGoods) {
                            // $isDisplayOrderGoods 인 경우 상단에서 이미 decode 처리가 되어 있음
                            $oVal['totalRealSettlePrice'] = $checkoutData['orderData']['GeneralPaymentAmount'];
                        }
                        else {
                            $checkoutData = json_decode($oVal['checkoutData'], true);
                            $oVal['totalRealSettlePrice'] = $checkoutData['orderData']['GeneralPaymentAmount'];
                        }
                    }
                    else {
                        // 모아컴즈 HD : 20221012 : 총관세 추가
                        $oVal['totalRealSettlePrice'] = $orderData[$oVal['orderNo']]['realTaxSupplyPrice'] + $orderData[$oVal['orderNo']]['realTaxVatPrice'] + $orderData[$oVal['orderNo']]['realTaxFreePrice'] + $orderData[$oVal['orderNo']]['totalGoodsDuty'];
                    }

                    // 멀티상점 환율 기본 정보
                    $oVal['currencyPolicy'] = json_decode($oVal['currencyPolicy'], true);
                    $oVal['exchangeRatePolicy'] = json_decode($oVal['exchangeRatePolicy'], true);
                    $oVal['currencyIsoCode'] = $oVal['currencyPolicy']['isoCode'];
                    $oVal['exchangeRate'] = $oVal['exchangeRatePolicy']['exchangeRate' . $oVal['currencyPolicy']['isoCode']];

                    //총 배송지 수
                    $oVal['totalOrderInfoCount'] = $orderInfoCountData[$oVal['orderNo']];

                    //총 배송 메모 수 및 첫번째 메모
                    $oVal['multiShippingOrderMemo'] = $orderMemoData[$oVal['orderNo']]['orderMemo'];
                    $oVal['multiShippingOrderMemoCount'] = $orderMemoData[$oVal['orderNo']]['orderMemoCount'];

                    //총 수령자 수 및 첫번째 수령자
                    $oVal['multiShippingReceiverName'] = $orderReceiverNameData[$oVal['orderNo']]['receiverName'];
                    $oVal['multiShippingReceiverNameCount'] = $orderReceiverNameData[$oVal['orderNo']]['receiverNameCount'];

                    // 주문별 주문상태 카운팅
                    if (!isset($data[$key]['status'])) {
                        $data[$key]['status'] = [];
                    }
                    if (in_array(substr($oVal['orderStatus'], 0, 1), ['o', 'p', 'g', 'f'])) {
                        $data[$key]['status']['noDelivery'] += 1;
                    }
                    if ($oVal['orderStatus'] == 'd1') {
                        $data[$key]['status']['deliverying'] += 1;
                    }
                    if ($oVal['orderStatus'] == 'd2' || substr($oVal['orderStatus'], 0, 1) == 's') {
                        $data[$key]['status']['deliveryed'] += 1;
                    }
                    if (substr($oVal['orderStatus'], 0, 1) == 'c') {
                        $data[$key]['status']['cancel'] += 1;
                    }
                    if (substr($oVal['orderStatus'], 0, 1) == 'e') {
                        $data[$key]['status']['exchange'] += 1;
                    }
                    if (substr($oVal['orderStatus'], 0, 1) == 'b') {
                        $data[$key]['status']['back'] += 1;
                    }
                    if (substr($oVal['orderStatus'], 0, 1) == 'r') {
                        $data[$key]['status']['refund'] += 1;
                    }

                    // 데이터 SCM/Delivery 3차 배열로 재구성
                    if($useMultiShippingKey === true){
                        //복수배송지를 사용 중이며 리스트에서 노출시킬 목적으로만 사용중이면 주문데이터 배열의 scmNo 를 orderInfoSno로 대체한다.
                        $data[$key]['goods'][$oVal['orderInfoSno']][$oVal['orderDeliverySno']][$oKey] = $oVal;
                    }
                    else {
                        $data[$key]['goods'][$oVal['scmNo']][$oVal['deliverySno']][$oKey] = $oVal;
                    }

                    // 테이블 UI 표현을 위한 변수
                    if (!isset($data[$key]['cnt'])) {
                        $data[$key]['cnt'] = [];
                    }
                    //복수배송지를 사용 중이며 리스트에서 노출시킬 목적으로만 사용중이면 주문데이터 배열의 scmNo 를 orderInfoSno로 대체한다.
                    if($useMultiShippingKey === true){
                        $data[$key]['cnt']['multiShipping'][$oVal['orderInfoSno']] += 1 + $oVal['addGoodsCnt'];
                    }
                    else {
                        $data[$key]['cnt']['scm'][$oVal['scmNo']] += 1 + $oVal['addGoodsCnt'];
                    }
                    $deliveryUniqueKey = $oVal['deliverySno'] . '-' . $oVal['orderDeliverySno'];
                    $data[$key]['cnt']['delivery'][$deliveryUniqueKey] += 1 + $oVal['addGoodsCnt'];
                    $data[$key]['cnt']['goods']['all'] += 1 + $oVal['addGoodsCnt'];
                    $data[$key]['cnt']['goods']['goods'] += 1;
                    $data[$key]['cnt']['goods']['addGoods'] += $oVal['addGoodsCnt'];
                }

                // 별도의 데이터 추가 실제 총 결제금액 = 주문결제금액 + 배송비
                foreach ($orderGoods as $tKey => $tVal) {
                    $firstKey = $tVal['scmNo'];
                    $secontKey = $tVal['deliverySno'];

                    //복수배송지를 사용 중이며 리스트에서 노출시킬 목적으로만 사용중이면 주문데이터 배열의 scmNo 를 orderInfoSno로 대체한다.
                    if($useMultiShippingKey === true){
                        $firstKey = $tVal['orderInfoSno'];
                        $secontKey = $tVal['orderDeliverySno'];
                    }
                    $data[$key]['goods'][$firstKey][$secontKey][$tKey]['totalSettlePrice'] = $oVal['settlePrice'];
                }

                if (Manager::isProvider()) {
                    $data[$key] = $this->getProviderTotalPriceList($data[$key], $key);
                }
            }

            // 각 데이터 배열화
            $getData['data'] = gd_isset($data);

            unset($giftList);
        }

        // 사용자 교환/반품/환불 신청 여부
        $getData['isUserHandle'] = $isUserHandle;

        // 검색값 설정
        if (empty($this->search) === false) {
            $getData['search'] = gd_htmlspecialchars($this->search);
        }

        // 체크값 설정
        if (empty($this->checked) === false) {
            $getData['checked'] = $this->checked;
        }

        // 리스트 그리드 항목 설정
        if (empty($this->orderGridConfigList) === false) {
            $getData['orderGridConfigList'] = $this->orderGridConfigList;
        }

        //복수배송지를 사용 중이며 리스트에서 노출시킬 목적으로만 사용중이면 주문데이터 배열의 scmNo 를 orderInfoSno로 대체한다. : true 일시
        $getData['useMultiShippingKey'] = $useMultiShippingKey;

        // 페이지 전체값
        $page = \App::load('\\Component\\Page\\Page');
        $getData['amount'] = $page->recode['total'];
        return $getData;
    }

    /**
     * 관리자 주문 리스트 엑셀
     * 반품/교환/환불 정보까지 한번에 가져올 수 있게 되어있다.
     *
     * @param string $searchData 검색 데이타
     * @param string $searchPeriod 기본 조회 기간
     *
     * @return array 주문 리스트 정보
     */
    public function getOrderListForAdminExcel($searchData, $searchPeriod, $isUserHandle = false, $orderType='goods',$excelField,$page,$pageLimit)
    {
        unset($this->arrWhere);
        unset($this->arrBind);
        //$excelField  / $page / $pageLimit 해당 정보가 없을경우 튜닝한 업체이므로 기존형태로 반환해줘야함
        // --- 검색 설정
        $this->_setSearch($searchData, $searchPeriod, $isUserHandle);

        if ($searchData['statusCheck'] && is_array($searchData['statusCheck'])) {
            foreach ($searchData['statusCheck'] as $key => $val) {
                foreach ($val as $k => $v) {
                    $_tmp = explode(INT_DIVISION, $v);
                    if($orderType =='goods' && $searchData['view'] =='order') unset($_tmp[1]);
                    if($_tmp[1]) {
                        $tmpWhere[] = "(og.orderNo = ? AND og.sno = ?)";
                        $this->db->bind_param_push($this->arrBind, 's', $_tmp[0]);
                        $this->db->bind_param_push($this->arrBind, 's', $_tmp[1]);
                    } else {
                        $tmpWhere[] = "(og.orderNo = ?)";
                        $this->db->bind_param_push($this->arrBind, 's', $_tmp[0]);
                    }
                }
            }

            $this->arrWhere[] = '(' . implode(' OR ', $tmpWhere) . ')';
            unset($tmpWhere);
        }

        // 주문상태 정렬 예외 케이스 처리
        if ($searchData['sort'] == 'og.orderStatus asc') {
            $searchData['sort'] = 'case LEFT(og.orderStatus, 1) when \'o\' then \'1\' when \'p\' then \'2\' when \'g\' then \'3\' when \'d\' then \'4\' when \'s\' then \'5\' when \'e\' then \'6\' when \'b\' then \'7\' when \'r\' then \'8\' when \'c\' then \'9\' when \'f\' then \'10\' else \'11\' end';
        } elseif ($searchData['sort'] == 'og.orderStatus desc') {
            $searchData['sort'] = 'case LEFT(og.orderStatus, 1) when \'f\' then \'1\' when \'c\' then \'2\' when \'r\' then \'3\' when \'b\' then \'4\' when \'e\' then \'5\' when \'s\' then \'6\' when \'d\' then \'7\' when \'g\' then \'8\' when \'p\' then \'9\' when \'o\' then \'10\' else \'11\' end';
        }

        // 정렬 설정
        if($orderType === 'goods'){
            $orderSort = gd_isset($searchData['sort'], $this->orderGoodsMultiShippingOrderBy);
        }
        else {
            $orderSort = gd_isset($searchData['sort'], $this->orderGoodsOrderBy);
        }
        if($orderType === 'goods'){
            if(!preg_match("/orderInfoCd/", $orderSort)){
                $orderSort = $orderSort . ", oi.orderInfoCd asc, og.orderCd asc";
            }
        }

        // 사용 필드
        $arrInclude = [
            'o.orderNo',
            'o.orderChannelFl',
            'o.apiOrderNo',
            'o.memNo',
            'o.orderChannelFl',
            'o.orderGoodsNm',
            'o.orderGoodsCnt',
            'o.settlePrice as totalSettlePrice',
            'o.totalDeliveryCharge',
            'o.useDeposit as totalUseDeposit',
            'o.useMileage as totalUseMileage',
            '(o.totalMemberDcPrice + o.totalMemberDeliveryDcPrice) AS totalMemberDcPrice',
            'o.totalGoodsDcPrice',
            '(o.totalCouponGoodsDcPrice + o.totalCouponOrderDcPrice + o.totalCouponDeliveryDcPrice)as totalCouponDcPrice',
            'totalCouponOrderDcPrice',
            'totalCouponDeliveryDcPrice',
            'o.totalMileage',
            'o.totalGoodsMileage',
            'o.totalMemberMileage',
            '(o.totalCouponGoodsMileage+o.totalCouponOrderMileage) as totalCouponMileage',
            'o.settleKind',
            'o.bankAccount',
            'o.bankSender',
            'o.receiptFl',
            'o.pgResultCode',
            'o.pgTid',
            'o.pgAppNo',
            'o.paymentDt',
            'o.addField',
            'o.mallSno',
            'o.orderGoodsNmStandard',
            'o.overseasSettlePrice',
            'o.currencyPolicy',
            'o.exchangeRatePolicy',
            'o.totalEnuriDcPrice',
            '(o.realTaxSupplyPrice + o.realTaxVatPrice + o.realTaxFreePrice) AS totalRealSettlePrice',
            'o.checkoutData',
            'o.trackingKey',
            'o.fintechData',
            'o.checkoutData',
            'o.orderTypeFl',
            'o.appOs',
            'o.pushCode',
            'o.memberPolicy',
            'o.totalGoodsDuty', // 모아컴즈 HD : 20221007 : 총 관세
            'o.totalMyappDcPrice',
            'o.pgSettleNm',
            'oi.regDt as orderDt',
            'oi.orderName',
            'oi.orderEmail',
            'oi.orderPhone',
            'oi.orderCellPhone',
            'oi.receiverName',
            'oi.receiverPhone',
            'oi.receiverCellPhone',
            'oi.receiverUseSafeNumberFl',
            'oi.receiverSafeNumber',
            'oi.receiverSafeNumberDt',
            'oi.receiverZonecode',
            'oi.receiverZipcode',
            'oi.receiverAddress',
            'oi.receiverAddressSub',
            'oi.receiverCity',
            'oi.receiverState',
            'oi.receiverCountryCode',
            'oi.orderMemo',
            'oi.packetCode',
            'oi.orderInfoCd',
            'oi.visitName',
            'oi.visitPhone',
            'oi.visitMemo',
            '(og.orderDeliverySno) AS orderDeliverySno ',
            '(og.scmNo) AS scmNo ',
            '(og.apiOrderGoodsNo) AS apiOrderGoodsNo ',
            '(og.sno) AS orderGoodsSno ',
            '(og.orderCd) AS orderCd ',
            '(og.orderStatus) AS orderStatus ',
            '(og.goodsNo) AS goodsNo ',
            '(og.goodsCd) AS goodsCd ',
            '(og.goodsModelNo) AS goodsModelNo ',
            '(og.goodsNm) AS goodsNm ',
            '(og.optionInfo) AS optionInfo ',
            '(og.goodsCnt) AS goodsCnt ',
            '(og.goodsWeight) AS goodsWeight ',
            '(og.goodsVolume) AS goodsVolume ',
            '(og.cateCd) AS cateCd ',
            '(og.goodsCnt) AS goodsCnt ',
            '(og.brandCd) AS brandCd ',
            '(og.makerNm) AS makerNm ',
            '(og.originNm) AS originNm ',
            '(og.addGoodsCnt) AS addGoodsCnt ',
            '(og.optionTextInfo) AS optionTextInfo ',
            '(og.goodsTaxInfo) AS goodsTaxInfo ',
            '(og.goodsPrice) AS goodsPrice ',
            '(og.fixedPrice) AS fixedPrice ',
            '(og.costPrice) AS costPrice ',
            '(og.commission) AS commission ',
            '(og.optionPrice) AS optionPrice ',
            '(og.optionCostPrice) AS optionCostPrice ',
            '(og.optionTextPrice) AS optionTextPrice ',
            '(og.invoiceCompanySno) AS invoiceCompanySno ',
            '(og.invoiceNo) AS invoiceNo ',
            '(og.deliveryCompleteDt) AS deliveryCompleteDt ',
            '(og.visitAddress) AS visitAddress ',
            'og.goodsDeliveryCollectFl',
            'og.deliveryMethodFl',
            'og.goodsNmStandard',
            'og.goodsMileage',
            'og.memberMileage',
            'og.couponGoodsMileage',
            'og.divisionUseDeposit',
            'og.divisionUseMileage',
            'og.divisionGoodsDeliveryUseDeposit',
            'og.divisionGoodsDeliveryUseMileage',
            'og.divisionCouponOrderDcPrice',
            'og.goodsDcPrice',
            '(og.memberDcPrice+og.memberOverlapDcPrice+od.divisionMemberDeliveryDcPrice) as memberDcPrice',
            'og.memberDcPrice as orgMemberDcPrice',
            'og.memberOverlapDcPrice as orgMemberOverlapDcPrice',
            'og.goodsDiscountInfo',
            'og.myappDcPrice',
            '(og.couponGoodsDcPrice + og.divisionCouponOrderDcPrice) as couponGoodsDcPrice',
            '(og.goodsTaxInfo) AS addGoodsTaxInfo ',
            '(og.commission) AS addGoodsCommission ',
            '(og.goodsPrice) AS addGoodsPrice ',
            'og.timeSalePrice',
            'og.finishDt',
            'og.deliveryDt',
            'og.deliveryCompleteDt',
            'og.goodsType',
            'og.hscode',
            'og.checkoutData AS og_checkoutData',
            'og.enuri',
            'og.goodsDutySum', // 모아컴즈 HD : 20221007 : 주문상품 관세
            'oh.handleReason',
            'oh.handleDetailReason',
            'oh.refundMethod',
            'oh.refundBankName',
            'oh.refundAccountNumber',
            'oh.refundDepositor',
            'oh.refundPrice',
            'oh.refundDeliveryCharge',
            'oh.refundDeliveryInsuranceFee',
            'oh.refundUseDeposit',
            'oh.refundUseMileage',
            'oh.refundDeliveryUseDeposit',
            'oh.refundDeliveryUseMileage',
            'oh.refundUseDepositCommission',
            'oh.refundUseMileageCommission',
            'oh.completeCashPrice',
            'oh.completePgPrice',
            'oh.completeCashPrice',
            'oh.completeDepositPrice',
            'oh.completeMileagePrice',
            'oh.refundCharge',
            'oh.refundUseDeposit',
            'oh.refundUseMileage',
            'oh.regDt as handleRegDt',
            'oh.handleDt',
            'od.deliveryCharge',
            'od.orderInfoSno',
            'od.deliveryPolicyCharge',
            'od.deliveryAreaCharge',
            'od.realTaxSupplyDeliveryCharge',
            'od.realTaxVatDeliveryCharge',
            'od.realTaxFreeDeliveryCharge',
            'od.divisionDeliveryUseMileage',
            'od.divisionDeliveryUseDeposit',
        ];
        if($searchData['statusMode'] === 'o'){
            // 입금대기리스트에서 '주문상품명' 을 입금대기 상태의 주문상품명만으로 노출시키기 위해 개수를 구함
            $arrInclude[] = 'SUM(IF(LEFT(og.orderStatus, 1)=\'o\', 1, 0)) AS noPay';
        }

        // join 문
        $join[] = ' LEFT JOIN ' . DB_ORDER . ' o ON o.orderNo = og.orderNo ';
        $join[] = ' LEFT JOIN ' . DB_ORDER_HANDLE . ' oh ON og.handleSno = oh.sno AND og.orderNo = oh.orderNo ';
        $join[] = ' LEFT JOIN ' . DB_ORDER_DELIVERY . ' od ON og.orderDeliverySno = od.sno ';
        $join[] = ' LEFT JOIN ' . DB_ORDER_INFO . ' oi ON (og.orderNo = oi.orderNo) 
                    AND (CASE WHEN od.orderInfoSno > 0 THEN od.orderInfoSno = oi.sno ELSE oi.orderInfoCd = 1 END)';
        $join[] = ' LEFT JOIN ' . DB_MEMBER_HACKOUT_ORDER . ' mho ON og.orderNo = mho.orderNo';


        //매입처
        if((($this->search['key'] =='all' && empty($this->search['keyword']) === false)  || $this->search['key'] =='pu.purchaseNm' || empty($excelField) === true || in_array("purchaseNm",array_values($excelField))) && gd_is_plus_shop(PLUSSHOP_CODE_PURCHASE) === true && gd_is_provider() === false) {
            $arrIncludePurchase =[
                'pu.purchaseNm'
            ];

            $arrInclude = array_merge($arrInclude, $arrIncludePurchase);
            $join[] = ' LEFT JOIN ' . DB_PURCHASE . ' pu ON og.purchaseNo = pu.purchaseNo ';
            unset($arrIncludePurchase);
        }

        //공급사
        if(in_array("scmNm",array_values($excelField)) || in_array("scmNo",array_values($excelField)) || empty($excelField) === true || empty($searchData['scmFl']) === false || ($searchData['key'] =='all' && $searchData['keyword'])) {
            $arrIncludeScm =[
                'sm.companyNm as scmNm'
            ];

            $arrInclude = array_merge($arrInclude, $arrIncludeScm);
            $join[] = ' LEFT JOIN ' . DB_SCM_MANAGE . ' sm ON og.scmNo = sm.scmNo ';
            unset($arrIncludeScm);
        }

        //회원
        if(in_array("memNo",array_values($excelField)) || in_array("memNm",array_values($excelField)) ||  in_array("groupNm",array_values($excelField)) || empty($excelField) === true || $searchData['memFl'] || ($searchData['key'] =='all' && $searchData['keyword'])) {
            $arrIncludeMember =[
                'IF(m.memNo > 0, m.memNm, oi.orderName) AS memNm',
                'm.memId',
                'mg.groupNm',
            ];

            $arrInclude = array_merge($arrInclude, $arrIncludeMember);
            $join[] = ' LEFT JOIN ' . DB_MEMBER . ' m ON o.memNo = m.memNo ';
            $join[] = ' LEFT OUTER JOIN ' . DB_MEMBER_GROUP . ' mg ON m.groupSno = mg.sno ';
            unset($arrIncludeMember);
        }

        //사은품
        if(in_array("oi.presentSno",array_values($excelField)) || empty($excelField) === true || in_array("ogi.giftNo",array_values($excelField))) {
            $arrIncludeGift =[
                'GROUP_CONCAT(ogi.presentSno SEPARATOR "/") AS presentSno ',
                'GROUP_CONCAT(ogi.giftNo SEPARATOR "/") AS giftNo '
            ];

            $arrInclude = array_merge($arrInclude, $arrIncludeGift);

            $join[] = ' LEFT JOIN ' . DB_ORDER_GIFT . ' ogi ON ogi.orderNo = o.orderNo ';
            unset($arrIncludeGift);
        }

        //상품 브랜드 코드 검색
        if(empty($this->search['brandCd']) === false || empty($excelField) === true || empty($this->search['brandNoneFl'])=== false) {
            $join[] = ' LEFT JOIN ' . DB_GOODS . ' as g ON og.goodsNo = g.goodsNo ';
        }

        //택배 예약 상태에 따른 검색
        if ($this->search['invoiceReserveFl']) {
            $join[] = ' LEFT JOIN ' . DB_ORDER_GODO_POST . ' ogp ON ogp.invoiceNo = og.invoiceNo ';
        }

        // 쿠폰검색시만 join
        if ($this->search['couponNo'] > 0) {
            $join[] = ' LEFT JOIN ' . DB_ORDER_COUPON . ' oc ON o.orderNo = oc.orderNo ';
            $join[] = ' LEFT JOIN ' . DB_MEMBER_COUPON . ' mc ON mc.memberCouponNo = oc.memberCouponNo ';
        }

        // 반품/교환/환불신청 사용에 따른 리스트 별도 처리 (조건은 검색 메서드 참고)
        if ($isUserHandle) {
            $arrIncludeOuh = [
                'count(ouh.sno) as totalClaimCnt',
                'userHandleReason',
                'userHandleDetailReason',
                'userRefundAccountNumber',
                'adminHandleReason',
                'ouh.regDt AS userHandleRegDt'
            ];
            $join[] = ' LEFT JOIN ' . DB_ORDER_USER_HANDLE . ' ouh ON (og.orderNo = ouh.orderNo) AND og.userHandleSno = ouh.sno ';

            $arrInclude = array_merge($arrInclude, $arrIncludeOuh);
            unset($arrIncludeOuh);
        }
        // @kookoo135 고객 클레임 신청 주문 제외
        if ($this->search['userHandleViewFl'] == 'y') {
            $this->arrWhere[] = ' NOT EXISTS (SELECT 1 FROM ' . DB_ORDER_USER_HANDLE . ' WHERE (og.userHandleSno = sno OR og.sno = userHandleGoodsNo) AND userHandleFl = \'r\')';
        }

        // 관리자메모 검색시
        if ($this->search['withAdminMemoFl'] == 'y') {
            $join[] = ' LEFT JOIN ' . DB_ADMIN_ORDER_GOODS_MEMO . ' aogm ON o.orderNo = aogm.orderNo ';
        }

        // 현 페이지 결과
        if($page =='0') {
            $this->db->strField = 'og.orderNo';
            $this->db->strJoin = implode('', $join);
            $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere));
            if($orderType =='goods') $this->db->strGroup = "CONCAT(og.orderNo,og.orderCd,og.goodsNo)";
            else  $this->db->strGroup = "CONCAT(og.orderNo)";

            //총갯수관련
            $query = $this->db->query_complete();
            $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . DB_ORDER_GOODS . ' og ' . implode(' ', $query);
            $result['totalCount'] = $this->db->query_fetch($strSQL, $this->arrBind);
        }

        $this->db->strField = implode(', ', $arrInclude).",totalGoodsPrice";
        $this->db->strJoin = implode('', $join);
        $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere));
        if($orderType =='goods') $this->db->strGroup = "CONCAT(og.orderNo,og.orderCd,og.goodsNo)";
        else  $this->db->strGroup = "CONCAT(og.orderNo)";
        $this->db->strOrder = $orderSort;
        if($pageLimit) $this->db->strLimit = (($page * $pageLimit)) . "," . $pageLimit;
        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . DB_ORDER_GOODS . ' og ' . implode(' ', $query);
        if(empty($excelField) === false) {
            if (Manager::isProvider()) {
                $result['orderList'] = $this->db->query_fetch($strSQL, $this->arrBind);
            }
            else {
                $result['orderList'] = $this->db->query_fetch_generator($strSQL, $this->arrBind);
            }
        }
        else {
            $result = $this->db->query_fetch($strSQL, $this->arrBind);
        }

        if (Manager::isProvider()) {
            $result = $this->getProviderTotalPriceExcelList($result, $orderType);
        }

        return $result;

    }

    /**
     * 관리자 주문 상세정보
     *
     * @param string $orderNo 주문 번호
     * @param null $orderGoodsNo
     * @param integer $handleSno 반품/교환/환불 테이블 번호
     *
     * @param string $statusMode
     * @param array $excludeStatus 제외할 주문상태 값
     * @param string $orderStatusMode 주문상세페이지 로드시 내역 종류
     *
     * @return array|bool 주문 상세정보
     * @throws Exception
     */
    public function getOrderView($orderNo, $orderGoodsNo = null, $handleSno = null, $statusMode = null, $excludeStatus = null, $orderStatusMode = null)
    {
        // 주문번호 체크
        if (Validator::required($orderNo, true) === false) {
            throw new Exception(__('주문번호은(는) 필수 항목 입니다.'));
        }

        if(trim($orderStatusMode) !== ''){
            //주문리스트 그리드 설정
            $orderAdminGrid = \App::load('\\Component\\Order\\OrderAdminGrid');
            $orderAdminGridMode = $orderAdminGrid->getOrderAdminGridMode($orderStatusMode);
            $this->orderGridConfigList = $orderAdminGrid->getSelectOrderGridConfigList($orderAdminGridMode);
        }

        // 주문 기본 정보
        $getData = $this->getOrderData($orderNo);
        //gd_debug($getData);
        // 주문 데이타 체크
        if (empty($getData) === true) {
            throw new Exception(sprintf(__('[%s] 주문 정보가 존재하지 않습니다.'), $orderNo));
        }

        // 멀티상점 데이터 병합 (멀티상점의 regDt가 병합되 잘못된 데이터가 추가되어 unset 처리함)
        $mallData = $this->getMultiShopName($getData['mallSno']);
        unset($mallData['regDt'], $mallData['modDt']);
        if (empty($mallData) === false) {
            $getData = array_merge($getData, $mallData);
        }

        // 주문 기본 정보
        $orderBasic = gd_policy('order.basic');
        if (($orderBasic['userHandleAdmFl'] == 'y' && $orderBasic['userHandleScmFl'] == 'y') === false) {
            unset($orderBasic['userHandleScmFl']);
        }

        // 리스트 그리드 항목 설정
        if (empty($this->orderGridConfigList) === false) {
            $getData['orderGridConfigList'] = $this->orderGridConfigList;
        }

        // 멀티상점 기준몰 여부
        $getData['isDefaultMall'] = $this->isDefaultMall($getData['mallSno']);

        // 멀티상점 환율 기본 정보
        $getData['currencyPolicy'] = json_decode($getData['currencyPolicy'], true);
        $getData['exchangeRatePolicy'] = json_decode($getData['exchangeRatePolicy'], true);
        $getData['currencyIsoCode'] = $getData['currencyPolicy']['isoCode'];
        $getData['exchangeRate'] = $getData['exchangeRatePolicy']['exchangeRate' . $getData['currencyPolicy']['isoCode']];

        //총 할인금액
        $totalDcPriceArray = [
            $getData['totalGoodsDcPrice'],
            $getData['totalMemberDcPrice'],
            $getData['totalMemberOverlapDcPrice'],
            $getData['totalCouponGoodsDcPrice'],
            $getData['totalCouponOrderDcPrice'],
            $getData['totalMemberDeliveryDcPrice'],
            $getData['totalCouponDeliveryDcPrice'],
            $getData['totalEnuriDcPrice'],
            $getData['totalMyappDcPrice'],
        ];
        $getData['totalDcPrice'] = array_sum($totalDcPriceArray);

        //총 부가결제 금액
        $getData['totalUseAddedPrice'] = $getData['useMileage']+$getData['useDeposit'];

        //총 주문 금액 : 총 상품금액 + 총 관세 + 총 배송비 - 총 할인금액
        // 모아컴즈 HD : 20221012 : 총관세 추가
        $getData['totalOrderPrice'] = $getData['totalGoodsPrice'] + $getData['totalGoodsDuty'] + $getData['totalDeliveryCharge'] - $getData['totalDcPrice'];

        //총 실 결제금액
        // 모아컴즈 HD : 20221012 : 총관세 추가
        $getData['totalRealSettlePrice'] = $getData['realTaxSupplyPrice'] + $getData['realTaxVatPrice'] + $getData['realTaxFreePrice'] + $getData['totalGoodsDuty'];

        // 주문 정보(주문자/수취인) 처리
        $getData['receiverPhone'] = explode('-', $getData['receiverPhone']);
        $getData['receiverCellPhone'] = explode('-', $getData['receiverCellPhone']);

        // PG 결과 처리
        $getData['pgSettleNm'] = explode(STR_DIVISION, $getData['pgSettleNm']);
        $getData['pgSettleCd'] = explode(STR_DIVISION, $getData['pgSettleCd']);

        // 전체 주문 상태
        $getData['orderStatusStr'] = $this->getOrderStatusAdmin($getData['orderStatus']);

        // 주문 채널 정보
        $getData['orderChannelFl'] = $getData['orderChannelFl'];
        $getData['orderChannelFlStr'] = $this->getOrderChannel($getData['orderChannelFl']);

        $getData['batchInvoiceInputDisabled'] = '';
        if ($getData['orderChannelFl'] == 'naverpay') {  //네이버페이 배송일괄처리 기능 막기(배송중,배송완료,구매확정)
            if (in_array(substr($getData['orderStatus'], 0, 1), ['d', 's', 'b'])) {
                $getData['batchInvoiceInputDisabled'] = 'disabled="disabled"';
            }
        }

        if ($getData['receiptFl'] == 'r') {
            // 주문 현금영수증 정보
            $cashReceipt = \App::load('\\Component\\Payment\\CashReceipt');
            $getData['cash'] = $cashReceipt->getOrderCashReceipt($orderNo);
        }

        if ($getData['receiptFl'] == 't') {
            // 주문 세금계산서 정보
            $tax = \App::load('\\Component\\Order\\Tax');
            $getData['tax'] = $tax->getOrderTaxInvoice($orderNo);
        }

        // 주문 사은품 정보 (공급사 로그인시 특정 공급사의 사은품만 가져오기)
        $loginedScmNo = Manager::isProvider() ? Session::get('manager.scmNo') : null;
        $getData['gift'] = $this->getOrderGift($orderNo, $loginedScmNo, 40);
        unset($loginedScmNo);

        //복수배송지 사용 여부에 따라 페이지 노출시 scmNo 의 키를 order info sno 로 교체한다.
        $orderMultiShipping = App::load('\\Component\\Order\\OrderMultiShipping');
        $useMultiShippingKey = $orderMultiShipping->checkChangeOrderListKey($getData['multiShippingFl']);

        // 주문 상품 정보
        $orderGoods = $this->getOrderGoodsData($orderNo, $orderGoodsNo, $handleSno, null, 'admin', true, true, $statusMode, $excludeStatus, false, $useMultiShippingKey);

        //복수배송지를 사용 중이며 리스트에서 노출시킬 목적으로만 사용중이면 주문데이터 배열의 scmNo 를 orderInfoSno로 대체한다. : true 일시
        $getData['useMultiShippingKey'] = $useMultiShippingKey;

        //복수배송지가 사용된 주문건 일시 주문데이터에 order info 데이터를 따로 저장해둔다.
        if($getData['multiShippingFl'] === 'y'){
            $orderInfoSnoArr = [];
            if(Manager::isProvider()){
                foreach ($orderGoods as $scmNo => $dataVal) {
                    foreach ($dataVal as $key => $val) {
                        if($val['scmNo'] != Session::get('manager.scmNo')){
                            continue;
                        }

                        $orderInfoSnoArr[] = $val['orderInfoSno'];
                    }
                }
            }
            $getData['multiShippingList'] = $this->getOrderInfo($orderNo, true, 'orderInfoCd asc', $orderInfoSnoArr);
            if(Manager::isProvider()) {
                $getData = $orderMultiShipping->changeReceiverData($getData, $getData['multiShippingList']);
            }
        }

        // 현재 주문 상태코드 (한자리)
        if (empty($getData['orderStatus']) === false) {
            $getData['statusMode'] = substr($getData['orderStatus'], 0, 1);
        } else {
            // 주문테이블에 상태가 없는 경우 마지막 상품의 주문상태에 따른다
            foreach ($orderGoods as $sVal) {
                foreach ($sVal as $gVal) {
                    if (!in_array($gVal['orderStatus'], $this->statusExcludeCd)) {
                        $getData['statusMode'] = substr($gVal['orderStatus'], 0, 1);
                        break;
                    }
                }
            }
        }

        // 주문 상품이 없는 경우 false 리턴
        if (!$orderGoods) {
            return false;
        }

        // 공급사로 로그인시 합계 금액 재계산을 위해 초기화 처리
        if (Manager::isProvider()) {
            $getData['totalGoodsPrice'] = 0;
        }

        //리스트 그리드 항목에 브랜드가 있을경우 브랜드 정보 포함
        if(array_key_exists('brandNm', $this->orderGridConfigList)){
            $brandData = [];
            $brand = \App::load('\\Component\\Category\\Brand');
            $brandOriginalData = $brand->getCategoryData(null, null, 'cateNm');
            if(count($brandOriginalData) > 0){
                $brandData = array_combine(array_column($brandOriginalData, 'cateCd'), array_column($brandOriginalData, 'cateNm'));
            }
        }

        // 해외배송 보험료 한번만 처리
        $onlyOverseasInsurance = false;

        // 주문상내 금액계산 초기화
        $getData['dashBoardPrice']['settlePrice'] = 0;
        $getData['dashBoardPrice']['dueSettlePrice'] = 0;
        $getData['dashBoardPrice']['cancelPrice'] = 0;
        $getData['dashBoardPrice']['dueCancelPrice'] = 0;
        $getData['dashBoardPrice']['refundPrice'] = 0;
        $getData['dashBoardPrice']['dueRefundPrice'] = 0;

        // 상품리스트 UI 처리용 변수 설정 및 공급사 로그인 여부에 따른 데이터 설정
        $totalProductDiscountAmount = 0; //상품별 할인액(즉시 할인+상품 할인 쿠폰+복수 구매 할인)
        $totalProductImmediateDiscountAmount = 0; //상품별 즉시 할인
        $totalProductProductDiscountAmount = 0; //상품별 상품 할인 쿠폰금액
        $totalSellerBurdenDiscountAmount = 0; //상품별 할인액 중 판매자 비용 부담 금액
        $totalFirstSellerBurdenDiscountAmount = 0; //최초 상품별 할인액 중 판매자 비용 부담 금액
        $totalSellerBurdenProductDiscountAmount = 0; //판매자 부담 상품 할인 쿠폰 금액

        $totalDeliveryDiscountAmount = 0;    //배송비할인금액
        $totalTotalProductAmount = 0;    //상품주문금액(할인전금액)
        $totalTotalPaymentAmount = 0;    //총 결제 금액(할인 적용 후 금액)
        $totalSectionDeliveryFee = 0;    //지역별 추가배송비
        $totalDeliveryFeeAmount = 0; //배송비
        $totalAddGoodsPrice = 0;    //추가상품
        $_naverpayDelivery = [];
        $delivery = new Delivery();
        foreach ($orderGoods as $scmNo => $dataVal) {
            // 공급사로 로그인한 경우 처리 해당 공급사 상품만 보여지도록 수정 처리
            if($useMultiShippingKey !== true){
                if (Manager::isProvider()) {
                    if ($scmNo != Session::get('manager.scmNo')) {
                        continue;
                    }
                }
            }

            foreach ($dataVal as $key => $val) {
                $deliveryPolicy = json_decode($val['deliveryPolicy'], true);
                $val['sameGoodsDeliveryFl'] = $deliveryPolicy['sameGoodsDeliveryFl'];

                // 공급사로 로그인시 합계 금액 재계산
                if (Manager::isProvider()) {
                    //복수배송지를 사용하여 배열의 $scmNo 가 order info sno 로 대체된 경우 $val 로 공급사 체크
                    if($useMultiShippingKey === true){
                        if ($val['scmNo'] != Session::get('manager.scmNo')) {
                            continue;
                        }
                    }
                    if(substr($val['orderStatus'], 0, 1) !== 'e'){
                        $getData['totalGoodsPrice'] += (($val['goodsPrice'] + $val['optionPrice'] + $val['optionTextPrice']) * $val['goodsCnt']) + $val['addGoodsPrice'];
                    }
                }

                // 할인금액
                // 모아컴즈 HD : 20221012 : 상품관세 금액 합산
                $currentSettlePrice = (($val['goodsPrice'] + $val['optionPrice'] + $val['optionTextPrice']) * $val['goodsCnt']) + $val['addGoodsPrice'] + $val['goodsDutySum'] - ($val['goodsDcPrice'] + $val['totalMemberDcPrice'] + $val['totalMemberOverlapDcPrice'] + $val['totalCouponGoodsDcPrice'] + $val['divisionUseDeposit'] + $val['divisionUseMileage'] + $val['totalDivisionCouponOrderDcPrice'] + $val['enuri']);

                if ($this->useMyapp) { // 마이앱 사용에 따른 분기 처리
                    $currentSettlePrice += $val['myappDcPrice'];
                }

                // 해외배송 보험료 (해당 루프에서 단 한번만 처리)
                if ($onlyOverseasInsurance === false && isset($val['deliveryInsuranceFee']) && $val['deliveryInsuranceFee'] > 0) {
                    $currentSettlePrice += $val['deliveryInsuranceFee'];
                    $onlyOverseasInsurance = true;
                }

                // 주문상세내 금액 계산
                if (!in_array($val['orderStatus'], ['o1', 'c1', 'c2', 'c3', 'c4', 'r3']) && substr($val['orderStatus'], 0, 1) !== 'e') {
                    $getData['dashBoardPrice']['settlePrice'] += $currentSettlePrice;
                }
                if (in_array($val['orderStatus'], ['o1'])) {
                    $getData['dashBoardPrice']['dueSettlePrice'] += $currentSettlePrice;
                }
                if (in_array($val['orderStatus'], ['c1', 'c2', 'c3', 'c4'])) {
                    // $gVal['handleSno'] 값으로 orderHandle에 기록된 취소 예치금 마일리지 값 가져와서 계산
                    $aHandleInfo = $this->getOrderHandleInfo($val['handleSno']);
                    $getData['dashBoardPrice']['cancelPrice'] += (($val['goodsPrice'] + $val['optionPrice'] + $val['optionTextPrice']) * $val['goodsCnt']) + $val['addGoodsPrice'] - ($val['goodsDcPrice'] + $val['totalMemberDcPrice'] + $val['totalMemberOverlapDcPrice'] + $val['totalCouponGoodsDcPrice'] + $aHandleInfo['refundUseDeposit'] + $aHandleInfo['refundUseMileage'] + $val['totalDivisionCouponOrderDcPrice'] + $val['enuri']);

                    // 마이앱 사용에 따른 분기 처리
                    if ($this->useMyapp) {
                        $getData['dashBoardPrice']['cancelPrice'] += $val['myappDcPrice'];
                    }

                }
                if (in_array($val['orderStatus'], ['r3'])) {
                    $getData['dashBoardPrice']['refundPrice'] += ($val['refundPrice']+$val['refundDeliveryInsuranceFee']);
                }
                if (in_array($val['orderStatus'], ['r1', 'r2'])) {
                    $getData['dashBoardPrice']['dueRefundPrice'] += $currentSettlePrice;
                }

                $val['brandNm'] = $brandData[$val['brandCd']];

                // 상품명에 html 태그 제거
                $val['goodsNm'] = StringUtils::xssClean(html_entity_decode($val['goodsNm']));
                $disableInputTrackNumber = false;
                $hideDeliveryCompanySelectBox = false;
                $val['changeStatusDisabled'] = '';
                if ($getData['orderChannelFl'] == 'naverpay') {
                    $naverPay = new NaverPay();
                    $checkoutData = $val['checkoutData'];
                    $deliveryMethod = $naverPay->getDeliveryMethod($checkoutData);
                    $val['apiDeliveryDataText'] = $deliveryMethod;
                    //체크아웃 배송데이터에 상품번호 / 택배사 코드 /송장번호가 있으면
                    if (in_array($val['orderStatus'], ['s1', 'd1', 'd2']) && $checkoutData['deliveryData']['TrackingNumber']) {
                        $hideDeliveryCompanySelectBox = true;
                        if(!$val['deliveryMethodFl'] || $val['deliveryMethodFl'] === 'delivery'){
                            $disableInputTrackNumber = false;
                        }
                        else{
                            $disableInputTrackNumber = true;
                        }

                        $deliveryCompany = $delivery->getDeliveryCompany($checkoutData['deliveryData']['DeliveryCompany'], true, 'naverpay')[0]['companyName'];
                        if($val['deliveryMethodFl']){
                            $val['apiDeliveryDataText'] = $delivery->deliveryMethodList['name'][$val['deliveryMethodFl']];
                        }
                        else {
                            $val['apiDeliveryDataText'] = $naverPay->getDeliveryMethod($checkoutData);
                        }

                        $val['apiDeliveryDataText'] .= '<br>' . $deliveryCompany;
                        $val['invoiceNo'] = $checkoutData['deliveryData']['TrackingNumber'];
                    }

                    //상품별 할인액(즉시 할인+상품 할인 쿠폰+복수 구매 할인)
                    $val['naverpay']['ProductDiscountAmount'] = $checkoutData['orderGoodsData']['ProductDiscountAmount'];
                    $val['naverpay']['ProductProductDiscountAmount'] = $checkoutData['orderGoodsData']['ProductProductDiscountAmount']; //쿠폰금액
                    $val['naverpay']['ProductImmediateDiscountAmount'] = $checkoutData['orderGoodsData']['ProductImmediateDiscountAmount']; //즉시할인
                    $val['naverpay']['SellerBurdenDiscountAmount'] = $checkoutData['orderGoodsData']['SellerBurdenDiscountAmount']; //판매자부담할인
                    $val['naverpay']['FirstSellerBurdenDiscountAmount'] = $checkoutData['orderGoodsData']['FirstSellerBurdenDiscountAmount']; //최초 판매자부담할인

                    $val['naverpay']['DeliveryDiscountAmount'] = $checkoutData['orderGoodsData']['DeliveryDiscountAmount'];    //배송비할인금액
                    $val['naverpay']['TotalProductAmount'] = $checkoutData['orderGoodsData']['TotalProductAmount'];  //상품주문금액(할인전금액)
                    $val['naverpay']['TotalPaymentAmount'] = $checkoutData['orderGoodsData']['TotalPaymentAmount'];  //총 결제 금액(할인 적용 후 금액)
                    $val['naverpay']['SectionDeliveryFee'] = $checkoutData['orderGoodsData']['SectionDeliveryFee'];  //지역별 추가 배송비
                    $val['naverpay']['DeliveryFeeAmount'] = $checkoutData['orderGoodsData']['DeliveryFeeAmount'];  //배송비
                    $totalProductDiscountAmount += $val['naverpay']['ProductDiscountAmount'];
                    $totalProductImmediateDiscountAmount += $val['naverpay']['ProductImmediateDiscountAmount'];
                    $totalProductProductDiscountAmount += $val['naverpay']['ProductProductDiscountAmount'];
                    $totalSellerBurdenDiscountAmount += $val['naverpay']['SellerBurdenDiscountAmount'];
                    $totalFirstSellerBurdenDiscountAmount += $val['naverpay']['FirstSellerBurdenDiscountAmount'];


                    $totalAddGoodsPrice += $val['addGoodsPrice'];
                    $totalTotalProductAmount += $val['naverpay']['TotalProductAmount'];
                    $totalTotalPaymentAmount += $val['naverpay']['TotalPaymentAmount'];
                    $totalDeliveryDiscountAmount += $val['naverpay']['DeliveryDiscountAmount'];
                    if ($val['goodsDeliveryCollectFl'] == 'pre') {
                        $_naverpayDelivery[$checkoutData['orderGoodsData']['PackageNumber']]['fee'] = $val['naverpay']['DeliveryFeeAmount'];
                        $_naverpayDelivery[$checkoutData['orderGoodsData']['PackageNumber']]['section'] = $val['naverpay']['SectionDeliveryFee'];
                    }

                    if ($naverpayStatusText = $naverPay->getStatusText($checkoutData,$val['orderStatus'])) {
                        $naverImg = sprintf("<img src='%s' > ", \UserFilePath::adminSkin('gd_share', 'img', 'channel_icon', 'naverpay.gif')->www());
                        if($val['naverpayStatus']['code'] == 'RejectReturn'){
                            $val['orderStatusStr'] .= '<div class="js-btn-naverpay-status-detail" data-sno="'.$val['sno'].'" data-info="'.$val['naverpayStatus']['text'].'">(' . $naverImg . $naverpayStatusText . ')</div>';
                        }
                        else if($val['naverpayStatus']['code'] == 'WithholdReturn'){ //반품보류

                            $val['orderStatusStr'] .= '<div class="js-btn-naverpay-status-detail" data-sno="'.$val['sno'].'" data-info="'.$val['naverpayStatus']['text'].'">(' . $naverImg . $naverpayStatusText . ')</div>';
                        }
                        else if($val['naverpayStatus']['code'] == 'WithholdExchange'){ //교환보류
                            $val['orderStatusStr'] .= '<div class="js-btn-naverpay-status-detail" data-sno="'.$val['sno'].'" data-info="'.$val['naverpayStatus']['text'].'">(' . $naverImg . $naverpayStatusText . ')</div>';
                        }
                        else if($val['naverpayStatus']['code'] == 'ReDeliveryExchange'){ //교환재배송
                            $val['orderStatusStr'] .= '<div class="js-btn-naverpay-status-detail" data-sno="'.$val['sno'].'" data-info="'.$val['naverpayStatus']['text'].'">(' . $naverImg . $naverpayStatusText . ')</div>';
                        }
                        else if($val['naverpayStatus']['code'] == 'RejectExchange'){ //교환거부
                            $val['orderStatusStr'] .= '<div class="js-btn-naverpay-status-detail" data-sno="'.$val['sno'].'" data-info="'.$val['naverpayStatus']['text'].'">(' . $naverImg . $naverpayStatusText . ')</div>';
                        }
                        else {
                            $val['orderStatusStr'] .= '<br>(' . $naverImg . $naverpayStatusText . ')';
                        }
                    }

                    //주문데이터 상태기준
                    if (in_array($getData['orderStatus'], ['o1', 'd1', 'd2', 's1'])) {
                        $val['changeStatusDisabled'] = 'disabled';
                    }
                }

                $val['disableInputTrackNumber'] = $disableInputTrackNumber ? 'y' : 'n';
                $val['hideDeliveryCompanySelectBox'] = $hideDeliveryCompanySelectBox ? 'y' : 'n';
                if ($orderBasic['userHandleFl'] == 'y' && (!Manager::isProvider() && $orderBasic['userHandleAdmFl'] == 'y') || (Manager::isProvider() && $orderBasic['userHandleScmFl'] == 'y')) {
                    $val['userHandleInfo'] = $this->getUserHandleInfo($orderNo, $val['sno']);
                }

                if($useMultiShippingKey === true){
                    // 복수배송지 사용시 상품배열을 [orderInfoSno][orderDeliverySno][goods]의 3차 배열로 재구성
                    $getData['goods'][$val['orderInfoSno']][$val['orderDeliverySno']][] = $val;
                }
                else {
                    // 상품배열을 [SCM][Delivery][goods]의 3차 배열로 재구성
                    $getData['goods'][$scmNo][$val['deliverySno']][] = $val;
                }
                $infoSno = $val['orderInfoSno'] > 0 ? $val['orderInfoSno'] : $getData['infoSno'];
                if ($val['goodsType'] == 'goods' && ($val['deliveryMethodFl'] == 'visit' || empty($val['visitAddress']) === false) && in_array($val['sno'], $getData['checkoutData']['goodsSno']) === true) {
                    $getData['visitDelivery'][$infoSno][$val['sno']] = $val['deliverySno'];
                    $getData['visitAddressInfo'][$infoSno][$val['sno']] = $val['visitAddress'];
                    $getData['deliveryMethodFl'][$infoSno][$val['sno']] = $val['deliveryMethodFl'];
                }
                // 테이블 UI 표현을 위한 변수
                $addGoodsCnt = $val['addGoodsCnt'];
                //복수배송지 사용시 키 교체
                if($useMultiShippingKey === true){
                    $getData['cnt']['multiShipping'][$val['orderInfoSno']] += 1 + $addGoodsCnt;
                }
                else {
                    $getData['cnt']['scm'][$scmNo] += 1 + $addGoodsCnt;
                }
                $deliveryUniqueKey = $val['deliverySno'] . '-' . $val['orderDeliverySno'];
                $getData['cnt']['delivery'][$deliveryUniqueKey] += 1 + $addGoodsCnt;
//                $getData['cnt']['delivery'][$val['deliverySno']] += 1 + $addGoodsCnt;
                $getData['cnt']['goods']['all'] += 1 + $addGoodsCnt;
                $getData['cnt']['goods']['goods'] += 1;
                $getData['cnt']['goods']['addGoods'] += $addGoodsCnt;
            }
        }
        $getData['naverpay']['GeneralPaymentAmount'] = $checkoutData['orderData']['GeneralPaymentAmount'];  //네이버페이 실결제금액
        $getData['naverpay']['OrderDiscountAmount'] = $checkoutData['orderData']['OrderDiscountAmount'];  //네이버페이 주문할인
        $getData['naverpay']['NaverMileagePaymentAmount'] = $checkoutData['orderData']['NaverMileagePaymentAmount'];  //네이버페이 포인트
        $getData['naverpay']['ChargeAmountPaymentAmount'] = $checkoutData['orderData']['ChargeAmountPaymentAmount'];  //충전금-네이버페이에서 결제를 통한 충전
        $getData['naverpay']['PayLaterPaymentAmount'] = $checkoutData['orderData']['PayLaterPaymentAmount'];  //네이버페이 후불결제금액
        $getData['naverpay']['totalAddGoodsPrice'] = $totalAddGoodsPrice;  //추가상품금액
        $getData['naverpay']['totalProductDiscountAmount'] = $totalProductDiscountAmount;
        $getData['naverpay']['totalProductImmediateDiscountAmount'] = $totalProductImmediateDiscountAmount;
        $getData['naverpay']['totalProductProductDiscountAmount'] = $totalProductProductDiscountAmount;
        $getData['naverpay']['totalSellerBurdenDiscountAmount'] = $totalSellerBurdenDiscountAmount;
        $getData['naverpay']['totalFirstSellerBurdenDiscountAmount'] = $totalFirstSellerBurdenDiscountAmount;

        $getData['naverpay']['totalDeliveryDiscountAmount'] = $totalDeliveryDiscountAmount;
        $getData['naverpay']['totalTotalProductAmount'] = $totalTotalProductAmount;
        $getData['naverpay']['totalTotalPaymentAmount'] = $totalTotalPaymentAmount;
        foreach ($_naverpayDelivery as $key => $val) {
            $totalSectionDeliveryFee += $val['section'];
            $totalDeliveryFeeAmount += $val['fee'];
        }
        $getData['naverpay']['totalSectionDeliveryFee'] = $totalSectionDeliveryFee;
        $getData['naverpay']['totalDeliveryFeeAmount'] = $totalDeliveryFeeAmount;

        $getData['naverpay']['totalDiscount'] = $totalProductDiscountAmount + $totalDeliveryDiscountAmount + $getData['naverpay']['NaverMileagePaymentAmount'] + $getData['naverpay']['ChargeAmountPaymentAmount'];
        $getData['naverpay']['priceInfo'] = sprintf(__('총 상품주문금액(%s)  + 배송비(%s) + 추가 지역별배송비(%s) - 네이버페이 할인금액(%s)'), gd_currency_display($totalTotalProductAmount), gd_currency_display($totalDeliveryFeeAmount), gd_currency_display($totalSectionDeliveryFee), gd_currency_display($getData['naverpay']['totalDiscount']));

        $getData['naverpay']['discountInfo'] = sprintf(__('쿠폰할인금액(%s)(판매자부담할인금액(%s))  + 배송비할인금액(%s) + 네이버 포인트(%s) + 네이버 충전금(%s) + 즉시할인금액(%s) + 네이버 후불결제(%s)'), gd_currency_display($totalProductProductDiscountAmount), gd_currency_display($totalSellerBurdenDiscountAmount), gd_currency_display($totalDeliveryDiscountAmount), gd_currency_display($getData['naverpay']['NaverMileagePaymentAmount']), gd_currency_display($getData['naverpay']['ChargeAmountPaymentAmount']), gd_currency_display($totalProductImmediateDiscountAmount), gd_currency_display($getData['naverpay']['PayLaterPaymentAmount']));

        $deliveryUniqueKey = '';
        $aCancelDeliveryKey = array(); // 품목 하나가 부분으로 취소되서 품목수가 나뉘어진경우 취소배송비 중복계산이 안되도록 체크하기위해서 orderDeliverySno로 키값 저장&체크 todo 취소부분 환불과 맞추면 다 삭제될 내용
        // 전체 정책별 배송비와 지역별 배송비의 총합 구하기
        foreach ($getData['goods'] as $sKey => $sVal) {
            foreach ($sVal as $dKey => $dVal) {
//                $dVal = array_shift($dVal);
                foreach ($dVal as $gKey => $gVal) {
                    $realDeliveryTaxSum = array_sum([
                        $gVal['realTaxSupplyDeliveryCharge'],
                        $gVal['realTaxVatDeliveryCharge'],
                        $gVal['realTaxFreeDeliveryCharge'],
                    ]);
                    // 전체 배송비 계산 (주문상품추가/주문타상품교환으로 같은 배송비 조건(deliverySno)이더라도 주문배송비(orderDeliverySno)가 추가된다
                    $deliveryKeyCheck = $gVal['deliverySno'] . '-' . $gVal['orderDeliverySno'];
                    if ($deliveryKeyCheck == $deliveryUniqueKey) {
                        if (in_array($gVal['orderStatus'], ['c1', 'c2', 'c3', 'c4'])) {
                            $tempCancelDeliveryKey = substr($gVal['orderStatus'], 0, 1) . '-' . $gVal['orderDeliverySno'];
                            if (!in_array($tempCancelDeliveryKey, $aCancelDeliveryKey)) {
                                // $gVal['handleSno'] 값으로 orderHandle에 기록된 취소 배송비 값 가져와서 계산
                                $aHandleInfo = $this->getOrderHandleInfo($gVal['handleSno']);
                                $aDeliveryOriginalInfo = $this->getOrderDeliveryOriginal($gVal['orderDeliverySno']);
                                $getData['dashBoardPrice']['cancelPrice'] += $aHandleInfo['refundDeliveryCharge'] - ($aDeliveryOriginalInfo['divisionMemberDeliveryDcPrice'] - $gVal['divisionMemberDeliveryDcPrice']);
                                $aCancelDeliveryKey[] = $tempCancelDeliveryKey;
                            }
                        }
                    } else {
                        // 주문상세내 배송비 금액 합산
                        if (!in_array($gVal['orderStatus'], ['o1', 'c1', 'c2', 'c3', 'c4'])) {
                            $getData['dashBoardPrice']['settlePrice'] += $realDeliveryTaxSum;
                        }
                        if (in_array($gVal['orderStatus'], ['o1'])) {
                            $getData['dashBoardPrice']['dueSettlePrice'] += $realDeliveryTaxSum;
                        }
                        if (in_array($gVal['orderStatus'], ['c1', 'c2', 'c3', 'c4'])) {
                            $tempCancelDeliveryKey = substr($gVal['orderStatus'], 0, 1) . '-' . $gVal['orderDeliverySno'];
                            if (!in_array($tempCancelDeliveryKey, $aCancelDeliveryKey)) {
                                // $gVal['handleSno'] 값으로 orderHandle에 기록된 취소 배송비 값 가져와서 계산
                                $aHandleInfo = $this->getOrderHandleInfo($gVal['handleSno']);
                                $aDeliveryOriginalInfo = $this->getOrderDeliveryOriginal($gVal['orderDeliverySno']);
                                $getData['dashBoardPrice']['cancelPrice'] += $aHandleInfo['refundDeliveryCharge'] - ($aDeliveryOriginalInfo['divisionMemberDeliveryDcPrice'] - $gVal['divisionMemberDeliveryDcPrice']);
                                $aCancelDeliveryKey[] = $tempCancelDeliveryKey;
                            }
                        }
                        if (in_array($gVal['orderStatus'], ['r1', 'r2'])) {
                            $getData['dashBoardPrice']['dueRefundPrice'] += $realDeliveryTaxSum;
                        }
                        $getData['totalDeliveryPolicyCharge'] += $gVal['deliveryPolicyCharge'];
                        $getData['totalDeliveryAreaCharge'] += $gVal['deliveryAreaCharge'];
                        $getData['totalTaxSupplyDeliveryCharge'] += $gVal['taxSupplyDeliveryCharge'];
                        $getData['totalTaxVatDeliveryCharge'] += $gVal['taxVatDeliveryCharge'];
                        $getData['totalTaxFreeDeliveryCharge'] += $gVal['taxFreeDeliveryCharge'];

                        // 배송무게 계산
                        $getData['totalDeliveryWeights'] = json_decode($gVal['deliveryWeightInfo'], true);
                    }
                    $deliveryUniqueKey = $deliveryKeyCheck;

                    // 해당 주문의 배송비es_orderDelivery.sno에 대한 배송비 세율정보
                    $getData['deliveryTaxInfo'][$gVal['orderDeliverySno']] = explode(STR_DIVISION, $gVal['deliveryTaxInfo']);
                    $getData['deliveryPriceInfo'][$gVal['orderDeliverySno']]['iPrice'] = $gVal['realTaxSupplyDeliveryCharge'] + $gVal['realTaxVatDeliveryCharge'] + $gVal['realTaxFreeDeliveryCharge'] + $gVal['divisionDeliveryUseDeposit'] + $gVal['divisionDeliveryUseMileage'];
                    $getData['deliveryPriceInfo'][$gVal['orderDeliverySno']]['iCoupon'] = $gVal['divisionDeliveryCharge'];
                }
            }
        }

        if (Manager::isProvider()) {
            $getData = $this->getProviderTotalPrice($getData);
        }

        // 주문상담내역 추가
        $getData['consult'] = $this->getOrderConsult($orderNo);

        // 안심번호 기간만료시 상태값 변경하여 리턴
        if ($getData['receiverUseSafeNumberFl'] == 'y' && empty($getData['receiverSafeNumber']) == false && empty($getData['receiverSafeNumberDt']) == false && DateTimeUtils::intervalDay($getData['receiverSafeNumberDt'], date('Y-m-d H:i:s')) > 30) {
            $getData['receiverUseSafeNumberFl'] = 'e';
        }

        if ($getData['multiShippingFl'] == 'y' && count($getData['multiShippingList']) > 0) {
            foreach ($getData['multiShippingList'] as $mKey => $mVal) {
                if ($mVal['receiverUseSafeNumberFl'] == 'y' && empty($mVal['receiverSafeNumber']) == false && empty($getData['receiverSafeNumberDt']) == false && DateTimeUtils::intervalDay($mVal['receiverSafeNumberDt'], date('Y-m-d H:i:s')) > 30) {
                    $getData['multiShippingList'][$mKey]['receiverUseSafeNumberFl'] = 'e';
                }
            }
        }

        if ($getData['orderChannelFl'] == 'payco') {
            $paycoDataFiled = 'fintechData';
            if ($getData['orderMethod'] == 'CHECKOUT') {
                $paycoDataFiled = 'checkoutData';
            }
            $getData['paycoData'] = json_decode($getData[$paycoDataFiled], true);
        }

        return $getData;
    }

    /**
     * 환불처리 페이지 정보
     *
     * @param string $orderNo 주문 번호
     * @param null $orderGoodsNo
     * @param integer $handleSno 반품/교환/환불 테이블 번호
     *
     * @param string $statusMode
     * @param array $excludeStatus 제외할 주문상태 값
     * @param string $orderStatusMode 주문상세페이지 로드시 내역 종류
     * @param int $statusFl 환불처리 여부
     *
     * @return array|bool 주문 상세정보
     * @throws Exception
     */
    public function getRefundOrderView($orderNo, $orderGoodsNo = null, $handleSno = null, $statusMode = null, $excludeStatus = null, $orderStatusMode = null, $statusFl)
    {
        // 주문번호 체크
        if (Validator::required($orderNo, true) === false) {
            throw new Exception(__('주문번호은(는) 필수 항목 입니다.'));
        }

        if(trim($orderStatusMode) !== ''){
            //주문리스트 그리드 설정
            $orderAdminGrid = \App::load('\\Component\\Order\\OrderAdminGrid');
            $orderAdminGridMode = $orderAdminGrid->getOrderAdminGridMode($orderStatusMode);
            $this->orderGridConfigList = $orderAdminGrid->getSelectOrderGridConfigList($orderAdminGridMode);
        }

        // 주문 기본 정보
        $getData = $this->getOrderData($orderNo);

        // 주문 데이타 체크
        if (empty($getData) === true) {
            throw new Exception(sprintf(__('[%s] 주문 정보가 존재하지 않습니다.'), $orderNo));
        }

        // 멀티상점 데이터 병합 (멀티상점의 regDt가 병합되 잘못된 데이터가 추가되어 unset 처리함)
        $mallData = $this->getMultiShopName($getData['mallSno']);
        unset($mallData['regDt'], $mallData['modDt']);
        if (empty($mallData) === false) {
            $getData = array_merge($getData, $mallData);
        }

        // 주문 기본 정보
        $orderBasic = gd_policy('order.basic');
        if (($orderBasic['userHandleAdmFl'] == 'y' && $orderBasic['userHandleScmFl'] == 'y') === false) {
            unset($orderBasic['userHandleScmFl']);
        }

        // 리스트 그리드 항목 설정
        if (empty($this->orderGridConfigList) === false) {
            $getData['orderGridConfigList'] = $this->orderGridConfigList;
        }

        // 환불완료인경우 orderHandle정보 가져온다
        if ($statusFl == 0) {
            $tempOrderHandle = $this->getOrderHandle($orderNo);
            $aOrderHandle = null;
            if (!empty($tempOrderHandle)) {
                foreach ($tempOrderHandle as $k => $v) {
                    $aOrderHandle[$v['sno']] = $v;
                }
            }
        }

        // 멀티상점 기준몰 여부
        $getData['isDefaultMall'] = $this->isDefaultMall($getData['mallSno']);

        // 멀티상점 환율 기본 정보
        $getData['currencyPolicy'] = json_decode($getData['currencyPolicy'], true);
        $getData['exchangeRatePolicy'] = json_decode($getData['exchangeRatePolicy'], true);
        $getData['currencyIsoCode'] = $getData['currencyPolicy']['isoCode'];
        $getData['exchangeRate'] = $getData['exchangeRatePolicy']['exchangeRate' . $getData['currencyPolicy']['isoCode']];

        //총 할인금액
        $totalDcPriceArray = [
            $getData['totalGoodsDcPrice'],
            $getData['totalMemberDcPrice'],
            $getData['totalMemberOverlapDcPrice'],
            $getData['totalCouponGoodsDcPrice'],
            $getData['totalCouponOrderDcPrice'],
            $getData['totalMemberDeliveryDcPrice'],
            $getData['totalCouponDeliveryDcPrice'],
            $getData['totalEnuriDcPrice'],
        ];

        // 마이앱 사용에 따른 분기 처리
        if ($this->useMyapp) {
            array_push($totalDcPriceArray, $getData['totalMyappDcPrice']);
        }

        $getData['totalDcPrice'] = array_sum($totalDcPriceArray);

        //총 부가결제 금액
        $getData['totalUseAddedPrice'] = $getData['useMileage']+$getData['useDeposit'];

        //총 주문 금액 : 총 상품금액 + 총 배송비 - 총 할인금액
        $getData['totalOrderPrice'] = $getData['totalGoodsPrice'] + $getData['totalDeliveryCharge'] - $getData['totalDcPrice'];

        //총 실 결제금액
        $getData['totalRealSettlePrice'] = $getData['realTaxSupplyPrice'] + $getData['realTaxVatPrice'] + $getData['realTaxFreePrice'];

        // 주문 정보(주문자/수취인) 처리
        $getData['receiverPhone'] = explode('-', $getData['receiverPhone']);
        $getData['receiverCellPhone'] = explode('-', $getData['receiverCellPhone']);

        // PG 결과 처리
        $getData['pgSettleNm'] = explode(STR_DIVISION, $getData['pgSettleNm']);
        $getData['pgSettleCd'] = explode(STR_DIVISION, $getData['pgSettleCd']);

        // 전체 주문 상태
        $getData['orderStatusStr'] = $this->getOrderStatusAdmin($getData['orderStatus']);

        // 주문 채널 정보
        $getData['orderChannelFl'] = $getData['orderChannelFl'];
        $getData['orderChannelFlStr'] = $this->getOrderChannel($getData['orderChannelFl']);

        $getData['batchInvoiceInputDisabled'] = '';

        if ($getData['receiptFl'] == 'r') {
            // 주문 현금영수증 정보
            $cashReceipt = \App::load('\\Component\\Payment\\CashReceipt');
            $getData['cash'] = $cashReceipt->getOrderCashReceipt($orderNo);
        }

        if ($getData['receiptFl'] == 't') {
            // 주문 세금계산서 정보
            $tax = \App::load('\\Component\\Order\\Tax');
            $getData['tax'] = $tax->getOrderTaxInvoice($orderNo);
        }

        //복수배송지 사용 여부에 따라 페이지 노출시 scmNo 의 키를 order info sno 로 교체한다.
        $orderMultiShipping = App::load('\\Component\\Order\\OrderMultiShipping');
        $useMultiShippingKey = $orderMultiShipping->checkChangeOrderListKey($getData['multiShippingFl']);

        // 주문 상품 정보
        $orderGoods = $this->getOrderGoodsData($orderNo, $orderGoodsNo, null, null, 'admin', true, true, null, $excludeStatus, false, $useMultiShippingKey);

        //복수배송지를 사용 중이며 리스트에서 노출시킬 목적으로만 사용중이면 주문데이터 배열의 scmNo 를 orderInfoSno로 대체한다. : true 일시
        $getData['useMultiShippingKey'] = $useMultiShippingKey;

        //복수배송지가 사용된 주문건 일시 주문데이터에 order info 데이터를 따로 저장해둔다.
        if($getData['multiShippingFl'] === 'y'){
            $orderInfoSnoArr = [];
            if(Manager::isProvider()){
                foreach ($orderGoods as $scmNo => $dataVal) {
                    foreach ($dataVal as $key => $val) {
                        if($val['scmNo'] != Session::get('manager.scmNo')){
                            continue;
                        }

                        $orderInfoSnoArr[] = $val['orderInfoSno'];
                    }
                }
            }
            $getData['multiShippingList'] = $this->getOrderInfo($orderNo, true, 'orderInfoCd asc', $orderInfoSnoArr);
            if(Manager::isProvider()) {
                $getData = $orderMultiShipping->changeReceiverData($getData, $getData['multiShippingList']);
            }
        }

        // 현재 주문 상태코드 (한자리)
        if (empty($getData['orderStatus']) === false) {
            $getData['statusMode'] = substr($getData['orderStatus'], 0, 1);
        } else {
            // 주문테이블에 상태가 없는 경우 마지막 상품의 주문상태에 따른다
            foreach ($orderGoods as $sVal) {
                foreach ($sVal as $gVal) {
                    if (!in_array($gVal['orderStatus'], $this->statusExcludeCd)) {
                        $getData['statusMode'] = substr($gVal['orderStatus'], 0, 1);
                        break;
                    }
                }
            }
        }

        // 주문 상품이 없는 경우 false 리턴
        if (!$orderGoods) {
            return false;
        }

        // 공급사로 로그인시 합계 금액 재계산을 위해 초기화 처리
        if (Manager::isProvider()) {
            $getData['totalGoodsPrice'] = 0;
        }

        // 해외배송 보험료 한번만 처리
        $onlyOverseasInsurance = false;

        // 총 실 결제금액
        $totalRealPayedPrice = $getData['realTaxSupplyPrice'] + $getData['realTaxVatPrice'] + $getData['realTaxFreePrice'] + $getData['totalGoodsDuty'];

        // 환불항목 개별값 총값 맥스값 처리
        $totalAliveGoodsCount = 0;    // 환불전, 환불완료가 아닌 상품 카운트
        $totalAliveGoodsPrice = 0;    // 환불전 모든 상품 금액
        $totalGoodsPrice = 0;    // 상품 금액(할인전금액)
        $totalGoodsDuty = 0; // 모아컴즈 HD : 20221012 : 상품관세

        // 쿠폰 & 회원등급 적립금 환불 금액
        $totalMileagePrice = 0; // 총 취소 마일리지 금액
        $iGoodsCouponMileagePrice = 0; // 취소 상품쿠폰 마일리지 금액
        $iOrderCouponMileagePrice = 0; // 취소 주문쿠폰 마일리지 금액
        $iGroupMileagePrice = 0; // 취소 등급 마일리지 금액

        // 상품 할인혜택 금액 항목
        $totalGoodsDcPrice = 0; // 총 상품 할인혜택 금액
        $iGoodsDcPrice = 0; // 상품할인 금액
        $iMemberAddDcPrice = 0; // 회원 추가할인 금액
        $iMemberOverlapDcPrice = 0; // 회원 중복할인 금액
        $iEnuriDcPrice = 0; // 운영자 할인 금액
        $iMyappDcPrice = 0; // 마이앱 할인 금액
        $iGoodsCouponDcPrice = 0; // 상품쿠폰 할인 금액
        $iOrderCouponDcPrice = 0; // 주문쿠폰 할인 금액

        // 배송비 환불금액
        $totalAliveDeliveryPrice = 0;    // 환불전 모든 배송비 환불금액
        $aAliveDeliverySno = array();    // 환불전, 환불완료가 아닌 상품의 배송비 sno정보
        $totalDeliveryPrice = 0;    // 배송비 환불금액
        $aDeliveryPrice = array();    // 배송비 환불금액
        $iDeliveryCouponDcPrice = 0; // 배송비쿠폰 할인 금액
        $iOverseasDeliveryInsuranceFee = 0; // 해외배송 보험료 금액

        // 부가결제 환불 금액
        $iDepositPrice = 0; // 예치금 환불 금액
        $iMileagePrice = 0; // 마일리지 환불 금액
        $iDepositPriceTotal = 0; // 예치금 환불 금액(총 환불대상 버려진배송비에 포함된내용까지)
        $iMileagePriceTotal = 0; // 마일리지 환불 금액(총 환불대상 버려진배송비에 포함된내용까지)

        // 현재 환불대상 안분할당 된 할인/부가결제 항목
        $iGoodsCouponMileagePriceNow = 0; // 취소 상품쿠폰 마일리지 금액
        $iOrderCouponMileagePriceNow = 0; // 취소 주문쿠폰 마일리지 금액
        $iGroupMileagePriceNow = 0; // 취소 등급 마일리지 금액
        $totalGoodsDcPriceNow = 0; // 총 상품 할인혜택 금액
        $iGoodsDcPriceNow = 0; // 상품할인 금액
        $iMemberAddDcPriceNow = 0; // 회원 추가할인 금액
        $iMemberOverlapDcPriceNow = 0; // 회원 중복할인 금액
        $iEnuriDcPriceNow = 0; // 운영자 할인 금액
        $iMyappDcPriceNow = 0; // 마이앱 할인 금액
        $iGoodsCouponDcPriceNow = 0; // 상품쿠폰 할인 금액
        $iOrderCouponDcPriceNow = 0; // 주문쿠폰 할인 금액
        $iDepositPriceNow = 0; // 예치금 환불 금액
        $iMileagePriceNow = 0; // 마일리지 환불 금액

        // 환불 수수료(환불완료일때만 사용)
        $iRefundCharge = 0; // 환불 수수료 누적금액

        // 계산된 금액
        $totalGoodsRefundPrice = 0;    // 상품 환불금액(상품금액 - 상품 할인혜택 금액)
        $totalGoodsDutyRefundPrice = 0;    // 모아컴즈 HD : 20221012 : 상품 관세
        $totalDeliveryRefundPrice = 0;    // 배송비 환불금액(배송비[+지역별추가배송비] - 배송비 할인금액)
        $totalRefundPrice = 0;    // 총 환불금액 (상품 + 배송비 - 상품 할인혜택 금액 - 배송비 할인 - 부가결제 환불)

        // 추가 마일리지의 안분대상이 있는지 여부
        $iOrderMileageAbleCount = 0;
        $iCouponMileageAbleCount = 0;
        $iMemberMileageAbleCount = 0;
        $totalMileagePriceForMileage = 0;
        $totalMileagePriceForCoupon = 0;

        foreach ($orderGoods as $scmNo => $dataVal) {
            // 공급사로 로그인한 경우 처리 해당 공급사 상품만 보여지도록 수정 처리
            if($useMultiShippingKey !== true){
                if (Manager::isProvider()) {
                    if ($scmNo != Session::get('manager.scmNo')) {
                        continue;
                    }
                }
            }

            foreach ($dataVal as $key => $val) {
                //$totalRealPayedPrice += $val['realTaxSupplyDeliveryCharge'] + $val['realTaxVatDeliveryCharge'] + $val['realTaxFreeDeliveryCharge'];
                // 환불요청 상태 아닌것들중 환불완료/교환완료/취소상태등을 제외하고 쿠폰&적립금&예치금등을 전부 누적처리
                if (($statusFl == 0 && in_array($val['orderStatus'], ['r3'])) || ($statusFl == 1 && (in_array(substr($val['orderStatus'], 0, 1), ['p', 'g', 'd', 's', 'b']) || in_array($val['orderStatus'], ['r1', 'r2'])))) {
                    // 환불전 모든 상품 금액 & 배송비 금액
                    $totalAliveGoodsPrice += (($val['goodsPrice'] + $val['optionPrice'] + $val['optionTextPrice']) * $val['goodsCnt']) + $val['addGoodsPrice'];
                    if (!isset($aDeliveryPrice[$val['orderDeliverySno']])) {
                        $totalAliveDeliveryPrice += $val['realTaxSupplyDeliveryCharge'] + $val['realTaxVatDeliveryCharge'] + $val['realTaxFreeDeliveryCharge'] + $val['divisionDeliveryUseDeposit'] + $val['divisionDeliveryUseMileage'] + $val['divisionDeliveryCharge'];
                        $aDeliveryPrice[$val['orderDeliverySno']] = '';
                    }

                    // 쿠폰 & 회원등급 적립금 환불 금액
                    if ($val['plusMileageFl'] == 'n' && $val['memberMileage'] > 0) {
                        $totalMileagePrice += $val['memberMileage'];
                        $totalMileagePriceForMileage += $val['memberMileage'];
                        $iGroupMileagePrice += $val['memberMileage']; // 취소 등급 마일리지 금액
                    }
                    if ($val['couponMileageFl'] == 'n' && ($val['couponGoodsMileage'] > 0 || $val['divisionCouponOrderMileage'] > 0)) {
                        $totalMileagePrice += ($val['couponGoodsMileage'] + $val['divisionCouponOrderMileage']);
                        $totalMileagePriceForCoupon += ($val['couponGoodsMileage'] + $val['divisionCouponOrderMileage']);
                        $iGoodsCouponMileagePrice += $val['couponGoodsMileage']; // 취소 상품쿠폰 마일리지 금액
                        $iOrderCouponMileagePrice += $val['divisionCouponOrderMileage']; // 취소 주문쿠폰 마일리지 금액
                    }

                    // 상품 할인혜택 금액 항목
                    $totalGoodsDcPrice += $val['goodsDcPrice'] + $val['memberDcPrice'] + $val['memberOverlapDcPrice'] + $val['enuri'] + $val['couponGoodsDcPrice'] + $val['divisionCouponOrderDcPrice']; // 총 상품 할인혜택 금액
                    $iGoodsDcPrice += $val['goodsDcPrice']; // 상품할인 금액
                    $iMemberAddDcPrice += $val['memberDcPrice']; // 회원 추가할인 금액
                    $iMemberOverlapDcPrice += $val['memberOverlapDcPrice']; // 회원 중복할인 금액
                    $iEnuriDcPrice += $val['enuri']; // 운영자 할인 금액

                    $iGoodsCouponDcPrice += $val['couponGoodsDcPrice']; // 상품쿠폰 할인 금액
                    $iOrderCouponDcPrice += $val['divisionCouponOrderDcPrice']; // 주문쿠폰 할인 금액
                    if ($this->useMyapp) {
                        $totalGoodsDcPrice += $val['myappDcPrice']; // 총 상품 할인혜택 금액
                        $iMyappDcPrice += $val['myappDcPrice']; // 마이앱 할인 금액
                    }

                    // 부가결제 환불 금액
                    $iDepositPrice += $val['divisionUseDeposit']; // 예치금 환불 금액
                    $iMileagePrice += $val['divisionUseMileage']; // 마일리지 환불 금액
                    $iDepositPriceTotal += $val['divisionUseDeposit'] + $val['divisionGoodsDeliveryUseDeposit']; // 예치금 환불 금액
                    $iMileagePriceTotal += $val['divisionUseMileage'] + $val['divisionGoodsDeliveryUseMileage']; // 마일리지 환불 금액

                    //if (!in_array($val['orderStatus'], ['r1', 'r2'])) { // 배송 금액들은 환불대상만 처리
                    if ($aAliveDeliverySno[$val['orderDeliverySno']] != $val['orderDeliverySno']) {
                        $aAliveDeliverySno[$val['orderDeliverySno']] = $val['orderDeliverySno'];
                    }
                    //}
                }

                if ($handleSno) {
                    if ($handleSno != $val['handleSno']) {
                        if (!in_array($val['orderStatus'], array('r3', 'e1', 'e2', 'e3', 'e4', 'e5', 'c1', 'c2', 'c3', 'c4'))) {
                            // 현재 환불대상이 아닌 상품에 항목별로 부가 마일리지가 0인 카운트
                            if ($val['couponMileageFl'] == 'n' && $val['couponGoodsMileage'] > 0) {
                                $iCouponMileageAbleCount += 1;
                            }
                            if ($val['couponMileageFl'] == 'n' && $val['divisionCouponOrderMileage'] > 0) {
                                $iOrderMileageAbleCount += 1;
                            }
                            if ($val['plusMileageFl'] == 'n' && $val['memberMileage'] > 0) {
                                $iMemberMileageAbleCount += 1;
                            }
                        }
                        $totalAliveGoodsCount++; // 환불전,환불완료가 아닌 상품의 카운트
                        continue;
                    }
                } else {
                    if (in_array('r3', $excludeStatus)) {
                        if ($val['orderStatus'] != 'r1' && $val['orderStatus'] != 'r2') {
                            // 현재 환불대상이 아닌 상품에 항목별로 부가 마일리지가 0인 카운트
                            if ($val['couponMileageFl'] == 'n' && $val['couponGoodsMileage'] > 0) {
                                $iCouponMileageAbleCount += 1;
                            }
                            if ($val['couponMileageFl'] == 'n' && $val['divisionCouponOrderMileage'] > 0) {
                                $iOrderMileageAbleCount += 1;
                            }
                            if ($val['plusMileageFl'] == 'n' && $val['memberMileage'] > 0) {
                                $iMemberMileageAbleCount += 1;
                            }
                            $totalAliveGoodsCount++; // 환불전,환불완료가 아닌 상품의 카운트
                            continue;
                        }
                    }
                    if (in_array('r1', $excludeStatus) && in_array('r2', $excludeStatus)) {
                        if ($val['orderStatus'] != 'r3') {
                            // 현재 환불대상이 아닌 상품에 항목별로 부가 마일리지가 0인 카운트
                            if ($val['couponMileageFl'] == 'n' && $val['couponGoodsMileage'] > 0) {
                                $iCouponMileageAbleCount += 1;
                            }
                            if ($val['couponMileageFl'] == 'n' && $val['divisionCouponOrderMileage'] > 0) {
                                $iOrderMileageAbleCount += 1;
                            }
                            if ($val['plusMileageFl'] == 'n' && $val['memberMileage'] > 0) {
                                $iMemberMileageAbleCount += 1;
                            }
                            $totalAliveGoodsCount++; // 환불전,환불완료가 아닌 상품의 카운트
                            continue;
                        }
                    }
                    //p g d s
                }

                // 환불 대상
                $totalGoodsPrice += (($val['goodsPrice'] + $val['optionPrice'] + $val['optionTextPrice']) * $val['goodsCnt']) + $val['addGoodsPrice'];    //상품 금액(할인전금액)
                // 모아컴즈 HD : 20221012 : 관세 계산

                //if (in_array($val['beforeStatus'], array('p1', 'g1'))) {
                $totalGoodsDuty += $val['goodsDutySum'];
                //}
                // 배송비 환불금액
                if (!isset($aDeliveryPrice[$val['orderDeliverySno']]) || !is_array($aDeliveryPrice[$val['orderDeliverySno']])) {
                    if ($statusFl == 1) {
                        if ($val['realTaxSupplyDeliveryCharge'] + $val['realTaxVatDeliveryCharge'] + $val['realTaxFreeDeliveryCharge'] + $val['divisionDeliveryUseDeposit'] + $val['divisionDeliveryUseMileage'] + $val['divisionDeliveryCharge'] > 0) {
                            $aDeliveryPrice[$val['orderDeliverySno']] = array();
                            $totalDeliveryPrice += $val['realTaxSupplyDeliveryCharge'] + $val['realTaxVatDeliveryCharge'] + $val['realTaxFreeDeliveryCharge'] + $val['divisionDeliveryUseDeposit'] + $val['divisionDeliveryUseMileage'] + $val['divisionDeliveryCharge'];    // 배송비 환불금액
                            $aDeliveryPrice[$val['orderDeliverySno']]['iAmount'] += $val['realTaxSupplyDeliveryCharge'] + $val['realTaxVatDeliveryCharge'] + $val['realTaxFreeDeliveryCharge'] + $val['divisionDeliveryUseDeposit'] + $val['divisionDeliveryUseMileage'];    // 배송비 환불금액
                            $aDeliveryPrice[$val['orderDeliverySno']]['sName'] = $val['goodsNm'];
                            $aDeliveryPrice[$val['orderDeliverySno']]['iCoupon'] = $val['divisionDeliveryCharge'];
                            $aDeliveryPrice[$val['orderDeliverySno']]['iGroup'] = $val['divisionMemberDeliveryDcPrice']; // 배송비 회원등급 할인 금액
                            $iDeliveryCouponDcPrice += $val['divisionDeliveryCharge']; // 배송비쿠폰 할인 금액
                        }
                    }
                }
                if ($statusFl == 0) {
                    if ($aOrderHandle[$val['handleSno']]['refundDeliveryCharge'] + $aOrderHandle[$val['handleSno']]['refundDeliveryUseDeposit'] + $aOrderHandle[$val['handleSno']]['refundDeliveryUseMileage'] + $aOrderHandle[$val['handleSno']]['refundDeliveryInsuranceFee'] + $aOrderHandle[$val['handleSno']]['refundDeliveryCoupon'] > 0) {
                        $totalDeliveryPrice += $aOrderHandle[$val['handleSno']]['refundDeliveryCharge'] + $aOrderHandle[$val['handleSno']]['refundDeliveryUseDeposit'] + $aOrderHandle[$val['handleSno']]['refundDeliveryUseMileage'] + $aOrderHandle[$val['handleSno']]['refundDeliveryInsuranceFee'] + $aOrderHandle[$val['handleSno']]['refundDeliveryCoupon'];    // 배송비 환불금액
                        $aDeliveryPrice[$val['orderDeliverySno']]['iAmount'] += $aOrderHandle[$val['handleSno']]['refundDeliveryCharge'] + $aOrderHandle[$val['handleSno']]['refundDeliveryUseDeposit'] + $aOrderHandle[$val['handleSno']]['refundDeliveryUseMileage'] + $aOrderHandle[$val['handleSno']]['refundDeliveryInsuranceFee'];    // 배송비 환불금액
                        $aDeliveryPrice[$val['orderDeliverySno']]['sName'] = $val['goodsNm'];
                        $aDeliveryPrice[$val['orderDeliverySno']]['iCoupon'] += $aOrderHandle[$val['handleSno']]['refundDeliveryCoupon'];
                        $aDeliveryPrice[$val['orderDeliverySno']]['iGroup'] = $val['divisionMemberDeliveryDcPrice']; // 배송비 회원등급 할인 금액
                        $iDeliveryCouponDcPrice += $aOrderHandle[$val['handleSno']]['refundDeliveryCoupon']; // 배송비쿠폰 할인 금액
                    }

                    $iRefundDepositCommission = $aOrderHandle[$val['handleSno']]['refundUseDepositCommission'];
                    $iRefundMileageCommission = $aOrderHandle[$val['handleSno']]['refundUseMileageCommission'];
                    $iRefundCharge += $aOrderHandle[$val['handleSno']]['refundCharge']; // 환불 수수료
                }

                // 공급사로 로그인시 합계 금액 재계산
                if (Manager::isProvider()) {
                    //복수배송지를 사용하여 배열의 $scmNo 가 order info sno 로 대체된 경우 $val 로 공급사 체크
                    if($useMultiShippingKey === true){
                        if ($val['scmNo'] != Session::get('manager.scmNo')) {
                            continue;
                        }
                    }
                    if(substr($val['orderStatus'], 0, 1) !== 'e'){
                        $getData['totalGoodsPrice'] += (($val['goodsPrice'] + $val['optionPrice'] + $val['optionTextPrice']) * $val['goodsCnt']) + $val['addGoodsPrice'];
                    }
                }

                // 해외배송 보험료 (해당 루프에서 단 한번만 처리)
                if ($onlyOverseasInsurance === false && isset($val['deliveryInsuranceFee']) && $val['deliveryInsuranceFee'] > 0) {
                    $iOverseasDeliveryInsuranceFee += $val['deliveryInsuranceFee'];
                    $onlyOverseasInsurance = true;
                }

                // 상품명에 html 태그 제거
                $val['goodsNm'] = StringUtils::xssClean(html_entity_decode($val['goodsNm']));
                $disableInputTrackNumber = false;
                $hideDeliveryCompanySelectBox = false;
                $val['changeStatusDisabled'] = '';

                if ($orderBasic['userHandleFl'] == 'y' && (!Manager::isProvider() && $orderBasic['userHandleAdmFl'] == 'y') || (Manager::isProvider() && $orderBasic['userHandleScmFl'] == 'y')) {
                    $val['userHandleInfo'] = $this->getUserHandleInfo($orderNo, $val['sno']);
                }

                if($useMultiShippingKey === true){
                    // 복수배송지 사용시 상품배열을 [orderInfoSno][orderDeliverySno][goods]의 3차 배열로 재구성
                    $getData['goods'][$val['orderInfoSno']][$val['orderDeliverySno']][] = $val;
                }
                else {
                    // 상품배열을 [SCM][Delivery][goods]의 3차 배열로 재구성
                    $getData['goods'][$scmNo][$val['deliverySno']][] = $val;
                }

                // 테이블 UI 표현을 위한 변수
                $addGoodsCnt = $val['addGoodsCnt'];
                //복수배송지 사용시 키 교체
                if($useMultiShippingKey === true){
                    $getData['cnt']['multiShipping'][$val['orderInfoSno']] += 1 + $addGoodsCnt;
                }
                else {
                    $getData['cnt']['scm'][$scmNo] += 1 + $addGoodsCnt;
                }
                $deliveryUniqueKey = $val['deliverySno'] . '-' . $val['orderDeliverySno'];
                $getData['cnt']['delivery'][$deliveryUniqueKey] += 1 + $addGoodsCnt;
//                $getData['cnt']['delivery'][$val['deliverySno']] += 1 + $addGoodsCnt;
                $getData['cnt']['goods']['all'] += 1 + $addGoodsCnt;
                $getData['cnt']['goods']['goods'] += 1;
                $getData['cnt']['goods']['addGoods'] += $addGoodsCnt;

                // 현재창의 환불대상 안분금액 합계(임시)
                if ($handleSno) {
                    if ($handleSno == $val['handleSno']) {
                        if ($val['plusMileageFl'] == 'n' && $val['memberMileage'] > 0) {
                            $iGroupMileagePriceNow += $val['memberMileage']; // 취소 등급 마일리지 금액
                        }
                        if ($val['couponMileageFl'] == 'n' && ($val['couponGoodsMileage'] > 0 || $val['divisionCouponOrderMileage'] > 0)) {
                            $iGoodsCouponMileagePriceNow += $val['couponGoodsMileage']; // 취소 상품쿠폰 마일리지 금액
                            $iOrderCouponMileagePriceNow += $val['divisionCouponOrderMileage']; // 취소 주문쿠폰 마일리지 금액
                        }
                        // 상품 할인혜택 금액 항목
                        $totalGoodsDcPriceNow += $val['goodsDcPrice'] + $val['memberDcPrice'] + $val['memberOverlapDcPrice'] + $val['enuri'] + $val['couponGoodsDcPrice'] + $val['divisionCouponOrderDcPrice']; // 총 상품 할인혜택 금액
                        $iGoodsDcPriceNow += $val['goodsDcPrice']; // 상품할인 금액
                        $iMemberAddDcPriceNow += $val['memberDcPrice']; // 회원 추가할인 금액
                        $iMemberOverlapDcPriceNow += $val['memberOverlapDcPrice']; // 회원 중복할인 금액
                        $iEnuriDcPriceNow += $val['enuri']; // 운영자 할인 금액

                        $iGoodsCouponDcPriceNow += $val['couponGoodsDcPrice']; // 상품쿠폰 할인 금액
                        $iOrderCouponDcPriceNow += $val['divisionCouponOrderDcPrice']; // 주문쿠폰 할인 금액
                        if ($this->useMyapp) {
                            $totalGoodsDcPriceNow += $val['myappDcPrice']; // 총 상품 할인혜택 금액
                            $iMyappDcPriceNow += $val['myappDcPrice']; // 마이앱 할인 금액
                        }

                        // 부가결제 환불 금액
                        $iDepositPriceNow += $val['divisionUseDeposit']; // 예치금 환불 금액
                        $iMileagePriceNow += $val['divisionUseMileage']; // 마일리지 환불 금액
                    }
                } else {
                    if ((in_array('r3', $excludeStatus) && ($val['orderStatus'] == 'r1' || $val['orderStatus'] == 'r2') && $statusFl == 1) || ($val['orderStatus'] == 'r3' && $statusFl == 0)) {
                        if ($val['plusMileageFl'] == 'n' && $val['memberMileage'] > 0) {
                            $iGroupMileagePriceNow += $val['memberMileage']; // 취소 등급 마일리지 금액
                        }
                        if ($val['couponMileageFl'] == 'n' && ($val['couponGoodsMileage'] > 0 || $val['divisionCouponOrderMileage'] > 0)) {
                            $iGoodsCouponMileagePriceNow += $val['couponGoodsMileage']; // 취소 상품쿠폰 마일리지 금액
                            $iOrderCouponMileagePriceNow += $val['divisionCouponOrderMileage']; // 취소 주문쿠폰 마일리지 금액
                        }
                        // 상품 할인혜택 금액 항목
                        $totalGoodsDcPriceNow += $val['goodsDcPrice'] + $val['memberDcPrice'] + $val['memberOverlapDcPrice'] + $val['enuri'] + $val['couponGoodsDcPrice'] + $val['divisionCouponOrderDcPrice']; // 총 상품 할인혜택 금액
                        $iGoodsDcPriceNow += $val['goodsDcPrice']; // 상품할인 금액
                        $iMemberAddDcPriceNow += $val['memberDcPrice']; // 회원 추가할인 금액
                        $iMemberOverlapDcPriceNow += $val['memberOverlapDcPrice']; // 회원 중복할인 금액
                        $iEnuriDcPriceNow += $val['enuri']; // 운영자 할인 금액

                        $iGoodsCouponDcPriceNow += $val['couponGoodsDcPrice']; // 상품쿠폰 할인 금액
                        $iOrderCouponDcPriceNow += $val['divisionCouponOrderDcPrice']; // 주문쿠폰 할인 금액
                        if ($this->useMyapp) {
                            $totalGoodsDcPriceNow += $val['myappDcPrice']; // 총 상품 할인혜택 금액
                            $iMyappDcPriceNow += $val['myappDcPrice']; // 마이앱 할인 금액
                        }

                        // 부가결제 환불 금액
                        $iDepositPriceNow += $val['divisionUseDeposit']; // 예치금 환불 금액
                        $iMileagePriceNow += $val['divisionUseMileage']; // 마일리지 환불 금액
                    }

                    // 환불내용보여주는 경우니 환불대상안분은 필요없겠?
                    if (in_array('r1', $excludeStatus) && in_array('r2', $excludeStatus)) {
                    }
                }
            }
        }

        // 현재 환불대상에 부가 마일리지 항목별로 0이면 전체 값을 초기화
        if ($iGoodsCouponMileagePriceNow == 0) {
            $totalMileagePrice -= $iGoodsCouponMileagePrice;
            $iGoodsCouponMileagePrice = 0;
        }
        if ($iOrderCouponMileagePriceNow == 0) {
            $totalMileagePrice -= $iOrderCouponMileagePrice;
            $iOrderCouponMileagePrice = 0;
        }
        if ($iGroupMileagePriceNow == 0) {
            $totalMileagePrice -= $iGroupMileagePrice;
            $iGroupMileagePrice = 0;
        }
        // 현재 환불대상에 부가 마일리지 항목별로 해당항목이 마지막인경우 해당항목 전체 취소하도록 변경
        if ($iCouponMileageAbleCount == 0 && $iGoodsCouponMileagePriceNow > 0) {
            $iMinGoodsCouponMileagePrice = $iGoodsCouponMileagePriceNow;
        } else {
            $iMinGoodsCouponMileagePrice = 0;
        }
        if ($iOrderMileageAbleCount == 0 && $iOrderCouponMileagePriceNow > 0) {
            $iMinOrderCouponMileagePrice = $iOrderCouponMileagePriceNow;
        } else {
            $iMinOrderCouponMileagePrice = 0;
        }
        if ($iMemberMileageAbleCount == 0 && $iGroupMileagePriceNow > 0) {
            $iMinGroupMileagePrice = $iGroupMileagePriceNow;
        } else {
            $iMinGroupMileagePrice = 0;
        }

        // 계산된 금액
        $totalGoodsRefundPrice += $totalGoodsPrice;    // 상품 환불금액(상품금액 - 상품 할인혜택 금액)
        $totalGoodsDutyRefundPrice += $totalGoodsDuty;    // 모아컴즈 HD : 20221012 :관세 환불금액
        $totalDeliveryRefundPrice += $totalDeliveryPrice;    // 배송비 환불금액(배송비[+지역별추가배송비] - 배송비 할인금액)
        $totalRefundPrice = $totalGoodsRefundPrice + $totalDeliveryRefundPrice + $totalGoodsDutyRefundPrice;    // 총 환불금액 (상품 + 배송비 - 상품 할인혜택 금액 - 배송비 할인 - 부가결제 환불)

        // 실제 환불 대상 배송만 남도록 처리
        foreach ($aDeliveryPrice as $key => $val) {
            if ($val == '') {
                unset($aDeliveryPrice[$key]);
            }
        }

        // 배송비는 비환불대상과 환불대상이 공용으로 쓰고있을수있어서 배송비에대한 부가결제금액을 아래에서 더해준다
        foreach ($orderGoods as $scmNo => $dataVal) {
            foreach ($dataVal as $key => $val) {
                if (($aDeliveryPrice[$val['orderDeliverySno']] != '' && $statusFl == 1) || ((($handleSno && $handleSno == $val['handleSno']) || $val['orderStatus'] == 'r3') && $statusFl == 0)) {
                    $iDepositPrice += $val['divisionGoodsDeliveryUseDeposit'];
                    $iMileagePrice += $val['divisionGoodsDeliveryUseMileage'];
                    $iDepositPriceNow += $val['divisionGoodsDeliveryUseDeposit'];
                    $iMileagePriceNow += $val['divisionGoodsDeliveryUseMileage'];
                }
            }
        }

        $getData['refundData'] = array();
        $getData['refundData']['totalRealPayedPrice'] = $totalRealPayedPrice;
        $getData['refundData']['refundGoodsPriceSum'] = $totalGoodsPrice;
        $getData['refundData']['refundGoodsDutyPriceSum'] = $totalGoodsDuty; // 모아컴즈 HD : 20221012 : 관세 환불금액
        $getData['refundData']['refundAliveGoodsPriceSum'] = $totalAliveGoodsPrice - $totalGoodsPrice;
        $getData['refundData']['refundAliveGoodsCount'] = $totalAliveGoodsCount;
        $getData['refundData']['refundMileageSum'] = $totalMileagePrice;
        $getData['refundData']['refundGoodsCouponMileage'] = $iGoodsCouponMileagePrice;
        $getData['refundData']['refundOrderCouponMileage'] = $iOrderCouponMileagePrice;
        $getData['refundData']['refundGroupMileage'] = $iGroupMileagePrice;
        if ($totalGoodsDcPrice > ($totalAliveGoodsPrice - $totalGoodsPrice)) {
            $tempMinPrice = $totalGoodsDcPrice - ($totalAliveGoodsPrice - $totalGoodsPrice);
            $getData['refundData']['refundGoodsDcPriceSumMin'] = $tempMinPrice;
        } else {
            $getData['refundData']['refundGoodsDcPriceSumMin'] = 0;
        }
        $getData['refundData']['refundGoodsDcPriceSum'] = $totalGoodsDcPrice;
        $getData['refundData']['refundGoodsDcPriceSumMax'] = ($totalGoodsDcPrice > $totalGoodsPrice) ? $totalGoodsPrice : $totalGoodsDcPrice;
        $getData['refundData']['refundGoodsDcPrice'] = $iGoodsDcPrice;
        $getData['refundData']['refundGoodsDcPriceMax'] = ($iGoodsDcPrice > $totalGoodsPrice) ? $totalGoodsPrice : $iGoodsDcPrice;
        $getData['refundData']['refundMemberAddDcPrice'] = $iMemberAddDcPrice;
        $getData['refundData']['refundMemberAddDcPriceMax'] = ($iMemberAddDcPrice > $totalGoodsPrice) ? $totalGoodsPrice : $iMemberAddDcPrice;
        $getData['refundData']['refundMemberOverlapDcPrice'] = $iMemberOverlapDcPrice;
        $getData['refundData']['refundMemberOverlapDcPriceMax'] = ($iMemberOverlapDcPrice > $totalGoodsPrice) ? $totalGoodsPrice : $iMemberOverlapDcPrice;
        $getData['refundData']['refundEnuriDcPrice'] = $iEnuriDcPrice;
        $getData['refundData']['refundEnuriDcPriceMax'] = ($iEnuriDcPrice > $totalGoodsPrice) ? $totalGoodsPrice : $iEnuriDcPrice;
        if ($this->useMyapp) {
            $getData['refundData']['refundMyappDcPrice'] = $iMyappDcPrice;
            $getData['refundData']['refundMyappDcPriceMax'] = ($iMyappDcPrice > $totalGoodsPrice) ? $totalGoodsPrice : $iMyappDcPrice;
        }
        $getData['refundData']['refundGoodsCouponDcPrice'] = $iGoodsCouponDcPrice;
        $getData['refundData']['refundGoodsCouponDcPriceMax'] = ($iGoodsCouponDcPrice > $totalGoodsPrice) ? $totalGoodsPrice : $iGoodsCouponDcPrice;
        $getData['refundData']['refundOrderCouponDcPrice'] = $iOrderCouponDcPrice;
        $getData['refundData']['refundOrderCouponDcPriceMax'] = ($iOrderCouponDcPrice > $totalGoodsPrice) ? $totalGoodsPrice : $iOrderCouponDcPrice;
        $getData['refundData']['refundAliveDeliveryPriceSum'] = $totalAliveDeliveryPrice;
        $getData['refundData']['aAliveDeliverySno'] = $aAliveDeliverySno;
        $getData['refundData']['aDeliveryAmount'] = $aDeliveryPrice;
        $getData['refundData']['refundDeliveryPriceSum'] = $totalDeliveryPrice;
        $getData['refundData']['refundDeliveryCouponDcPrice'] = $iDeliveryCouponDcPrice;
        $getData['refundData']['refundOverseasDeliveryInsuranceFee'] = $iOverseasDeliveryInsuranceFee;
        $getData['refundData']['refundDepositPrice'] = $iDepositPrice;
        $getData['refundData']['refundDepositPriceTotal'] = $iDepositPriceTotal;
        $getData['refundData']['refundDepositPriceMax'] = ($iDepositPrice > ($totalGoodsPrice + $totalDeliveryPrice)) ? ($totalGoodsPrice + $totalDeliveryPrice) : $iDepositPrice;
        $getData['refundData']['refundMileagePrice'] = $iMileagePrice;
        $getData['refundData']['refundMileagePriceTotal'] = $iMileagePriceTotal;
        $getData['refundData']['refundMileagePriceMax'] = ($iMileagePrice > ($totalGoodsPrice + $totalDeliveryPrice)) ? ($totalGoodsPrice + $totalDeliveryPrice) : $iMileagePrice;
        $getData['refundData']['totalRefundGoodsPrice'] = $totalGoodsRefundPrice;
        $getData['refundData']['totalDeliveryPrice'] = $totalDeliveryRefundPrice;
        $getData['refundData']['totalRefundPrice'] = $totalRefundPrice;
        if ($statusFl == 0) {
            $getData['refundData']['totalRefundPrice'] -= ($getData['refundData']['refundDeliveryCouponDcPrice'] + $getData['refundData']['refundDepositPrice'] + $getData['refundData']['refundMileagePrice'] + $getData['refundData']['refundGoodsDcPriceSum']);
            $getData['refundData']['totalRefundCharge'] = $iRefundCharge;
            $getData['refundData']['totalRefundDepositCommission'] = $iRefundDepositCommission;
            $getData['refundData']['totalRefundMileageCommission'] = $iRefundMileageCommission;
        } else {
            $getData['refundData']['totalRefundCharge'] = 0;
            $getData['refundData']['totalRefundDepositCommission'] = 0;
            $getData['refundData']['totalRefundMileageCommission'] = 0;
        }

        // 현재창의 환불대상 안분금액 합계(임시)
        $getData['refundData']['refundGoodsCouponMileageNow'] = $iGoodsCouponMileagePriceNow;
        $getData['refundData']['refundOrderCouponMileageNow'] = $iOrderCouponMileagePriceNow;
        $getData['refundData']['refundGroupMileageNow'] = $iGroupMileagePriceNow;
        $getData['refundData']['refundMinGoodsCouponMileage'] = $iMinGoodsCouponMileagePrice;
        $getData['refundData']['refundMinOrderCouponMileage'] = $iMinOrderCouponMileagePrice;
        $getData['refundData']['refundMinGroupMileage'] = $iMinGroupMileagePrice;
        $getData['refundData']['refundTotalGoodsDcPriceNow'] = $totalGoodsDcPriceNow;
        $getData['refundData']['refundGoodsDcPriceNow'] = $iGoodsDcPriceNow;
        $getData['refundData']['refundMemberAddDcPriceNow'] = $iMemberAddDcPriceNow;
        $getData['refundData']['refundMemberOverlapDcPriceNow'] = $iMemberOverlapDcPriceNow;
        $getData['refundData']['refundEnuriDcPriceNow'] = $iEnuriDcPriceNow;
        $getData['refundData']['refundGoodsCouponDcPriceNow'] = $iGoodsCouponDcPriceNow;
        $getData['refundData']['refundOrderCouponDcPriceNow'] = $iOrderCouponDcPriceNow;
        if ($this->useMyapp) {
            $getData['refundData']['refundMyappDcPriceNow'] = $iMyappDcPriceNow;
        }
        $getData['refundData']['refundDepositPriceNow'] = $iDepositPriceNow;
        $getData['refundData']['refundMileagePriceNow'] = $iMileagePriceNow;

        $deliveryUniqueKey = '';
        $aCancelDeliveryKey = array(); // 품목 하나가 부분으로 취소되서 품목수가 나뉘어진경우 취소배송비 중복계산이 안되도록 체크하기위해서 orderDeliverySno로 키값 저장&체크 todo 취소부분 환불과 맞추면 다 삭제될 내용
        // 전체 정책별 배송비와 지역별 배송비의 총합 구하기
        foreach ($getData['goods'] as $sKey => $sVal) {
            foreach ($sVal as $dKey => $dVal) {
//                $dVal = array_shift($dVal);
                foreach ($dVal as $gKey => $gVal) {
                    $realDeliveryTaxSum = array_sum([
                        $gVal['realTaxSupplyDeliveryCharge'],
                        $gVal['realTaxVatDeliveryCharge'],
                        $gVal['realTaxFreeDeliveryCharge'],
                    ]);
                    // 전체 배송비 계산 (주문상품추가/주문타상품교환으로 같은 배송비 조건(deliverySno)이더라도 주문배송비(orderDeliverySno)가 추가된다
                    $deliveryKeyCheck = $dKey . '-' . $gVal['orderDeliverySno'];
                    if ($deliveryKeyCheck == $deliveryUniqueKey) {
                        if (in_array($gVal['orderStatus'], ['c1', 'c2', 'c3', 'c4'])) {
                            $tempCancelDeliveryKey = substr($gVal['orderStatus'], 0, 1) . '-' . $gVal['orderDeliverySno'];
                            if (!in_array($tempCancelDeliveryKey, $aCancelDeliveryKey)) {
                                $aCancelDeliveryKey[] = $tempCancelDeliveryKey;
                            }
                        }
                    } else {
                        if (in_array($gVal['orderStatus'], ['c1', 'c2', 'c3', 'c4'])) {
                            $tempCancelDeliveryKey = substr($gVal['orderStatus'], 0, 1) . '-' . $gVal['orderDeliverySno'];
                            if (!in_array($tempCancelDeliveryKey, $aCancelDeliveryKey)) {
                                $aCancelDeliveryKey[] = $tempCancelDeliveryKey;
                            }
                        }
                        $getData['totalDeliveryPolicyCharge'] += $gVal['deliveryPolicyCharge'];
                        $getData['totalDeliveryAreaCharge'] += $gVal['deliveryAreaCharge'];
                        $getData['totalTaxSupplyDeliveryCharge'] += $gVal['taxSupplyDeliveryCharge'];
                        $getData['totalTaxVatDeliveryCharge'] += $gVal['taxVatDeliveryCharge'];
                        $getData['totalTaxFreeDeliveryCharge'] += $gVal['taxFreeDeliveryCharge'];

                        // 배송무게 계산
                        $getData['totalDeliveryWeights'] = json_decode($gVal['deliveryWeightInfo'], true);
                    }
                    $deliveryUniqueKey = $deliveryKeyCheck;
                }
            }
        }

        if (Manager::isProvider()) {
            $getData = $this->getProviderTotalPrice($getData);
        }

        // 주문상담내역 추가
        $getData['consult'] = $this->getOrderConsult($orderNo);

        // 안심번호 기간만료시 상태값 변경하여 리턴
        if ($getData['receiverUseSafeNumberFl'] == 'y' && empty($getData['receiverSafeNumber']) == false && empty($getData['receiverSafeNumberDt']) == false && DateTimeUtils::intervalDay($getData['receiverSafeNumberDt'], date('Y-m-d H:i:s')) > 30) {
            $getData['receiverUseSafeNumberFl'] = 'e';
        }

        if ($getData['multiShippingFl'] == 'y' && count($getData['multiShippingList']) > 0) {
            foreach ($getData['multiShippingList'] as $mKey => $mVal) {
                if ($mVal['receiverUseSafeNumberFl'] == 'y' && empty($mVal['receiverSafeNumber']) == false && empty($getData['receiverSafeNumberDt']) == false && DateTimeUtils::intervalDay($mVal['receiverSafeNumberDt'], date('Y-m-d H:i:s')) > 30) {
                    $getData['multiShippingList'][$mKey]['receiverUseSafeNumberFl'] = 'e';
                }
            }
        }

        return $getData;
    }

    /**
     * 택배사 이름 리스트
     *
     * @return array
     */
    private function getInvoiceCompanyNames(): array
    {
        // 배송회사 정보 설정
        $delivery = \App::load('\\Component\\Delivery\\Delivery');
        $deliveryCompanyList = $delivery->getDeliveryCompany();
        $arrSno = ArrayUtils::getSubArrayByKey($deliveryCompanyList, 'sno');
        $arrCompanyName = ArrayUtils::getSubArrayByKey($deliveryCompanyList, 'companyName');
        return array_combine($arrSno, $arrCompanyName);
    }
}