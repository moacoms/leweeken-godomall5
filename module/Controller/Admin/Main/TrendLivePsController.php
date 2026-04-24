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

// 모아컴즈 : 20220615 : 트랜드 라이브 관리
class TrendLivePsController extends \Controller\Admin\Controller
{
    public function index(){
        $postValue = Request::post()->toArray();
        $mode = $postValue['mode'];

        try {
            $trendLive = \App::load('\\Component\\Moacoms\\McMainTrendLive');

            switch($mode){
                case 'saveList' :
                    $res = $trendLive->saveTrendLiveList($postValue);
                    $this->layer(__('저장되었습니다.'), 'top.location.reload();');
                    break;
                case 'saveData' :
                    $res = $trendLive->saveData($postValue);
                    $this->layer(__('저장되었습니다..'), 'top.location.href = "/main/trend_live_list.php";');
                    break;
                case 'remove' :
                    $res = $trendLive->removeData($postValue['sno']);
                    $this->json($res);
                    break;
                case 'displayToggle' :
                    $res = $trendLive->displayToggle($postValue['sno']);
                    $this->json($res);
                    break;
                case 'getCategoryList' :
                    $res = $trendLive->getCategoryListAdmin($postValue['category']);
                    $this->json($res);
                    break;
                default :
                    break;
            }
        } catch (AlertRedirectException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if (\Request::isAjax() === true) {
                $logger->error($e->getTraceAsString());
                $this->json($this->exceptionToArray($e));
            } else {
                throw new AlertBackException($e->getMessage(), $e->getCode(), $e);
            }
        }
    }
}