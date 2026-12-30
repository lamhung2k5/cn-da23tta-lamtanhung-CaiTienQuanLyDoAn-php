<?php
namespace App\Services;
final class StudentProfileService
{
    public function current(int $userId): array
    {
        $info=(new \NguoiDungModel())->getUserFullInfo($userId);
        if(!$info||$info['ma_vai_tro']!==ROLE_SINH_VIEN)throw new \DomainException('Không tìm thấy hồ sơ sinh viên.');
        return $info;
    }
    public function save(int $userId,array $values): void
    {
        if((int)(\getCurrentUser()['id']??0)!==$userId||!\hasRole(ROLE_SINH_VIEN))throw new \DomainException('Bạn không có quyền cập nhật hồ sơ này.');
        $db=\Database::getInstance()->getConnection();$db->beginTransaction();
        try{
            $info=$this->current($userId);$users=new \NguoiDungModel();
            if(!$users->update($userId,['ho_ten'=>$values['ho_ten']]))throw new \RuntimeException('Profile update failed');
            if($info['profile']){
                $details=array_intersect_key($values,array_flip(['lop','khoa_hoc','chuyen_nganh','so_dien_thoai']));
                if(!(new \SinhVienModel())->update($info['profile']['id'],$details))throw new \RuntimeException('Student profile update failed');
            }
            $db->commit();$_SESSION['ho_ten']=$values['ho_ten'];
            if(isset($_SESSION['user'])&&is_array($_SESSION['user']))$_SESSION['user']['ho_ten']=$values['ho_ten'];
        }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
    }
}
