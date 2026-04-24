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
namespace Component\Moacoms;

use Component\Database\DBTableField;
use Cookie;
use Exception;
use Globals;
use Request;
use Session;
use App;
use Component\Goods\Populate;

// 모아컴즈 : 20220712 : 인기 상품 관리
class McPopulate extends \Component\AbstractComponent
{
    // 모아컴즈 : 20220712 : 통합순위 재정렬
    public function rearrangeTotalRank($getValue) {
        $populateData = [];
        if($getData['populateSno']) {
            $arrBind = [];
            $strSQL = 'SELECT sno FROM es_populateTheme WHERE type = "total" AND sno = ?';
            $this->db->bind_param_push($arrBind, 'i', $getData['populateSno']);
            $populateData = $this->db->query_fetch($strSQL, $arrBind);
        }
        else {
            // 새벽에 전체 갱신하는 경우 테이블 초기화 하도록 함(sno의 index초기화를 위함)
            if(date('H') > 2 && date('H') < 6) {
                $strSQL = 'TRUNCATE mc_populateRank';
                $this->db->query($strSQL);
            }

            // 통합 순위 관련된 BEST 항목 조회
            $arrBind = [];
            $strSQL = 'SELECT * FROM es_populateTheme WHERE type = "total" ';
            $populateData = $this->db->query_fetch($strSQL, $arrBind);
        }

        foreach($populateData as $info) {
            $this->procRearrangeTotalRank($info);
        }

        return ['result'=>'success'];
    }

    // 모아컴즈 : 20220712 : 통합순위 재정렬
    public function procRearrangeTotalRank($populateInfo)
    {
        $populateSno = $populateInfo['sno'];

        gd_isset($range['sdate'], date('Ymd', strtotime('-'.$populateInfo['collect'])));
        gd_isset($range['edate'], date('Ymd', strtotime('0 day')));

        // 항목별 반영 비율
        $itemPointRatio = json_decode($populateInfo['itemPointRatio'], true);
        gd_isset($itemPointRatio['salePrice'], 0);
        gd_isset($itemPointRatio['saleCnt'], 0);
        gd_isset($itemPointRatio['cartCnt'], 0);
        gd_isset($itemPointRatio['wishCnt'], 0);
        gd_isset($itemPointRatio['hitCnt'], 0);

        // 항목별 데이터 조회하기
        $arrBind = [];
        $strSQL = "SELECT goodsNo, sum(salePrice) as salePrice, sum(saleCnt) as saleCnt, sum(cartCnt) as cartCnt, sum(wishCnt) as wishCnt, 0 as hitCnt FROM (
          SELECT goodsNo, sum(goodsPrice * goodsCnt) as salePrice, 0 saleCnt, 0 as cartCnt, 0 as wishCnt, 0 as hitCnt  FROM es_goodsStatistics WHERE goodsYMD BETWEEN ? AND ? GROUP BY goodsNo
          UNION ALL
          SELECT goodsNo, 0 as salePrice, sum(goodsCnt) as saleCnt, 0 as cartCnt, 0 as wishCnt, 0 as hitCnt  FROM es_goodsStatistics WHERE goodsYMD BETWEEN ? AND ? GROUP BY goodsNo
          UNION ALL
          SELECT goodsNo, 0 as salePrice, 0 as saleCnt, sum(1) as cartCnt, 0 as wishCnt, 0 as hitCnt  FROM es_cartStatistics WHERE regDt BETWEEN ? AND ? GROUP BY goodsNo
          UNION ALL
          SELECT goodsNo, 0 as salePrice, 0 as saleCnt, 0 as cartCnt, sum(1) as wishCnt, 0 as hitCnt  FROM es_wishStatistics WHERE regDt BETWEEN ? AND ? GROUP BY goodsNo
        ) t1 GROUP BY goodsNo";
        $this->db->bind_param_push($arrBind, 'i', date('Ymd', strtotime($range['sdate'])));
        $this->db->bind_param_push($arrBind, 'i', date('Ymd', strtotime($range['edate'])));
        $this->db->bind_param_push($arrBind, 'i', date('Ymd', strtotime($range['sdate'])));
        $this->db->bind_param_push($arrBind, 'i', date('Ymd', strtotime($range['edate'])));
        $this->db->bind_param_push($arrBind, 's', date('Y-m-d 00:00:00', strtotime($range['sdate'])));
        $this->db->bind_param_push($arrBind, 's', date('Y-m-d 23:59:59', strtotime($range['edate'])));
        $this->db->bind_param_push($arrBind, 's', date('Y-m-d 00:00:00', strtotime($range['sdate'])));
        $this->db->bind_param_push($arrBind, 's', date('Y-m-d 23:59:59', strtotime($range['edate'])));
        $data = $this->db->query_fetch($strSQL, $arrBind);

        $goodsData = [];
        foreach($data as $key => $val) {
            $goodsData[$val['goodsNo']] = $val;
        }

