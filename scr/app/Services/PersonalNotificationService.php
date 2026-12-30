<?php
namespace App\Services;
use App\Models\PersonalNotificationModel;use App\ViewModels\PersonalNotificationViewModel as VM;use App\ViewModels\PaginationViewModel;
final class PersonalNotificationService
{
    private function owner(): int
    {
        if(!in_array(\getCurrentUser()['vai_tro']??null,[ROLE_SINH_VIEN,ROLE_GIANG_VIEN,ROLE_LANH_DAO],true))throw new \DomainException('Bạn không có quyền xem thông báo này.');
        return (int)\getCurrentUser()['id'];
    }
    public function data(array $query): array
    {
        $id=$this->owner();$f=VM::filters($query);$model=new PersonalNotificationModel();$counts=$model->totals($id);$total=$counts[$f['filter']];$pages=max(1,(int)ceil($total/10));$f['page']=min($f['page'],$pages);
        $rows=$model->page($id,$f['filter']==='unread',10,($f['page']-1)*10);
        $role=(string)\getCurrentUser()['vai_tro'];$mode=VM::mode($role,$query['mode']??null);
        return VM::base($role,$mode)+[
          'notificationCount'=>$counts['unread'],'counts'=>$counts,'filters'=>$f,'total'=>$total,'from'=>$rows?($f['page']-1)*10+1:0,'to'=>($f['page']-1)*10+count($rows),
          'items'=>array_map(static fn($row)=>VM::item($row,$f,$mode),$rows),'pagination'=>PaginationViewModel::create($f['page'],$pages,BASE_URL.'thong_bao.php?'.http_build_query(['filter'=>$f['filter']]+($mode!==''?['mode'=>$mode]:[])))];
    }
    public function act(array $input): ?string
    {
        $id=$this->owner();$action=$input['action']??null;$model=new PersonalNotificationModel();
        if($action==='mark_all_read'){$model->readAll($id);\setFlashMessage('success','Đã đánh dấu tất cả thông báo là đã đọc.');return null;}
        if($action!=='mark_read')throw new \InvalidArgumentException('Thao tác không hợp lệ.');
        $notice=is_string($input['id']??null)||is_int($input['id']??null)?filter_var($input['id'],FILTER_VALIDATE_INT):false;
        if(!$notice||$notice<1)throw new \InvalidArgumentException('Thông báo không hợp lệ.');
        $row=$model->read($id,$notice);if(!$row)throw new \OutOfBoundsException('Không tìm thấy thông báo.');
        return VM::destination($row['link']??null);
    }
}
