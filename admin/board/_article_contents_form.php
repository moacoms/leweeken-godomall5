<?php
use Component\Moacoms\McBoardContents;
?>
<script type="text/javascript">
    var bdId = '<?=$bdWrite['cfg']['bdId']?>';

    $(document).ready(function () {
        var bdId = '<?=$req['bdId']?>';
        var bdSecretFl = '<?=$bdWrite['cfg']['bdSecretFl']?>';
        var mode = '<?=$mode?>';
        var flag = true;

        $('#frmWrite').find('[name=queryString]').val(getUrlVars());
        $('select[name=bdId]').bind('change', function () {
            var flag = true;
            $('#board-table').find('input[type=text]').each(function (index, item) {
                if ($(item).val() != '') {
                    flag = false;
                    return false;
                }
            })

            if(flag){
                var editorcontent = oEditors.getById['editor'].getIR();	// 에디터의 내용 가져오기.
                editorcontent = editorcontent.replace(/<(?!img).*?>/ig, '').replace('&nbsp;', '');
                flag = editorcontent.length < 1 ;
            }

            if (flag === false) {
                dialog_confirm('게시판 변경 시 입력된 정보가 초기화됩니다. <br> 변경하시겠습니까?', function (result) {
                    if (result) {
                        location.href = 'article_write.php?bdId=' + $('select[name=bdId]').val();
                    }
                    else {
                        $('select[name=bdId]').val(bdId);
                    }
                });
            }
            else {
                location.href = 'article_write.php?bdId=' + $('select[name=bdId]').val();
            }
        })

        $('body').on('click', '.js-select-remove', function () {
            $(this).closest('tr').remove();
        })

        $('body').on('click', '.addUploadBtn', function () {
            var uploadBoxCount = $('#uploadBox').find('input[name="upfiles[]"]').length;
            if (uploadBoxCount >= 10) {
                alert("업로드는 최대 10개만 지원합니다");
                return;
            }

            var addUploadBox = _.template(
                $("script.template").html()
            );
            $(this).closest('ul').append(addUploadBox);
            init_file_style();
        });

        $('body').on('click', '.minusUploadBtn', function () {
            index = $(this).prevAll('input:file').attr('index'); //$('.file-upload button.uploadremove').index(target)+1;
            $("input[name='uploadFileNm[" + index + "]']").remove();
            $("input[name='saveFileNm[" + index + "]']").remove();
            $(this).closest('li').remove();
        })

        $('.js-add-goods').bind('click', function () {
            window.open('/share/popup_goods.php?checkType=radio', 'popup_goods_select', 'width=650, height=850, scrollbars=no');
        })

        $('.js-add-order').bind('click', function () {
            window.open('/share/popup_order.php?checkType=radio', 'popup_order_select', 'width=900, height=850, scrollbars=no');
        })

        $('input[name=isMove]').bind('change', function () {
            $('select[name=moveBdId]').attr('disabled', true);
            if ($(this).is(':checked')) {
                $('select[name=moveBdId]').attr('disabled', false);
            }
        });

        $("input[name=isMove]").trigger('change');

        $.validator.addMethod("checkEventDate", function (value) {
            var startDateTime = $('input[name="eventStart"]').val();
            var endDateTime = value;

            var startDate = new Date(startDateTime.replace(' ', 'T'));
            var endDate = new Date(endDateTime.replace(' ', 'T'));

            return endDate > startDate ? true : false;
        }, "종료일이 시작일보다 빠를수 없습니다.");

        $("#frmWrite").validate({
            submitHandler: function (form) {
                if($(form).find('[name=uploadType]').val() == 'ajax') {
                    $('input:file').prop('disabled', true);
                }
                oEditors.getById["editor"].exec("UPDATE_CONTENTS_FIELD", []);	// 에디터의 내용이 textarea에 적용됩니다.
                form.target = 'ifrmProcess';
                form.submit();
            },
            // onclick: false, // <-- add this option
            rules: {
                bdId: 'required',
                subject: 'required',
                // contents: {
                //     required: function (textarea) {
                //         var editorcontent = oEditors.getById[textarea.id].getIR();	// 에디터의 내용 가져오기.
                //         editorcontent = editorcontent.replace(/<(?!img).*?>/ig, '').replace('&nbsp;', '');
                //         return editorcontent.length === 0;
                //     }
                // },
                eventStart: 'required',
                eventEnd: {
                    required: true,
                    checkEventDate: true,
                },
            },
            messages: {
                bdId: {
                    required: '게시판 아이디를 선택해주세요.'
                },
                subject: {
                    required: '제목을 입력해주세요.'
                },
                contents: {
                    required: '내용을 입력해주세요'
                },
                eventStart: {
                    required: '이벤트 기간을 입력해주세요'
                },
                eventEnd: {
                    required: '이벤트 기간을 입력해주세요'
                }
            }
        });

        $(document).on("change", "input:file", function () {
            //ajax업로드 처리
            var thisObj = $(this);
            var uploadImages = [];
            var name = this.name;
            var idx = $('input[name="' + name + '"]').index(this);
            gdAjaxUpload.upload(
                {
                    formObj: $("#frmWrite"),
                    thisObj: thisObj,
                    actionUrl: '../board/article_ps.php',
                    params: {bdId: $('[name=bdId]').val(), 'mode': 'ajaxUpload'},
                    onbeforeunload: function () {
                        if (uploadImages.length == 0) {
                            return false;
                        }
                        $.ajax({
                            method: "POST",
                            url: "../board/article_ps.php",
                            async: false,
                            data: {mode: 'deleteGarbageImage', bdId: $('[name=bdId]').val(), deleteImage: uploadImages.join('^|^')},
                            cache: false,
                        }).success(function (data) {
                        }).error(function (e) {
                        });
                    },
                    successAfter: function (data) {
                        thisObj.attr('index',data.index);
                        uploadImages.push(data.saveFileNm);
                    },
                    failAfter : function(data) {
                        if (data.result == 'fail' && name == 'upfiles[]') {
                            $('input[name="' + name + '"]').eq(idx).val('');
                        }
                    }
                }
            )
        });

        $('#bdTemplateSno').change(function(){
            if($(this).val() == '' || $(this).val() == 0){
                return false;
            }

            var editorcontent = oEditors.getById['editor'].getIR();	// 에디터의 내용 가져오기.
            editorcontent = editorcontent.replace(/<[^>]*>/gi, '').replace('&nbsp;', '');
            if (editorcontent.length > 0) {
                if (!confirm('본문이 삭제되고 게시글양식 내용이 삽입됩니다. 진행하시겠습니까?')) {
                    return false;
                }
            }

            $.ajax({
                method: "POST",
                url: "./template_ps.php",
                data: {mode : 'getData',sno : $(this).val()},
                dataType: 'json'
            }).success(function (result) {
                console.log(result);
                var contents = result['contents'];
                oEditors.getById["editor"].exec("SET_CONTENTS", [contents]);
            }).error(function (e) {
                alert(e.responseText);
            });
        })

        $('.js-template-register').bind('click',function(){
            window.open('template_write.php?mode=popup&templateType=admin','template','width=850,height=600');
        })


        $('#w_isNotice').on('click', function(){
            if(mode != '답변'){
                if(bdSecretFl == 3) {
                    if ($(this).is(':checked')) {
                        $('#w_isSecret').prop('disabled', false);
                        $('#w_isSecret').prop('checked', false);
                        $('input[name=\'isSecret\']').prop('value', 'n');
                    } else {
                        $('#w_isSecret').prop('checked', true);
                        $('input[name=\'isSecret\']').prop('value', 'y');
                        $('#w_isSecret').prop('disabled', true);
                    }
                }
            }
        })

        $('#w_isSecret').on('change', function(){
            if ($(this).is(':checked')) {
                $(this).prop('value', 'y');
                $('input[name=\'isSecret\']').prop('value', 'y');
            } else {
                $(this).prop('value', 'n');
                $('input[name=\'isSecret\']').prop('value', 'n');
            }
        })
    });
