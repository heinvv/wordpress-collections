import DeleteIcon from '@mui/icons-material/DeleteOutlined';
import ChevronIcon from '@mui/icons-material/KeyboardArrowRightOutlined';
import OpenIcon from '@mui/icons-material/OpenInNewOutlined';
import PageIcon from '@mui/icons-material/VerticalSplitOutlined';
import Alert from '@mui/material/Alert';
import Button from '@mui/material/Button';
import Checkbox from '@mui/material/Checkbox';
import FormControlLabel from '@mui/material/FormControlLabel';
import Tab from '@mui/material/Tab';
import Tabs from '@mui/material/Tabs';
import Typography from '@mui/material/Typography';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { StateTag } from '../components/StateTag';
import { EntryContext } from '../fields/EntryContext';
import { FieldContext } from '../fields/FieldContext';
import { FieldFrame } from '../fields/FieldFrame';
import { FieldGrid, FormGrid } from '../fields/fields.styles';
import { PageSlot } from '../layout/Slot';
import { useStartData } from '../layout/useStartData';
import type { Field, ItemDetail } from '../types';
import { ChangeStepper } from './ChangeStepper';
import { ItemDialogs } from './ItemDialogs';
import { groupIntoSections, isAsideField } from './itemFields';
import { ItemHistory } from './ItemHistory';
import { PagePreview } from './PagePreview';
import { SearchPreview } from './SearchPreview';
import { Actions, Aside, AsideSection, BreakableCode, Columns, Crumbs, Form, FormColumn, FormSection, ItemHeader, ReadOnlyFields, TabPanel } from './ItemPage.styles';
import { useChanges } from './useChanges';
import { useEntryActions } from './useEntryActions';
import { useEntryForm } from './useEntryForm';

const CONTENT_TAB = 'content';

const tabOf = (field: Field): string => field.tab ?? CONTENT_TAB;

const tabLabel = (name: string): string =>
  name === CONTENT_TAB ? __('Content', 'collections-dashboard') : name === 'seo' ? __('SEO', 'collections-dashboard') : name.charAt(0).toUpperCase() + name.slice(1);

