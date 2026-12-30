<?php
namespace App\ViewModels;

final class TopicCatalogViewModel
{
    public static function filters(array $query): array
    {
        $scalar = static fn(string $key, string $default = ''): string => isset($query[$key]) && is_scalar($query[$key]) ? trim((string)$query[$key]) : $default;
        return ['he_dao_tao'=>$scalar('he_dao_tao'), 'giang_vien'=>$scalar('giang_vien'), 'search'=>$scalar('search'), 'sort'=>$scalar('sort','created_at_desc')];
    }
    public static function topic(array $row): array
    {
        $text = static fn(string $key): string => (string)($row[$key] ?? '');
        $technology = $text('cong_nghe');
        $sections = [];
        foreach (['description'=>['Mô tả','Mô tả đề tài','mo_ta'], 'technology'=>['Công nghệ','Công nghệ sử dụng','cong_nghe'],
            'requirements'=>['Yêu cầu','Yêu cầu sinh viên','yeu_cau_sinh_vien'], 'notes'=>['Ghi chú','Ghi chú','ghi_chu']] as $key=>$spec) {
            if (trim($text($spec[2])) !== '') $sections[] = ['key'=>$key,'label'=>$spec[0],'title'=>$spec[1],'text'=>$text($spec[2])];
        }
        $email = $text('email_giang_vien');
        return ['id'=>(int)$row['id'], 'title'=>$text('tieu_de'), 'category'=>$text('he_dao_tao'),
            'categoryLabel'=>$text('he_dao_tao') === 'co_so_nganh' ? 'Cơ sở ngành' : 'Chuyên ngành',
            'lecturer'=>$text('ten_giang_vien'), 'email'=>filter_var($email,FILTER_VALIDATE_EMAIL) ? $email : '',
            'description'=>$text('mo_ta'), 'preview'=>preg_replace('/\s+/u',' ',trim($text('mo_ta'))) ?? '',
            'technology'=>$technology, 'technologies'=>array_values(\DeTaiModel::technologyTokens($technology)), 'remaining'=>(int)$row['con_lai'], 'capacity'=>(int)$row['so_luong_sv'], 'sections'=>$sections];
    }
    public static function page(array $rows, array $lecturers, array $filters, bool $unavailable = false): array
    {
        return ['title'=>'Danh sách đề tài — TVU', 'article'=>true, 'listing'=>false, 'topicPage'=>true,
            'links'=>\getMenuLinks(), 'filters'=>$filters, 'lecturers'=>$lecturers,
            'topics'=>array_map([self::class,'topic'],$rows), 'total'=>count($rows), 'unavailable'=>$unavailable];
    }
}
