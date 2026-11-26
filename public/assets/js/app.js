document.addEventListener('submit',function(e){const form=e.target;if(form.matches('[data-confirm]')&&!confirm(form.dataset.confirm))e.preventDefault();});
