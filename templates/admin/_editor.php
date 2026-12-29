<?php
/**
 * Единый визуальный редактор и медиатека для всех форм админки
 * Параметры: $editorField (string), $editorValue (string), $editorWithBlocks (bool), $editorWithFaq (bool), $editorRequired (bool)
 */
$edField = $editorField ?? 'content';
$edVal = (string)($editorValue ?? '');
$edBlocks = !empty($editorWithBlocks) && isset($availableBlocks) ? $availableBlocks() : [];
$edFaq = !empty($editorWithFaq);
$edReq = !empty($editorRequired);
?>
<style>
.editor-wrap{border:1px solid var(--border,#cbd5e1);border-radius:6px;overflow:hidden;background:#fff}
.editor-toolbar{display:flex;flex-wrap:wrap;gap:4px;padding:8px;background:#f8fafc;border-bottom:1px solid var(--border,#cbd5e1);align-items:center}
.ed-btn{padding:5px 9px;border:1px solid #cbd5e1;background:#fff;border-radius:4px;cursor:pointer;font-size:.85rem;color:#0f172a}
.ed-btn:hover{background:#e2e8f0}.ed-btn.active{background:#2563eb;color:#fff;border-color:#2563eb}
.editor-toolbar select.ed-btn{width:auto;padding:4px 8px}
.editor-area{min-height:240px;padding:14px;outline:none;line-height:1.65}
.editor-area img{max-width:100%;height:auto;border-radius:6px;margin:8px 0}
.editor-area blockquote{border-left:3px solid #2563eb;margin:10px 0;padding:6px 14px;color:#475569;background:#f8fafc}
#html-source{display:none;width:100%;min-height:240px;border:none;border-radius:0;padding:14px;resize:vertical;font-family:ui-monospace,monospace}
</style>
<div class="editor-wrap">
  <div class="editor-toolbar" id="ed-toolbar">
    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="P">¶ Текст</button>
    <?php if ($edFaq): ?><button type="button" class="ed-btn" id="btn-faq" title="Добавить Вопрос-Ответ (FAQPage)">❓ + FAQ</button><?php endif; ?>
    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="H2"><b>H2</b></button>
    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="H3"><b>H3</b></button>
    <button type="button" class="ed-btn" data-cmd="bold"><b>Ж</b></button>
    <button type="button" class="ed-btn" data-cmd="italic"><i>К</i></button>
    <button type="button" class="ed-btn" data-cmd="insertUnorderedList">• Список</button>
    <button type="button" class="ed-btn" data-cmd="insertOrderedList">1. Список</button>
    <button type="button" class="ed-btn" data-cmd="justifyLeft" title="По левому краю"><svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="vertical-align:-2px;"><path d="M2 3h12v1.5H2V3zm0 3.5h8V8H2V6.5zm0 3.5h12v1.5H2V10zm0 3.5h8V15H2v-1.5z"/></svg></button>
    <button type="button" class="ed-btn" data-cmd="justifyCenter" title="По центру"><svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="vertical-align:-2px;"><path d="M2 3h12v1.5H2V3zm2 3.5h8V8H4V6.5zM2 10h12v1.5H2V10zm2 3.5h8V15H4v-1.5z"/></svg></button>
    <button type="button" class="ed-btn" data-cmd="justifyRight" title="По правому краю"><svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="vertical-align:-2px;"><path d="M2 3h12v1.5H2V3zm4 3.5h8V8H6V6.5zM2 10h12v1.5H2V10zm4 3.5h8V15H6v-1.5z"/></svg></button>
    <button type="button" class="ed-btn" data-cmd="justifyFull" title="По ширине"><svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="vertical-align:-2px;"><path d="M2 3h12v1.5H2V3zm0 3.5h12V8H2V6.5zm0 3.5h12v1.5H2V10zm0 3.5h12V15H2v-1.5z"/></svg></button>
    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="BLOCKQUOTE">❝ Цитата</button>
    <button type="button" class="ed-btn" id="btn-link">🔗 Ссылка</button>
    <button type="button" class="ed-btn" id="btn-img">🖼 Картинка</button>
    <?php if (!empty($edBlocks)): ?>
    <select id="btn-insert-block" class="ed-btn" title="Вставить блок в текст">
      <option value="">🧩 Вставить блок...</option>
      <?php foreach ($edBlocks as $b): ?><option value="<?= $e($b['slug']) ?>"><?= $e($b['title']) ?> ([block:<?= $e($b['slug']) ?>])</option><?php endforeach; ?>
    </select>
    <?php endif; ?>
    <button type="button" class="ed-btn" id="btn-source">&lt;/&gt; HTML</button>
  </div>
  <div id="visual-editor" class="editor-area" contenteditable="true"><?= $edVal !== '' ? $edVal : '<p></p>' ?></div>
  <textarea id="html-source" name="<?= $e($edField) ?>"<?= $edReq ? ' required' : '' ?>><?= $e($edVal) ?></textarea>
</div>
<?php require __DIR__ . '/_media_picker.php'; ?>
<script>
(()=>{
  const v=document.getElementById("visual-editor"),s=document.getElementById("html-source"),bs=document.getElementById("btn-source");
  if(!v||!s)return; let src=false;
  document.querySelectorAll("#ed-toolbar [data-cmd]").forEach(b=>b.onclick=()=>{if(!src){v.focus();document.execCommand(b.dataset.cmd,false,b.dataset.val||null);}});
  const bf=document.getElementById("btn-faq");if(bf)bf.onclick=()=>{const q=prompt("Введите вопрос:");if(!q||!q.trim())return;const a=prompt("Введите ответ:");if(!a||!a.trim())return;const esc=t=>t.replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;");const h='<details class="faq-item"><summary>'+esc(q.trim())+'</summary><div class="faq-answer"><p>'+esc(a.trim())+'</p></div></details><p></p>';if(src)s.value+="\n"+h;else v.insertAdjacentHTML("beforeend",h);};
  document.getElementById("btn-link").onclick=()=>{if(!src){const u=prompt("Введите URL:","https://");if(u){v.focus();document.execCommand("createLink",false,u);}}};
  bs.onclick=()=>{src=!src;if(src){s.value=v.innerHTML;v.style.display="none";s.style.display="block";bs.classList.add("active");}else{v.innerHTML=s.value;s.style.display="none";v.style.display="block";bs.classList.remove("active");}};
  document.getElementById("btn-img").onclick=()=>{if(!src&&window.u38OpenMediaPicker){const sel=window.getSelection();let selImg=null;if(sel&&sel.rangeCount){const r=sel.getRangeAt(0);const c=r.commonAncestorContainer;selImg=c.nodeType===1?(c.tagName==="IMG"?c:c.querySelector("img")):c.parentElement?.closest("img");}const oldSrc=selImg?selImg.getAttribute("src"):"";window.u38OpenMediaPicker(img=>{v.focus();const wh=(img.width&&img.height)?' width="'+img.width+'" height="'+img.height+'"':'';if(selImg){selImg.src=img.url;if(img.width)selImg.setAttribute("width",img.width);if(img.height)selImg.setAttribute("height",img.height);}else{document.execCommand("insertHTML",false,'<img src="'+img.url+'" alt=""'+wh+' loading="lazy">');}},{replaceUrl:oldSrc});}};
    const bc=document.getElementById("btn-cover"),cu=document.getElementById("cover-url");
  if(bc&&cu)bc.onclick=()=>{if(window.u38OpenMediaPicker)window.u38OpenMediaPicker(img=>{cu.value=img.url;},{replaceUrl:cu.value.trim()});};
  const bl=document.getElementById("btn-insert-block");if(bl)bl.onchange=()=>{if(!bl.value)return;const t="[block:"+bl.value+"]";if(src)s.value+="\n"+t;else{v.focus();document.execCommand("insertText",false,t);}bl.value="";};
  const fm=s.closest("form");if(fm)fm.addEventListener("submit",()=>{if(!src)s.value=v.innerHTML;});
})();
</script>