<?php
namespace App\Models;
use App\Services\TopicManagementException;
use App\ViewModels\AccountImportViewModel as VM;
final class AccountImportModel extends \BaseModel
{
    public function existing(string $role,array $rows): array
    {
        $table=$role==='sinh_vien'?'sinh_vien':'giang_vien';$code=VM::code($role);$email=$this->db->prepare('SELECT 1 FROM nguoi_dung WHERE email=? LIMIT 1');$identifier=$this->db->prepare('SELECT 1 FROM '.$table.' WHERE '.$code.'=? LIMIT 1');$errors=[];
        foreach($rows as $i=>$row){$email->execute([$row['email']]);if($email->fetchColumn())$errors[$i][]='Email đã được sử dụng trong hệ thống.';$identifier->execute([$row[$code]]);if($identifier->fetchColumn())$errors[$i][]='Mã định danh đã được sử dụng trong hệ thống.';}
        return $errors;
    }
    public function commit(string $role,array $rows): int
    {
        if(!isset(VM::TYPES[$role])||!$rows||count($rows)>2000)throw new TopicManagementException('Danh sách nhập không hợp lệ.');
        $table=$role==='sinh_vien'?'sinh_vien':'giang_vien';$fields=array_keys(VM::FIELDS[$role]);$this->db->beginTransaction();
        try{
            // Same lock order as single-account creation/status management.
            $this->db->query("SELECT nd.id FROM nguoi_dung nd JOIN vai_tro vt ON vt.id=nd.vai_tro_id WHERE vt.ma_vai_tro='lanh_dao' AND nd.trang_thai='active' ORDER BY nd.id FOR UPDATE")->fetchAll();
            $vr=(new \VaiTroModel())->findByMa($role);if(!$vr)throw new TopicManagementException('Vai trò không còn hợp lệ.',409);
            $user=$this->db->prepare("INSERT INTO nguoi_dung(email,ho_ten,mat_khau,vai_tro_id,trang_thai) VALUES (?,?,?,?,'active')");$columns=array_merge(['nguoi_dung_id'],$fields);$profile=$this->db->prepare('INSERT INTO '.$table.' ('.implode(',',$columns).') VALUES ('.implode(',',array_fill(0,count($columns),'?')).')');
            foreach($rows as $i=>$r){try{$user->execute([$r['values']['email'],$r['values']['ho_ten'],$r['password_hash'],$vr['id']]);$id=$this->db->lastInsertId();$profile->execute(array_merge([$id],array_map(static fn($key)=>$r['values'][$key],$fields)));}catch(\PDOException $e){if($e->getCode()==='23000')throw new TopicManagementException('Dòng dữ liệu '.($i+1).': email hoặc mã định danh đã được sử dụng. Không có tài khoản nào được tạo.',409,['row'=>(string)$i]);throw $e;}}
            \auditSecurity('account.import.'.$role,count($rows));$this->db->commit();return count($rows);
        }catch(\Throwable $error){if($this->db->inTransaction())$this->db->rollBack();throw $error;}
    }
}
