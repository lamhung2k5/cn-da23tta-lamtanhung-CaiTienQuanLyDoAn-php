<?php
namespace App\Models;
/** Every query is recipient scoped; public notices never enter this inbox. */
final class PersonalNotificationModel extends \BaseModel
{
    public function totals(int $userId): array
    {
        $row=$this->queryOne('SELECT COUNT(*) AS total,COALESCE(SUM(da_doc=0),0) AS unread FROM thong_bao WHERE nguoi_nhan_id=?',[$userId]);
        return ['all'=>(int)$row['total'],'unread'=>(int)$row['unread']];
    }
    public function page(int $userId,bool $unread,int $limit,int $offset): array
    {
        $limit=max(1,min(100,$limit));$offset=max(0,$offset);
        return $this->query('SELECT id,tieu_de,noi_dung,loai,link,da_doc,created_at FROM thong_bao WHERE nguoi_nhan_id=?'.($unread?' AND da_doc=0':'')." ORDER BY created_at DESC,id DESC LIMIT $limit OFFSET $offset",[$userId]);
    }
    public function read(int $userId,int $id): ?array
    {
        $this->db->beginTransaction();
        try{
            $row=$this->queryOne('SELECT link FROM thong_bao WHERE id=? AND nguoi_nhan_id=? FOR UPDATE',[$id,$userId]);
            if($row){$stmt=$this->db->prepare('UPDATE thong_bao SET da_doc=1 WHERE id=? AND nguoi_nhan_id=? AND da_doc=0');$stmt->execute([$id,$userId]);}
            $this->db->commit();return $row?:null;
        }catch(\Throwable $error){if($this->db->inTransaction())$this->db->rollBack();throw $error;}
    }
    public function readAll(int $userId): void
    {
        $stmt=$this->db->prepare('UPDATE thong_bao SET da_doc=1 WHERE nguoi_nhan_id=? AND da_doc=0');$stmt->execute([$userId]);
    }
}
