<?php
namespace App\Services;

use App\Models\LecturerStudentsModel;
use App\ViewModels\LecturerStudentsViewModel as VM;
use App\ViewModels\PaginationViewModel;
use App\ViewModels\TopicCatalogViewModel;

final class LecturerStudentsService
{
    public function data(array $user, array $query): array
    {
        if (!in_array($user['vai_tro'] ?? '', [ROLE_GIANG_VIEN, ROLE_LANH_DAO], true)) {
            throw new TopicManagementException('Bạn không có quyền truy cập.', 403);
        }
        $teacher = (new \GiangVienModel())->getByNguoiDungId($user['id']);
        if (!$teacher) {
            throw new TopicManagementException('Tài khoản chưa có hồ sơ giảng viên.', 404);
        }
        $model = new LecturerStudentsModel();
        $filters = VM::filters($query);
        $total = $model->total((int)$teacher['id'], $filters);
        $pages = max(1, (int)ceil($total / 10));
        $filters['page'] = min($filters['page'], $pages);
        $offset = ($filters['page'] - 1) * 10;
        $rows = $model->page((int)$teacher['id'], $filters, $offset);
        $documents = [];
        foreach ($rows as $row) {
            $topic = TopicCatalogViewModel::topic($row);
            $topic['showCapacity'] = false;
            $documents[$topic['id']] = $topic;
        }
        $baseUrl = VM::url($filters, ['page'=>1]);
        $baseUrl = preg_replace('/&page=1$/', '', $baseUrl);
        return ['filters'=>$filters, 'total'=>$total, 'rows'=>$rows, 'counts'=>$model->counts((int)$teacher['id']),
            'from'=>$rows ? $offset + 1 : 0, 'to'=>$offset + count($rows), 'documents'=>$documents,
            'pagination'=>PaginationViewModel::create($filters['page'], $pages, $baseUrl) + ['label'=>'Phân trang sinh viên đã duyệt']];
    }
}
