<?php
/**
 * 네이버 EP 3.0 커스텀 클래스
 * - 특정 상품번호에 대해 비회원 리뷰 포함 여부 개별 설정
 *
 * @author 모아컴즈 HD
 * @date 2024-12-21
 */

namespace Component\Worker;

use Framework\Utility\StringUtils;

/**
 * 네이버 EP 3.0 커스텀 생성 클래스
 * 
 * 모아컴즈 HD : 20241221 : 특정 상품만 비회원 리뷰 포함 설정
 * - 기존 "비회원 상품평 미포함" 전체 설정에서 특정 상품번호만 예외 처리
 * - 예외 상품: 회원 + 비회원 전체 리뷰 개수 포함
 * - 일반 상품: 기존 설정(onlyMemberReviewUsed) 따름
 */
class NaverDbUrl3 extends \Bundle\Component\Worker\NaverDbUrl3
{
    /** @var array 비회원 리뷰 포함할 예외 상품번호 목록 */
    protected $includeNonMemberReviewGoods = [];

    /**
     * init 오버라이드
     * 부모 클래스 초기화 후 예외 상품 목록 로드
     */
    protected function init()
    {
        parent::init();
        $this->loadIncludeNonMemberReviewGoods();
    }

    /**
     * 비회원 리뷰 포함할 예외 상품번호 목록 로드
     * 
     * TODO: 실제로는 어드민에서 설정 가능한 형태로 구현 필요
     * 현재는 하드코딩으로 테스트용 구현
     * 
     * @return void
     */
    protected function loadIncludeNonMemberReviewGoods()
    {
        // 임시: 하드코딩된 예외 상품번호들
        // 실제로는 DB 설정 테이블이나 config에서 로드
        $this->includeNonMemberReviewGoods = [
            // '1000000123' => true,  // 예시 상품번호
            // '1000000456' => true,  // 예시 상품번호
        ];

        // 향후 DB에서 로드할 경우 예시:
        /*
        try {
            $db = \App::getInstance('DB');
            $strSQL = "SELECT goodsNo FROM es_naver_review_exception_goods";
            $result = $db->query_fetch($strSQL, null, false);
            
            $this->includeNonMemberReviewGoods = [];
            if ($result && is_array($result)) {
                foreach ($result as $row) {
                    $this->includeNonMemberReviewGoods[$row['goodsNo']] = true;
                }
            }
        } catch (\Exception $e) {
            $this->includeNonMemberReviewGoods = [];
        }
        */
    }

    /**
     * 네이버 리뷰 카운트 처리 (커스텀)
     * 예외 상품의 경우 전체 리뷰 개수 반환
     *
     * @param array $goods 상품 정보
     * @return int 리뷰 개수
     */
    protected function getCustomNaverReviewCount(array $goods): int
    {
        $goodsNo = $goods['goodsNo'];

        // 예외 상품인 경우 전체 리뷰 개수 (회원 + 비회원)
        if (isset($this->reviewExceptionGoods[$goodsNo])) {
            return $this->getTotalReviewCount($goodsNo, $goods);
        }

        // 예외가 아닌 경우 기존 로직 사용
        return $this->getNaverReviewCount($goods);
    }

    /**
     * 상품의 전체 리뷰 개수 조회 (회원 + 비회원)
     *
     * @param int $goodsNo 상품번호
     * @param array $goods 상품 정보
     * @return int 전체 리뷰 개수
     */
    protected function getTotalReviewCount(int $goodsNo, array $goods): int
    {
        try {
            $db = \App::getInstance('DB');
            
            // 크리마 리뷰 사용 여부 확인
            $crema = \App::load('Component\\Service\\Crema');
            if ($crema->getUseEpFl() == 'y') {
                // 크리마 사용 시 크리마 리뷰 개수 반환
                $strSQL = "SELECT reviewCnt FROM es_goods WHERE goodsNo = ?";
                $arrBind = [];
                $db->bind_param_push($arrBind, 'i', $goodsNo);
                $result = $db->query_fetch($strSQL, $arrBind, false);
                return (int)($result['reviewCnt'] ?? 0);
            } else {
                // 일반 게시판 리뷰 개수 조회 (회원 + 비회원 전체)
                $strSQL = "SELECT COUNT(*) as totalCnt FROM es_board b 
                          INNER JOIN es_boardConfig bc ON b.bdId = bc.bdId
                          WHERE bc.bdType = 'goodsreview' 
                          AND b.goodsNo = ? 
                          AND b.delFl = 'n' 
                          AND b.displayFl = 'y'";
                $arrBind = [];
                $db->bind_param_push($arrBind, 'i', $goodsNo);
                $result = $db->query_fetch($strSQL, $arrBind, false);
                return (int)($result['totalCnt'] ?? 0);
            }
        } catch (\Exception $e) {
            // 오류 시 기본값 0 반환
            return 0;
        }
    }

