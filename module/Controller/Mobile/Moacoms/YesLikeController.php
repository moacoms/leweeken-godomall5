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
namespace Controller\Mobile\Moacoms;

use Component\Moacoms\McYesLike;
use Session;
use Request;
use Component\Member\Manager;

/**
 * Class CouponLinkDownController
 * 모아컴즈 HD : 20220526 : 상품 좋아요 클릭
 */
class YesLikeController extends \Bundle\Controller\Mobile\Controller
{
    /**
     * {@inheritDoc}
     */
    public function index()
    {
        try {
            $yeslike = new McYesLike();
            $wish = \App::Load(\Component\Wish\Wish::class);

            switch (Request::post()->get('mode')) {
                case 'view':
                    //$goodsNo = Request::post()->get('goodsNo');
                    $postValue = Request::request()->toArray();
                    $manager = Session::get(Manager::SESSION_MANAGER_LOGIN)['sno'];
                    $result['manager'] = $manager;
                    $wish->saveInfoWish($postValue);
                    $result['wishCnt'] = $yeslike->setYes($postValue);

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
