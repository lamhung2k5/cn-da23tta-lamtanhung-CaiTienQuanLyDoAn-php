import {topicEscape,topicIcon,topicCapacity,topicActions} from './topic-components.mjs';
export const academicCategoryName=t=>t.category==='co_so_nganh'?'Cơ sở ngành':'Chuyên ngành';
export function topicTechnology(t){
 const source=t.technologies??t.cong_nghe;
 if(Array.isArray(source)){const items=source.filter(value=>typeof value==='string'&&value.trim());return {kind:items.length?'structured':'missing',items,text:''};}
 if(typeof source==='string'&&source.trim())return {kind:'descriptive',items:[],text:source};
 return {kind:'missing',items:[],text:''};
}
export function academicTechnologyContent(t,{full=false}={}){
 const value=topicTechnology(t);if(value.kind==='missing')return '';
 if(value.kind==='descriptive')return `<div class="topic-technology-text${full?' topic-plain-text':' is-preview'}" data-technology-kind="descriptive">${topicEscape(value.text)}</div>`;
 return `<div class="topic-tags topic-soft-tags" data-technology-kind="structured">${(full?value.items:value.items.slice(0,3)).map(s=>`<span class="topic-tag">${topicEscape(s)}</span>`).join('')}${!full&&value.items.length>3?`<span class="topic-tag" aria-label="Còn ${value.items.length-3} công nghệ">+${value.items.length-3}</span>`:''}</div>`;
}
export function academicLecturer(t){
 return t.lecturer?`<span class="topic-academic-lecturer" aria-label="Giảng viên hướng dẫn: ${topicEscape(t.lecturer)}">${topicIcon('user')}<strong>${topicEscape(t.lecturer)}</strong></span>`:'';
}
export function academicTopicCapacity(t,options={}){
 if(options.context!=='lecturer')return topicCapacity(t);
 const full=t.remaining<=0;
 return `<span class="topic-capacity${full?' is-full':''}" data-capacity-state="${full?'full':'available'}">${full?`Hết chỗ (0/${topicEscape(t.capacity)})`:`Còn ${topicEscape(t.remaining)}/${topicEscape(t.capacity)} chỗ`}</span>`;
}
export function academicTopicDate(t){
 if(!t.createdAt||!Number.isFinite(Date.parse(t.createdAt)))return '';
 const date=new Date(t.createdAt).toLocaleDateString('vi-VN',{timeZone:'Asia/Ho_Chi_Minh',day:'2-digit',month:'2-digit',year:'numeric'});
 return `<div class="topic-context-date"><svg class="topic-icon" width="16" height="16" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg><time datetime="${topicEscape(t.createdAt)}">${topicEscape(date)}</time></div>`;
}
export function academicTopicCard(t,options={}){
 const technology=topicTechnology(t),description=typeof t.description==='string'&&t.description.trim(),heading=options.context==='lecturer'?'h3':'h2',metadata=options.context==='lecturer'?academicTopicDate(t):academicLecturer(t);
 return `<article class="topic-card topic-ribbon-card topic-academic" data-topic-card="${topicEscape(t.id)}" data-variant="balanced" data-category="${topicEscape(t.category)}"><div class="topic-academic-ribbon"><span class="topic-ribbon-category">${academicCategoryName(t)}</span>${academicTopicCapacity(t,options)}</div><div class="topic-academic-body"><div class="topic-academic-identity"><${heading} class="topic-card-title">${topicEscape(t.title)}</${heading}>${metadata}</div>${description?`<div class="topic-inset-divider" aria-hidden="true"></div><p class="topic-description">${topicEscape(t.description.replace(/\s+/gu,' ').trim())}</p>`:''}</div><div class="topic-technology-band">${technology.kind!=='missing'?'<div class="topic-technology-label">Công nghệ sử dụng</div>':''}<div class="topic-technology-row">${academicTechnologyContent(t)}${topicActions(t,{...options,role:'public'})}</div></div></article>`;
}
export function academicTopicSections(t){
 const tech=topicTechnology(t),items=[];
 const add=(key,label,title,text)=>{if(typeof text==='string'&&text.trim())items.push({key,label,title,html:`<div class="topic-plain-text">${topicEscape(text)}</div>`});};
 add('description','Mô tả','Mô tả đề tài',t.description);
 if(tech.kind!=='missing')items.push({key:'technology',label:'Công nghệ',title:'Công nghệ sử dụng',html:academicTechnologyContent(t,{full:true})});
 add('requirements','Yêu cầu','Yêu cầu sinh viên',t.requirements);add('notes','Ghi chú','Ghi chú',t.notes);return items;
}
export function academicTopicOverview(t,options={}){
 const email=typeof t.email==='string'&&/^[^\s@<>]+@[^\s@<>]+\.[^\s@<>]+$/.test(t.email)?t.email:null;
 return `<div class="topic-compact-overview"><h2>${topicEscape(t.title)}</h2><div class="topic-overview-metadata"><div class="topic-overview-contact">${academicLecturer(t)}${email?`<span class="topic-overview-email">${topicIcon('mail')}<a href="mailto:${topicEscape(email)}">${topicEscape(email)}</a></span>`:''}</div>${academicTopicCapacity(t,options)}</div></div>`;
}
export function academicTopicDocument(t,options={}){
 const sections=academicTopicSections(t),prefix='topic-reading-'+t.id,hasNavigation=sections.length>1;
 const items=[{key:'all',label:'Chi tiết'},...sections];
 const nav=hasNavigation?`<nav class="topic-section-navigation" role="tablist" aria-label="Nội dung chi tiết đề tài">${items.map((s,index)=>`<button type="button" role="tab" id="${topicEscape(prefix+'-tab-'+s.key)}" aria-controls="${topicEscape(prefix+'-panel')}" aria-selected="${index===0}" tabindex="${index===0?0:-1}" data-reading-target="${s.key}"><span class="topic-tab-label">${s.label}</span><span class="topic-tab-measure" aria-hidden="true">${s.label}</span></button>`).join('')}</nav>`:'';
 return `<div class="topic-academic-document topic-academic" data-category="${topicEscape(t.category)}" data-section-mode="tabs">${academicTopicOverview(t,options)}${nav}<div class="topic-reading-area" id="${topicEscape(prefix+'-panel')}" ${hasNavigation?`role="tabpanel" aria-labelledby="${topicEscape(prefix+'-tab-all')}" tabindex="0"`:''}>${sections.map(s=>`<section class="topic-reading-section" id="${topicEscape(prefix+'-'+s.key)}" data-reading-section="${s.key}" aria-labelledby="${topicEscape(prefix+'-heading-'+s.key)}"><h3 id="${topicEscape(prefix+'-heading-'+s.key)}" tabindex="-1">${s.title}</h3>${s.html}</section>`).join('')}</div></div>`;
}
