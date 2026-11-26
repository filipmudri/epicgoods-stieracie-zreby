const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message);
    this.status = status;
    this.errors = errors; // Laravel validation errors: { 'prizes.0.name': ['...'] }
  }
}

/**
 * Tenký wrapper nad fetch – posiela CSRF token a vracia JSON alebo vyhodí ApiError.
 */
export async function api(url, { method = 'GET', body } = {}) {
  let response;

  try {
    response = await fetch(url, {
      method,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf(),
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new ApiError('Nepodarilo sa spojiť so serverom. Skús to znova.', 0);
  }

  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    const message = response.status === 419
      ? 'Platnosť stránky vypršala – obnov ju prosím.'
      : data.message || 'Niečo sa pokazilo. Skús to znova.';
    throw new ApiError(message, response.status, data.errors ?? {});
  }

  return data;
}
