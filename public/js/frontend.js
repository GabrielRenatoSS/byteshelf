/* Interações do frontBS original. Dados e gravações pertencem ao Laravel. */
(() => {
'use strict';
const routes=window.ByteShelfRoutes || {};
const url=(key,id)=>String(routes[key] || '').replace('__ID__',encodeURIComponent(id ?? ''));
const go=(key)=>{location.href=url(key)};
const nav={home:'home',irParaInicio:'home',catalogo:'catalogo',irParaCatalogo:'catalogo',perfil:'perfil',irParaPerfil:'perfil',dadosPessoais:'perfil',carrinho:'carrinho',irParaCarrinho:'carrinho',pedidos:'pedidos.index',meusPedidos:'pedidos.index',irParaPedidos:'pedidos.index',voltarPedidos:'pedidos.index',reservas:'reservas',usuarios:'users.index',voltarUsuarios:'users.index',regulamento:'regulamento.show',abrirEnviarMensagem:'mensagens.form',irParaCadastroComponentes:'componente.create',irParaCadastroUsuarios:'users.create'};
Object.entries(nav).forEach(([name,key])=>window[name]=()=>go(key));
window.irParaReservas=()=>go(document.querySelector('.opcoes-inicio')?.dataset.admin === 'false' ? 'catalogo' : 'reservas');
window.sair=()=>document.querySelector('.nav-icons form')?.requestSubmit();
function openUI(id){const m=document.getElementById(id);if(!m)return;m.classList.add('is-open');m.style.display='';m.setAttribute('aria-hidden','false');m.querySelector('button:not([disabled]),textarea,input')?.focus();}
function closeUI(m){if(typeof m==='string')m=document.getElementById(m);if(!m)return;m.classList.remove('is-open');m.style.display='';m.setAttribute('aria-hidden','true');}
const modalSelector='.modal,.order-modal,.common-order-modal,.loan-modal,.item-removal-modal,.reservation-removal-modal,.category-modal,.category-confirm-modal';
let pendingForm=null,pendingModal=null;
const confirms={'loan-modal':'confirm-request','item-removal-modal':'confirm-item-removal','reservation-removal-modal':'confirm-reservation-removal','status-confirm-modal':'confirm-status-change','common-confirm-modal':'common-confirm-action','modal-confirmacao':'[data-confirm-ui]','reservation-return-modal':'confirm-reservation-return'};
function message(text,scope=document.body){let box=scope.querySelector('.form-error');if(!box){box=document.createElement('p');box.className='form-error';box.setAttribute('role','alert');scope.prepend(box);}box.textContent=text;}
document.addEventListener('submit',event=>{
 const form=event.target;
 if(form.classList.contains('component-submit')){
  const editing=form.dataset.edit==='true', name=document.getElementById(editing?'nomeEdicao':'nomeComponente').textContent.trim(), quantity=Number(document.getElementById(editing?'quantidadeEdicao':'quantidade').value)||0;
  if(!name || name==='Nome do Componente' || name.length>255){event.preventDefault();message('Informe o nome do componente (até 255 caracteres).',document.querySelector(editing?'#modalEdicao .modal-cadastro':'#modalCadastro .modal-cadastro'));return;}
  const description=document.getElementById(editing?'descricaoEdicao':'descricao');if(!description.value.trim())description.value='Nenhuma descrição informada.';
  const damaged=document.getElementById(editing?'danificadoEdicao':'danificado').checked, old=JSON.parse(form.dataset.original || '{}');
  let available=quantity, broken=0, total=quantity;
  if(!editing){broken=damaged?Math.max(1,quantity):0;available=damaged?0:quantity;total=available+broken;}
  else {broken=Number(old.estragada)||0;const wasDamaged=broken>0;const held=Math.max(0,Number(old.total)-Number(old.estoque)-broken);if(damaged&&!wasDamaged){broken+=Math.max(1,quantity);available=0;}else if(!damaged&&wasDamaged){available+=broken;broken=0;}total=held+available+broken;}
  for(const [key,value] of Object.entries({name,qt_total:total,qt_disponivel:available,qt_estragada:broken}))form.elements.namedItem(key).value=value;
 }
 if(!form.dataset.confirm || form.dataset.confirmed==='true')return;
 event.preventDefault();pendingForm=form;pendingModal=form.dataset.confirmModal;
 const m=document.getElementById(pendingModal);
 if(m){const p=m.querySelector('p');if(p)p.textContent=form.dataset.confirm;const confirmId=confirms[pendingModal];const button=confirmId?.startsWith('[')?m.querySelector(confirmId):document.getElementById(confirmId);if(pendingModal==='status-confirm-modal'&&button){button.textContent=event.submitter?.textContent || 'CONFIRMAR';button.className=event.submitter?.className || 'order-action-button order-action-button--blue';}openUI(pendingModal);}
 else {const d=document.getElementById('action-confirmation');document.getElementById('confirmation-text').textContent=form.dataset.confirm;d.returnValue='';d.showModal();}
});
function confirmPending(){const form=pendingForm;pendingForm=null;closeUI(pendingModal);if(form){form.dataset.confirmed='true';form.requestSubmit();}}
for(const selector of Object.values(confirms)){const button=selector.startsWith('[')?document.querySelector(selector):document.getElementById(selector);button?.addEventListener('click',confirmPending);}
document.getElementById('action-confirmation')?.addEventListener('close',event=>{if(event.target.returnValue==='confirm')confirmPending();else pendingForm=null;});
document.addEventListener('click',event=>{
 const open=event.target.closest('[data-open-ui]');if(open)openUI(open.dataset.openUi);
 const close=event.target.closest('[data-close-modal],[data-close-common-modal],[data-close-reservation-modal],[data-close-ui],#cancel-request,#cancel-item-removal,#cancel-reservation-removal');if(close){closeUI(close.closest(modalSelector));pendingForm=null;}
 if(event.target.matches(modalSelector)){closeUI(event.target);pendingForm=null;}
});
document.addEventListener('keydown',event=>{if(event.key==='Escape'){document.querySelectorAll(modalSelector).forEach(closeUI);pendingForm=null;}});
// Catalogue: original cards and modal, with IDs, URLs and quantities from Blade.
let selectedProduct=null;
const uploadSelections=new Map();
function productData(card){return JSON.parse(card.dataset.product);}
function openProduct(card){selectedProduct=productData(card);const p=selectedProduct;document.getElementById('modalNome').textContent=p.nome;document.getElementById('modalEstoque').textContent=p.estoque+' unidades em estoque';document.getElementById('modalDescricao').textContent=p.descricao || 'Nenhuma descrição informada.';const image=document.getElementById('modalImagem');image.src=p.imagens[0]||'';image.style.display=p.imagens.length?'block':'none';renderProductPhotos(p);const form=document.getElementById('formAdicionarCarrinho');form.action=url('carrinho.add',p.id);form.querySelector('button').disabled=p.estoque<1;openUI('modalProduto');}
function editProduct(card){const p=productData(card);const form=document.getElementById('component-edit-form');form.action=url('componente.update',p.id);form.dataset.original=JSON.stringify(p);document.getElementById('nomeEdicao').textContent=p.nome;document.getElementById('categoriaEdicao').value=p.categoria ?? '';document.getElementById('quantidadeEdicao').value=p.estoque;document.getElementById('danificadoEdicao').checked=p.estragada>0;document.getElementById('descricaoEdicao').value=p.descricao;document.getElementById('contadorTextoEdicao').textContent=(p.descricao||'').length;document.getElementById('imagemEdicao').value='';uploadSelections.delete('imagemEdicao');document.getElementById('imagemEdicao').setCustomValidity('');document.getElementById('imagemEdicao-preview')?.remove();document.getElementById('imagemEdicao-error')?.remove();document.getElementById('contadorImagemEdicao').textContent=p.imagens.length+'/4';openUI('modalEdicao');}
document.querySelectorAll('[data-product]').forEach(card=>{card.addEventListener('click',event=>{if(event.target.closest('[data-edit-product]')){editProduct(card);return;}if(event.target.closest('button,form,a,input'))return;openProduct(card);});card.addEventListener('keydown',event=>{if(event.key==='Enter'&&event.target===card)openProduct(card);});});
window.abrirCadastro=()=>openUI('modalCadastro');window.fecharCadastro=()=>closeUI('modalCadastro');window.fecharEdicao=()=>closeUI('modalEdicao');window.fecharProduto=()=>closeUI('modalProduto');window.abrirEditorCategorias=()=>openUI('category-modal');window.fecharEditorCategorias=()=>closeUI('category-modal');window.cancelarRemocaoCategoria=()=>{closeUI('category-confirm-modal');pendingForm=null;};window.confirmarRemocaoCategoria=confirmPending;window.editarNome=()=>document.getElementById('nomeComponente').focus();window.editarNomeEdicao=()=>document.getElementById('nomeEdicao').focus();
for(const [name,id,change] of [['aumentarQuantidade','quantidade',1],['diminuirQuantidade','quantidade',-1],['aumentarQuantidadeEdicao','quantidadeEdicao',1],['diminuirQuantidadeEdicao','quantidadeEdicao',-1]])window[name]=()=>{const input=document.getElementById(id);input.value=Math.max(0,(Number(input.value)||0)+change);};
window.alternarDescricao=()=>{const panel=document.querySelector('#modalProduto .descricao-cadastro');panel.classList.toggle('aberta');const icon=document.getElementById('iconeDescricao');if(icon)icon.className=panel.classList.contains('aberta')?'fa-solid fa-minus':'fa-solid fa-plus';};
document.querySelector('[data-close-product]')?.addEventListener('click',()=>closeUI('modalProduto'));
window.filtrarDanificados=(ativar=true)=>{const q=new URLSearchParams(location.search);q.delete('page');ativar?q.set('estragados','1'):q.delete('estragados');location.href=url('catalogo')+(q.size?'?'+q:'');};
const filtroWrap=document.getElementById('filtroWrap'),filtroBtn=document.getElementById('filtroDanificados');
if(filtroWrap&&filtroBtn){filtroBtn.addEventListener('click',e=>{e.stopPropagation();const open=filtroWrap.classList.toggle('is-open');filtroBtn.setAttribute('aria-expanded',String(open));});document.addEventListener('click',e=>{if(!filtroWrap.contains(e.target)){filtroWrap.classList.remove('is-open');filtroBtn.setAttribute('aria-expanded','false');}});}
function renderProductPhotos(product){
 const image=document.getElementById('modalImagem');
 let gallery=document.getElementById('product-photo-gallery');
 if(!gallery){gallery=document.createElement('div');gallery.id='product-photo-gallery';gallery.className='product-photo-gallery';gallery.setAttribute('aria-label','Fotos do componente');image.parentElement.append(gallery);}
 gallery.replaceChildren();gallery.hidden=product.imagens.length<2;
 product.imagens.forEach((src,index)=>{
  const button=document.createElement('button');button.type='button';button.className='product-photo-thumbnail';button.setAttribute('aria-label','Ver imagem '+(index+1));button.setAttribute('aria-pressed',String(index===0));
  const thumbnail=document.createElement('img');thumbnail.src=src;thumbnail.alt='';button.append(thumbnail);
  button.addEventListener('click',()=>{image.src=src;image.alt=product.nome+' — imagem '+(index+1);gallery.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));});gallery.append(button);
 });image.alt=product.nome+' — imagem 1';
}
function syncUpload(input,counter,files){
 uploadSelections.set(input.id,files);
 const transfer=new DataTransfer();files.forEach(file=>transfer.items.add(file));input.files=transfer.files;input.setCustomValidity('');
 document.getElementById(counter).textContent=files.length+'/4';
 document.getElementById(input.id+'-preview')?.remove();
 const preview=document.createElement('div');preview.id=input.id+'-preview';preview.className='upload-file-list';
 files.forEach((file,index)=>{
  const row=document.createElement('div');const label=document.createElement('span');label.textContent=file.name;
  const remove=document.createElement('button');remove.type='button';remove.textContent='Remover';remove.setAttribute('aria-label','Remover imagem '+file.name);
  remove.addEventListener('click',()=>syncUpload(input,counter,files.filter((_,i)=>i!==index)));row.append(label,remove);preview.append(row);
 });input.parentElement.append(preview);
}
for(const [id,counter] of [['imagem','contadorImagem'],['imagemEdicao','contadorImagemEdicao']])document.getElementById(id)?.addEventListener('change',event=>{
 const input=event.target,previous=uploadSelections.get(id)||[],combined=[...previous];
 for(const file of input.files){if(!combined.some(old=>old.name===file.name&&old.size===file.size&&old.lastModified===file.lastModified))combined.push(file);}
 const invalid=combined.length>4?'Selecione no máximo quatro imagens.':combined.some(file=>file.size>2*1024*1024)?'Cada imagem deve ter no máximo 2 MB.':'';
 syncUpload(input,counter,invalid?previous:combined);
 let error=document.getElementById(id+'-error');if(!error){error=document.createElement('p');error.id=id+'-error';error.className='form-error';error.setAttribute('role','alert');input.parentElement.append(error);}error.textContent=invalid;
});
for(const [id,counter] of [['descricao','contadorTexto'],['descricaoEdicao','contadorTextoEdicao']])document.getElementById(id)?.addEventListener('input',event=>document.getElementById(counter).textContent=event.target.value.length);
if(location.pathname===new URL(url('componente.create')).pathname)openUI('modalCadastro');
if(document.querySelector('[data-product]')&&/^\/componente\/\d+\/edit$/.test(location.pathname))editProduct(document.querySelector('[data-product]'));
else if(document.querySelector('[data-product]')&&/^\/componente\/\d+$/.test(location.pathname))openProduct(document.querySelector('[data-product]'));
// Filters and sort menus preserve the original controls, with server-side queries.
const pairs=[['status-filter-button','status-filter-menu'],['sort-orders-button','sort-orders-menu'],['common-filter-button','common-filter-menu'],['common-sort-button','common-sort-menu'],['sort-reservations-button','sort-reservations-menu'],['user-sort-button','user-sort-menu']];
function closeTools(){for(const [b,m] of pairs){const menu=document.getElementById(m);if(menu)menu.hidden=true;document.getElementById(b)?.setAttribute('aria-expanded','false');}}
for(const [b,m] of pairs)document.getElementById(b)?.addEventListener('click',event=>{event.stopPropagation();const menu=document.getElementById(m),opening=menu.hidden;closeTools();menu.hidden=!opening;event.currentTarget.setAttribute('aria-expanded',String(opening));});
function query(key,value){const q=new URLSearchParams(location.search);q.delete('page');value?q.set(key,value):q.delete(key);location.href=(key==='pesquisa'?url('catalogo'):key==='filtro'?url('pedidos.index'):location.pathname)+(q.size?'?'+q:'');}
const statuses={'Solicitado':'Em Análise','Aprovado':'Em Separação','Em separação':'Em Separação','Pronto para retirada':'Pronto para Retirada'};
const applied=new URLSearchParams(location.search);
document.querySelectorAll('[data-status-filter],[data-common-filter],[data-order-sort],[data-common-sort],[data-reservation-sort],[data-user-sort]').forEach(option=>{const d=option.dataset;let active;if(d.statusFilter!==undefined)active=(d.statusFilter==='Todos'?'':statuses[d.statusFilter]||d.statusFilter)===(applied.get('status')||'');else if(d.commonFilter!==undefined)active=(d.commonFilter==='all'?'':d.commonFilter)===(applied.get('filtro')||'');else active=(d.orderSort||d.commonSort||d.reservationSort||d.userSort)===(applied.get('ordem')||'recent');option.classList.toggle('is-active',active);});
document.addEventListener('click',event=>{
 const filter=event.target.closest('[data-status-filter],[data-order-sort],[data-common-filter],[data-common-sort],[data-reservation-sort],[data-user-sort]');
 if(filter){const d=filter.dataset;if(d.statusFilter!==undefined)query('status',d.statusFilter==='Todos'?'':statuses[d.statusFilter]||d.statusFilter);else if(d.commonFilter!==undefined)query('filtro',d.commonFilter==='all'?'':d.commonFilter);else query('ordem',d.orderSort||d.commonSort||d.reservationSort||d.userSort);}
 else if(!event.target.closest('.orders-tool-wrap,.common-orders-tool-wrap,.user-sort'))closeTools();
});
for(const id of ['campoPesquisa','user-search-input']){const input=document.getElementById(id);let timer;input?.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>query(id==='campoPesquisa'?'pesquisa':'q',input.value),650);});input?.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();clearTimeout(timer);query(id==='campoPesquisa'?'pesquisa':'q',input.value);}});}
// Loan period and counter use the exact original elements.
const start=document.getElementById('start-date'),end=document.getElementById('end-date');
function updatePeriod(){if(!start?.value||!end?.value)return;if(end.value<start.value)end.value=start.value;const fmt=v=>v.split('-').reverse().join('/');const days=Math.round((new Date(end.value+'T12:00:00')-new Date(start.value+'T12:00:00'))/86400000)+1;document.getElementById('date-range-text').textContent=fmt(start.value)+'  -  '+fmt(end.value);document.getElementById('day-count').textContent=days+' '+(days===1?'dia':'dias');}
function toggleDates(){const picker=document.getElementById('date-picker');picker.hidden=!picker.hidden;document.getElementById('date-range').setAttribute('aria-expanded',String(!picker.hidden));}
document.getElementById('date-range')?.addEventListener('click',toggleDates);start?.addEventListener('change',updatePeriod);end?.addEventListener('change',updatePeriod);updatePeriod();
document.addEventListener('invalid',event=>{if(event.target.closest('#date-picker'))document.getElementById('date-picker').hidden=false;},true);
const reason=document.getElementById('loan-reason');reason?.addEventListener('input',()=>document.getElementById('character-count').textContent=reason.value.length+'/300');
// Profiles: original edit presentation, with real saves and photo uploads.
document.querySelector('[data-profile-edit]')?.addEventListener('click',event=>{const button=event.currentTarget;button.dataset.profileEdit==='save'?document.getElementById('profile-form').requestSubmit():location.assign(button.dataset.url);});
document.getElementById('profile-photo-input')?.addEventListener('change',async event=>{const input=event.target;const file=input.files[0];if(!file)return;try{if(/\.hei[cf]$/i.test(file.name)){if(typeof window.heic2any!=='function')throw new Error('Não foi possível converter esta foto. Use JPEG ou PNG.');const converted=await window.heic2any({blob:file,toType:'image/jpeg',quality:.9});const transfer=new DataTransfer();transfer.items.add(new File([Array.isArray(converted)?converted[0]:converted],'foto.jpeg',{type:'image/jpeg'}));input.files=transfer.files;}document.getElementById('profile-photo-form').requestSubmit();}catch(error){message(error.message,document.querySelector('.personal-profile'));}});
document.querySelectorAll('[data-user-tab]').forEach(button=>button.addEventListener('click',()=>{const history=button.dataset.userTab==='history';document.getElementById('user-history-card').hidden=!history;document.querySelector('.user-fields').hidden=history;document.querySelectorAll('[data-user-tab]').forEach(b=>b.classList.toggle('is-active',b===button));}));
document.querySelector('[data-regulation-edit]')?.addEventListener('click',event=>{event.currentTarget.dataset.regulationEdit==='save'?document.getElementById('regulation-form').requestSubmit():go('admin.regulamento.edit');});
// Status tracking uses canonical server statuses rather than invented browser states.
const steps=[['Em Análise','Solicitado','fa-question'],['Aprovado','Aprovado','fa-check'],['Em Separação','Em separação','fa-spinner'],['Pronto para Retirada','Pronto para retirada','fa-box'],['Retirado','Retirado','fa-box-open'],['Devolvido','Devolvido','fa-arrow-rotate-left']];
document.querySelectorAll('[data-track-status]').forEach(button=>button.addEventListener('click',()=>{const status=button.dataset.trackStatus;const displaySteps=status==='Negado'?[steps[0],['Negado','Negado','fa-xmark'],...steps.slice(2).map(()=>['','-','fa-minus'])]:steps;const active=status==='Negado'?1:Math.max(0,steps.findIndex(step=>step[0]===status));const container=document.getElementById('common-status-steps');container.replaceChildren();for(const [index,step] of displaySteps.entries()){const div=document.createElement('div');div.className='common-status-step '+(index<active?'is-complete':index===active?'is-current':'');const node=document.createElement('span');node.className='common-status-node';const icon=document.createElement('i');icon.className='fa-solid '+step[2];node.append(icon);const label=document.createElement('span');label.textContent=step[1];div.append(node,label);container.append(div);}const note=document.getElementById('common-status-message');note.textContent=button.dataset.trackNote||(['Negado','Cancelado'].includes(status)?'O pedido foi '+status.toLowerCase()+'.':'');note.hidden=!note.textContent;openUI('common-status-modal');}));
document.querySelectorAll('[data-expand-reservation]').forEach(button=>button.addEventListener('click',()=>{const card=button.closest('[data-reservation-id]');const expanded=button.dataset.expanded==='true';card.querySelectorAll('[data-extra-reservation]').forEach(item=>item.hidden=expanded);button.dataset.expanded=String(!expanded);button.textContent=expanded?'Ver reserva completa':'Ocultar reserva completa';}));
})();

