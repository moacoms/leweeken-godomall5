<?php

namespace Controller\Front\Test;

use App;
use Request;
use Exception;
use Framework\Debug\Exception\AlertRedirectException;
use Framework\Debug\Exception\Except;

// 모아컴즈 : 20220124 : 고도몰 API 조회 테스트
class GetDataController extends \Controller\Front\Controller
{
    public function index()
    {
        $getValue = \Request::get()->all();

        try {
            $mcTest = \App::load('\\Component\\Moacoms\\McTest');
            $mcTest->getData($getValue);
            
        } catch (\Exception $e) {
            throw $e;
        }

        exit;
    }
}