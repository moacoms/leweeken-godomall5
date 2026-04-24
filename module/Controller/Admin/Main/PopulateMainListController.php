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

// 모아컴즈 : 20220615 : 인기 상품 리스트
class PopulateMainListController extends \Controller\Admin\Controller
{
    public function index()
    {
        // --- 메뉴 설정
        $this->callMenu('main', 'mainAdmin', 'populateMainList');

        // 모듈호출
        $populate = \App::load('\\Component\\Moacoms\\McMainPopulate');

        try {
            $getData = $populate->getPopulateListAdmin();
            $this->setData('data', $getData);
        } catch (Exception $e) {
            throw $e;
        }
    }
}