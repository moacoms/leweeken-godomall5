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

use Bundle\Component\Admin\AdminMenu;
use Component\Member\Util\MemberUtil;
use Component\Goods\AddGoodsAdmin;
use Component\Goods\Goods;
use Component\Mail\MailAuto;
use Component\Moacoms\McBoardContents;
use Component\Order\Order;
use Component\Page\Page;
use Component\Storage\Storage;
use Component\Validator\Validator;
use Component\Database\DBTableField;
use Framework\Debug\Exception\RequiredLoginException;
use Framework\Utility\ArrayUtils;
use Framework\Utility\ImageUtils;
use Framework\Utility\SkinUtils;
use Framework\Utility\StringUtils;
use Request;
use App;
use Session;
use Respect\Validation\Rules\MyValidator;


abstract class Board extends \Bundle\Component\Board\Board
{
    const BOARD_CONTENTS = 'contents';

    public function saveData()
    {
        $msgs = parent::saveData();

        // 모아컴즈 : 20220613 : 컨텐츠 게시판 정보 저장
        if(in_array($this->cfg['bdId'], [Board::BOARD_CONTENTS])) {
            $mcBoard = App::load('\\Component\\Moacoms\\McBoardContents');
            $mcBoard->saveBoardInfo($this->cfg, $this->req);
        }

        return $msgs;
    }

    public function getView()
    {
        $getData = parent::getView();

        // 모아컴즈 : 20220613 : 컨텐츠 게시판 정보 조회
        if(in_array($this->req['bdId'], [Board::BOARD_CONTENTS]) && $this->req['sno']) {
            $mcBoard = App::load('\\Component\\Moacoms\\McBoardContents');
            $getData = $mcBoard->getBoardAddInfo($this->cfg['bdId'], $this->req['sno'], $getData);

            if(!$this->isAdmin() && $getData['displayFl'] != 'y')
                throw new \Exception(__('조회할 수 없는 게시글입니다.'), Board::EXCEPTION_CODE_AUTH);
        }
        
        return $getData;
    }

