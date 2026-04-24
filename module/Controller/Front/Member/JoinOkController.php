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
namespace Controller\Front\Member;

use Component\Facebook\Facebook;
use Component\Member\Member;
use Component\Member\Util\MemberUtil;
use Framework\Debug\Exception\AlertRedirectException;
use Session;

/**
 * Class 회원가입완료
 * @package Bundle\Controller\Front\Member
 * @author  yjwee
 */
class JoinOkController extends \Bundle\Controller\Front\Member\JoinOkController
{
    public function index()
    {
        parent::index();

        // 모아컴즈 HD : 20240528 : 회원가입정보 가져오기 시작
        $memberService = new Member();
        $memberInfo = $memberService->getMemberInfo($this->getData('memNo'));
        $memberId = $memberService->getMemberId($this->getData('memNo'));

        $this->setData('memberInfo', $memberInfo);
        $this->setData('memberId', $memberId);
        // 모아컴즈 HD : 20240528 : 회원가입정보 가져오기 끝
    }
}