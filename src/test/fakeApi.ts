import { vi } from 'vitest';

const apiRoot = 'https://example.test/wp-json/collections-dashboard/v1';

type Answer = [status: number, body: unknown] | ((body: unknown) => [status: number, body: unknown]);

export interface SentRequest {
  route: string;
  body: unknown;
}

const readBody = (body: RequestInit['body']): unknown => {
  if (body instanceof FormData) {
    return body;
  }
  return body ? JSON.parse(String(body)) : undefined;
};

export const fakeApi = () => {
  const answers = new Map<string, Answer>();
  const calls: SentRequest[] = [];

  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string, init: RequestInit = {}) => {
      const route = `${init.method ?? 'GET'} ${String(url).replace(apiRoot, '')}`;
      const body = readBody(init.body);
      calls.push({ route, body });
      const answer = answers.get(route) ?? [500, { message: `No answer for ${route}` }];
      const [status, json] = typeof answer === 'function' ? answer(body) : answer;
      return new Response(JSON.stringify(json), { status });
    }),
  );

  return {
    answer: (route: string, status: number, body: unknown) => answers.set(route, [status, body]),
    answerWith: (route: string, reply: (body: unknown) => [status: number, body: unknown]) => answers.set(route, reply),
    calls,
    routes: () => calls.map(({ route }) => route),
    sent: (route: string) => calls.filter((call) => call.route === route).map(({ body }) => body),
  };
};

export type FakeApi = ReturnType<typeof fakeApi>;
