<?php
namespace App\Models;

final class StaffProfileModel extends \BaseModel
{
    public function current(int $id,bool $lock=false): ?array
    {
        $row=$this->queryOne('SELECT nd.id,nd.ho_ten,nd.email,nd.trang_thai,vt.ma_vai_tro FROM nguoi_dung nd JOIN vai_tro vt ON vt.id=nd.vai_tro_id WHERE nd.id=?'.($lock?' FOR UPDATE':''),[$id]);
        if(!$row||!in_array($row['ma_vai_tro'],[ROLE_GIANG_VIEN,ROLE_LANH_DAO],true))return null;
        $teacher=$row['ma_vai_tro']===ROLE_GIANG_VIEN;
        $columns=$teacher?'id,nguoi_dung_id,ma_giang_vien,khoa,chuyen_mon,so_dien_thoai':'id,nguoi_dung_id,ma_lanh_dao,chuc_vu,khoa,so_dien_thoai';
        $table=$teacher?'giang_vien':'lanh_dao';
        $row['profile']=$this->queryOne('SELECT '.$columns.' FROM '.$table.' WHERE nguoi_dung_id=?'.($lock?' FOR UPDATE':''),[$id])?:null;
        return $row;
    }
    public function lock(): void {(new LeaderAccountsModel())->lockLeaders();}
}
