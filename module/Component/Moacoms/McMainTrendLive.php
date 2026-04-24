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

// 모아컴즈 : 20220615 : 트렌드 라이브
class McMainTrendLive extends \Component\AbstractComponent
{
    public function __construct()
    {
        parent::__construct();
    }

    // 트랜드 라이브 목록 조회
    public function getTrendLiveListAdmin()
    {
        $arrBind = [];
        $strSQL = 'SELECT * FROM mc_mainTrendLive ORDER BY sort, regDt ASC';
        $data = $this->db->query_fetch($strSQL, $arrBind);

        return $data;
    }

    // 트랜드 라이브 상세 정보 조회
    public function getTrendLiveDataAdmin($sno)
    {
        $arrBind = [];
        $strSQL = 'SELECT * FROM mc_mainTrendLive WHERE sno = ?';
        $this->db->bind_param_push($arrBind, 'i', $sno);
        $data = $this->db->query_fetch($strSQL, $arrBind, false);

        return $data;
    }

    // 트랜드 라이브 순서 저장
    public function saveTrendLiveList($postValue)
    {
        foreach($postValue['sno'] as $key => $val) {
            $arrBind = null;
            $this->db->bind_param_push($arrBind, 'i', $key);
            $this->db->bind_param_push($arrBind, 'i', $val);
            $this->db->set_update_db('mc_mainTrendLive', 'sort = ?' , 'sno = ?' , $arrBind);
            $res = $this->db->affected_rows();
        }

        return true;
    }

    // 트랜드 라이브 삭제
    public function removeData($sno)
    {
        if(!$sno)
            throw new Exception(__('삭제 할 번호를 지정해주세요'));

        $arrBind = [];
        $this->db->bind_param_push($arrBind, 'i', $sno);
        $this->db->set_delete_db('mc_mainTrendLive', 'sno = ?', $arrBind);
        unset($arrBind);

        return ['result'=>true];
    }

    // 카테고리 목록 조회
    public function getCategoryListAdmin($category)
    {
        $arrBind = [];
        $strSQL = 'SELECT cg.cateNm, cg.cateCd, (SELECT count(*) FROM es_categoryGoods WHERE cateCd like concat(cg.cateCd,"___")) as cateCnt FROM es_categoryGoods as cg WHERE cg.cateCd like "'.$category.'___"';
        $list = $this->db->query_fetch($strSQL, $arrBind);

        return ['result'=>true, 'list'=>$list];
    }

    // 데이터 저장
    public function saveData($postValue)
    {
        if(!$postValue['themeNm'])
            throw new Exception(__('테마명을 입력해주세요'));

        $cateCd = null;
        foreach($postValue['category'] as $val) {
            if($val) $cateCd = $val;
        }

        if(!$cateCd)
            throw new Exception(__('카테고리를 선택해주세요'));

        $setData = [
            'themeNm'=>$postValue['themeNm'],
            'displayFl'=>gd_isset($postValue['displayFl'], 'y'),
            'cateCd'=>$cateCd
        ];

        if($postValue['sno']) {
            $arrBind = $this->db->get_binding(DBTableField::tableMcTrendLive(), $setData, 'update', array_keys($setData), ['idx']);
            $this->db->bind_param_push($arrBind['bind'], 'i', $postValue['sno']);
            $this->db->set_update_db('mc_mainTrendLive', $arrBind['param'], 'sno = ?', $arrBind['bind'], false);
            $res = $this->db->affected_rows();
            unset($arrBind);
        }
        else {
            $arrBind = $this->db->get_binding(DBTableField::tableMcTrendLive(), $setData, 'insert', array_keys($setData));
            $this->db->set_insert_db('mc_mainTrendLive', $arrBind['param'], $arrBind['bind'], 'y');
            $res = $this->db->insert_id();
            unset($arrBind);
        }

        return ['result'=>$res];
    }

    // 메인 노출용 상품 조회
    public function getTrendLiveList()
    {
        $arrBind = [];
        $strSQL = 'SELECT sno, themeNm, cateCd FROM mc_mainTrendLive WHERE displayFl="y" ORDER BY sort, regDt ASC';
        $data = $this->db->query_fetch($strSQL, $arrBind);

        $list = [];
        foreach($data as $val)
        {
            $arrBind = [];
            $strSQL = 'SELECT g.goodsNo FROM es_goodsLinkCategory as c LEFT JOIN es_goods as g ON c.goodsNo=g.goodsNo WHERE c.cateCd = ? AND g.soldOutFl="n" AND g.goodsDisplayFl="y" AND g.goodsDisplayMobileFl="y" AND g.goodsSellFl="y" AND g.goodsSellMobileFl="y" ORDER BY RAND() LIMIT 100';
            $this->db->bind_param_push($arrBind, 'i', $val['cateCd']);
            $getGoodsData = $this->db->query_fetch($strSQL, $arrBind);

            $goodsNo = [];
            foreach($getGoodsData as $goods) {
                $goodsNo[] = $goods['goodsNo'];
            }

            if($goodsNo) {
                $val['goodsNo'] = implode('||', $goodsNo);
                $list[] = $val;
            }
        }
        
        return $list;
    }

    // 트랜드 라이브 노출 토글
    public function displayToggle($sno)
    {
        if(!$sno)
            throw new Exception(__('변경 할 번호를 지정해주세요'));

        $arrBind = [];
        $strSQL = 'SELECT displayFl FROM mc_mainTrendLive WHERE sno = ?';
        $this->db->bind_param_push($arrBind, 'i', $sno);
        $getData = $this->db->query_fetch($strSQL, $arrBind, false);

        if($getData) {
            $displayFl = ($getData['displayFl'] == 'y') ? 'n' : 'y';

            $setData = ['displayFl' => $displayFl];
            $arrBind = $this->db->get_binding(DBTableField::tableMcTrendLive(), $setData, 'update', array_keys($setData), ['idx']);
            $this->db->bind_param_push($arrBind['bind'], 'i', $sno);
            $this->db->set_update_db('mc_mainTrendLive', $arrBind['param'], 'sno = ?', $arrBind['bind'], false);
            unset($arrBind);

            return ['result'=>true, 'sno'=>$sno, 'displayFl'=>$displayFl];
        }
        else {
            return ['result'=>false];
        }
    }
}