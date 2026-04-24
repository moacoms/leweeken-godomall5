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

use App;
use Component\Board\BoardTemplate;
use Component\Board\ArticleViewAdmin;
use Component\Board\BoardUtil;
use Component\Board\Board;
use Component\Board\ArticleWriteAdmin;
use Component\Board\BoardAdmin;
use Framework\Debug\Exception\AlertBackException;
use Framework\Utility\UrlUtils;
use Request;
use Globals;

class ArticleWriteController extends \Bundle\Controller\Admin\Board\ArticleWriteController
{
    public function index()
    {
        $getValue = \Request::get()->toArray();

        parent::index();

        // 모아컴즈 : 20220611 : 컨텐츠 데이터 초기화
        if(in_array($getValue['bdId'], [BOARD::BOARD_CONTENTS])) {
            $bdWrite = $this->getData('bdWrite');
            gd_isset($bdWrite['data']['ctype'], $getValue['ctype']);
            gd_isset($bdWrite['data']['category'], '미설정');
            gd_isset($bdWrite['data']['displayFl'], 'n');
            gd_isset($bdWrite['data']['displayMainPos'], 'n');
            gd_isset($bdWrite['data']['displayPagePos'], 'n');
            gd_isset($bdWrite['data']['displayRecommendFl'], 'y');
            gd_isset($bdWrite['data']['displayMemoFl'], 'y');
            gd_isset($bdWrite['data']['displayShareFl'], 'y');
            gd_isset($bdWrite['data']['bottomLeftInfo']['type'], 'c');
            gd_isset($bdWrite['data']['displayDetailTitleFl'], 'n');

            if($getValue['ctype'] == 'selecterior') {
                gd_isset($bdWrite['data']['subSubjectGroupFl'], 'y');
                gd_isset($bdWrite['data']['displayBottomFl'], 'y');
            }
            else {
                gd_isset($bdWrite['data']['subSubjectGroupFl'], 'n');
                gd_isset($bdWrite['data']['displayBottomFl'], 'n');
            }

            $bdWrite['data']['checked']['displayDetailTitleFl'][$bdWrite['data']['displayDetailTitleFl']] =
            $bdWrite['data']['checked']['bottomLeftInfo[type]'][$bdWrite['data']['bottomLeftInfo']['type']] =
            $bdWrite['data']['checked']['subSubjectGroupFl'][$bdWrite['data']['subSubjectGroupFl']] =
            $bdWrite['data']['checked']['ctype'][$bdWrite['data']['ctype']] =
            $bdWrite['data']['checked']['category'][$bdWrite['data']['category']] =
            $bdWrite['data']['checked']['displayFl'][$bdWrite['data']['displayFl']] =
            $bdWrite['data']['checked']['displayMainPos'][$bdWrite['data']['displayMainPos']] =
            $bdWrite['data']['checked']['displayPagePos'][$bdWrite['data']['displayPagePos']] =
            $bdWrite['data']['checked']['displayRecommendFl'][$bdWrite['data']['displayRecommendFl']] =
            $bdWrite['data']['checked']['displayMemoFl'][$bdWrite['data']['displayMemoFl']] =
            $bdWrite['data']['checked']['displayShareFl'][$bdWrite['data']['displayShareFl']] =
            $bdWrite['data']['checked']['displayBottomFl'][$bdWrite['data']['displayBottomFl']] = 'checked="checked"';

            $this->setData('bdWrite', $bdWrite);

            // 모아컴즈 : 20220611 : 매거진 메뉴 선택
            gd_isset($getValue['ctype'], 'magazine');
            $this->callMenu('main', $getValue['ctype'].'Admin', $getValue['ctype'].'Write');
        }
    }
}