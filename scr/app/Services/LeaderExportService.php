<?php
namespace App\Services;
use App\Models\LeaderExportModel;
use App\ViewModels\LeaderExportViewModel as VM;
use App\ViewModels\PaginationViewModel;
final class LeaderExportService
{
    private LeaderExportModel $model;
    public function __construct()
    {if((\getCurrentUser()['vai_tro']??'')!==ROLE_LANH_DAO)throw new TopicManagementException('Bạn không có quyền truy cập.',403);$this->model=new LeaderExportModel();}
    public function data(array $query,bool $export=false): array
    {
        $f=VM::filters($query);$teachers=$this->model->lecturers();$ids=array_map('intval',array_column($teachers,'id'));
        foreach(['giang_vien','gv_cham'] as $key)if($f[$key]&&!in_array($f[$key],$ids,true))throw new TopicManagementException('Giảng viên đã chọn không tồn tại. Vui lòng xóa bộ lọc.',400);
        $plan=VM::plan((new \CaiDatModel())->getAllSettings(),$f['loai']);
        $total=$this->model->total($f);$pages=max(1,(int)ceil($total/10));$f['page']=min($pages,$f['page']);$offset=($f['page']-1)*10;
        if($export){if(!$total)throw new TopicManagementException('Không có đăng ký phù hợp để xuất.',409);if(!$plan['ready'])throw new TopicManagementException('Chưa thể xuất: thiếu hoặc chưa hợp lệ '.implode(', ',$plan['missing']).'.',409);}
        $rows=$this->model->rows($f,$export?null:$offset);if($export){$total=count($rows);if(!$total)throw new TopicManagementException('Không có đăng ký phù hợp để xuất.',409);}$params=$f;unset($params['page']);
        $context=[];foreach(['giang_vien'=>'GV hướng dẫn','gv_cham'=>'GV chấm'] as $key=>$label)if($f[$key])foreach($teachers as $t)if((int)$t['id']===$f[$key])$context[]=$label.': '.$t['ho_ten'].' — '.$t['ma_giang_vien'];
        if($f['lop']!=='')$context[]='Lớp: '.$f['lop'];if($f['search']!=='')$context[]='Tìm kiếm: '.$f['search'];if($f['phan_cong']!=='')$context[]=\App\ViewModels\LeaderAssignmentViewModel::STATES[$f['phan_cong']];
        return ['filters'=>$f,'rows'=>$rows,'total'=>$total,'from'=>$rows?($export?1:$offset+1):0,'to'=>$rows?($export?count($rows):$offset+count($rows)):0,'lecturers'=>$teachers,'counts'=>$this->model->counts(),'plan'=>$plan,'context'=>$context,'groups'=>$export?VM::groups($rows,$f):[],
            'pagination'=>PaginationViewModel::create($f['page'],$pages,rtrim(BASE_URL.'lanh_dao/xuat_bao_cao.php?'.http_build_query(array_filter($params,static fn($v)=>$v!==''&&$v!==0)),'?'))+['label'=>'Phân trang xem trước danh sách']];
    }
}
