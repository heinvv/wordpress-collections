import DeleteIcon from '@mui/icons-material/DeleteOutlined';
import ChevronIcon from '@mui/icons-material/KeyboardArrowRightOutlined';
import OpenIcon from '@mui/icons-material/OpenInNewOutlined';
import Alert from '@mui/material/Alert';
import Button from '@mui/material/Button';
import Checkbox from '@mui/material/Checkbox';
import FormControlLabel from '@mui/material/FormControlLabel';
import Typography from '@mui/material/Typography';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Link } from 'react-router';
import { StateTag } from '../components/StateTag';
import { EntryContext } from '../fields/EntryContext';
import { FieldContext } from '../fields/FieldContext';
import { FieldFrame } from '../fields/FieldFrame';
import { FieldGrid, FormGrid } from '../fields/fields.styles';
import { useStartData } from '../layout/useStartData';
import type { Field, ItemDetail } from '../types';
import { ChangeStepper } from './ChangeStepper';
import { ItemDialogs } from './ItemDialogs';
import { groupIntoSections, isAsideField } from './itemFields';
import { ItemHistory } from './ItemHistory';
import { Actions, Aside, AsideSection, BreakableCode, Columns, Crumbs, Form, FormColumn, FormSection, ItemHeader, ReadOnlyFields } from './ItemPage.styles';
import { useChanges } from './useChanges';
import { useEntryActions } from './useEntryActions';
import { useEntryForm } from './useEntryForm';

/** The form of one entry or options page. What it knows is in useEntryForm, what it does in useEntryActions. */
export const ItemEditor = ({ detail }: { detail: ItemDetail }) => {
  const { canAdminister, collections, siteUrl } = useStartData();
  const collection = collections.find((candidate) => candidate.name === detail.collection);
  const can = detail.can ?? { read: true, edit: true, publish: collection?.canPublish !== false, remove: false };
  const isReadOnly = !can.edit;
  const form = useEntryForm(detail, { isReadOnly, showsKeys: canAdminister });
  const actions = useEntryActions(detail, form);

  const isNew = detail.id === 'new';
  const canSave = isNew || form.isDirty;
  const isWaiting = form.isDirty || detail.state !== 'unchanged';
  const title = String(form.values['core:post_title'] ?? '') || detail.title;
  const mainFields = form.visibleFields.filter((field) => !isAsideField(field));
  const asideFields = form.visibleFields.filter(isAsideField);
  const changes = useChanges(detail, form, [...groupIntoSections(mainFields).flatMap((section) => section.fields), ...asideFields]);
  const shownAsideFields = asideFields.filter(changes.isShown);
  const sections = groupIntoSections(mainFields.filter(changes.isShown));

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
          {changes.count > 0 && <ChangeStepper count={changes.count} position={changes.position} label={changes.current?.label} onStep={changes.step} />}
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
        <Columns key={form.version}>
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
              <ReadOnlyFields disabled={isReadOnly}>
                {sections.map((section) => (
                  <FormSection key={section.title || 'main'}>
                    {section.title && <Typography variant="h2">{section.title}</Typography>}
                    <FormGrid>
                      <div>{section.fields.map(renderField)}</div>
                    </FormGrid>
                  </FormSection>
                ))}
              </ReadOnlyFields>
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
        </Columns>
      </EntryContext.Provider>

      <ItemDialogs actions={actions} title={title} isNewEntry={detail.state === 'new'} />
    </FieldContext.Provider>
  );
};
