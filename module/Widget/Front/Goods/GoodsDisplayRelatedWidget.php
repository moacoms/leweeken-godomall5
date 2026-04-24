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
namespace Widget\Front\Goods;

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
class GoodsDisplayRelatedWidget extends \Widget\Front\Widget
{
    public function index()
    {
        if($this->getData('setWidgetTheme')) {
            $themeInfo = $this->getData('setWidgetTheme');
        } else {
            $themeInfo = $this->getData('widgetTheme');
        }

        if (is_null($this->getData('soldoutDisplay'))) {
            $this->setData('soldoutDisplay', gd_policy('soldout.pc'));
        }

        if (is_null($themeInfo)) {
            $themeInfo = [
                'lineCnt' => '4',
                'iconFl' => 'y',
                'soldOutIconFl' => 'y',
                'displayField' => [
                    'img',
                    'brandCd',
                    'makerNm',
                    'goodsNm',
                    'fixedPrice',
                    'goodsPrice',
                    'coupon',
                    'mileage',
                    'shortDescription',
                ],
            ];
        }

        $typeClass = gd_isset($themeInfo['displayType'],'01');

        // 모아컴즈 : 20220526 : 상품 목록 조회
        $mcGoodsRelated = \App::load('\\Component\\Moacoms\\McGoodsRelated');
        if($this->getData('cateCd')) {
            $this->setData('cateCd', $this->getData('cateCd'));
            $goodsList = [$mcGoodsRelated->getCategoryList($this->getData('cateCd'))];
        }
        else if($this->getData('brandCd')) {
            $this->setData('brandCd', $this->getData('brandCd'));
            $goodsList = [$mcGoodsRelated->getBrandList($this->getData('brandCd'))];
        }

        $typeClass = gd_isset($themeInfo['displayType'],'01');

        // 카테고리 노출항목 중 상품할인가
        $goods = \App::load('\\Component\\Goods\\Goods');
        if (in_array('goodsDcPrice', $themeInfo['displayField'])) {
            foreach ($goodsList as $key => $val) {
                foreach ($val as $key2 => $val2) {
                    $goodsList[$key][$key2]['goodsDcPrice'] = $goods->getGoodsDcPrice($val2);
                }
            }
        }

        $this->setData('goodsList', $goodsList);
        $this->setData('themeInfo', $themeInfo);
        $this->setData('mainData', ['sno'=>'widget'.($this->getData('cateCd') ? $this->getData('cateCd') : $this->getData('brandCd'))]);

        $this->getView()->setDefine('goodsTemplate', 'goods/list/list_' . $typeClass . '.html');
    }
}
