<?php

namespace Component\Moacoms;

use Component\Database\DBTableField;
use Cookie;
use Exception;
use Globals;
use Request;
use Session;
use App;

// 모아컴즈 HD : 20220404 : 관세관리
class McDuty extends \Component\AbstractComponent
{

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * 코드 리스트 데이터 조회
     *
     * @param null $getData
     *
     * @return mixed
     * @internal param string $start ,$limit,$groupCd,$rowItem,$rowMode
     *
     */
    public function getDutyList($getData = null)
    {
        //--- 검색 설정
        $this->arrBind = [];
        $this->arrWhere = [];
        $this->search = [];

        // 쿼리문
        $this->db->strField = '*';
        $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere));
        $this->db->strOrder = 'sno ASC';

        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM mc_duty ' . implode(' ', $query);
        $data = $this->db->query_fetch($strSQL, $this->arrBind);

        $this->db->strField = 'count(*) as cnt';
        $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere));

        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM mc_duty '. implode(' ', $query);
        $total = $this->db->query_fetch($strSQL, $this->arrBind, false)['cnt'];

        // 검색 레코드 수
        $count = $total;

        $getData['data'] = $data;
        $getData['count'] = $count;
        $getData['search'] = gd_htmlspecialchars($this->search);

        return gd_htmlspecialchars_stripslashes($getData);
    }
    /**
     * save
     *  코드 정보변경
     *
     * @param $getData
     *
     * @throws \Exception
     */
    public function save($getData)
    {
        if (isset($getData['dutynm']) === false) {
            throw new \Exception("정책명을 입력해주세요.");
        }
        unset($getData['mode']);

        //$_codeList = $this->getDutyList();
        //$_codeList = $_codeList['data'];
        foreach ($getData['dutynm'] as $key => $val) {
            $getData['no'][$key] = $key + 1;
        }
        $reqData = [];
        $itemCd = [];
        foreach ($getData as $key => $val) {
            if ($key == 'dutynm') {
                foreach ($val as $_key => $_val) {
                    $itemCd[] = $_val;
                    $reqData[$_val] = [$key => $_val];
                }
            } else {
                $i = 0;
                foreach ($val as $_key => $_val) {
                    $reqData[$itemCd[$i]][$key] = $_val;
                    $i++;
                }
            }
        }
        try {
            // 기존 데이터 삭제 처리
            $arrBind = [];
            $query = "DELETE FROM mc_duty";

            $this->db->bind_query(
                $query,$arrBind
            );

            foreach ($reqData as $key => $val) {

                    $query = "INSERT INTO mc_duty (no , dutynm,dutyType1, price1,dutyType2,percent) VALUES(?,?,?,?,?,?)";

                    $this->db->bind_query(
                        $query, [
                            'issisd',
                            $val['no'],
                            $val['dutynm'],
                            $val['dutyType1'],
                            $val['price1'],
                            $val['dutyType2'],
                            $val['percent'],
                        ]
                    );

            }

        } catch (\Exception $e) {
            throw new \Exception($e);
        }
    }

}