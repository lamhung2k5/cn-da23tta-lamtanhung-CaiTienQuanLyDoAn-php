<?php
namespace App\ViewModels;
/** Presentation-only link validation matching the approved CT4/PC3 link variant. */
final class ContactViewModel
{
    public static function href(string $kind,string $value): string
    {
        $raw=trim($value);
        if ($kind==='email' && strlen($raw)<=254 && preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+$/D',$raw) && filter_var($raw,FILTER_VALIDATE_EMAIL)) {
            [$local,$domain]=explode('@',$raw,2);
            if (strlen($local)>64||str_contains($raw,'..')) return '';
            foreach(explode('.',$domain) as $label) if(strlen($label)>63||str_starts_with($label,'-')||str_ends_with($label,'-')) return '';
            return 'mailto:'.str_replace('%40','@',rawurlencode($raw));
        }
        if ($kind==='phone' && preg_match('/^\+?[0-9 ()-]+$/D',$raw)) {
            $number=preg_replace('/[ ()-]/','',$raw);
            if (preg_match('/^(?:\+[1-9]\d{7,14}|0[35789]\d{8})$/D',$number)) return 'tel:'.$number;
        }
        return '';
    }
}
