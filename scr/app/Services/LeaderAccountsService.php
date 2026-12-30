<?php
namespace App\Services;
use App\Models\LeaderAccountsModel;
use App\ViewModels\LeaderAccountsViewModel as VM;
use App\ViewModels\PaginationViewModel;
use App\ViewModels\ChangePasswordViewModel as Password;
final class LeaderAccountsService
{
    private LeaderAccountsModel $model;
    public function __construct(){if((\getCurrentUser()['vai_tro']??'')!==ROLE_LANH_DAO)throw new TopicManagementException('Bạn không có quyền truy cập.',403);$this->model=new LeaderAccountsModel();}
    public function data(array $query): array {$f=VM::filters($query);$total=$this->model->total($f);$pages=max(1,(int)ceil($total/10));$f['page']=min($pages,$f['page']);$offset=($f['page']-1)*10;$rows=$this->model->page($f,$offset);foreach($rows as &$r){$r['version']=VM::revision($r);unset($r['mat_khau']);}unset($r);$params=$f;unset($params['page']);return ['filters'=>$f,'rows'=>$rows,'counts'=>$this->model->counts(),'total'=>$total,'from'=>$rows?$offset+1:0,'to'=>$rows?$offset+count($rows):0,'pagination'=>PaginationViewModel::create($f['page'],$pages,rtrim(BASE_URL.'lanh_dao/quan_ly_nguoi_dung.php?'.http_build_query(array_filter($params,static fn($v)=>$v!==''&&$v!==0)),'?'))+['label'=>'Phân trang tài khoản']];}
    public function target(int $id): array {$r=$this->model->target($id);if(!$r)throw new TopicManagementException('Tài khoản không tồn tại.',404);$r['version']=VM::revision($r);unset($r['mat_khau'],$r['reset_token'],$r['reset_token_expiry']);return $r;}
    private function field(string $field,string $message,int $status=422): never {throw new TopicManagementException($message,$status,[$field=>$message]);}
    private function text(array $input,string $key,string $label,int $max,bool $required=false): string {try{return \ThongBaoPolicy::text($input[$key]??'',$label,$max,$required);}catch(\DomainException $e){$this->field($key,$e->getMessage());}}
    private function password(array $input,string $key,string $confirm): string {$p=$input[$key]??null;if(!is_string($p))$this->field($key,'Mật khẩu không hợp lệ.');if(strlen($p)<PASSWORD_MIN_LENGTH)$this->field($key,Password::ruleMessage($p,'short'));if(strlen($p)>72)$this->field($key,Password::ruleMessage($p,'long'));if(!is_string($input[$confirm]??null)||$p!==$input[$confirm])$this->field($confirm,'Mật khẩu xác nhận không khớp.');return $p;}
    private function confirm(array $input): void {$actor=(new \NguoiDungModel())->findById((int)\getCurrentUser()['id']);$p=$input['current_password']??null;if(!$actor||!is_string($p)||$p==='')$this->field('current_password','Vui lòng nhập mật khẩu hiện tại của Lãnh đạo.',403);$result=\authenticateSchoolAccount($actor['email'],$p);if(!$result['success'])$this->field('current_password',str_contains($result['message']??'','15 phút')?$result['message']:'Mật khẩu xác nhận không đúng.',403);}
    public function create(array $input): array {
        $role=$input['vai_tro']??null;if(!is_string($role)||!isset(VM::EXTRA[$role]))$this->field('vai_tro','Vui lòng chọn vai trò hợp lệ.');
        $name=$this->text($input,'ho_ten','Họ tên',255,true);$email=$this->text($input,'email','Email',255,true);if(!\isValidEmail($email))$this->field('email','Email không hợp lệ.');$password=$this->password($input,'mat_khau','xac_nhan_mat_khau');$extra=[];foreach(VM::EXTRA[$role] as $key=>[$label,$max,$required])$extra[$key]=$this->text($input,$key,$label,$max,$required);
        if($role===ROLE_LANH_DAO)$this->confirm($input);
        $db=\Database::getInstance()->getConnection();$db->beginTransaction();try{$this->model->lockLeaders();$users=new \NguoiDungModel();if($users->emailExists($email))$this->field('email','Email đã được sử dụng.',409);
            $code=['sinh_vien'=>'ma_sinh_vien','giang_vien'=>'ma_giang_vien','lanh_dao'=>'ma_lanh_dao'][$role];$profile=match($role){'sinh_vien'=>new \SinhVienModel(),'giang_vien'=>new \GiangVienModel(),'lanh_dao'=>new \LanhDaoModel()};$exists=$role==='sinh_vien'?$profile->mssvExists($extra[$code]):$profile->maExists($extra[$code]);if($exists)$this->field($code,'Mã định danh đã được sử dụng.',409);
            $vr=(new \VaiTroModel())->findByMa($role);if(!$vr)throw new TopicManagementException('Vai trò không còn hợp lệ.',409);$id=$users->insert(['email'=>$email,'ho_ten'=>$name,'mat_khau'=>\hashPassword($password),'vai_tro_id'=>$vr['id'],'trang_thai'=>'active']);
            if($role==='sinh_vien'){$extra['so_dien_thoai']=$extra['so_dien_thoai_sv'];unset($extra['so_dien_thoai_sv']);}elseif($role==='lanh_dao'){$extra['khoa']=$extra['khoa_ld'];$extra['so_dien_thoai']=$extra['so_dien_thoai_ld'];unset($extra['khoa_ld'],$extra['so_dien_thoai_ld']);}
            if(!$id||!$profile->insert($extra+['nguoi_dung_id'=>$id]))throw new \RuntimeException('Account profile insert failed.');\auditSecurity('account.create.'.$role,(int)$id);$db->commit();return ['message'=>'Đã tạo tài khoản.'];
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof \PDOException&&$e->getCode()==='23000')throw new TopicManagementException('Email hoặc mã định danh đã được sử dụng. Vui lòng kiểm tra lại.',409);throw $e;}
    }
    public function secure(array $input): array {
        $id=is_scalar($input['user_id']??null)?filter_var($input['user_id'],FILTER_VALIDATE_INT):false;$action=$input['action']??null;if(!$id||$id<1||!in_array($action,['set_status','reset_password'],true))throw new TopicManagementException('Thao tác tài khoản không hợp lệ.');
        $version=$input['version']??null;if(!is_string($version)||!preg_match('/^[a-f0-9]{64}$/D',$version))throw new TopicManagementException('Vui lòng tải lại danh sách trước khi thao tác.',409);
        $this->confirm($input);$password=$action==='reset_password'?$this->password($input,'new_password','confirm_password'):null;$db=\Database::getInstance()->getConnection();$db->beginTransaction();
        try{$leaders=$this->model->lockLeaders();$target=$this->model->target($id,true);if(!$target)throw new TopicManagementException('Tài khoản không tồn tại.',404);if(!hash_equals(VM::revision($target),$version))throw new TopicManagementException('Tài khoản đã thay đổi. Vui lòng tải lại danh sách.',409);
            if($action==='set_status'){$status=$input['status']??null;if(!in_array($status,['active','inactive'],true))$this->field('status','Trạng thái không hợp lệ.');if($status==='inactive'&&($id===(int)\getCurrentUser()['id']||($target['ma_vai_tro']===ROLE_LANH_DAO&&$target['trang_thai']==='active'&&count($leaders)<=1)))throw new TopicManagementException('Không thể tự khóa hoặc khóa Lãnh đạo hoạt động cuối cùng.',409);$s=$db->prepare('UPDATE nguoi_dung SET trang_thai=? WHERE id=?');$s->execute([$status,$id]);
            }else{if(\verifyPassword($password,$target['mat_khau']))$this->field('new_password','Mật khẩu cấp lại phải khác mật khẩu hiện tại.');$s=$db->prepare('UPDATE nguoi_dung SET mat_khau=?,bat_buoc_doi_mat_khau=1,reset_token=NULL,reset_token_expiry=NULL WHERE id=?');$s->execute([\hashPassword($password),$id]);}
            \invalidateAccountSessions($id);\auditSecurity('account.'.$action,(int)$id);$db->commit();return ['message'=>$action==='set_status'?'Đã cập nhật trạng thái tài khoản.':'Đã cấp lại mật khẩu. Người nhận phải đổi mật khẩu khi đăng nhập.','reauthenticate'=>$id===(int)\getCurrentUser()['id']];
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
