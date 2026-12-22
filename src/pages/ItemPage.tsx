import { __, sprintf } from '@wordpress/i18n';
import { useMemo } from 'react';
import { useParams } from 'react-router';
import { Loading, Problem } from '../components/Notices';
import { emptyRow } from '../fields/SubFields';
import { useStartData } from '../layout/useStartData';
import { useCollection, useItem } from '../queries';
import type { ItemDetail, ItemKind } from '../types';
import { ItemEditor } from './ItemEditor';

const NewEntry = ({ collection }: { collection: string }) => {
  const schema = useCollection(collection);
  const { collections } = useStartData();
  const singular = collections.find((candidate) => candidate.name === collection)?.singular ?? __('Entry', 'collections-dashboard');
  const detail = useMemo<ItemDetail | null>(() => {
    if (!schema.data) {
      return null;
    }
    const defaults = emptyRow(schema.data.fields);
    return {
      kind: 'entry',
      id: 'new',
      collection,
      title: sprintf(/* translators: %s: singular name of the collection, in lower case */ __('New %s', 'collections-dashboard'), singular.toLowerCase()),
      slug: '',
      visible: false,
      state: 'new',
      modified: null,
      link: null,
      fields: schema.data.fields,
      values: Object.fromEntries(schema.data.fields.map((field) => [field.id, field.id === 'core:post_status' ? 'publish' : defaults[field.key]])),
      changed: [],
      references: { media: {}, posts: {}, terms: {}, users: {} },
      history: [],
    };
  }, [collection, schema.data, singular]);

  if (schema.isError) {
    return <Problem error={schema.error} onRetry={() => void schema.refetch()} />;
  }
  return detail ? <ItemEditor key={`new-${collection}`} detail={detail} /> : <Loading />;
};

const ExistingItem = ({ kind, id }: { kind: ItemKind; id: string }) => {
  const item = useItem(kind, id);
  if (item.isError) {
    return <Problem error={item.error} onRetry={() => void item.refetch()} />;
  }
  return item.isPending ? <Loading /> : <ItemEditor key={`${kind}-${id}`} detail={item.data} />;
};

export const ItemPage = ({ kind }: { kind: ItemKind }) => {
  const { collection = '', id = '' } = useParams();
  return kind === 'entry' && id === 'new' ? <NewEntry collection={collection} /> : <ExistingItem kind={kind} id={id} />;
};
