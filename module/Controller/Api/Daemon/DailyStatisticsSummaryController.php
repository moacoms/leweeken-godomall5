<?php

namespace Controller\Api\Daemon;

use Exception;
use App;

// 모아컴즈 : 20220712 : 날짜별 통계 합산 기록
class DailyStatisticsSummaryController extends \Controller\Api\Controller
{
    public function index()
    {
        $populate = \App::load('\\Component\\Moacoms\\McPopulate');
        $res = $populate->getKeyRatio();
        $this->json($res);

        exit;
    }
}