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
namespace Widget\Mobile\Goods;

/**
 * Class MypageQnaController
 *
 * @package Bundle\Controller\Front\Outline
 * @author  Young Eun Jung <atomyang@godo.co.kr>
 */
use Request;
use Framework\Utility\ArrayUtils;
use UserFilePath;

// 모아컴즈 : 20220705 : 관련상품(카테고리, 브랜드)
class GoodsDisplayRelatedWidget extends \Widget\Mobile\Widget
{
    public function index()
    {
        if (is_null($this->getData('soldoutDisplay'))) {
            $this->setData('soldoutDisplay', gd_policy('soldout.mobile'));
        }

        $goods = \App::load('\\Component\\Goods\\Goods');
        $displayConfig = \App::load('\\Component\\Display\\DisplayConfig');
        $themeInfo = $displayConfig->getInfoThemeConfigCate('B','y')[0];

        if ($themeInfo['detailSet']) $themeInfo['detailSet'] = unserialize($themeInfo['detailSet']);
        $themeInfo['displayField'] = explode(",", $themeInfo['displayField']);
        $themeInfo['goodsDiscount'] = explode(",", $themeInfo['goodsDiscount']);
        $themeInfo['priceStrike'] = explode(",", $themeInfo['priceStrike']);
        $themeInfo['displayAddField'] = explode(",", $themeInfo['displayAddField']);

        // 모아컴즈 : 20220526 : 상품 목록 조회
        $mcGoodsRelated = \App::load('\\Component\\Moacoms\\McGoodsRelated');
        if($this->getData('cateCd')) {
            $this->setData('cateCd', $this->getData('cateCd'));
            $goodsData['listData'] = $mcGoodsRelated->getCategoryList($this->getData('cateCd'));
            $getData['sno'] = $this->getData('cateCd');
        }
        else if($this->getData('brandCd')) {
            $this->setData('brandCd', $this->getData('brandCd'));
            $goodsData['listData'] = $mcGoodsRelated->getBrandList($this->getData('brandCd'));
            $getData['sno'] = $this->getData('brandCd');
        }

        $this->setData('goodsCnt', count($goodsData['listData']));

        if($goodsData['listData']) $goodsList = array_chunk($goodsData['listData'], $themeInfo['lineCnt']);
        unset($goodsData['listData']);

        // 카테고리 노출항목 중 상품할인가
        if (in_array('goodsDcPrice', $themeInfo['displayField'])) {
            foreach ($goodsList as $key => $val) {
                foreach ($val as $key2 => $val2) {
                    $goodsList[$key][$key2]['goodsDcPrice'] = $goods->getGoodsDcPrice($val2);
                }
            }
        }

        $this->setData('goodsList', $goodsList);

        $mileage = gd_mileage_give_info();
        $this->setData('mileageData', gd_isset($mileage['info']));

        $this->setData('mainData', $getData);
        $this->setData('themeInfo', $themeInfo);
        $this->setData('totalPage', 1);
        if (gd_is_login()) {
            $loginFl = 't';
        } else {
            $loginFl = 'f';
        }
        $this->setData('loginFl', $loginFl);
        $this->getView()->setDefine('goodsTemplate', 'goods/list/list_04.html');

        unset($getData);
        unset($goodsList);
        unset($themeInfo);
    }
}
