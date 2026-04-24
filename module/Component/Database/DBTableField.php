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
namespace Component\Database;

// 모아컴즈 : 20220602
use Component\Database\Moacoms\DBTableFieldEtc;

/**
 * DB Table 기본 Field 클래스 - DB 테이블의 기본 필드를 설정한 클래스 이며, prepare query 생성시 필요한 기본 필드 정보임
 * @package Component\Database
 * @static  tableConfig
 */
class DBTableField extends \Bundle\Component\Database\DBTableField
{
    // 모아컴즈 : 20220602
    use DBTableFieldEtc;

    /**
     * [상품] goods 필드 기본값
     *
     * @author artherot
     * @return array goods 테이블 필드 정보
     */
    public static function tableGoods($conf = null)
    {
        $arrField = parent::tableGoods($conf);
        // 모아컴즈 HD : 20220311 : 추가 필드
        $arrField[] = ['val' => 'likeCnt', 'typ' => 'i', 'def' => '0', 'name' => '좋아요']; // 튜닝 추가 좋아요
        $arrField[] = ['val' => 'likeLatestDt', 'typ' => 's', 'def' => null, 'name' => '좋아요 시간']; // 좋아요 시간
        $arrField[] = ['val' => 'delivery_period', 'typ' => 's', 'def' => null, 'name' => '배송기간']; // 배송기간
        $arrField[] = ['val' => 'smallorder_price', 'typ' => 's', 'def' => null, 'name' => '최소 구매 금액']; // 최소 구매 금액
        $arrField[] = ['val' => 'sale_check', 'typ' => 's', 'def' => null, 'name' => '세일유무']; // 세일유무
        $arrField[] = ['val' => 'url_info', 'typ' => 's', 'def' => null, 'name' => '검색']; // 검색
        $arrField[] = ['val' => 'duty_open', 'typ' => 's', 'def' => '0', 'name' => '관세노출 설정']; // 관세노출 설정
        $arrField[] = ['val' => 'duty_price', 'typ' => 'i', 'def' => '0', 'name' => '관세 직접입력 금액']; // 관세 직접입력 금액
        $arrField[] = ['val' => 'duty', 'typ' => 's', 'def' => '0', 'name' => '관세설정']; // 관세 선택 값
        $arrField[] = ['val' => 'm_long_ck', 'typ' => 's', 'def' => null, 'name' => '모바일상세우선기능']; // 모바일상세우선기능
        $arrField[] = ['val' => 'add_longdesc', 'typ' => 's', 'def' => null, 'name' => '추가 1']; // 판매등급가격10
        $arrField[] = ['val' => 'add2_longdesc', 'typ' => 's', 'def' => null, 'name' => '추가 2']; // 판매등급가격10
        $arrField[] = ['val' => 'add3_longdesc', 'typ' => 's', 'def' => null, 'name' => '추가 3']; // 판매등급가격10
        $arrField[] = ['val' => 'add4_longdesc', 'typ' => 's', 'def' => null, 'name' => '추가 4']; // 판매등급가격10
        $arrField[] = ['val' => 'add5_longdesc', 'typ' => 's', 'def' => null, 'name' => '추가 5']; // 판매등급가격10
        $arrField[] = ['val' => 'add6_longdesc', 'typ' => 's', 'def' => null, 'name' => '추가 6']; // 판매등급가격10
        $arrField[] = ['val' => 'benefit_ck', 'typ' => 's', 'def' => null, 'name' => '베넷핏 상단설명']; // 상단설명 on/off
        $arrField[] = ['val' => 'delivery_ck', 'typ' => 's', 'def' => null, 'name' => '배송설명 ']; // 배송설명 on/off
        $arrField[] = ['val' => 'b2b_type', 'typ' => 's', 'def' => null, 'name' => 'b2b 템블릿 타입']; // B2B 템블릿 타입
        $arrField[] = ['val' => 'b2b_name', 'typ' => 's', 'def' => null, 'name' => '베넷핏 상단설명']; // B2B 버튼 제목
        // 모아컴즈 HD : 20240827 : 옵션가격표시
        $arrField[] = ['val' => 'optionDPriceFl', 'typ' => 's', 'def' => 'y', 'name' => '옵션가격표시']; // 옵션가격표시



        return $arrField;
    }

    // 모아컴즈 HD : 20220405 : 관세관리
    public static function tableMcDuty()
    {
        $arrField = array();
        $arrField[] = ['val' => 'no', 'typ' => 'i', 'def' => '0', 'name' => '번호'];
        $arrField[] = ['val' => 'dutynm', 'typ' => 's', 'def' => null, 'name' => '정책명'];
        $arrField[] = ['val' => 'dutyType1', 'typ' => 's', 'def' => null, 'name' => '기준 가격1'];
        $arrField[] = ['val' => 'price1', 'typ' => 'i', 'def' => null, 'name' => '얼마 이상'];
        $arrField[] = ['val' => 'dutyType2', 'typ' => 's', 'def' => null, 'name' => '기준 가격2'];
        $arrField[] = ['val' => 'percent', 'typ' => 'd', 'def' => null, 'name' => '가격의 %'];

        return $arrField;
    }

    /**
     * [카테고리] category_goods 필드 기본값
     *
     * @author artherot
     * @return array category_goods 테이블 필드 정보
     */
    // 모아컴즈 HD : 20220405 : 카테고리
    public static function tableCategoryGoods()
    {
        $arrField = parent::tableCategoryGoods();
        $arrField[] = ['val' => 'catePcBn', 'typ' => 's', 'def' => null, 'name' => 'PC배너'];
        $arrField[] = ['val' => 'cateMoBn', 'typ' => 's', 'def' => null, 'name' => '모바일배너'];

        return $arrField;
    }
    /**
     * [카테고리] category_brand 필드 기본값
     *
     * @author artherot
     * @return array category_brand 테이블 필드 정보
     */
    // 모아컴즈 HD : 20220405 : 브랜드
    public static function tableCategoryBrand()
    {
        $arrField = parent::tableCategoryBrand();
        $arrField[] = ['val' => 'catePcBn', 'typ' => 's', 'def' => null, 'name' => 'PC배너'];
        $arrField[] = ['val' => 'cateMoBn', 'typ' => 's', 'def' => null, 'name' => '모바일배너'];
        $arrField[] = ['val' => 'cateKNm', 'typ' => 's', 'def' => null, 'name' => '한글 브랜드명'];

        return $arrField;
    }

    /**
     * [주문] order 필드 기본값
     *
     * @author artherot
     * @return array order 테이블 필드 정보
     */
    public static function tableOrder()
    {
        $arrField = parent::tableOrder();
        $arrField[] = ['val' => 'totalGoodsDuty', 'typ' => 'd', 'def' => '0.00', 'name' => '총 관세']; //모아컴즈 HD : 20220827 : 총관세

        return $arrField;
    }

    /**
     * [주문] orderGoods 필드 기본값
     *
     * @author artherot
     * @return array order_goods 테이블 필드 정보
     */
    public static function tableOrderGoods()
    {
        $arrField = parent::tableOrderGoods();
        $arrField[] = ['val' => 'goodsDuty', 'typ' => 'd', 'def' => '0.00', 'name' => '주문상품 관세']; //모아컴즈 HD : 20220827 : 주문상품 관세
        $arrField[] = ['val' => 'goodsDutySum', 'typ' => 'd', 'def' => '0.00', 'name' => '주문상품 관세 합']; //모아컴즈 HD : 20220827 : 주문상품 관세 합

        return $arrField;
    }
}