<?php require_once __DIR__.'/ActionRegistry.php'; ?>
<script>
window.vbotTvField = function(action) {
 const presets=<?= json_encode(vbotTvPresets(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
 const parts=action.split(':');
 if(parts[0]!=='tv')return null;
 const row=presets[parts[2]], spec=row?.[3];
 if(!spec)return null;
 const input=document.createElement('input');
 input.className='form-control border-success';
 input.required=true;
 input.dataset.tvMin=spec==='text'?'text':String(spec[0]);
 input.setAttribute('aria-label',row[0]);
 input.placeholder=row[0];
 if(spec==='text'){
   input.type='text';input.maxLength=120;
 }else{
   input.type='number';input.min=spec[0];input.max=spec[1];input.step=1;
   input.placeholder+=' ('+spec.join(' … ')+')';
 }
 input.value=parts.slice(3).join(':');
 return input;
};
</script>
