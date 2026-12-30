<?php
namespace App\Controllers;
use App\Core\View;
use App\Models\PublicTopicModel;
use App\ViewModels\TopicCatalogViewModel;

final class TopicController
{
    public function index(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET'); \securityDeny(405, 'Trang này chỉ dùng để tra cứu đề tài.');
        }
        $filters = TopicCatalogViewModel::filters($_GET);
        try {
            $model = new PublicTopicModel();
            $vm = TopicCatalogViewModel::page($model->search($filters), $model->lecturers(), $filters);
        } catch (\Throwable $error) {
            \safeError($error); http_response_code(503); header('Retry-After: 60');
            $vm = TopicCatalogViewModel::page([], [], $filters, true);
        }
        header('Cache-Control: no-store');
        $vm['content'] = View::render('topics/index', $vm);
        echo View::render('layouts/public', $vm);
    }
}
