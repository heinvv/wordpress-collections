import { describe, expect, it, vi } from 'vitest';
import { ApiError, request } from './api';

const answer = (status: number, body: unknown) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

describe('request', () => {
  it('sends JSON with the nonce and returns the answer', async () => {
    const fetchMock = vi.fn().mockResolvedValue(answer(200, { saved: true }));
    vi.stubGlobal('fetch', fetchMock);

    await expect(request('POST', '/entries/5?draft=1', { title: 'Nora' })).resolves.toEqual({ saved: true });

    const [url, init] = fetchMock.mock.calls[0];
    expect(url).toBe('https://example.test/wp-json/wordpress-collections/v1/entries/5?draft=1');
    expect(init).toMatchObject({ method: 'POST', credentials: 'same-origin', body: '{"title":"Nora"}' });
    expect(init.headers).toMatchObject({ 'X-WP-Nonce': 'nonce1234', 'Content-Type': 'application/json' });
  });

  it('gets a fresh nonce once and tries again when the nonce expired', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(answer(403, { code: 'rest_cookie_invalid_nonce', message: 'Cookie check failed' }))
      .mockResolvedValueOnce(new Response('freshnonce99'))
      .mockResolvedValueOnce(answer(200, { ok: 1 }));
    vi.stubGlobal('fetch', fetchMock);

    await expect(request('GET', '/start')).resolves.toEqual({ ok: 1 });
    expect(fetchMock.mock.calls[2][1].headers).toMatchObject({ 'X-WP-Nonce': 'freshnonce99' });
  });

  it('says the person is signed out when the nonce cannot be renewed', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValueOnce(answer(403, { code: 'rest_cookie_invalid_nonce' })).mockResolvedValueOnce(new Response('0')),
    );
    await expect(request('GET', '/start')).rejects.toMatchObject({ code: 'signed-out' });
  });

  it('passes on the field problems the website reports', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(answer(400, { code: 'invalid', message: 'Check the fields.', data: { fields: { field_text: 'Too long.' } } })));
    const error = await request('POST', '/entries/5', {}).catch((caught: unknown) => caught);
    expect(error).toBeInstanceOf(ApiError);
    expect(error).toMatchObject({ message: 'Check the fields.', code: 'invalid', fields: { field_text: 'Too long.' } });
  });

  it('says there is no connection when fetch fails', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')));
    await expect(request('GET', '/start')).rejects.toMatchObject({ code: 'offline' });
  });
});
