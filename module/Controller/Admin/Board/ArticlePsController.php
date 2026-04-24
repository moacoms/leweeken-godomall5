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
namespace Controller\Admin\Board;

use Component\Board\Board;
use Component\Board\BoardAdmin;
use Component\Board\BoardView;
use Component\Board\ArticleWriteAdmin;
use Component\Board\ArticleActAdmin;
use Framework\Debug\Exception\AlertBackException;
use Component\Memo\MemoActAdmin;
use Framework\Debug\Exception\LayerException;
use Message;
use Request;
use Framework\Debug\Exception\Framework\Debug\Exception;
use Framework\Utility\StringUtils;

class ArticlePsController  extends \Bundle\Controller\Admin\Board\ArticlePsController
{
    /**
     * Description
     */
    public function index()
    {
        $req = Request::post()->toArray();
        try {
            switch($req['mode']) {
                // 모아컴즈 : 20220602 : 선택 게시글 베스트 설정
                case 'setBest' :
                    $board = new BoardAdmin();
                    $res = $board->setBest($req);
                    $this->json($res);
                exit;
            }
        } catch (\Exception $e) {
            throw $e;
        }

        parent::index();

    }
}