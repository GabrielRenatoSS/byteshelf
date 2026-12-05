document.querySelectorAll('[data-day]').forEach(button=>button.addEventListener('click',()=>{
 const dialog=document.getElementById('deadline-dialog');
 const [year,month,day]=button.dataset.day.split('-');
 document.getElementById('deadline-dialog-title').textContent=day+'/'+month+'/'+year;
 const content=document.getElementById('deadline-dialog-events');content.replaceChildren();
 const events=JSON.parse(button.dataset.events);
 if(!events.length){const p=document.createElement('p');p.textContent='Nenhum prazo para este dia.';content.append(p);}
 events.forEach(event=>{const p=document.createElement('p');p.textContent=event.texto;content.append(p);if(event.link){const a=document.createElement('a');a.href=event.link;a.textContent='Ver detalhes';content.append(a);}});
 dialog.showModal();
}));

document.addEventListener('click',event=>document.querySelectorAll('.deadline-month-tab[open]').forEach(panel=>{if(!panel.contains(event.target))panel.open=false;}));
document.addEventListener('keydown',event=>{if(event.key==='Escape')document.querySelectorAll('.deadline-month-tab[open]').forEach(panel=>panel.open=false);});