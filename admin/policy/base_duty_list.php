<div class="page-header js-affix">
    <h3><?php echo end($naviMenu->location); ?>
    </h3>
    <input type="button" value="저장" class="btn btn-red js-save"/>
</div>
<form id="frmSearchBase" method="get">
    <div class="table-title">
        <?php echo end($naviMenu->location); ?>
    </div>

</form>
<form id="frmListBase" method="post">
    <input type="hidden" name="mode" value="duty_save"/>



    <table class="table table-rows" data-toggle="" data-use-row-attr-func="false" data-reorderable-rows="true"
           id="codeListTbl">
        <thead>
        <tr>
            <th class="width-2xs">번호<!--<input type="checkbox" id="selectedAll">--></th>
            <th class="width-sm">정책명</th>
            <th >관부가세</th>
            <th class="width-sm">추가/삭제</th>
        </tr>
        </thead>
        <tbody>
        <?php
        $num = 1;
        if ($data) foreach ($data as $val) {
            $arrUseFl = [
                'y' => '사용',
                'n' => '미사용',
            ];
            $arrBgColor = [
                'y' => '',
                'n' => 'background:#f0f0f0',
            ];
            $checkUseFl = 'y';

            $disabledText = $disabledUse = '';
            if($val['isUpdatableText'] == 'n') $disabledText = 'readonly';
            if($val['isUpdatableUse'] == 'n') $disabledUse = 'disabled';

            ?>
            <tr class="text-center">
                <td class="center"><?php echo $num ?></td>
                <td><input type="text" name="dutynm[]" size="10" value="<?=$val['dutynm']?>" required /></td>
                <td style="text-align: left;">
                    <ul>
                        <li>
                        <select name="dutyType1[]" >
                            <option value="price1" <?php if($val['dutyType1']=='price1') echo 'selected'; ?> >판매가격</option>
                            <option value="price2" <?php if($val['dutyType1']=='price2') echo 'selected'; ?> >소비자가격</option>
                            <option value="price3" <?php if($val['dutyType1']=='price3') echo 'selected'; ?> >매입가격</option>
                            <option value="price4" <?php if($val['dutyType1']=='price4') echo 'selected'; ?> >공급가격</option>
                        </select> 이 <input type="text" name="price1[]" size="10" value="<?=$val['price1']?>" />원 이상인 경우
                        </li>

                    </ul>
                    <ul>
                        <li>
                            <select name="dutyType2[]" >
                                <option value="price1" <?php if($val['dutyType2']=='price1') echo 'selected'; ?> >판매가격</option>
                                <option value="price2" <?php if($val['dutyType2']=='price2') echo 'selected'; ?> >소비자가격</option>
                                <option value="price3" <?php if($val['dutyType2']=='price3') echo 'selected'; ?> >매입가격</option>
                                <option value="price4" <?php if($val['dutyType2']=='price4') echo 'selected'; ?> >공급가격</option>
                            </select> 의 <input type="text" name="percent[]" size="10" value="<?=$val['percent']?>" />%를 관부가세로 설정
                        </li>
                    </ul>
                </td>
                <td>
                    <?php if ($num == 1) {
                        echo '<button type="button" class="btn btn-sm btn-white btn-icon-plus js-code-add" />추가</button>';
                    } else {
                        echo '<button type="button" data-sno="' . $val['sno'] . '" class="btn btn-sm btn-white btn-icon-minus js-code-delete" />삭제</button>';
                    }
                    ?></td>
            </tr>



            <?php
            $num++;
        } ?>
        </tbody>
    </table>

</form>

<div>&nbsp;</div>

<div id="codeDetail" class="display-none"></div>
<script type="text/javascript">
    <!--
    $(document).ready(function () {
        var num = <?=$num?>;
        var delCount = 0;

        // 폼체크
        $('#frmListBase').validate({
            submitHandler: function (form) {
                form.action = './duty_ps.php';
                form.target = "ifrmProcess";
                form.submit();
            },

            rules: {
                "dutynm[]": "required"
            },
            messages: {
                "dutynm[]": "정책명을 입력하세요.",
            }

        });

        $('.js-save').on('click', function () {
            var check = [];
            var $totalCount = <?=count($data)?>;
            var $count = $('input[name="dutynm[]"]').length;
            var nullCount = 0;
            $('input[name="dutynm[]"]').each(function () {
                if ($(this).val() == '') {
                    nullCount++;
                }
                if ($.inArray($(this).val(), check) == -1) {  //result 에서 값을 찾는다.  //값이 없을경우(-1)
                    check.push($(this).val());
                }
            });

            if (nullCount > 0) {
                alert("정책명을 입력하세요.");
                return false;
            }

            if ($count != check.length) {
                alert('동일한 정책명은 사용할 수 없습니다. 다른 정책 명을 사용하세요.');
                return false;
            }

            $('#frmListBase').submit();

        });

        // 테이블 ROW 삭제 처리
        $(document).on('click', '.js-code-delete', function () {

            var target = $(this).closest('tr');
            target.remove();
            delCount++;

        });

        // 테이블 ROW 추가 처리
        $('.js-code-add').click(function (e) {
            var compiled = _.template($('#moveRowTemplate').html());
            $('#codeListTbl tbody').append(compiled({num: num}));
            num++;
        });
    });
    //-->
</script>
<script id="moveRowTemplate" type="text/html">
    <tr class="text-center">
        <td class="center"><%=num%></td>
        <td><input type="text" name="dutynm[]" size="10" value="" required /></td>
        <td style="text-align: left;">
            <ul>
                <li>
                    <select name="dutyType1[]" >
                        <option value="price1" >판매가격</option>
                        <option value="price2" >소비자가격</option>
                        <option value="price3" >매입가격</option>
                        <option value="price4" >공급가격</option>
                    </select> 이 <input type="text" name="price1[]" size="10" value="<?=$val['price1']?>" />원 이상인 경우
                </li>

            </ul>
            <ul>
                <li>
                    <select name="dutyType2[]" >
                        <option value="price1" >판매가격</option>
                        <option value="price2" >소비자가격</option>
                        <option value="price3" >매입가격</option>
                        <option value="price4" >공급가격</option>
                    </select> 의 <input type="text" name="percent[]" size="10" <?=$val['percent']?> />%를 관부가세로 설정
                </li>
            </ul>
        </td>
        <td>
            <button type="button" class="btn btn-sm btn-white btn-icon-minus js-code-delete">삭제</button>
        </td>
    </tr>
</script>
