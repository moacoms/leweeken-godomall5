<div class="page-header js-affix">
	<h3><?=end($naviMenu->location); ?> </h3>
    <div class="btn-group">
        <input type="button" value="저장" class="btn btn-red" id="batchSubmit"/>
    </div>
</div>

<?php include($goodsSearchFrm); ?>

<form id="frmBatchAddlong" name="frmBatchAddlong" action="./goods_ps.php"  target="ifrmProcess" method="post">
<input type="hidden" name="mode" value="batch_addlong" />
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

        <td>
            <table class="table table-cols">
                <colgroup>
                    <col class="width-lg"/>
                    <col/>
                </colgroup>
                <tr>
                    <th>추가설명 1</th>
                    <td>
                        <label class="radio-inline"><input type="radio" name="addlongFl" value="1" checked> 선택1</label>
                        <div class="mgt10 mgb10 ">
                            <textarea name="add_longdesc" rows="3" style="width:100%; height:400px;" id="add_longdesc" class="form-control"><?=$data['add_longdesc']; ?></textarea>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>추가설명 2</th>
                    <td>
                        <label class="radio-inline"><input type="radio" name="addlongFl" value="2"> 선택2</label>
                        <div class="mgt10 mgb10 ">
                            <textarea name="add2_longdesc" rows="3" style="width:100%; height:400px;" id="add2_longdesc" class="form-control"><?=$data['add2_longdesc']; ?></textarea>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>추가설명 3</th>
                    <td>
                        <label class="radio-inline"><input type="radio" name="addlongFl" value="3"> 선택3</label>
                        <div class="mgt10 mgb10 ">
                            <textarea name="add3_longdesc" rows="3" style="width:100%; height:400px;" id="add3_longdesc" class="form-control"><?=$data['add3_longdesc']; ?></textarea>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>추가설명 4</th>
                    <td>
                        <label class="radio-inline"><input type="radio" name="addlongFl" value="4"> 선택4</label>
                        <div class="mgt10 mgb10 ">
                            <textarea name="add4_longdesc" rows="3" style="width:100%; height:400px;" id="add4_longdesc" class="form-control"><?=$data['add4_longdesc']; ?></textarea>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>추가설명 5</th>
                    <td>
                        <label class="radio-inline"><input type="radio" name="addlongFl" value="5"> 선택5</label>
                        <div class="mgt10 mgb10 ">
                            <textarea name="add5_longdesc" rows="3" style="width:100%; height:400px;" id="add5_longdesc" class="form-control"><?=$data['add5_longdesc']; ?></textarea>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>추가설명 6</th>
                    <td>
                        <label class="radio-inline"><input type="radio" name="addlongFl" value="6"> 선택6</label>
                        <div class="mgt10 mgb10 ">
                            <textarea name="add6_longdesc" rows="3" style="width:100%; height:400px;" id="add6_longdesc" class="form-control"><?=$data['add6_longdesc']; ?></textarea>
                        </div>
                    </td>
                </tr>
            </table>
		</td>
	</tr>

	</table>


