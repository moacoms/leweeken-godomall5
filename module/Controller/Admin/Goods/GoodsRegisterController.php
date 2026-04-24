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
 * @link      http://www.godo.co.kr
 */
namespace Controller\Admin\Goods;

use App;
use Request;

/**
 * 상품 등록 / 수정 페이지
 */
class GoodsRegisterController extends \Bundle\Controller\Admin\Goods\GoodsRegisterController
{
    /**
     * index
     *
     * @throws Except
     */
    public function post()
    {
        // --- 모듈 호출
        $duty = \App::load('\\Component\\Moacoms\\McDuty');

        // --- 코드 정보
        try {
            $getData = $duty->getDutyList();
        } catch (\Exception $e) {
            $this->layer($e->getMessage());
        }
        // 모아컴즈 HD : 20240712 : 공급사페이지 별도 제작
        if (gd_use_provider() && gd_is_provider()) {
            $this->getView()->setPageName('goods/goods_register_provider.php');

        }
        //gd_debug($this->getData('disabled'));
        // 모아컴즈 HD : 20240717 : 확장 상품명 기본으로 나오게 처리
        $getValue = Request::get()->toArray();
        if(!$getValue['goodsNo']){
            $checked = $this->getData('checked');
            $checked['goodsNmFl']['d'] = '';
            $checked['goodsNmFl']['e'] = 'checked="checked"';
            $this->setData('checked', $checked);
        }
        $this->setData('duty', $getData['data']);
    }
}