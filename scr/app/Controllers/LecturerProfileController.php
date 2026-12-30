<?php
namespace App\Controllers;
use App\Core\View;
use App\ViewModels\LecturerProfileViewModel;
final class LecturerProfileController
{
    public function show(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET'); \securityDeny(405, 'Trang này chỉ dùng để tra cứu giảng viên.');
        }
        $profile=null; $topics=[]; $unavailable=false;
        try {
            $model=new \GiangVienModel();
            if (isset($_GET['id'])) {
                $id=is_scalar($_GET['id']) ? filter_var($_GET['id'],FILTER_VALIDATE_INT) : false;
                if ($id && $id>0) $profile=$model->getPublicProfile($id);
            } elseif (is_string($_GET['email'] ?? null)) {
                foreach ($model->getDirectory() as $row) {
                    if (strcasecmp($row['email'],$_GET['email'])===0) { $profile=$row; break; }
                }
            }
            // Profile includes every approved topic, including those with no remaining places.
            if ($profile) $topics=$model->getPublicTopics($profile['id']);
            $vm=LecturerProfileViewModel::page($profile,$topics,$_GET);
        } catch (\Throwable $error) {
            \safeError($error); $unavailable=true;
            $vm=LecturerProfileViewModel::page(null,[],$_GET,true); http_response_code(503); header('Retry-After: 60');
        }
        if (!$unavailable && !$profile) http_response_code(404);
        header('Cache-Control: no-store');
        $vm['content']=View::render('lecturers/profile',$vm);
        echo View::render('layouts/public',$vm);
    }
}