        // 상품별 조회수 구하기
        $arrBind = [];
        $strSQL = 'SELECT total FROM es_goodsViewStatistics WHERE viewYMD BETWEEN ? AND ? ';
        $this->db->bind_param_push($arrBind, 'i', date('Ymd', strtotime($range['sdate'])));
        $this->db->bind_param_push($arrBind, 'i', date('Ymd', strtotime($range['edate'])));
        $viewData = $this->db->query_fetch($strSQL, $arrBind);

        foreach($viewData as $val) {
            foreach(json_decode($val['total']) as $key => $val) {
                $goodsNo = str_replace('g','',$key);
                if($goodsNo) {
                    if(!$goodsData[$goodsNo]) {
                        $goodsData[$goodsNo] = [
                            'goodsNo'=>$goodsNo,
                            'salePrice'=>0,
                            'saleCnt'=>0,
                            'cartCnt'=>0,
                            'wishCnt'=>0
                        ];
                    }
                    $goodsData[$goodsNo]['hitCnt'] += $val;
                }
            }
        }

        // 항목별 총 개수 구하기
        $totalCnt = ['salePrice'=>0, 'saleCnt'=>0, 'cartCnt'=>0, 'wishCnt'=>0, 'hitCnt'=>0];
        foreach($goodsData as $goodsNo => $val) {
            $totalCnt['salePrice'] += $val['salePrice'];
            $totalCnt['saleCnt'] += $val['saleCnt'];
            $totalCnt['cartCnt'] += $val['cartCnt'];
            $totalCnt['wishCnt'] += $val['wishCnt'];
            $totalCnt['hitCnt'] += $val['hitCnt'];
        }

        // 최소값 지정
        if($totalCnt['salePrice'] <= 0) $totalCnt['salePrice'] = 0.1;
        if($totalCnt['saleCnt'] <= 0) $totalCnt['saleCnt'] = 0.1;
        if($totalCnt['cartCnt'] <= 0) $totalCnt['cartCnt'] = 0.1;
        if($totalCnt['wishCnt'] <= 0) $totalCnt['wishCnt'] = 0.1;
        if($totalCnt['hitCnt'] <= 0) $totalCnt['hitCnt'] = 0.1;

        // 항목별 백분율 비율 계산
        $defaultRatio = [
            'salePrice'=>1 / 100,
            'saleCnt'=>($totalCnt['salePrice'] / $totalCnt['saleCnt']) / 100,
            'cartCnt'=>($totalCnt['salePrice'] / $totalCnt['cartCnt']) / 100,
            'wishCnt'=>($totalCnt['salePrice'] / $totalCnt['wishCnt']) / 100,
            'hitCnt'=>($totalCnt['salePrice'] / $totalCnt['hitCnt']) / 100,
        ];

        foreach($goodsData as $goodsNo => &$val)
        {
            $val['totalSalePrice'] = ($val['salePrice'] * $defaultRatio['salePrice']) * $itemPointRatio['salePrice'];
            $val['totalSaleCnt'] = ($val['saleCnt'] * $defaultRatio['saleCnt']) * $itemPointRatio['saleCnt'];
            $val['totalCartCnt'] = ($val['cartCnt'] * $defaultRatio['cartCnt']) * $itemPointRatio['cartCnt'];
            $val['totalWishCnt'] = ($val['wishCnt'] * $defaultRatio['wishCnt']) * $itemPointRatio['wishCnt'];
            $val['totalHitCnt'] = ($val['hitCnt'] * $defaultRatio['hitCnt']) * $itemPointRatio['hitCnt'];

            $val['totalSummary'] = $val['totalSalePrice'] + $val['totalSaleCnt'] + $val['totalCartCnt'] + $val['totalWishCnt'] + $val['totalHitCnt'];
        }

        usort($goodsData,function($item1, $item2) {
            if ($item1['totalSummary'] == $item2['totalSummary']) return 0;
            return ($item1['totalSummary'] < $item2['totalSummary']) ? 1 : -1;
        });

        // 인기상품 구분 데이터 삭제
        $arrBind = [];
        $this->db->bind_param_push($arrBind, 'i', $populateSno);
        $this->db->set_delete_db('mc_populateRank', 'populateSno = ?', $arrBind);
        unset($arrBind);
        
        // 인기상품별 랭킹 데이터 입력
        foreach($goodsData as $key => &$val) {
            $arrBind = [];
            $query = "INSERT INTO mc_populateRank SET populateSno = ?, goodsNo =? , rank = ?, regDt = now()";
            $this->db->bind_param_push($arrBind, 'i', trim($populateSno));
            $this->db->bind_param_push($arrBind, 'i', trim($val['goodsNo']));
            $this->db->bind_param_push($arrBind, 'i', trim($key+1));
            $this->db->bind_query($query, $arrBind);
        }

        return ['result'=>'success'];
    }

    public function test() {
        $strSQL = 'SELECT g.goodsNo, g.goodsNm, ifnull(pr.rank, 9999999) rank FROM es_goods as g LEFT JOIN mc_populateRank as pr ON g.goodsNo=pr.goodsNo WHERE g.cateCd IN ("011") ORDER BY ifnull(pr.rank, 9999999) ASC';
    }
}