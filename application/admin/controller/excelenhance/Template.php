<?php

namespace app\admin\controller\excelenhance;

use app\common\controller\Backend;

/**
 * Excel导出模板管理
 */
class Template extends Backend
{
    protected $model = null;
    protected $searchFields = 'id,name,table_name';

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\excelenhance\Template;
    }

    /**
     * 获取数据库所有表名（用于下拉选择）
     */
    public function get_table_list()
    {
        $tables = \think\Db::query("SHOW TABLES");
        $list = [];
        foreach ($tables as $table) {
            $name = array_values($table)[0];
            $list[] = ['id' => $name, 'name' => $name];
        }
        $this->success('', null, $list);
    }

    /**
     * 获取指定表的字段列表
     */
    public function get_fields()
    {
        $table = $this->request->request('table_name');
        if (!$table) {
            $this->error(__('Parameter %s can not be empty', 'table_name'));
        }
        $fields = \think\Db::query("SHOW FULL COLUMNS FROM `{$table}`");
        $list = [];
        foreach ($fields as $field) {
            $list[] = [
                'field'   => $field['Field'],
                'type'    => $field['Type'],
                'comment' => $field['Comment'] ?: $field['Field'],
            ];
        }
        $this->success('', null, $list);
    }
}
