<?php
namespace App\Services;
use App\Models\AccountImportModel;
use App\ViewModels\AccountImportViewModel as VM;
use App\ViewModels\PaginationViewModel;
use App\ViewModels\ChangePasswordViewModel as Password;
final class AccountImportService
{
    private AccountImportModel $model;
    public function __construct(private string $role){if(!isset(VM::TYPES[$role])||(\getCurrentUser()['vai_tro']??'')!==ROLE_LANH_DAO)throw new TopicManagementException('Bạn không có quyền nhập danh sách này.',403);$this->model=new AccountImportModel();}
    private function binding(): string {$u=(new \NguoiDungModel())->findById((int)\getCurrentUser()['id']);if(!$u)throw new TopicManagementException('Phiên đăng nhập không hợp lệ.',401);return (string)$u['id'].':'.\accountSessionFingerprint($u);}
    private function stage(bool $required=false): ?array {$s=$_SESSION['account_import_batches'][$this->role]??null;if(!is_array($s)||($s['expires']??0)<time()||!hash_equals($s['binding']??'',$this->binding())){unset($_SESSION['account_import_batches'][$this->role]);if($required)throw new TopicManagementException('Phiên kiểm tra đã hết hạn. Vui lòng chọn lại file.',409);return null;}return $s;}
    public function previewFile($file): void
    {
        unset($_SESSION['account_import_batches'][$this->role]);
        if(!is_array($file)||!is_string($file['name']??null)||!is_string($file['tmp_name']??null)||!is_int($file['size']??null))throw new TopicManagementException('Vui lòng chọn file CSV hoặc XLSX hợp lệ.',422);
        require_once ROOT_PATH.'helpers/account_import.php';
        try{$rows=\readAccountImport($file);}catch(\DomainException $e){throw new TopicManagementException($e->getMessage(),422);}
        $this->prepare($rows,$file['name']);
    }
    public function prepare(array $rows,string $filename): void
    {
        if(!$rows||count($rows)>2000)throw new TopicManagementException('File cần có từ 1 đến 2000 dòng dữ liệu.',422);$code=VM::code($this->role);if(!array_key_exists($code,$rows[0]))throw new TopicManagementException('Thiếu cột '.$code.'. Vui lòng dùng mẫu đúng vai trò.',422);
        $prepared=[];$seen=['email'=>[],$code=>[]];$lookups=[];
        foreach($rows as $i=>$row){$errors=[];$values=[];
            foreach(['email'=>['Email',255],'ho_ten'=>['Họ tên',255]]+VM::FIELDS[$this->role] as $key=>[$label,$max]){$value=$row[$key]??'';if(!is_string($value)||!mb_check_encoding($value,'UTF-8')){$errors[]=$label.' phải là văn bản UTF-8 hợp lệ.';$value='';}$value=trim($value);if(mb_strlen($value,'UTF-8')>$max||($key==='email'&&strlen($value)>255)||($key===$code&&strlen($value)>50))$errors[]=$label.' quá dài.';if(in_array($key,['email','ho_ten',$code],true)&&$value==='')$errors[]='Thiếu '.$label.'.';$values[$key]=mb_substr($value,0,1000,'UTF-8');}
            if($values['email']!==''&&!filter_var($values['email'],FILTER_VALIDATE_EMAIL))$errors[]='Email không hợp lệ.';
            $password=$row['mat_khau']??null;if(!is_string($password)||!mb_check_encoding($password,'UTF-8')||str_contains($password,"\0"))$errors[]='Mật khẩu không hợp lệ.';elseif(strlen($password)<PASSWORD_MIN_LENGTH)$errors[]=Password::ruleMessage($password,'short');elseif(strlen($password)>72)$errors[]=Password::ruleMessage($password,'long');
            if(isset($row['vai_tro'])&&$row['vai_tro']!==''&&$row['vai_tro']!==$this->role)$errors[]='Vai trò trong file không khớp với loại tài khoản đang nhập.';
            $prepared[]=['number'=>$i+1,'values'=>$values,'errors'=>array_values(array_unique($errors))];$lookups[]=['email'=>$values['email'],$code=>$values[$code]];
            foreach(['email',$code] as $key){$normalized=mb_strtolower($values[$key],'UTF-8');if($normalized==='')continue;if(isset($seen[$key][$normalized])){$first=$seen[$key][$normalized];$message=$key==='email'?'Email bị trùng trong file.':'Mã định danh bị trùng trong file.';$prepared[$first]['errors'][]=$message;$prepared[$i]['errors'][]=$message;}else $seen[$key][$normalized]=$i;}
        }
        foreach($this->model->existing($this->role,$lookups) as $i=>$errors)$prepared[$i]['errors']=array_values(array_unique(array_merge($prepared[$i]['errors'],$errors)));
        foreach($prepared as $i=>$row)$prepared[$i]['errors']=array_values(array_unique($row['errors']));
        $invalid=count(array_filter($prepared,static fn($r)=>!empty($r['errors'])));
        if(!$invalid){if(function_exists('set_time_limit'))set_time_limit(300);foreach($prepared as $i=>$row)$prepared[$i]['password_hash']=\hashPassword($rows[$i]['mat_khau']);}
        // No raw upload or plaintext password is retained. Only server-side hashes survive preview.
        $filename=mb_convert_encoding(basename(str_replace('\\','/',$filename)),'UTF-8','UTF-8');$filename=preg_replace('/[\x00-\x1f\x7f]/','',$filename);
        $_SESSION['account_import_batches'][$this->role]=['status'=>'review','token'=>bin2hex(random_bytes(32)),'binding'=>$this->binding(),'expires'=>time()+1200,'filename'=>mb_substr($filename,0,180,'UTF-8'),'rows'=>$prepared,'total'=>count($prepared),'invalid'=>$invalid];
    }
    public function data(array $query=[]): array
    {
        $s=$this->stage();if(!$s)return ['stage'=>null,'rows'=>[]];$rows=$s['rows']??[];$rows=array_map(static fn($r)=>array_diff_key($r,['password_hash'=>true]),$rows);$page=is_scalar($query['page']??null)?filter_var($query['page'],FILTER_VALIDATE_INT):false;$pages=max(1,(int)ceil(count($rows)/10));$page=min($pages,$page&&$page>0?$page:1);$offset=($page-1)*10;unset($s['binding'],$s['rows']);return ['stage'=>$s,'rows'=>array_slice($rows,$offset,10),'from'=>$rows?$offset+1:0,'to'=>$rows?min($offset+10,count($rows)):0,'pagination'=>PaginationViewModel::create($page,$pages,VM::url($this->role))+['label'=>'Phân trang kết quả kiểm tra']];
    }
    public function confirm($token): int
    {
        $s=$this->stage(true);if(!is_string($token)||!hash_equals($s['token'],$token)||$s['status']!=='review')throw new TopicManagementException('Lần nhập này không còn hợp lệ. Vui lòng tải lại trang.',409);if($s['invalid'])throw new TopicManagementException('Danh sách còn lỗi. Vui lòng sửa file và kiểm tra lại.',422);
        try{$count=$this->model->commit($this->role,$s['rows']);}catch(TopicManagementException $e){if(isset($e->fields['row'])){$i=(int)$e->fields['row'];$s['rows'][$i]['errors'][]=$e->getMessage();$s['invalid']=count(array_filter($s['rows'],static fn($r)=>!empty($r['errors'])));foreach($s['rows'] as $j=>$r)unset($s['rows'][$j]['password_hash']);$_SESSION['account_import_batches'][$this->role]=$s;}throw $e;}
        unset($s['rows']);$s['status']='done';$s['expires']=time()+1200;$s['created']=$count;$_SESSION['account_import_batches'][$this->role]=$s;return $count;
    }
    public function cancel($token): void {$s=$this->stage(true);if(!is_string($token)||!hash_equals($s['token'],$token))throw new TopicManagementException('Phiên kiểm tra không hợp lệ.',409);unset($_SESSION['account_import_batches'][$this->role]);}
    public function errors(): array {$s=$this->stage(true);$out=[];foreach($s['rows']??[] as $r)if($r['errors'])$out[]=['number'=>$r['number'],'values'=>$r['values'],'errors'=>$r['errors']];return $out;}
}
