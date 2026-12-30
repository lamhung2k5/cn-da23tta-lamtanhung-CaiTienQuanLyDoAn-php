<?php
namespace App\Services;

use App\Models\LeaderDashboardModel;
use App\ViewModels\LeaderDashboardViewModel as VM;
use App\ViewModels\TopicManagementViewModel;

final class LeaderDashboardService
{
    private LeaderDashboardModel $model;
    private array $user;

    public function __construct()
    {
        $this->user = \getCurrentUser() ?? [];
        if (($this->user['vai_tro'] ?? '') !== ROLE_LANH_DAO) throw new TopicManagementException('Bạn không có quyền truy cập.',403);
        $this->model = new LeaderDashboardModel();
    }

    public function data(): array
    {
        $stats = (new \LanhDaoModel())->getThongKeTongQuan();
        $counts = $this->model->counts();
        $categories = [];
        foreach (VM::TYPES as $type=>$label) {
            $categories[$type] = ['label'=>$label,'count'=>$counts[$type],'topics'=>$this->model->recent($type)];
        }
        return ['stats'=>VM::stats($stats),'categories'=>$categories,'boards'=>MilestoneBoard::build(true)];
    }

    public function pending(int $id, bool $lock = false): array
    {
        return (new LeaderTopicDecisionService())->pending($id,$lock);
    }

    public function decide(array $input): array
    {
        return (new LeaderTopicDecisionService())->decide($input);
    }
}
