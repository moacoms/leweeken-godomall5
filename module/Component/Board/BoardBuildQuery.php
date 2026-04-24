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

namespace Component\Board;

use Component\Moacoms\McBoardContents;
use Component\Order\Order;
use Component\Board\Board;
use Component\Database\DBTableField;
use Framework\StaticProxy\Proxy\App;

class BoardBuildQuery extends \Bundle\Component\Board\BoardBuildQuery
{
    /**
     * selectList
     *
     * @param null $search
     * @param array|null $addWhereQuery
     * @param int $offset
     * @param int $limit
     * @param null $arrInclude 포함시킬 필드. 게시글필드는 prefix b. / 상품필드는 prefix g. / 회원필드는 prefix m.
     * @param null $orderByField 정렬시킬 필드
     * @return mixed
     */
    public function selectList($search = null, array $addWhereQuery = null, $offset = 0, $limit = 10, $arrInclude = null, $orderByField = null)
    {
        $req = \Request::get()->toArray();

        if ($search) {
            list($strWhere, $arrBind) = self::getQueryWhere($search);
            $strWhere = (!$strWhere) ? "" : " AND " . $strWhere;
        }
        if(!$orderByField) {
            if($req['sort']) {
                $orderByField = $req['sort'];
            }
            else if($search['sort']) {
                // 보안이슈 : 게시글 관리 정렬 값 체크
                if (!in_array($search['sort'], $search['boardListSort'])) {
                    $orderByField = 'b.groupNo asc';
                } else {
                    $orderByField = $search['sort'];
                }
            } else {
                $orderByField = 'b.groupNo asc';
            }
        }

        $joinGoods = false;
        $joinGoodsImage = false;
        if ($arrInclude) {
            foreach ($arrInclude as $_field) {
                switch (substr($_field, 0, 2)) {
                    case 'gi.' :
                        if (self::$_cfg['bdGoodsFl'] == 'y') {
                            $joinGoods = true;
                            $joinGoodsImage = true;
                            $gField[] = $_field;
                        }
                        break;
                    case 'g.':
                        if (self::$_cfg['bdGoodsFl'] == 'y') {
                            $joinGoods = true;
                            $gField[] = $_field;
                        }
                        break;
                    case 'm.' :
                        $mField[] = $_field;
                    case 'b.' :
                        $bField[] = $_field;
                        break;
                    default :
                        $bField[] = 'b.' . $_field;
                }
            }
            $boardFields = implode(',', $bField);
            if($gField) {
                $goodsFields = ',' . implode(',', $gField);
            }

        } else {
            $boardFields = implode(',', DBTableField::setTableField('tableBd', null, ['apiExtraData','contents'], 'b'));
            //$boardFields.=',SUBSTRING(b.contents,1,1000) as contents';
            $boardFields .= ', b.contents as contents';
            if (self::$_cfg['bdGoodsFl'] == 'y') {
                $joinGoods = true;
                $joinGoodsImage = true;
                $arrGoodsField = ['scmNo','goodsNm','goodsPrice','brandCd','makerNm','originNm','imagePath','imageStorage','onlyAdultFl','onlyAdultImageFl'];
                $goodsFields = ','.implode(',', DBTableField::setTableField('tableGoods', $arrGoodsField, null, 'g'));
            }

            if (self::$_cfg['goodsType'] == 'order') {
                $joinExtra = true;
                $arrExtraField = ',goodsNoText,orderGoodsNoText';
            }
        }
        $boardField = 'b.sno,b.regDt,b.modDt,' . $boardFields . $goodsFields . $arrExtraField;

        // 모아컴즈 : 20220526 : 매거진의 경우 예외처리
        if(in_array(self::$_bdId, [BOARD::BOARD_CONTENTS])) {
            $req = \Request::get()->toArray();
            // 서브카테고리 검색
            if($req['ctype']) {
                $strWhere .= ' AND bi.ctype="'.$req['ctype'].'" ';
            }
            if($req['subSubject']) {
                $strWhere .= ' AND b.subSubject="'.$req['subSubject'].'" ';
            }
            // 정렬
            if($req['sort'] == 'regDt') $orderByField = 'b.regDt desc';
            else if($req['sort'] == 'recommend') $orderByField = 'b.recommend desc';
            else if($req['sort'] == 'likeCnt') $orderByField = 'bi.likeCnt desc';
            else $orderByField = 'displayPageSort desc, b.sno desc';

            // 내가 좋아요(추천)한 기록이 있는지 확인
            $boardField .= ', (SELECT count(*) FROM es_boardRecommend WHERE b.sno=bdSno AND bdId="'.BOARD::BOARD_CONTENTS.'" AND memNo="'.\Session::get('member.memNo').'") as myRecommend';
            // 서브카테고리 정보 조회
            $boardField .= ', bi.ctype, bi.displayFl, bi.displayMainPos, bi.displayPagePos, bi.copyText, bi.hashtag, bi.displayRecommendFl, bi.displayMemoFl, bi.displayShareFl, bi.displayBottomFl, bi.displayDetailTitleFl, bi.detailTitle, bi.detailLinkPc, bi.detailLinkMobile, bi.bottomLeftInfo, bi.bottomRightInfo, bi.writeDt, bi.subSubjectGroupFl, bi.sourceWriter, bi.sourceNm';
            $strSQL = " SELECT " . $boardField . " FROM " . DB_BD_ . self::$_bdId . " as b LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno";

            // 모아컴즈 : 20220707 : 좋아요 게시글만 조회
            if($search['wishFl'] == 'y') {
                $strSQL = " SELECT " . $boardField . " FROM " . DB_BD_ . self::$_bdId . " as b LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno LEFT JOIN es_boardRecommend as br ON b.sno=br.bdSno";
                $strWhere .= ' AND br.memNo = "'.\Session::get('member.memNo').'"';
                $orderByField = 'br.regdt DESC';
            }

        }
        else if(in_array(self::$_bdId, [BOARD::BASIC_GOODS_REIVEW_ID, BOARD::BASIC_GOODS_QA_ID])) {
            $req = \Request::get()->toArray();

            if($req['goodsNo'])
                $orderByField = 'bi.bestFl desc, b.groupNo asc';
            else
                $orderByField = 'b.groupNo asc';

            if ($req['bestFl'] == 'y') $strWhere .= ' AND bi.bestFl = "y" ';
            else if ($req['bestFl'] == 'n') $strWhere .= ' AND bi.bestFl != "y" ';

            // 서브카테고리 정보 조회
            $boardField .= ', bi.bestFl';
            $strSQL = " SELECT " . $boardField . " FROM " . DB_BD_ . self::$_bdId . " as b LEFT JOIN mc_boardInfo as bi ON b.sno=bi.bdSno AND bi.bdId='".self::$_bdId."'";
        }
        else {
            $strSQL = " SELECT " . $boardField . " FROM " . DB_BD_ . self::$_bdId . " as b  ";
        }

        if ($joinGoods) {
            $strSQL .= " LEFT OUTER JOIN " . DB_GOODS . " as g ON b.goodsNo = g.goodsNo ";

            // 모아컴즈 : 20220525 : 브랜드명 노출
            $boardField .= ', (SELECT cateNm FROM es_categoryBrand WHERE cateCd=g.brandCd) as brandNm';

            if (\Request::getSubdomainDirectory() !== 'admin') {
                //접근권한 체크
                if (gd_check_login()) {
                    $strGoodsWhere = ' (g.goodsAccess !=\'group\'  OR (g.goodsAccess=\'group\' AND FIND_IN_SET(\''.\Session::get('member.groupSno').'\', REPLACE(g.goodsAccessGroup,"'.INT_DIVISION.'",","))) OR (g.goodsAccess=\'group\' AND !FIND_IN_SET(\''.\Session::get('member.groupSno').'\', REPLACE(g.goodsAccessGroup,"'.INT_DIVISION.'",",")) AND g.goodsAccessDisplayFl =\'y\'))';
                } else {
                    $strGoodsWhere = ' (g.goodsAccess=\'all\' OR (g.goodsAccess !=\'all\' AND g.goodsAccessDisplayFl =\'y\'))';
                }

                //성인인증안된경우 노출체크 상품은 노출함
                if (gd_check_adult() === false) {
                    $strGoodsWhere .= ' AND (onlyAdultFl = \'n\' OR (onlyAdultFl = \'y\' AND onlyAdultDisplayFl = \'y\'))';
                }

                $strWhere .=" AND (b.goodsNo = '0' OR (b.goodsNo > 0 AND " .$strGoodsWhere."))";
            }
        }
        if ($joinExtra) {
            $strSQL .= " LEFT OUTER JOIN " . DB_BOARD_EXTRA_DATA . " as bet ON bet.bdId = '".self::$_bdId."' AND  b.sno = bet.bdSno ";
        }
        $strSQL .= " WHERE 1 " . $strWhere;

        if ($addWhereQuery) {
            foreach($addWhereQuery as $key=>$val) {
                if(!$val){
                    unset($addWhereQuery[$key]);
                }
            }
            $strSQL .= ' AND ' . implode(' AND ', $addWhereQuery);
        }
        $limit = $limit ?? 10;
        $strSQL .= " ORDER BY  ".$orderByField."  ,  groupThread  "."LIMIT {$offset},{$limit}";

        $result = self::$_db->slave()->query_fetch($strSQL, $arrBind);


        if ($joinGoodsImage) {
            foreach ($result as &$row) {
                if ($row['goodsNo']) {
                    $goodsNos[] = $row['goodsNo'];
                }
            }

            if ($goodsNos) {
                $sql = "SELECT gi.goodsNo,gi.imageSize,gi.imageNo,gi.imageName FROM " . DB_GOODS_IMAGE . " as gi WHERE gi.goodsNo in (" . implode(",", $goodsNos) . ") AND gi.imageKind='main' ";   //리스트이미지로
                $goodsImageData = self::$_db->query_fetch($sql);
                foreach ($goodsImageData as $_goodsData) {
                    $arrGoodsJoinData[$_goodsData['goodsNo']] = $_goodsData;
                }
                foreach ($result as &$row) {
                    foreach ($gField as $_key=>$val) {
                        $row[$val] = $arrGoodsJoinData[$row['goodsNo']][$val];
                    }
                    $row['imageSize'] = $arrGoodsJoinData[$row['goodsNo']]['imageSize'];
                    $row['imageNo'] = $arrGoodsJoinData[$row['goodsNo']]['imageNo'];
                    $row['imageName'] = $arrGoodsJoinData[$row['goodsNo']]['imageName'];
                    $row['cateCd'] = $arrGoodsJoinData[$row['goodsNo']]['cateCd'];
                }
            }
        }

        // 모아컴즈 : 20220526 : 매거진의 경우 서브카테고리명 조회
        if(in_array(self::$_bdId, [BOARD::BOARD_CONTENTS])) {
            foreach ($result as &$row) {
                gd_isset($row['ctype'], 'magazine');
                $row['categoryNm'] = $row['category'] != '미설정' ? $row['category'] : '';
                $row['contents'] = strip_tags($row['contents']);
                $row['bottomLeftInfo'] = json_decode($row['bottomLeftInfo'], true);
                $row['bottomRightInfo'] = json_decode($row['bottomRightInfo'], true);
                $row['hashtag'] = str_replace(chr(13).chr(10), '<br>', $row['hashtag']);

                $row['copyText'] = str_replace(chr(10), '<br>', $row['copyText']);
;
                if(\Request::isMobile()) {
                    $row['detailLink'] = $row['detailLinkMobile'];
                    $row['bottomLeftInfo']['link'] = $row['bottomLeftInfo']['linkMobile'];
                    $row['bottomRightInfo']['link'] = $row['bottomRightInfo']['linkMobile'];
                }
                else {
                    $row['detailLink'] = $row['detailLinkPc'];
                    $row['bottomLeftInfo']['link'] = $row['bottomLeftInfo']['linkPc'];
                    $row['bottomRightInfo']['link'] = $row['bottomRightInfo']['linkPc'];
                }

                // 상담요청
                if($row['bottomLeftInfo']['type'] == 'c') {
                    $row['bottomLeftInfo']['title'] = '상담요청';
                    $row['bottomLeftInfo']['link'] = '/board/view.php?ctype='.$row['ctype'].'&bdId='.self::$_bdId.'&sno='.$row['sno'].'&layeropen=y';
                }
                // 견적문의
                else if($row['bottomLeftInfo']['type'] == 'e') {
                    $row['bottomLeftInfo']['title'] = '견적문의';
                    $row['bottomLeftInfo']['link'] = '/board/view.php?ctype='.$row['ctype'].'&bdId='.self::$_bdId.'&sno='.$row['sno'].'&layeropen=y';
                }
                // 별도링크
                else {
                    if(!$row['bottomLeftInfo']['link']) $row['bottomLeftInfo']['link'] = '/board/view.php?ctype='.$row['ctype'].'&bdId='.self::$_bdId.'&sno='.$row['sno'].'&layeropen=y';
                }

                if(!$row['bottomRightInfo']['link']) $row['bottomRightInfo']['link'] = '/board/view.php?ctype='.$row['ctype'].'&bdId='.self::$_bdId.'&sno='.$row['sno'];
                if(!$row['bottomRightInfo']['title']) $row['bottomRightInfo']['title'] = '포트폴리오 자세히보기';
                if(!$row['detailLink']) $row['detailLink'] = '/board/view.php?ctype='.$row['ctype'].'&bdId='.self::$_bdId.'&sno='.$row['sno'];
            }
        }

        return $result;
    }

