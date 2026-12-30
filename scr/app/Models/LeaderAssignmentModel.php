<?php
namespace App\Models;
final class LeaderAssignmentModel extends \BaseModel
{
    private const JOINS=' FROM dang_ky_de_tai dk JOIN sinh_vien sv ON sv.id=dk.sinh_vien_id JOIN nguoi_dung ns ON ns.id=sv.nguoi_dung_id JOIN de_tai dt ON dt.id=dk.de_tai_id JOIN giang_vien gv ON gv.id=dt.giang_vien_id JOIN nguoi_dung ng ON ng.id=gv.nguoi_dung_id LEFT JOIN giang_vien gc ON gc.id=dk.giang_vien_cham_id LEFT JOIN nguoi_dung nc ON nc.id=gc.nguoi_dung_id ';
    private function scope(array $f): array {
        $w="dk.trang_thai='da_duyet'";$p=[];
        foreach(['loai'=>'dt.he_dao_tao','giang_vien'=>'gv.id','gv_cham'=>'gc.id'] as $key=>$column)if($f[$key]!==''&&$f[$key]!==0){$w.=' AND '.$column.'=?';$p[]=$f[$key];}
        if($f['search']!==''){$w.=' AND (LOCATE(?,ns.ho_ten)>0 OR LOCATE(?,sv.ma_sinh_vien)>0 OR LOCATE(?,dt.tieu_de)>0)';array_push($p,...array_fill(0,3,$f['search']));}
        if($f['phan_cong']!=='')$w.=' AND dk.giang_vien_cham_id IS '.($f['phan_cong']==='da_phan_cong'?'NOT ':'').'NULL';
        return [$w,$p];
    }
    public function total(array $f): int {[$w,$p]=$this->scope($f);return (int)$this->queryOne('SELECT COUNT(*) n'.self::JOINS.'WHERE '.$w,$p)['n'];}
    public function page(array $f,int $offset): array {[$w,$p]=$this->scope($f);return $this->query('SELECT dk.id,dk.trang_thai,dk.giang_vien_cham_id,dk.ngay_phan_cong_cham,dt.id AS topic_id,dt.tieu_de,dt.he_dao_tao,ns.ho_ten AS ten_sinh_vien,sv.ma_sinh_vien,sv.lop,ng.ho_ten AS ten_huong_dan,gv.ma_giang_vien AS ma_huong_dan,nc.ho_ten AS ten_cham,gc.ma_giang_vien AS ma_cham'.self::JOINS.'WHERE '.$w.' ORDER BY dk.id DESC LIMIT 10 OFFSET '.max(0,$offset),$p);}
    public function counts(): array {$out=[''=>0,'co_so_nganh'=>0,'chuyen_nganh'=>0];foreach($this->query("SELECT dt.he_dao_tao,COUNT(*) n FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dk.trang_thai='da_duyet' GROUP BY dt.he_dao_tao") as $r)if(isset($out[$r['he_dao_tao']])){$out[$r['he_dao_tao']]=(int)$r['n'];$out['']+=(int)$r['n'];}return $out;}
    public function lecturers(): array {return $this->query('SELECT gv.id,gv.ma_giang_vien,nd.ho_ten FROM giang_vien gv JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id ORDER BY nd.ho_ten,gv.id');}
    /** Tiến độ phân công theo giảng viên hướng dẫn, người còn thiếu nhiều nhất đứng trước. */
    public function progress(string $type): array
    {
        $where = "dk.trang_thai='da_duyet'";
        $params = [];
        if ($type !== '') {
            $where .= ' AND dt.he_dao_tao=?';
            $params[] = $type;
        }

        return $this->query(
            'SELECT gv.id,gv.ma_giang_vien,nd.ho_ten,COUNT(*) AS total,COUNT(dk.giang_vien_cham_id) AS done'
            . ' FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id'
            . ' JOIN giang_vien gv ON gv.id=dt.giang_vien_id JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id'
            . ' WHERE ' . $where . ' GROUP BY gv.id,gv.ma_giang_vien,nd.ho_ten'
            . ' ORDER BY COUNT(*)-COUNT(dk.giang_vien_cham_id) DESC,nd.ho_ten,gv.id',
            $params
        );
    }

    public function registration(int $id): ?array {return $this->queryOne('SELECT dk.* FROM dang_ky_de_tai dk WHERE dk.id=?',[$id])?:null;}

    // Ba hàm dưới đây phục vụ lưu phân công: Service phải mở transaction trước khi gọi.

    /** Đọc và khóa ghi một đăng ký đến khi transaction kết thúc. */
    public function lockRegistration(int $id): ?array
    {
        return $this->queryOne('SELECT * FROM dang_ky_de_tai WHERE id=? FOR UPDATE', [$id]) ?: null;
    }

    /** Khóa chia sẻ giảng viên để không bị xóa giữa chừng; false nếu không tồn tại. */
    public function lockLecturer(int $id): bool
    {
        return (bool) $this->queryOne('SELECT id FROM giang_vien WHERE id=? LOCK IN SHARE MODE', [$id]);
    }

    /** Gán giảng viên chấm và ghi thời điểm; null để hủy phân công. */
    public function updateGrader(int $registrationId, ?int $lecturerId): void
    {
        $date = $lecturerId === null ? 'NULL' : 'NOW()';
        $statement = $this->db->prepare(
            'UPDATE dang_ky_de_tai SET giang_vien_cham_id=?,ngay_phan_cong_cham=' . $date . ' WHERE id=?'
        );
        $statement->execute([$lecturerId, $registrationId]);
    }
}
