<?php
namespace App\ViewModels;
final class LeaderAssignmentViewModel
{
    public const TYPES=LeaderReviewViewModel::TYPES;
    public const STATES=[''=>'Tất cả','chua_phan_cong'=>'Chưa phân công','da_phan_cong'=>'Đã phân công'];
    public static function filters(array $q): array {
        $f=LeaderReviewViewModel::filters($q);
        $id=is_scalar($q['gv_cham']??null)?filter_var($q['gv_cham'],FILTER_VALIDATE_INT):false;
        $f['gv_cham']=$id&&$id>0?$id:0;
        $f['phan_cong']=is_string($q['phan_cong']??null)&&isset(self::STATES[$q['phan_cong']])?$q['phan_cong']:'';
        if(!isset($q['giang_vien'])&&isset($q['xem_gv'])){$id=is_scalar($q['xem_gv'])?filter_var($q['xem_gv'],FILTER_VALIDATE_INT):false;$f['giang_vien']=$id&&$id>0?$id:0;}
        return $f;
    }
    public static function url(array $f=[],array $changes=[]): string {return BASE_URL.'lanh_dao/danh_sach_phan_cong.php?'.http_build_query(array_filter(array_replace(self::filters($f),$changes),static fn($v)=>$v!==''&&$v!==0));}
    public static function revision(array $r): string {return hash('sha256',json_encode([(int)$r['id'],$r['trang_thai'],$r['giang_vien_cham_id'],$r['ngay_phan_cong_cham']]));}
    public static function base(): array { $v=LeaderApprovedViewModel::base();unset($v['leaderApproved']);return array_replace($v,['title'=>'Phân công chấm — Lãnh đạo','leaderAssignment'=>true,'page'=>'assign','retryHref'=>self::url()]); }
}
