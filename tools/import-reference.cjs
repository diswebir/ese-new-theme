const {JSDOM}=require('../node_modules/jsdom');
const fs=require('fs');
// Input must be the extracted static-mirror at the audited main revision.
const src=(process.argv[2] || '.cache/reference/static-mirror').replace(/\/$/, '') + '/';
const doc=new JSDOM(fs.readFileSync(src+'index.html','utf8')).window.document;
const sections=[...doc.querySelectorAll('section')];
const quote=s=>"'"+s.replaceAll('\\','\\\\').replaceAll("'","\\'")+"'";
const convert=(element,name)=>{
 for(const e of [element,...element.querySelectorAll('*')]){
  e.removeAttribute('custom');
  if(e.getAttribute('target')==='_blank')e.setAttribute('rel','noopener noreferrer');
  if(e.hasAttribute('class'))e.setAttribute('class',e.getAttribute('class').replaceAll('bg-linear-to-','bg-gradient-to-').replaceAll('shadow-2xs','shadow-sm').replaceAll('shadow-xs','shadow-sm'));
  if(e.tagName==='VIDEO'){e.removeAttribute('autoplay');e.setAttribute('preload','none');e.setAttribute('data-es-hero-video','');}
  for (const attr of ['href','src','poster','data-scene-href','data-service-img']) {
   let value=e.getAttribute(attr); if(!value)continue;
   if(value.startsWith('images/')) {
    const path=value.slice(7);if(fs.existsSync(src+value)){fs.mkdirSync('assets/reference/'+require('path').dirname(path),{recursive:true});fs.copyFileSync(src+value,'assets/reference/'+path);}
    e.setAttribute(attr,`__PHP_ASSET_${Buffer.from(path).toString('base64')}__`);
   } else if ((attr==='href'||attr==='data-scene-href')&&!/^(#|https?:|tel:|mailto:)/.test(value)) {
    e.setAttribute(attr,`__PHP_LINK_${Buffer.from(value).toString('base64')}__`);
   }
  }
  for(const attr of ['alt','aria-label','data-scene-title','data-scene-cta','data-service-title','data-service-desc-text']) { const text=e.getAttribute(attr); if(text)e.setAttribute(attr,`__PHP_ATTR_${Buffer.from(text).toString('base64')}__`); }
  if(e.tagName==='IMG'&&!e.hasAttribute('loading'))e.setAttribute('loading',name==='hero'?'eager':'lazy');
  if(e.tagName==='BUTTON') e.setAttribute('type','button');
 }
 // Editorial text is sourced verbatim from the user-provided reference, not demo data.
 const walk=doc.createTreeWalker(element,4);let t;while(t=walk.nextNode())if(t.textContent.trim()&&!['STYLE','SCRIPT'].includes(t.parentElement.tagName)) {
  const raw=t.textContent, text=raw.trim();t.textContent=raw.match(/^\s*/)[0]+`__PHP_TEXT_${Buffer.from(text).toString('base64')}__`+raw.match(/\s*$/)[0];
 }
 let html=element.outerHTML.replaceAll('><','>\n<');
 html=html.replace(/__PHP_ASSET_([A-Za-z0-9+/=]+)__/g,(_,x)=>`<?php echo esc_url(get_theme_file_uri('/assets/reference/' . ${quote(Buffer.from(x,'base64').toString())})); ?>`)
  .replace(/__PHP_LINK_([A-Za-z0-9+/=]+)__/g,(_,x)=>`<?php echo esc_url(\\ErfanSanat\\Theme\\Views\\Reference::url(${quote(Buffer.from(x,'base64').toString())})); ?>`)
  .replace(/__PHP_ATTR_([A-Za-z0-9+/=]+)__/g,(_,x)=>`<?php echo esc_attr__(${quote(Buffer.from(x,'base64').toString())}, 'erfansanat-pro'); ?>`)
  .replace(/__PHP_TEXT_([A-Za-z0-9+/=]+)__/g,(_,x)=>`<?php echo esc_html__(${quote(Buffer.from(x,'base64').toString())}, 'erfansanat-pro'); ?>`);
 if(name==='footer') {
  const start=html.indexOf('<ul '), end=html.indexOf('</ul>',start)+5;
  const fallback=html.slice(start,end);
  const menu=`<?php if (has_nav_menu(\\ErfanSanat\\Theme\\Core\\Setup::MENU_LANDING)) { wp_nav_menu(array('theme_location' => \\ErfanSanat\\Theme\\Core\\Setup::MENU_LANDING, 'container' => false, 'menu_class' => 'es-menu es-menu--reference-footer', 'depth' => 2, 'fallback_cb' => false)); } else { ?>${fallback}<?php } ?>`;
  html=html.slice(0,start)+menu+html.slice(end);
 }
 return `<?php\n/** ${name}: adapted from static-mirror/index.html at main 3eca7ea. @package ErfanSanatPro */\ndefined('ABSPATH') || exit;\n?>\n`+html+'\n';
};
for(const [i,name] of [[0,'hero'],[1,'project-types'],[3,'about'],[4,'factory'],[5,'history'],[7,'catalogue'],[8,'services'],[9,'standards'],[10,'support'],[11,'clients'],[13,'contact'],[14,'address']]){
 if(name==='standards')sections[i].id='licenses-and-honors';
 if(name==='history')sections[i].innerHTML=sections[i].innerHTML.replace('با اسکرول یا کلیک بین سال‌ها حرکت کنید','با کلیک یا کلیدهای جهت‌نما بین سال‌ها حرکت کنید');
 fs.writeFileSync(`template-parts/reference/${name}.php`,convert(sections[i],name));
}
fs.writeFileSync('template-parts/reference/footer.php',convert(doc.querySelector('footer'),'footer'));
