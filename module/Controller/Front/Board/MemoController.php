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

// 모아컴즈 : 20220701 : 게시글 댓글 조회
class MemoController extends \Bundle\Controller\Front\Board\ListController
{
    public function index()
    {
        try {
            $req = Request::get()->toArray();

            $mcBoard = new McBoardContents();
            $resMemo = $mcBoard->selectMemoList($req);
            $page = \App::load('\\Component\\Page\\Page');
            $this->setData('page', gd_isset($page));
            $this->setData('memoList', $resMemo);
            $this->setData('req', $req);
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