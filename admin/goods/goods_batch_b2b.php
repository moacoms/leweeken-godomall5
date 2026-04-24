<div class="page-header js-affix">
	<h3><?=end($naviMenu->location); ?> </h3>
    <div class="btn-group">
        <input type="button" value="저장" class="btn btn-red" id="batchSubmit"/>
    </div>
</div>

<?php include($goodsSearchFrm); ?>

<form id="frmBatchB2b" name="frmBatchB2b" action="./goods_ps.php"  target="ifrmProcess" method="post">
<input type="hidden" name="mode" value="batch_b2b" />
<input type="hidden" name="modDtUse" value="" />

	<?php
    //기존
    foreach ($batchAll as $key => $val) {
        //echo '<input type="hidden" name="queryAll['.$key.']" value="'.$val.'" />'.chr(10);
    }
    // 모아컴즈 HD : 20240806 : 고도몰 변경으로 소스 추가
    echo '<input type="hidden" name="totalSearchGoodsNoList" value="' . $totalSearchGoodsNoList . '" />';

    ?>
<div class="goods-list">
    <div class="table-responsive">
        <table class="table table-rows table-fixed">
            <thead>
            <tr>
                <th class="width-2xs center"><input type="checkbox" class="js-checkall" data-target-name="arrGoodsNo[]"></th>
                <th class="width-2xs center">번호</th>
                <th class="width-xs center">상품코드</th>
                <th class="width-xs">이미지</th>
                <th class="width-lg center">상품명</th>
                <th class="width-xs center">공급사</th>
                <th class="width-xs center">브랜드</th>
                <th class="width-xs center">노출상태</th>
                <th class="width-xs center">판매상태</th>
                <th class="width-xs center">품절여부</th>
                <th class="width-xs center">재고</th>
                <th class="width-md center">판매가</th>
                <th class="width-md center">마일리지</th>
                <th class="width-xs center">상품할인</th>
            </tr>
            </thead>
            <tbody>
            <?php
            if (gd_isset($data) && count($data) > 0 ) {
                $arrGoodsDisplay = ['y' => '노출함', 'n' => '노출안함'];
                $arrGoodsSell = ['y' => '판매함', 'n' => '판매안함'];
                $goodsConfig = (gd_policy('goods.display')); //상품  설정 config 불러오기
                $goodsConfig['goodsModDtTypeAll'] = gd_isset($goodsConfig['goodsModDtTypeAll'], 'y');
                $goodsConfig['goodsModDtFl'] = gd_isset($goodsConfig['goodsModDtFl'], 'n');
                foreach ($data as $key => $val) {
                    $goodsDiscount = '사용안함';
                    if ($val['goodsDiscountFl'] == 'y' || $val['goodsBenefitSetFl'] == 'y') {
                        if (gd_isset($val['goodsDiscountGroup'], 'all') == 'all') {
                            $goodsDiscount = '사용함<br />(전체회원)';
                        } else if (gd_isset($val['goodsDiscountGroup'], 'all') == 'member') {
                            $goodsDiscount = '사용함<br />(회원전용)';
                        } else if (gd_isset($val['goodsDiscountGroup'], 'all') == 'group') {
                            $goodsDiscount = '사용함<br />(특정회원등급)';
                        }
                    }


                    if ($val['mileageFl'] == 'g') {
                        if ($val['mileageGoodsUnit'] == 'mileage') $mileageGoods = gd_money_format($val['mileageGoods']) . $conf['mileageBasic']['unit'];
                        else $mileageGoods = (int)$val['mileageGoods'] . '%';
                    } else $mileageGoods = $conf['mileage']['goods'] . '%';


                    list($totalStock,$stockText) = gd_is_goods_state($val['stockFl'],$val['totalStock'],$val['soldOutFl']);


                    ?>
                    <tr>
                        <td class="center number">
                            <input type="checkbox" name="arrGoodsNo[]" value="<?=$val['goodsNo']; ?>"/>
                        </td>
                        <td class="center"><?=number_format($page->idx--); ?></td>
                        <td class="center number"><?=$val['goodsNo']; ?></td>
                        <td class="center">
                            <div class="width-2xs">
                                <?=gd_html_goods_image($val['goodsNo'], $val['imageName'], $val['imagePath'], $val['imageStorage'], 40, $val['goodsNm'], '_blank'); ?>
                            </div>
                        </td>
                        <td>
                            <a href="./goods_register.php?goodsNo=<?=$val['goodsNo']; ?>" target="_blank"><span class="emphasis_text"><?=$val['goodsNm']; ?></span></a>

                        </td>
                        <td class="center"><?= $val['scmNm'] ?></td>
                        <td class="center"><?= $val['brandNm'] ?></td>
                        <td class="center lmenu"><?=$arrGoodsDisplay[$val['goodsDisplayFl']]; ?></td>
                        <td class="center lmenu"><?=$arrGoodsSell[$val['goodsSellFl']]; ?></td>
                        <td class="center lmenu"><?=$stockText?></td>
                        <td class="center lmenu"><?=$totalStock?></td>
                        <td class="center number">
                            <div class="form-inline"><?=gd_currency_symbol(); ?><?=gd_money_format($val['goodsPrice']); ?><?=gd_currency_string(); ?></div>
                        </td>
                        <td class="center"><?= $mileageGoods ?></td>
                        <td class="center"><?= $goodsDiscount ?></td>
                    </tr>


                    <?php
                }
            }  else {

                ?>
                <tr><td class="no-data" colspan="11">검색된 정보가 없습니다.</td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <div class="center"><?=$page->getPage('#');?></div>
</div>
<div class="mgt10"></div>
<div>
    <label class="checkbox-inline"><input type="checkbox" id="batchAll" name="batchAll" value="y" /> 검색된 상품 전체(<?=number_format($page->recode['total']);?>개 상품)를 수정합니다.</label>
    <p class="notice-danger mgt5">상품수가 많은 경우 비권장합니다. 가능하면 한 페이지씩 선택하여 수정하세요.</p>

	<table class="table table-cols">
	<colgroup><col class="width-md" /><col /></colgroup>
    <tr>
        <th>B2B 버튼 제목</th>
        <td colspan="3">
            <label>
                <div class="form-inline">
                    <input type="text" name="b2b_name" value="" class="form-control width-2xl"/>
                </div>
            </label>
        </td>
    </tr>
    <tr>
        <th>B2B 템플릿</th>
        <td>
            <label><input name="b2b_type" id="b2b_type_0" type="radio" value="0">템플릿없음</label>
            <label><input name="b2b_type" id="b2b_type_1" type="radio" value="1">B2B 1</label>
            <label><input name="b2b_type" id="b2b_type_2" type="radio" value="2">B2B 2</label>
            <label><input name="b2b_type" id="b2b_type_3" type="radio" value="3">B2B 3</label>
            <label><input name="b2b_type" id="b2b_type_4" type="radio" value="4">B2B 4</label>
            <label><input name="b2b_type" id="b2b_type_5" type="radio" value="5">B2B 5</label>
            <label><input name="b2b_type" id="b2b_type_6" type="radio" value="6">B2B 6</label>
            <label><input name="b2b_type" id="b2b_type_7" type="radio" value="7">B2B 7</label>
            <label><input name="b2b_type" id="b2b_type_8" type="radio" value="7">B2B 8</label>
            <label><input name="b2b_type" id="b2b_type_9" type="radio" value="7">B2B 9</label>
            <label><input name="b2b_type" id="b2b_type_10" type="radio" value="7">B2B 10</label>
        </td>
    </tr>


	</table>


</div>
</form>

<script type="text/javascript">
// 모아컴즈 HD : 20220628 : B2b
<!--
$(document).ready(function(){

	$('select[name=\'pageNum\']').change(function () {
		$('#frmSearchGoods').submit();
	});

	$('select[name=\'sort\']').change(function () {
		$('#frmSearchGoods').submit();
	});

    $('#batchAll').click(function() {
        if (<?=$page->recode['total'];?> >= 500 && $(this).prop('checked') === true) {
            $('#batchAll').prop('checked', false);
            dialog_confirm('서버 부하 등 안정적인 서비스를 위해서 500개 이상 상품의 일괄 수정은 비권장합니다.<br />검색된 상품 전체를 수정하시겠습니까?', function (result) {
                if (result) {
                    $('#batchAll').prop('checked', true);
                } else {
                    $('#batchAll').prop('checked', false);
                }
            });
        }
    });

    $(document).on('click', '.goods-list .pagination li a', function() {
        $(this).removeAttr('href');
        get_goods_list($(this).data('page'));
    });

    $('select[name=\'unlinkType\']').change(function () {
        $(".js-unlink .form-inline").hide();
        $(".js-unlink .js-unlink-"+$(this).val()).show();
    });

    var categoryRepresent = "";
    $(document).on('click', 'input:radio[name="categoryRepresent"]', function() {
        if ($(this).prop('checked') === true && categoryRepresent == $(this).val()) {
            $(this).prop('checked', false);
            categoryRepresent = "";
        } else {
            categoryRepresent = $(this).val();
        }
    });
});


$( "#batchSubmit" ).click(function() {
    if ($('#batchAll:checked').length == 0) {
        if ($('input[name="arrGoodsNo[]"]:checked').length == 0) {
            $.warnUI('항목 체크', '선택된 항목이 없습니다.');
            return false;
        }
    }

    var b2b_type = $('input[name="b2b_type"]').is(":checked");
    var b2b_name = $('input[name="b2b_name"]').val().trim();
    if(b2b_type === false && b2b_name==""){
        $.warnUI('B2B 템플릿', '변경할 정보가 없습니다.');
        return false;
    }

    $( "#frmBatchB2b").submit();
});



/**
 * 상품리스트 페이징 ajax
 */
function get_goods_list(page) {
    var params = $("#frmSearchGoods").serialize() + '&page=' + page;
    $.ajax({
        method: "get",
        url: '../goods/_batch_link_goods_list.php',
        data: params,
        success: function (data) {
            $('.goods-list').html(data);
        },
        error: function (data) {
            alert(data.message);
        }
    });
}
/**
 * 카테고리 연결하기 Ajax layer
 */
function layer_register(typeStr, mode, isDisabled) {
    var addParam = {
        "mode": mode,
    };

    if (typeStr == 'scm') {
        $('input:radio[name=scmFl]:input[value=y]').prop("checked", true);
    }

    if (!_.isUndefined(isDisabled) && isDisabled == true) {
        addParam.disabled = 'disabled';
    }

    layer_add_info(typeStr,addParam);
}
//-->
</script>



