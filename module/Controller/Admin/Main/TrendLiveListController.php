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

// 모아컴즈 : 20220615 : 트랜드 라이브 관리
class TrendLiveListController extends \Controller\Admin\Controller
{
    public function index()
    {
        // --- 메뉴 설정
        $this->callMenu('main', 'mainAdmin', 'mainTrendLive');

        // 모듈호출
        $trendLive = \App::load('\\Component\\Moacoms\\McMainTrendLive');
        $cate = \App::load('\\Component\\Category\\CategoryAdmin');
        try {
            $getData = $trendLive->getTrendLiveListAdmin();
            $this->setData('data', $getData);
            $this->setData('cate', $cate);
        } catch (Exception $e) {
            throw $e;
        }
    }
}