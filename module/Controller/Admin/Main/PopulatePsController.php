<?php
namespace Controller\Admin\Main;

use Globals;
use Request;
use Exception;
use Framework\Debug\Exception\AlertRedirectException;
use Framework\Debug\Exception\AlertBackException;
use Framework\Debug\Exception\AlertOnlyException;
use Framework\Debug\Exception\LayerException;n;

// 모아컴즈 : 20220524 : 인기상품 노출(RANK 20)
class PopulatePsController extends \Controller\Admin\Controller
{
    public function index(){
        $postValue = Request::post()->toArray();
        $mode = $postValue['mode'];

        try {
            $populate = \App::load('\\Component\\Moacoms\\McMainPopulate');

            switch($mode){
                case 'save' :
                    $res = $populate->savePopulateList($postValue);
                    $this->layer(__('저장되었습니다..'), 'top.location.reload();');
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