const TOKEN_KEY = 'moygorod_token';

export function getToken() {
  return localStorage.getItem(TOKEN_KEY);
}

export function setToken(token) {
  if (token) localStorage.setItem(TOKEN_KEY, token);
  else localStorage.removeItem(TOKEN_KEY);
}

export async function api(path, { method = 'GET', body, form } = {}) {
  const headers = { Accept: 'application/json' };
  const token = getToken();
  if (token) headers.Authorization = `Bearer ${token}`;

  let payload;
  if (form) {
    payload = form;
  } else if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }

  const response = await fetch(`/api${path}`, { method, headers, body: payload });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const error = new Error(data.message || 'Ошибка запроса');
    error.status = response.status;
    error.errors = data.errors || null;
    throw error;
  }
  return data;
}

export function errorText(error) {
  if (error?.errors) {
    const first = Object.values(error.errors)[0];
    if (Array.isArray(first) && first[0]) return first[0];
  }
  return error?.message || 'Не удалось выполнить запрос';
}

export function formatDate(value) {
  if (!value) return '';
  const [year, month, day] = value.split('-');
  return `${Number(day)}.${month}.${year.slice(2)}`;
}
