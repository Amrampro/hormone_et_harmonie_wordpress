(() => {
  const menu = document.querySelector('.hh-menu-toggle');
  const nav = document.querySelector('#hh-navigation');
  const products = document.querySelector('.hh-products-toggle');
  const submenu = document.querySelector('#hh-products-menu');
  const track = document.querySelector('#hh-category-track');
  const previous = document.querySelector('.hh-category-prev');
  const next = document.querySelector('.hh-category-next');
  function updateArrows() {
    if(!track) return;
    previous.disabled = track.scrollLeft <= 1;
    next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
  }
  [previous,next].forEach((button,index) => button?.addEventListener('click', () => {
    const card = track.querySelector('.hh-category-card');
    track.scrollBy({left:(index ? 1 : -1)*(card.getBoundingClientRect().width + 22),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'});
  }));
  track?.addEventListener('scroll',updateArrows,{passive:true});
  window.addEventListener('resize',updateArrows);
  function closeProducts() { if(products && submenu) { products.setAttribute('aria-expanded','false'); submenu.hidden = true; } }
  menu?.addEventListener('click', () => { const open = menu.getAttribute('aria-expanded') !== 'true'; menu.setAttribute('aria-expanded', String(open)); nav.classList.toggle('is-open',open); if(!open) closeProducts(); });
  products?.addEventListener('click', () => { const open = products.getAttribute('aria-expanded') !== 'true'; products.setAttribute('aria-expanded',String(open)); submenu.hidden = !open; if(open) requestAnimationFrame(updateArrows); });
  document.addEventListener('click', e => { if(!e.target.closest('.hh-products-nav')) closeProducts(); });
  document.addEventListener('keydown', e => { if(e.key !== 'Escape') return; if(products?.getAttribute('aria-expanded') === 'true') { closeProducts(); products.focus(); } else if(menu?.getAttribute('aria-expanded') === 'true') { menu.click(); menu.focus(); } });
  matchMedia('(min-width: 1181px)').addEventListener('change', () => { menu?.setAttribute('aria-expanded','false'); nav?.classList.remove('is-open'); closeProducts(); });
  const dialog = document.querySelector('.hh-promotion');
  if(!dialog || typeof dialog.showModal !== 'function') return;
  let seen = false;
  try { seen = sessionStorage.getItem('hh-promotion-seen') === '1'; } catch (_) {}
  if(!seen) setTimeout(() => { if(document.visibilityState !== 'visible') return; dialog.showModal(); try { sessionStorage.setItem('hh-promotion-seen','1'); } catch (_) {} },10000);
  dialog.querySelector('button').addEventListener('click',()=>dialog.close());
  dialog.addEventListener('click', e => { if(e.target === dialog) { const r=dialog.getBoundingClientRect(); if(e.clientX<r.left || e.clientX>r.right || e.clientY<r.top || e.clientY>r.bottom) dialog.close(); } });
})();
