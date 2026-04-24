<?php
/**
 * 주문 기본 정보 출력
 * 주문 기본 정보, 주문자 정보, 수취인 정보를 출력
 *
 * @param integer $orderNo              주문 번호
 * @param array   $arrOrderExcludeField 주문 테이블의 제외 필드
 * @param array   $arrOrderInculdeField 주문 테이블의 포함 필드
 * @param string $checksumData
 *
 * @return array 주문 기본 정보
 */
public function getOrderData($orderNo, $arrOrderExcludeField = null, $arrOrderInculdeField = null, $checksumData = false)
{
    // 주문번호가 없는 경우 false 반환
    if (empty($orderNo) === true) {
        return false;
    }

    // 주문 기본 필드 정보
    if ($arrOrderExcludeField === null) {
        $arrExclude[0] = [];
    } else {
        $arrExclude[0] = $arrOrderExcludeField;
    }
    if ($arrOrderInculdeField === null) {
        $arrInclude[0] = [];
    } else {
        $arrInclude[0] = $arrOrderInculdeField;
    }

    $arrExclude[1] = ['orderNo'];
    $tmpField[0] = DBTableField::setTableField('tableOrder', $arrInclude[0], $arrExclude[0], 'o');
    $tmpField[1] = DBTableField::setTableField('tableOrderInfo', null, $arrExclude[1], 'oi');
    $tmpField[2] = DBTableField::setTableField('tableMall', ['domainFl'], null, 'mm');
    $tmpKey = array_keys($tmpField);
    $arrField = [];
    foreach ($tmpKey as $key) {
        $arrField = array_merge($arrField, $tmpField[$key]);
    }
    unset($tmpField, $tmpKey);

    // 기본 where 문 (네이버페이주문일경우도 고려해 조건절 변경
    $arrWhere[] = 'o.orderNo = ?';
    //$arrWhere[] = '(o.orderNo = ? OR (o.apiOrderNo = ? AND orderChannelFl = \'naverpay\'))';

    // bind 데이타
    $this->db->bind_param_push($arrBind, 's', $orderNo);
    //$this->db->bind_param_push($arrBind, 's', $orderNo);

    if($checksumData) {
        $arrWhere[] = 'o.checksumData = ?';
        $this->db->bind_param_push($arrBind, 's', $checksumData);
    }

    // 쿼리문 생성 및 데이타 호출
    $this->db->strField = implode(', ', $arrField) . ', o.regDt, oi.sno as infoSno ';
    $this->db->strJoin = ' INNER JOIN ' . DB_ORDER_INFO . ' oi ON o.orderNo = oi.orderNo AND oi.orderInfoCd = 1 LEFT JOIN ' . DB_MALL . ' mm ON o.mallSno = mm.sno';
    $this->db->strWhere = implode(' AND ', gd_isset($arrWhere));
    $query = $this->db->query_complete();
    $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . DB_ORDER . ' o ' . implode(' ', $query);
    $getData = $this->db->query_fetch($strSQL, $arrBind, false);

    if ($getData['checkoutData']) {
        $getData['checkoutData'] = json_decode($getData['checkoutData'], true);
    }
    unset($arrWhere, $arrBind);

    if (count($getData) > 0) {
        // 상품명 태그 제거 (태그 제거 후 상품명 null 인 경우 제거 전으로 처리)
        $orderGoodsNm = StringUtils::stripOnlyTags($getData['orderGoodsNm']);
        if (empty($orderGoodsNm) === false) {
            $getData['orderGoodsNm'] = $orderGoodsNm;
        }

        // memberPolicy 의 경우 img 풀태그가 들어가기에 addslashes 추가 - return 시 strip처리 위해 선처리
        if ($getData['memberPolicy'] != false) {
            $getData['memberPolicy'] = addslashes($getData['memberPolicy']);
        }

        return gd_htmlspecialchars_stripslashes($getData);
    } else {
        return false;
    }
}
