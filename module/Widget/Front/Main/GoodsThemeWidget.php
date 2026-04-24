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
namespace Widget\Front\Main;

use Request;
use Framework\Utility\ArrayUtils;
use UserFilePath;

// 모아컴즈 : 20220622 : 메인 RANK20 카테고리 목록 위젯
class GoodsThemeWidget extends \Widget\Front\Widget
{
    public function index()
    {
        switch($this->getData('theme')) {
            case 'populate' :
                // 모듈호출
                $populate = \App::load('\\Component\\Moacoms\\McMainPopulate');

                try {
                    // 상품 클릭수 순위
                    $getData = $populate->getPopulateList();
                    $this->setData('data', $getData);
                } catch (Exception $e) {
                    throw $e;
                }
                break;
            case 'trendLive' :
                $trendLive = \App::load('\\Component\\Moacoms\\McMainTrendLive');

                try {
                    $getData = $trendLive->getTrendLiveList();
                    $this->setData('data', $getData);
                } catch (Exception $e) {
                    throw $e;
                }
                break;
        }

        $this->getView()->setPageName('main/_goods_theme');
    }
}