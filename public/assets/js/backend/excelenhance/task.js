define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {
    var Controller = {
        index: function () {
            Table.api.init({
                extend: {
                    index_url: 'excelenhance/task/index' + location.search,
                    del_url: 'excelenhance/task/del',
                    table: 'excelenhance_task',
                }
            });

            var table = $("#table");
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id')},
                        {field: 'type', title: '类型', searchList: {"import": "导入", "export": "导出"}, formatter: Table.api.formatter.normal},
                        {field: 'table_name', title: '数据表', operate: 'LIKE'},
                        {field: 'filename', title: '文件名', operate: 'LIKE'},
                        {field: 'total_rows', title: '总行数'},
                        {field: 'success_rows', title: '成功'},
                        {field: 'error_rows', title: '失败'},
                        {field: 'status', title: __('Status'), searchList: {"pending": "等待中", "processing": "处理中", "completed": "已完成", "failed": "失败"}, formatter: Table.api.formatter.status},
                        {field: 'createtime', title: __('Createtime'), operate: 'RANGE', addclass: 'datetimerange', autocomplete: false, formatter: Table.api.formatter.datetime},
                        {
                            field: 'operate', title: __('Operate'), table: table,
                            events: Table.api.events.operate,
                            formatter: Table.api.formatter.operate,
                            buttons: [
                                {
                                    name: 'download',
                                    text: '',
                                    title: '下载',
                                    classname: 'btn btn-xs btn-success btn-ajax',
                                    icon: 'fa fa-download',
                                    url: 'excelenhance/task/download',
                                    visible: function (row) {
                                        return row.type === 'export' && row.status === 'completed';
                                    }
                                }
                            ]
                        }
                    ]
                ]
            });

            Table.api.bindevent(table);
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            }
        }
    };
    return Controller;
});
