<?php

namespace app\admin\model\excelenhance;

use think\Model;

class Template extends Model
{
    protected $name = 'excelenhance_template';
    protected $autoWriteTimestamp = 'int';

    // 自动JSON转换
    protected $json = ['headers', 'conditions'];

    public function getStatusList()
    {
        return ['normal' => __('Normal'), 'hidden' => __('Hidden')];
    }
}