</script>
<script type="text/template" class="template">
    <li class="form-inline mgb5">
        <input type="file" name="upfiles[]">
        <a class="btn btn-white btn-icon-minus minusUploadBtn btn-sm">삭제</a>
    </li>
</script>

<form name="frmWrite" id="frmWrite" action="../board/article_ps.php" method="post" enctype="multipart/form-data">
    <input type="hidden" name="queryString" value=""/>
    <input type="hidden" name="isAdmin" value="true"/>
    <input type="hidden" name="bdId" value="<?= $bdWrite['cfg']['bdId'] ?>">
    <input type="hidden" name="sno" value="<?= $req['sno'] ?>">
    <input type="hidden" name="mode" value="<?= $req['mode'] ?>">


    <div class="page-header js-affix">
        <h3><?php echo end($naviMenu->location); ?></h3>
        <div class="btn-group">
            <?php if($req['popupMode'] !='yes') { // CRM 팝업모드가 아닐 경우 ?>
                <input type="button" value="목록" class="btn btn-white btn-icon-list" onclick="goList('<?= $adminList; ?>');"/>
            <?php } ?>
            <input type="submit" value="저장하기" class="btn btn-red"/>
        </div>
    </div>
    <?php
    if ($req['mode'] == 'reply') {
        include "_article_detail.php";
    }
    ?>

    <div class="table-title gd-help-manual">컨텐츠 종류</div>
    <table class="table table-cols" id="board-table">
        <colgroup>
            <col class="width10p"/>
            <col/>
        </colgroup>
        <tr>
            <th>컨텐츠 구분</th>
            <td>
                <?php foreach(McBoardContents::CTYPE as $key => $val) { ?>
                    <label class="mgr20">
                        <input type="radio" name="ctype" value="<?= $key ?>" class="radio" <?=$bdWrite['data']['checked']['ctype'][$key]?>>
                        <?=$val?>
                    </label>
                <?php } ?>
            </td>
        </tr>
        <tr>
            <th>컨텐츠 유형</th>
            <td>
                <label class="mgr20">
                    <input type="radio" name="category" value="미설정" class="radio" data-category="all" <?=$bdWrite['data']['checked']['category']['미설정']?>>미설정
                </label>
                <?php
                foreach(McBoardContents::CATEGORY as $category => $arr) {
                    foreach($arr as $key => $val) {
                        if($val == '미설정') continue;
                        ?>
                        <label class="mgr20 category-item" data-category="<?=$category?>" style="display:non3e">
                            <input type="radio" name="category" value="<?= $val ?>" class="radio" <?=$bdWrite['data']['checked']['category'][$val]?>>
                            <?=$val?>
                        </label>
                        <?php
                    }
                }
                ?>
            </td>
        </tr>
    </table>

    <div class="table-title gd-help-manual">노출 설정</div>
    <table class="table table-cols" id="board-table">
        <colgroup>
            <col class="width10p"/>
            <col/>
        </colgroup>
        <tr>
            <th>노출 여부</th>
            <td>
                <?php
                foreach(['n'=>'미노출','y'=>'노출'] as $key => $val) {
                    ?>
                    <label class="mgr20"><input type="radio" name="displayFl" value="<?=$key?>" class="radio" <?=$bdWrite['data']['checked']['displayFl'][$key]?>><?=$val?></label>
                <?php
                }
                ?>
            </td>
        </tr>
        <tr>
            <th>메인 노출</th>
            <td>
                <?php foreach(McBoardContents::DISPLAY['main'] as $key => $val) { ?>
                    <label class="mgr20">
                        <input type="radio" name="displayMainPos" value="<?= $key ?>" class="radio" <?=$bdWrite['data']['checked']['displayMainPos'][$key]?>>
                        <?=$val?>
                    </label>
                <?php } ?>
            </td>
        </tr>
        <tr>
            <th>페이지 노출</th>
            <td>
                <?php foreach(McBoardContents::DISPLAY['page'] as $key => $val) { ?>
                    <label class="mgr20">
                        <input type="radio" name="displayPagePos" value="<?= $key ?>" class="radio" <?=$bdWrite['data']['checked']['displayPagePos'][$key]?>>
                        <?=$val?>
                    </label>
                <?php } ?>
            </td>
        </tr>
    </table>

    <div class="table-title gd-help-manual">프론트 영역</div>
    <table class="table table-cols" id="board-table">
        <colgroup>
            <col class="width10p"/>
            <col/>
        </colgroup>
        <?php
        if ($bdWrite['cfg']['bdUploadFl'] == 'y') {
            ?>
            <tr>
                <th class="require">이미지 등록</th>
                <td>
                    <ul class="pdl0" id="uploadBox">
                        <?php
                        if (gd_isset($bdWrite['data']['upfilesCnt'], 0) > 0) {
                            for ($i = 0; $i < $bdWrite['data']['upfilesCnt']; $i++) {
                                ?>
                                <li class="form-inline mgb5">
                                    <input type="file" name="upfiles[]"/><br>
                                    <input type="checkbox" name="delFile[<?= $i ?>]" value="y"/>
                                    Delete Uploaded File
                                    .. <?= $bdWrite['data']['uploadFileNm'][$i] ?>
                                </li>
                                <?php
                            }
                        }
                        ?>
                        <?php
                        if (gd_isset($bdWrite['data']['upfilesCnt'], 0) < 10) { ?>
                            <li class="form-inline mgb5">
                                <input type="file" name="upfiles[]">
                                <a class="btn btn-white btn-icon-plus addUploadBtn btn-sm">추가</a>
                            </li>
                        <?php } ?>
                    </ul>
                    <div class="notice-info">
                        파일은 최대 10개까지 다중업로드가 지원됩니다.
                        <?php if ($bdWrite['cfg']['bdStrMaxSize'] != '') echo '<br>파일 업로드 최대 사이즈는 ' . $bdWrite['cfg']['bdStrMaxSize'] . '입니다.'; ?>
                    </div>
                </td>
            </tr>
            <?php
        }
        ?>
        <tr>
            <th class="require">메인 타이틀</th>
            <td>
                <input type="text" name="subject" id="subject" class="form-control"
                       value="<?= gd_isset($bdWrite['data']['subject']) ?>"
                       class="input_text width80p">
            </td>
        </tr>
        <tr>
            <th>서브 타이틀</th>
            <td>
                <input type="text" name="subSubject" id="subSubject" class="form-control"
                       value="<?= gd_isset($bdWrite['data']['subSubject']) ?>"
                       class="input_text width80p">

                <label>
                    <input type="checkbox" name="subSubjectGroupFl" value="y" <?=$bdWrite['data']['checked']['subSubjectGroupFl']['y']?>>묶음 버튼
                </label>
            </td>
        </tr>
        <tr>
            <th>카피</th>
            <td>
                <textarea type="text" name="copyText" id="copyText" class="form-control"
                          class="input_text width80p"><?= gd_isset($bdWrite['data']['copyText']) ?></textarea>
            </td>
        </tr>
        <tr>
            <th>해시태그</th>
            <td>
                <textarea type="text" name="hashtag" id="hashtag" class="form-control"
                          class="input_text width80p"><?= gd_isset($bdWrite['data']['hashtag']) ?></textarea>
            </td>
        </tr>
        <tr>
            <th>좋아요 노출 여부</th>
            <td>
                <?php
                foreach(['n'=>'미노출','y'=>'노출'] as $key => $val) {
                    ?>
                    <label class="mgr20"><input type="radio" name="displayRecommendFl" value="<?=$key?>" class="radio" <?=$bdWrite['data']['checked']['displayRecommendFl'][$key]?>><?=$val?></label>
                    <?php
                }
                ?>
            </td>
        </tr>
        <tr>
            <th>댓글수 노출 여부</th>
            <td>
                <?php
                foreach(['n'=>'미노출','y'=>'노출'] as $key => $val) {
                    ?>
                    <label class="mgr20"><input type="radio" name="displayMemoFl" value="<?=$key?>" class="radio" <?=$bdWrite['data']['checked']['displayMemoFl'][$key]?>><?=$val?></label>
                    <?php
                }
                ?>
            </td>
        </tr>
        <tr>
            <th>공유하기 노출 여부</th>
            <td>
                <?php
                foreach(['n'=>'미노출','y'=>'노출'] as $key => $val) {
                    ?>
                    <label class="mgr20"><input type="radio" name="displayShareFl" value="<?=$key?>" class="radio" <?=$bdWrite['data']['checked']['displayShareFl'][$key]?>><?=$val?></label>
                    <?php
                }
                ?>
            </td>
        </tr>
        <tr>
            <th>기본 연결 링크
                (그림, 타이틀, 자세히보기)</th>
            <td>
                <table style="width:100%">
                    <colgroup>
                        <col width="100px">
                        <col width="">
                    </colgroup>
                    <tr>
                        <td>링크 URL(PC)</td>
                        <td>
                            <label class="form-inline">
                                <input type="text" class="form-control" name="detailLinkPc" value="<?= gd_isset($bdWrite['data']['detailLinkPc']) ?>"style="width:500px">
                                <a class="btn btn-white btn-sm">go</a>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <td>링크 URL(Mobile)</td>
                        <td>
                            <label class="form-inline">
                                <input type="text" class="form-control" name="detailLinkMobile" value="<?= gd_isset($bdWrite['data']['detailLinkMobile']) ?>"style="width:500px">
                                <a class="btn btn-white btn-sm">go</a>
                            </label>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <th>자세히 보기</th>
            <td>
                <table style="width:100%">
                    <colgroup>
                        <col width="150px">
                        <col width="">
                    </colgroup>
                    <tr>
                        <td>
                            <?php
                            foreach(['n'=>'미노출','y'=>'노출'] as $key => $val) {
                            ?>
                            <label class="mgr20"><input type="radio" name="displayDetailTitleFl" value="<?=$key?>" class="radio" <?=$bdWrite['data']['checked']['displayDetailTitleFl'][$key]?>><?=$val?></label>
                            <?php
                            }?>
                        </td>
                        <td>
                            <label class="form-inline">
                                <input type="text" class="form-control" name="detailTitle" value="<?= gd_isset($bdWrite['data']['detailTitle']) ?>" style="width:500px"> (미입력 시: 자세히보기)

                            </label>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <th>하단 버튼 노출 여부</th>
            <td>
                <?php
                foreach(['n'=>'미노출','y'=>'노출'] as $key => $val) {
                    ?>
                    <label class="mgr20"><input type="radio" name="displayBottomFl" value="<?=$key?>" class="radio" <?=$bdWrite['data']['checked']['displayBottomFl'][$key]?>><?=$val?></label>
                    <?php
                }
                ?>
            </td>
        </tr>
        <tr>
            <th>하단 좌측 버튼</th>
            <td>
                <table style="width:100%">
                    <colgroup>
                        <col width="270px">
                        <col width="">
                    </colgroup>
                    <tr>
                        <td>
                            <?php
                            foreach(['c'=>'상담요청', 'e'=>'견적문의', 'l'=>'별도링크'] as $key => $val) {
                                ?>
                                <label class="mgr20"><input type="radio" name="bottomLeftInfo[type]" value="<?=$key?>" class="radio" <?=$bdWrite['data']['checked']['bottomLeftInfo[type]'][$key]?>><?=$val?></label>
                                <?php
                            }?>
                        </td>
                    </tr>
                </table>
                <table class="bottomLeftInfoLink" style="width:100%;margin-top:5px;display:none">
                    <colgroup>
                        <col width="100px">
                        <col width="">
                    </colgroup>
                    <tr>
                        <td>타이틀</td>
                        <td>
                            <label class="form-inline">
                                <input type="text" class="form-control" name="bottomLeftInfo[title]" value="<?= gd_isset($bdWrite['data']['bottomLeftInfo']['title']) ?>" style="width:500px" placeholder="상담요청">
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <td>링크 URL(PC)</td>
                        <td>
                            <label class="form-inline">
                                <input type="text" class="form-control" name="bottomLeftInfo[linkPc]" value="<?= gd_isset($bdWrite['data']['bottomLeftInfo']['linkPc']) ?>" style="width:500px">
                                <a class="btn btn-white btn-sm">go</a>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <td>링크 URL(Mobile)</td>
                        <td>
                            <label class="form-inline">
                                <input type="text" class="form-control" name="bottomLeftInfo[linkMobile]" value="<?= gd_isset($bdWrite['data']['bottomLeftInfo']['linkMobile']) ?>" style="width:500px">
                                <a class="btn btn-white btn-sm">go</a>
                            </label>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <th>하단 우측 버튼</th>
            <td>
                <table style="width:100%">
                    <colgroup>
                        <col width="100px">
                        <col width="">
                    </colgroup>
                    <tr>
                        <td>타이틀</td>
                        <td>
                            <label class="form-inline">
                                <input type="text" class="form-control" name="bottomRightInfo[title]" value="<?= gd_isset($bdWrite['data']['bottomRightInfo']['title']) ?>" style="width:500px" placeholder="포트폴리오 자세히보기">
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <td>링크 URL(PC)</td>
                        <td>
                            <label class="form-inline">
                                <input type="text" class="form-control" name="bottomRightInfo[linkPc]" value="<?= gd_isset($bdWrite['data']['bottomRightInfo']['linkPc']) ?>" style="width:500px">
                                <a class="btn btn-white btn-sm">go</a>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <td>링크 URL(Mobile)</td>
                        <td>
                            <label class="form-inline">
                                <input type="text" class="form-control" name="bottomRightInfo[linkMobile]" value="<?= gd_isset($bdWrite['data']['bottomRightInfo']['linkMobile']) ?>" style="width:500px">
                                <a class="btn btn-white btn-sm">go</a>
                            </label>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="table-title gd-help-manual">상세 영역</div>
    <table class="table table-cols" id="board-table">
        <colgroup>
            <col class="width10p"/>
            <col/>
        </colgroup>
        <tr>
            <th>작성일</th>
            <td>
                <div class="form-inline">
                    <div class="input-group js-datepicker">
                        <input type="text" name="writeDt" class="form-control width-xs" value="<?= gd_isset($bdWrite['data']['writeDt'], date('Y-m-d')) ?>" placeholder="작성일">
                        <span class="input-group-addon">
                                <span class="btn-icon-calendar"></span>
                            </span>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <th>작성자</th>
            <td>
                <input type="text" name="writerNmTmp" id="writerNm" class="form-control" value="<?= gd_isset($bdWrite['data']['writerNm']) ?>" class="input_text width80p">
            </td>
        </tr>
        <tr>
            <th>글쓴이</th>
            <td>
                <input type="text" name="sourceWriter" id="sourceWriter" class="form-control" value="<?= gd_isset($bdWrite['data']['sourceWriter']) ?>" class="input_text width80p">
            </td>
        </tr>
        <tr>
            <th>자료 출처</th>
            <td>
                <input type="text" name="sourceNm" id="sourceNm" class="form-control" value="<?= gd_isset($bdWrite['data']['sourceNm']) ?>" class="input_text width80p">
            </td>
        </tr>
        <tr>
            <th class="require">본문</th>
            <td>
                <div>
                    <?php
                    if (gd_isset($bdWrite['data']['groupThread']) == '' && $req['mode'] != 'reply') {
                        ?>
                        <input type="checkbox" name="isNotice" id="w_isNotice"
                               value="y" <?php if (gd_isset($bdWrite['data']['isNotice']) == 'y') echo 'checked="checked"' ?>
                            <?php if (gd_isset($bdWrite['cfg']['bdKind']) == 'qa' && $bdWrite['data']['memNo'] >= 0) echo 'placeholder disabled'?>/>
                        <label for="w_isNotice" class="mgr20">공지사항</label>
                        <?php
                    }
                    ?>
                    <input type="checkbox" name="isSecret" id="w_isSecret" value="y" <?=$bdWrite['data']['checked']['isSecret']?>
                        <?php
                        if($mode != '답변')
                            if(($bdWrite['cfg']['bdSecretFl'] == 2 && gd_isset($bdWrite['data']['checked']['isSecret']) != "checked='checked'") || (gd_isset($bdWrite['data']['isNotice']) != 'y' && $bdWrite['cfg']['bdSecretFl'] == 3 && gd_isset($bdWrite['data']['checked']['isSecret']) == "checked='checked'")) echo 'placeholder disabled' ?> />
                    <?php if($mode != '답변') { ?>
                        <input type="hidden" name="isSecret" id="w_isSecret"/>
                    <?php } ?>
                    <label for="w_isSecret">비밀글</label>
                </div>
                <div class="mgt5">
                    <textarea name="contents" id="editor" rows="10" style="width:98%; height:412px; "><?= gd_isset($bdWrite['data']['contents']); ?></textarea>
                </div>

            </td>
        </tr>
    </table>
    <?php if($req['popupMode'] !='yes') { // CRM 팝업모드가 아닐 경우 ?>
        <div class="text-center">
            <button class="btn btn-white" type="button" onclick="btnList('<?= $req['bdId'] ?>')">목록가기</button>
        </div>
    <?php } ?>
