<?php

namespace addons\excelenhance;

use app\common\library\Menu;
use think\Addons;

/**
 * Excel数据导入导出增强插件
 */
class Excelenhance extends Addons
{
    protected $menu = [
        [
            'name'    => 'excelenhance',
            'title'   => 'Excel增强',
            'icon'    => 'fa fa-file-excel-o',
            'ismenu'  => 1,
            'weigh'   => 0,
            'remark'  => 'Excel数据导入导出增强管理',
            'sublist' => [
                [
                    'name'    => 'excelenhance/template',
                    'title'   => '导出模板管理',
                    'icon'    => 'fa fa-list',
                    'ismenu'  => 1,
                    'weigh'   => 100,
                    'sublist' => [
                        ['name' => 'excelenhance/template/index', 'title' => '查看'],
                        ['name' => 'excelenhance/template/add', 'title' => '添加'],
                        ['name' => 'excelenhance/template/edit', 'title' => '编辑'],
                        ['name' => 'excelenhance/template/del', 'title' => '删除'],
                    ]
                ],
                [
                    'name'    => 'excelenhance/task',
                    'title'   => '导入导出记录',
                    'icon'    => 'fa fa-history',
                    'ismenu'  => 1,
                    'weigh'   => 90,
                    'sublist' => [
                        ['name' => 'excelenhance/task/index', 'title' => '查看'],
                        ['name' => 'excelenhance/task/del', 'title' => '删除'],
                        ['name' => 'excelenhance/task/download', 'title' => '下载'],
                    ]
                ],
            ]
        ]
    ];

    /**
     * 插件安装方法
     */
    public function install()
    {
        Menu::create($this->menu);
        return true;
    }

    /**
     * 插件卸载方法
     */
    public function uninstall()
    {
        Menu::delete('excelenhance');
        return true;
    }

    /**
     * 插件启用方法
     */
    public function enable()
    {
        Menu::enable('excelenhance');
        return true;
    }

    /**
     * 插件禁用方法
     */
    public function disable()
    {
        Menu::disable('excelenhance');
        return true;
    }
}
