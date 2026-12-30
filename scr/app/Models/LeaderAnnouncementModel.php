<?php
namespace App\Models;

final class LeaderAnnouncementModel extends \BaseModel
{
    private function scope(array $filters): array
    {
        $where='nguoi_nhan_id IS NULL';$params=[];$today=date('Y-m-d');
        switch($filters['state']) {
            case 'hidden': $where.=" AND trang_thai='khoa'";break;
            case 'scheduled': $where.=" AND trang_thai='mo' AND ngay_bat_dau>?";$params[]=$today;break;
            case 'expired': $where.=" AND trang_thai='mo' AND (ngay_bat_dau IS NULL OR ngay_bat_dau<=?) AND ngay_ket_thuc<?";array_push($params,$today,$today);break;
            case 'active': $where.=" AND trang_thai='mo' AND (ngay_bat_dau IS NULL OR ngay_bat_dau<=?) AND (ngay_ket_thuc IS NULL OR ngay_ket_thuc>=?)";array_push($params,$today,$today);break;
        }
        if($filters['search']!=='') {$where.=' AND (LOCATE(?,tieu_de)>0 OR LOCATE(?,noi_dung)>0)';array_push($params,$filters['search'],$filters['search']);}
        return [$where,$params];
    }

    public function total(array $filters): int
    {
        [$where,$params]=$this->scope($filters);
        return (int)$this->queryOne('SELECT COUNT(*) n FROM thong_bao WHERE '.$where,$params)['n'];
    }

    public function page(array $filters,int $offset): array
    {
        [$where,$params]=$this->scope($filters);
        return $this->query('SELECT * FROM thong_bao WHERE '.$where.' ORDER BY created_at DESC,id DESC LIMIT 20 OFFSET '.max(0,$offset),$params);
    }

    public function counts(): array
    {
        $counts=[];foreach(\App\ViewModels\LeaderAnnouncementViewModel::STATES as $key=>$label)$counts[$key]=$this->total(['state'=>$key,'search'=>'']);
        return $counts;
    }

    public function target(int $id,bool $lock=false): ?array
    {
        return $this->queryOne('SELECT * FROM thong_bao WHERE id=? AND nguoi_nhan_id IS NULL'.($lock?' FOR UPDATE':''),[$id]) ?: null;
    }

    public function lock(): void {(new LeaderAccountsModel())->lockLeaders();}
}
