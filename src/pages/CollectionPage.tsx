import AddIcon from '@mui/icons-material/AddOutlined';
import Button from '@mui/material/Button';
import Table from '@mui/material/Table';
import TableBody from '@mui/material/TableBody';
import TableCell from '@mui/material/TableCell';
import TableHead from '@mui/material/TableHead';
import TableRow from '@mui/material/TableRow';
import TableSortLabel from '@mui/material/TableSortLabel';
import Typography from '@mui/material/Typography';
import { useTheme } from '@mui/material/styles';
import useMediaQuery from '@mui/material/useMediaQuery';
import { __, sprintf } from '@wordpress/i18n';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router';
import { Empty, Loading, Problem } from '../components/Notices';
import { Grow, PageBody, PageTop } from '../components/Page.styles';
import { SearchInput } from '../components/SearchInput';
import { StateTag } from '../components/StateTag';
import { formatMoment, formatValue } from '../format';
import { ListTopArea, PageSlot } from '../layout/Slot';
import { useStartData } from '../layout/useStartData';
import { useCollection, useEntries } from '../queries';
import type { EntrySummary, Field } from '../types';
import { CollectionFilters } from './CollectionFilters';
import { RowMenu, SkeletonRows, ValueCell } from './ListCells';
import { EntryLink, RowMenuCell, Footer, NameCell, NameText, PhoneList, PhoneRow, TableFrame, Thumbnail, TitleLine } from './CollectionPage.styles';

const isNumeric = (field: Field): boolean => field.type === 'number' || field.type === 'range';

const EntryImage = ({ entry }: { entry: EntrySummary }) => <Thumbnail>{entry.image && <img src={entry.image} alt="" loading="lazy" />}</Thumbnail>;

