<?php

/**
 * This is commercial software, only users who have purchased a valid license
 * and accept to the terms of the License Agreement can install and use this
 * program.
 *
 * Do not edit or add to this file if you wish to upgrade Godomall5 to newer
 * versions in the future.
 *
 * @copyright ⓒ 2016, NHN godo: Corp.
 * @link http://www.godo.co.kr
 */
namespace Component\Moacoms;

use Component\Coupon\CouponAdmin;
use Component\Database\DBTableField;
use Cookie;
use Exception;
use Globals;
use Request;
use Session;
use Component\Member\Util\MemberUtil;
use App;

// 모아컴즈 : 20200319 : 쿠폰 관련
class McTest extends \Component\AbstractComponent
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getData($getValue)
    {
        $tablename = $getValue['tablename'];
        $pk = $getValue['pk'];
        $limit = gd_isset($getValue['limit'], 1000);

        if(!$tablename)
            throw new AlertOnlyException(__('테이블명을 입력해주세요'));

        $strSQL = 'SELECT ifnull(max('.$pk.'), 0) as pk FROM '.$tablename;
        $arrBind = [];
        $data = $this->db->query_fetch($strSQL, $arrBind, false);
        $pkValue = $data['pk'];

        $fields = array();
        $strSQL = 'DESCRIBE '.$tablename;
        $arrBind = [];

        $fieldData = $this->db->query_fetch($strSQL, $arrBind, false);
        foreach($fieldData as $key => $val)
        {
            $fieldtype = '';
            if(strpos($val['Type'],'varchar(') === 0) $fieldtype = 's';
            else if(strpos($val['Type'],'char(') === 0) $fieldtype = 's';
            else if(strpos($val['Type'],'enum(') === 0) $fieldtype = 's';
            else if(strpos($val['Type'],'mediumtext') === 0) $fieldtype = 's';
            else if(strpos($val['Type'],'text') === 0) $fieldtype = 's';
            else if(strpos($val['Type'],'date') === 0) $fieldtype = 's';
            else if(strpos($val['Type'],'decimal') === 0) $fieldtype = 's';
            else if(strpos($val['Type'],'int(') === 0) $fieldtype = 'i';
            else if(strpos($val['Type'],'smallint(') === 0) $fieldtype = 'i';
            else if(strpos($val['Type'],'tinyint(') === 0) $fieldtype = 'i';
            else {
                print_r($val['Type']);
                exit;
            }
            $fields[$val['Field']] = $fieldtype;
        }

        $param = array(
            'tablename'=>$tablename,
            'where'=>$pkValue.' < '.$pk,
            'limit'=>$limit,
            'orderby'=>$pk.' asc',
        );

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://www.leweekend.co.kr/shop/dev/get_data.php?',
            CURLOPT_POST => true,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS=>$param,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ));

        $result = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        $arr = json_decode($result, true);

        if(!$arr['data']) {
            print_r($result);
        }

        if(!$arr) {
            print_r($result);
            exit;
        }

        if($arr['result'] == 'success') {
            foreach($arr['data'] as $key => &$val)
            {
                foreach($val as $key2 => &$val2) {
                    $val2 = iconv('EUC-KR', 'UTF-8', base64_decode($val2));
                }
            }

            // 데이터 저장
            foreach($arr['data'] as $key => $val)
            {
                if($tablename) {
                    $arrBind = [];
                    $set = array();
                    foreach($val as $key2 => &$val2) {
                        $set[] = $key2.'= ? ';
                        $this->db->bind_param_push($arrBind, $fields[$key2], $val2);
                    }
                    $query = "INSERT INTO ".$tablename." SET ".implode(', ', $set);
                    $res = $this->db->bind_query($query, $arrBind);

                    print_r($res);
                }
            }
        }
        else {
            print_r($result);
        }

        exit;
    }
}