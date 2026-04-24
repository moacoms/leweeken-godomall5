<form id="frmForm" name="frmForm" method="post" action="./trend_live_ps.php" enctype="multipart/form-data" target="ifrmProcess">
    <input type="hidden" name="mode" value="saveData"/>
    <input type="hidden" name="sno" value="<?php echo gd_isset($data['sno']); ?>"/>

    <div class="page-header js-affix">
        <h3><?php echo end($naviMenu->location); ?></h3>
        <div class="btn-group">
            <input type="button" value="목록" class="btn btn-white btn-icon-list" onclick="goList('/main/trend_live_list.php');" />
            <input type="submit" value="저장" class="btn btn-red" />
        </div>
    </div>

    <table class="table table-cols">
        <colgroup>
            <col class="width-md"/>
            <col/>
        </colgroup>
        <tr>
            <th class="require">노출 여부</th>
            <td class="form-inline">
                <label class="radio-inline"><input type="radio" name="displayFl" value="y" <?php echo gd_isset($checked['displayFl']['y']); ?> />노출</label>
                <label class="radio-inline"><input type="radio" name="displayFl" value="n" <?php echo gd_isset($checked['displayFl']['n']); ?> />미노출</label>
            </td>
        </tr>
        <tr>
            <th class="require">테마명</th>
            <td class="form-inline">
                <input type="text" name="themeNm" value="<?php echo gd_htmlspecialchars_decode($data['themeNm']); ?>" maxlength="50" class="form-control js-maxlength width-2xl"/>
            </td>
        </tr>
        <tr>
            <th>카테고리</th>
            <td class="form-inline">
                <select class="category" data-num="0" name="category[]" class="form-control">
                    <option value="">= 카테고리 선택 =</option>
                </select>
                <select class="category" data-num="1" name="category[]" class="form-control">
                    <option value="">= 카테고리 선택 =</option>
                </select>
                <select class="category" data-num="2" name="category[]" class="form-control">
                    <option value="">= 카테고리 선택 =</option>
                </select>
                <select class="category" data-num="3" name="category[]" class="form-control">
                    <option value="">= 카테고리 선택 =</option>
                </select>
            </td>
        </tr>
    </table>
</form>

<script>
    function getCategoryList(num, category, select)
    {
        $.post('./trend_live_ps.php', {'mode' : 'getCategoryList', 'category' : category}, function (data) {
            if(data.result == true) {
                for(var i in data.list) {
                    $('select.category[data-num="'+num+'"]').append('<option value="'+data.list[i].cateCd+'" '+(select == data.list[i].cateCd ? 'selected' : '')+'>'+data.list[i].cateNm+'('+data.list[i].cateCnt+')</option>');
                }
            }
        });

        // 선택 뎁스의 바로 아래 뎁스는 활성화처리 함
        $('select.category[data-num="'+num+'"]').attr('disabled', false);
    }

    $(function()
    {
        $('select.category').on('change', function()
        {
            var num = $(this).data('num');
            // 선택한 카테고리 뎁스의 하위 뎁스 옵션 초기화
            for(var i=(num+1);i<4;i++) {
                $('select.category[data-num="'+i+'"]').html('<option value="">= 카테고리 선택 =</option>');
                $('select.category[data-num="'+(i+1)+'"]').attr('disabled', true);
            }
            getCategoryList((num+1), $(this).val());
        });
        $('select.category').attr('disabled', true);


        <?php
        if($data['cateCd']) {
            for($i=0;$i<(strlen($data['cateCd'])/3);$i++) {
                $cateCd = substr($data['cateCd'], 0,($i+1)*3);
                echo "getCategoryList(".($i).", '".substr($data['cateCd'], 0,($i)*3)."', '".substr($data['cateCd'], 0,($i+1)*3)."');";
            }
        }
        else {
            echo "getCategoryList(0, '');";
        }
        ?>
    });
</script>

