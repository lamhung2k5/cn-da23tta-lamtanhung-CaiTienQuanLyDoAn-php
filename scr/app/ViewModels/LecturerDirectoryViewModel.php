<?php
namespace App\ViewModels;

final class LecturerDirectoryViewModel
{
    public static function present($value): bool
    {
        return $value !== null && trim((string)$value) !== '';
    }

    public static function lecturer(array $row): array
    {
        $text = static fn(string $key): string => (string)($row[$key] ?? '');
        $id = (int)$row['id'];
        return ['id'=>$id, 'fullName'=>$text('ho_ten'), 'academicDegree'=>$text('hoc_ham_hoc_vi'),
            'publicRole'=>$text('chuc_vu_cong_khai'), 'email'=>$text('email'),
            'phone'=>$text('so_dien_thoai'), 'extension'=>$text('so_noi_bo'),
            'href'=>BASE_URL.'giang_vien_chi_tiet_v2.php?id='.$id];
    }

    public static function page(array $publicRows, bool $unavailable = false): array
    {
        return ['title'=>'Giảng viên hướng dẫn — TVU', 'article'=>true, 'listing'=>false,
            'lecturerPage'=>true, 'links'=>\getMenuLinks(), 'unavailable'=>$unavailable,
            'lecturers'=>array_map([self::class,'lecturer'],$publicRows), 'total'=>count($publicRows)];
    }
}
