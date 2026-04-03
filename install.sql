-- Excel导出模板表
CREATE TABLE IF NOT EXISTS `__PREFIX__excelenhance_template` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '模板名称',
  `table_name` varchar(100) NOT NULL DEFAULT '' COMMENT '关联数据表',
  `headers` text COMMENT '表头配置(JSON)',
  `conditions` text COMMENT '筛选条件(JSON)',
  `sort_field` varchar(50) NOT NULL DEFAULT 'id' COMMENT '排序字段',
  `sort_order` enum('asc','desc') NOT NULL DEFAULT 'desc' COMMENT '排序方式',
  `status` enum('normal','hidden') NOT NULL DEFAULT 'normal' COMMENT '状态',
  `admin_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '创建人ID',
  `createtime` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `updatetime` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `table_name` (`table_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Excel导出模板';

-- 导入导出任务记录表
CREATE TABLE IF NOT EXISTS `__PREFIX__excelenhance_task` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type` enum('import','export') NOT NULL DEFAULT 'export' COMMENT '类型',
  `template_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '模板ID',
  `table_name` varchar(100) NOT NULL DEFAULT '' COMMENT '数据表',
  `filename` varchar(255) NOT NULL DEFAULT '' COMMENT '文件名',
  `filepath` varchar(500) NOT NULL DEFAULT '' COMMENT '文件路径',
  `total_rows` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '总行数',
  `success_rows` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '成功行数',
  `error_rows` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '失败行数',
  `error_log` text COMMENT '错误日志(JSON)',
  `status` enum('pending','processing','completed','failed') NOT NULL DEFAULT 'pending' COMMENT '状态',
  `admin_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '操作人ID',
  `createtime` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `updatetime` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  KEY `type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='导入导出任务记录';
