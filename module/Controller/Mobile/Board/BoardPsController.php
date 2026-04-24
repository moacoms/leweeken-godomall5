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
namespace Controller\Mobile\Board;

use Component\Board\BoardWrite;
use Component\Board\BoardConfig;
use Component\Storage\Storage;
use Component\Board\BoardBuildQuery;
use Component\Board\BoardUtil;
use Component\Goods\GoodsCate;
use Component\Page\Page;
use Component\Validator\Validator;
use Component\Board\BoardList;
use Component\Board\BoardView;
use Component\Board\BoardAct;
use Component\Board\BoardReport;
use Framework\Debug\Exception\AlertBackException;
use Framework\Debug\Exception\AlertOnlyException;
use Framework\StaticProxy\Proxy\Logger;
use Framework\Utility\ArrayUtils;
use View\Template;
use Request;
use App;

class BoardPsController extends \Bundle\Controller\Mobile\Board\BoardPsController
{
    public function index()
    {
        $req = Request::get()->toArray();

        try {
            // 모아컴즈 : 20220707 : 매거진, 셀렉테리어 좋아요 변경
            if($req['mode'] == 'recommend' && $req['bdId'] == 'contents') {
                $mcBoard = App::load('\\Component\\Moacoms\\McBoardContents');
                $res = $mcBoard->recommend($req);
                $this->json($res);
                exit;
            }
        } catch (Exception $e) {
            if (Request::isAjax()) {
                $this->json(['code' => -1, 'message' => $e->getMessage()]);
            }
            else {
                if (get_class($e) == Exception::class) {
                    throw new AlertOnlyException($e->getMessage(), null, null, "window.parent.reload();");
                } else {
                    throw $e;
                }
            }
        }

        parent::index();

        exit;
    }
}