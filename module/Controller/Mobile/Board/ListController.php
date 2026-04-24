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
namespace Controller\Mobile\Board;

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
use Framework\Utility\DateTimeUtils;

class ListController extends \Bundle\Controller\Mobile\Board\ListController
{
    public function index()
    {
        parent::index();

        $this->addScript([
            'gd_board_common.js?tm='.date('YmdHis'),
        ]);

        try {
            $req = Request::get()->toArray();

            // 모아컴즈 : 20220525 : 리뷰(작성 가능한 리뷰 목록 조회)
            if($req['bdId'] == 'goodsreview') {
                $mcBoard = \App::load('\\Component\\Moacoms\\McBoard');
                $orderData = $mcBoard->getWritableList($req);

                $ordersByRegisterDay = [];
                foreach ($orderData as $index => $item) {
                    if (empty($item['regDt']) === false) {
                        $ordersByRegisterDay[DateTimeUtils::dateFormat('Y-m-d', $item['regDt'])][] = $item;
                        $ordersByRegisterDay[DateTimeUtils::dateFormat('Y-m-d', $item['regDt'])][$index]['orderGoodsCnt'] = count($item['goods']);
                    }
                }

                $this->setData('ordersByRegisterDay', gd_isset($ordersByRegisterDay));

                // 페이지 재설정
                $page = \App::load('\\Component\\Page\\Page');
                $writable = [
                    'total'=>$page->recode['total'],
                    'totalPage'=>$page->page['total']
                ];
                $this->setData('writable', gd_isset($writable));
                $this->setData('goodsReviewId', $req['bdId']);
            }
            // 모아컴즈 : 20220525 : 매거진, 셀렉테리어
            else if($req['bdId'] == BOARD::BOARD_CONTENTS) {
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
                $this->setData('category', McBoardContents::CATEGORY[$req['ctype']]);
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