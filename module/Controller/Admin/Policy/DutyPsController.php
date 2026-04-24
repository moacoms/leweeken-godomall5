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

use Framework\Debug\Exception\LayerException;
use Framework\Debug\Exception\LayerNotReloadException;
use Message;
use Request;

/**
 * 기본 정책 저장 처리 페이지
 * @author Shin Donggyu <artherot@godo.co.kr>
 */
class DutyPsController extends \Controller\Admin\Controller
{

    /**
     * 기본 정책 저장 처리 페이지
     *
     * @throws LayerException
     * @throws HttpException
     * @internal param array $get
     * @internal param array $post
     * @internal param array $files
     */
    public function index()
    {
        $request = \App::getInstance('request');
        // --- POST 값 처리
        $post = $request->post()->toArray();

        switch ($post['mode']) {
            // --- 관세 저장
            case 'duty_save':
                try {
                    // 모듈 호출
                    $duty = \App::load('\\Component\\Moacoms\\McDuty');
                    $duty->save($post);
                    $this->layer(__('저장이 완료되었습니다.'));
                } catch (\Exception $e) {
                    throw new LayerNotReloadException($e->getMessage());
                }

                break;

        }
        exit;
    }
}