</div>
</form>
<script type="text/javascript" src="<?= PATH_ADMIN_GD_SHARE ?>script/smart/js/service/HuskyEZCreator.js" charset="utf-8"></script>
<script type="text/javascript" src="<?= PATH_ADMIN_GD_SHARE ?>script/smart/js/editorLoad.js" charset="utf-8"></script>
<script type="text/javascript">
// 모아컴즈 HD : 20220628 : 추가정보
<!--
$(document).ready(function(){
    editorLoad('add_longdesc', 'add');
    editorLoad('add2_longdesc', 'add');
    editorLoad('add3_longdesc', 'add');
    editorLoad('add4_longdesc', 'add');
    editorLoad('add5_longdesc', 'add');
    editorLoad('add6_longdesc', 'add');
    setTimeout(function () {
        infoToggleDisplay('direct', 'add_longdesc');
        infoToggleDisplay('direct', 'add2_longdesc');
        infoToggleDisplay('direct', 'add3_longdesc');
        infoToggleDisplay('direct', 'add4_longdesc');
        infoToggleDisplay('direct', 'add5_longdesc');
        infoToggleDisplay('direct', 'add6_longdesc');
    }, 1000);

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

function editorLoad(detailInfo,flag){

    if(flag == 'direct'){
        editorId = detailInfo + 'DirectInput';
    }else if(flag == 'selection'){
        editorId = detailInfo + 'SelectionInput';
    }else if(flag == 'add'){
        editorId = detailInfo;
    }else{
        return;
    }

    nhn.husky.EZCreator.createInIFrame({
        oAppRef: oEditors,
        elPlaceHolder: editorId,
        sSkinURI: "<?=PATH_ADMIN_GD_SHARE?>script/smart/SmartEditor2Skin.html",
        htParams: {
            bUseToolbar: true,
            bUseVerticalResizer: true,
            bUseModeChanger: true,
        },
        fOnAppLoad: function () {

            if (typeof oEditors.getById['detailInfoDeliverySelectionInput'] != 'undefined') {
                oEditors.getById['detailInfoDeliverySelectionInput'].exec("DISABLE_ALL_UI");
                oEditors.getById['detailInfoDeliverySelectionInput'].exec("DISABLE_WYSIWYG");
            }
            if (typeof oEditors.getById['detailInfoASSelectionInput'] != 'undefined') {
                oEditors.getById['detailInfoASSelectionInput'].exec("DISABLE_ALL_UI");
                oEditors.getById['detailInfoASSelectionInput'].exec("DISABLE_WYSIWYG");
            }
            if (typeof oEditors.getById['detailInfoRefundSelectionInput'] != 'undefined') {
                oEditors.getById['detailInfoRefundSelectionInput'].exec("DISABLE_ALL_UI");
                oEditors.getById['detailInfoRefundSelectionInput'].exec("DISABLE_WYSIWYG");
            }
            if (typeof oEditors.getById['detailInfoExchangeSelectionInput'] != 'undefined') {
                oEditors.getById['detailInfoExchangeSelectionInput'].exec("DISABLE_ALL_UI");
                oEditors.getById['detailInfoExchangeSelectionInput'].exec("DISABLE_WYSIWYG");
            }

            infoToggleDisplay(flag,detailInfo);
        },
        fCreator: "createSEditor2"
    });
}

function infoToggleDisplay(flag,editorId){
    if(flag == 'direct'){ //직접입력
        $("#" + editorId + "Direct").show();
        $("#" + editorId + "Selection").hide();
        $("#" + editorId + "Layer").hide();

    }else if(flag == 'selection'){ //선택입력
        $("#" + editorId + "Direct").hide();
        $("#" + editorId + "Selection").show();
        $("#" + editorId + "Layer").show();

    }else{ //사용안함
        $("#" + editorId + "Direct").hide();
        $("#" + editorId + "Selection").hide();
        $("#" + editorId + "Layer").hide();
    }
}

$( "#batchSubmit" ).click(function() {
    if ($('#batchAll:checked').length == 0) {
        if ($('input[name="arrGoodsNo[]"]:checked').length == 0) {
            $.warnUI('항목 체크', '선택된 항목이 없습니다.');
            return false;
        }

    }
    oEditors.getById["add_longdesc"].exec("UPDATE_CONTENTS_FIELD", []);	// 에디터의 내용이 textarea에 적용됩니다.
    oEditors.getById["add2_longdesc"].exec("UPDATE_CONTENTS_FIELD", []);	// 에디터의 내용이 textarea에 적용됩니다.
    oEditors.getById["add3_longdesc"].exec("UPDATE_CONTENTS_FIELD", []);	// 에디터의 내용이 textarea에 적용됩니다.
    oEditors.getById["add4_longdesc"].exec("UPDATE_CONTENTS_FIELD", []);	// 에디터의 내용이 textarea에 적용됩니다.
    oEditors.getById["add5_longdesc"].exec("UPDATE_CONTENTS_FIELD", []);	// 에디터의 내용이 textarea에 적용됩니다.
    oEditors.getById["add6_longdesc"].exec("UPDATE_CONTENTS_FIELD", []);	// 에디터의 내용이 textarea에 적용됩니다.

    if($('textarea[name="add_longdesc"]').val().trim() == "" &&
        $('textarea[name="add_longdesc"]').val().trim() == "" &&
        $('textarea[name="add_longdesc"]').val().trim() == "" &&
        $('textarea[name="add_longdesc"]').val().trim() == "" &&
        $('textarea[name="add_longdesc"]').val().trim() == "" &&
        $('textarea[name="add_longdesc"]').val().trim() == ""){
        $.warnUI('추가정보',"내용이 없습니다.");
        return false;
    }

    $( "#frmBatchAddlong").submit();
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

nhn.husky.EZCreator.createInIFrame({
    oAppRef: oEditors,
    elPlaceHolder: "editor2",
    sSkinURI: "<?=PATH_ADMIN_GD_SHARE?>script/smart/SmartEditor2Skin.html",
    htParams: {
        bUseToolbar: true,				// 툴바 사용 여부 (true:사용/ false:사용하지 않음)
        bUseVerticalResizer: true,		// 입력창 크기 조절바 사용 여부 (true:사용/ false:사용하지 않음)
        bUseModeChanger: true,			// 모드 탭(Editor | HTML | TEXT) 사용 여부 (true:사용/ false:사용하지 않음)
        //aAdditionalFontList : aAdditionalFontSet,		// 추가 글꼴 목록
        fOnBeforeUnload: function () {
            //alert("완료!");
        }
    }, //boolean
    fOnAppLoad: function () {
        //예제 코드
        //oEditors.getById["editor"].exec("PASTE_HTML", ["로딩이 완료된 후에 본문에 삽입되는 text입니다."]);

    },
    fCreator: "createSEditor2"
});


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



