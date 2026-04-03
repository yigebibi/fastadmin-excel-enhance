<?php

namespace app\admin\controller\excelenhance;

use app\common\controller\Backend;

/**
 * 导入导出任务记录
 */
class Task extends Backend
{
    protected $model = null;
    protected $searchFields = 'id,filename,table_name';

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\excelenhance\Task;
    }

    /**
     * 下载导出文件
     */
    public function download($ids = null)
    {
        $row = $this->model->get($ids);
        if (!$row || !is_file(ROOT_PATH . 'public' . $row['filepath'])) {
            $this->error(__('No results were found'));
        }
        $filepath = ROOT_PATH . 'public' . $row['filepath'];
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment;filename="' . $row['filename'] . '"');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }
}
