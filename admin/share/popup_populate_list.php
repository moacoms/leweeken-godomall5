<div class="page-header js-affix" id="coupon_list_popup_header">
    <h3>인기상품 선택</h3>

</div>

<form id="frmSearch" name="frmSearch" method="get" action="" class="js-form-enter-submit">
    <div class="search-detail-box">
        <table class="table table-cols">
            <tbody>
            <tr>
                <th>인기상품 노출명</th>
                <td colspan="3">
                    <div class="form-inline">
                        <?=gd_select_box('key', 'key', $search['combineSearch'], null, $search['key'], null); ?>
                        <input type="text" name="keyword" value="<?=$search['keyword']; ?>" class="form-control"/>
                    </div>
                </td>
            </tr>
            <tr>
                <th>기간검색</th>
                <td colspan="3">
                    <div class="form-inline">
                        <select name="searchDateFl" class="form-control">
                            <option value="regDt" <?=gd_isset($selected['searchDateFl']['regDt']); ?>>등록일</option>
                            <option value="modDt" <?=gd_isset($selected['searchDateFl']['modDt']); ?>>수정일</option>
                        </select>

                        <div class="input-group js-datepicker">
                            <input type="text" class="form-control width-xs" name="searchDate[]" value="<?=$search['searchDate'][0]; ?>" />
                            <span class="input-group-addon"><span class="btn-icon-calendar"></span></span>
                        </div>
                        ~
                        <div class="input-group js-datepicker">
                            <input type="text" class="form-control width-xs" name="searchDate[]" value="<?=$search['searchDate'][1]; ?>" />
                            <span class="input-group-addon"><span class="btn-icon-calendar"></span></span>
                        </div>
                        <?= gd_search_date($search['searchPeriod'], 'searchDate', true) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <th>순위타입</th>
                <td colspan="3"><select name="searchTypeFl" class="form-control">
                        <option value=""> = 선택 =</option>
                        <option value="sell" <?=gd_isset($selected['searchTypeFl']['sell']); ?>>상품 판매순위 - 판매금액</option>
                        <option value="hit" <?=gd_isset($selected['searchTypeFl']['hit']); ?>>상품 클릭수 순위</option>
                        <option value="sellCnt" <?=gd_isset($selected['searchTypeFl']['sellCnt']); ?>>상품 판매순위 - 판매횟수</option>
                        <option value="view" <?=gd_isset($selected['searchTypeFl']['view']); ?>>상품 조회수 순위</option>
                        <option value="cart" <?=gd_isset($selected['searchTypeFl']['cart']); ?>>장바구니 담기 순위</option>
                        <option value="wishlist" <?=gd_isset($selected['searchTypeFl']['wishlist']); ?>>찜리스트 담기 순위</option>
                        <option value="review" <?=gd_isset($selected['searchTypeFl']['review']); ?>>상품 후기 작성 순위</option>
                        <option value="score" <?=gd_isset($selected['searchTypeFl']['score']); ?>>상품 후기 평점 순위</option>
                    </select></td>
            </tr>
            </tbody>
        </table>
    </div>
    <div class="table-btn">
        <input type="submit" value="검색" class="btn btn-lg btn-black"/>
    </div>
</form>

<form id="frmBannerList" method="get">
    <table class="table table-rows promotion-coupon-list">
        <thead>
        <tr>
            <th class="width-2xs">번호</th>
            <th class="width-md">순위타입</th>
            <th class="width-xs">인기상품노출명</th>
            <th>노출상태</th>
            <th class="width-md">PC 페이지</th>
            <th class="width-md">모바일 페이지</th>
            <th class="width-md">등록일/수정일</th>
            <th class="width-xs">선택</th>

        </tr>
        </thead>
        <tbody>
        <?php
        if (empty($data) === false && is_array($data)) {
            $arrPopulateType = array('sell'=>'상품 판매순위(판매금액)', 'hit'=>'상품 클릭수 순위', 'sellCnt'=>'상품 판매순위(판매횟수)', 'view'=>'상품 조회수 순위', 'cart'=>'장바구니 담기 순위', 'wishlist'=>'찜리스트 담기 순위', 'review'=>'상품 후기 작성 순위', 'score'=>'상품 후기 평점 순위','total'=>'통합 순위');
            $arrPopulateDisplay = array('' => '노출안함', 'y' => '노출함', 'n' => '노출안함');
            $arrPopulateUse = array('' => '사용안함', 'y' => '사용', 'n' => '사용안함');

            foreach ($data as $key => $val) {
                $info = [
                    'sno'=>$val['sno'],
                    'type'=>$arrPopulateType[$val['type']],
                    'populateName'=>$val['populateName'],
                    'displayFl'=>$arrPopulateDisplay[$val['displayFl']],
                    'useFl'=>$arrPopulateUse[$val['useFl']],
                    'mobileUseFl'=>$arrPopulateUse[$val['mobileUseFl']],
                    'date'=>gd_date_format('Y-m-d', $val['regdt']).'<br>'.gd_date_format('Y-m-d', $val['moddt'])
                ];
                ?>
                <tr class="text-center">
                    <td><?= number_format($page->idx--); ?></td>
                    <td class="center number"><?=$arrPopulateType[$val['type']]; ?></td>
                    <td class="width-2xs center"><?=$val['populateName']; ?></td>
                    <td class="center"><?=$arrPopulateDisplay[$val['displayFl']]?></td>
                    <td class="center lmenu"><?=$arrPopulateUse[$val['useFl']]; ?></td>
                    <td class="center lmenu"><?=$arrPopulateUse[$val['mobileUseFl']]; ?></td>
                    <td class="center lmenu">
                        <?=gd_date_format('Y-m-d', $val['regdt']); ?><br />
                        <?=gd_date_format('Y-m-d', $val['moddt']); ?>
                    </td>
                    <td>
                        <a href="#" class="btn btn-sm btn-white btn-choice" data-sno="<?=$val['sno']?>">선택</a>
                        <textarea style="display:none" name="info" data-sno="<?=$val['sno']?>"><?=json_encode($info, JSON_UNESCAPED_UNICODE)?></textarea>
                    </td>
                </tr>
                <?php
            }
        } else {
            ?>
            <tr>
                <td colspan="<?=($isPopup) ? 9 : 11?>" class="no-data">
                    검색된 목록이 없습니다.
                </td>
            </tr>
            <?php
        }
        ?>
        </tbody>
    </table>
</form>

<div class="center"><?= $page->getPage(); ?></div>

<script>
    $(function()
    {
        $('.btn-choice').on('click', function()
        {
            var sno = $(this).data('sno');
            if(sno) {
                if(confirm('선택하신 인기상품을 추가하시겠습니까?')) {
                    var info = $('textarea[name="info"][data-sno="'+$(this).data('sno')+'"]').val();
                    opener.itemApply(JSON.parse(info));
                    //self.close();
                }
            }
        });
    });
</script>