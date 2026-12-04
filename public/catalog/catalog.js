'use strict';

async function getJson(path) {
  const res = await apiFetch(path);
  if (!res) return null;
  if (!res.ok) {
    showBanner('Could not load data. Please try again.');
    return null;
  }
  return res.json();
}

async function loadCategories() {
  const body = await getJson('/api/catalog/categories');
  if (!body) return;
  const select = document.getElementById('category');
  select.innerHTML += body.data.map((c) =>
    `<option value="${Number(c.id)}">${escapeHtml(c.name)}</option>`
  ).join('');
}

async function loadCatalog() {
  hideBanner();
  const params = new URLSearchParams();
  const q = document.getElementById('search').value.trim();
  const category = document.getElementById('category').value;
  if (q) params.set('q', q);
  if (category) params.set('category_id', category);

  const list = document.getElementById('catalog-list');
  document.getElementById('product-detail').innerHTML = '';

  const body = await getJson('/api/catalog/products?' + params.toString());
  if (!body) {
    list.innerHTML = '';
    return;
  }

  if (body.data.length === 0) {
    list.innerHTML = '<p>No products found.</p>';
    return;
  }

  list.innerHTML = body.data.map((p) =>
    `<div class="card">
      <h3>${escapeHtml(p.name)}</h3>
      <p>$${Number(p.price).toFixed(2)}</p>
      <button type="button" data-id="${Number(p.id)}">Details</button>
    </div>`
  ).join('');
}

async function showProduct(id) {
  hideBanner();
  const p = await getJson('/api/catalog/products/' + id);
  if (!p) return;
  document.getElementById('product-detail').innerHTML =
    `<div class="card">
      <h3>${escapeHtml(p.name)}</h3>
      <p>Price: $${Number(p.price).toFixed(2)}</p>
      <p>In stock: ${Number(p.stock)}</p>
    </div>`;
}

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('filter-form').addEventListener('submit', (e) => {
    e.preventDefault();
    loadCatalog();
  });
  document.getElementById('category').addEventListener('change', loadCatalog);
  document.getElementById('catalog-list').addEventListener('click', (e) => {
    const id = e.target.dataset.id;
    if (id) showProduct(id);
  });
  loadCategories();
  loadCatalog();
});