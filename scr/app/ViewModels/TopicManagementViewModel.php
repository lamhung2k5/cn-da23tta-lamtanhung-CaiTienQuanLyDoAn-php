<?php
namespace App\ViewModels;
final class TopicManagementViewModel
{
    public const TYPES=['co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'];
    public const STATES=['nhap'=>'Nháp','cho_duyet'=>'Chờ duyệt','da_duyet'=>'Đã duyệt','tu_choi'=>'Từ chối'];
    // Relocated from the existing create form, not a new catalog or a mock dataset.
    public const MAJORS=['Công nghệ thông tin','Trí tuệ nhân tạo'];
    public const TEXT=['tieu_de'=>'Tên đề tài','mo_ta'=>'Mô tả đề tài','cong_nghe'=>'Công nghệ sử dụng','yeu_cau_sinh_vien'=>'Yêu cầu sinh viên','ghi_chu'=>'Ghi chú'];
    public static function filters(array $q): array
    {
        $type=is_string($q['loai']??null)&&isset(self::TYPES[$q['loai']])?$q['loai']:'';
        $status=is_string($q['trang_thai']??null)&&isset(self::STATES[$q['trang_thai']])?$q['trang_thai']:'';
        $search=is_string($q['search']??null)?mb_substr(trim($q['search']),0,500,'UTF-8'):'';
        $page=is_scalar($q['page']??null)?filter_var($q['page'],FILTER_VALIDATE_INT):false;
        return ['loai'=>$type,'trang_thai'=>$status,'search'=>$search,'page'=>$page&&$page>0?$page:1];
    }
    public static function url(array $f=[],array $extra=[]): string{return BASE_URL.'giang_vien/danh_sach_de_tai.php?'.http_build_query(array_merge(self::filters($f),$extra));}
    public static function revision(array $row): string
    {
        $data=[];foreach(['id','tieu_de','mo_ta','cong_nghe','yeu_cau_sinh_vien','ghi_chu','chuyen_nganh','he_dao_tao','trang_thai','updated_at','so_luong_sv','so_luong_da_dang_ky'] as $key)$data[$key]=$row[$key]??null;
        return hash('sha256',json_encode($data,JSON_UNESCAPED_UNICODE));
    }
    public static function topic(array $row): array
    {
        $state=$row['trang_thai'];$editable=in_array($state,['nhap','tu_choi'],true);$accepted=(int)$row['accepted'];
        return ['id'=>(int)$row['id'],'title'=>(string)$row['tieu_de'],'type'=>$row['he_dao_tao'],'typeLabel'=>self::TYPES[$row['he_dao_tao']],
          'state'=>$state,'stateLabel'=>self::STATES[$state]??'Chưa xác định','accepted'=>$accepted,'date'=>date('d/m/Y',strtotime($row['created_at'])),'version'=>self::revision($row),
          'canEdit'=>$editable,'canSubmit'=>$state==='nhap','canDelete'=>$editable&&$accepted===0&&(int)$row['so_luong_da_dang_ky']===0,
          'reason'=>(string)($row['ly_do_tu_choi']??''),'description'=>(string)$row['mo_ta'],'technology'=>(string)($row['cong_nghe']??''),'requirements'=>(string)($row['yeu_cau_sinh_vien']??''),'notes'=>(string)($row['ghi_chu']??''),'majors'=>(string)($row['chuyen_nganh']??'')];
    }
    public static function formData(?array $row,string $preset=''): array
    {
        $values=['he_dao_tao'=>$row['he_dao_tao']??$preset];foreach(self::TEXT as $key=>$label)$values[$key]=(string)($row[$key]??'');
        $stored=trim((string)($row['chuyen_nganh']??''));$majors=[];$options=self::MAJORS;
        if($stored!==''){
            $known=array_values(array_filter(self::MAJORS,static fn($v)=>str_contains($stored,$v)));
            if(implode(', ',$known)===$stored)$majors=$known;else{$majors=[$stored];if(!in_array($stored,$options,true))$options[]=$stored;}
        }
        return ['values'=>$values,'selectedMajors'=>$majors,'majorOptions'=>$options,'id'=>$row?(int)$row['id']:0,'version'=>$row?self::revision($row):'','reason'=>(string)($row['ly_do_tu_choi']??''),'editing'=>$row!==null];
    }
}