const menuConta = document.querySelector('.account-sidebar');
const botaoMenuConta = menuConta?.querySelector('.account-menu-toggle');
if (botaoMenuConta) {
    botaoMenuConta.addEventListener('click', () => {
        const aberto = botaoMenuConta.getAttribute('aria-expanded') === 'true';
        botaoMenuConta.setAttribute('aria-expanded', String(!aberto));
    });
}

document.querySelectorAll('[data-edge-menu-target]').forEach(abaMenuConta => {
    const gavetaMenuConta = document.getElementById(abaMenuConta.getAttribute('aria-controls'));
    const navegacaoConta = document.getElementById(abaMenuConta.dataset.edgeMenuTarget);
    const atalhoMenu = document.querySelector(`[data-edge-menu-shortcut][aria-controls="${abaMenuConta.getAttribute('aria-controls')}"]`);
    if (!navegacaoConta || typeof gavetaMenuConta?.showModal !== 'function') return;

    const posicaoOriginal = document.createComment('Posição original do menu');
    navegacaoConta.before(posicaoOriginal);
    const menuEmTelaEstreita = matchMedia('(max-width: 920px)');
    let inicioGesto = null;

    abaMenuConta.hidden = false;
    if (atalhoMenu) {
        atalhoMenu.hidden = false;
        atalhoMenu.addEventListener('click', abrirMenuLateral);
    }

    function abrirMenuLateral() {
        if (!menuEmTelaEstreita.matches || gavetaMenuConta.open) return;

        gavetaMenuConta.append(navegacaoConta);
        gavetaMenuConta.showModal();
        abaMenuConta.setAttribute('aria-expanded', 'true');
        atalhoMenu?.setAttribute('aria-expanded', 'true');
    }

    abaMenuConta.addEventListener('click', evento => {
        // Mantém a abertura por teclado e leitor de tela.
        if (evento.detail === 0) abrirMenuLateral();
    });
    abaMenuConta.addEventListener('pointerdown', evento => {
        if (!evento.isPrimary || evento.button !== 0) return;
        inicioGesto = { x: evento.clientX, y: evento.clientY };
        abaMenuConta.setPointerCapture(evento.pointerId);
    });

    abaMenuConta.addEventListener('pointerup', evento => {
        if (!inicioGesto || !evento.isPrimary) return;
        const largura = evento.clientX - inicioGesto.x;
        const altura = Math.abs(inicioGesto.y - evento.clientY);
        inicioGesto = null;

        if (largura > 32 && largura > altura) abrirMenuLateral();
    });

    abaMenuConta.addEventListener('pointercancel', () => {
        inicioGesto = null;
    });

    gavetaMenuConta.addEventListener('click', evento => {
        if (evento.target !== gavetaMenuConta) return;

        const limite = gavetaMenuConta.getBoundingClientRect();
        if (evento.clientX < limite.left || evento.clientX > limite.right) gavetaMenuConta.close();
    });

    navegacaoConta.querySelector('.edit-categories-button')?.addEventListener('click', () => {
        if (gavetaMenuConta.open) gavetaMenuConta.close();
    });

    gavetaMenuConta.addEventListener('close', () => {
        posicaoOriginal.after(navegacaoConta);
        abaMenuConta.setAttribute('aria-expanded', 'false');
        atalhoMenu?.setAttribute('aria-expanded', 'false');
    });

    menuEmTelaEstreita.addEventListener('change', evento => {
        if (!evento.matches && gavetaMenuConta.open) gavetaMenuConta.close();
    });
});

const buscaCategorias = document.getElementById('catalog-category-query');
if (buscaCategorias) {
    const itensCategorias = document.querySelectorAll('#listaCategorias [data-category-name]');
    const avisoCategorias = document.querySelector('[data-category-empty]');
    const normalizarCategoria = texto => texto.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

    function filtrarCategorias() {
        const termo = normalizarCategoria(buscaCategorias.value.trim());
        let encontrou = false;
        itensCategorias.forEach(item => {
            const corresponde = normalizarCategoria(item.dataset.categoryName).includes(termo);
            item.hidden = !corresponde;
            encontrou ||= corresponde;
        });
        avisoCategorias.hidden = !termo || encontrou;
    }

    buscaCategorias.addEventListener('input', filtrarCategorias);
    document.getElementById('catalog-menu-drawer').addEventListener('close', () => {
        buscaCategorias.value = '';
        filtrarCategorias();
    });
}
