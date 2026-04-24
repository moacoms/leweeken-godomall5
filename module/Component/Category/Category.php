<?php

/**
 * 카테고리 class
 *
 * 카테고리 관련 Class
 * @author    artherot
 * @version   1.0
 * @since     1.0
 * @copyright ⓒ 2016, NHN godo: Corp.
 */
namespace Component\Category;

use Component\Database\DBTableField;
use Component\Storage\Storage;
use Framework\Utility\ArrayUtils;
use Framework\Utility\StringUtils;
use Framework\Debug\Exception\AlertRedirectException;
use Globals;
use Request;
use Session;

class Category extends \Bundle\Component\Category\Category
{

    /**
     * 카테고리 정보 출력
     * 완성된 쿼리문은 $db->strField , $db->strJoin , $db->strWhere , $db->strGroup , $db->strOrder , $db->strLimit 멤버 변수를
     * 이용할수 있습니다.
     *
     * @param string $cateCd 카테고리 코드 번호 (기본 null)
     * @param string $cateField 출력할 필드명 (기본 null)
     * @param array $arrBind bind 처리 배열 (기본 null)
     * @param bool|string $dataArray return 값을 배열처리 (기본값 false)
     * @param null $search 검색 조건 [field : 찾는 필드 , value : 찾는 값]
     * @return array 카테고리 정보
     */
    public function getCategoryInfo($cateCd = null, $cateField = null, $arrBind = null, $dataArray = false,$search = null)
    {
        if (is_null($arrBind)) {
            // $arrBind = array();
        }

        if ($cateCd) {

            // 상품 코드가 배열인 경우
            if(is_array($cateCd) === true) {
                $arrWhere = "cateCd IN ('" . implode("','", $cateCd) . "')";
                // 상품 코드가 하나인경우
            } else {
                $arrWhere  =" cate.cateCd = ?";
                $this->db->bind_param_push($arrBind, 'i', $cateCd);
            }

            if ($this->db->strWhere) {
                $this->db->strWhere = $arrWhere." AND " . $this->db->strWhere;
            } else {
                $this->db->strWhere = $arrWhere;
            }
        }

        if($search){
            $validSearchField = ['cateNm'];
            if(in_array($search['field'],$validSearchField)){
                $this->db->strWhere .= $search['field']."  LIKE concat('%',?,'%') " ;
                $this->db->bind_param_push($arrBind, 's', $search['keyword']);
            }
        }

        if ($cateField) {
            if ($this->db->strField) {
                $this->db->strField = $cateField . ', ' . $this->db->strField;
            } else {
                $this->db->strField = $cateField;
            }
        }
        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . $this->cateTable . ' as cate ' . implode(' ', $query);
        $getData = $this->db->query_fetch($strSQL, $arrBind);


        if (count($getData) == 1 && $dataArray === false) {
            return gd_htmlspecialchars_stripslashes($getData[0]);
        }

        return gd_htmlspecialchars_stripslashes($getData);
    }

    /**
     * 사용자 상품 카테고리 출력
     *
     * @param mixed  $cateCd   카테고리 코드(또는 코드 배열)
     * @param string $cateType 카테고리 타입(상품, 브랜드)
     * @param class  $db       db 클래스
     *
     * @return array 카테고리의 현재위치
     */
    public function getCategories($cateCd, $cateType = null, &$db = null)
    {
        $mallBySession = SESSION::get(SESSION_GLOBAL_MALL);
        gd_isset($mallBySession['sno'],DEFAULT_MALL_NUMBER);

        switch ($cateType) {
            case 'brand' : {
                $cateLength = DEFAULT_LENGTH_BRAND;
                break;
            }
            default: {
                $cateLength = DEFAULT_LENGTH_CATE;
            }
        }
        if (!is_object($db)) {
            $db = \App::load('DB');
        }

        $userWhere = ' AND cateDisplayFl = \'y\'';
        $tmpSplit = str_split($cateCd, $cateLength);
        $tmpCate = '';
        for ($i = 0; $i < count($tmpSplit); $i++) {
            $tmpCate .= $tmpSplit[$i];
            $tmpLength = (($this->cateLength * ((strlen($tmpCate) / $this->cateLength) - 1)) + $this->cateLength);

            $whereStr = 'cateCd LIKE \'' . substr($tmpCate, 0, ($tmpLength - $this->cateLength)) . '%\' AND length(cateCd) = \'' . $tmpLength . '\' AND divisionFl = \'n\'' . gd_isset($userWhere);

            //현재 상점몰을 기준으로 카테고리 리스트 가져오기. - 2018.10.15 parkjs
            $whereStr .= ' AND FIND_IN_SET(' . $mallBySession['sno'] . ', mallDisplay) ';
            // 모아컴즈 HD : 20220707 : 브랜드 필드
            if($this->cateType == 'brand'){
                $field = 'cateCd,cateNm,cateKNm,catePcBn,cateMoBn';
            }else{ // 카테고리 필드
                $field = 'cateCd,cateNm,catePcBn,cateMoBn';
            }
            $tmpData = $this->getCategoryData(null, null, $field, $whereStr, 'cateSort asc');
            $cate = [];
            foreach ($tmpData as $k => $v) {
                $cate['data'][$v['cateCd']] = $v['cateNm'];
                if ($v['cateCd'] == $tmpCate) $cate['cateNm'] = $v['cateNm'];
                // 모아컴즈 HD : 20220707 : 한글 브랜드명
                if($this->cateType == 'brand' && $v['cateCd'] == $tmpCate) {
                    $cate['cateKNm'] = $v['cateKNm'];
                    // 모아컴즈 HD : 20220707 : 움직이는배너
                    $cate['catePcBn'] = $v['catePcBn'];
                    $cate['cateMoBn'] = $v['cateMoBn'];
                }else if($v['cateCd'] == $tmpCate){
                    // 모아컴즈 HD : 20220707 : 움직이는배너
                    $cate['catePcBn'] = $v['catePcBn'];
                    $cate['cateMoBn'] = $v['cateMoBn'];
                }

            }
            $resCategory[$tmpCate] = $cate;
        }

        return $resCategory;
    }

