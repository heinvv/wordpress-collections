import Button from '@mui/material/Button';
import Link from '@mui/material/Link';
import Typography from '@mui/material/Typography';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { Link as RouterLink } from 'react-router';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { useMessages } from '../components/Messages';
import { Empty, Loading, Problem } from '../components/Notices';
import { Grow, PageBody, PageTop } from '../components/Page.styles';
import { StateTag } from '../components/StateTag';
import { formatDetailed, formatMoment, formatValue } from '../format';
import { ListTopArea, PageSlot } from '../layout/Slot';
import { useStartData } from '../layout/useStartData';
import { useDiscard, usePublish, useWaiting } from '../queries';
import type { Field, WaitingItem } from '../types';
import { ChangeCard, ChangeNames, ChangeTop, Difference, Differences, OldValue } from './ReviewPage.styles';

const describeChange = (field: Field, item: WaitingItem): { before: string; after: string } => {
  const before = formatDetailed(field, item.before[field.id], item.references);
  const after = formatDetailed(field, item.after[field.id], item.references);
  if (item.state === 'new') {
    return { before: '', after };
  }
  return before === after ? { before: '', after: after ? sprintf(/* translators: %s: the new value */ __('%s (details changed)', 'collections-dashboard'), after) : __('Changed', 'collections-dashboard') } : { before, after: after || __('Empty', 'collections-dashboard') };
};

export const ReviewPage = () => {
  const waiting = useWaiting();
  const publish = usePublish();
  const discard = useDiscard();
  const { collections } = useStartData();
  const { tell, tellProblem } = useMessages();
  const [discarding, setDiscarding] = useState<WaitingItem | null>(null);
  const [conflicts, setConflicts] = useState<{ items: { kind: WaitingItem['kind']; id: string }[]; text: string } | null>(null);

  if (waiting.isError) {
    return <Problem error={waiting.error} onRetry={() => void waiting.refetch()} />;
  }
  if (waiting.isPending) {
    return <Loading />;
  }
  const items = waiting.data;

  const publishItems = async (chosen: Pick<WaitingItem, 'kind' | 'id'>[], overwrite = false) => {
    setConflicts(null);
    try {
      const results = await publish.mutateAsync({ items: chosen.map(({ kind, id }) => ({ kind, id })), overwrite });
      const conflicting = results.filter((result) => result.status === 'conflict');
      const failed = results.find((result) => result.status === 'failed');
      const publishedCount = results.filter((result) => result.status === 'published').length;
      const sentCount = results.filter((result) => result.status === 'sent').length;
      if (conflicting.length > 0) {
        setConflicts({
          items: conflicting.map(({ kind, id }) => ({ kind, id })),
          text: conflicting
            .map((result) =>
              sprintf(
                /* translators: 1: title of the entry, 2: what happened to it */
                __('%1$s: %2$s', 'collections-dashboard'),
                items.find((item) => item.id === result.id && item.kind === result.kind)?.title ?? '',
                result.message ?? '',
              ),
            )
            .join(' '),
        });
      } else if (failed) {
        tellProblem(failed.message);
      } else {
        tell(
          publishedCount === 0 && sentCount > 0
            ? __('Sent for review. An editor can now publish it.', 'collections-dashboard')
            : publishedCount === 1
              ? __('On the website now.', 'collections-dashboard')
              : sprintf(/* translators: %d: number of changes */ _n('%d change is on the website now.', '%d changes are on the website now.', publishedCount, 'collections-dashboard'), publishedCount),
        );
      }
    } catch (problem) {
      tellProblem(problem);
    }
  };

  return (
    <PageBody>
      <PageTop>
        <Grow>
          <Typography variant="h1">{__('Changes to publish', 'collections-dashboard')}</Typography>
        </Grow>
        {items.length > 1 && (
          <Button variant="contained" loading={publish.isPending} onClick={() => void publishItems(items)}>
            {sprintf(/* translators: %d: number of changes */ _n('Publish %d change', 'Publish %d changes', items.length, 'collections-dashboard'), items.length)}
          </Button>
        )}
      </PageTop>
      <PageSlot name="review.top" wrap={(content) => <ListTopArea>{content}</ListTopArea>} />

      {items.length === 0 ? (
        <Empty title={__('Everything is on the website', 'collections-dashboard')} text={__('Changes you save will wait here until you publish them.', 'collections-dashboard')} />
      ) : (
        <div>
          {items.map((item) => (
            <ChangeCard key={`${item.kind}-${item.id}`}>
              <ChangeTop>
                <ChangeNames>
                  <Typography variant="h2">
                    <Link component={RouterLink} to={item.kind === 'single' ? `/single/${item.id}` : `/content/${item.collection}/${item.id}`} underline="hover" color="inherit">
                      {item.title}
                    </Link>
                  </Typography>
                  <StateTag state={item.state} visible />
                  <Typography variant="body2" color="textSecondary">
                    {[collections.find((collection) => collection.name === item.collection)?.singular, item.person, formatMoment(item.time)].filter(Boolean).join(', ')}
                  </Typography>
                </ChangeNames>
                <Button size="small" variant="text" disabled={publish.isPending} onClick={() => setDiscarding(item)}>
                  {item.state === 'new' ? __('Remove', 'collections-dashboard') : __('Discard', 'collections-dashboard')}
                </Button>
                <Button size="small" variant={items.length === 1 ? 'contained' : 'outlined'} disabled={publish.isPending} onClick={() => void publishItems([item])}>
                  {__('Publish', 'collections-dashboard')}
                </Button>
              </ChangeTop>
              <Differences>
                {item.fields
                  .filter((field) => item.state !== 'new' || formatValue(field, item.after[field.id], item.references))
                  .map((field) => {
                    const { before, after } = describeChange(field, item);
                    return (
                      <Difference key={field.id}>
                        <Typography variant="subtitle2" component="dt">
                          {field.label}
                        </Typography>
                        {item.state !== 'new' && <OldValue aria-label={__('Before', 'collections-dashboard')}>{before}</OldValue>}
                        <dd>{after}</dd>
                      </Difference>
                    );
                  })}
              </Differences>
            </ChangeCard>
          ))}
        </div>
      )}

      <ConfirmDialog
        isOpen={discarding !== null}
        title={
          discarding?.state === 'new'
            ? sprintf(/* translators: %s: title of the entry */ __('Remove %s?', 'collections-dashboard'), discarding.title)
            : sprintf(/* translators: %s: title of the entry */ __('Discard the changes to %s?', 'collections-dashboard'), discarding?.title ?? '')
        }
        text={discarding?.state === 'new' ? __('It was never on the website. Everything filled in is removed.', 'collections-dashboard') : __('The entry goes back to what is on the website now.', 'collections-dashboard')}
        confirmLabel={discarding?.state === 'new' ? __('Remove entry', 'collections-dashboard') : __('Discard changes', 'collections-dashboard')}
        isRisky
        onCancel={() => setDiscarding(null)}
        onConfirm={() => {
          if (discarding) {
            discard.mutate(discarding, { onError: tellProblem });
          }
          setDiscarding(null);
        }}
      />
      <ConfirmDialog
        isOpen={conflicts !== null}
        title={__('Someone changed this in WordPress', 'collections-dashboard')}
        text={sprintf(/* translators: %s: sentences that say who changed the entries */ __('%s Publishing replaces that with the version from here.', 'collections-dashboard'), conflicts?.text ?? '')}
        confirmLabel={__('Publish anyway', 'collections-dashboard')}
        onCancel={() => setConflicts(null)}
        onConfirm={() => conflicts && void publishItems(conflicts.items, true)}
      />
    </PageBody>
  );
};
