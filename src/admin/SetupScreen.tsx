import Button from '@mui/material/Button';
import FormControlLabel from '@mui/material/FormControlLabel';
import InputAdornment from '@mui/material/InputAdornment';
import Switch from '@mui/material/Switch';
import Tab from '@mui/material/Tab';
import Tabs from '@mui/material/Tabs';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useState, type FormEvent } from 'react';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { adminConfig, adminRequest, useAdminChange, useSetup, useSetupCollection, useSetupEntry, type SetupField, type SetupOverview, type Told } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { Row, StickyTabs, Switches } from './AdminLayout.styles';
import { useHeaderSave } from './headerSave';
import { FormEditor } from './FormEditor';
import { IconPicker } from './IconPicker';
import { arrange } from './fieldOrder';

const collectionInUrl = () => new URLSearchParams(window.location.search).get('collection') ?? '';

const keepCollectionInAddress = (name: string) => {
  const url = new URL(window.location.href);
  url.searchParams.set('collection', name);
  window.history.replaceState(null, '', url);
};

const AddressSection = ({ overview }: { overview: SetupOverview }) => {
  const { tell, tellProblem } = useMessages();
  const [path, setPath] = useState(overview.path);
  const save = useAdminChange((next: string) => adminRequest<Told & { path: string }>('PUT', '/admin/setup/address', { path: next }));
  const submit = (event: FormEvent) => {
    event.preventDefault();
    save.mutate(path, { onSuccess: (answer) => (setPath(answer.path), tell(answer.message)), onError: tellProblem });
  };
  return (
    <AdminSection
      title={__('Address', 'collections-dashboard')}
      labelId="wpc-address"
      text={
        <>
          {/* translators: followed by the current address */ __('Now at', 'collections-dashboard')} <a href={overview.url}>{overview.url.replace(/^https?:\/{2}/, '')}</a>.{' '}
          {__('Links people saved to the old address stop working.', 'collections-dashboard')}
        </>
      }
    >
      <Row as="form" onSubmit={submit}>
        <TextField
          label={__('Address of Collections', 'collections-dashboard')}
          value={path}
          onChange={(event) => setPath(event.target.value)}
          required
          slotProps={{ input: { startAdornment: <InputAdornment position="start">{overview.home}</InputAdornment> } }}
        />
        <Button type="submit" disabled={save.isPending || path === overview.path}>
          {__('Change address', 'collections-dashboard')}
        </Button>
      </Row>
    </AdminSection>
  );
};

const CollectionSetup = ({ name, onDirty }: { name: string; onDirty: (isDirty: boolean) => void }) => {
  const { tell, tellProblem } = useMessages();
  const collection = useSetupCollection(name);
  const [fields, setFields] = useState<SetupField[]>([]);
  const [isEnabled, setIsEnabled] = useState(true);
  const [hasSeoTab, setHasSeoTab] = useState(false);
  const [icon, setIcon] = useState('');
  const [isDirty, setIsDirty] = useState(false);
  const [entry, setEntry] = useState<{ id: number; title: string } | null>(null);
  const entryFields = useSetupEntry(name, entry?.id ?? null);
  const save = useAdminChange(() =>
    adminRequest<Told>('PUT', `/admin/setup/${encodeURIComponent(name)}`, {
      enabled: isEnabled,
      ...(collection.data?.seo !== null && { seo: hasSeoTab }),
      ...(typeof collection.data?.icon === 'string' && { icon }),
      fields: arrange(fields).map((field) => ({ id: field.id, form: field.inForm, list: field.inList, label: field.custom, place: field.place })),
    }),
  );

  useEffect(() => {
    if (collection.data) {
      setFields(arrange(collection.data.fields));
      setIsEnabled(collection.data.enabled);
      setHasSeoTab(collection.data.seo === true);
      setIcon(collection.data.icon ?? '');
      setIsDirty(false);
    }
  }, [collection.data]);
  useEffect(() => onDirty(isDirty), [isDirty, onDirty]);
  const store = () => save.mutate(undefined, { onSuccess: (answer) => (setIsDirty(false), tell(answer.message)), onError: tellProblem });
  const discard = () => {
    if (collection.data) {
      setFields(arrange(collection.data.fields));
      setIsEnabled(collection.data.enabled);
      setHasSeoTab(collection.data.seo === true);
      setIcon(collection.data.icon ?? '');
    }
    setIsDirty(false);
  };
  useHeaderSave(collection.data ? { changes: isDirty, isSaving: save.isPending, save: store, discard, label: __('Save setup', 'collections-dashboard') } : null);

  if (collection.isError) {
    return <Problem error={collection.error} onRetry={() => void collection.refetch()} />;
  }
  if (!collection.data) {
    return <Loading />;
  }
  const change = (next: SetupField[]) => {
    setFields(next);
    setIsDirty(true);
  };
  const submit = (event: FormEvent) => {
    event.preventDefault();
    if (isDirty) {
      store();
    }
  };

  return (
    <form onSubmit={submit}>
      <AdminSection
        title={collection.data.label}
        labelId="wpc-collection"
        text={
          collection.data.single
            ? __('This is the form as it shows in Collections. Drag the fields into order, or use the arrows. Click a name to rename it in Collections; the eye hides a field.', 'collections-dashboard')
            : __('This is the form as it shows in Collections. Drag the fields into order, or use the arrows, and to the side column to show them beside the form. Click a name to rename it in Collections; the eye hides a field.', 'collections-dashboard')
        }
        aside={
          <Switches>
            <FormControlLabel
              control={<Switch checked={isEnabled} onChange={(event) => (setIsEnabled(event.target.checked), setIsDirty(true))} />}
              label={sprintf(/* translators: %s: a collection */ __('Show %s in Collections', 'collections-dashboard'), collection.data.label)}
            />
            {collection.data.seo !== null && (
              <FormControlLabel
                control={<Switch checked={hasSeoTab} onChange={(event) => (setHasSeoTab(event.target.checked), setIsDirty(true))} />}
                label={sprintf(/* translators: %s: an SEO plugin, such as Yoast SEO */ __('SEO tab with the fields of %s', 'collections-dashboard'), collection.data.seoPlugin ?? 'SEO')}
              />
            )}
            {typeof collection.data.icon === 'string' && (
              <IconPicker icon={icon} wordpressIcon={collection.data.wordpressIcon ?? ''} choices={collection.data.iconChoices ?? []} onChange={(next) => (setIcon(next), setIsDirty(true))} />
            )}
          </Switches>
        }
      >
        <FormEditor
          fields={fields}
          hasAside={!collection.data.single}
          showsTabs={hasSeoTab}
          onChange={change}
          entries={collection.data.entries}
          collectionLabel={collection.data.label}
          sample={collection.data.sample}
          entry={entry}
          onEntry={setEntry}
          only={entry ? (entryFields.data?.fields ?? null) : null}
        />
      </AdminSection>
    </form>
  );
};

