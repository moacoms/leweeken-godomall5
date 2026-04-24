<?php

namespace Component\Moacoms;

use Bundle\Component\Board\BoardList;
use Component\Board\Board;
use Component\Database\DBTableField;
use Cookie;
use Exception;
use Globals;
use Request;
use Session;
use App;
use Component\Board\BoardFront;
use Framework\Utility\DateTimeUtils;
use Framework\Utility\FileUtils;
use Framework\Utility\SkinUtils;
use Component\Storage\Storage;
use Component\Board\BoardView;
use Component\Validator\Validator;

// 모아컴즈 : 20220525 : 컨텐츠 게시판
class McBoardContents extends \Component\AbstractComponent
{
    const CTYPE = ['magazine'=>'매거진', 'selecterior'=>'셀렉테리어', 'reviewWeekend'=>'리뷰위켄드'];
    const CATEGORY = [
        'magazine'=>['미설정','BRAND','PRODUCT','STORY'],
        'selecterior'=>['미설정','셀렉매거진','공간디자인','홈스타일링','하이엔드모델링'],
        'reviewWeekend'=>['미설정']
    ];
    const DISPLAY = [
        'main'=>['n'=>'미설정','main1'=>'메인1','main2'=>'메인2','main3'=>'메인3'],
        'page'=>['n'=>'미설정','page1'=>'페이지1','page2'=>'페이지2','page3'=>'페이지3','page4'=>'페이지4','page5'=>'페이지5','page6'=>'페이지6'],
    ];

    const BOARD_FIELDS = 'b.*, bi.ctype, bi.displayFl, bi.displayMainPos, bi.displayPagePos, bi.copyText, bi.hashtag, bi.displayRecommendFl, bi.displayMemoFl, bi.displayShareFl, bi.displayBottomFl, bi.detailTitle, bi.displayDetailTitleFl, bi.detailLinkPc, bi.detailLinkMobile, bi.bottomLeftInfo, bi.bottomRightInfo, bi.writeDt, bi.subSubjectGroupFl, bi.sourceWriter, bi.sourceNm';

