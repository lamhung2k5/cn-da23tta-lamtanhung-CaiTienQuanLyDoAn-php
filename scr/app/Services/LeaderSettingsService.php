<?php
namespace App\Services;
use App\Models\LeaderSettingsModel;
use App\ViewModels\LeaderSettingsViewModel as VM;
final class LeaderSettingsService
{
    private LeaderSettingsModel $model;
    public function __construct(){if((\getCurrentUser()['vai_tro']??'')!==ROLE_LANH_DAO)throw new TopicManagementException('Bạn không có quyền truy cập.',403);$this->model=new LeaderSettingsModel();}
    public function data(array $query): array
    {
        $settings=$this->model->settings();$window=new \DangKyThoiGian();$states=[];$modes=[];
        foreach(VM::TYPES as $type=>$label){$states[$type]=$window->status($type);$modes[$type]=\RegistrationPolicy::mode($type);}
        $versions=[];foreach(['plan','plan_cn','window','support','pause','round_csn','round_cn','round_shared'] as $op)$versions[$op]=VM::revision($settings,$op);
        return ['tab'=>VM::tab($query['tab']??null),'settings'=>$settings,'window'=>$window->settings(),'states'=>$states,'modes'=>$modes,'pending'=>$this->model->pending(),'support'=>\PasswordSupport::settings(),'versions'=>$versions,'lecturers'=>$lecturers=$this->model->lecturers(),'limitsVersion'=>VM::limitsRevision($lecturers)];
    }
    private function text($value,string $field,string $label,int $max): string
    {try{return \ThongBaoPolicy::text($value,$label,$max);}catch(\DomainException $e){throw new TopicManagementException($e->getMessage(),422,[$field=>$e->getMessage()]);}}
    private function planValues(array $input,string $suffix): array
    {
        $nk='so_ke_hoach'.$suffix;$dk='ngay_ke_hoach'.$suffix;
        $number=$this->text($input[$nk]??'',$nk,'Số kế hoạch',255);$date=$input[$dk]??'';
        if(!is_string($date))throw new TopicManagementException('Ngày kế hoạch không hợp lệ.',422,[$dk=>'Ngày kế hoạch không hợp lệ.']);
        if($date!==''){$date=$this->date($date,$dk,'date',false);}
        if(($number==='')!==($date===''))throw new TopicManagementException('Nhập đủ số và ngày kế hoạch, hoặc để trống cả hai.',422,[$number===''?$nk:$dk=>'Vui lòng nhập trường này.']);
        if($number!==''&&preg_match('/^[.\s…]+$/u',$number))throw new TopicManagementException('Vui lòng nhập số kế hoạch thực tế.',422,[$nk=>'Vui lòng nhập số kế hoạch thực tế.']);
        return [$nk=>$number,$dk=>$date];
    }

    /** Chuẩn hoá giá trị ô ngày hoặc ngày giờ; giờ kết thúc không nhập giây được tính đến giây 59. */
    private function date($value,string $field,string $type,bool $isEnd): string
    {
        $formats=$type==='date'?['Y-m-d']:['Y-m-d\TH:i:s','Y-m-d\TH:i'];
        if(is_string($value))foreach($formats as $format){
            $parsed=\DateTimeImmutable::createFromFormat('!'.$format,$value);
            if($parsed&&$parsed->format($format)===$value&&(int)$parsed->format('Y')>=1000){
                if($type==='date')return $value;
                return $parsed->format($format==='Y-m-d\TH:i'&&$isEnd?'Y-m-d H:i:59':'Y-m-d H:i:s');
            }
        }
        throw new TopicManagementException('Ngày giờ không hợp lệ.',422,[$field=>'Ngày giờ không hợp lệ.']);
    }

    private function roundValues(array $input,string $group): array
    {
        $values=$this->planValues($input,$group==='cn'?'_cn':'');
        $start='dang_ky_'.$group.'_bat_dau';$end='dang_ky_'.$group.'_ket_thuc';
        $values[$start]=$this->date($input[$start]??null,$start,'datetime',false);
        $values[$end]=$this->date($input[$end]??null,$end,'datetime',true);
        if($values[$start]>=$values[$end])throw new TopicManagementException('Thời gian đóng phải sau thời gian mở đăng ký.',422,[$end=>'Thời gian đóng phải sau thời gian mở.']);
        return $values+$this->milestoneValues($input,$group,['Đăng ký đề tài',$values[$end]]);
    }

