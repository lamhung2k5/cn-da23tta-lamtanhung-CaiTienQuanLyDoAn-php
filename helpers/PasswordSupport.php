<?php
class PasswordSupport {
    public const DEFAULT_INSTRUCTIONS = 'Vui lòng liên hệ trực tiếp bộ phận phụ trách quản lý đồ án của Khoa hoặc Lãnh đạo để được hỗ trợ cấp lại mật khẩu.';
    public static function settings() {
        $model = new CaiDatModel();
        $values = [];
        foreach (['email','dien_thoai','huong_dan'] as $field) {
            $row = $model->getByKey('ho_tro_mat_khau_' . $field);
            $values[$field] = $row ? (string)$row['value'] : '';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) { $values['email'] = ''; }
        if (!preg_match('/^[0-9+(). \-]{0,40}$/D', $values['dien_thoai'])) { $values['dien_thoai'] = ''; }
        if (trim($values['huong_dan']) === '') { $values['huong_dan'] = self::DEFAULT_INSTRUCTIONS; }
        return $values;
    }
    public static function validate(array $input) {
        $data = [];
        foreach (['email'=>254,'dien_thoai'=>40,'huong_dan'=>2000] as $field=>$length) {
            $data[$field] = ThongBaoPolicy::text($input[$field] ?? '', 'Thông tin liên hệ', $length);
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) { throw new DomainException('Email hỗ trợ không hợp lệ.'); }
        if (!preg_match('/^[0-9+(). \-]{0,40}$/D', $data['dien_thoai'])) { throw new DomainException('Số điện thoại hỗ trợ không hợp lệ.'); }
        return $data;
    }
}
