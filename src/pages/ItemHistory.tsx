import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import { formatMoment } from '../format';
import type { HistoryLine } from '../types';
import { AsideSection, HistoryItem, HistoryList } from './ItemPage.styles';

const describe = ({ action, labels }: HistoryLine): string => {
  const names = labels.length > 3 ? sprintf(/* translators: 1: list of field labels, 2: number of other fields */ __('%1$s and %2$d more', 'collections-dashboard'), labels.slice(0, 3).join(', '), labels.length - 3) : labels.join(', ');
  switch (action) {
    case 'created':
      return __('Entry created', 'collections-dashboard');
    case 'published':
      return names ? sprintf(/* translators: %s: list of field labels */ __('Published: %s', 'collections-dashboard'), names) : __('Published', 'collections-dashboard');
    case 'sent':
      return __('Sent for review', 'collections-dashboard');
    case 'discarded':
      return __('Unpublished changes discarded', 'collections-dashboard');
    default:
      return names ? sprintf(/* translators: %s: list of field labels */ __('Changed: %s', 'collections-dashboard'), names) : __('Saved', 'collections-dashboard');
  }
};

export const ItemHistory = ({ history }: { history: HistoryLine[] }) => {
  const lastPublished = history.findIndex((line) => line.action === 'published' || line.action === 'sent' || line.action === 'discarded');
  return (
    <AsideSection>
      <Typography variant="h3" component="h2">
        {__('History', 'collections-dashboard')}
      </Typography>
      {history.length === 0 ? (
        <Typography variant="body2" color="textSecondary">
          {__('Changes made here will show up in this list.', 'collections-dashboard')}
        </Typography>
      ) : (
        <HistoryList>
          {history.slice(0, 8).map((line, index) => (
            <HistoryItem key={`${line.time}-${index}`} isWaiting={lastPublished === -1 || index < lastPublished}>
              <div>
                <Typography>{describe(line)}</Typography>
                <Typography variant="caption" color="textSecondary">
                  {sprintf(/* translators: 1: name of a person, 2: when it happened */ __('%1$s, %2$s', 'collections-dashboard'), line.person, formatMoment(line.time))}
                </Typography>
              </div>
            </HistoryItem>
          ))}
        </HistoryList>
      )}
    </AsideSection>
  );
};