export const ItemEditor = ({ detail }: { detail: ItemDetail }) => {
  const { canAdminister, collections, siteUrl } = useStartData();
  const collection = collections.find((candidate) => candidate.name === detail.collection);
  const can = detail.can ?? { read: true, edit: true, publish: collection?.canPublish !== false, remove: false };
  const isReadOnly = !can.edit;
  const form = useEntryForm(detail, { isReadOnly, showsKeys: canAdminister });
  const actions = useEntryActions(detail, form);
  const [isShowingPage, setShowingPage] = useState(false);
  const [pageVersion, setPageVersion] = useState(0);
  useEffect(() => setPageVersion((current) => current + 1), [detail]);

  const isNew = detail.id === 'new';
  const canSave = isNew || form.isDirty;
  const isWaiting = form.isDirty || detail.state !== 'unchanged';
  const title = String(form.values['core:post_title'] ?? '') || detail.title;
  const slotEntry = { kind: detail.kind, id: String(detail.id), title, state: detail.state, values: form.values, isDirty: form.isDirty };
  const tabbedFields = form.visibleFields.filter((field) => field.tab);
  const mainFields = form.visibleFields.filter((field) => !field.tab && !isAsideField(field));
  const asideFields = form.visibleFields.filter((field) => !field.tab && isAsideField(field));
  const tabs = [CONTENT_TAB, ...new Set(tabbedFields.map(tabOf))];
  const [chosenTab, setTab] = useState(CONTENT_TAB);
  const tab = tabs.includes(chosenTab) ? chosenTab : CONTENT_TAB;
  const changes = useChanges(detail, form, [
    ...groupIntoSections(mainFields).flatMap((section) => section.fields),
    ...tabbedFields,
    ...asideFields,
  ]);
  const shownAsideFields = asideFields.filter(changes.isShown);
  const sectionsOf = (name: string) => groupIntoSections((name === CONTENT_TAB ? mainFields : tabbedFields.filter((field) => tabOf(field) === name)).filter(changes.isShown));
  const previewField = tabbedFields.find((field) => field.preview);
  const preview = previewField?.preview;

  const currentChange = changes.current;
  useEffect(() => {
    if (currentChange && tabOf(currentChange) !== tab) {
      setTab(tabOf(currentChange));
      window.requestAnimationFrame(() => document.querySelector(`[data-field-id="${CSS.escape(currentChange.id)}"]`)?.scrollIntoView({ block: 'center' }));
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [currentChange]);
  const problemTabs = new Set(form.visibleFields.filter((field) => field.id in form.problems).map(tabOf));
  useEffect(() => {
    if (problemTabs.size > 0 && !problemTabs.has(tab)) {
      setTab([...problemTabs][0]);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [form.problems]);

  const renderField = (field: Field) => (
    <FieldFrame
      key={`${field.id}-${form.fieldVersions[field.id] ?? 0}`}
      field={field}
      value={form.values[field.id]}
      problem={form.problems[field.id]}
      onChange={(value) => form.change(field.id, value)}
      {...changes.propsFor(field, isReadOnly)}
    />
  );

  return (
    <FieldContext.Provider value={form.fieldContext}>
      <ItemHeader>
        <Crumbs aria-label={__('Breadcrumb', 'collections-dashboard')}>
          {collection && (
            <>
              <Link to={`/content/${collection.name}`}>{collection.label}</Link>
              <ChevronIcon fontSize="inherit" />
            </>
          )}
          <Typography variant="subtitle2" noWrap>
            {title}
          </Typography>
          {!isNew && <StateTag state={form.isDirty && detail.state === 'unchanged' ? 'edited' : detail.state} visible={detail.visible} status={detail.status} />}
        </Crumbs>
        <Actions>
          <PageSlot name="entry.actions" collection={detail.collection} entry={slotEntry} isInline />
          {changes.count > 0 && <ChangeStepper count={changes.count} position={changes.position} label={changes.current?.label} onStep={changes.step} />}
          {detail.preview && (
            <Button startIcon={<PageIcon />} aria-pressed={isShowingPage} onClick={() => setShowingPage((current) => !current)}>
              {__('Page beside the form', 'collections-dashboard')}
            </Button>
          )}
          {detail.link && (
            <Button startIcon={<OpenIcon />} href={detail.link} target="_blank" rel="noreferrer">
              {__('View page', 'collections-dashboard')}
            </Button>
          )}
          {!isReadOnly && (
            <>
              {!isNew && isWaiting && (
                <Button disabled={actions.isBusy} onClick={() => actions.ask('discard')}>
                  {__('Discard', 'collections-dashboard')}
                </Button>
              )}
              <Button disabled={actions.isBusy || !canSave} loading={actions.isSaving} onClick={() => void actions.save()}>
                {__('Save', 'collections-dashboard')}
              </Button>
              <Button variant="contained" disabled={actions.isBusy || !(isNew || isWaiting)} loading={actions.isPublishing} onClick={() => void actions.publish()}>
                {can.publish ? __('Publish', 'collections-dashboard') : __('Send for review', 'collections-dashboard')}
              </Button>
            </>
          )}
        </Actions>
      </ItemHeader>

      <EntryContext.Provider value={form.entryContext}>
        <Columns key={form.version} data-collection={detail.collection} isShowingPage={isShowingPage && Boolean(detail.preview)}>
          <FormColumn>
            <Form
              noValidate
              onSubmit={(event) => {
                event.preventDefault();
                if (canSave) {
                  void actions.save();
                }
              }}
            >
              <Typography variant="h1">{title}</Typography>
              {detail.readOnly && <Alert severity="info">{detail.readOnly}</Alert>}
              <PageSlot name="entry.top" collection={detail.collection} entry={slotEntry} />
              {tabs.length > 1 && (
                <Tabs value={tab} onChange={(_event, next: string) => setTab(next)} aria-label={__('Parts of the form', 'collections-dashboard')}>
                  {tabs.map((name) => (
                    <Tab
                      key={name}
                      value={name}
                      id={`wpc-tab-${name}`}
                      aria-controls={`wpc-panel-${name}`}
                      label={problemTabs.has(name) && name !== tab ? sprintf(/* translators: %s: a tab of the form, such as SEO */ __('%s (needs attention)', 'collections-dashboard'), tabLabel(name)) : tabLabel(name)}
                    />
                  ))}
                </Tabs>
              )}
              {tabs.map((name) => (
                <TabPanel key={name} role={tabs.length > 1 ? 'tabpanel' : undefined} id={`wpc-panel-${name}`} aria-labelledby={tabs.length > 1 ? `wpc-tab-${name}` : undefined} hidden={name !== tab}>
                  {name === 'seo' && previewField && preview && (
                    <SearchPreview
                      data={preview}
                      title={String(form.values[previewField.id] ?? '')}
                      description={String(form.values[preview.descriptionField] ?? '')}
                      entryTitle={title}
                      excerpt={String(form.values['core:post_excerpt'] ?? '')}
                    />
                  )}
                  <ReadOnlyFields disabled={isReadOnly}>
                    {sectionsOf(name).map((section) => (
                      <FormSection key={section.title || 'main'}>
                        {section.title && <Typography variant="h2">{section.title}</Typography>}
                        <FormGrid>
                          <div>{section.fields.map(renderField)}</div>
                        </FormGrid>
                      </FormSection>
                    ))}
                  </ReadOnlyFields>
                </TabPanel>
              ))}
              {(changes.count > 0 || changes.isFiltered) && (
                <FormControlLabel
                  control={<Checkbox checked={changes.isFiltered} onChange={(event) => changes.setFiltered(event.target.checked)} />}
                  label={
                    changes.count === 0
                      ? __('Show only the changed fields', 'collections-dashboard')
                      : sprintf(/* translators: %d: number of changed fields */ _n('Show only the changed field', 'Show only the %d changed fields', changes.count, 'collections-dashboard'), changes.count)
                  }
                />
              )}
              <button type="submit" hidden />
            </Form>
          </FormColumn>
          {detail.kind === 'entry' || detail.history.length > 0 ? (
            <Aside aria-label={__('About this entry', 'collections-dashboard')}>
              {shownAsideFields.length > 0 && (
                <ReadOnlyFields disabled={isReadOnly}>
                  <FieldGrid>{shownAsideFields.map(renderField)}</FieldGrid>
                </ReadOnlyFields>
              )}
              {detail.link && (
                <AsideSection>
                  <Typography variant="h3" component="h2">
                    {__('Web address', 'collections-dashboard')}
                  </Typography>
                  <BreakableCode>{detail.link.replace(siteUrl, '/')}</BreakableCode>
                </AsideSection>
              )}
              <PageSlot name="entry.aside" collection={detail.collection} entry={slotEntry} />
              {!isNew && <ItemHistory history={detail.history} />}
              {!isNew && detail.kind === 'entry' && detail.state !== 'new' && can.remove && (
                <div>
                  <Button color="error" variant="text" startIcon={<DeleteIcon />} onClick={() => actions.ask('trash')}>
                    {__('Remove entry', 'collections-dashboard')}
                  </Button>
                </div>
              )}
            </Aside>
          ) : null}

          {isShowingPage && detail.preview && <PagePreview url={detail.preview} version={pageVersion} onClose={() => setShowingPage(false)} />}
        </Columns>
      </EntryContext.Provider>

      <ItemDialogs actions={actions} title={title} isNewEntry={detail.state === 'new'} />
    </FieldContext.Provider>
  );
};
