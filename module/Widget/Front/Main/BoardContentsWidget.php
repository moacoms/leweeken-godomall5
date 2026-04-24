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

// 모아컴즈 : 20220622 : 게시글(bdId, contents의 위젯)
class BoardContentsWidget extends \Widget\Front\Widget
{
    public function index()
    {
        // 모듈호출
        $mcBoard = \App::load('\\Component\\Moacoms\\McBoardContents');

        try {
            switch($this->getData('ctype')) {
                case 'magazine' :
                case 'reviewWeekend' :
                case 'selecterior' :
                    $getData = $mcBoard->getMainMagazineList($this->getData('ctype'));
                    break;
//                case 'reviewWeekend' :
//                    $getData = $mcBoard->getMainReviewWeekendList($this->getData('ctype'));
//                    break;
            }

            $this->setData('data', $getData);
        } catch (Exception $e) {
            throw $e;
        }

        $this->getView()->setPageName('main/_board_contents');
    }
}