<?php
namespace Controller\Front;

use App;
use Cookie;
use Session;
use Request;
/**
 * 공통 컨트롤러
 *
 * @author EungHyun Kim
 */
class CommonController  extends \Bundle\Controller\Front\IndexController
{
    public function index()
    {
        $currentController = \App::getController();
    }
}
