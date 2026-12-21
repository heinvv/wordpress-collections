import Typography from '@mui/material/Typography';
import { formatMoment } from '../format';
import type { HistoryLine } from '../types';
import { AsideSection, HistoryItem, HistoryList } from './ItemPage.styles';

const describe = ({ action, labels }: HistoryLine): string => {
  const names = labels.length > 3 ? `${labels.slice(0, 3).join(', ')} and ${labels.length - 3} more` : labels.join(', ');
  switch (action) {
    case 'created':
      return 'Entry created';
    case 'published':
      return names ? `Published: ${names}` : 'Published';
    case 'sent':
      return 'Sent for review';
    case 'discarded':
      return 'Unpublished changes discarded';
    default:
      return names ? `Changed: ${names}` : 'Saved';
  }
};

export const ItemHistory = ({ history }: { history: HistoryLine[] }) => {
  const lastPublished = history.findIndex((line) => line.action === 'published' || line.action === 'sent' || line.action === 'discarded');
  return (
    <AsideSection>
      <Typography variant="h3" component="h2">
        History
      </Typography>
      {history.length === 0 ? (
        <Typography variant="body2" color="textSecondary">
          Changes made here will show up in this list.
        </Typography>
      ) : (
        <HistoryList>
          {history.slice(0, 8).map((line, index) => (
            <HistoryItem key={`${line.time}-${index}`} isWaiting={lastPublished === -1 || index < lastPublished}>
              <div>
                <Typography>{describe(line)}</Typography>
                <Typography variant="caption" color="textSecondary">
                  {line.person}, {formatMoment(line.time)}
                </Typography>
              </div>
            </HistoryItem>
          ))}
        </HistoryList>
      )}
    </AsideSection>
  );
};
