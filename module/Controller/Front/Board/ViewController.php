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

use Bundle\Component\Board\BoardBuildQuery;
use Component\Board\Board;
use Component\Goods\GoodsCate;
use Component\Page\Page;
use Framework\Debug\Exception\AlertBackException;
use Framework\Debug\Exception\AlertRedirectException;
use Framework\Debug\Exception\RedirectLoginException;
use Framework\Debug\Exception\RequiredLoginException;
use Request;
use View\Template;
use Component\Validator\Validator;
use Globals;
use Component\Board\BoardView;
use Component\Board\BoardList;
use Component\Moacoms\McBoardContents;

class ViewController extends \Bundle\Controller\Front\Board\ViewController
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
                    $path = 'board/skin/magazine/view.html';
                else
                    $path = 'board/skin/' . $req['ctype'] . '/view.html';
                $this->getView()->setDefine('view', $path);

                // 모바일 상단 타이틀
                $this->setData('gPageName', McBoardContents::CTYPE[$req['ctype']]);

//                $mcBoard = new McBoardContents();
//                $resMemo = $mcBoard->selectMemoList($req);
//                $page = \App::load('\\Component\\Page\\Page');
//                $this->setData('page', gd_isset($page));
//                $this->setData('memoList', $resMemo);
            }
        } catch (RequiredLoginException $e) {
            throw new RedirectLoginException($e->getMessage());
        } catch (\Exception $e) {
            throw new AlertRedirectException($e->getMessage(), null, null, '../board/list.php?' . Request::getQueryString());
        }
    }
}