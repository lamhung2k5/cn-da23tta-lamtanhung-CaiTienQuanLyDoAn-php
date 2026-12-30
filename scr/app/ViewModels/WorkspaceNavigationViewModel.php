<?php
namespace App\ViewModels;
/** Presentation only: routes point to existing role-protected endpoints. */
final class WorkspaceNavigationViewModel
{
    public static function forRole(string $role,?int $savedCount=null,bool $review=false,string $page=''): ?array
    {
        $menus=[
          'sinh_vien'=>['Sinh viên',[
            ['dashboard','Tổng quan','sinh_vien/dashboard.php','home'],['catalog','Đề tài có thể đăng ký','sinh_vien/danh_sach_de_tai.php','topics'],['my-topics','Đề tài của tôi','sinh_vien/de_tai_cua_toi.php','file'],['saved','Đề tài quan tâm','sinh_vien/de_tai_quan_tam.php','saved']]],
          'giang_vien'=>['Giảng viên',[
            ['dashboard','Tổng quan','giang_vien/dashboard.php','home'],['create','Tạo đề tài mới','giang_vien/danh_sach_de_tai.php?drawer=create','plus'],['topics','Quản lý đề tài','giang_vien/danh_sach_de_tai.php','topics'],['review','Duyệt sinh viên','giang_vien/duyet_sinh_vien.php','filecheck'],['students','Sinh viên của tôi','giang_vien/danh_sach_sinh_vien.php','users']]],
          'lanh_dao'=>['Lãnh đạo',[
            ['dashboard','Tổng quan','lanh_dao/dashboard.php','home',''],
            ['review','Duyệt đề tài','lanh_dao/duyet_de_tai.php','filecheck','Đề tài'],
            ['approved','Đề tài đã duyệt','lanh_dao/de_tai_da_duyet.php','checklist','Đề tài'],
            ['assign','Phân công chấm','lanh_dao/danh_sach_phan_cong.php','assignment','Chấm & xuất'],
            ['export','Xuất danh sách','lanh_dao/xuat_bao_cao.php','chart','Chấm & xuất'],
            ['thesis-notices','Trang kế hoạch đồ án','lanh_dao/quan_ly_noi_dung_do_an.php','calendar','Nội dung công khai'],
            ['announcements','Thông báo chung','lanh_dao/quan_ly_thong_bao.php','megaphone','Nội dung công khai'],
            ['banners','Ảnh trang chủ','lanh_dao/anh_trang_chu.php','image','Nội dung công khai'],
            ['lecturers','Hồ sơ công khai giảng viên','lanh_dao/gioi_thieu_giang_vien.php','idcard','Nội dung công khai'],
            ['links','Liên kết biểu mẫu','lanh_dao/cau_hinh_menu.php','link','Nội dung công khai'],
            ['accounts','Quản lý tài khoản','lanh_dao/quan_ly_nguoi_dung.php','users','Hệ thống'],
            ['settings','Thiết lập đợt đồ án','lanh_dao/cai_dat_thong_so.php','settings','Hệ thống'],
            ['lecturer-mode','Chế độ Giảng viên','giang_vien/dashboard.php','swap','-']]]
        ];
        if(!isset($menus[$role]))return null;
        [$label,$rows]=$menus[$role];$items=[];
        foreach($rows as $row){
            // The optional fifth value names the sidebar group; '-' is a divider without a heading.
            [$id,$text,$route,$icon]=$row;
            if($role==='giang_vien'&&$id==='review'&&!$review)continue;
            $items[]=['id'=>$id,'label'=>$text,'href'=>BASE_URL.$route,'icon'=>$icon,'current'=>$page!==''&&$id===$page,'count'=>$id==='saved'?$savedCount:null,'group'=>$row[4]??''];
        }
        return ['role'=>$role,'label'=>$label,'items'=>$items];
    }
}