    // 모아컴즈 : 20220613 : 게시판 추가 정보 기록
    public function saveBoardInfo($cfg, $req)
    {
        if ($req['mode'] == 'write') {
            $arrQuery = $this->db->query_complete();
            $query = 'SELECT max(sno) as sno FROM ' . DB_BD_ . $cfg['bdId'] . '';
            $getData = $this->db->query_fetch($query, array(), false);
            $sno = $getData['sno'];
        } else $sno = $req['sno'];

        if($sno) {
            $req['subSubjectGroupFl'] = ($req['subSubjectGroupFl'] == 'y') ? 'y' : 'n';

            // 하단 좌측 버튼이 "별도링크"가 아닌 경우는 제목과 링크를 저장하지 않음
            if($req['bottomLeftInfo']['type'] != 'l') {
                unset($req['bottomLeftInfo']['title']);
                unset($req['bottomLeftInfo']['linkPc']);
                unset($req['bottomLeftInfo']['linkMobile']);
            }

            $setData = array(
                'ctype'=>$req['ctype'],
                'displayFl'=>$req['displayFl'],
                'displayMainPos'=>$req['displayMainPos'],
                'displayPagePos'=>$req['displayPagePos'],
                'displayRecommendFl'=>$req['displayRecommendFl'],
                'displayMemoFl'=>$req['displayMemoFl'],
                'displayShareFl'=>$req['displayShareFl'],
                'displayBottomFl'=>$req['displayBottomFl'],
                'detailTitle'=>$req['detailTitle'],
                'displayDetailTitleFl'=>$req['displayDetailTitleFl'],
                'detailLinkPc'=>$req['detailLinkPc'],
                'detailLinkMobile'=>$req['detailLinkMobile'],
                'bottomLeftInfo'=>$req['bottomLeftInfo'],
                'bottomRightInfo'=>$req['bottomRightInfo'],
                'writeDt'=>$req['writeDt'],
                'subSubjectGroupFl'=>$req['subSubjectGroupFl'],
                'sourceWriter'=>$req['sourceWriter'],
                'sourceNm'=>$req['sourceNm'],
            );

            gd_isset($setData['ctype'], 'magazine');
            gd_isset($setData['displayFl'], 'n');
            gd_isset($setData['displayMainPos'], 'none');
            gd_isset($setData['displayPagePos'], 'none');
            gd_isset($setData['displayRecommendFl'], 'y');
            gd_isset($setData['displayMemoFl'], 'y');
            gd_isset($setData['displayShareFl'], 'y');
            gd_isset($setData['displayBottomFl'], 'y');
            gd_isset($setData['detailTitle'], '');
            gd_isset($setData['displayDetailTitleFl'], 'y');
            gd_isset($setData['bottomLeftInfo'], []);
            gd_isset($setData['bottomRightInfo'], []);
            gd_isset($setData['writeDt'], date('Y-m-d'));

            // 정보가 있는지 조회
            $arrBind = [];
            $this->db->strField = 'count(*) as cnt';
            $this->db->strWhere = 'bdSno = ?';
            $this->db->bind_param_push($arrBind, 'i', $sno);
            $arrQuery = $this->db->query_complete();
            $query = 'SELECT ' . array_shift($arrQuery) . ' FROM mc_boardContentsInfo ' . implode(' ', $arrQuery);
            $getData = $this->db->query_fetch($query, $arrBind, false);
            unset($arrBind);

            if ($getData['cnt'] > 0) {
                $arrBind = $this->db->get_binding(DBTableField::tableMcBoardContentsInfo(), $setData, 'update', array_keys($setData), ['bdId', 'bdSno']);
                $this->db->bind_param_push($arrBind['bind'], 'i', $sno);
                $res = $this->db->set_update_db('mc_boardContentsInfo', $arrBind['param'], 'bdSno = ?', $arrBind['bind'], false);
                unset($arrBind);
            } else {
                $setData['bdSno'] = $sno;
                $arrBind = $this->db->get_binding(DBTableField::tableMcBoardContentsInfo(), $setData, 'insert');
                $this->db->set_insert_db('mc_boardContentsInfo', $arrBind['param'], $arrBind['bind'], 'y');
                unset($arrBind);
            }
            unset($setData);

            // 카피, 해시테그 업데이트
            $strSQL = 'UPDATE mc_boardContentsInfo SET copyText="'.addslashes($req['copyText']).'", hashtag="'.addslashes($req['hashtag']).'" WHERE bdSno="'.$sno.'"';
            $this->db->query($strSQL);

            // 작성자 변경
            $strSQL = 'UPDATE es_bd_contents SET writerNm="'.addslashes($req['writerNmTmp']).'" WHERE sno="'.$sno.'"';
            $this->db->query($strSQL);

            // 페이지 출력 재정렬
            $this->setPageReSort($req['ctype']);
        }
    }

    // 페이지 출력 재정렬
    public function setPageReSort($ctype = 'magazine')
    {
        $arrBind = null;
        $this->db->bind_param_push($arrBind, 's', $ctype);
        $this->db->set_update_db('mc_boardContentsInfo', 'displayPageSort = 9999999' , 'ctype = ?' , $arrBind);

        $arrBind = [];
        $strSQL = 'SELECT max(bdSno) as bdSno, displayPagePos FROM mc_boardContentsInfo WHERE ctype=? AND displayPagePos != "n" AND displayPagePos != "" GROUP BY displayPagePos';
        $this->db->bind_param_push($arrBind, 's', $ctype);
        $data = $this->db->query_fetch($strSQL, $arrBind);
        
        foreach($data as $val) {
            $sort = (10-str_replace('page', '', $val['displayPagePos'])) + 9999999;
            $sort = $sort ? $sort : '9999999';

            $arrBind = null;
            $this->db->bind_param_push($arrBind, 'i', $sort);
            $this->db->bind_param_push($arrBind, 'i', $val['bdSno']);
            $this->db->set_update_db('mc_boardContentsInfo', 'displayPageSort = ?' , 'bdSno = ?' , $arrBind);
        }
    }

