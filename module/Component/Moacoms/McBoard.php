<?php
namespace Component\Moacoms;

use Component\Coupon\CouponAdmin;
use Component\Database\DBTableField;
use Component\Board\BoardWrite;
use Component\Order\Order;
use Cookie;
use Exception;
use Globals;
use Request;
use Session;
use Component\Member\Util\MemberUtil;
use App;
use Framework\Utility\DateTimeUtils;
use Framework\Utility\Strings;
use View\Template;


// 모아컴즈 : 20220525 : 게시판 관련
class McBoard extends \Component\AbstractComponent
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getWritableList($req)
    {
        // 모듈 설정
        $order = new Order();
        $orderData = $order->getOrderList(4, [], $mode, true);
        $orderReorderCalculation = \App::load('\\Component\\Order\\ReOrderCalculation');
        $board = new BoardWrite(['bdId'=>\Bundle\Component\Board\Board::BASIC_GOODS_REIVEW_ID]);
        foreach($orderData as &$val){
            foreach($val['goods'] as &$orderGoods){
                $orderGoods['viewWriteGoodsReview'] = $board->viewWriteGoodsReview($orderGoods);
                if($isPlusReview) {
                    $orderGoods['viewWritePlusReview'] = $plusReview->viewMypageReviewBtn($orderGoods);
                }
            }
        }
        // 사용자 반품/교환/환불 신청 데이터 생성
        $orderData = $order->getOrderClaimList($orderData, $mode);
        
        return $orderData;
    }
//
//    // 사용 안함
//    // 검색어
//    public function setSearch($getValue = null)
//    {
//        $this->arrBind = [];
//        $this->arrWhere = [];
//
//        $this->db->bind_param_push($this->arrBind, 'i', Session::get('member.memNo'));
//        $this->arrWhere[] = "o.memNo = ?";
//
//        if (is_null($getValue)) $getValue = Request::get()->toArray();
//
//        if (empty($this->arrBind)) {
//            $this->arrBind = null;
//        }
//
//        return $getValue;
//    }
//
//    // 사용 안함
//    public function getList($getValue = null, $offset = 0, $limit = null)
//    {
//        $search = $this->setSearch($getValue);
//
//        gd_isset($getValue['pageNum'], 10);
//
//        $sort['fieldName'] = 'og.regDt';
//        $sort['sortMode'] = 'desc';
//
//        gd_isset($getValue['page'], 1);
//        gd_isset($getValue['pageNum'], $this->config['reviewListArticleCount']);
//
//        $page = \App::load('\\Component\\Page\\Page', $getValue['page']);
//        $page->page['list'] = $getValue['pageNum'];
//
//        /*
//        $amountSql = 'SELECT count(*) FROM es_orderGoods';
//        list($page->recode['amount']) = $this->db->fetch($amountSql, 'row');
//        */
//        $page->setPage();
//        $page->setUrl(\Request::getQueryString());
//
//        $this->db->strField = 'og.*';
//        $this->db->strWhere = implode(' AND ', gd_isset($this->arrWhere));
//        $this->db->strOrder = $sort['fieldName'] . ' ' . $sort['sortMode'];
//        $this->db->strLimit = $page->recode['start'] . ',' . $getValue['pageNum'];
//
//        if($limit) $this->db->strLimit = $offset.' , '.$limit;
//
//        // 검색 카운트
//        $strSQL = ' SELECT COUNT(*) AS cnt FROM es_orderGoods as og LEFT JOIN es_order as o ON og.orderNo=o.orderNo' . ' WHERE ' . $this->db->strWhere;
//
//        $res = $this->db->query_fetch($strSQL, $this->arrBind, false);
//        $page->recode['total'] = $res['cnt']; // 검색 레코드 수
//        $page->setPage();
//        $page->setUrl(\Request::getQueryString());
//
//        $query = $this->db->query_complete();
//        $strSQL = 'SELECT ' . array_shift($query) . ' FROM es_orderGoods as og LEFT JOIN es_order as o ON og.orderNo=o.orderNo' . implode(' ', $query);
//        $data = $this->db->query_fetch($strSQL, $this->arrBind);
//        unset($this->arrBind);
//        unset($this->db->strWhere);
//
//
//        $order = new Order();
//        $board = new BoardWrite(['bdId'=>\Bundle\Component\Board\Board::BASIC_GOODS_REIVEW_ID]);
//        foreach($data as &$orderGoods) {
//           // $orderGoods = $order->getOrderDataInfo($orderGoods['orderNo']);
//            $orderGoods['viewWriteGoodsReview'] = $board->viewWriteGoodsReview($orderGoods);
//        }
//
//        $getData['data'] = gd_htmlspecialchars_stripslashes(gd_isset($data));
//
//        $getData['sort'] = $sort;
//        $getData['search'] = gd_htmlspecialchars($search);
//        $getData['checked'] = $this->checked;
//        $getData['page'] = $page;
//
//        return $getData;
//    }

}