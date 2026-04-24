<?php
namespace Controller\Admin\Main;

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

// 모아컴즈 : 20220524 : 매거진 목록
class ArticleListController extends \Controller\Admin\Board\ArticleListController
{
    public function index()
    {
        $getValue = \Request::get()->toArray();
        // 모아컴즈 : 20220611 : 컨텐츠 기본값 설정
        gd_isset($getValue['bdId'], BOARD::BOARD_CONTENTS);
        Request::get()->set('bdId', $getValue['bdId']);

        parent::index();
    }
}