    // 게시글의 추가 정보 조회
    public function getBoardAddInfo($bdId, $sno, $getData)
    {
        $arrBind = [];
        $this->db->strField = 'ctype, displayFl, displayMainPos, displayPagePos, displayPageSort, copyText, hashtag, displayRecommendFl, displayMemoFl, displayShareFl, displayBottomFl, detailTitle, displayDetailTitleFl, detailLinkPc, detailLinkMobile, bottomLeftInfo, bottomRightInfo, writeDt, subSubjectGroupFl, sourceWriter, sourceNm';
        $this->db->strWhere = 'bdSno = ?';
        $this->db->bind_param_push($arrBind, 'i', $sno);
        $arrQuery = $this->db->query_complete();
        $query = 'SELECT ' . array_shift($arrQuery) . ' FROM mc_boardContentsInfo' . implode(' ', $arrQuery);
        $infoData = $this->db->query_fetch($query, $arrBind, false);
        unset($arrBind);
        
        if($infoData) {
            $infoData['hashtag'] = str_replace(chr(13).chr(10), '<br>', $infoData['hashtag']);
            $infoData['bottomLeftInfo'] = json_decode($infoData['bottomLeftInfo'], true);
            $infoData['bottomRightInfo'] = json_decode($infoData['bottomRightInfo'], true);
            $getData = array_merge($getData, $infoData);
        }

        // 모아컴즈 : 20210826 : 이전/다음 데이터 조회
        if($getData['sno'])
        {
            $arrWhere = [];
            $arrWhere[] = 'b.isDelete = "n"';
            if(\Request::isMobile()) $arrWhere[] = 'bi.detailLinkMobile = ""';
            else $arrWhere[] = 'bi.detailLinkPc = ""';
            if($infoData['ctype']) $arrWhere[] = 'bi.ctype = "'.$infoData['ctype'].'"';

            // 이전(아래 게시글)
            $where = 'concat(displayPageSort,".",b.sno) <= '.($infoData['displayPageSort'].'.'.$sno).' AND b.sno != "'.$sno.'"';
            $order = 'concat(displayPageSort,".",b.sno) desc';

            $arrBind = [];
            $strSQL = 'SELECT b.* FROM es_bd_'.$bdId.' as b LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno WHERE '.implode(' AND ', $arrWhere).' AND '.$where.' ORDER BY '.$order.' LIMIT 1 ';
            $data = $this->db->query_fetch($strSQL, $arrBind, false);
            $data['image'] = '/data/board/'.$data['bdUploadPath'].$data['saveFileNm'];
            $getData['prevInfo'] = $data;


            // 다음(윗 게시글)
            $where = 'concat(displayPageSort,".",b.sno) > '.($infoData['displayPageSort'].'.'.$sno).' AND b.sno != "'.$sno.'"';
            $order = 'concat(displayPageSort,".",b.sno) asc';

            $arrBind = [];
            $strSQL = 'SELECT b.* FROM es_bd_'.$bdId.' as b LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno WHERE '.implode(' AND ', $arrWhere).' AND '.$where.' ORDER BY '.$order.' LIMIT 1 ';
            $data = $this->db->query_fetch($strSQL, $arrBind, false);

            $data['image'] = '/data/board/'.$data['bdUploadPath'].$data['saveFileNm'];
            $getData['nextInfo'] = $data;
        }

        return $getData;
    }

