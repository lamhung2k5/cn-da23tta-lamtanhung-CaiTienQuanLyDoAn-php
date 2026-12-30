// Lecturer composition reuses the existing workspace Drawer and confirmation controller.
(() => {
 const shell=window.TVUWorkspaceShell,drawer=window.TVUStudentPage?.drawer;if(!shell||!drawer)return;
 document.addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;const topic=e.target.closest('[data-student-detail]');if(topic){document.querySelector('#topic-drawer-heading').textContent='Chi tiết đề tài';return;}const trigger=e.target.closest('[data-lecturer-requests]');if(!trigger)return;const template=document.querySelector('#lecturer-requests-'+CSS.escape(trigger.dataset.lecturerRequests));if(!template)return;e.preventDefault();shell.closeAll();drawer.open({html:template.innerHTML,trigger,academic:{category:trigger.dataset.category,label:trigger.dataset.categoryLabel}});document.querySelector('#topic-drawer-heading').textContent='Yêu cầu đăng ký';},true);
})();
