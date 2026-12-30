<?php
namespace App\Services;
use App\ViewModels\WorkspaceNavigationViewModel as VM;
final class WorkspaceNavigationService
{
    public static function unreadCount(): int
    {
        $user=\getCurrentUser();if(!$user)return 0;
        try{return (int)(new \ThongBaoModel())->countChuaDoc($user['id']);}catch(\Throwable $error){\safeError($error);return 0;}
    }
    public static function current(array $page=[]): ?array
    {
        $user=\getCurrentUser();if(!$user||!empty($_SESSION['bat_buoc_doi_mat_khau']))return null;
        $role=(string)$user['vai_tro'];$teaching=!empty($page['lecturerWorkspace'])&&in_array($role,[ROLE_GIANG_VIEN,ROLE_LANH_DAO],true);$menuRole=$teaching?ROLE_GIANG_VIEN:$role;$count=$page['savedCount']??null;$review=false;
        try{
            if($role===ROLE_SINH_VIEN&&!array_key_exists('savedCount',$page)){
                $student=(new \SinhVienModel())->getByNguoiDungId($user['id']);
                if($student)$count=(new \DeTaiQuanTamModel())->savedCount($student['id']);
            }
            if($menuRole===ROLE_GIANG_VIEN)$review=\RegistrationPolicy::needsReview();
        }catch(\Throwable $error){\safeError($error);}
        // Shared public routes have no active workspace destination.
        $navigation=VM::forRole($menuRole,$count,$review,(!empty($page['studentPage'])||$teaching||!empty($page['leaderDashboard'])||!empty($page['leaderReview'])||!empty($page['leaderApproved'])||!empty($page['leaderAssignment'])||!empty($page['leaderExport'])||!empty($page['leaderSettings'])||!empty($page['leaderAccounts'])||!empty($page['leaderImport'])||!empty($page['leaderFaculty'])||!empty($page['leaderThesis'])||!empty($page['leaderAnnouncements'])||!empty($page['leaderLinks'])||!empty($page['leaderBanners']))?(string)($page['page']??''):'');
        if($teaching&&$role===ROLE_LANH_DAO&&$navigation)$navigation['items'][]=['id'=>'leader-mode','label'=>'Chế độ Lãnh đạo','href'=>BASE_URL.'lanh_dao/dashboard.php','icon'=>'users','current'=>false,'count'=>null];
        return $navigation;
    }
}
