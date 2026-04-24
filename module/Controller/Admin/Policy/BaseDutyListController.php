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
namespace Controller\Admin\Policy;


class BaseDutyListController extends \Bundle\Controller\Admin\Policy\BaseCodeListController
{
    public function index()
    {

        $request = \App::getInstance('request');

        // --- 메뉴 설정
        $this->callMenu('policy', 'basic', 'duty');

        $getValue = $request->get()->toArray();
        // --- 모듈 호출
        $duty = \App::load('\\Component\\Moacoms\\McDuty');

        // --- 코드 정보
        try {
            $getData = $duty->getDutyList($getValue);
        } catch (\Exception $e) {
            $this->layer($e->getMessage());
        }

        $this->setData('getValue', $getValue);
        $this->setData('data', $getData['data']);
        $this->setData('count', $getData['count']);

        $this->addCss(
            [
                '../script/jquery/colorpicker-master/jquery.colorpicker.css',
            ]
        );
        $this->addScript(
            [
                'jquery/colorpicker-master/jquery.colorpicker.js',
            ]
        );
    }
}