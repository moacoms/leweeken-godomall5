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
 * @link      http://www.godo.co.kr
 */
namespace Component\Excel;

use Component\Database\DBTableField;
use Component\Member\MemberDAO;
use Component\Sms\Code;
use Component\Sms\SmsAutoCode;
use Framework\Utility\ArrayUtils;
use Framework\Utility\ComponentUtils;
use Framework\Utility\ImageUtils;
use Framework\Utility\StringUtils;
use Globals;
use Logger;
use Request;
use Session;
use UserFilePath;
use Vendor\Spreadsheet\Excel\Reader as SpreadsheetExcelReader;

/**
 * Class ExcelDataConvert
 *
 * Excel 저장 및 다운 로드
 * 상품, 회원 Excel 업로드 및 다운로드 관련 Class
 *
 * @package Bundle\Component\Excel
 * @author  artherot
 */
class ExcelDataConvert extends \Bundle\Component\Excel\ExcelDataConvert
{

    /**
     * 관리자 상품 리스트를 위한 검색 정보
     */
    public function setSearchGoods($postValue)
    {
        // --- 검색 설정
        $postValue['detailSearch'] = StringUtils::strIsSet($postValue['detailSearch']);
        $postValue['key'] = StringUtils::strIsSet($postValue['key']);
        $postValue['keyword'] = StringUtils::strIsSet($postValue['keyword']);
        $postValue['cateGoods'] = ArrayUtils::last(StringUtils::strIsSet($postValue['cateGoods']));
        $postValue['brand'] = ArrayUtils::last(StringUtils::strIsSet($postValue['brand']));
        $postValue['makerNm'] = StringUtils::strIsSet($postValue['makerNm']);
        $postValue['originNm'] = StringUtils::strIsSet($postValue['originNm']);
        $postValue['goodsPrice'][] = StringUtils::strIsSet($postValue['goodsPrice'][0]);
        $postValue['goodsPrice'][] = StringUtils::strIsSet($postValue['goodsPrice'][1]);
        $postValue['mileage'][] = StringUtils::strIsSet($postValue['mileage'][0]);
        $postValue['mileage'][] = StringUtils::strIsSet($postValue['mileage'][1]);
        $postValue['optionFl'] = StringUtils::strIsSet($postValue['optionFl']);
        $postValue['addGoodsFl'] = StringUtils::strIsSet($postValue['addGoodsFl']);
        $postValue['mileageFl'] = StringUtils::strIsSet($postValue['mileageFl']);
        $postValue['optionTextFl'] = StringUtils::strIsSet($postValue['optionTextFl']);
        $postValue['goodsDisplayFl'] = StringUtils::strIsSet($postValue['goodsDisplayFl']);
        $postValue['goodsSellFl'] = StringUtils::strIsSet($postValue['goodsSellFl']);
        // 모아컴즈 HD : 20221017 : 전체 상품 추가
        if($postValue['scmFl'] != "all"){
            $postValue['scmNo'] = StringUtils::strIsSet($postValue['scmNo'], (string) Session::get('manager.scmNo'));
        }

        // 키워드 검색
        if ($postValue['key'] && $postValue['keyword']) {
            if ($postValue['key'] === 'all') {
                $tmpWhere = [
                    'goodsNm',
                    'goodsNo',
                    'goodsCd',
                    'goodsSearchWord',
                ];
                $arrWhereAll = [];
                foreach ($tmpWhere as $keyNm) {
                    $arrWhereAll[] = '(g.' . $keyNm . ' LIKE concat(\'%\',\'' . $this->db->escape($postValue['keyword']) . '\',\'%\'))';
                }
                $this->addArrWhere('(' . implode(' OR ', $arrWhereAll) . ')');
            } else {
                $this->addArrWhere('g.' . $postValue['key'] . ' LIKE concat(\'%\',\'' . $this->db->escape($postValue['keyword']) . '\',\'%\')');
            }
        }

        $this->addArrWhere('g.delFl = "n"');

        if ($postValue['scmNo']) {
            $this->addArrWhere('g.scmNo = \'' . $this->db->escape($postValue['scmNo']) . '\'');
        }


        // 카테고리 검색
        if ($postValue['cateGoods']) {
            $this->addArrWhere('gl.cateCd = \'' . $this->db->escape($postValue['cateGoods']) . '\'');
        }
        // 브랜드 검색
        if ($postValue['brand']) {
            $this->addArrWhere('g.brandCd LIKE \'' . $this->db->escape($postValue['brand']) . '%\'');
        }
        // 제조사 검색
        if ($postValue['makerNm']) {
            $this->addArrWhere('g.makerNm = \'' . $this->db->escape($postValue['makerNm']) . '\'');
        }
        // 원산지 검색
        if ($postValue['originNm']) {
            $this->addArrWhere('g.originNm = \'' . $this->db->escape($postValue['originNm']) . '\'');
        }
        // 상품가격 검색
        if ($postValue['goodsPrice'][1]) {
            $this->addArrWhere('g.goodsPrice BETWEEN \'' . $this->db->escape($postValue['goodsPrice'][0]) . '\' AND \'' . $this->db->escape($postValue['goodsPrice'][1]) . '\'');
        }
        // 마일리지 검색
        if ($postValue['mileage'][1]) {
            $this->addArrWhere('g.mileageGoods BETWEEN \'' . $this->db->escape($postValue['mileage'][0]) . '\' AND \'' . $this->db->escape($postValue['mileage'][1]) . '\'');
        }
        // 옵션 사용 여부 검색
        if ($postValue['optionFl']) {
            $this->addArrWhere('g.optionFl = \'' . $this->db->escape($postValue['optionFl']) . '\'');
        }
        // 추가 상품 사용 여부 검색
        if ($postValue['addGoodsFl']) {
            $this->addArrWhere('g.addGoodsFl = \'' . $this->db->escape($postValue['addGoodsFl']) . '\'');
        }
        // 마일리지 정책 검색
        if ($postValue['mileageFl']) {
            $this->addArrWhere('g.mileageFl = \'' . $this->db->escape($postValue['mileageFl']) . '\'');
        }
        // 텍스트옵션 사용 여부 검색
        if ($postValue['optionTextFl']) {
            $this->addArrWhere('g.optionTextFl = \'' . $this->db->escape($postValue['optionTextFl']) . '\'');
        }
        // 상품 출력 여부 검색
        if ($postValue['goodsDisplayFl']) {
            $this->addArrWhere('g.goodsDisplayFl = \'' . $this->db->escape($postValue['goodsDisplayFl']) . '\'');
        }
        // 상품 판매 여부 검색
        if ($postValue['goodsSellFl']) {
            $this->addArrWhere('g.goodsSellFl = \'' . $this->db->escape($postValue['goodsSellFl']) . '\'');
        }
    }

    public static function excelGoods()
    {
        // 부모 클래스 상속
        $arrField = parent::excelGoods();

        $arrField[] = [
            'dbName'   => 'goods',
            'dbKey'    => 'wishCnt',
            'excelKey' => 'wishCnt',
            'text'     => __('관심상품수'),
            'sample'   => '',
            'comment'  => '',
            'desc'     => __('관심상품수 입니다.'),
        ];
        $arrField[] = [
            'dbName'   => 'goods',
            'dbKey'    => 'delivery_period',
            'excelKey' => 'delivery_period',
            'text'     => __('배송기간'),
            'sample'   => '',
            'comment'  => '',
            'desc'     => __('배송기간 설명 입니다.'),
        ];

        // 필드값 리턴
        return $arrField;
    }
}