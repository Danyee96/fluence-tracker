(function(){
  var button=document.getElementById('apify-token-toggle');if(!button)return;
  var panel=document.getElementById('apify-token-panel'),input=document.getElementById('apify-token-value'),status=document.getElementById('apify-token-status'),label=button.querySelector('span'),version=0;
  function hide(){version++;input.value='';panel.hidden=true;button.setAttribute('aria-expanded','false');label.textContent='Show API token';status.textContent='';}
  button.addEventListener('click',async function(){if(!panel.hidden){hide();return;}var request=++version;button.disabled=true;status.textContent='Loading token…';
    try{var response=await fetch('social-setup.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({action:'reveal_apify',csrf:document.querySelector('meta[name=csrf]').content})});if(!response.ok)throw Error('Unable to show the token. Refresh the page and try again.');var data=await response.json();if(!data.ok)throw Error(data.error||'Unable to show the token.');if(request!==version)return;input.value=data.token;panel.hidden=false;button.setAttribute('aria-expanded','true');label.textContent='Hide API token';status.textContent='';
    }catch(error){if(request===version)status.textContent=error.message;}finally{button.disabled=false;}
  });
  window.addEventListener('pagehide',hide);document.addEventListener('visibilitychange',function(){if(document.hidden)hide();});
})();