    /**
     * 게시글갯수 노출
     *
     * @param null $search
     * @param array|null $addWhereQuery
     * @return mixed
     */
    public function selectCount($search = null, array $addWhereQuery = null)
    {
        if ($search) {
            list($strWhere, $arrBind, $arrJoin) = self::getQueryWhere($search);
            $strWhere = (!$strWhere) ? "" : " AND " . $strWhere;
        }

        //검색결과로 조인여부 결정
        foreach($addWhereQuery as $_val) {
            if(strpos($_val,'g.')!==false){ //상품필드가 조건절에 포함되어있으면 조인
                $goodsJoin = true;
            }
        }

        if(self::$_cfg['bdGoodsFl'] == 'y') {
            $goodsJoin = true;
        }

        if (in_array(DB_GOODS, $arrJoin) || $goodsJoin) {
            $leftJoinGoods = " LEFT OUTER  JOIN " . DB_GOODS . " AS g
                    ON g.goodsNo = b.goodsNo ";

            if (\Request::getSubdomainDirectory() !== 'admin') {
                //접근권한 체크
                if (gd_check_login()) {
                    $strGoodsWhere = ' (g.goodsAccess !=\'group\'  OR (g.goodsAccess=\'group\' AND FIND_IN_SET(\''.\Session::get('member.groupSno').'\', REPLACE(g.goodsAccessGroup,"'.INT_DIVISION.'",","))) OR (g.goodsAccess=\'group\' AND !FIND_IN_SET(\''.\Session::get('member.groupSno').'\', REPLACE(g.goodsAccessGroup,"'.INT_DIVISION.'",",")) AND g.goodsAccessDisplayFl =\'y\'))';
                } else {
                    $strGoodsWhere = '  (g.goodsAccess=\'all\' OR (g.goodsAccess !=\'all\' AND g.goodsAccessDisplayFl =\'y\'))';
                }

                //성인인증안된경우 노출체크 상품은 노출함
                if (gd_check_adult() === false) {
                    $strGoodsWhere .= ' AND (onlyAdultFl = \'n\' OR (onlyAdultFl = \'y\' AND onlyAdultDisplayFl = \'y\'))';
                }

                $strWhere .=" AND (b.goodsNo = '0' OR (b.goodsNo > 0 AND " .$strGoodsWhere."))";
            }
        }

        if (in_array(DB_MEMBER, $arrJoin)) {
            $leftJoinMember = " LEFT OUTER  JOIN " . DB_MEMBER . " AS m
                    ON m.memNo = b.memNo ";
        }

        // 모아컴즈 : 20220526 : 컨텐츠 게시글 경우 테이블 추가 검색
        if(in_array(self::$_bdId, [BOARD::BOARD_CONTENTS])) {
            $strSQL = " SELECT count(*) AS cnt FROM " . DB_BD_ . self::$_bdId . " as b  LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno ";

            // 모아컴즈 : 20220707 : 좋아요 게시글만 조회
            if($search['wishFl'] == 'y') {
                $strSQL = " SELECT count(*) AS cnt FROM " . DB_BD_ . self::$_bdId . " as b LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno LEFT JOIN es_boardRecommend as br ON b.sno=br.bdSno";
                $strWhere .= ' AND br.memNo = "'.\Session::get('member.memNo').'"';
            }
        }
        else if(in_array(self::$_bdId, [BOARD::BASIC_GOODS_REIVEW_ID, BOARD::BASIC_GOODS_QA_ID])) {
            $req = \Request::get()->toArray();
            if ($req['bestFl'] == 'y') $strWhere .= ' AND bi.bestFl="y" ';
            else if ($req['bestFl'] == 'n') $strWhere .= ' AND bi.bestFl!="y" ';
            $strSQL = " SELECT count(*) AS cnt FROM " . DB_BD_ . self::$_bdId . " as b LEFT JOIN mc_boardInfo as bi ON b.sno=bi.bdSno AND bi.bdId='".self::$_bdId."'";
        }
        else {
            $strSQL = " SELECT count(*) AS cnt FROM " . DB_BD_ . self::$_bdId . " as b  ";
        }

        $strSQL .= $leftJoinGoods . $leftJoinMember;
        $strSQL .= " WHERE 1 " . $strWhere;
        if ($addWhereQuery) {
            $strSQL .= ' AND ' . implode(' AND ', $addWhereQuery);
        }


        $result = self::$_db->slave()->query_fetch($strSQL, $arrBind, false);

        return $result['cnt'];
    }
}