<?php
/**
 * 게시판관리 Class
 *
 * @author sunny, sj
 * @version 1.0
 * @since 1.0
 * @copyright ⓒ 2016, NHN godo: Corp.
 */

namespace Component\Board;

use App;
use Component\Goods\Goods;
use Component\Member\Group\Util as GroupUtil;
use Component\Member\Manager;
use Component\Storage\Storage;
use Cache;
use Component\Database\DBTableField;
use Component\File\DataFileFactory;
use Component\Validator\Validator;
use Framework\Cache\CacheableProxyFactory;
use Framework\Utility\ArrayUtils;
use Request;


class BoardAdmin extends \Bundle\Component\Board\BoardAdmin
{
    const CACHE_EXPIRE = 60;
    const CACHE_USE = false;

    const ECT_INVALID_ARG = 'BoardAdmin.ECT_INVALID_ARG';
    const ECT_OVERLAP_BDID = 'BoardAdmin.ECT_OVERLAP_BDID';
    const ECT_OVERLAP_TYPE = 'BoardAdmin.ECT_OVERLAP_TYPE';
    const ECT_EXCEED_MAXSIZE = 'BoardAdmin.ECT_EXCEED_MAXSIZE';

    const TEXT_OVERLAP_TYPE = '같은 용도의 게시판이 존재합니다';
    const TEXT_EXCEED_MAXSIZE = '최대 업로드 사이즈는 %s입니다';

    private $db;
    private $fieldTypes; // board field type
    public $page;
    public $mobileConfig;

    const DEFAULT_ATTACH_IMAGE_MAX_SIZE = 700;  //첨부파일 이미지 디폴트 최대 사이즈

    /**
     * 생성자
     */
    public function __construct()
    {
        parent::__construct();

        if (!is_object($this->db)) {
            $this->db = App::load('DB');
        }
        $this->mobileConfig = gd_policy('mobile.config'); // 모바일 샵 사용 여부 가져오기 위함.
        $this->fieldTypes = DBTableField::getFieldTypes('tableBoard');
    }

    // 모아컴즈 : 20220602 : 선택 게시글 베스트 설정
    function setBest($getData) {
        if(!$getData['bdId'])
            throw new \Exception(__('게시판 아이디값이 없습니다.'));

        if(!$getData['sno'])
            throw new \Exception(__('게시판 번호가 없습니다.'));


        $arrBind = [];
        $strSQL = 'SELECT sno FROM es_bd_'.$getData['bdId'].' WHERE groupNo IN (SELECT groupNo FROM es_bd_'.$getData['bdId'].' WHERE sno = ?)';
        $this->db->bind_param_push($arrBind, 'i', $getData['sno']);
        $bdList = $this->db->query_fetch($strSQL, $arrBind);

        $bestFl = $getData['bestFl'] == 'y' ? 'n' : 'y';

        foreach($bdList as $val) {
            $arrBind = [];
            $strSQL = 'SELECT * FROM mc_boardInfo WHERE bdId = ? AND bdSno = ?';
            $this->db->bind_param_push($arrBind, 's', $getData['bdId']);
            $this->db->bind_param_push($arrBind, 'i', $val['sno']);
            $data = $this->db->query_fetch($strSQL, $arrBind, false);

            if($data) {

                $arrBind = [];
                $query = "UPDATE mc_boardInfo SET bestFl = ?, modDt = now() WHERE bdId = ? AND bdSno = ?";
                $this->db->bind_param_push($arrBind, 's', $bestFl);
                $this->db->bind_param_push($arrBind, 's', $getData['bdId']);
                $this->db->bind_param_push($arrBind, 'i', $val['sno']);
                $this->db->bind_query($query, $arrBind);
            }
            else {
                $setData = ['bdId'=>$getData['bdId'], 'bdSno'=>$val['sno'], 'bestFl'=>'y'];
                $arrBind = $this->db->get_binding(DBTableField::tableMcBoardInfo(), $setData, 'insert', array_keys($setData));
                $this->db->set_insert_db('mc_boardInfo', $arrBind['param'], $arrBind['bind'], 'y');
                $this->db->insert_id();
            }
        }

        return array('bestFl'=>$bestFl, 'list'=>$bdList);
    }
}