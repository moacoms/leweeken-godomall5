<?php

namespace Controller\Mobile\Share;

use Component\Board\BoardAdmin;
use Framework\Debug\Exception\AlertRedirectException;
use Globals;
use Session;
use Response;
use Request;
use Password;
use Component\Promotion\SocialShare;

// 모아컴즈 : 20220629 : 소셜 공유하기
class SocialShareController extends \Bundle\Controller\Mobile\Controller
{
    public function index()
    {
        $req = Request::post()->toArray();
        try {
            // 소셜공유 설정하기
            $socialShare = new SocialShare([
                SocialShare::BRAND_NAME_REPLACE_KEY => $req['brandNm'],
                SocialShare::GOODS_NAME_REPLACE_KEY => $req['goodsNmDetail'],
            ]);
            $data = $socialShare->getTemplateData($req);

            $this->setData('title', $req['title']);
            $this->setData('snsShareUseFl', $data['useFl']);
            $this->setData('snsShareMetaTag', $data['metaTags']);
            $this->setData('snsShareButton', $data['shareBtn']);
            $this->setData('snsShareUrl', $data['shareUrl']);
            $this->setData('randKey', rand(10000000, 100000000));
        } catch (\Exception $e) {
            throw $e;
        }
    }
}