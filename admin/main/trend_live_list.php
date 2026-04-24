
<form id="frmItem" name="frmItem" action="./trend_live_ps.php" method="post" enctype="multipart/form-data" target="ifrmProcess">
    <input type="hidden" name="mode" value="saveList">
    <div class="page-header js-affix">
        <h3><?=end($naviMenu->location); ?> </h3>
        <div class="btn-group">
            <input type="button" value="등록" class="btn btn-red-line" onclick="goList('../main/trend_live_register.php');" />
            <input type="submit" value="저장" class="btn btn-red" />
        </div>
    </div>

    <div class="table-responsive">
        <table cellpadding="0" cellspacing="0" width="100%" border="0" class="goodsChoice_outlineTable" style="width:100%;" >
            <colgroup>
                <col />
            </colgroup>
            <tr>
                <td valign="top" class="goodsChoice_outlineTd" >
                    <table cellpadding="0" cellpadding="0" width="100%" style="">
                        <tr>
                            <td class="goodsChoice_outlineSort">
                                <table cellpadding="0" cellspacing="0" width="100%" height="30">
                                    <tr>
                                        <td>
                                            <table cellpadding="0" cellspacing="0" width="100%" >
                                                <tr>
                                                    <td width="0"></td>
                                                    <td width="150">
                                                        <div class="btn-group">
                                                            <button type="button" class="btn btn-white btn-icon-bottom js-moverow goodsChoice_downArrowMore" data-direction="bottom">
                                                                맨아래
                                                            </button>
                                                            <button type="button" class="btn btn-white btn-icon-down js-moverow goodsChoice_downArrow" data-direction="down">
                                                                아래
                                                            </button>
                                                            <button type="button" class="btn btn-white btn-icon-up js-moverow goodsChoice_upArrow" data-direction="up">
                                                                위
                                                            </button>

                                                            <button type="button" class="btn btn-white btn-icon-top js-moverow goodsChoice_upArrowMore" data-direction="top">
                                                                맨위
                                                            </button>
                                                        </div>

                                                    </td>
                                                    <td width="180">선택한 상품을 <input type="text" name="goodsChoice_sortText" class="goodsChoice_sortText" data-page="true" /> 번 위치로
                                                    </td>
                                                    <td width="30"><input type="button" value="이동" class="btn btn-black goodsChoice_cate_moveBtn"></td>
                                                    <td>&nbsp;</td>
                                                </tr>
                                            </table>

                                        </td>
                                        <td style="float:right">
                                            <div class="pull-right form-inline">

                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td valign="top" class="goodsChoice_registeredTdArea" style="width:100%">
                                <div id="goodsChoice_registerdOutlineDiv" style="width:100%">
                                    <input type="hidden" name="startNum" value="1">
                                    <table cellpadding="0" cellpadding="0" width="100%" id="tbl_add_goods_result" class="table table-cols" style="border-top:none; width:100%;" data-result="self">
                                        <thead>
                                        <tr id="goodsRegisteredTrArea">
                                            <th class="width3p center"><input type="checkbox" id="allCheck" value="y" onclick="check_toggle(this.id,'sno');"/></th>
                                            <th class="width3p center">우선순위</th>
                                            <th class="width3p center">번호</th>
                                            <th class="width5p center">노출상태</th>
                                            <th class="center">테마명</th>
                                            <th class="width20p center">카테고리</th>
                                            <th class="width7p center">등록일/수정일</th>
                                            <th class="width5p center">삭제</th>
                                            <th class="width5p center">수정</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php
                                        if ($data) {
                                            $arrDisplay = array('' => '노출안함', 'y' => '노출함', 'n' => '노출안함');

                                            foreach ($data as $key => $val) {
                                                $index = ($key+1)+(($page->page['now']-1)*$page->page['list']);
                                                ?>
                                                <tr class="coupon-data">
                                                    <td class="center">
                                                        <input type="hidden" name="sort[]" value="<?=$val['sort']?>">
                                                        <input type="hidden" name="sno[]" value="<?=$val['sno']?>" />
                                                        <input type="checkbox" name="chkSno[]" value="<?=$val['sno']?>" />
                                                    <td class="center idx" data='<?=$index?>'><?=$index?></td>
                                                    <td class="center"><?=$val['sno']?></td>
                                                    <td class="center">
                                                        <a href="#" class="btn btn-sm btn-white btn-display-toggle" data-sno="<?=$val['sno']?>"><?=$arrDisplay[$val['displayFl']]; ?></a>
                                                    </td>
                                                    <td class="width-2xs center"><?=$val['themeNm']; ?></td>
                                                    <td><?=$cate->getCategoryPosition($val['cateCd'],0,' &gt; ',false,false); ?></td>
                                                    <td class="center lmenu">
                                                        <?=gd_date_format('Y-m-d', $val['regDt']); ?><br />
                                                        <?=gd_date_format('Y-m-d', $val['modDt']); ?>
                                                    </td>
                                                    <td class="center">
                                                        <a href="#" class="btn btn-sm btn-white btn-remove" data-sno="<?=$val['sno']?>">삭제</a>
                                                    </td>
                                                    <td class="center">
                                                        <a href="/main/trend_live_register.php?sno=<?=$val['sno']?>" class="btn btn-sm btn-white btn-choice">수정</a>
                                                    </td>
                                                </tr>
                                                <?php
                                            }
                                        } else {
                                            ?>
                                            <tr id="tbl_add_goods_tr_none"><td colspan="10" class="no-data">등록된 항목이 없습니다.</td></tr>
                                            <?php
                                        }
                                        ?>
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                        <tr><td class="goodsChoice_outlineSort">
                                <table cellpadding="0" cellspacing="0" width="100%" height="30">
                                    <tr>
                                        <td>

                                            <table cellpadding="0" cellspacing="0" width="100%">
                                                <tr>
                                                    <td width="0"></td>
                                                    <td width="150">
                                                        <div class="btn-group">
                                                            <button type="button" class="btn btn-white btn-icon-bottom js-moverow goodsChoice_downArrowMore" data-direction="bottom">
                                                                맨아래
                                                            </button>
                                                            <button type="button" class="btn btn-white btn-icon-down js-moverow goodsChoice_downArrow" data-direction="down">
                                                                아래
                                                            </button>
                                                            <button type="button" class="btn btn-white btn-icon-up js-moverow goodsChoice_upArrow" data-direction="up">
                                                                위
                                                            </button>

                                                            <button type="button" class="btn btn-white btn-icon-top js-moverow goodsChoice_upArrowMore" data-direction="top">
                                                                맨위
                                                            </button>
                                                        </div>

                                                    </td>
                                                    <td width="180">선택한 상품을 <input type="text" name="goodsChoice_sortText" class="goodsChoice_sortText" data-page="true"/> 번 위치로
                                                    </td>
                                                    <td width="30"><input type="button" value="이동" class="btn btn-black goodsChoice_moveBtn"></td>
                                                    <td>&nbsp;</td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </td>
                <!-- 등록상품 리스트-->
            </tr>
        </table>
    </div>
