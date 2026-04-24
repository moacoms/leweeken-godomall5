<?php
// 모아컴즈 : 20220611 : 매거진
if (in_array($bdWrite['cfg']['bdId'], ['contents', 'magazine'])) {
    include "_article_contents_form.php";
}
else if ($bdWrite['cfg']['bdReplyStatusFl'] == 'y' && $req['mode'] == 'reply') {
    include "_article_qa_form.php";
}
else {
    include "_article_write_form.php";
}
