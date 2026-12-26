<?php

return [

    'column_manager' => [
        'position' => 'Vị trí :position trên :count.',
        'position_in_group' => 'Vị trí :position trên :count trong :group.',
        'reordered' => 'Đã di chuyển cột :column đến vị trí :position trên :count.',
        'reordered_deferred' => 'Đã di chuyển cột :column đến vị trí :position trên :count. Nhấn Áp dụng để lưu thay đổi.',
        'reordered_in_group' => 'Đã di chuyển cột :column đến vị trí :position trên :count trong :group.',
        'reordered_in_group_deferred' => 'Đã di chuyển cột :column đến vị trí :position trên :count trong :group. Nhấn Áp dụng để lưu thay đổi.',

        'actions' => [
            'move_up' => [
                'label' => 'Di chuyển cột :column lên',
            ],
            'move_down' => [
                'label' => 'Di chuyển cột :column xuống',
            ],
            'reorder' => [
                'label' => 'Sắp xếp lại cột',
            ],
        ],
    ],

    'columns' => [
        'editable' => [
            'saving' => 'Đang lưu thay đổi...',
            'saved' => 'Đã lưu thay đổi.',
            'failure' => 'Không thể xác nhận đã lưu. Vui lòng tải lại trang trước khi thử lại.',
            'unavailable' => 'Mục này không còn có thể chỉnh sửa.',
        ],

        'icon' => [
            'boolean' => [
                'true' => 'Có',
                'false' => 'Không',
            ],
        ],

        'select' => [
            'loading_message' => 'Đang tải...',
            'no_options_message' => 'Không có tùy chọn khả dụng.',
            'no_search_results_message' => 'Không có tùy chọn nào khớp tìm kiếm.',
            'placeholder' => 'Chọn một tùy chọn',
            'searching_message' => 'Đang tìm kiếm...',
            'search_prompt' => 'Nhập để tìm kiếm',
        ],
    ],

    'actions' => [
        'reorder_record' => [
            'label' => 'Sắp xếp lại mục :key',
        ],
        'move_record_up' => [
            'label' => 'Di chuyển :label lên',
        ],
        'move_record_down' => [
            'label' => 'Di chuyển :label xuống',
        ],
        'toggle_record_content' => [
            'label' => 'Mở rộng/thu gọn mục :key',
        ],
    ],

    'loading' => 'Đang tải...',

    'reordering' => [
        'position' => ':label, vị trí :position trên :count.',
        'moved' => 'Đã di chuyển :label đến vị trí :position trên :count.',
    ],

    'result_count' => '{0} Không có kết quả|{1} :count kết quả|[2,*] :count kết quả',

];
