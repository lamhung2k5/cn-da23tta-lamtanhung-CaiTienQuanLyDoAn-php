<?php
namespace App\Services;

use App\Models\LecturerReviewModel;
use App\Models\LecturerDashboardModel;
use App\ViewModels\LecturerReviewViewModel as VM;
use App\ViewModels\LecturerDashboardViewModel as Dashboard;
use App\ViewModels\TopicCatalogViewModel;
use App\ViewModels\PaginationViewModel;

final class LecturerReviewService
{
    private array $teacher;
    private array $user;
    private LecturerReviewModel $model;

    public function __construct()
    {
        $this->user = \getCurrentUser() ?? [];
        if (!in_array($this->user['vai_tro'] ?? '',[ROLE_GIANG_VIEN,ROLE_LANH_DAO],true)) {
            throw new TopicManagementException('Bạn không có quyền truy cập.',403);
        }
        $this->teacher = (new \GiangVienModel())->getByNguoiDungId($this->user['id']) ?: [];
        if (!$this->teacher) throw new TopicManagementException('Tài khoản chưa có hồ sơ giảng viên.',404);
        $this->model = new LecturerReviewModel();
    }

    public function data(array $query): array
    {
        $f = VM::filters($query);
        $teacher = (int)$this->teacher['id'];
        $selected = $f['xem'] ? $this->model->ownedTopic($teacher,$f['xem']) : null;
        if ($f['xem'] && !$selected) throw new TopicManagementException('Đề tài không tồn tại hoặc không thuộc quyền truy cập.',404);
        $total = $this->model->total($teacher,$f);
        $pages = max(1,(int)ceil($total/10));
        $f['page'] = min($pages,$f['page']);
        $rows = $this->model->page($teacher,$f,($f['page']-1)*10);
        $counts = [''=>0];
        foreach (['co_so_nganh','chuyen_nganh'] as $type) {
            $counts[$type] = $this->model->total($teacher,VM::filters(['loai'=>$type]));
            $counts[''] += $counts[$type];
        }
        $guidance = (new LecturerDashboardModel())->guidance($teacher);
        $documents = [];
        foreach ($rows as &$row) {
            $group = Dashboard::group($row,$this->teacher,$guidance[$row['he_dao_tao']]);
            $row['blockedReason'] = $group['reason'];
            $row['blockedQuota'] = $group['quota'];
            $topicRow = $row;
            $topicRow['id'] = $row['de_tai_id'];
            $topic = TopicCatalogViewModel::topic($topicRow);
            $topic['showCapacity'] = false;
            $documents[$topic['id']] = $topic;
        }
        unset($row);
        if ($selected) {
            $topic = TopicCatalogViewModel::topic($selected);
            $topic['showCapacity'] = false;
            $documents[$topic['id']] = $topic;
        }
        $offset = ($f['page']-1)*10;
        $params = $f;
        unset($params['page']);
        $base = BASE_URL.'giang_vien/duyet_sinh_vien.php?'.http_build_query(array_filter($params,static fn($v)=>$v!==''&&$v!==0));
        $base = rtrim($base,'?');
        return ['filters'=>$f,'rows'=>$rows,'total'=>$total,'counts'=>$counts,'documents'=>$documents,
            'selectedTopic'=>$selected,'from'=>$rows?$offset+1:0,'to'=>$rows?$offset+count($rows):0,
            'pagination'=>PaginationViewModel::create($f['page'],$pages,$base)+['label'=>'Phân trang yêu cầu chờ duyệt']];
    }

    public function decide(array $input): array
    {
        $action = $input['action'] ?? '';
        if (!is_string($action) || !in_array($action,['duyet','tu_choi'],true)) throw new TopicManagementException('Thao tác không hợp lệ.');
        $id = $input[$action==='duyet'?'id':'dang_ky_id'] ?? null;
        if (!is_scalar($id) || !filter_var($id,FILTER_VALIDATE_INT) || (int)$id<1) throw new TopicManagementException('Yêu cầu đăng ký không hợp lệ.');
        if (!$this->model->ownedRegistration((int)$this->teacher['id'],(int)$id)) throw new TopicManagementException('Yêu cầu không tồn tại hoặc không thuộc quyền truy cập.',404);
        $workflow = new \DangKyDeTaiModel();
        if ($action==='duyet') return $workflow->duyetSinhVien((int)$id,(int)$this->user['id']);
        $reason = $input['ly_do'] ?? '';
        if (!is_string($reason)) throw new TopicManagementException('Lý do từ chối không hợp lệ.',422);
        return $workflow->tuChoiSinhVien((int)$id,$reason);
    }
}
