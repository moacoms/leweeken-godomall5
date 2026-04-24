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

use Component\Storage\Storage;
use Framework\Debug\Exception\LayerException;
use Framework\Debug\Exception\LayerNotReloadException;
use Exception;
use Message;
use Request;
use Session;

class GoodsPsController extends \Bundle\Controller\Admin\Goods\GoodsPsController
{
    public function post()
    {

        // --- 각 배열을 trim 처리
        $postValue = Request::post()->toArray();

        // --- 상품 class
        $goods = \App::load('\\Component\\Goods\\GoodsAdmin');

        try {

            switch ($postValue['mode']) {
                // 빠른 가격 수정
                case 'batch_addlong':

                    $applyFl = $goods->setBatchAddlong($postValue);

                    if ($applyFl == 'a') {
                        $this->layer(__("승인을 요청하였습니다."));
                    } else {
                        $this->layer(__('추가 정보 변경이 완료 되었습니다.'));
                    }
                    break;
                case 'batch_duty':
                    $applyFl = $goods->setBatchDuty($postValue);

                    if ($applyFl == 'a') {
                        $this->layer(__("승인을 요청하였습니다."));
                    } else {
                        $this->layer(__('관부가세 정보 변경이 완료 되었습니다.'));
                    }
                    break;
                case 'batch_b2b':
                    $applyFl = $goods->setBatchB2b($postValue);

                    if ($applyFl == 'a') {
                        $this->layer(__("승인을 요청하였습니다."));
                    } else {
                        $this->layer(__('B2B 정보 변경이 완료 되었습니다.'));
                    }
                    break;
            }
        } catch (Exception $e) {
            throw new LayerNotReloadException($e->getMessage());
        }
    }
}
