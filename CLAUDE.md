# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Everything Claude Code Integration

**Important**: This project uses the Everything Claude Code plugin system for enhanced development capabilities.
Plugin location: `E:\google_drive\PhpstormProjects\everything-claude-code\`

### Active Integrations
- **Agents**: PHP/고도몰 specific reviewers and builders
- **Skills**: PHP patterns, database optimization, testing workflows
- **Commands**: `/tdd`, `/plan`, `/code-review`, `/build-fix`, `/db-optimize`
- **Hooks**: Auto-save sessions, pre-commit reviews, error detection
- **Rules**: 고도몰 coding standards, security checks

### Quick Commands for 고도몰 Development
- `/plan` - Plan implementation with 고도몰 architecture
- `/tdd` - Test-driven development for PHP components
- `/code-review` - Review code against 고도몰 standards
- `/db-optimize` - Optimize database queries
- `/cache-clear` - Clear 고도몰 cache and compile
- `/debug-check` - Verify gd_debug usage is correct

## Project Overview

**사이트명**: 르위켄 (Le Weeken)  
**플랫폼**: 고도몰5 (Godomall5)  
**스킨**: leweekend_new (주요 스킨)  

## Technology Stack

- **Platform**: 고도몰5 (Godomall5)
- **Backend**: PHP 7.4+, MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript, jQuery
- **Template Engine**: Smarty-like syntax
- **Server**: Apache/Nginx

### 개발 환경 vs 원본 소스 구조 차이

**⚠️ 중요: 개발 환경과 원본 소스의 경로가 다름**

#### 원본 소스 구조 (C:\Users\hdope\Downloads\고도몰_원본소스_20260402\)
```
/Bundle/                    # 고도몰5 핵심 모듈
├── Component/             # 비즈니스 로직 컴포넌트
├── Controller/            # MVC 컨트롤러
│   ├── Front/            # 프론트 컨트롤러
│   ├── Admin/            # 관리자 컨트롤러  
│   └── Mobile/           # 모바일 컨트롤러
├── Service/              # 서비스 레이어
├── Repository/           # 데이터 접근 레이어
├── DTO/                  # 데이터 전송 객체
└── Widget/               # 위젯 모듈

/Asset/                    # 정적 리소스
├── Admin/                # 관리자 리소스
└── css/js/img/           # 프론트 리소스
```

#### 실제 개발 환경 구조 (서버/개발 환경)
```
/admin/                    # 관리자 페이지 (Asset/Admin 대신)
├── goods/
│   └── goods_register_option_stock.php
└── [other admin files]

/module/                   # 커스터마이징 모듈 (Bundle 대신)
├── Component/             # 비즈니스 로직 컴포넌트
├── Controller/            # MVC 컨트롤러
│   ├── Front/            # 프론트 컨트롤러
│   ├── Admin/            # 관리자 컨트롤러  
│   └── Mobile/           # 모바일 컨트롤러
├── Service/              # 서비스 레이어
├── Repository/           # 데이터 접근 레이어
├── DTO/                  # 데이터 전송 객체
└── Widget/               # 위젯 모듈

/data/                     # 동적 데이터 및 커스터마이징
├── skin/                 # 스킨 파일
│   └── front/           
│       └── slowhome/     # slowhome 반응형 스킨 (PC/모바일 통합)
├── cache/               # 캐시 디렉토리
├── log/                 # 로그 파일
└── session/             # 세션 파일

