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
namespace Controller\Front\Moacoms;

use Component\Moacoms\McYesLike;
use Session;
use Request;

class YesLikeController extends \Bundle\Controller\Front\Controller
{
    /**
     * {@inheritDoc}
     */
    public function index()
    {
        try {
            $yeslike = new McYesLike();

            switch (Request::post()->get('mode')) {
                case 'view':
                    $goodsNo = Request::post()->get('goodsNo');
                    $result['like_yes'] = $yeslike->setYes($goodsNo);
                    $result['code'] = 1;
                    $result['msg'] = __('좋아요 완료 하였습니다.');
                    echo json_encode($result);

                    break;
            }
        } catch (\Exception $e) {
            $result['code'] = 9;
            $result['msg'] = $e->getMessage();
            echo json_encode($result);
        }
        exit;
    }
}