</form>

<link type="text/css" href="/admin/gd_share/css/goodsChoiceStyle.css" rel="stylesheet">
<style>
    .add_goods_fix{background:#E8E8E8;}
    .goodsChoice_outlineTable .goodsChoice_registeredTdArea #goodsChoice_registerdOutlineDiv {
        min-height:590px;
        overflow-y:auto;
    }
    .help{transform: translate(0px, -25px); display: block; font-size:12px;}
</style>

<script type="text/javascript">
    <!--
    /**
     * 폼 체크
     */
    $(document).ready(function () {

        $('select[name=\'pageNum\'], select[name=\'viewType\']').change(function () {

            var pageNum = $('select[name=\'pageNum\']').val();

            $('input[name=\'pageNum\']').val(pageNum);
            $('#frmSearchCouponMatchingPriority').submit();
        });


        $(document).on("click", "#tbl_add_goods_result tbody tr", function(e){
            if(e.target.type != 'checkbox') {
                if ($(this).find("input[name='itemGoodsNo[]']").is(":checked")) {
                    $(this).find("input[name='itemGoodsNo[]']").prop("checked", false);
                    $(this).css('background-color', '');
                } else {
                    $(this).find("input[name='itemGoodsNo[]']").prop("checked", true);
                    $(this).css('background-color', '#f7f7f7');
                }
            }
        })

        $('.goodsChoice_downArrowMore').click(function(){

            if($('[name="chkSno[]"]:checked').length==0){
                alert('이동할 항목을 선택해 주세요.');
                return;
            }

            end = $('#tbl_add_goods_result > tbody > tr').length;
            chgSort(end);

        });

        $('.goodsChoice_downArrow').click(function(){

            if($('[name="chkSno[]"]:checked').length==0){
                alert('이동할 항목을 선택해 주세요.');
                return;
            }

            start = Array();
            tmpTr = Array();
            trMax = $('#tbl_add_goods_result > tbody > tr').length;

            if($('#tbl_add_goods_result > tbody > tr:last-child [name="chkSno[]"]').is(":checked")){
                return false;
            }

            $('#tbl_add_goods_result > tbody > tr').each(function(i,e){
                if($(this).find('[name="chkSno[]"]').is(":checked")){

                    start.push($(this));

                    cloneTr = $(this).clone();
                    cloneTr.find('[name="chkSno[]"]').attr('checked',true);
                    tmpTr.push("<tr>"+cloneTr.html()+"</tr>");

                    if(!$(this).next().find('[name="chkSno[]"]').is(":checked")){
                        $(this).next().after(tmpTr.join(''));
                        tmpTr = Array();
                    }

                }else{
                    if(tmpTr.length>0 || trMax==(i+1)){
                        $(this).after(tmpTr.join(''));
                        tmpTr = Array();
                    }
                }
            });

            $(start).each(function(i,e){
                $(e).remove();
            });

            chgPrint();

        });
        t = 0;
        $('.goodsChoice_upArrow').click(function(){

            if($('[name="chkSno[]"]:checked').length==0){
                alert('이동할 항목을 선택해 주세요.');
                return;
            }

            start = Array();
            tmpTr = Array();
            chkCnt = $('[name="chkSno[]"]:checked').length;

            if($('#tbl_add_goods_result > tbody > tr:first-child [name="chkSno[]"]').is(":checked")){
                return false;
            }

            j=0;
            for(i=$('#tbl_add_goods_result > tbody > tr').length; i>0; i--){

                thisTr = $('#tbl_add_goods_result > tbody > tr:nth-child('+(i+j)+')');

                if($(thisTr).find('[name="chkSno[]"]').is(":checked")){

                    start.push($(thisTr));

                    cloneTr = $(thisTr).clone();
                    cloneTr.find('[name="chkSno[]"]').attr('checked',false).attr('tmp-data','checked');

                    tmpTr.push("<tr class='tmp'>"+cloneTr.html()+"</tr>");

                    if(!$(thisTr).prev().find('[name="chkSno[]"]').is(":checked")){
                        $(thisTr).prev().before(tmpTr.reverse().join(''));
                        tmpTr = Array();
                        j = (tmpTr.length -1);
                    }

                }else{
                    if(tmpTr.length>0 || (i+1)==1){
                        $(thisTr).before(tmpTr.reverse().join(''));
                        tmpTr = Array();
                    }
                }

            }

            $(start).each(function(i,e){
                $(e).remove();
            });

            $('[name="chkSno[]"]').each(function(i,e){
                if($(this).attr('tmp-data')=='checked'){
                    $(this).attr('checked',true);
                    $(this).removeAttr('tmp-data');
                }
            });

            chgPrint();
            t = t + 1;
        });

        $('.goodsChoice_upArrowMore').click(function(){

            if($('[name="chkSno[]"]:checked').length==0){
                alert('이동할 항목을 선택해 주세요.');
                return;
            }

            end = 1;
            chgSort(end);

        });

        $('.goodsChoice_cate_moveBtn').click(function(){

            if($('.goodsChoice_sortText').val()==""){
                alert('이동할 위치를 입력해 주세요.');
                return;
            }

            if($('[name="chkSno[]"]:checked').length==0){
                alert('이동할 항목을 선택해 주세요.');
                return;
            }

            end = $('.goodsChoice_sortText').val()*1;
            chgSort(end);

        });

    });

    function chgSort(end){

        start = Array();
        tmpTr = Array();
        trMax = $('#tbl_add_goods_result > tbody > tr').length;
        d = 0;

        $('[name="chkSno[]"]:checked').each(function(){
            idx = $('#tbl_add_goods_result > tbody > tr').index($(this).closest('tr'))+1;
            start.push($(this).closest('tr'));

            cloneTr = $(this).closest('tr').clone();
            cloneTr.find('[name="chkSno[]"]').attr('checked',true);

            tmpTr.push("<tr>"+cloneTr.html()+"</tr>");

            if(idx < end){
                d = d + 1;
            }
        });

        if(d==0){
            $('#tbl_add_goods_result > tbody > tr:nth-child('+end+')').before(tmpTr.join(''));
        }else if(d>0){

            target = (end+(d-1));

            if( target > trMax){
                target = trMax;
            }

            $('#tbl_add_goods_result > tbody > tr:nth-child('+target+')').after(tmpTr.join(''));
        }

        $(start).each(function(i,e){
            $(this).remove();
        });

        chgPrint();
    }

    function chgPrint(){
        j = $("[name='startNum']").val()*1;
        $('#tbl_add_goods_result > tbody > tr').each(function(i,e){
            $(this).find('td:nth-child(2)').empty().append($(this).find('td:nth-child(2)').attr('data'));
            if($(this).find('td:nth-child(2)').attr('data') != (i+j)){
                $(this).find('td:nth-child(1) [name="sort[]"]').val((i+j));
                $(this).find('td:nth-child(2)').append(' → <span class="text-danger">'+(i+j)+'</span>');
            }
        });
    }

    function form_process() {
        $('[name="chkSno[]"]').attr('checked',true);
        var formName = $('#frmSort');
        formName.submit();
    }
    //-->
</script>

<script>
    $(function()
    {
        $('.btn-remove').on('click', function()
        {
            if(confirm('선택한 항목을 삭제하시겠습니까?')) {
                $.post('./trend_live_ps.php', {'mode' : 'remove', 'sno' : $(this).data('sno')}, function (data) {
                    if(data.result == true) {
                        document.location.reload();
                    }
                    else {
                        alert('삭제하지 못했습니다.');
                    }
                });
            }
        });

        $('.btn-display-toggle').on('click', function()
        {
            $.post('./trend_live_ps.php', {'mode' : 'displayToggle', 'sno' : $(this).data('sno')}, function (data) {
                if(data.result) {
                    $('.btn-display-toggle[data-sno="'+data.sno+'"]').html(data.displayFl == 'y' ? '노출함' : '노출안함');
                }
            });
        });
    });
</script>

