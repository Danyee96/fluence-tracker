(function(){
  var button=document.getElementById('xai-key-toggle');if(!button)return;
  var panel=document.getElementById('xai-key-panel'),input=document.getElementById('xai-key-value'),status=document.getElementById('xai-key-status'),label=button.querySelector('span'),version=0;
  function hide(){version++;input.value='';panel.hidden=true;button.setAttribute('aria-expanded','false');label.textContent='Show saved key';status.textContent='';}
  button.addEventListener('click',async function(){if(!panel.hidden){hide();return;}var request=++version;button.disabled=true;status.textContent='Loading key…';
    try{var response=await fetch('account.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({act:'grok_reveal',csrf:document.querySelector('meta[name=csrf]').content})});if(!response.ok)throw Error('Unable to show the key. Refresh the page and try again.');var data=await response.json();if(!data.ok)throw Error(data.error||'Unable to show the key.');if(request!==version)return;input.value=data.key;panel.hidden=false;button.setAttribute('aria-expanded','true');label.textContent='Hide saved key';status.textContent='';
    }catch(error){if(request===version)status.textContent=error.message;}finally{button.disabled=false;}
  });
  window.addEventListener('pagehide',hide);document.addEventListener('visibilitychange',function(){if(document.hidden)hide();});
})();
