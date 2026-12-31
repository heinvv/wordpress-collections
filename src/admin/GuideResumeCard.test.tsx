import { screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { adminUrls, renderAdmin, withAdminConfig } from '../test/adminFixtures';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { adminConfig } from './adminApi';
import { GuideResumeCard } from './GuideResumeCard';

const guideUrl = 'https://example.test/wp-admin/admin.php?page=collections-dashboard-guide';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
});

describe('GuideResumeCard', () => {
  withAdminConfig('permissions');

  beforeEach(() => {
    adminConfig.urls = { ...adminUrls, guide: guideUrl };
  });

  afterEach(() => {
    delete adminConfig.guide;
  });

  it('asks to finish setting up, from the step where the administrator stopped', () => {
    adminConfig.guide = { step: 1, finished: false };
    renderAdmin(<GuideResumeCard />);
    expect(screen.getByText(/You stopped at step 1 of 4\. Nothing changes for your users/)).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Continue' })).toHaveAttribute('href', guideUrl);
  });

  it('goes away for good when the administrator sets it up alone', async () => {
    adminConfig.guide = { step: 3, finished: false };
    api.answer('PUT /admin/guide', 200, { message: 'Saved.', kind: 'success' });
    const { user } = renderAdmin(<GuideResumeCard />);
    await user.click(screen.getByRole('button', { name: 'I’ll set it up myself' }));
    expect(api.sent('PUT /admin/guide')).toEqual([{ finished: true }]);
    expect(screen.queryByText('Finish setting up')).not.toBeInTheDocument();
  });

  it('shows nothing once the guide is finished', () => {
    adminConfig.guide = { step: 4, finished: true };
    renderAdmin(<GuideResumeCard />);
    expect(screen.queryByText('Finish setting up')).not.toBeInTheDocument();
  });
});
