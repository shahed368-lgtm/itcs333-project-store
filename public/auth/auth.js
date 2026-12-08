'use strict';

const $ = (id) => document.getElementById(id);

async function call(path, method, body, show = true) {
  const options = { method, headers: { 'Content-Type': 'application/json' } };
  if (body) options.body = JSON.stringify(body);

  const res = await apiFetch('/api/auth/' + path, options);
  if (!res) return null;

  const text = await res.text();
  let data;
  try { data = JSON.parse(text); } catch (e) { data = { raw: text }; }

  if (show) {
    $('result').textContent = res.status + '\n' + JSON.stringify(data, null, 2);
  }
  return { status: res.status, data };
}

async function refreshStatus(show = false) {
  const r = await call('me', 'GET', null, show);
  if (r && r.status === 200) {
    $('status').textContent = 'Logged in as ' + r.data.username +
      (r.data.is_admin ? ' (admin)' : '');
  } else {
    $('status').textContent = 'Not logged in';
  }
}

$('btn-register').addEventListener('click', async () => {
  await call('register', 'POST', {
    username: $('reg-user').value,
    password: $('reg-pass').value
  });
});

$('btn-login').addEventListener('click', async () => {
  await call('login', 'POST', {
    username: $('login-user').value,
    password: $('login-pass').value
  });
  refreshStatus();
});

$('btn-logout').addEventListener('click', async () => {
  await call('logout', 'POST');
  refreshStatus();
});

$('btn-me').addEventListener('click', () => refreshStatus(true));

document.addEventListener('DOMContentLoaded', () => refreshStatus());