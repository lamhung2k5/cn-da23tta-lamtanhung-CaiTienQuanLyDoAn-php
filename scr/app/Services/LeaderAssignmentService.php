<?php
namespace App\Services;
use App\Models\LeaderAssignmentModel;
use App\ViewModels\LeaderAssignmentViewModel as VM;
use App\ViewModels\PaginationViewModel;
final class LeaderAssignmentService
{
    private LeaderAssignmentModel $model;
    public function __construct(){if((\getCurrentUser()['vai_tro']??'')!==ROLE_LANH_DAO)throw new TopicManagementException('Bạn không có quyền truy cập.',403);$this->model=new LeaderAssignmentModel();}
    public function data(array $query): array {
        $f=VM::filters($query);$teachers=$this->model->lecturers();$ids=array_map('intval',array_column($teachers,'id'));foreach(['giang_vien','gv_cham'] as $k)if(!in_array($f[$k],$ids,true))$f[$k]=0;
        $total=$this->model->total($f);$pages=max(1,(int)ceil($total/10));$f['page']=min($pages,$f['page']);$offset=($f['page']-1)*10;$rows=$this->model->page($f,$offset);$params=$f;unset($params['page']);
        return ['filters'=>$f,'rows'=>$rows,'lecturers'=>$teachers,'counts'=>$this->model->counts(),'progress'=>$this->model->progress($f['loai']),'total'=>$total,'from'=>$rows?$offset+1:0,'to'=>$rows?$offset+count($rows):0,'pagination'=>PaginationViewModel::create($f['page'],$pages,rtrim(BASE_URL.'lanh_dao/danh_sach_phan_cong.php?'.http_build_query(array_filter($params,static fn($v)=>$v!==''&&$v!==0)),'?'))+['label'=>'Phân trang phân công chấm']];
    }
    public function save(array $input): array {
        if(isset($input['action'])&&$input['action']!=='phan_cong')throw new TopicManagementException('Thao tác không hợp lệ.');
        $id=is_scalar($input['dang_ky_id']??null)?filter_var($input['dang_ky_id'],FILTER_VALIDATE_INT):false;
        $teacher=is_scalar($input['giang_vien_cham_id']??null)?filter_var($input['giang_vien_cham_id'],FILTER_VALIDATE_INT):false;
        if(!$id||$id<1||$teacher===false||$teacher<0)throw new TopicManagementException('Thông tin phân công không hợp lệ.');
        $version=$input['version']??null;if(!is_string($version)||!preg_match('/^[a-f0-9]{64}$/D',$version))throw new TopicManagementException('Dữ liệu đã thay đổi. Vui lòng tải lại danh sách.',409);
        $db=\Database::getInstance()->getConnection();$db->beginTransaction();
        try {
            $row=$this->model->lockRegistration($id);
            if(!$row)throw new TopicManagementException('Đăng ký không tồn tại.',404);
            if($row['trang_thai']!==STATUS_DA_DUYET)throw new TopicManagementException('Đăng ký không còn được duyệt. Vui lòng tải lại danh sách.',409);
            if(!hash_equals(VM::revision($row),$version))throw new TopicManagementException('Phân công đã được cập nhật. Vui lòng tải lại danh sách.',409);
            if($teacher&&!$this->model->lockLecturer($teacher))throw new TopicManagementException('Giảng viên không tồn tại.',404);
            if((int)($row['giang_vien_cham_id']??0)!==$teacher)$this->model->updateGrader($id,$teacher?:null);
            $db->commit();return ['message'=>$teacher?'Đã lưu phân công giảng viên chấm.':'Đã hủy phân công giảng viên chấm.'];
        }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
    }
}
