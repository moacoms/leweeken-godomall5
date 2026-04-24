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
namespace Controller\Mobile\Mypage;

use Component\Cart\Cart;
use Component\Member\Member;
use Component\Naver\NaverCheckout;
use Framework\Debug\Exception\AlertBackException;
use Component\Mall\Mall;
use Session;
use Response;
use Request;
use App;
use Component\Board\Board;
use Component\Board\BoardList;

/**
 * 관련상품
 *
 * @author Ahn Jong-tae <qnibus@godo.co.kr>
 * @author Shin Donggyu <artherot@godo.co.kr>
 */
class WishListController extends \Bundle\Controller\Mobile\Mypage\WishListController
{
    /**
     * @inheritdoc
     */
    public function index()
    {
        parent::index();

        // 모아컴즈 : 20220707 : 매거진, 셀렉테리어 좋아요 개수 조회
        $mcBoard = App::load('\\Component\\Moacoms\\McBoardContents');
        $this->setData('contentsLikeCount', $mcBoard->getLikeCount());
        
        // 모아컴즈 : 20220707 : 매거진, 셀렉테리어 좋아요 목록
        {
            $req = \Request::get()->toArray();
            gd_isset($req['bdId'], 'contents');
            gd_isset($req['page'], 1);
            gd_isset($req['ctype'], 'goods');
            gd_isset($req['wishFl'], 'y');
            $this->setData('ctype', $req['ctype']);
            $this->setData('req', $req);

            if(in_array($req['ctype'], ['magazine', 'selecterior'])) {
                try {
                    $boardList = new BoardList($req);
                    $getData = $boardList->getList();
                    $bdList['cfg'] = $boardList->cfg;
                    $bdList['cnt'] = $getData['cnt'];
                    $bdList['list'] = $getData['data'];
                    $bdList['pagination'] = $getData['pagination']->getPage();

                    $this->setData('bdList', $bdList);

                    $this->getView()->setPageName('mypage/wish_contents_list.php');
                } catch (\Exception $e) {
                    throw $e;
                }
            }
        }
    }
}