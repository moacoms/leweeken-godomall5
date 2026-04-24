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

// 모아컴즈 : 20220615 : 인기상품 진열 순서(RANK 20)
class McMainPopulate extends \Component\AbstractComponent
{
    public function __construct()
    {
        parent::__construct();
    }

    // 인기상품 목록 조회(관리자용)
    public function getPopulateListAdmin()
    {
        $arrBind = [];
        $strSQL = 'SELECT p.*, mp.sort FROM es_populateTheme as p JOIN mc_mainPopulate as mp ON p.sno=mp.populateSno ORDER BY mp.sort';
        $data = $this->db->query_fetch($strSQL, $arrBind);

        return $data;
    }

    // 인기상품 목록 저장(관리자용)
    public function savePopulateList($postValue)
    {
        $strSQL = 'TRUNCATE mc_mainPopulate';
        $this->db->query($strSQL);

        foreach($postValue['sno'] as $key => $val) {
            $getData = ['populateSno'=>$val, 'sort'=>$key];
            $arrBind = $this->db->get_binding(DBTableField::tableMcMainPopulate(), $getData, 'insert', array_keys($getData));
            $this->db->set_insert_db('mc_mainPopulate', $arrBind['param'], $arrBind['bind'], 'y');
        }

        return true;
    }

    // 인기상품 목록 조회(관리자용)
    public function getPopulateList()
    {
        $arrWhere = [];
        $arrWhere[] = 'p.displayFl="y"';

        if(\Request::isMobile())
            $arrWhere[] = 'p.mobileUseFl="y"';
        else
            $arrWhere[] = 'p.useFl="y"';

        $arrBind = [];
        $strSQL = 'SELECT p.*, mp.sort FROM es_populateTheme as p JOIN mc_mainPopulate as mp ON p.sno=mp.populateSno WHERE '.implode(' AND ', $arrWhere).' ORDER BY mp.sort';
        $data = $this->db->query_fetch($strSQL, $arrBind);

        $list = [];
        foreach($data as &$val)
        {
            // 상품 클릭수 순위(SELECT * FROM es_goodsViewStatistics WHERE `mallSno` = ? AND (`viewYMD` BETWEEN ? AND ?) ORDER BY `viewYMD` asc)
            $populate = new Populate($val['sno']);
            $goodsData = $populate->getGoodsInfo('main');
            
            $goodsNo = [];
            $i=0;
            foreach($goodsData['listData'] as $goods) {
                $i++;
                if($i > 20 ) continue; // 상위 20개만 출력되도록 함
                $goodsNo[] = $goods['goodsNo'];
            }

            // 상품이 있는 인기항목만 노출 할 수 있도록 함
//            if($goodsNo) {
//                $val['goodsNo'] = implode('||', $goodsNo);
//                $list[] = $val;
//            }

            $val['goodsNo'] = implode('||', $goodsNo);
            $list[] = $val;
        }

        return $list;
    }
}