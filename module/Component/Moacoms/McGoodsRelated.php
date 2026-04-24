<?php

namespace Component\Moacoms;

use Component\Database\DBTableField;
use Cookie;
use Exception;
use Globals;
use Request;
use Session;
use App;

// 모아컴즈 : 20220525 : 관련 상품 조회
class McGoodsRelated extends \Bundle\Component\Goods\Goods
{
    // 카테고리 목록 조회(인기 상품 30개 랜덤 노출)
    public function getCategoryList($cateCd)
    {
        $arrWhere = null;
        $arrBind = null;
        $this->db->strField = '*';

        if(Request::isMobile()) {
            $arrWhere[] = 'goodsDisplayMobileFl="y" AND goodsSellMobileFl="y"';
        } else {
            $arrWhere[] = 'goodsDisplayFl="y" AND goodsSellFl="y"';
        }

        $arrWhere[] = 'cateCd = ? ';
        $this->db->bind_param_push($arrBind, 's', $cateCd);
        $this->db->strWhere = implode(' AND ', gd_isset($arrWhere));
        $this->db->strOrder = 'orderCnt DESC';
        $this->db->strLimit = '30';
        $arrQuery = $this->db->query_complete();
        $query = 'SELECT ' . array_shift($arrQuery) . ' FROM es_goods' . implode(' ', $arrQuery);
        $data = $this->db->query_fetch($query, $arrBind);
        $this->setGoodsListInfo($data, 'main');

        shuffle($data);

        return $data;
    }

    // 브랜드 목록 30개 랜덤 노출
    public function getBrandList($brandCd)
    {
        $arrWhere = null;
        $arrBind = null;
        $this->db->strField = '*';

        if(Request::isMobile()) {
            $arrWhere[] = 'goodsDisplayMobileFl="y" AND goodsSellMobileFl="y"';
        } else {
            $arrWhere[] = 'goodsDisplayFl="y" AND goodsSellFl="y"';
        }

        $arrWhere[] = 'brandCd = ? ';
        $this->db->bind_param_push($arrBind, 's', $brandCd);
        $this->db->strWhere = implode(' AND ', gd_isset($arrWhere));
        $this->db->strOrder = 'RAND()';
        $this->db->strLimit = '30';
        $arrQuery = $this->db->query_complete();
        $query = 'SELECT ' . array_shift($arrQuery) . ' FROM es_goods' . implode(' ', $arrQuery);
        $data = $this->db->query_fetch($query, $arrBind);
        $this->setGoodsListInfo($data, 'main');

        return $data;
    }
}