    /**
     * Mỗi mốc có thể để trống. Mốc đã nhập phải diễn ra sau mốc đã nhập liền trước.
     * Riêng nhóm chung cho phép trùng ngày (nhận quyển và bắt đầu chấm cùng một buổi).
     */
    private function milestoneValues(array $input,string $group,?array $previous): array
    {
        $values=[];$strict=$group!=='chung';
        foreach(Milestones::GROUPS[$group] as $item){
            $rule=Milestones::ITEMS[$item];
            $from=Milestones::key($group,$item,'bat_dau');$to=Milestones::key($group,$item,'ket_thuc');$roomKey=Milestones::key($group,$item,'phong');
            $rawFrom=$input[$from]??'';$rawTo=$input[$to]??'';
            $room=$rule['room']?$this->text($input[$roomKey]??'',$roomKey,'Phòng',100):'';
            if($rule['room'])$values[$roomKey]=$room;
            if($rawFrom===''&&$rawTo===''){
                if($room!=='')throw new TopicManagementException($rule['label'].': nhập thời gian trước khi nhập phòng.',422,[$from=>'Vui lòng nhập thời gian.']);
                $values[$from]=$values[$to]='';continue;
            }
            if($rawFrom===''||$rawTo==='')throw new TopicManagementException($rule['label'].': nhập đủ cả Từ và Đến, hoặc để trống cả hai.',422,[$rawFrom===''?$from:$to=>'Vui lòng nhập trường này.']);
            $values[$from]=$this->date($rawFrom,$from,$rule['type'],false);
            $values[$to]=$this->date($rawTo,$to,$rule['type'],true);
            if($values[$from]>($values[$to]))throw new TopicManagementException($rule['label'].': thời điểm kết thúc phải sau thời điểm bắt đầu.',422,[$to=>'Phải sau thời điểm bắt đầu.']);
            if($previous){
                [$label,$last]=$previous;
                // So sánh theo ngày khi một trong hai mốc chỉ có ngày.
                $length=min(strlen($last),strlen($values[$from]));$a=substr($values[$from],0,$length);$b=substr($last,0,$length);
                if($strict?$a<=$b:$a<$b){
                    $text='Phải sau “'.$label.'” (kết thúc '.date(strlen($last)===10?'d/m/Y':'H:i d/m/Y',strtotime($last)).').';
                    throw new TopicManagementException($rule['label'].': '.$text,422,[$from=>$text]);
                }
            }
            $previous=[$rule['label'],$values[$to]];
        }
        return $values;
    }

    /** Chỉ ghi giảng viên có giới hạn thay đổi và báo cho đúng người đó. Sinh viên đã nhận không bị ảnh hưởng. */
    private function saveLimits(array $input): array
    {
        $limits=$input['limit']??null;$version=$input['version']??null;
        if(!is_array($limits)||!is_string($version))throw new TopicManagementException('Vui lòng tải lại trang trước khi lưu.',409);
        $db=\Database::getInstance()->getConnection();$db->beginTransaction();
        try{
            $lecturers=$this->model->lecturers(true);
            if(!hash_equals(VM::limitsRevision($lecturers),$version))throw new TopicManagementException('Hạn mức đã thay đổi. Vui lòng tải lại trang trước khi lưu.',409);
            $changes=[];$fields=[];
            foreach($lecturers as $lecturer){
                $next=[];
                foreach(['csn','cn'] as $key){
                    $raw=$limits[$lecturer['id']][$key]??null;
                    if(!is_string($raw)||!preg_match('/^\d{1,3}$/D',$raw)||(int)$raw>100)$fields['limit['.$lecturer['id'].']['.$key.']']='Nhập số từ 0 đến 100.';
                    else $next[$key]=(int)$raw;
                }
                if(count($next)===2&&($next['csn']!==(int)$lecturer['csn']||$next['cn']!==(int)$lecturer['cn']))$changes[]=[$lecturer,$next];
            }
            if($fields)throw new TopicManagementException('Hạn mức phải là số từ 0 đến 100.',422,$fields);
            $notices=new \ThongBaoModel();
            foreach($changes as [$lecturer,$next]){
                $this->model->setLimits((int)$lecturer['id'],$next['csn'],$next['cn']);
                $notices->taoThongBao($lecturer['nguoi_dung_id'],'Cập nhật hạn mức hướng dẫn','Số sinh viên tối đa bạn được hướng dẫn: Cơ sở ngành '.$next['csn'].', Chuyên ngành '.$next['cn'].'.','info','giang_vien/dashboard.php');
            }
            if($changes)\auditSecurity('settings.limits');
            $db->commit();
        }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
        return ['message'=>$changes?'Đã lưu hạn mức của '.count($changes).' giảng viên.':'Hạn mức chưa thay đổi.','redirect'=>VM::url('han-muc')];
    }

