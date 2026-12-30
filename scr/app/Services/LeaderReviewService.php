<?php
namespace App\Services;

use App\Models\LeaderReviewModel;
use App\Models\LeaderDashboardModel;
use App\ViewModels\LeaderReviewViewModel as VM;
use App\ViewModels\PaginationViewModel;

final class LeaderReviewService
{
    public function data(array $query): array
    {
        new LeaderTopicDecisionService();
        $model = new LeaderReviewModel();
        $f = VM::filters($query);
        if ($f['giang_vien'] && !$model->lecturer($f['giang_vien'])) $f['giang_vien']=0;
        $total = $model->total($f);
        $pages = max(1,(int)ceil($total/10));
        $f['page'] = min($f['page'],$pages);
        $offset = ($f['page']-1)*10;
        $rows = $model->page($f,$offset);
        $counts = (new LeaderDashboardModel())->counts();
        $counts[''] = array_sum($counts);
        $params = $f;
        unset($params['page']);
        $base = BASE_URL.'lanh_dao/duyet_de_tai.php?'.http_build_query(array_filter($params,static fn($v)=>$v!==''&&$v!==0));
        $base = rtrim($base,'?');
        return ['filters'=>$f,'rows'=>$rows,'total'=>$total,'from'=>$rows?$offset+1:0,'to'=>$rows?$offset+count($rows):0,
            'counts'=>$counts,'lecturers'=>$model->lecturers($f['loai'],$f['giang_vien']),
            'pagination'=>PaginationViewModel::create($f['page'],$pages,$base)+['label'=>'Phân trang đề tài chờ duyệt']];
    }
}
