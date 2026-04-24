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
namespace Controller\Front\Board;

use Component\Board\Board;
use Component\Board\BoardList;
use Component\Goods\GoodsCate;
use Component\Moacoms\McBoardContents;
use Component\Page\Page;
use Framework\Debug\Exception\AlertBackException;
use Framework\Debug\Exception\RedirectLoginException;
use Framework\Debug\Exception\RequiredLoginException;
use Request;
use View\Template;
use Framework\Utility\Strings;
use Session;

class ListController extends \Bundle\Controller\Front\Board\ListController
{
    public function index()
    {
        parent::index();

        $this->addScript([
            'gd_board_common.js?tm='.date('YmdHis'),
        ]);
        
        try {
            $req = Request::get()->toArray();
            
            // 모아컴즈 : 20220525 : 매거진, 셀렉테리어
            if($req['bdId'] == BOARD::BOARD_CONTENTS) {
                if(!McBoardContents::CTYPE[$req['ctype']]) $req['ctype'] = 'magazine';

                // 해당 카테고리에 맞도록 스킨 출력
                if(in_array($req['ctype'], ['magazine', 'reviewWeekend']))
                    $path = 'board/skin/magazine/list.html';
                else
                    $path = 'board/skin/' . $req['ctype'] . '/list.html';

                $this->getView()->setDefine('list', $path);

                // 모바일 상단 타이틀
                $this->setData('gPageName', McBoardContents::CTYPE[$req['ctype']]);

                // 카테고리별 서브카테고리 목록
                $category = [];
                foreach(McBoardContents::CATEGORY[$req['ctype']] as $val) {
                    if($val == '미설정') continue;
                    $category[$val] = $val;
                }
                $this->setData('category', $category);
                $this->setData('req', $req);
            }
        } catch (RequiredLoginException $e) {
            if ($req['noheader'] == 'y') {
                throw new AlertBackException($e->getMessage());
            }
            throw new RedirectLoginException();
        } catch (\Exception $e) {
            throw new AlertBackException($e->getMessage());
        }
    }
}