    public function save(array $input): array
    {
        if(($input['op']??null)==='limits')return $this->saveLimits($input);
        $op=$input['op']??null;if(!is_string($op)||!in_array($op,['plan','plan_cn','window','modes','support','pause','round_csn','round_cn','round_shared'],true))throw new TopicManagementException('Thao tác không hợp lệ.');
        if($op==='modes'){
            try{\RegistrationPolicy::changeModes($input);}catch(\DomainException $e){throw new TopicManagementException($e->getMessage(),409);}
            return ['message'=>'Đã lưu cơ chế đăng ký.','redirect'=>VM::url('quy-tac')];
        }
        $values=[];
        if($op==='plan'||$op==='plan_cn'){
            $values=$this->planValues($input,$op==='plan_cn'?'_cn':'');
        }elseif($op==='pause'){
            $enabled=$input['cho_phep_dang_ky']??null;if(!in_array($enabled,['0','1'],true))throw new TopicManagementException('Trạng thái đăng ký không hợp lệ.',422,['cho_phep_dang_ky'=>'Vui lòng chọn trạng thái.']);
            $values=['cho_phep_dang_ky'=>$enabled];
        }elseif($op==='round_csn'||$op==='round_cn'){
            $values=$this->roundValues($input,substr($op,6));
        }elseif($op==='round_shared'){
            $values=$this->milestoneValues($input,'chung',null);
        }elseif($op==='window'){
            $enabled=$input['cho_phep_dang_ky']??null;if(!in_array($enabled,['0','1'],true))throw new TopicManagementException('Trạng thái đăng ký không hợp lệ.',422,['cho_phep_dang_ky'=>'Vui lòng chọn trạng thái.']);$values['cho_phep_dang_ky']=$enabled;
            foreach(['csn','cn'] as $type){foreach(['bat_dau','ket_thuc'] as $field){$key='dang_ky_'.$type.'_'.$field;$value=$input[$key]??null;$date=false;if(is_string($value))foreach(['!Y-m-d\TH:i:s','!Y-m-d\TH:i'] as $fmt){$candidate=\DateTimeImmutable::createFromFormat($fmt,$value);if($candidate&&$candidate->format(substr($fmt,1))===$value&&(int)$candidate->format('Y')>=1000){$date=$candidate;break;}}
                if(!$date)throw new TopicManagementException('Ngày giờ mở/đóng không hợp lệ.',422,[$key=>'Ngày giờ không hợp lệ.']);$values[$key]=$date->format('Y-m-d H:i:s');}
                if($values['dang_ky_'.$type.'_bat_dau']>=$values['dang_ky_'.$type.'_ket_thuc'])throw new TopicManagementException('Thời gian đóng phải sau thời gian mở đăng ký.',422,['dang_ky_'.$type.'_ket_thuc'=>'Thời gian đóng phải sau thời gian mở.']);}
        }else{
            $supportInput=[];foreach(['email'=>['Email hỗ trợ',254],'dien_thoai'=>['Điện thoại hỗ trợ',40],'huong_dan'=>['Hướng dẫn liên hệ',2000]] as $field=>[$label,$max])$supportInput[$field]=$this->text($input[$field]??'',$field,$label,$max);
            try{$support=\PasswordSupport::validate($supportInput);}catch(\DomainException $e){$field=str_contains($e->getMessage(),'Email')?'email':(str_contains($e->getMessage(),'điện thoại')?'dien_thoai':'huong_dan');throw new TopicManagementException($e->getMessage(),422,[$field=>$e->getMessage()]);}
            foreach($support as $field=>$value)$values['ho_tro_mat_khau_'.$field]=$value;
            // The settings form no longer edits the instructions; keep the stored text unless a caller sends it.
            if(!array_key_exists('huong_dan',$input))unset($values['ho_tro_mat_khau_huong_dan']);
        }
        $version=$input['version']??null;if(!is_string($version)||!preg_match('/^[a-f0-9]{64}$/D',$version))throw new TopicManagementException('Vui lòng tải lại trang trước khi lưu.',409);
        $db=\Database::getInstance()->getConnection();$db->beginTransaction();
        try{
            \RegistrationPolicy::lock($db);
            // Current locking read also protects existing settings when another transaction has just saved.
            $db->query('SELECT id FROM cai_dat ORDER BY id FOR UPDATE')->fetchAll();
            if(!hash_equals(VM::revision($this->model->settings(),$op),$version))throw new TopicManagementException('Cấu hình đã thay đổi. Vui lòng tải lại trang trước khi lưu.',409);
            $this->model->set($values);\auditSecurity('settings.'.$op);$db->commit();
        }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
        return ['message'=>'Đã lưu '.(['pause'=>'trạng thái đăng ký','round_csn'=>'đợt đồ án Cơ sở ngành','round_cn'=>'đợt đồ án Chuyên ngành','round_shared'=>'lịch chấm báo cáo','plan'=>'kế hoạch Cơ sở ngành','plan_cn'=>'kế hoạch Chuyên ngành','window'=>'lịch và trạng thái đăng ký','support'=>'thông tin hỗ trợ mật khẩu'][$op]).'.','redirect'=>VM::url(VM::target($op))];
    }
}
