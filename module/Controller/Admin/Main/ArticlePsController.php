<?php
namespace Controller\Admin\Main;

use Component\Board\BoardUtil;
use Component\Board\Board;
use Component\Board\ArticleListAdmin;
use Component\Board\BoardAdmin;
use Component\Goods\GoodsCate;
use Component\Page\Page;
use Framework\Debug\Exception\AlertBackException;
use Framework\Debug\Exception\AlertOnlyException;
use Request;
use Session;

// 모아컴즈 : 20220524 : 컨텐츠
class ArticlePsController extends \Controller\Admin\Board\ArticlePsController
{
    public function index()
    {
        parent::index();
    }
}