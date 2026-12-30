<?php
namespace App\Services;
use App\Models\MenuLinksModel;

final class MenuLinksService
{
    private MenuLinksModel $model;
    public function __construct(?MenuLinksModel $model=null)
    {
        if((\getCurrentUser()['vai_tro']??'')!==ROLE_LANH_DAO)throw new TopicManagementException('Bạn không có quyền truy cập.',403);
        $this->model=$model??new MenuLinksModel();
    }
    public function data(): array{return $this->model->read();}
    public function validate(array $input): array
    {
        $values=[];$fields=[];
        foreach(MenuLinksModel::KEYS as $key){$value=$input[$key]??'';
            if(!is_string($value)){$fields[$key]='Liên kết không hợp lệ.';continue;}
            $value=trim($value);
            if(mb_strlen($value,'UTF-8')>4096||($value!==''&&(!filter_var($value,FILTER_VALIDATE_URL)||!in_array(strtolower(parse_url($value,PHP_URL_SCHEME)??''),['http','https'],true))))$fields[$key]='Nhập địa chỉ HTTP hoặc HTTPS hợp lệ, tối đa 4096 ký tự.';
            $values[$key]=$value;
        }
        if($fields)throw new TopicManagementException('Vui lòng kiểm tra các địa chỉ liên kết.',422,$fields);
        return $values;
    }
    public function save(array $input): array
    {
        $values=$this->validate($input);
        if(!is_string($input['version']??null))throw new TopicManagementException('Biểu mẫu không còn hợp lệ. Vui lòng tải lại trang.',409);
        return $this->model->save($values,$input['version'],($input['confirm_clear']??null)==='1');
    }
}
