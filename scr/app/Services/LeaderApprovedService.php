<?php
namespace App\Services;

use App\Models\LeaderApprovedModel;
use App\Models\LeaderReviewModel;
use App\ViewModels\LeaderApprovedViewModel as VM;
use App\ViewModels\PaginationViewModel;

final class LeaderApprovedService
{
    private LeaderApprovedModel $model;

    public function __construct()
    {
        if ((\getCurrentUser()['vai_tro']??'')!==ROLE_LANH_DAO) throw new TopicManagementException('Bạn không có quyền truy cập.',403);
        $this->model=new LeaderApprovedModel();
    }

    public function data(array $query): array
    {
        $f=VM::filters($query);
        if ($f['giang_vien']&&!(new LeaderReviewModel())->lecturer($f['giang_vien'])) $f['giang_vien']=0;
        $total=$this->model->total($f);
        $pages=max(1,(int)ceil($total/10));$f['page']=min($f['page'],$pages);
        $offset=($f['page']-1)*10;$rows=$this->model->page($f,$offset);
        $params=$f;unset($params['page']);
        $base=rtrim(BASE_URL.'lanh_dao/de_tai_da_duyet.php?'.http_build_query(array_filter($params,static fn($v)=>$v!==''&&$v!==0)),'?');
        return ['filters'=>$f,'rows'=>$rows,'total'=>$total,'from'=>$rows?$offset+1:0,'to'=>$rows?$offset+count($rows):0,
            'counts'=>$this->model->counts(),'lecturers'=>$this->model->lecturers($f['loai'],$f['giang_vien']),
            'pagination'=>PaginationViewModel::create($f['page'],$pages,$base)+['label'=>'Phân trang đề tài đã duyệt']];
    }

    public function approved(int $id): array
    {
        $row=$this->model->topic($id);
        if (!$row) throw new TopicManagementException('Đề tài không tồn tại.',404);
        if ($row['trang_thai']!==STATUS_DA_DUYET) throw new TopicManagementException('Đề tài không còn ở trạng thái đã duyệt. Vui lòng tải lại danh sách.',409);
        return $row;
    }

    public function students(int $id): array
    {
        $this->approved($id);
        return $this->model->students($id);
    }
}
