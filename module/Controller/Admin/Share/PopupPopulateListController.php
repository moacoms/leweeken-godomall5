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

namespace Controller\Admin\Share;

use Exception;
use Globals;
use Request;

class PopupPopulateListController extends \Controller\Admin\Controller
{
    public function index()
    {
        //--- 관리자 디자인 템플릿
        $this->getView()->setDefine('layout', 'layout_blank.php');
        $req = Request::get()->toArray();

        // 모듈호출
        $populate = \App::load('\\Component\\Goods\\Populate');

        try {
            $getData = $populate->getPopulateList();
            $page = \App::load('\\Component\\Page\\Page'); // 페이지 재설정

            $this->setData('req', $req);
            $this->setData('data', $getData['listData']);
            $this->setData('search', $getData['listSearch']);
            $this->setData('selected', $getData['listSelected']);
            $this->setData('page', $page);
            $this->setData('totalCnt', $populate->getTotalPopulateThemeCnt());

            $this->getView()->setPageName('share/popup_populate_list.php');
        } catch (Exception $e) {
            throw $e;
        }

    }
}