    /**
     * 카테고리 정보를 배열 형태로 출력
     *
     * @param array $data 카테고리 정보
     *
     * @return string 배열 형태의 카테고리 트리 정보
     */
    public function getTreeArray($data, $goodsCntFl = false,$selectboxImgFl = true)
    {
        if(Request::request()->has('imageFl')  && Request::request()->get('imageFl') =='n') $imageFl = false;
        else $imageFl = true;

        $jsonVar = [];
        $jsonArr = [];
        $cateLength = $this->cateLength;
        foreach ($data as $key => $val) {
            $jsonArr['cateCd'] = $val['cateCd'];
            $jsonArr['cateOverImg'] = $val['cateOverImg'];
            $jsonArr['divisionFl'] = $val['divisionFl'];
            if(Request::isMobile())  $val['cateImg'] = $val['cateImgMobile'];
            if ($goodsCntFl === true) {
                $jsonArr['goodsCnt'] = gd_isset($val['goodsCnt'], 0);
            }
            if (!$val['cateNm']) {
                $val['cateNm'] = '_no_name_';
            }

            if($val['cateImg'] && $imageFl && $selectboxImgFl) {
                if($val['cateOverImg']) $jsonArr['cateNm'] = "<img data-other-src='/data/category/".$val['cateOverImg']."' src='/data/category/".$val['cateImg']."' class='gd_menu_over'>";
                else $jsonArr['cateNm'] = "<img src='/data/category/".$val['cateImg']."' alt='".$val['cateNm']."'>";
            } else {
                if($val['cateOverImg'] && $imageFl)  $jsonArr['cateNm'] = "<span  data-other-src='/data/category/".$val['cateOverImg']."' data-other-text='".strip_tags(stripcslashes($val['cateNm']))."' class='gd_menu_over'>".strip_tags(stripcslashes($val['cateNm']))."</span>";
                else $jsonArr['cateNm'] = strip_tags(stripcslashes($val['cateNm']));
                // 모아컴즈 HD : 20220708 : 한글 브랜드명
                $jsonArr['cateKNm'] = strip_tags(stripcslashes($val['cateKNm']));
            }

            $tmp['Length'] = strlen($val['cateCd']);            // 현재 카티고리 길이

            if ($key == 0) {
                if ($tmp['Length'] == $this->cateLength) {
                    $cateLength = $this->cateLength;
                } else {
                    $cateLength = $tmp['Length'];
                }
            }

            // 1차 카테고리 인경우
            if ($tmp['Length'] == $cateLength) {
                $tmp['Info'][1] = &$jsonVar[$val['cateSort']][];
                $tmp['Info'][1] = $jsonArr;
                $tmp['Node'][1] = $val['cateCd'];
                // 1차 이상의 카테고리 인경우
            } else {
                $tmp['Chk1'] = ($tmp['Length'] - $cateLength) / $this->cateLength;
                $tmp['Chk2'] = $tmp['Chk1'] + 1;
                if (isset($tmp['Info'][$tmp['Chk1']]) === true && isset($tmp['Node'][$tmp['Chk1']]) === true) {
                    if ($tmp['Info'][$tmp['Chk1']]['cateCd'] == $tmp['Node'][$tmp['Chk1']]) {
                        $tmp['Info'][$tmp['Chk2']] = &$tmp['Info'][$tmp['Chk1']]['children'][$val['cateSort']][];
                        $tmp['Info'][$tmp['Chk2']] = $jsonArr;
                    }
                }
                $tmp['Node'][$tmp['Chk2']] = $val['cateCd'];
            }
        }

        return $this->sortCategoryJson($jsonVar);
    }

}