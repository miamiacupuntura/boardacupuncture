(() => {
  const query = new URL(location.href).searchParams;
  if (location.pathname !== '/blocks/myprogress/study-guide.php' ||
      query.get('area') !== 'herbology' || query.get('view') !== 'library') return;

  function addLink() {
    const id = 'families-by-category-link';
    if (document.getElementById(id)) return;

    const main = document.querySelector('#region-main, [role="main"], main') ?? document.body;
    const title = /^(?:Formula Families\s*\/\s*Variations|Familias y variantes de fórmulas)$/i;
    const original = [...main.querySelectorAll('a[href]')].find(link => {
      const url = new URL(link.href, location.href);
      return url.origin === location.origin &&
        (['/study-guide/comparisons/families.html', '/study-guide/comparisons/families-es.html'].includes(url.pathname) ||
         title.test(link.textContent.replace(/\s+/g, ' ').trim().split(/\s*(?=AVAILABLE|DISPONIBLE|[›»])/i)[0]));
    });
    if (!original) return;

    const isSpanish = /^es(?:[-_]|$)/i.test(query.get('lang') || document.documentElement.lang) ||
      /families-es\.html$/.test(original.pathname);
    const label = isSpanish ? 'Familias por categoría' : 'Families by Category';
    const caption = isSpanish ? '18 categorías' : '18 categories';
    const link = original.cloneNode(true);
    link.querySelectorAll('[id]').forEach(node => node.removeAttribute('id'));
    for (const attribute of ['onclick', 'aria-labelledby', 'aria-describedby', 'target', 'title']) {
      link.removeAttribute(attribute);
    }
    link.id = id;
    link.href = `/study-guide/comparisons/families-by-category${isSpanish ? '-es' : ''}.html`;
    link.setAttribute('aria-label', label);

    const text = document.createTreeWalker(link, NodeFilter.SHOW_TEXT);
    let foundTitle = false;
    while (text.nextNode()) {
      const node = text.currentNode;
      if (title.test(node.data.trim())) {
        node.data = label;
        foundTitle = true;
      } else if (/22\s+(families|familias)/i.test(node.data)) {
        node.data = caption;
      }
    }
    if (!foundTitle) link.textContent = label;

    if (original.parentElement.tagName === 'LI') {
      const item = original.parentElement.cloneNode(false);
      item.removeAttribute('id');
      item.append(link);
      original.parentElement.after(item);
    } else {
      original.after(link);
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', addLink, {once:true});
  else addLink();
})();