    protected function getList($isPaging = true, $listCount = 10, $subjectCut = 0, $arrWhere = [], $arrInclude = null, $displayNotice)
    {
        //리스트 권한체크
        if ($this->canList() == 'n') {
            if (MemberUtil::isLogin() === false) {
                throw new RequiredLoginException();
            }
            throw new \Exception(__('접근 권한이 없습니다.'), Board::EXCEPTION_CODE_AUTH);
        }
        if ($this->isAdmin() === false) {
            $arrWhere[] = " isDelete = 'n'";

            // 마이페이지에서는 신고된 게시글 노출되어야함
            if (!preg_match('/\/mypage\//', Request::server()->get('HTTP_REFERER')) && $this->req['mypageFl'] != 'y') {
                $arrWhere[] = " isShow = 'y'";
            }
            if($this->cfg['bdAnswerStatusFl'] == 'y'){
                $arrWhere[] = "(( memNo < 0 AND replyStatus = '3' ) OR ( memNo >= 0 ))";
            }
        }

        // 모아컴즈 : 20220615 : 컨텐츠 게시글 조건 추가
        if(in_array($this->req['bdId'], [BOARD::BOARD_CONTENTS])) {
            if ($this->req['ctype']) $arrWhere[] = ' bi.ctype ="' . $this->req['ctype'] . '" ';
            if(!$this->isAdmin()) $arrWhere[] = ' bi.displayFl = "y" ';
        }

        $this->cfg['bdSubjectLength'] = $subjectCut ? $subjectCut : $this->cfg['bdSubjectLength'];
        $offset = ($this->req['page'] - 1) * $listCount;

        if ($displayNotice === true) {
            if ($this->cfg['bdOnlyMainNotice'] == 'n' || ($this->cfg['bdOnlyMainNotice'] == 'y' && $this->req['page'] == 1)) {
                $noticeArticleData = $this->getNoticeList($this->cfg['bdNoticeCount'], $arrInclude);
            }

            $getData['noticeData'] = gd_htmlspecialchars_stripslashes($noticeArticleData);
            $this->applyConfigList($getData['noticeData']);
        }
        $bdIncludeReplayInSearchTypeKey = $this->isAdmin() ? 'admin' : 'front';
        $checkBdIncludeReplayInSearchTypeKey = $this->cfg['bdIncludeReplayInSearchType'][$bdIncludeReplayInSearchTypeKey] == 'y' && $this->req['searchWord'];

        //CRM 고객관리 게시판 탭 의 경우 조건 실행
        if($this->req['navTabs'] == 'board' && $this->req['memNo']) {
            if($this->cfg['bdIncludeReplayInSearchType'][$bdIncludeReplayInSearchTypeKey] == 'y') {
                $checkBdIncludeReplayInSearchTypeKey = true;
            }
        }

        // 모아컴즈 : 20220831 : 지정된 페이지가 우선 노출 되도록
        if(in_array($this->cfg['bdId'], [Board::BOARD_CONTENTS])) {
            if (!$this->isAdmin()) {
                $orderByField = 'displayPageSort asc, regDt desc';
            }
        }

        $articleData = $this->buildQuery->selectList($this->req, $arrWhere, $offset, $listCount, $arrInclude, $orderByField);

        $getData['data'] = gd_htmlspecialchars_stripslashes($articleData);
        if ($checkBdIncludeReplayInSearchTypeKey) {
            foreach ($articleData as $val) {
                if ($val['parentSno'] == 0) {
                    $parentSno[] = $val['sno'];
                }
            }
            foreach ($getData['data'] as $val) {
                $migrationArticleData[$val['sno']] = $val;
                if ((in_array($val['sno'], $parentSno))) {
                    $childData = $this->getChildListByGroupNo($val['groupNo']);
                    foreach ($childData as $_val) {
                        $_val['noCount'] = 'y';
                        if ($val['goodsNo'] == $_val['goodsNo']) {
                            $_val['imageName'] = $val['imageName'];
                            $_val['imagePath'] = $val['imagePath'];
                            $_val['imageStorage'] = $val['imageStorage'];
                        }

                        $migrationArticleData[$_val['sno']] = $_val;
                    }
                }
            }
            $migrationArticleData = array_values($migrationArticleData);
            $getData['data'] = $migrationArticleData;
        }
        
        //웹서비스형태로 데이터 가공
        $this->applyConfigList($getData['data']);
        if (gd_array_empty($getData['data']) === true) return $getData;

        //페이징에 필요한 데이터 가공
        if ($isPaging) {
            $searchCnt = $totalCnt = $this->buildQuery->selectCount($this->req,$arrWhere);  //front
            $listNo = $searchCnt - $offset;
            if ($getData['data']) {
                foreach ($getData['data'] as &$articleData) {
                    switch ($this->cfg['bdListImageTarget']) {
                        case 'upload':
                            $articleData['imageTitle'] = $articleData['uploadFileNm'];
                            break;
                        case 'editor':
                            $fileSplit = explode(DIRECTORY_SEPARATOR, $articleData['editorImageSrc']);
                            $editorImageSrc = array_splice($fileSplit, -1, 1, DIRECTORY_SEPARATOR);
                            $articleData['imageTitle'] = $editorImageSrc[0];
                            break;
                        case 'goods':
                            $articleData['imageTitle'] = $articleData['goodsNm'];
                            break;
                    }
                    if (!$articleData['noCount']) {
                        $articleData['listNo'] = $listNo;
                        $articleData['articleListNo'] = $listNo + $this->cfg['bdStartNum'] - 1;
                        $listNo--;
                    } else {
                        $articleData['listNo'] = $listNo + $this->cfg['bdStartNum'];
                        $articleData['articleListNo'] = '-';
                    }
                }
            }

            if ($this->isAdmin()) {
                // SCM 게시판의 경우 회원번호기준으로 조건 추가
                $thisCallController = \App::getInstance('ControllerNameResolver')->getControllerName();
                if($thisCallController == 'Controller\Admin\Share\MemberCrmBoardController' && ($this->req['memNo'] && $this->req['navTabs'] == 'board')) {
                    $totalCnt = $this->buildQuery->selectCount(['bdId' => $this->req['bdId'], 'memNo' =>$this->req['memNo'], 'navTabs' =>$this->req['navTabs'], 'managerNo' =>$this->req['managerNo']], $arrWhere);
                } else {
                    $totalCnt = $this->buildQuery->selectCount(['bdId' => $this->req['bdId']], $arrWhere);
                }
            }

            $this->pagination = new Page($this->req['page'], $searchCnt, $totalCnt, $listCount, self::PAGINATION_BLOCK_COUNT);
            $this->pagination->setUrl(Request::getQueryString());
            $getData['pagination'] = $this->pagination;
            $getData['cnt']['search'] = $searchCnt;
            $getData['cnt']['total'] = $totalCnt;
            $getData['cnt']['totalPage'] = $this->pagination->page['total'];

            $getData['sort'] = [
                'b.groupNo asc' => __('번호↓'),
                'b.groupNo desc' => __('번호↑'),
                'b.regDt desc' => __('등록일↓'),
                'b.regDt asc' => __('등록일↑'),
            ];
        }

        return $getData;
    }

}