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
 * @link      http://www.godo.co.kr
 */

namespace Component\Admin;

use Framework\Debug\Exception\AlertBackException;
use Framework\Debug\Exception\AlertRedirectException;
use Framework\Debug\Exception\AlertCloseException;
use Framework\Utility\GodoUtils;
use App;
use Globals;
use Request;

/**
 * 관리자 메뉴 class
 *
 * 관리자 좌측 메뉴 및 상단 위치 설정 관련 class
 * @author su
 */
class AdminMenu extends \Bundle\Component\Admin\AdminMenu
{
    // 디비 접속
    protected $db;

    /**
     * @var array arrBind
     */
    protected $arrBind = [];
    protected $arrWhere = [];

    /**
     * @var string 솔루션 상품군
     */
    protected $ecKind = 'standard';

    /**
     * @var const PLUSSHOP_MENU_KEY 플러스샵 배열 키
     */
    const PLUSSHOP_MENU_KEY = 'plusShop';

    /**
     * @var array
     */
    public $cd = [];

    /**
     * @var array
     */
    public $location = [];

    /**
     * @var array
     */
    public $lno = [];

    /**
     * @var array
     */
    public $leftMenus = [];

    /**
     * @var array
     */
    public $menuSelected = [];

    /*
     * @var int
     */
    public $menuCnt = 0;

    /**
     * @var string 페이코서치 사용여부
     */
    public $paycosearchUseFl;

    /**
     * @var array 접근 가능 메뉴고유번호
     */
    public $accessMenu = []; // 3차 메뉴

    /**
     * @var array 쓰기 가능 메뉴고유번호
     */
    public $writeEnabledMenu = []; // 읽기 전용 메뉴

    /**
     * AdminMenu constructor.
     */
    public function __construct()
    {
        if (!\is_object($this->db)) {
            $this->db = \App::load('DB');
        }

        $this->ecKind = Globals::get('gLicense.ecKind');

        // 페이코서치 사용여부
        $paycoSearch = \App::load('\\Component\\Nhn\\Paycosearch');
        $this->paycosearchUseFl = $paycoSearch->neSearchConfigIsset;
    }

    /**
     * getTopMenu
     *
     * @param string $adminMenuType 관리자 타입에 따른 메뉴 - 본사(d)/공급사(s)
     *
     * @return array|string
     */
    public function getTopMenu($adminMenuType = 'd')
    {
        $arrWhere['adminMenuType'] = $adminMenuType;
        $arrWhere['adminMenuEcKind'] = $this->ecKind;
        $this->setAdminMenuWhere($arrWhere);
        // 메뉴 Depth 구분
        $this->arrWhere[] = 'am.adminMenuDepth = ?';
        $this->db->bind_param_push($this->arrBind, 'i', 1);

        //버전별 메뉴 숨김
        $srcVersion = GodoUtils::getSrcVersion();
        $this->arrWhere[] = 'INSTR(am.adminMenuHideVersion, ?) < 1 ';
        $this->arrWhere[] = 'INSTR(am.adminMenuHideVersion, ?) < 1 ';
        $this->db->bind_param_push($this->arrBind, 's', $srcVersion);
        $this->db->bind_param_push($this->arrBind, 's', $srcVersion);

        // 모아컴즈 : 20220524 : 관리자 상단 메뉴 순서 정렬
        $this->db->strOrder = 'adminMenuSort';

        $this->db->strWhere = implode(' AND ', $this->arrWhere);
        $query = $this->db->query_complete();
        $strSQL = 'SELECT ' . array_shift($query) . ' FROM ' . DB_ADMIN_MENU . ' as am ' . implode(' ', $query);
        $getData = $this->db->query_fetch($strSQL, $this->arrBind);
        unset($this->arrBind);
        unset($this->arrWhere);

        foreach ($getData as $topKey => $topVal) {
            if ($topVal['adminMenuSettingType'] === 'p') {
                if (GodoUtils::isPlusShop($topVal['adminMenuPlusCode']) === false) {
                    unset($getData[$topKey]);
                } else {
                    // 관리자 상단에 출력되는 전체 메뉴갯수 count - plusshop메뉴일 경우
                    if ($topVal['adminMenuDisplayType'] === 'y') {
                        $this->menuCnt++;
                    }
                }
            } else {
                // 관리자 상단에 출력되는 전체 메뉴갯수 count - 일반메뉴일 경우
                if ($topVal['adminMenuDisplayType'] === 'y') {
                    $this->menuCnt++;
                }
            }
        }

        $getTopData['data'] = $getData;
        if ($adminMenuType == 's') {
            $getTopData['link'] = URI_PROVIDER;
        } else {
            $getTopData['link'] = URI_ADMIN;
        }

        return gd_htmlspecialchars_stripslashes($getTopData);
    }
}
