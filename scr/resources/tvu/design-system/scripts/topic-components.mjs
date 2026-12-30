// Pure, escaped presentation components. No database, requests or authorization logic.
import {academicTopicCard} from './topic-academic.mjs';
export const topicEscape=value=>String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
export const topicIcons={filter:'<path d="M4 7h16M7 12h10M10 17h4"/>',user:'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',mail:'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>',bookmark:'<path d="M6 3h12v19l-6-4-6 4Z"/>',search:'<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>',close:'<path d="m6 6 12 12M18 6 6 18"/>',chevron:'<path d="m9 5 7 7-7 7"/>',check:'<path d="m5 12 4 4L19 6"/>'};
export const topicIcon=(name,size=16)=>`<svg class="topic-icon" width="${size}" height="${size}" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">${topicIcons[name]||topicIcons.check}</svg>`;
export const topicCategory=t=>`<span class="topic-category" data-category="${topicEscape(t.category)}">${t.category==='co_so_nganh'?'Cơ sở ngành':'Chuyên ngành'}</span>`;
export const topicCapacity=t=>`<span class="topic-capacity"><span class="topic-capacity-dot" aria-hidden="true"></span>${t.remaining>0?`Còn ${t.remaining}/${t.capacity} chỗ`:`Hết chỗ · 0/${t.capacity}`}</span>`;
export function topicMetadata(t){
 const email=typeof t.email==='string'&&/^[^\s@<>]+@[^\s@<>]+\.[^\s@<>]+$/.test(t.email)?t.email:null;
 return `<div class="topic-metadata">${t.lecturer?`<span>${topicIcon('user')}<span><span class="topic-meta-label">Giảng viên hướng dẫn</span><strong>${topicEscape(t.lecturer)}</strong></span></span>`:''}${email?`<span>${topicIcon('mail')}<a href="mailto:${topicEscape(email)}">${topicEscape(email)}</a></span>`:''}</div>`;
}
export function topicTags(t,full=false){
 if(typeof t.technologies==='string'&&t.technologies.trim())return `<div class="topic-technology-text${full?' topic-plain-text':' is-preview'}">${topicEscape(t.technologies)}</div>`;
 const tags=Array.isArray(t.technologies)?t.technologies.filter(s=>typeof s==='string'&&s.trim()):[];if(!tags.length)return '';
 return `<div class="topic-tags">${(full?tags:tags.slice(0,3)).map(s=>`<span class="topic-tag">${topicEscape(s)}</span>`).join('')}${!full&&tags.length>3?`<span class="topic-tag" aria-label="Còn ${tags.length-3} công nghệ">+${tags.length-3}</span>`:''}</div>`;
}
export const defaultTopicDimensions=()=>({approval:'da_duyet',period:'open',registration:'none',eligibility:'eligible',lecturer:'available',interest:'none',availability:'available',mode:'auto'});
export const topicStatePresets={
 ready:{},manual:{mode:'manual'},pending:{registration:'pending'},registered:{registration:'registered'},full:{},
 ineligible:{eligibility:'same-type'},pending_other:{eligibility:'pending-other'},lecturer_full:{lecturer:'full'},
 before:{period:'before'},closed:{period:'closed'},paused:{period:'paused'},unconfigured:{period:'unconfigured'},
 unavailable:{availability:'unavailable'},interest_processing:{interest:'processing'},interest_limit:{interest:'limit'},interest_blocked:{eligibility:'same-type',interest:'blocked'},
};
export function topicRegistration(t,dimensions){
 const d={...defaultTopicDimensions(),...dimensions};
 if(d.availability!=='available'||d.approval!=='da_duyet')return {allowed:false,key:'unavailable',label:'Đề tài hiện không khả dụng',description:'Bạn có thể bỏ quan tâm hoặc chọn đề tài khác.'};
 if(d.registration==='registered')return {allowed:false,key:'registered',label:'Đã đăng ký',description:'Bạn đã đăng ký đề tài này.'};
 if(d.registration==='pending')return {allowed:false,key:'pending',label:'Đang chờ Giảng viên duyệt',description:'Chưa giữ chỗ hoặc xác nhận đề tài. Bạn có thể rút yêu cầu trong Đề tài của tôi.'};
 if(t.remaining<=0)return {allowed:false,key:'full',label:'Đã có sinh viên đăng ký',description:'Đề tài đã hết chỗ đăng ký.'};
 if(d.eligibility==='same-type')return {allowed:false,key:'ineligible',label:'Bạn đã có đề tài cùng hệ',description:'Không thể đăng ký thêm đề tài cùng hệ đã được duyệt.'};
 if(d.eligibility==='pending-other')return {allowed:false,key:'pending_other',label:'Đang chờ duyệt đề tài cùng hệ',description:'Hãy rút hoặc chờ xử lý yêu cầu hiện tại trước khi gửi yêu cầu khác.'};
 if(d.lecturer==='full')return {allowed:false,key:'lecturer_full',label:'Giảng viên đã đủ số lượng',description:'Chọn đề tài của giảng viên khác.'};
 const periods={before:['Chưa mở đăng ký','Đợt đăng ký chưa bắt đầu.'],closed:['Đã hết hạn đăng ký','Đợt đăng ký đã kết thúc.'],paused:['Đăng ký đang tạm đóng','Bạn vẫn có thể thêm hoặc bỏ đề tài quan tâm.'],unconfigured:['Chưa thiết lập lịch đăng ký','Vui lòng liên hệ Lãnh đạo.']};
 if(periods[d.period])return {allowed:false,key:d.period,label:periods[d.period][0],description:periods[d.period][1]};
 return {allowed:true,key:'open',label:d.mode==='manual'?'Gửi yêu cầu đăng ký':'Đăng ký ngay',description:'Đang mở đăng ký. Còn chỗ không đồng nghĩa đã giữ chỗ.'};
}
export function topicActions(t,{role='public',variant='balanced',dimensions=defaultTopicDimensions(),saved=false,detail=true}={}){
 const id=topicEscape(t.id),view=detail?`<button type="button" class="topic-link" data-topic-open="${id}">Xem chi tiết ${topicIcon('chevron')}</button>`:'';
 if(role==='public')return view;
 if(role==='student'){
  const s=topicRegistration(t,dimensions),blocked=!saved&&(dimensions.eligibility==='same-type'||dimensions.registration==='registered'||['limit','blocked','processing'].includes(dimensions.interest));
  const interestLabel=dimensions.interest==='processing'?'Đang xử lý':saved?'Đã quan tâm':dimensions.interest==='limit'?'Đạt giới hạn quan tâm':'Quan tâm';
  return `<div class="topic-actions">${view}<button type="button" class="topic-button topic-interest" data-topic-interest="${id}" aria-pressed="${saved}" ${blocked?'disabled':''}>${topicIcon('bookmark')}${variant==='saved'&&saved?'Bỏ quan tâm':interestLabel}</button><button type="button" class="topic-button topic-primary" data-topic-action="register" data-topic-id="${id}" ${s.allowed?'':'disabled'} aria-describedby="topic-state-${id}">${s.allowed?s.label:s.key==='pending'?'Đang chờ duyệt':'Đăng ký'}</button></div><div class="topic-registration-state" id="topic-state-${id}" role="status"><strong>${topicEscape(s.label)}</strong><p>${topicEscape(s.description)}</p></div>`;
 }
 const actions=role==='lecturer'&&['nhap','tu_choi'].includes(dimensions.approval)?[['edit','Sửa',''],['delete','Xóa','topic-danger'],...(dimensions.approval==='nhap'?[['submit','Gửi duyệt','topic-primary']]:[])]:role==='leader'&&dimensions.approval==='cho_duyet'?[['approve','Duyệt','topic-primary'],['reject','Từ chối','']]:[];
 return !view&&!actions.length?'':`<div class="topic-actions">${view}${actions.map(([action,label,cls])=>`<button type="button" class="topic-button ${cls}" data-topic-action="${action}" data-topic-id="${id}">${label}</button>`).join('')}</div>`;
}
export function topicDocument(t){
 const block=(title,text)=>text?`<section class="topic-document-section"><h3>${title}</h3><div class="topic-plain-text">${topicEscape(text)}</div></section>`:'';
 return `<div class="topic-document"><div class="topic-identity"><div class="topic-identity-top">${topicCategory(t)}${topicCapacity(t)}</div><h2>${topicEscape(t.title)}</h2>${topicMetadata(t)}</div><div class="topic-document-content">${block('Mô tả đề tài',t.description)}${t.technologies?.length?`<section class="topic-document-section"><h3>Công nghệ sử dụng</h3>${topicTags(t,true)}</section>`:''}${block('Yêu cầu sinh viên',t.requirements)}${block('Ghi chú',t.notes)}</div></div>`;
}
export function topicCard(t,options={}){
 const variant=options.variant||'balanced',unavailable=options.dimensions?.availability==='unavailable';
 if(variant==='balanced'&&(!options.role||options.role==='public'))return academicTopicCard(t,options);
 return `<article class="topic-card${unavailable?' is-unavailable':''}" data-topic-card="${topicEscape(t.id)}" data-variant="${topicEscape(variant)}">${variant==='full'?topicDocument(t):`<div class="topic-identity-top">${topicCategory(t)}${topicCapacity(t)}</div><h2 class="topic-card-title">${topicEscape(t.title)}</h2>${topicMetadata(t)}${t.description?`<p class="topic-description">${topicEscape(t.description.replace(/\s+/gu,' ').trim())}</p>`:''}`}<div class="topic-card-bottom">${variant==='full'?'':topicTags(t)}${topicActions(t,options)}</div>${options.role==='student'?'<p class="topic-interest-note">Quan tâm đề tài không đồng nghĩa với việc giữ chỗ đăng ký.</p>':''}</article>`;
}
export function topicSkeleton(){return `<div class="topic-skeleton" role="status" aria-label="Đang tải đề tài"><span>Đang tải đề tài…</span><i class="sk-category"></i><i class="sk-title"></i><i class="sk-meta"></i><i class="sk-description"></i><i class="sk-tags"></i></div>`;}
export function topicManagementTable(topics,{role,dimensions,savedIds=[]}){
 const selectable=role==='lecturer'&&dimensions.approval==='nhap';
 return `<div class="topic-table-region" role="region" aria-label="Bảng quản lý đề tài" tabindex="0"><table class="topic-management-table"><thead><tr>${selectable?'<th><input type="checkbox" id="topic-select-all" aria-label="Chọn tất cả đề tài nháp"></th>':''}<th>Tên đề tài</th><th>Loại đề tài</th><th>Số lượng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>${topics.map(t=>`<tr>${selectable?`<td><input type="checkbox" class="topic-row-select" value="${topicEscape(t.id)}" aria-label="Chọn ${topicEscape(t.title)}"></td>`:''}<td>${topicEscape(t.title)}</td><td>${topicCategory(t)}</td><td>${topicCapacity(t)}</td><td>${topicEscape({nhap:'Nháp',cho_duyet:'Chờ duyệt',da_duyet:'Đã duyệt',tu_choi:'Từ chối'}[dimensions.approval])}</td><td>${topicActions(t,{role,dimensions})}</td></tr>`).join('')}</tbody></table></div>${selectable?'<button class="topic-button topic-primary" type="button" id="topic-bulk-submit">Gửi duyệt đề tài đã chọn</button>':''}`;
}
