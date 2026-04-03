# FastAdmin Excel增强插件

FastAdmin Excel数据导入导出增强插件，基于PhpSpreadsheet，提供比原生更强大的Excel处理能力。

## 功能特性

- **模板导出** - 预设导出模板，一键生成格式化的Excel文件
- **智能导入** - 支持字段映射、数据验证、错误报告
- **导入模板生成** - 自动生成带示例和批注的导入模板
- **任务记录** - 完整的导入导出历史记录和错误日志
- **多格式支持** - 支持 xlsx / xls / csv 三种格式
- **美观样式** - 自动表头样式、隔行变色、冻结首行

## 安装

将插件目录复制到 FastAdmin 的 `addons/excelenhance/` 目录下，在后台插件管理中安装启用。

## 使用方法

在控制器中调用 `ExcelService`：

```php
use addons\excelenhance\library\ExcelService;

// 导出
$headers = [
    ['field' => 'id', 'title' => '编号', 'width' => 10],
    ['field' => 'name', 'title' => '姓名', 'width' => 20],
    ['field' => 'createtime', 'title' => '创建时间', 'format' => 'datetime'],
];
$data = \think\Db::name('user')->select();
ExcelService::download($headers, $data, '用户列表');

// 导入
$result = ExcelService::import($filePath, [
    '姓名' => 'name',
    '邮箱' => 'email',
], [
    'name'  => 'required',
    'email' => 'required|email',
]);

// 生成导入模板
ExcelService::template([
    ['field' => 'name', 'title' => '姓名', 'example' => '张三', 'tip' => '必填'],
    ['field' => 'email', 'title' => '邮箱', 'example' => 'test@qq.com', 'tip' => '必填，邮箱格式'],
], '用户导入模板');
```

## 定价

¥19.90

## 作者

yigebibi