export const CollectionPage = () => {
  const { collection: name = '' } = useParams();
  const { collections } = useStartData();
  const [parameters, setParameters] = useSearchParams();
  const navigate = useNavigate();
  const theme = useTheme();
  const isPhone = useMediaQuery(theme.breakpoints.down('sm'));
  const schema = useCollection(name);
  const entries = useEntries(name, parameters.toString());
  const summary = collections.find((collection) => collection.name === name);

  const change = (changes: Record<string, string>) =>
    setParameters((current) => {
      const next = new URLSearchParams(current);
      Object.entries({ page: '', ...changes }).forEach(([key, value]) => (value === '' ? next.delete(key) : next.set(key, value)));
      return next;
    });

  if (schema.isError || entries.isError) {
    return <Problem error={(schema.error ?? entries.error) as Error} onRetry={() => void Promise.all([schema.refetch(), entries.refetch()])} />;
  }
  if (schema.isPending || !summary) {
    return <Loading />;
  }

  const { columns, hasImages } = schema.data;
  const list = entries.data;
  const { references, total, page, pages, perPage } = list ?? { references: { media: {}, posts: {}, terms: {}, users: {} }, total: 0, page: 1, pages: 1, perPage: 0 };
  const sort = parameters.get('sort') ?? 'modified';
  const direction = parameters.get('direction') === 'asc' ? 'asc' : 'desc';
  const isFiltered = [...parameters.keys()].some((key) => key === 'search' || key === 'state' || key.startsWith('filter['));
  const path = (entry: EntrySummary) => `/content/${name}/${entry.id}`;

  const sortHeader = (key: string, label: string, firstDirection: 'asc' | 'desc') => (
    <TableSortLabel
      active={sort === key}
      direction={sort === key ? direction : firstDirection}
      onClick={() => change({ sort: key, direction: sort === key ? (direction === 'asc' ? 'desc' : 'asc') : firstDirection })}
    >
      {label}
    </TableSortLabel>
  );

  const addButton =
    summary.canCreate === false ? null : (
      <Button startIcon={<AddIcon />} component={Link} to={`/content/${name}/new`}>
        {sprintf(/* translators: %s: singular name of the collection, in lower case */ __('Add %s', 'collections-dashboard'), summary.singular.toLowerCase())}
      </Button>
    );

  return (
    <PageBody>
      <PageTop>
        <Grow>
          <Typography variant="h1">{summary.label}</Typography>
        </Grow>
        <SearchInput label={sprintf(/* translators: %s: name of the collection, in lower case */ __('Search %s', 'collections-dashboard'), summary.label.toLowerCase())} value={parameters.get('search') ?? ''} onSearch={(search) => change({ search })} />
        <CollectionFilters
          schema={schema.data}
          parameters={parameters}
          onChange={(filter, value) => change({ [filter]: value })}
          onClear={() => setParameters({})}
        />
        {addButton}
      </PageTop>
      <PageSlot name="collection.top" collection={summary.name} wrap={(content) => <ListTopArea>{content}</ListTopArea>} />

      {!list ? (
        isPhone ? (
          <Loading />
        ) : (
          <TableFrame>
            <Table aria-busy aria-label={__('Loading entries', 'collections-dashboard')}>
              <TableBody>
                <SkeletonRows columnCount={columns.length + 3} />
              </TableBody>
            </Table>
          </TableFrame>
        )
      ) : list.entries.length === 0 ? (
        <Empty
          title={isFiltered ? __('Nothing found', 'collections-dashboard') : sprintf(/* translators: %s: name of the collection, in lower case */ __('No %s yet', 'collections-dashboard'), summary.label.toLowerCase())}
          text={isFiltered ? __('Try another search, or clear the filters.', 'collections-dashboard') : undefined}
          action={isFiltered ? <Button onClick={() => setParameters({})}>{__('Show everything', 'collections-dashboard')}</Button> : addButton}
        />
      ) : isPhone ? (
        <PhoneList>
          {list.entries.map((entry) => (
            <li key={entry.id}>
              <PhoneRow to={path(entry)}>
                {hasImages && <EntryImage entry={entry} />}
                <NameText>
                  <TitleLine>
                    <Typography variant="subtitle2">{entry.title}</Typography>
                    <StateTag state={entry.state} visible={entry.visible} status={entry.status} />
                  </TitleLine>
                  <Typography variant="body2" color="textSecondary">
                    {columns
                      .map((field) => formatValue(field, entry.values[field.id], references))
                      .filter(Boolean)
                      .slice(0, 3)
                      .join(', ') || formatMoment(entry.modified)}
                  </Typography>
                </NameText>
              </PhoneRow>
            </li>
          ))}
        </PhoneList>
      ) : (
        <TableFrame>
          <Table>
            <TableHead>
              <TableRow>
                <TableCell sortDirection={sort === 'title' ? direction : false}>{sortHeader('title', __('Name', 'collections-dashboard'), 'asc')}</TableCell>
                {columns.map((field) => (
                  <TableCell key={field.id} align={isNumeric(field) ? 'right' : 'left'} sortDirection={sort === field.id ? direction : false}>
                    {field.sortable ? sortHeader(field.id, field.label, 'asc') : field.label}
                  </TableCell>
                ))}
                <TableCell sortDirection={sort === 'modified' ? direction : false}>{sortHeader('modified', __('Last edited', 'collections-dashboard'), 'desc')}</TableCell>
                <TableCell aria-label={__('Actions', 'collections-dashboard')} />
              </TableRow>
            </TableHead>
            <TableBody>
              {list.entries.map((entry) => (
                <TableRow
                  key={entry.id}
                  onClick={(event) => {
                    if (!(event.target as HTMLElement).closest('a, button, [role="menu"]')) {
                      void navigate(path(entry));
                    }
                  }}
                >
                  <TableCell component="th" scope="row">
                    <NameCell>
                      {hasImages && <EntryImage entry={entry} />}
                      <NameText>
                        <TitleLine>
                          <EntryLink to={path(entry)}>{entry.title}</EntryLink>
                          <StateTag state={entry.state} visible={entry.visible} status={entry.status} />
                        </TitleLine>
                        <Typography variant="code" color="textSecondary">
                          {entry.slug}
                        </Typography>
                      </NameText>
                    </NameCell>
                  </TableCell>
                  {columns.map((field) => (
                    <TableCell key={field.id} align={isNumeric(field) ? 'right' : 'left'}>
                      <ValueCell field={field} value={entry.values[field.id]} references={references} />
                    </TableCell>
                  ))}
                  <TableCell>
                    <Typography color="textSecondary" noWrap>
                      {formatMoment(entry.modified)}
                    </Typography>
                  </TableCell>
                  <RowMenuCell>
                    <RowMenu entry={entry} path={path(entry)} />
                  </RowMenuCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </TableFrame>
      )}

      {total > 0 && (
        <Footer>
          <Typography variant="body2" color="textSecondary">
            {sprintf(/* translators: 1: number of the first entry shown, 2: number of the last entry shown, 3: number of entries */ __('%1$d–%2$d of %3$d', 'collections-dashboard'), (page - 1) * perPage + 1, Math.min(page * perPage, total), total)}
          </Typography>
          {pages > 1 && (
            <PageTop>
              <Button disabled={page <= 1} onClick={() => change({ page: String(page - 1) })}>
                {__('Previous', 'collections-dashboard')}
              </Button>
              <Button disabled={page >= pages} onClick={() => change({ page: String(page + 1) })}>
                {__('Next', 'collections-dashboard')}
              </Button>
            </PageTop>
          )}
        </Footer>
      )}
    </PageBody>
  );
};
