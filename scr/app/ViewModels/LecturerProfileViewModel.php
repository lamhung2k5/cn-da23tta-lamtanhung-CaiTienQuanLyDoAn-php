<?php
namespace App\ViewModels;
final class LecturerProfileViewModel
{
    public static function category(array $query): string
    {
        $value=$query['he_dao_tao'] ?? 'all';
        return is_string($value) && in_array($value,['all','co_so_nganh','chuyen_nganh'],true) ? $value : 'all';
    }
    public static function topic(array $row, array $profile): array
    {
        foreach (['so_luong_sv','so_luong_da_dang_ky'] as $key) {
            if (!isset($row[$key]) || filter_var($row[$key],FILTER_VALIDATE_INT)===false || (int)$row[$key]<0) {
                throw new \UnexpectedValueException('Missing or invalid approved capacity counter.');
            }
        }
        $row['con_lai']=max(0,(int)$row['so_luong_sv']-(int)$row['so_luong_da_dang_ky']);
        $row['ten_giang_vien']=$profile['ho_ten']; $row['email_giang_vien']=$profile['email'] ?? '';
        $topic=TopicCatalogViewModel::topic($row); $topic['context']='lecturer';
        $topic['createdAt']=''; $topic['dateLabel']='';
        if (!empty($row['created_at'])) {
            try { $date=new \DateTimeImmutable($row['created_at'],new \DateTimeZone('Asia/Ho_Chi_Minh'));
                $topic['createdAt']=$date->format(DATE_ATOM); $topic['dateLabel']=$date->format('d/m/Y');
            } catch (\Exception $error) { /* Invalid source date is omitted. */ }
        }
        return $topic;
    }
    public static function page(?array $row, array $rows, array $query, bool $unavailable=false): array
    {
        $category=self::category($query);$profile=null;$topics=[];
        $counts=['all'=>0,'co_so_nganh'=>0,'chuyen_nganh'=>0];
        if ($row) {
            $profile=LecturerDirectoryViewModel::lecturer($row);
            $profile['unit']=(string)($row['khoa'] ?? ''); $profile['expertise']=(string)($row['chuyen_mon'] ?? '');
            foreach ($rows as $source) {
                $topic=self::topic($source,$row);++$counts['all'];
                if (isset($counts[$topic['category']])) ++$counts[$topic['category']];
                if ($category==='all'||$topic['category']===$category) $topics[]=$topic;
            }
        }
        return ['title'=>'Thông tin giảng viên — TVU','article'=>true,'listing'=>false,'topicPage'=>true,'lecturerPage'=>true,
            'lecturerProfilePage'=>true,'links'=>\getMenuLinks(),'profile'=>$profile,'topics'=>$topics,
            'category'=>$category,'counts'=>$counts,'unavailable'=>$unavailable];
    }
}
