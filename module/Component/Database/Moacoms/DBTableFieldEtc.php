<?php
namespace Component\Database\Moacoms;

// 모아컴즈 : 20220602
trait DBTableFieldEtc
{
    // 모아컴즈 : 20220602 : 게시판 추가 정보
    public static function tableMcBoardInfo()
    {
        $arrField = array();
        $arrField[] = ['val' => 'sno', 'typ' => 'i', 'def' => 0, 'name' => '순번'];
        $arrField[] = ['val' => 'bdId', 'typ' => 's', 'def' => null, 'name' => '게시판 아이디'];
        $arrField[] = ['val' => 'bdSno', 'typ' => 'i', 'def' => 0, 'name' => '게시글 번호'];
        $arrField[] = ['val' => 'bestFl', 'typ' => 's', 'def' => 'n', 'name' => '베스트 여부'];

        return $arrField;
    }

    // 모아컴즈 : 20220602 : 게시판 컨텐츠 정보
    public static function tableMcBoardContentsInfo()
    {
        $arrField = array();
        $arrField[] = ['val' => 'sno', 'typ' => 'i', 'def' => 0, 'name' => '순번'];
        $arrField[] = ['val' => 'bdSno', 'typ' => 'i', 'def' => 0, 'name' => '게시글 번호'];
        $arrField[] = ['val' => 'ctype', 'typ' => 's', 'def' => null, 'name' => '유형'];
        $arrField[] = ['val' => 'displayFl', 'typ' => 's', 'def' => 'n', 'name' => '노출 여부'];
        $arrField[] = ['val' => 'displayMainPos', 'typ' => 's', 'def' => 'none', 'name' => '메인 노출 위치'];
        $arrField[] = ['val' => 'displayPagePos', 'typ' => 's', 'def' => 'none', 'name' => '페이지 노출 위치'];
        $arrField[] = ['val' => 'displayPageSort', 'typ' => 'i', 'def' => 9999999, 'name' => '페이지 노출 순서'];
        $arrField[] = ['val' => 'copyText', 'typ' => 's', 'def' => '', 'name' => '카피'];
        $arrField[] = ['val' => 'hashtag', 'typ' => 's', 'def' => '', 'name' => '해시태그'];
        $arrField[] = ['val' => 'displayRecommendFl', 'typ' => 's', 'def' => 'n', 'name' => '좋아요 노출 여부'];
        $arrField[] = ['val' => 'displayMemoFl', 'typ' => 's', 'def' => 'n', 'name' => '댓글수 노출 여부'];
        $arrField[] = ['val' => 'displayShareFl', 'typ' => 's', 'def' => 'n', 'name' => '공유하기 노출 여부'];
        $arrField[] = ['val' => 'displayBottomFl', 'typ' => 's', 'def' => 'n', 'name' => '하단 버튼 노출 여부'];
        $arrField[] = ['val' => 'detailTitle', 'typ' => 's', 'def' => '', 'name' => '자세히 보기'];
        $arrField[] = ['val' => 'displayDetailTitleFl', 'typ' => 's', 'def' => 'n', 'name' => '자세히 보기 노출 여부'];
        $arrField[] = ['val' => 'detailLinkPc', 'typ' => 's', 'def' => '', 'name' => '자세히 보기'];
        $arrField[] = ['val' => 'detailLinkMobile', 'typ' => 's', 'def' => '', 'name' => '자세히 보기'];
        $arrField[] = ['val' => 'detailLinkPcTarget', 'typ' => 's', 'def' => '_self', 'name' => '자세히 보기 타겟'];
        $arrField[] = ['val' => 'detailLinkMobileTarget', 'typ' => 's', 'def' => '_self', 'name' => '자세히 보기 타겟'];
        $arrField[] = ['val' => 'bottomLeftInfo', 'typ' => 'j', 'def' => null, 'name' => '하단 좌측 버튼'];
        $arrField[] = ['val' => 'bottomRightInfo', 'typ' => 'j', 'def' => null, 'name' => '하단 우측 버튼'];
        $arrField[] = ['val' => 'writeDt', 'typ' => 's', 'def' => null, 'name' => '작성일'];
        $arrField[] = ['val' => 'subSubjectGroupFl', 'typ' => 's', 'def' => 'n', 'name' => '서브 타이틀 묶음 여부'];
        $arrField[] = ['val' => 'sourceWriter', 'typ' => 's', 'def' => null, 'name' => '글쓴이(출처)'];
        $arrField[] = ['val' => 'sourceNm', 'typ' => 's', 'def' => null, 'name' => '출처명'];

        return $arrField;
    }

    // 모아컴즈 : 20220615 : 인기상품 노출정보
    public static function tableMcMainPopulate()
    {
        $arrField = array();
        $arrField[] = ['val' => 'sno', 'typ' => 'i', 'def' => 0, 'name' => '순번'];
        $arrField[] = ['val' => 'populateSno', 'typ' => 'i', 'def' => 0, 'name' => '인기상품 번호'];
        $arrField[] = ['val' => 'sort', 'typ' => 'i', 'def' => 0, 'name' => '순번'];

        return $arrField;
    }

    // 모아컴즈 : 20220615 : 트렌드 라이브
    public static function tableMcTrendLive()
    {
        $arrField = array();
        $arrField[] = ['val' => 'sno', 'typ' => 'i', 'def' => 0, 'name' => '순번'];
        $arrField[] = ['val' => 'themeNm', 'typ' => 's', 'def' => null, 'name' => '테마명'];
        $arrField[] = ['val' => 'cateCd', 'typ' => 's', 'def' => null, 'name' => '카테고리 코드'];
        $arrField[] = ['val' => 'displayFl', 'typ' => 's', 'def' => 'n', 'name' => '노출여부'];
        $arrField[] = ['val' => 'sort', 'typ' => 'i', 'def' => 0, 'name' => '순번'];

        return $arrField;
    }
}