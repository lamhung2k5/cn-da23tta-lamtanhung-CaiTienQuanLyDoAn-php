<?php
namespace App\Core;

final class View
{
    private const TEMPLATES = ['leaders/settings/limits','leaders/banners/index','leaders/banners/list','students/partials/topic-actions','students/partials/detail-fallback','students/partials/detail-unavailable','notifications/index','staff/profile','partials/profile-identity','partials/profile-fields','leaders/links/index','leaders/links/field','leaders/announcements/index','leaders/announcements/form','leaders/thesis/index','leaders/thesis/preview','leaders/thesis/timeline-form','thesis/public','partials/thesis-content','partials/thesis-timeline','leaders/faculty/index','leaders/faculty/form','leaders/import/index','leaders/accounts/index','leaders/accounts/create-form','leaders/accounts/security-form','partials/password-field','leaders/settings','leaders/settings/round','leaders/settings/pause','leaders/settings/rules','leaders/settings/support','partials/milestone-card','partials/milestone-panel','leaders/settings/step','leaders/settings/field','leaders/export','leaders/export-document','leaders/partials/export-table','leaders/assignment','leaders/approved','leaders/partials/approved-detail','partials/registered-students','leaders/review','leaders/partials/review-list','leaders/dashboard','leaders/partials/pending-panel','leaders/partials/topic-actions','partials/workspace-stat-cards','info/page','lecturers/review','lecturers/partials/review-actions','lecturers/students','lecturers/tm/index','lecturers/tm/listing','lecturers/tm/form','lecturers/tm/form-actions','lecturers/tm/detail','lecturers/tm/detail-actions','lecturers/tm/students','lecturers/tm/error','layouts/workspace','lecturers/dashboard','lecturers/partials/request-list','students/notifications','students/profile','students/partials/profile-fields','partials/workspace-sidebar','students/saved','students/my-topics','students/error','layouts/student','students/dashboard','students/catalog','students/partials/sidebar','students/partials/countdown','students/partials/registration-card','students/partials/topic-card','students/partials/filter','partials/account-menu','auth/change-password', 'layouts/change-password', 'auth/partials/support-contact', 'auth/login', 'auth/support', 'lecturers/profile', 'lecturers/partials/overview', 'lecturers/partials/topic-filter', 'lecturers/index', 'lecturers/partials/icon', 'lecturers/partials/identity', 'lecturers/partials/academic-item', 'lecturers/partials/contact-item', 'lecturers/partials/card', 'lecturers/partials/role-filter', 'lecturers/partials/feedback', 'topics/partials/applied-filters', 'topics/index', 'topics/partials/card', 'topics/partials/document', 'topics/partials/lecturer', 'topics/partials/capacity', 'topics/partials/drawer', 'home/index', 'home/announcements', 'announcements/detail', 'layouts/public',
        'partials/public-header', 'partials/public-footer', 'partials/service-card', 'partials/navigation-dropdown',
        'partials/announcement-item', 'partials/pagination',
        'home/sections/top', 'home/sections/quick-services', 'home/sections/information'];

    public static function render(string $name, array $vm): string
    {
        if (!in_array($name, self::TEMPLATES, true)) {
            throw new \InvalidArgumentException('Unknown view.');
        }
        ob_start();
        try {
            require dirname(__DIR__) . '/Views/' . $name . '.php';
            return ob_get_clean();
        } catch (\Throwable $error) {
            ob_end_clean();
            throw $error;
        }
    }
}
