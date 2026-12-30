<?php
namespace App\Services;

use App\Models\LeaderAnnouncementModel;
use App\ViewModels\LeaderAnnouncementViewModel as VM;
use App\ViewModels\PaginationViewModel;

final class LeaderAnnouncementService
{
    private LeaderAnnouncementModel $model;

    public function __construct()
    {
        if((\getCurrentUser()['vai_tro']??'')!==ROLE_LANH_DAO)throw new TopicManagementException('Bạn không có quyền truy cập.',403);
        $this->model=new LeaderAnnouncementModel();
    }

    public function data(array $query): array
    {
        $filters=VM::filters($query);$total=$this->model->total($filters);$pages=max(1,(int)ceil($total/20));
        $filters['page']=min($pages,$filters['page']);$offset=($filters['page']-1)*20;$rows=$this->model->page($filters,$offset);
        $states=[];$nextStates=[];
        foreach($rows as $row){$states[$row['id']]=\ThongBaoPolicy::state($row);$nextStates[$row['id']]=$row['trang_thai']==='mo'?'hidden':\ThongBaoPolicy::state(array_replace($row,['trang_thai'=>'mo']));}
        return ['filters'=>$filters,'rows'=>$rows,'states'=>$states,'nextStates'=>$nextStates,'counts'=>$this->model->counts(),'total'=>$total,'from'=>$rows?$offset+1:0,'to'=>$rows?$offset+count($rows):0,
            'pagination'=>PaginationViewModel::create($filters['page'],$pages,VM::url($filters,['page'=>0]))+['label'=>'Phân trang thông báo']];
    }

    public function target(int $id): array
    {
        $row=$this->model->target($id);if(!$row)throw new TopicManagementException('Không tìm thấy thông báo công khai.',404);return $row;
    }

    public function validate(array $input): array
    {
        $data=[];
        // The current database column is VARCHAR(255); keep UI/server limits aligned without a schema change.
        foreach(['tieu_de'=>['Tiêu đề',255],'noi_dung'=>['Nội dung',15000]] as $key=>[$label,$max]) {
            try {$value=\ThongBaoPolicy::text($input[$key]??'',$label,$max,true);
                if(!mb_check_encoding($value,'UTF-8')||strlen($value)>65535)throw new \DomainException($label.' quá dài hoặc không hợp lệ.');
                $data[$key]=$value;
            }catch(\DomainException $e){throw new TopicManagementException($e->getMessage(),422,[$key=>$e->getMessage()]);}
        }
        if(!is_string($input['loai']??null)||!isset(VM::TYPES[$input['loai']]))throw new TopicManagementException('Loại thông báo không hợp lệ.',422,['loai'=>'Vui lòng chọn loại thông báo.']);
        $data['loai']=$input['loai'];
        try {$data['trang_thai']=\ThongBaoPolicy::visibility($input['trang_thai']??'khoa');}
        catch(\DomainException $e){throw new TopicManagementException($e->getMessage(),422,['trang_thai'=>$e->getMessage()]);}
        try {$data+=\ThongBaoPolicy::dates($input);}
        catch(\DomainException $e){throw new TopicManagementException($e->getMessage(),422,['ngay_ket_thuc'=>$e->getMessage()]);}
        return $data;
    }

    public function save(array $input): void
    {
        $action=$input['action']??null;
        if(!in_array($action,['add','update','delete','toggle_status'],true))throw new TopicManagementException('Thao tác không hợp lệ.');
        $data=in_array($action,['add','update'],true)?$this->validate($input):[];$id=null;
        if($action!=='add') {$id=is_scalar($input['id']??null)?filter_var($input['id'],FILTER_VALIDATE_INT):false;if(!$id||$id<1)throw new TopicManagementException('Mã thông báo không hợp lệ.');}
        $db=\Database::getInstance()->getConnection();$db->beginTransaction();
        try {
            $this->model->lock();
            if($id) {$row=$this->model->target($id,true);if(!$row)throw new TopicManagementException('Không tìm thấy thông báo công khai.',404);
                if(!is_string($input['version']??null)||!hash_equals(VM::revision($row),$input['version']))throw new TopicManagementException('Thông báo đã thay đổi. Vui lòng tải lại trước khi lưu.',409);}
            $root=new \ThongBaoModel();
            if(in_array($action,['add','update'],true))$root->savePublicAnnouncement($id,$data);
            else $root->changePublicAnnouncement($id,$action);
            \auditSecurity('announcements.'.$action,$id);$db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