export const SetupScreen = () => {
  const setup = useSetup();
  const [chosen, setChosen] = useState(collectionInUrl);
  const [isDirty, setIsDirty] = useState(false);
  const [waiting, setWaiting] = useState<string | null>(null);

  if (setup.isError) {
    return <Problem error={setup.error} onRetry={() => void setup.refetch()} />;
  }
  if (!setup.data) {
    return <Loading />;
  }
  const { items } = setup.data;
  const name = items.some((item) => item.name === chosen) ? chosen : (items[0]?.name ?? '');
  const open = (next: string) => {
    setChosen(next);
    setIsDirty(false);
    keepCollectionInAddress(next);
  };

  return (
    <AdminScreen
      title={__('Setup', 'collections-dashboard')}
      intro={
        <>
          {__('What people see in Collections, and where.', 'collections-dashboard')}{' '}
          {/* translators: followed by a link to the Permissions page */ __('Who can use Collections is set in', 'collections-dashboard')}{' '}
          <a href={adminConfig.urls?.permissions}>{__('Permissions', 'collections-dashboard')}</a>.
        </>
      }
    >
      <AddressSection overview={setup.data} />
      <div>
        <Typography variant="h2" component="h2" sx={{ mb: 0.5 }}>
          {__('Forms and lists', 'collections-dashboard')}
        </Typography>
        <Typography variant="body2" color="textSecondary">
          {__('New fields appear by themselves as soon as they exist in ACF or on an entry.', 'collections-dashboard')}
        </Typography>
      </div>
      {items.length === 0 ? (
        <Typography>{__('There is no content to set up yet.', 'collections-dashboard')}</Typography>
      ) : (
        <>
          <StickyTabs>
            <Tabs value={name} onChange={(_event, next: string) => (isDirty ? setWaiting(next) : open(next))} variant="scrollable" aria-label={__('Collections to set up', 'collections-dashboard')}>
            {items.map((item) => (
              <Tab key={item.name} value={item.name} label={item.enabled ? item.label : sprintf(/* translators: %s: a collection that is switched off */ __('%s (off)', 'collections-dashboard'), item.label)} />
            ))}
            </Tabs>
          </StickyTabs>
          <CollectionSetup key={name} name={name} onDirty={setIsDirty} />
        </>
      )}
      <ConfirmDialog
        isOpen={waiting !== null}
        title={__('Leave without saving?', 'collections-dashboard')}
        text={__('The changes to this collection are not saved yet.', 'collections-dashboard')}
        confirmLabel={__('Leave', 'collections-dashboard')}
        cancelLabel={__('Stay', 'collections-dashboard')}
        onConfirm={() => (waiting && open(waiting), setWaiting(null))}
        onCancel={() => setWaiting(null)}
      />
    </AdminScreen>
  );
};
