<?php
namespace App\Models;

/** Atomic JSON repository. The stable lock file survives replacement of the configuration file. */
final class MenuLinksModel
{
    public const KEYS=['ket_qua_thi','bieu_mau_sinh_vien','bieu_mau_giang_vien'];
    private string $path;
    public function __construct(?string $path=null){$this->path=$path??ROOT_PATH.'/config/links_config.json';}

    public function read(): array
    {
        if(!is_file($this->path)) {
            $values=\getMenuLinkDefaults();
            return ['values'=>$values,'all'=>$values,'version'=>hash('sha256','missing')];
        }
        $raw=@file_get_contents($this->path);if($raw===false)throw new \RuntimeException('Cannot read menu links');
        $object=json_decode($raw,false,512,JSON_THROW_ON_ERROR);
        if(!$object instanceof \stdClass)throw new \RuntimeException('Invalid menu links configuration');
        $all=get_object_vars($object);$values=[];$defaults=\getMenuLinkDefaults();
        foreach(self::KEYS as $key){$value=array_key_exists($key,$all)?$all[$key]:$defaults[$key];if(!is_string($value))throw new \RuntimeException('Invalid menu link value');$values[$key]=$value;}
        return ['values'=>$values,'all'=>$all,'version'=>hash('sha256',$raw)];
    }

    public function save(array $values,string $version,bool $confirmed): array
    {
        $lock=@fopen($this->path.'.lock','c+b');if(!$lock)throw new \RuntimeException('Cannot lock menu links');$temp=null;
        try {
            if(!flock($lock,LOCK_EX))throw new \RuntimeException('Cannot lock menu links');
            $current=$this->read();
            if(!hash_equals($current['version'],$version))throw new \App\Services\TopicManagementException('Liên kết đã được người khác cập nhật. Vui lòng tải lại trang trước khi lưu.',409);
            $removed=[];foreach(self::KEYS as $key)if($current['values'][$key]!==''&&$values[$key]==='')$removed[]=$key;
            if($removed&&!$confirmed)throw new \App\Services\TopicManagementException('Vui lòng xác nhận tắt các mục đã xóa địa chỉ.',422,['confirm_clear'=>'Vui lòng xác nhận trước khi lưu.']);
            $all=array_replace($current['all'],$values);$json=json_encode((object)$all,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
            $temp=@tempnam(dirname($this->path),'.links-');
            if($temp===false||dirname($temp)!==realpath(dirname($this->path)))throw new \RuntimeException('Cannot create configuration draft');
            if(@file_put_contents($temp,$json,LOCK_EX)!==strlen($json))throw new \RuntimeException('Cannot write menu links');
            @chmod($temp,0644);
            if(!@rename($temp,$this->path))throw new \RuntimeException('Cannot replace menu links');
            $temp=null;
            return ['values'=>$values,'version'=>hash('sha256',$json)];
        }finally{if($temp&&is_file($temp))@unlink($temp);flock($lock,LOCK_UN);fclose($lock);}
    }
}
