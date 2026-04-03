<?php

namespace app\admin\model\excelenhance;

use think\Model;

class Task extends Model
{
    protected $name = 'excelenhance_task';
    protected $autoWriteTimestamp = 'int';

    protected $json = ['error_log'];

    public function getTypeList()
    {
        return ['import' => '导入', 'export' => '导出'];
    }

    public function getStatusList()
    {
        return [
            'pending'    => '等待中',
            'processing' => '处理中',
            'completed'  => '已完成',
            'failed'     => '失败',
        ];
    }
}
