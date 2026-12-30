<?php
namespace App\Services;
use App\Models\TopicManagementModel as Model;use App\ViewModels\TopicManagementViewModel as VM;
final class TopicManagementService
{
    private Model $model;private array $user;private array $teacher;
    public function __construct()
    {
        $this->user=\getCurrentUser()??[];
        if(!in_array($this->user['vai_tro']??'', [ROLE_GIANG_VIEN,ROLE_LANH_DAO],true))throw new TopicManagementException('Bạn không có quyền truy cập.',403);
        $this->teacher=(new \GiangVienModel())->getByNguoiDungId($this->user['id'])?:[];
        if(!$this->teacher)throw new TopicManagementException('Tài khoản chưa có hồ sơ giảng viên.',404);$this->model=new Model();
    }
    public function owned(int $id,bool $lock=false): array
    {
        $row=$this->model->owned((int)$this->teacher['id'],$id,$lock);if(!$row)throw new TopicManagementException('Đề tài không tồn tại hoặc không thuộc quyền truy cập.',404);return $row;
    }
    public function listing(array $query): array
    {
        $f=VM::filters($query);$total=$this->model->countFiltered((int)$this->teacher['id'],$f);$pages=max(1,(int)ceil($total/10));$f['page']=min($f['page'],$pages);$rows=$this->model->page((int)$this->teacher['id'],$f,($f['page']-1)*10);
        $stateCounts=[];foreach(['']+array_combine(array_keys(VM::STATES),array_keys(VM::STATES)) as $state)$stateCounts[$state?:'all']=$this->model->countFiltered((int)$this->teacher['id'],['trang_thai'=>(string)$state]+$f);
        $base=VM::url(array_replace($f,['page'=>1]));$base=preg_replace('/[&?]page=1$/','',$base);
        return ['filters'=>$f,'total'=>$total,'from'=>$rows?($f['page']-1)*10+1:0,'to'=>($f['page']-1)*10+count($rows),'topics'=>array_map([VM::class,'topic'],$rows),'counts'=>$this->model->counts((int)$this->teacher['id']),'stateCounts'=>$stateCounts,
          'pagination'=>\App\ViewModels\PaginationViewModel::create($f['page'],$pages,$base)+['label'=>'Phân trang đề tài']];
    }
    public function form(?int $id,string $preset=''): array
    {
        $row=$id?$this->owned($id):null;
        if($row&&!in_array($row['trang_thai'],['nhap','tu_choi'],true))throw new TopicManagementException('Chỉ được sửa đề tài nháp hoặc bị từ chối.',409);
        return VM::formData($row,$preset)+['counts'=>$this->model->counts((int)$this->teacher['id'])];
    }
    public function students(int $id): array{$this->owned($id);return $this->model->students((int)$this->teacher['id'],$id);}
    private function validate(array $input): array
    {
        $data=[];$errors=[];
        foreach(VM::TEXT as $key=>$label){if(isset($input[$key])&&!is_string($input[$key])){$errors[$key]=$label.' không hợp lệ.';$data[$key]='';continue;}$data[$key]=trim($input[$key]??'');
            if($key==='tieu_de'&&mb_strlen($data[$key],'UTF-8')>500)$errors[$key]='Tên đề tài tối đa 500 ký tự.';
            if($key!=='tieu_de'&&strlen($data[$key])>65535)$errors[$key]='Nội dung quá dài để lưu. Vui lòng rút gọn.';
        }
        foreach(['tieu_de','mo_ta'] as $key)if($data[$key]==='')$errors[$key]='Vui lòng nhập '.mb_strtolower(VM::TEXT[$key],'UTF-8').'.';
        $type=$input['he_dao_tao']??'';if(!is_string($type)||!isset(VM::TYPES[$type]))$errors['he_dao_tao']='Vui lòng chọn hệ đào tạo.';else$data['he_dao_tao']=$type;
        $majors=$input['chuyen_nganh']??[];if(is_string($majors))$majors=[$majors];
        if(!is_array($majors)||count($majors)>30||array_filter($majors,static fn($m)=>!is_string($m)))$errors['chuyen_nganh']='Ngành áp dụng không hợp lệ.';
        else{$data['chuyen_nganh']=implode(', ',array_values(array_unique(array_filter(array_map('trim',$majors),static fn($s)=>$s!==''))));if(mb_strlen($data['chuyen_nganh'],'UTF-8')>255)$errors['chuyen_nganh']='Ngành áp dụng quá dài để lưu.';}
        if($errors)throw new TopicManagementException('Vui lòng kiểm tra các trường được đánh dấu.',422,$errors);return $data;
    }
    private function transact(callable $work): mixed
    {
        $db=\Database::getInstance()->getConnection();$db->beginTransaction();try{if(!$this->model->lockTeacher((int)$this->teacher['id'],(int)$this->user['id']))throw new TopicManagementException('Hồ sơ giảng viên đã thay đổi.',409);$result=$work();$db->commit();return $result;}catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    private function notify(array $row): void
    {
        foreach((new \LanhDaoModel())->findAll() as $leader)(new \ThongBaoModel())->taoThongBao($leader['nguoi_dung_id'],'Đề tài mới chờ duyệt','Giảng viên '.$this->user['ho_ten'].' đã gửi đề tài “'.$row['tieu_de'].'” chờ duyệt.','warning','lanh_dao/duyet_de_tai.php');
    }
    private function checkVersion(array $row,array $input): void
    {
        if(isset($input['version'])&&(!is_string($input['version'])||!hash_equals(VM::revision($row),$input['version'])))throw new TopicManagementException('Đề tài vừa được cập nhật. Vui lòng tải lại thông tin trước khi tiếp tục.',409);
    }
    public function mutate(string $op,array $input): array
    {
        if($op==='bulk'){
            $ids=$input['ids']??$input['selected_topics']??[];
            if(!is_array($ids)||!$ids||count($ids)>200)throw new TopicManagementException('Vui lòng chọn đề tài hợp lệ.');$valid=[];
            foreach($ids as $id){if(!is_scalar($id)||!filter_var($id,FILTER_VALIDATE_INT)||((int)$id)<1)throw new TopicManagementException('Danh sách đề tài không hợp lệ.');$valid[(int)$id]=(int)$id;}
            $success=[];$errors=[];foreach($valid as $id){try{$success[]=$this->mutate('submit',['id'=>$id]);}catch(TopicManagementException $e){$errors[]=['id'=>$id,'message'=>$e->getMessage()];}catch(\Throwable $e){\safeError($e);$errors[]=['id'=>$id,'message'=>'Không thể gửi duyệt đề tài này.'];}}
            return ['message'=>'Đã gửi duyệt '.count($success).' / '.count($valid).' đề tài.','partial'=>(bool)$errors,'errors'=>$errors,'successCount'=>count($success),'id'=>0];
        }
        if(!in_array($op,['create','edit','submit','delete'],true))throw new TopicManagementException('Thao tác không hợp lệ.');
        $data=in_array($op,['create','edit'],true)?$this->validate($input):[];
        $id=$input['id']??0;if($op!=='create'&&(!is_scalar($id)||!filter_var($id,FILTER_VALIDATE_INT)||(int)$id<1))throw new TopicManagementException('Đề tài không hợp lệ.');
        return $this->transact(function()use($op,$input,$data,$id){
            $topics=new \DeTaiModel();$row=$op==='create'?null:$this->owned((int)$id,true);if($row)$this->checkVersion($row,$input);
            if($op==='create'){
                try{$id=$topics->createDeTai($data+['ten_de_tai'=>$data['tieu_de'],'giang_vien_id'=>$this->teacher['id'],'so_luong_sv'=>1,'trang_thai'=>STATUS_NHAP,'nam_hoc'=>date('Y').'-'.(date('Y')+1),'hoc_ky'=>'HK'.(date('n')<=6?'2':'1')]);}
                catch(\PDOException $e){throw $e;}catch(\Exception $e){throw new TopicManagementException($e->getMessage(),422,[str_contains($e->getMessage(),'giới hạn')?'he_dao_tao':'tieu_de'=>$e->getMessage()]);}
                return ['id'=>(int)$id,'message'=>'Đã lưu nháp đề tài.'];
            }
            $state=$row['trang_thai'];
            if($op==='edit'){
                if(!in_array($state,['nhap','tu_choi'],true))throw new TopicManagementException('Không thể sửa đề tài đã gửi duyệt hoặc đã được duyệt.',409);
                $intent=$input['intent']??'save';if(!in_array($intent,['save','save_submit'],true))throw new TopicManagementException('Thao tác lưu không hợp lệ.');
                $status=$intent==='save_submit'?STATUS_CHO_DUYET:STATUS_NHAP;
                $topics->update($id,$data+['ten_de_tai'=>$data['tieu_de'],'trang_thai'=>$status,'ly_do_tu_choi'=>null]);if($status===STATUS_CHO_DUYET)$this->notify($data);
                return ['id'=>(int)$id,'message'=>$status===STATUS_CHO_DUYET?'Đã lưu và gửi đề tài chờ duyệt.':'Đã lưu nháp đề tài.'];
            }
            if($op==='submit'){
                if($state!=='nhap')throw new TopicManagementException('Chỉ có thể gửi duyệt đề tài nháp.',409);$topics->guiChoDuyet($id);$this->notify($row);return ['id'=>(int)$id,'message'=>'Đã gửi đề tài chờ duyệt.'];
            }
            if(!in_array($state,['nhap','tu_choi'],true)||(int)$row['accepted']>0||(int)$row['so_luong_da_dang_ky']>0)throw new TopicManagementException('Không thể xóa đề tài ở trạng thái hiện tại hoặc đã có sinh viên được duyệt.',409);
            $topics->delete($id);return ['id'=>(int)$id,'deleted'=>true,'message'=>'Đã xóa đề tài.'];
        });
    }
    public function visible(int $id,array $f): bool{return $this->model->matches((int)$this->teacher['id'],$id,VM::filters($f));}
}
