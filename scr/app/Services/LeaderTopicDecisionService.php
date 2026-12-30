<?php
namespace App\Services;

use App\Models\LeaderDashboardModel;
use App\ViewModels\LeaderDashboardViewModel as VM;
use App\ViewModels\TopicManagementViewModel;

final class LeaderTopicDecisionService
{
    private LeaderDashboardModel $model;
    private array $user;

    public function __construct()
    {
        $this->user = \getCurrentUser() ?? [];
        if (($this->user['vai_tro'] ?? '') !== ROLE_LANH_DAO) throw new TopicManagementException('Bạn không có quyền truy cập.',403);
        $this->model = new LeaderDashboardModel();
    }

    public function pending(int $id, bool $lock = false): array
    {
        $row = $this->model->topic($id,$lock);
        if (!$row) throw new TopicManagementException('Đề tài không tồn tại.',404);
        if ($row['trang_thai'] !== STATUS_CHO_DUYET) throw new TopicManagementException('Đề tài không còn ở trạng thái chờ duyệt. Vui lòng tải lại danh sách.',409);
        return $row;
    }

    public function decide(array $input): array
    {
        $id = $input['id'] ?? null;
        if (!is_scalar($id) || !filter_var($id,FILTER_VALIDATE_INT) || (int)$id<1) throw new TopicManagementException('Đề tài không hợp lệ.');
        $action = $input['action'] ?? '';
        if (!is_string($action) || !in_array($action,['duyet','tu_choi'],true)) throw new TopicManagementException('Thao tác không hợp lệ.');
        $version = $input['version'] ?? null;
        if (!is_string($version) || !preg_match('/^[a-f0-9]{64}$/D',$version)) throw new TopicManagementException('Vui lòng mở lại chi tiết đề tài trước khi xử lý.',409);
        $reason = null;
        if ($action==='tu_choi') {
            if (!is_string($input['ly_do'] ?? null) || trim($input['ly_do'])==='') throw new TopicManagementException('Vui lòng nhập lý do từ chối.',422);
            $reason = trim($input['ly_do']);
            if (strlen($reason)>65535) throw new TopicManagementException('Lý do từ chối quá dài để lưu. Vui lòng rút gọn.',422);
        }
        $db = \Database::getInstance()->getConnection();
        $db->beginTransaction();
        try {
            $row = $this->pending((int)$id,true);
            if (!hash_equals(TopicManagementViewModel::revision($row),$version)) throw new TopicManagementException('Nội dung đề tài vừa thay đổi. Vui lòng mở lại chi tiết để kiểm tra.',409);
            $status = $action==='duyet'?STATUS_DA_DUYET:STATUS_TU_CHOI;
            // Same state fields and history as DeTaiModel; compose them here because its methods commit their own transaction.
            $changes = ['trang_thai'=>$status];
            if ($reason!==null) $changes['ly_do_tu_choi'] = $reason;
            (new \DeTaiModel())->update((int)$id,$changes);
            $this->model->history((int)$id,(int)$this->user['id'],$status,$reason);
            $notifications = new \ThongBaoModel();
            $sent = $action==='duyet'
                ? $notifications->thongBaoDeTaiDuocDuyet($row['giang_vien_id'],$row['tieu_de'])
                : $notifications->thongBaoDeTaiBiTuChoi($row['giang_vien_id'],$row['tieu_de'],$reason);
            if (!$sent) throw new \RuntimeException('Could not create lecturer notification.');
            $db->commit();
            return ['id'=>(int)$id,'message'=>($action==='duyet'?'Đã duyệt':'Đã từ chối').' đề tài “'.$row['tieu_de'].'”.'];
        } catch (\Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            throw $error;
        }
    }

    public function decideMany(array $input): array
    {
        $action = $input['action'] ?? '';
        $ids = $input['ids'] ?? [];
        $versions = $input['versions'] ?? [];
        if (!is_string($action) || !in_array($action,['duyet','tu_choi'],true)) throw new TopicManagementException('Thao tác không hợp lệ.');
        if (!is_array($ids) || !$ids || count($ids)>10 || !is_array($versions)) throw new TopicManagementException('Vui lòng chọn tối đa 10 đề tài trên trang hiện tại.');
        if ($action==='tu_choi' && (!is_string($input['ly_do'] ?? null) || trim($input['ly_do'])==='' || strlen(trim($input['ly_do']))>65535)) throw new TopicManagementException('Vui lòng nhập lý do từ chối hợp lệ.',422);
        $unique = [];
        foreach ($ids as $id) {
            if (!is_scalar($id) || !filter_var($id,FILTER_VALIDATE_INT) || (int)$id<1) throw new TopicManagementException('Danh sách đề tài không hợp lệ.');
            $unique[(int)$id] = (int)$id;
        }
        $success = [];
        $errors = [];
        foreach ($unique as $id) {
            try {
                $success[] = $this->decide(['id'=>$id,'action'=>$action,'version'=>$versions[$id] ?? null,'ly_do'=>$input['ly_do'] ?? null]);
            } catch (\Throwable $error) {
                $known = $error instanceof TopicManagementException;
                if (!$known) \safeError($error);
                $errors[] = ['id'=>$id,'message'=>$known?$error->getMessage():'Chưa thể xử lý đề tài này. Vui lòng thử lại.','status'=>$known?$error->status:503];
            }
        }
        return ['successCount'=>count($success),'total'=>count($unique),'partial'=>(bool)$errors,'errors'=>$errors,
            'message'=>($action==='duyet'?'Đã duyệt ':'Đã từ chối ').count($success).' / '.count($unique).' đề tài.'];
    }
}
