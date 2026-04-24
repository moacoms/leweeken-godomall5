<?php

namespace Controller\Api\Daemon;

use Exception;
use App;

// 모아컴즈 : 20220712 : 통합순위 재정렬
class PopulateRearrangeTotalRankController extends \Controller\Api\Controller
{
    public function index()
    {
        $getValue = \Request::get()->toArray();

        $populate = \App::load('\\Component\\Moacoms\\McPopulate');
        $res = $populate->rearrangeTotalRank($getValue);
        $this->json($res);

        exit;
    }
}