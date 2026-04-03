<?php

namespace addons\excelenhance\library;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use think\Db;

/**
 * Excel导入导出核心服务类
 */
class ExcelService
{
    /**
     * 根据模板导出数据
     *
     * @param array  $headers    表头配置 [['field'=>'id','title'=>'编号','width'=>15], ...]
     * @param array  $data       数据数组
     * @param string $filename   文件名（不含扩展名）
     * @param string $format     格式 xlsx/xls/csv
     * @param array  $options    额外选项 ['title'=>'工作表名', 'freeze'=>true]
     * @return string 生成的文件路径
     */
    public static function export($headers, $data, $filename = '', $format = 'xlsx', $options = [])
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($options['title'] ?? '数据导出');

        // 写入表头
        $col = 1;
        foreach ($headers as $header) {
            $cell = $sheet->getCellByColumnAndRow($col, 1);
            $cell->setValue($header['title'] ?? $header['field']);

            // 设置列宽
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            if (!empty($header['width'])) {
                $sheet->getColumnDimension($colLetter)->setWidth($header['width']);
            } else {
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }
            $col++;
        }

        // 表头样式
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9D9D9']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // 冻结首行
        if ($options['freeze'] ?? true) {
            $sheet->freezePane('A2');
        }

        // 写入数据
        $row = 2;
        foreach ($data as $item) {
            $col = 1;
            foreach ($headers as $header) {
                $field = $header['field'];
                $value = $item[$field] ?? '';

                // 数据格式化
                if (!empty($header['format'])) {
                    $value = self::formatValue($value, $header['format']);
                }

                $sheet->setCellValueByColumnAndRow($col, $row, $value);
                $col++;
            }

            // 隔行变色
            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F2F6FC');
            }
            $row++;
        }

        // 数据区域边框
        if ($row > 2) {
            $dataLastRow = $row - 1;
            $sheet->getStyle("A2:{$lastCol}{$dataLastRow}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E8E8E8']]],
            ]);
        }

        // 生成文件
        $config = get_addon_config('excelenhance');
        $savePath = ROOT_PATH . 'public' . ($config['template_path'] ?? '/uploads/exceltpl/');
        if (!is_dir($savePath)) {
            mkdir($savePath, 0755, true);
        }

        $filename = $filename ?: 'export_' . date('YmdHis');
        $fullname = $filename . '.' . $format;
        $filepath = $savePath . $fullname;

        $writer = self::getWriter($spreadsheet, $format);
        $writer->save($filepath);

        return ($config['template_path'] ?? '/uploads/exceltpl/') . $fullname;
    }

    /**
     * 导入Excel文件并返回数据
     *
     * @param string $filePath   文件绝对路径
     * @param array  $fieldMap   字段映射 ['Excel列名' => 'db_field', ...]
     * @param array  $rules      验证规则 ['db_field' => 'required|number', ...]
     * @return array ['data' => [...], 'errors' => [...]]
     */
    public static function import($filePath, $fieldMap = [], $rules = [])
    {
        if (!is_file($filePath)) {
            throw new \Exception('文件不存在: ' . $filePath);
        }

        $config = get_addon_config('excelenhance');
        $maxRows = intval($config['import_max_rows'] ?? 5000);

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        if (empty($rows)) {
            throw new \Exception('文件内容为空');
        }

        // 获取表头（第一行）
        $headerRow = array_shift($rows);
        $headerRow = array_map('trim', $headerRow);

        // 检查行数限制
        if (count($rows) > $maxRows) {
            throw new \Exception("数据行数超过限制（最大{$maxRows}行），当前" . count($rows) . '行');
        }

        $data = [];
        $errors = [];
        $rowIndex = 2; // 从第2行开始（第1行是表头）

        foreach ($rows as $row) {
            $item = [];
            $rowErrors = [];

            foreach ($headerRow as $colKey => $colName) {
                $colName = trim($colName);
                if (empty($colName)) {
                    continue;
                }

                // 字段映射：如果有映射规则用映射后的字段名，否则用原列名
                $dbField = $fieldMap[$colName] ?? $colName;
                $value = isset($row[$colKey]) ? trim($row[$colKey]) : '';
                $item[$dbField] = $value;

                // 字段验证
                if (!empty($rules[$dbField])) {
                    $error = self::validateField($dbField, $value, $rules[$dbField], $rowIndex);
                    if ($error) {
                        $rowErrors[] = $error;
                    }
                }
            }

            if (!empty($rowErrors)) {
                $errors[] = ['row' => $rowIndex, 'errors' => $rowErrors];
            } else {
                $data[] = $item;
            }

            $rowIndex++;
        }

        return ['data' => $data, 'errors' => $errors, 'total' => $rowIndex - 2];
    }

    /**
     * 生成导入模板（空表头文件供用户下载填写）
     *
     * @param array  $headers  表头配置
     * @param string $filename 文件名
     * @param string $format   格式
     * @return string 文件路径
     */
    public static function template($headers, $filename = 'import_template', $format = 'xlsx')
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('导入模板');

        $col = 1;
        foreach ($headers as $header) {
            $cell = $sheet->getCellByColumnAndRow($col, 1);
            $cell->setValue($header['title'] ?? $header['field']);

            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $sheet->getColumnDimension($colLetter)->setWidth($header['width'] ?? 18);

            // 如果有示例值，写到第二行
            if (!empty($header['example'])) {
                $sheet->setCellValueByColumnAndRow($col, 2, $header['example']);
                $sheet->getStyle($colLetter . '2')->getFont()->setColor(
                    new \PhpOffice\PhpSpreadsheet\Style\Color('FF999999')
                );
            }

            // 如果有备注，添加批注
            if (!empty($header['tip'])) {
                $sheet->getComment($colLetter . '1')->getText()->createTextRun($header['tip']);
            }

            $col++;
        }

        // 表头样式
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '5B9BD5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $config = get_addon_config('excelenhance');
        $savePath = ROOT_PATH . 'public' . ($config['template_path'] ?? '/uploads/exceltpl/');
        if (!is_dir($savePath)) {
            mkdir($savePath, 0755, true);
        }

        $fullname = $filename . '.' . $format;
        $filepath = $savePath . $fullname;

        $writer = self::getWriter($spreadsheet, $format);
        $writer->save($filepath);

        return ($config['template_path'] ?? '/uploads/exceltpl/') . $fullname;
    }

    /**
     * 直接输出到浏览器下载
     */
    public static function download($headers, $data, $filename = '', $format = 'xlsx')
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 写表头
        $col = 1;
        foreach ($headers as $header) {
            $sheet->setCellValueByColumnAndRow($col, 1, $header['title'] ?? $header['field']);
            $col++;
        }

        // 写数据
        $row = 2;
        foreach ($data as $item) {
            $col = 1;
            foreach ($headers as $header) {
                $value = $item[$header['field']] ?? '';
                if (!empty($header['format'])) {
                    $value = self::formatValue($value, $header['format']);
                }
                $sheet->setCellValueByColumnAndRow($col, $row, $value);
                $col++;
            }
            $row++;
        }

        $filename = $filename ?: 'download_' . date('YmdHis');
        $fullname = $filename . '.' . $format;

        $contentTypes = [
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'  => 'application/vnd.ms-excel',
            'csv'  => 'text/csv',
        ];

        header('Content-Type: ' . ($contentTypes[$format] ?? $contentTypes['xlsx']));
        header('Content-Disposition: attachment;filename="' . $fullname . '"');
        header('Cache-Control: max-age=0');

        $writer = self::getWriter($spreadsheet, $format);
        $writer->save('php://output');
        exit;
    }

    /**
     * 获取Writer
     */
    private static function getWriter(Spreadsheet $spreadsheet, $format)
    {
        switch ($format) {
            case 'xls':
                return new Xls($spreadsheet);
            case 'csv':
                $writer = new Csv($spreadsheet);
                $writer->setEnclosure('"');
                $writer->setDelimiter(',');
                $writer->setUseBOM(true); // 支持中文
                return $writer;
            default:
                return new Xlsx($spreadsheet);
        }
    }

    /**
     * 格式化值
     */
    private static function formatValue($value, $format)
    {
        switch ($format) {
            case 'datetime':
                return is_numeric($value) ? date('Y-m-d H:i:s', $value) : $value;
            case 'date':
                return is_numeric($value) ? date('Y-m-d', $value) : $value;
            case 'number':
                return number_format($value, 2);
            default:
                return $value;
        }
    }

    /**
     * 验证字段
     */
    private static function validateField($field, $value, $rule, $row)
    {
        $rules = explode('|', $rule);
        foreach ($rules as $r) {
            switch ($r) {
                case 'required':
                    if ($value === '' || $value === null) {
                        return "第{$row}行 [{$field}] 不能为空";
                    }
                    break;
                case 'number':
                    if ($value !== '' && !is_numeric($value)) {
                        return "第{$row}行 [{$field}] 必须是数字";
                    }
                    break;
                case 'email':
                    if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        return "第{$row}行 [{$field}] 邮箱格式不正确";
                    }
                    break;
                case 'phone':
                    if ($value !== '' && !preg_match('/^1[3-9]\d{9}$/', $value)) {
                        return "第{$row}行 [{$field}] 手机号格式不正确";
                    }
                    break;
            }
        }
        return null;
    }
}