    // 데이터 설정(이미지)
    public function setDataInfo(&$data) {
        if ($data['uploadFileNm']) {
            $uploadFileNms = explode(STR_DIVISION, $data['uploadFileNm']);
            $imageFileNum = -1;
            for ($i = 0; $i < count($uploadFileNms); $i++) {
                if (FileUtils::isImageExtension($uploadFileNms[$i])) {
                    $imageFileNum = $i;
                    break;
                }
            }
            if ($imageFileNum > -1) {
                $saveFileNames = explode(STR_DIVISION, $data['saveFileNm']);
                if (gd_isset($data['bdUploadStorage'])) {
                    $storage = Storage::disk(Storage::PATH_CODE_BOARD, $data['bdUploadStorage']);
                    if (Request::isMobile()) {
                        $data['attachImageSrc'] = $storage->getHttpPath($data['bdUploadPath'] . $saveFileNames[$imageFileNum]);
                    } else {
                        try {
                            $existsThumPath = null;
                            if($data['bdUploadStorage'] == 'local') {
                                $existsThumPath = $storage->isFileExists($data['bdUploadThumbPath'] . $saveFileNames[$imageFileNum]);
                            }
                            if ($existsThumPath) {
                                if ($this->cfg['bdKind'] == Board::KIND_EVENT) {
                                    $data['attachImageSrc'] = $storage->getHttpPath($data['bdUploadPath'] . $saveFileNames[$imageFileNum]);
                                } else {
                                    $data['attachImageSrc'] = $storage->getHttpPath($data['bdUploadThumbPath'] . $saveFileNames[$imageFileNum]);
                                }
                            } else if ($data['bdUploadPath']) {
                                $data['attachImageSrc'] = $storage->getHttpPath($data['bdUploadPath'] . $saveFileNames[$imageFileNum]);
                            }
                        } catch(\Throwable $e){

                        }
                    }
                }
            }
        }

        $data['contents'] = strip_tags($data['contents']);
        $data['categoryNm'] = $data['category'] != '미설정' ? $data['category'] : '';
        $data['bottomLeftInfo'] = json_decode($data['bottomLeftInfo'], true);
        $data['bottomRightInfo'] = json_decode($data['bottomRightInfo'], true);
        $data['hashtag'] = str_replace(chr(13).chr(10), '<br>', $data['hashtag']);

        $data['copyText'] = str_replace(chr(10), '<br>', $data['copyText']);

        if(\Request::isMobile()) {
            $data['detailLink'] = $data['detailLinkMobile'];
            $data['bottomLeftInfo']['link'] = $data['bottomLeftInfo']['linkMobile'];
            $data['bottomRightInfo']['link'] = $data['bottomRightInfo']['linkMobile'];
        }
        else {
            $data['detailLink'] = $data['detailLinkPc'];
            $data['bottomLeftInfo']['link'] = $data['bottomLeftInfo']['linkPc'];
            $data['bottomRightInfo']['link'] = $data['bottomRightInfo']['linkPc'];
        }

        // 상담요청
        if($data['bottomLeftInfo']['type'] == 'c') {
            $data['bottomLeftInfo']['title'] = '상담요청';
            $data['bottomLeftInfo']['link'] = '/board/view.php?ctype='.$data['ctype'].'&bdId=contents&sno='.$data['sno'].'&layeropen=y';
        }
        // 견적문의
        else if($data['bottomLeftInfo']['type'] == 'e') {
            $data['bottomLeftInfo']['title'] = '견적문의';
            $data['bottomLeftInfo']['link'] = '/board/view.php?ctype='.$data['ctype'].'&bdId=contents&sno='.$data['sno'].'&layeropen=y';
        }

        if(!$data['bottomRightInfo']['link']) $data['bottomRightInfo']['link'] = '/board/view.php?ctype='.$data['ctype'].'&bdId=contents&sno='.$data['sno'];
        if(!$data['bottomRightInfo']['title']) $data['bottomRightInfo']['title'] = '포트폴리오 자세히보기';
        if(!$data['detailLink']) $data['detailLink'] = '/board/view.php?ctype='.$data['ctype'].'&bdId=contents&sno='.$data['sno'];

        $data['viewListImage'] = '/data/board/upload/contents/6e82a32200a25f2f';
    }

    // 메인 출력용(매거진)
    public function getMainMagazineList($ctype)
    {
        $arrField = [McBoardContents::BOARD_FIELDS];

        $arrWhere = [];
        $arrWhere[] = 'b.uploadFileNm != "" AND bi.displayFl="y" AND bi.ctype = "'.$ctype.'"';

        $arrBind = [];

        $strSQL = 'SELECT * FROM (
            (SELECT ' . implode(', ', $arrField) . ' FROM es_bd_contents as b LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno WHERE ' . implode(' AND ', $arrWhere) . ' AND bi.displayMainPos = "main1" ORDER BY RAND() LIMIT 1)
            UNION
            (SELECT ' . implode(', ', $arrField) . ' FROM es_bd_contents as b LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno WHERE ' . implode(' AND ', $arrWhere) . ' AND bi.displayMainPos = "main2" ORDER BY RAND() LIMIT 1)
            UNION
            (SELECT ' . implode(', ', $arrField) . ' FROM es_bd_contents as b LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno WHERE ' . implode(' AND ', $arrWhere) . ' AND bi.displayMainPos = "main3" ORDER BY RAND() LIMIT 1)
            UNION
            (SELECT ' . implode(', ', $arrField) . ' FROM es_bd_contents as b LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno WHERE ' . implode(' AND ', $arrWhere) . ' AND bi.displayMainPos = "n" ORDER BY RAND() LIMIT 4)
            ) as t1 ORDER BY displayMainPos';
        $getData = $this->db->query_fetch($strSQL, $arrBind);

