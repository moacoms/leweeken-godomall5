-- 고도몰5 커스텀 테이블 생성 스크립트
-- 작성일: 2024-12-21
-- 작성자: 모아컴즈 HD

-- ========================================
-- 작업 1: 네이버 EP 리뷰 예외 상품 테이블
-- ========================================
CREATE TABLE IF NOT EXISTS `es_naver_ep_review_exception` (
  `goodsNo` INT(10) UNSIGNED NOT NULL COMMENT '상품번호',
  `memo` VARCHAR(255) DEFAULT NULL COMMENT '메모',
  `regDt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '등록일',
  `modDt` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP COMMENT '수정일',
  PRIMARY KEY (`goodsNo`),
  INDEX `idx_goodsNo` (`goodsNo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='네이버 EP 리뷰 예외 상품 관리';

-- ========================================
-- 작업 2: 슈퍼 리뷰어 관리 테이블
-- ========================================
CREATE TABLE IF NOT EXISTS `es_super_reviewer` (
  `sno` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '일련번호',
  `memNo` INT(10) UNSIGNED NOT NULL COMMENT '회원번호',
  `memId` VARCHAR(50) NOT NULL COMMENT '회원아이디',
  `memNm` VARCHAR(50) DEFAULT NULL COMMENT '회원명',
  `isActive` ENUM('y','n') DEFAULT 'y' COMMENT '활성화여부',
  `memo` VARCHAR(255) DEFAULT NULL COMMENT '메모',
  `regDt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '등록일',
  `modDt` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP COMMENT '수정일',
  PRIMARY KEY (`sno`),
  UNIQUE KEY `uk_memNo` (`memNo`),
  INDEX `idx_memId` (`memId`),
  INDEX `idx_isActive` (`isActive`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='슈퍼 리뷰어 관리';

-- ========================================
-- 작업 2: 슈퍼 리뷰어 활동 로그 테이블
-- ========================================
CREATE TABLE IF NOT EXISTS `es_super_reviewer_log` (
  `sno` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '일련번호',
  `boardSno` INT(10) UNSIGNED NOT NULL COMMENT '게시글번호',
  `goodsNo` INT(10) UNSIGNED NOT NULL COMMENT '상품번호',
  `realMemNo` INT(10) UNSIGNED NOT NULL COMMENT '실제회원번호',
  `realMemId` VARCHAR(50) NOT NULL COMMENT '실제회원아이디',
  `customWriter` VARCHAR(100) DEFAULT NULL COMMENT '커스텀작성자명',
  `writerIp` VARCHAR(45) NOT NULL COMMENT '작성자IP',
  `regDt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '등록일',
  PRIMARY KEY (`sno`),
  INDEX `idx_boardSno` (`boardSno`),
  INDEX `idx_goodsNo` (`goodsNo`),
  INDEX `idx_realMemNo` (`realMemNo`),
  INDEX `idx_regDt` (`regDt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='슈퍼 리뷰어 활동 로그';

-- ========================================
-- 추가 인덱스 및 외래키 제약 (선택사항)
-- ========================================
-- ALTER TABLE `es_super_reviewer` 
-- ADD CONSTRAINT `fk_super_reviewer_member` 
-- FOREIGN KEY (`memNo`) REFERENCES `es_member` (`memNo`) ON DELETE CASCADE;

-- ALTER TABLE `es_super_reviewer_log`
-- ADD CONSTRAINT `fk_super_reviewer_log_member`
-- FOREIGN KEY (`realMemNo`) REFERENCES `es_member` (`memNo`) ON DELETE CASCADE;