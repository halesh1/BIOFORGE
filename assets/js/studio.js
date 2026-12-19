(() => {
 const editor=document.getElementById('editor');
 if(!editor)return;
 const paper=document.getElementById('paper'), photo=document.getElementById('paperPhoto');
 const savedPhoto=photo.getAttribute('src');
 const val=k=>editor.elements[k]?.value.trim()||'';
 const keys=['full_name','email','phone','objective','education','skills','projects','experience','languages','achievements'];
 const labels={full_name:'name',email:'email',phone:'phone',objective:'profile summary',education:'education',skills:'skills',projects:'projects',experience:'experience',languages:'languages',achievements:'achievements'};
 function refresh(){
  paper.className='paper '+val('template')+' '+val('font');
  paper.style.setProperty('--accent',val('accent'));
  paper.querySelectorAll('[data-preview]').forEach(el=>{
   const k=el.dataset.preview;
   el.textContent=k==='profile_type'?val(k)+' PROFILE':k==='full_name'?val(k)||'Your name':val(k);
  });
  paper.querySelectorAll('[data-section]').forEach(el=>el.hidden=!val(el.dataset.section));
  const missing=keys.filter(k=>!val(k)), score=(keys.length-missing.length)*10;
  document.getElementById('score').textContent=score+'%';
  document.getElementById('scoreRing').style.setProperty('--score',score+'%');
  document.getElementById('suggestion').textContent=missing.length?'Next: add '+missing.slice(0,3).map(k=>labels[k]).join(', ')+'.':'All ten profile sections are complete. Review accuracy before sharing.';
 }
 editor.addEventListener('input',refresh);editor.addEventListener('change',refresh);refresh();
 const file=editor.elements.photo;
 const refreshPhoto=()=>{
  const f=file.files[0], remove=editor.elements.remove_photo?.checked;
  if(!f){if(savedPhoto&&!remove){photo.src=savedPhoto;photo.hidden=false;}else{photo.removeAttribute('src');photo.hidden=true;}return;}
  if(!['image/jpeg','image/png','image/webp'].includes(f.type)||f.size>1048576){file.value='';alert('Choose a JPG, PNG or WEBP photo under 1 MB.');refreshPhoto();return;}
  const r=new FileReader();r.onload=()=>{photo.src=r.result;photo.hidden=false;};r.readAsDataURL(f);
 };
 file.addEventListener('change',refreshPhoto);
 editor.elements.remove_photo?.addEventListener('change',refreshPhoto);
 document.getElementById('sample')?.addEventListener('click',()=>{
  if(!confirm('Load fictional demonstration details into this form?'))return;
  const data={title:'Placement profile',profile_type:'Placement',full_name:'Aarav Sharma',email:'aarav@example.com',phone:'+91 90000 00000',address:'Bengaluru, Karnataka',objective:'Computer science student interested in building useful, accessible web applications.',education:'B.E. Computer Science | Example Engineering College | 2024–2028',skills:'HTML, CSS, JavaScript, PHP, MySQL, Python',projects:'BIOFORGE — Personal biodata studio with live preview and MySQL.\nCampus Connect — Event management prototype.',experience:'Web development workshop participant\nStudent technical club volunteer',languages:'English, Kannada, Hindi',achievements:'Completed a sample web development certification'};
  Object.entries(data).forEach(([k,v])=>editor.elements[k].value=v);refresh();
 });
 const link=document.getElementById('shareLink');
 if(link){
  const url=new URL('view.php',window.location.href);url.searchParams.set('share',link.dataset.token);link.value=url.href;
  try{window.drawBioforgeQR(document.getElementById('qr'),url.href);}catch(e){document.getElementById('qr').textContent='Use the profile link below.';}
  document.getElementById('copyLink').addEventListener('click',async(e)=>{
    try{await navigator.clipboard.writeText(link.value);}catch(err){link.select();document.execCommand('copy');}
    e.target.textContent='Copied';setTimeout(()=>e.target.textContent='Copy link',1800);
  });
 }
})();
