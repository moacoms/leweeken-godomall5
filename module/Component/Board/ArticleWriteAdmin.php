<?php
/**
 * This is commercial software, only users who have purchased a valid license
 * and accept to the terms of the License Agreement can install and use this
 * program.
 *
 * Do not edit or add to this file if you wish to upgrade Smart to newer
 * versions in the future.
 *
 * @copyright ⓒ 2016, NHN godo: Corp.
 * @link http://www.godo.co.kr
 */

namespace Component\Board;

use Framework\Utility\ArrayUtils;
use Component\Moacoms\McBoard;
use Session;
use App;

class ArticleWriteAdmin Extends \Bundle\Component\Board\ArticleWriteAdmin
{
    public function getData()
    {
        $getData = parent::getData();

        // 모아컴즈 : 20220613 : 컨텐츠 게시판 정보 조회(관리자 페이지)
        if(in_array($this->req['bdId'], [Board::BOARD_CONTENTS]) && $getData['data']['sno']) {
            $mcBoard = App::load('\\Component\\Moacoms\\McBoardContents');
            $getData['data'] = $mcBoard->getBoardAddInfo($this->cfg['bdId'], $getData['data']['sno'], $getData['data']);
        }

        return $getData;
    }
}