        $list = [];
        foreach($getData as $data) {
            // 데이터 설정(이미지)
            $this->setDataInfo($data);

            $list[$data['displayMainPos']][] = $data;
        }

        if($list['n']) {
            shuffle($list['n']);
            if(!$list['main1']) $list['main1'][] = array_shift($list['n']);
            if(!$list['main2']) $list['main2'][] = array_shift($list['n']);
            if(!$list['main3']) $list['main3'][] = array_shift($list['n']);
        }
        
        if(\Request::isMobile()) {
            return [$list['main1'][0]];
        }
        else {
            return [$list['main1'][0], $list['main2'][0], $list['main3'][0]];
        }
    }


    // 메인 출력용(리뷰 위켄드), (기획 변경으로 인해 사용하지 않음)
    public function getMainReviewWeekendList($ctype)
    {
        $arrWhere = [];
        $arrWhere[] = 'b.uploadFileNm != "" AND bi.displayFl="y" AND bi.ctype = "'.$ctype.'"';
        $arrBind = [];
        $strSQL = 'SELECT ' . McBoardContents::BOARD_FIELDS . ' FROM es_bd_contents as b LEFT JOIN mc_boardContentsInfo as bi ON b.sno=bi.bdSno WHERE ' . implode(' AND ', $arrWhere) . ' ORDER BY b.regDt DESC LIMIT 25';
        $getData = $this->db->query_fetch($strSQL, $arrBind);

        $list = [];
        foreach($getData as &$data) {
            // 데이터 설정(이미지)
            $this->setDataInfo($data);
        }

        return $getData;
    }

    // 모아컴즈 : 20220701 : 메거진 댓글 조회
    public function selectMemoList($getValue = null, $offset = 0, $limit = null)
    {
        gd_isset($getValue['page'], 1);
        gd_isset($getValue['pageNum'], 3);

        $limit = $getValue['pageNum'];
        $offset = ($getValue['page'] - 1) * $limit;

        $this->arrWhere = [];
        $this->arrWhere[] = 'bdId = ? AND bdSno = ?';
        $this->db->bind_param_push($this->arrBind, 's', 'contents');
        $this->db->bind_param_push($this->arrBind, 's', $getValue['sno']);

        if($isShow) {
            $this->arrWhere[] = " isShow = '".$isShow."' ";
        }

        $page = \App::load('\\Component\\Page\\Page', $getValue['page']);
        $page->page['list'] = $getValue['pageNum'];

        $this->db->strField = "*";
        $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere));
        $this->db->strOrder = 'groupNo asc, groupThread';
        $this->db->strLimit = $page->recode['start'] . ',' . $getValue['pageNum'];

        if($limit) $this->db->strLimit = $offset.' , '.$limit;

        // 검색 카운트
        $strSQL = ' SELECT COUNT(*) AS cnt FROM ' . DB_BOARD_MEMO . ' WHERE ' . $this->db->strWhere;

        $res = $this->db->query_fetch($strSQL, $this->arrBind, false);
        $page->recode['total'] = $res['cnt']; // 검색 레코드 수
        $page->setPage();

        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . DB_BOARD_MEMO . implode(' ', $query);
        $resMemo = $this->db->query_fetch($strSQL, $this->arrBind);

        $search = ['<', '>'];
        $replace = ['&lt;', '&gt;'];

        $boardView = new BoardView($getValue);

        foreach ($resMemo as $memoData) {
            if ($memoData['groupThread'] != '') {
                $memoData['gapReply'] = '<span style="margin-left:' . (((strlen($memoData['groupThread']) / 2) - 1) * 15) . 'px"></span>';
            }
            $memoData['auth'] = $boardView->canModify($memoData);
            $memoData['isAdmin'] = 'n';
            $memoData['memo'] = str_replace($search, $replace, $memoData['memo']); //댓글 태그 실행불가 & 출력가능
            $memoData['workedMemo'] = $boardView->setContents($memoData['memo'], $memoData, true);
            $memoData['writer'] = $boardView->getWriterInfo($memoData);
            $returnArr[] = $memoData;
        }

        return $returnArr;
    }

    // 각 타입별 좋아요 개수 조회
    public function getLikeCount()
    {
        $arrBind = [];
        $strSQL = 'SELECT b.ctype, count(*) as cnt FROM es_boardRecommend as br LEFT JOIN mc_boardContentsInfo as b ON br.bdSno=b.bdSno WHERE br.bdId="contents" AND br.memNo=? GROUP BY b.ctype';
        $this->db->bind_param_push($arrBind, 'i', Session::get('member.memNo'));
        $getData = $this->db->query_fetch($strSQL, $arrBind);

        $data = ['magazine'=>0, 'selecterior'=>0, 'reviewWeekend'=>0];
        foreach($getData as $val) {
            $data[$val['ctype']] = $val['cnt'];
        }

        $data['magazine'] += $data['reviewWeekend'];

        return $data;
    }

    // 추천하기
    public function recommend($req)
    {
        $sno = $req['sno'];

        if(!$sno)
            throw new \Exception(__('게시물 번호를 다시 확인해주세요.'));

        if (!Session::get('member.memNo')) {
            throw new Exception(__('로그인 후 이용 가능 합니다.'));
        }

        $arrBind = [];
        $query = "SELECT COUNT(*) AS cnt FROM es_boardRecommend WHERE bdId='contents' and bdSno=? and memNo=? ";
        $this->db->bind_param_push($arrBind, 'i', $sno);
        $this->db->bind_param_push($arrBind, 'i', Session::get('member.memNo'));
        $dataRecommend = $this->db->query_fetch($query, $arrBind, false);
        unset($arrBind);

        if ($dataRecommend['cnt'] > 0) {
            $arrBind = [];
            $this->db->bind_param_push($arrBind, 'i', \Session::get('member.memNo'));
            $this->db->bind_param_push($arrBind, 'i', $sno);
            $this->db->set_delete_db('es_boardRecommend', 'memNo = ? AND bdSno = ?', $arrBind);
            unset($arrBind);

            $arrBind = null;
            $this->db->bind_param_push($arrBind, 'i', $sno);
            $this->db->set_update_db('es_bd_contents', 'recommend=recommend-1' , 'sno = ? AND recommend > 0' , $arrBind);
            $res = $this->db->affected_rows();
        }
        else {
            $arrData = [
                'bdId'=>'contents',
                'bdSno'=>$sno,
                'memNo'=>Session::get('member.memNo'),
                'writerIp'=>Request::getRemoteAddress()
            ];

            $arrBind = $this->db->get_binding(DBTableField::tableBoardRecommend(), $arrData, 'insert', array_keys($arrData));
            $this->db->set_insert_db('es_boardRecommend', $arrBind['param'], $arrBind['bind'], 'y');
            unset($arrBind);

            $arrBind = null;
            $this->db->bind_param_push($arrBind, 'i', $sno);
            $this->db->set_update_db('es_bd_contents', 'recommend=recommend+1' , 'sno = ?' , $arrBind);
            $res = $this->db->affected_rows();
        }

        $arrBind = [];
        $strSQL = 'SELECT recommend FROM es_bd_contents WHERE sno = ? ';
        $this->db->bind_param_push($arrBind, 'i', $sno);
        $data = $this->db->query_fetch($strSQL, $arrBind, false);
        unset($arrBind);

        return ['sno'=>$sno, 'recommendCount'=>$data['recommend'], 'action'=>($dataRecommend['cnt'] > 0 ? 'remove' : 'add'), 'likeCount'=>$this->getLikeCount()];
    }
}