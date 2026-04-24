<?php
namespace Controller\Mobile;

use App;
use Cookie;
use Session;
use Request;
use Component\Promotion\SocialShare;

/**
 * 공통 컨트롤러
 *
 * @author EungHyun Kim
 */
class CommonController  extends \Bundle\Controller\Mobile\IndexController
{
    public function index()
    {
        $currentController = \App::getController();
    }
}