/conf/                     # 설정 파일
├── config.php            # 기본 설정
├── db.config.php         # DB 설정
└── define.php            # 상수 정의
```

### 경로 변환 예시

| 원본 소스 | 개발 환경 |
|-----------|-----------|
| `C:\Users\hdope\Downloads\고도몰_원본소스_20260402\Asset\Admin\goods\goods_register_option_stock.php` | `\admin\goods\goods_register_option_stock.php` |
| `Bundle\Component\Order\Order.php` | `module\Component\Order\Order.php` |
| `Bundle\Controller\Front\Main\IndexController.php` | `module\Controller\Front\Main\IndexController.php` |

## Common Development Commands

```bash
# 캐시 삭제
rm -rf data/cache/*
rm -rf data/compile/*

# 로그 확인
tail -f data/log/error.log
tail -f data/log/db_error.log

# 권한 설정
chmod -R 707 data/cache
chmod -R 707 data/compile
chmod -R 707 data/session
chmod -R 707 data/log

# 스킨 컴파일 클리어
php console cache:clear
```

## Development Guidelines

### 스킨 커스터마이징 (leweekend_new)

1. **주요 스킨 경로**: `/data/skin/front/leweekend_new/`
2. **템플릿 파일**: `.html` 확장자 (Smarty-like 문법)
3. **CSS/JS**: `/data/skin/front/leweekend_new/css/`, `/data/skin/front/leweekend_new/js/`
4. **백업 스킨**: `leweekend_new_202404` (변경사항 비교용)

### MVC 패턴 준수
- **Controller**: `/module/Controller/` - 요청 처리 및 라우팅만 담당
- **Component**: `/module/Component/Moacoms/` - 비즈니스 로직 구현
- **View**: `/data/skin/front/leweekend_new/` - 템플릿 파일
- **CSS**: `/data/skin/front/leweekend_new/css/` - 별도 스타일 파일

### 개발 규칙
- 절대 /root에 파일 생성 금지
- Controller에는 로직 구현 금지 (Component 활용)
- 주석 형식: `모아컴즈 HD : YYYYMMDD : 내용`

### 템플릿 문법 예시

```html
{# 변수 출력 #}
{=gSess.memNm}

{# 조건문 #}
{? gSess.memNo}
  로그인 상태
{:}
  비로그인 상태
{/}

{# 반복문 #}
{@ goods}
  {=.goodsNm}
{/}

{# include #}
{=includeFile("header.html")}
```

### PHP 코딩 규칙

- PSR-2 표준 준수
- 네임스페이스 사용: `Bundle\Controller\Front\*`
- DB 접근: PDO prepared statement 필수
- 에러 처리: try-catch 블록 사용

### 보안 주의사항

- XSS 방지: `gd_htmlspecialchars()` 사용
- SQL Injection 방지: DB 클래스의 bind 메서드 사용
- CSRF: 고도몰 제공 `gd_isset_token()` 사용
- 파일 업로드: `FileUpload` 클래스 사용

## Key Files and Locations

### 주요 설정 파일
- `/conf/config.php` - 시스템 기본 설정
- `/conf/db.config.php` - 데이터베이스 연결 정보
- `/data/common.php` - 공통 변수 및 함수

### 주요 컨트롤러 
- `/Bundle/Controller/Front/Main/IndexController.php` - 메인페이지
- `/Bundle/Controller/Front/Goods/GoodsListController.php` - 상품 리스트
- `/Bundle/Controller/Front/Order/OrderController.php` - 주문 프로세스

### 스킨 파일 (leweekend_new)
- `/data/skin/front/leweekend_new/main/index.html` - 메인 페이지
- `/data/skin/front/leweekend_new/goods/goods_view.html` - 상품 상세
- `/data/skin/front/leweekend_new/order/order.html` - 주문서

## API Integration Points

- **PG 결제**: `/Bundle/Component/Payment/`
- **택배 API**: `/Bundle/Component/Delivery/`  
- **카카오/네이버 로그인**: `/Bundle/Component/Member/Social/`
- **SMS**: `/Bundle/Component/Sms/`

## Database Access Pattern

```php
// DB 사용 예시
use Framework\Database\DBTool;

$db = DBTool::getInstance();
$query = "SELECT * FROM es_goods WHERE goodsNo = ?";
$db->bind_param_push($arrBind, 'i', $goodsNo);
$result = $db->query_fetch($query, $arrBind);
```

## Testing

```bash
# 문법 체크
php -l Bundle/Controller/Front/*.php

# 코드 스타일 (phpcs 설치 시)
vendor/bin/phpcs --standard=PSR2 Bundle/

# DB 연결 테스트
php console db:test
```

## 디버깅 - gd_debug 사용법 (⚠️ 중요!)

### **gd_debug 함수 사용 시 주의사항**

고도몰의 `gd_debug()` 함수는 **단일 파라미터만** 받습니다. 절대 콤마(,)로 여러 파라미터를 넘기지 마세요!

```php
// ❌ 잘못된 사용법 - 작동하지 않음! 에러 발생!
gd_debug('label:', $variable);           // 절대 사용 금지!
gd_debug('data', $array);                // 절대 사용 금지!
gd_debug('text:', $value);               // 절대 사용 금지!
gd_debug('배열 데이터:', $arrData);       // 절대 사용 금지!

// ✅ 올바른 사용법 - 반드시 이렇게 사용
gd_debug($variable);                     // 변수만 출력
gd_debug('디버깅 메시지');                 // 문자열만 출력
gd_debug('값: ' . $value);                // 문자열 연결 (점 연산자 사용)
gd_debug('배열 개수: ' . count($array));  // 연산 결과를 문자열로 연결

// ✅ 여러 정보를 출력하려면 각각 호출
gd_debug('=== 디버깅 시작 ===');         // 메시지
gd_debug($orderData);                    // 배열/객체 출력
gd_debug('주문번호: ' . $orderNo);        // 값 출력
gd_debug('금액: ' . $price);              // 값 출력

// ✅ 배열 디버깅 예시
gd_debug('주문 데이터 확인');
gd_debug($orderData);                    // 배열은 별도로 출력
gd_debug('주문 개수: ' . count($orderData));
```

### 디버그 로그 확인 방법

```bash
# 고도몰 디버그 로그 위치
tail -f data/log/debug*.log

# 또는 PHP 에러 로그
tail -f /var/log/php_errors.log
```

### ⚠️ 기억하세요!
**gd_debug()는 파라미터를 하나만 받습니다. 절대로 콤마(,)를 사용하여 여러 값을 전달하지 마세요!**

## Deployment Checklist

1. **배포 전 체크리스트**
   - [ ] 캐시 디렉토리 클리어
   - [ ] 디버그 모드 비활성화 (`/conf/config.php`)
   - [ ] 에러 로그 확인
   - [ ] DB 백업
   - [ ] SSL 인증서 확인

2. **배포 후 확인사항**
   - [ ] 결제 모듈 정상 작동
   - [ ] 회원가입/로그인
   - [ ] 상품 이미지 표시
   - [ ] 주문 프로세스

## Troubleshooting

### 자주 발생하는 문제

1. **백지 화면**: `/data/log/error.log` 확인
2. **DB 연결 실패**: `/conf/db.config.php` 설정 확인
3. **스킨 미표시**: 캐시 삭제 후 재시도
4. **세션 문제**: `/data/session/` 권한 확인

## Everything Claude Code 실제 작동 방식

Everything Claude Code는 **자동으로 적용되는 지식 베이스**입니다. 직접 실행하는 명령어가 아닙니다.

### 🤖 자동으로 적용되는 것들:

1. **Skills (고도몰 패턴 자동 적용)**
   - Claude가 고도몰 코드 작성 시 자동으로 올바른 패턴 사용
   - DB 상수, \App::load(), Bundle 상속 등

2. **Rules (규칙 자동 준수)**
   - gd_debug() 콤마 금지 규칙 자동 적용
   - 보안 규칙, 코딩 표준 자동 준수

3. **Agents (특수 작업 수행)**
   - 코드 리뷰 요청 시 godomall-reviewer 자동 실행
   - DB 최적화 요청 시 godomall-db-optimizer 자동 실행

### 📚 Commands (가이드 문서):

Commands는 실행 명령어가 아니라 **작업 방법 가이드**입니다:
- `commands/godomall-cache-clear.md` - 캐시 삭제 방법 설명
- `commands/godomall-check-override.md` - Bundle 상속 확인 방법 설명

### 💼 실제 개발 워크플로우:

#### 새로운 기능 개발 시
1. "고도몰 Order 컴포넌트 수정해줘" 요청
2. Claude가 자동으로 고도몰 패턴 적용
3. Bundle 클래스 상속, DB 상수 사용 등 자동 적용

#### 버그 수정 시  
1. 에러 로그 확인 (`tail -f data/log/error.log`)
2. "코드 리뷰해줘" 요청 → godomall-reviewer 자동 실행
3. PHP 문법 체크: `php -l file.php`

#### 데이터베이스 작업 시
1. "쿼리 최적화해줘" 요청 → godomall-db-optimizer 자동 실행  
2. 인덱스 및 조인 검토 (자동 제안)
3. 바인딩 파라미터 자동 검증

## 고도몰 공식 개발 가이드

#### 필수 참고 문서
**기본 구조 및 규칙**
- [고도몰 아키텍처](https://devcenter-help.nhn-commerce.com/guide/base-information/structure/godomall-architecture)
- [튜닝 가능 범위](https://devcenter-help.nhn-commerce.com/guide/base-information/structure/tunable-range)
- [코딩 규칙](https://devcenter-help.nhn-commerce.com/guide/base-information/structure/coding-rules)
- [네이밍 규칙](https://devcenter-help.nhn-commerce.com/guide/base-information/structure/naming-rules)

**소스코드 튜닝**
- [기본 튜닝](https://devcenter-help.nhn-commerce.com/guide/tuning/source-code/basic-tuning)
- [Controller 튜닝](https://devcenter-help.nhn-commerce.com/guide/tuning/source-code/controller)
- [Template 튜닝](https://devcenter-help.nhn-commerce.com/guide/tuning/source-code/template)
- [튜닝 주의사항](https://devcenter-help.nhn-commerce.com/guide/tuning/source-code/caution)

**데이터베이스**
- [DB 사용 가이드](https://devcenter-help.nhn-commerce.com/other-guide/database)
- [데이터베이스 튜닝 방법](https://devcenter-help.nhn-commerce.com/guide/tuning/database/how-to)
- [데이터베이스 주의사항](https://devcenter-help.nhn-commerce.com/guide/tuning/database/caution)
- [테이블 정보](http://doc.godomall5.godomall.com/godo/database/table_layout.php)

**MVC 구조 상세**
- [Routing 소개](https://devcenter-help.nhn-commerce.com/guide/preparation/detailed-structure/routing)
- [Controller 소개](https://devcenter-help.nhn-commerce.com/guide/preparation/detailed-structure/controller)
- [Database 소개](https://devcenter-help.nhn-commerce.com/guide/preparation/detailed-structure/database)
- [Security 소개](https://devcenter-help.nhn-commerce.com/guide/preparation/detailed-structure/security)

**페이지 추가/수정**
- [사용자 페이지 추가](https://devcenter-help.nhn-commerce.com/guide/tuning-example/add-user-page)
- [사용자 페이지 수정](https://devcenter-help.nhn-commerce.com/guide/tuning-example/modify-user-page)
- [관리자 페이지 추가](https://devcenter-help.nhn-commerce.com/guide/tuning-example/add-admin-page)
- [관리자 페이지 수정](https://devcenter-help.nhn-commerce.com/guide/tuning-example/modify-admin-page)

**잘못된 튜닝 예시 (피해야 할 패턴)**
- [상속 미준수](https://devcenter-help.nhn-commerce.com/guide/wrong-example/inheritance-violation)
- [메소드 관련 위반](https://devcenter-help.nhn-commerce.com/guide/wrong-example/method-violation)
- [기타 잘못된 튜닝](https://devcenter-help.nhn-commerce.com/guide/wrong-example/reported-issue)

## 핵심 학습 내용

### Godo5 프레임워크 특성
- **URL 라우팅**: CamelCase → snake_case 변환 (예: `CheckTableStructure` → `/check_table_structure`)
- **템플릿 문법**: `{ ? variable }content{ : }else{ / }` (중괄호와 기호 사이 공백 필수)
- **데이터베이스**: `bind_param_push` 방식으로 SQL 인젝션 방지
- **MySQL 예약어**: 백틱(`)으로 필드명 보호 필수

## Notes

- 고도몰5는 자체 프레임워크를 사용하며, Symfony나 Laravel과 다른 구조
- leweekend_new 스킨이 주요 스킨이며, 백업용으로 leweekend_new_202404 존재
- 관리자 페이지: `/admin/` 경로로 접근

## Everything Claude Code Integration

This project has been enhanced with Everything Claude Code plugin system for improved 고도몰5 development workflow.

### Available Components

#### 🎯 Skills
- **godomall-patterns.md** - 고도몰5 specific development patterns based on original source

#### 🤖 Agents  
- **godomall-reviewer** - Reviews code for 고도몰5 best practices and security
- **godomall-db-optimizer** - Optimizes database queries and suggests indexes

#### 📜 Rules
- **godomall-rules.md** - Critical rules that MUST be followed (especially gd_debug usage!)

#### 🪝 Hooks (파일 저장 시 자동 실행)
- **godomall-hooks.json** - 파일 저장 시 자동으로:
  - gd_debug 콤마 사용 검출 및 경고
  - PHP 문법 검사
  - 템플릿 변경 후 캐시 자동 삭제
  - 중요 파일 백업 생성

#### 📚 Commands (실행 가능한 명령어가 아님!)
Commands는 **문서**입니다. 실제 명령어가 아니라 작업 방법을 설명하는 가이드입니다:
- **godomall-cache-clear.md** - 캐시 삭제 방법 설명
- **godomall-check-override.md** - Bundle 클래스 상속 확인 방법 설명

실제 캐시 삭제는 다음과 같이 실행:
```bash
# 고도몰 캐시 삭제
rm -rf data/cache/*
rm -rf data/compile/*
```

### Key Development Rules (from Everything Claude Code)

1. **NEVER use comma in gd_debug()** - Single parameter only!
   ```php
   gd_debug($variable);              // ✅ CORRECT
   gd_debug('label:', $variable);    // ❌ WRONG!
   ```

2. **ALWAYS use DB constants** for table names
   ```php
   $strSQL = "SELECT * FROM " . DB_GOODS;  // ✅ CORRECT
   $strSQL = "SELECT * FROM es_goods";     // ❌ WRONG!
   ```

3. **ALWAYS extend Bundle classes** - Never copy entire files
   ```php
   class Order extends \Bundle\Component\Order\Order  // ✅ CORRECT
   ```

4. **Use \App::load()** for component instantiation
   ```php
   $order = \App::load('\\Component\\Order\\Order');  // ✅ CORRECT
   ```

### 실제 사용 방법

#### 자동으로 적용되는 것들:
```
"고도몰 Cart 컴포넌트 수정해줘"
→ Claude가 자동으로 올바른 패턴 적용

"이 쿼리 최적화해줘"  
→ godomall-db-optimizer 자동 실행

"코드 리뷰해줘"
→ godomall-reviewer 자동 실행
```

#### 수동으로 실행해야 하는 것들:
```bash
# 캐시 삭제 (템플릿 수정 후)
rm -rf data/cache/*
rm -rf data/compile/*

# PHP 문법 체크
php -l filename.php

# Bundle 클래스 상속 확인 (수동으로 파일 비교)
diff Bundle/Component/Order/Order.php module/Component/Order/Order.php
```

### Integration Benefits

- ✅ Automatic gd_debug validation prevents runtime errors
- ✅ PHP syntax checking on every save
- ✅ Automatic cache clearing for template changes
- ✅ Code review against 고도몰5 best practices
- ✅ Database query optimization suggestions
- ✅ Proper Bundle class extension verification

## Custom Modifications and Architecture Patterns

### Moacoms Customization Pattern

This codebase follows a consistent **Bundle extension pattern** where all customizations extend the original Godomall5 Bundle classes:

```php
// Standard Pattern: /module/Component/[ComponentName]/[ClassName].php
class Goods extends \Bundle\Component\Goods\Goods
{
    // Custom modifications with Moacoms comments
    // 모아컴즈 HD : YYYYMMDD : 설명
}
```

### Key Customized Components

#### Database Schema Extensions
- **DBTableField.php**: Extended to add custom fields like `likeCnt`, `delivery_period`, `duty_price`
- **Pattern**: Add fields with specific naming and comment structure
- **Location**: `module/Component/Database/DBTableField.php:38-50`

#### Core Business Logic Extensions
- **Cart.php**: Shopping cart customizations
- **Goods.php**: Product management enhancements  
- **Order.php**: Order processing modifications
- **Admin Controllers**: Extensive admin panel customizations

#### Frontend Template Structure
- **Primary Skin**: `leweekend_new` (active)
- **Backup Skin**: `leweekend_new_202404` (for comparison/rollback)
- **Legacy Skin**: `leweekend` (original)
- **Testing Skin**: `moment` (limited scope)

### Development Commands

```bash
# Check for Moacoms customizations
find . -name "*.php" -exec grep -l "모아컴즈" {} \;

# Find Bundle extensions (customization pattern)
find ./module -name "*.php" -exec grep -l "extends.*Bundle" {} \;

# Template debugging
find ./data/skin/front/leweekend_new -name "*.html"

# Cache management for template changes
rm -rf data/cache/* && rm -rf data/compile/*
```

### Critical Architecture Rules

1. **Never Modify Bundle Directory**: All customizations go in `/module/` directory
2. **Bundle Extension Pattern**: Always extend Bundle classes, never copy entire files
3. **Comment Standards**: Use `모아컴즈 HD : YYYYMMDD : 설명` format
4. **Namespace Consistency**: Maintain `Component\[Domain]\[Class]` structure

### Admin Panel Customizations

Key customized admin features:
- `/admin/goods/goods_register_option_stock.php` - Enhanced product options
- Batch operations for goods (B2B, duty, additional info)
- Custom category configuration
- Population/inventory management

### Template Integration Points

```php
// Template variable access pattern
{=gSess.memNm}           // User name
{? gSess.memNo}          // User login check  
{=includeFile("...")}    // Include other templates
```

### Database Integration

```php
// Custom field access via DBTableField extensions
$goods = \App::load('\\Component\\Goods\\Goods');
$arrField = DBTableField::tableGoods();
// Access custom fields: likeCnt, delivery_period, duty_price, etc.
```

### References

- Everything Claude Code configs: `/everything-claude-code/`