    /**
     * makeDbUrl 메소드 오버라이드
     * 리뷰 개수 처리 부분만 커스텀 로직 적용
     *
     * @param \Generator $goodsGenerator
     * @param int $pageNumber
     * @return bool
     */
    protected function makeDbUrl(\Generator $goodsGenerator, int $pageNumber): bool
    {
        $this->totalDbUrlPage++;
        $goodsGenerator->rewind();

        // 상품혜택 진행중인 배열
        $goodsBenefitIngData = $this->componentBenefit->goodsBenefitIng();

        // 보안서버 설정값
        $arrSslConfigPosition = [
            'pc' => 'http',
            'mobile' => 'http',
        ];

        $arrSslConfigUse = $this->selectSslConfigGenerator();
        foreach ($arrSslConfigUse as $arrSslConfigUseKey => $arrSslConfigUseVal) {
            $arrSslConfigPosition[$arrSslConfigUseVal['sslConfigPosition']] = $arrSslConfigUseVal['sslConfigUse'] == 'y' ? 'https' : 'http';
        }

        while ($goodsGenerator->valid()) {
            if ($this->greaterThanMaxCount()) {
                break;
            }
            $goods = $goodsGenerator->current();
            $goodsGenerator->next();

            // 상품 혜택 정보
            $goods = $this->componentBenefit->goodsDataFrontConvert($goods, $goodsBenefitIngData);

            if ($goods['goodsNmPartner']) {
                $goods['goodsNm'] = $goods['goodsNmPartner'];
            }
            if (StringUtils::strIsSet($goods['salesUnit'], 0) > $goods['minOrderCnt']) {
                $goods['minOrderCnt'] = $goods['salesUnit'];
            }

            $cateListNm = [];
            if ($goods['cateCd']) {
                if (empty($this->categoryStorage[$goods['cateCd']]) === true) {
                    $cateList = $this->componentCategory->getCategoriesPosition($goods['cateCd'])[0];
                    $this->categoryStorage[$goods['cateCd']] = $cateList;
                }
                $cateList = $this->categoryStorage[$goods['cateCd']];
                if ($cateList) {
                    $cateListNm = array_values($cateList);
                }
                unset($cateList);
            }

            // 여기서부터 기존 로직과 동일하게 진행...
            $minOrderCnt = StringUtils::strIsSet($goods['minOrderCnt'], 1);
            $goodsPrice = $originalGoodsPrice = $goods['goodsPrice'];
            $originalGoodsPrice *= $minOrderCnt;

            // 할인 처리 등 기존 로직...
            if ($this->config['dcGoods'] == 'y' && $goods['goodsPrice'] > 0 && $goods['goodsDiscountFl'] == 'y') {
                $goodsPrice = $goodsPrice - $this->getGoodsDcPrice($goods);
            }
            $mileage = $this->setGoodsMileage($goods);
            $goodsPrice = $goodsPrice * $minOrderCnt;
            $deliveryPrice = $this->setDeliveryPrice($goods);

            $couponPrice = StringUtils::strIsSet($this->setGoodsCoupon($goods, 'pc'), 0);
            if ($couponPrice == 0) {
                $couponPrice = StringUtils::strIsSet($this->setGoodsCoupon($goods, 'mobile'), 0);
            }

            if ($couponPrice > 0) {
                $benefitPrice = $goodsPrice - $couponPrice;
                $partnerCouponDownFl = 'Y';
                if ($benefitPrice <= 0) {
                    $benefitPrice = $goodsPrice;
                }
            } else {
                $benefitPrice = $goodsPrice;
                $partnerCouponDownFl = 'N';
            }

            $goodsImages = $this->getGoodsImageSrcWithAddImageSrc($goods);
            $goodsImageSrc = $goodsImages[0];
            $goodsAddImageSrc = $goodsImages[1];

            if (empty($goodsImageSrc) || !is_numeric($deliveryPrice) || $goodsPrice <= 0 || empty($goods['goodsPriceString']) === false) {
                continue;
            }

            $goodsMustInfo = $this->getGoodsMustInfo($goods);
            $installationCosts = $goodsMustInfo[0];
            $deliveryGrade = $goodsMustInfo[1];
            $deliveryDetail = $goodsMustInfo[2];

            // 렌탈 정보 처리
            $isRental = $goods['naverProductFlag'] == 'r';
            if($isRental) {
                $rentalDependent = [
                    'pricePc' => \Framework\Utility\NumberUtils::moneyFormat($goods['shoppingPcRentalPay'], false) . chr(9),
                    'rentalInfo' => \Framework\Utility\NumberUtils::moneyFormat($goods['shoppingTotalRentalPay'], false) . '^' . $goods['naverProductFlagRentalPeriod'] . '^' . gd_isset(gd_policy('member.mileageBasic')['name'], '마일리지') . '^' . $goods['naverMonthlyPointRate'] . chr(9),
                ];
            } else {
                $rentalDependent = [
                    'pricePc' => \Framework\Utility\NumberUtils::moneyFormat($goodsPrice, false) . chr(9),
                    'rentalInfo' => '' . chr(9)
                ];
            }

            // EP 데이터 구성
            $result = '';
            $result .= $goods['goodsNo'] . chr(9);
            $this->selectCategoryBrand($goods);
            $goods['brandNm'] = $this->brandStorage[$goods['brandCd']];
            $goods['goodsNm'] = $this->replaceGoodsName($goods);
            $result .= StringUtils::htmlSpecialCharsStripSlashes($goods['goodsNm']) . chr(9);

            $eventDesc = $this->getEventDescription($goods);
            $result .= $rentalDependent['pricePc'];
            $result .= \Framework\Utility\NumberUtils::moneyFormat($goods['fixedPrice'] * $minOrderCnt, false) . chr(9);
            $result .= $arrSslConfigPosition['pc'] . '://' . $this->policy['basic']['info']['mallDomain'] . '/goods/goods_view.php?goodsNo=' . $goods['goodsNo'] . '&inflow=naver' . chr(9);
            
            if ($this->mobileConfig['mobileShopFl'] == 'y') {
                $result .= $arrSslConfigPosition['mobile'] . '://m.' . str_replace('www.', '', $this->policy['basic']['info']['mallDomain']) . '/goods/goods_view.php?goodsNo=' . $goods['goodsNo'] . '&inflow=naver' . chr(9);
            }

            $result .= $goodsImageSrc . chr(9);
            $result .= $goodsAddImageSrc . chr(9);

            // 카테고리 정보
            for ($i = 0; $i < 4; $i++) {
                $result .= StringUtils::strIsSet($cateListNm[$i]) . chr(9);
            }
            unset($cateListNm);

            // 기타 필드들...
            $result .= StringUtils::strIsSet($goods['naverCategory']) . chr(9);
            $result .= StringUtils::strIsSet($goods['naverProductId']) . chr(9);
            $result .= $this->_defineGoods->getGoodsStateList()[$goods['goodsState']] . chr(9);

            // 기타 처리들... (importFlag, parallelImport 등)
            switch ($goods['naverImportFlag']) {
                case 'f':
                    $importFlag = "Y";
                    $parallelImport = "";
                    $orderMade = "";
                    break;
                case 'd':
                    $importFlag = "";
                    $parallelImport = "Y";
                    $orderMade = "";
                    break;
                case 'o':
                    $importFlag = "";
                    $parallelImport = "";
                    $orderMade = "Y";
                    break;
                default:
                    $importFlag = "";
                    $parallelImport = "";
                    $orderMade = "";
                    break;
            }

            $result .= $importFlag . chr(9);
            $result .= $parallelImport . chr(9);
            $result .= $orderMade . chr(9);
            $result .= $this->_defineGoods->getGoodsSellType()[$goods['naverProductFlag']] . chr(9);
            $result .= $rentalDependent['rentalInfo'];

            $onlyAdultFl = $this->getOnlyAdultFl($goods);
            $result .= $onlyAdultFl . chr(9);

            $result .= StringUtils::strIsSet($goods['brandNm']) . chr(9);
            $result .= StringUtils::strIsSet($goods['makerNm']) . chr(9);
            $result .= StringUtils::strIsSet($goods['originNm']) . chr(9);
            $result .= $eventDesc . chr(9);
            $result .= StringUtils::strIsSet($partnerCouponDownFl) . chr(9);
            $result .= $this->config['nv_pcard'] . chr(9);

            if ($mileage > 0) {
                $result .= '쇼핑몰자체포인트^' . $mileage . chr(9);
            } else {
                $result .= '' . chr(9);
            }
            $result .= StringUtils::strIsSet($installationCosts) . chr(9);
            $goods['naverTag'] = implode("|", array_slice(explode("|", $goods['naverTag']), 0, 10));
            $result .= StringUtils::strIsSet($goods['naverTag']) . chr(9);
            $result .= $minOrderCnt . chr(9);

            // ★ 핵심: 커스텀 리뷰 카운트 처리
            $totalcnt = 0;
            if ($this->config['onlyMemberReviewUsed'] === "y") {
                $crema = \App::load('Component\\Service\\Crema');
                if ($crema->getUseEpFl() != 'y') {
                    $totalcnt = StringUtils::strIsSet($this->goodsReviewCnt($goods['goodsNo']), 0) . chr(9);
                } else {
                    $totalcnt = StringUtils::strIsSet($this->getCustomNaverReviewCount($goods), 0) . chr(9);
                }
            } else {
                $totalcnt = StringUtils::strIsSet($this->getCustomNaverReviewCount($goods), 0) . chr(9);
            }
            $result .= $totalcnt;

            $result .= StringUtils::strIsSet($deliveryPrice) . chr(9);
            $result .= StringUtils::strIsSet($deliveryGrade) . chr(9);
            $result .= StringUtils::strIsSet($deliveryDetail) . chr(9);
            $result .= StringUtils::strIsSet($goods['naverAttribute']) . chr(9);
            $result .= $this->_defineGoods->getGoodsAgeType()[StringUtils::strIsSet($goods['naverAgeGroup'], 'a')] . chr(9);
            $result .= $this->_defineGoods->getGoodsGenderType()[$goods['naverGender']] . chr(9);

            // 네이버페이 관련
            if($goods['naverNpayAble'] == 'all') $naverNpayAble = null;
            else if($goods['naverNpayAble'] == 'pc') $naverNpayAble = '^Y';
            else if($goods['naverNpayAble'] == 'mobile') $naverNpayAble = 'Y^';
            else if($goods['naverNpayAble'] == 'no') $naverNpayAble = 'Y^Y';

            if($goods['naverNpayAcumAble'] == 'all') $naverNpayAcumAble = null;
            else if($goods['naverNpayAcumAble'] == 'pc') $naverNpayAcumAble = '^Y';
            else if($goods['naverNpayAcumAble'] == 'mobile') $naverNpayAcumAble = 'Y^';
            else if($goods['naverNpayAcumAble'] == 'no') $naverNpayAcumAble = 'Y^Y';

            $result .= gd_isset($naverNpayAble) . chr(9);
            $result .= gd_isset($naverNpayAcumAble) . chr(9);

            // 브랜드 인증
            $naverBrandCertification = \App::load('\\Component\\Goods\\NaverBrandCertification');
            $certInfo = $naverBrandCertification->getCertFl($goods['goodsNo']);
            gd_isset($certInfo['brandCertFl'], 'n');
            $brandCertData = $certInfo['brandCertFl'];
            if ($brandCertData == 'y') $brandCertData = 'Y';
            else if ($brandCertData == 'n') $brandCertData = null;
            $result .= gd_isset($brandCertData) . chr(9);

            // 배송부가정보
            $shippingSettings = $this->getShippingSettings($goods, $deliveryPrice);
            $result .= gd_isset($shippingSettings) . chr(9);
            $result .= $this->getUnitPriceValue($goods, $goodsPrice, $benefitPrice);

            if ($this->config['dcCoupon'] === 'y') {
                $result .= chr(9) . \Framework\Utility\NumberUtils::moneyFormat($benefitPrice, false);
            }

            $this->writeDbUrl($result);
            $this->totalDbUrlData++;
        }

        return true;
    }
}