</form>


<script type="text/javascript" src="<?= PATH_ADMIN_GD_SHARE ?>script/smart/js/service/HuskyEZCreator.js" charset="utf-8"></script>
<script type="text/javascript" src="<?= PATH_ADMIN_GD_SHARE ?>script/smart/js/editorLoad.js?ss=<?= date('YmdHis') ?>" charset="utf-8"></script>

<script>
    // 모아컴즈 : 20220614 : 컨텐츠 유형
    var _category = '<?=$bdWrite['data']['category']?>';
    $(function()
    {
        // 컨텐츠 구분 변경에 따른 컨텐츠 유형 표시
        $('input[name="ctype"]').on('change', function()
        {
            $('.category-item').hide();
            $('.category-item[data-category="'+$(this).val()+'"]').show();

            if($('input[name="category"][value="'+_category+'"]').parent().css('display') != 'none')
                $('input[name="category"][value="'+_category+'"]').prop("checked", true).trigger("click");
            else
                $('input[name="category"][value="미설정"]').prop("checked", true).trigger("click");
        });
        $('input[name="ctype"]:checked').trigger('change');

        // 컨텐츠 유형 선택값 임시 저장
        $('input[name="category"]').on('change', function()
        {
            _category = $(this).val();
        });

        $('input[name="bottomLeftInfo[type]"]').on('change', function() {
            if($(this).val() == 'l') $('.bottomLeftInfoLink').show();
            else $('.bottomLeftInfoLink').hide();
        });
        $('input[name="bottomLeftInfo[type]"]:checked').trigger('change');
    });
</script>
