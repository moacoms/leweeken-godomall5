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
namespace Controller\Admin\Goods;

use Globals;

/**
 * 메인 페이지 상품 진열
 * @author Young Eun Jung <atomyang@godo.co.kr>
 */
class DisplayMainRegisterController extends \Bundle\Controller\Admin\Goods\DisplayMainRegisterController
{

    /**
     * index
     *
     * @throws \Exception
     */
    public function index()
    {
        parent::index();

        // 모아컴즈 : 20220615 : 메뉴 선택을 "메인"쪽으로 이동하기 위한 조치
        $this->getView()->setPageName('goods/display_main_register.php');
        // --- 메뉴 설정
        $this->callMenu('main', 'mainAdmin', 'mainList');
    }
}