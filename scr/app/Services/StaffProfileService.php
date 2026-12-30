<?php
namespace App\Services;
use App\Models\StaffProfileModel;
use App\ViewModels\StaffProfileViewModel as VM;

final class StaffProfileService
{
    private StaffProfileModel $model;private int $userId;private string $role;
    public function __construct()
    {
        $user=\getCurrentUser();$this->role=(string)($user['vai_tro']??'');
        if(!in_array($this->role,[ROLE_GIANG_VIEN,ROLE_LANH_DAO],true))throw new TopicManagementException('Bạn không có quyền truy cập.',403);
        $this->userId=(int)$user['id'];$this->model=new StaffProfileModel();
    }
    public function current(): array
    {
        $info=$this->model->current($this->userId);
        if(!$info||$info['trang_thai']!=='active'||$info['ma_vai_tro']!==$this->role)throw new TopicManagementException('Tài khoản không còn hợp lệ. Vui lòng đăng nhập lại.',403);
        return $info;
    }
    public function validate(array $input,array $info): array
    {
        $values=[];$errors=[];
        foreach(VM::editable($info['ma_vai_tro'],$info['profile']!==null) as $key){[$label,$max]=VM::FIELDS[$key];$v=$input[$key]??'';
            if(!is_string($v)||!mb_check_encoding($v,'UTF-8')||str_contains($v,"\0")){$errors[$key]=$label.' không hợp lệ.';continue;}
            $v=trim($v);$values[$key]=$v;
            if(mb_strlen($v,'UTF-8')>$max)$errors[$key]=$label.' không được vượt quá '.$max.' ký tự.';
            elseif($key==='ho_ten'&&$v==='')$errors[$key]='Vui lòng nhập họ tên.';
        }
        if($errors)throw new TopicManagementException('Vui lòng kiểm tra thông tin hồ sơ.',422,$errors);
        return $values;
    }
    public function save(array $input): void
    {
        $info=$this->current();$values=$this->validate($input,$info);$version=$input['version']??null;
        if(!is_string($version)||!preg_match('/^[a-f0-9]{64}$/D',$version))throw new TopicManagementException('Biểu mẫu không còn hợp lệ. Vui lòng tải lại trang.',409);
        $db=\Database::getInstance()->getConnection();$db->beginTransaction();
        try{$this->model->lock();$current=$this->model->current($this->userId,true);
            if(!$current||$current['trang_thai']!=='active'||$current['ma_vai_tro']!==$this->role)throw new TopicManagementException('Tài khoản không còn hợp lệ. Vui lòng đăng nhập lại.',403);
            if(!hash_equals(VM::revision($current),$version))throw new TopicManagementException('Hồ sơ đã thay đổi. Vui lòng tải lại trước khi lưu.',409);
            if(!(new \NguoiDungModel())->update($this->userId,['ho_ten'=>$values['ho_ten']]))throw new \RuntimeException('Account update failed');
            if($current['profile']!==null){$data=$values;unset($data['ho_ten']);$model=$this->role===ROLE_GIANG_VIEN?new \GiangVienModel():new \LanhDaoModel();if(!$model->update($current['profile']['id'],$data))throw new \RuntimeException('Staff profile update failed');}
            \auditSecurity('profile.staff_updated',$this->userId);$db->commit();
            $_SESSION['ho_ten']=$values['ho_ten'];if(isset($_SESSION['user'])&&is_array($_SESSION['user']))$_SESSION['user']['ho_ten']=$values['ho_ten'];
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
