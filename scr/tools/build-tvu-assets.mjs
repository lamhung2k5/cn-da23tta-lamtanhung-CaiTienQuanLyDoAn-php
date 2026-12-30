import fs from 'node:fs';
import{authEye}from '../resources/tvu/design-system/scripts/authentication-components.mjs';
import path from 'node:path';
import {createHash} from 'node:crypto';
const root=path.resolve(import.meta.dirname,'..'),design=path.join(root,'resources/tvu/design-system');
const inputs={
 'header-interactions.css':path.join(root,'resources/tvu/header-interactions.css'),
 'account-trigger.css':path.join(root,'resources/tvu/account-trigger.css'),
 'banner.js':path.join(root,'resources/tvu/banner.js'),'leader-banners.css':path.join(root,'resources/tvu/leader-banners.css'),'leader-banners.js':path.join(root,'resources/tvu/leader-banners.js'),'milestones.css':path.join(root,'resources/tvu/milestones.css'),'milestones.js':path.join(root,'resources/tvu/milestones.js'),'combobox.css':path.join(root,'resources/tvu/combobox.css'),'combobox.js':path.join(root,'resources/tvu/combobox.js'),'toast.css':path.join(root,'resources/tvu/toast.css'),'toast.js':path.join(root,'resources/tvu/toast.js'),'confirm-dialog.js':path.join(root,'resources/tvu/confirm-dialog.js'),
 'student-detail-link.css':path.join(root,'resources/tvu/student-detail-link.css'),'student-detail-link.js':path.join(root,'resources/tvu/student-detail-link.js'),
 'personal-notifications.js':path.join(root,'resources/tvu/personal-notifications.js'),
 'staff-profile.css':path.join(root,'resources/tvu/staff-profile.css'),'staff-profile.js':path.join(root,'resources/tvu/staff-profile.js'),
 'menu-links.css':path.join(root,'resources/tvu/menu-links.css'),'menu-links.js':path.join(root,'resources/tvu/menu-links.js'),
 'leader-announcements.css':path.join(root,'resources/tvu/leader-announcements.css'),'leader-announcements.js':path.join(root,'resources/tvu/leader-announcements.js'),
 'thesis-content.css':path.join(root,'resources/tvu/thesis-content.css'),'thesis-admin.css':path.join(root,'resources/tvu/thesis-admin.css'),'thesis-admin.js':path.join(root,'resources/tvu/thesis-admin.js'),
 'leader-faculty.css':path.join(root,'resources/tvu/leader-faculty.css'),'leader-faculty.js':path.join(root,'resources/tvu/leader-faculty.js'),
 'account-import.css':path.join(root,'resources/tvu/account-import.css'),'account-import.js':path.join(root,'resources/tvu/account-import.js'),
 'leader-accounts.css':path.join(root,'resources/tvu/leader-accounts.css'),'leader-accounts.js':path.join(root,'resources/tvu/leader-accounts.js'),
 'leader-settings.css':path.join(root,'resources/tvu/leader-settings.css'),'leader-settings.js':path.join(root,'resources/tvu/leader-settings.js'),
 'leader-export.css':path.join(root,'resources/tvu/leader-export.css'),
 'leader-export.js':path.join(root,'resources/tvu/leader-export.js'),
 'leader-export-print.css':path.join(root,'resources/tvu/leader-export-print.css'),
 'leader-export-print.js':path.join(root,'resources/tvu/leader-export-print.js'),

 'leader-assignment.css':path.join(root,'resources/tvu/leader-assignment.css'),'leader-assignment.js':path.join(root,'resources/tvu/leader-assignment.js'),
 'leader-approved.css':path.join(root,'resources/tvu/leader-approved.css'),'leader-approved.js':path.join(root,'resources/tvu/leader-approved.js'),
 'admin-table.css':path.join(root,'resources/tvu/admin-table.css'),
 'leader-review.css':path.join(root,'resources/tvu/leader-review.css'),'leader-review.js':path.join(root,'resources/tvu/leader-review.js'),
 'leader-dashboard.css':path.join(root,'resources/tvu/leader-dashboard.css'),'dashboard-layout.css':path.join(root,'resources/tvu/dashboard-layout.css'),'leader-dashboard.js':path.join(root,'resources/tvu/leader-dashboard.js'),
 'lecturer-review.css':path.join(root,'resources/tvu/lecturer-review.css'),'lecturer-review.js':path.join(root,'resources/tvu/lecturer-review.js'),
 'lecturer-students.css':path.join(root,'resources/tvu/lecturer-students.css'),
 'topic-management.css':path.join(root,'resources/tvu/topic-management.css'),'topic-management.js':path.join(root,'resources/tvu/topic-management.js'),
 'lecturer-dashboard.css':path.join(root,'resources/tvu/lecturer-dashboard.css'),'lecturer-dashboard.js':path.join(root,'resources/tvu/lecturer-dashboard.js'),
 'personal-notifications.css':path.join(root,'resources/tvu/personal-notifications.css'),
 'student-profile.css':path.join(root,'resources/tvu/student-profile.css'),
 'workspace-common.css':path.join(root,'resources/tvu/workspace-common.css'),
 'workspace-public.css':path.join(root,'resources/tvu/workspace-public.css'),'workspace-shell.js':path.join(root,'resources/tvu/workspace-shell.js'),
 'workspace.css':path.join(design,'styles/internal-shell.css'),'workspace-navigation.css':path.join(design,'styles/unified-navigation.css'),
 'sidebar.css':path.join(design,'styles/sidebar-rc1.css'),'sidebar.js':path.join(design,'scripts/sidebar-rc1.js'),
 'student-dashboard.css':path.join(design,'styles/student-dashboard.css'),'student-dashboard-shared.css':path.join(design,'styles/student-dashboard-shared.css'),
 'student-catalog.css':path.join(design,'styles/student-topic-catalog.css'),'internal-countdown.css':path.join(design,'styles/internal-academic-countdown.css'),
 'account.js':path.join(root,'resources/tvu/account.js'),'student-shell.js':path.join(root,'resources/tvu/workspace-shell.js'),
 'student-page.js':path.join(root,'resources/tvu/student-page.js'),'student-production.css':path.join(root,'resources/tvu/student-production.css'),
 'tokens.css':path.join(design,'tokens/theme.css'),'landing.css':path.join(design,'styles/landing.css'),
 'refinement.css':path.join(design,'styles/landing-refinement.css'),'layout.css':path.join(design,'styles/landing-rc1.css'),
 'header.js':path.join(design,'scripts/header-navigation.js'),'theme.js':path.join(design,'scripts/theme-init.js'),
 'production.css':path.join(root,'resources/tvu/production.css'),'landing.js':path.join(root,'resources/tvu/landing.js'),
 'topic-layers.css':path.join(design,'tokens/contextual-layers.css'),
 'academic-category.css':path.join(design,'tokens/academic-category.css'),
 'topics.css':path.join(design,'styles/topic-system.css'),
 'filter-controls.css':path.join(design,'styles/filter-controls.css'),
 'contextual-drawer.css':path.join(design,'styles/contextual-drawer.css'),
 'topic-academic.css':path.join(design,'styles/topic-academic.css'),
 'topic-section-navigation.js':path.join(design,'scripts/topic-section-navigation.js'),
 'contextual-drawer.js':path.join(design,'scripts/contextual-drawer.js'),
 'topics.js':path.join(root,'resources/tvu/topics.js'),
 'lecturers.css':path.join(design,'styles/lecturer-system.css'),
 'lecturer-feedback.css':path.join(design,'styles/lecturer-feedback.css'),
 'lecturer-profile.css':path.join(design,'styles/lecturer-profile.css'),
 'lecturer-profile.js':path.join(root,'resources/tvu/lecturer-profile.js'),
 'lecturers.js':path.join(root,'resources/tvu/lecturers.js'),
 'change-password.css':path.join(design,'styles/change-password.css'),
 'auth-theme.js':path.join(design,'scripts/public-shell.js'),
 'change-password.js':path.join(root,'resources/tvu/change-password.js'),
 'auth-controls.css':path.join(design,'styles/auth-controls.css'),
 'authentication.css':path.join(design,'styles/authentication.css'),
 'authentication.js':path.join(root,'resources/tvu/authentication.js'),
 'password-support.css':path.join(design,'styles/password-support.css'),
 'article.css':path.join(design,'styles/article-detail.css'),
 'announcement-list.css':path.join(design,'styles/announcement-list.css'),
 'logo.png':path.join(root,'assets/images/logo.png'),'campus.png':path.join(root,'img/backgourd234.png')
};
fs.mkdirSync(path.join(root,'assets/tvu'),{recursive:true});
// Share production menu/theme behaviour without loading the landing calendar adapter.
const landingSource=fs.readFileSync(inputs['landing.js'],'utf8');
const start=landingSource.indexOf(' const updateTheme='),end=landingSource.indexOf(' const civil=');
if(start<0||end<=start)throw Error('Review production shell extraction');
const shell=Buffer.from("(() => {\n const $=s=>document.querySelector(s),root=document.documentElement;\n"+landingSource.slice(start,end)+"\n})();\n");
inputs['public.js']=shell;
// Reuse only the approved eye icon, never the synthetic authentication adapter.
inputs['authentication.js']=Buffer.from('(() => { const tvuAuthEye='+authEye.toString()+';\n'+fs.readFileSync(inputs['authentication.js'],'utf8')+'\n})();'); 
inputs['change-password.js']=Buffer.from('(() => { const tvuAuthEye='+authEye.toString()+';\n'+fs.readFileSync(path.join(design,'scripts/change-password-controls.js'),'utf8')+'\n'+fs.readFileSync(inputs['change-password.js'],'utf8')+'\n})();');
for(const key of ['workspace.css','workspace-navigation.css','student-dashboard.css'])inputs[key]=Buffer.from(fs.readFileSync(inputs[key],'utf8').replaceAll('.ias-demo-page','.tvu-workspace-page'));
inputs['student-dashboard.css']=Buffer.from(fs.readFileSync(path.join(design,'styles/student-dashboard-shared.css'),'utf8')+'\n'+inputs['student-dashboard.css'].toString().replace(/^\uFEFF/,'').replace(/^@import[^;]*student-dashboard-shared\.css[^;]*;\s*/,''));
inputs['leader-accounts.js']=Buffer.from('(() => { const tvuAuthEye='+authEye.toString()+';\n'+fs.readFileSync(inputs['leader-accounts.js'],'utf8')+'\n})();');
const manifest={version:1,files:{},sha256:{}};
for(const [key,file]of Object.entries(inputs)){
 const content=Buffer.isBuffer(file)?file:fs.readFileSync(file),hash=createHash('sha256').update(content).digest('hex');
 if(key.endsWith('.css')&&/url\(\s*['"]?(?!data:|#)/i.test(content.toString()))throw Error('Review CSS asset closure before building '+key);
 const name=key.replace(/(\.[^.]+)$/,'-'+hash.slice(0,12)+'$1');manifest.files[key]='assets/tvu/'+name;manifest.sha256[key]=hash;
 fs.writeFileSync(path.join(root,manifest.files[key]),content);
}
fs.writeFileSync(path.join(root,'config/tvu-assets.json'),JSON.stringify(manifest,null,2)+'\n');
console.log('Built '+Object.keys(inputs).length+' assets (no fixture runtime).');
