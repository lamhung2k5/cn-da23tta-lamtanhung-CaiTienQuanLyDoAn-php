<?php
namespace App\ViewModels;
final class LeaderExportViewModel
{
    public const TYPES=['co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'];
    public const MODES=[1=>'Phân công hướng dẫn',2=>'Phân công chấm'];
    public const SORTS=['gvhd'=>'GV hướng dẫn','gvcham'=>'GV chấm'];
    public static function filters(array $q): array
    {
        if(!isset($q['giang_vien'])&&isset($q['giang_vien_id']))$q['giang_vien']=$q['giang_vien_id'];
        $f=LeaderAssignmentViewModel::filters($q);
        $f['loai']=is_string($q['loai']??null)&&isset(self::TYPES[$q['loai']])?$q['loai']:'co_so_nganh';
        $f['lop']=is_string($q['lop']??null)?mb_substr(trim($q['lop']),0,100,'UTF-8'):'';
        $mode=is_scalar($q['mode']??null)?filter_var($q['mode'],FILTER_VALIDATE_INT):false;
        $f['mode']=isset(self::MODES[$mode])?$mode:2;
        $f['sort']=$f['mode']===1?'gvhd':(is_string($q['sort']??null)&&isset(self::SORTS[$q['sort']])?$q['sort']:'gvcham');
        return $f;
    }
    public static function url(array $f=[],array $changes=[]): string
    {return BASE_URL.'lanh_dao/xuat_bao_cao.php?'.http_build_query(array_filter(array_replace(self::filters($f),$changes),static fn($v)=>$v!==''&&$v!==0));}
    public static function base(): array
    {$v=LeaderApprovedViewModel::base();unset($v['leaderApproved']);return array_replace($v,['title'=>'Xuất danh sách — Lãnh đạo','leaderExport'=>true,'page'=>'export','retryHref'=>self::url()]);}
    public static function teacher(?string $degree,?string $name): string
    {
        $name=trim($name??'');$degree=trim($degree??'');
        if($name==='')return 'Chưa phân công';
        if($degree===''||mb_stripos($name,rtrim($degree,'. '))===0)return $name;
        return rtrim($degree,'. ').'. '.$name;
    }
    public static function plan(array $settings,string $type='co_so_nganh'): array
    {
        $suffix=$type==='chuyen_nganh'?'_cn':'';
        $number=trim((string)($settings['so_ke_hoach'.$suffix]['value']??''));$date=(string)($settings['ngay_ke_hoach'.$suffix]['value']??'');
        $parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);$valid=$parsed&&$parsed->format('Y-m-d')===$date;
        $missing=[];if($number===''||preg_match('/^[.\s…]+$/u',$number))$missing[]='số kế hoạch';if(!$valid)$missing[]='ngày kế hoạch';
        return ['number'=>$number,'date'=>$valid?$parsed->format('d/m/Y'):'','missing'=>$missing,'ready'=>!$missing];
    }
    public static function excelText($value): string
    {$s=(string)$value;return preg_match('/^[\s\x{FEFF}]*[=+\-@]/u',$s)?"'".$s:$s;}
    public static function groups(array $rows,array $f): array
    {
        $groups=[];$review=$f['mode']===2&&$f['sort']==='gvcham';
        foreach($rows as $row){$id=$review?($row['reviewer_id']??0):$row['lecturer_id'];$key=(string)$id;if(!isset($groups[$key]))$groups[$key]=['id'=>$id,'name'=>$review?self::teacher($row['hoc_vi_cham'],$row['ten_cham']):self::teacher($row['hoc_vi_huong_dan'],$row['ten_huong_dan']),'code'=>$review?$row['ma_cham']:$row['ma_huong_dan'],'rows'=>[]];$groups[$key]['rows'][]=$row;}
        return array_values($groups);
    }
}
