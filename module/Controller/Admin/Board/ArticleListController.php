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
namespace Controller\Admin\Board;

use Component\Board\BoardUtil;
use Component\Board\Board;
use Component\Board\ArticleListAdmin;
use Component\Board\BoardAdmin;
use Component\Goods\GoodsCate;
use Component\Page\Page;
use Framework\Debug\Exception\AlertBackException;
use Framework\Debug\Exception\AlertOnlyException;
use Request;
use Session;

class ArticleListController extends \Bundle\Controller\Admin\Board\ArticleListController
{
    /**
     * Description
     */
    public function index()
    {
        // 모아컴즈 : 20220602 : 상품 선택시 검색 범위 설정(상품리뷰, 상품QA 검색용)
        $req = Request::get()->toArray();
        if($req['goodsNo'] && !$req['rangDate']) {
            $req['rangDate'] = [date('2000-01-01'), date('Y-m-d')];
            Request::get()->set('rangDate',  $req['rangDate']);
        }

        // 모아컴즈 : 20220821 : 기본 날짜/조회개수 초기화
        if ($req['searchPeriod'] != -1 && (!$req['rangDate'][0] && !$req['rangDate'][1])) {
            $req['rangDate'][0] = date('Y-m-d', strtotime('-364 day'));
            $req['rangDate'][1] = date('Y-m-d');
            Request::get()->set('rangDate', $req['rangDate']);

        }
        if(!$req['pageNum']) Request::get()->set('pageNum', 100);

        parent::index();

        // 모아컴즈 : 20220602 : 상품 선택(상품리뷰, 상품QA 검색용)
        $req = $this->getData('req');

        if($req['goodsNo']) {
            $goods = \App::load('\\Component\\Goods\\Goods');
            $req['goodsData'] = $goods->getGoodsView($req['goodsNo']);
            $this->setData('req', $req);
        }

        // 모아컴즈 : 20220611 : 컨텐츠 목록(매거진, 셀렉테리어, 리뷰위켄드)
        if(in_array($req['bdId'], [BOARD::BOARD_CONTENTS])) {
            gd_isset($req['ctype'], 'magazine');
            $this->setData('req', $req);
            $this->callMenu('main', $req['ctype'].'Admin', $req['ctype'].'List');
            $this->getView()->setPageName('board/article_contents_list.php');
        }
    }
}