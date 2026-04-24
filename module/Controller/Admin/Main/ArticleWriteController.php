<?php


namespace Controller\Admin\Main;

// 모아컴즈 : 20220524 : 컨텐츠 작성
use Component\Board\Board;
use Component\Moacoms\McBoardContents;
use Request;
use Session;

class ArticleWriteController extends \Controller\Admin\Board\ArticleWriteController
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