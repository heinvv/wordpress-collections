import AddIcon from '@mui/icons-material/Add';
import RemoveIcon from '@mui/icons-material/Cancel';
import DragIcon from '@mui/icons-material/DragIndicator';
import EditIcon from '@mui/icons-material/EditOutlined';
import InfoIcon from '@mui/icons-material/InfoOutlined';
import DownIcon from '@mui/icons-material/KeyboardArrowDown';
import UpIcon from '@mui/icons-material/KeyboardArrowUp';
import ShownIcon from '@mui/icons-material/VisibilityOutlined';
import HiddenIcon from '@mui/icons-material/VisibilityOffOutlined';
import Autocomplete from '@mui/material/Autocomplete';
import Button from '@mui/material/Button';
import Chip from '@mui/material/Chip';
import IconButton from '@mui/material/IconButton';
import Menu from '@mui/material/Menu';
import MenuItem from '@mui/material/MenuItem';
import Popover from '@mui/material/Popover';
import TextField from '@mui/material/TextField';
import { __, sprintf } from '@wordpress/i18n';
import { useRef, useState, type DragEvent, type ReactNode } from 'react';
import type { InnerField, Place, SetupField } from './adminApi';
import { arrange, dropField, moveField, positionOf } from './fieldOrder';
import {
  Card,
  CardActions,
  CardTop,
  Column,
  ColumnName,
  Columns,
  Details,
  Editor,
  EmptyColumn,
  EntryBar,
  GroupLine,
  Handle,
  Hidden,
  HiddenList,
  Inner,
  InnerAdd,
  InnerFrame,
  InnerLabel,
  Layout,
  LayoutName,
  Key,
  LabelButton,
  ListStrip,
  ListToggle,
  LiveRegion,
  Note,
  Sample,
  StripHint,
  StripName,
  SwitchShape,
  Toolbar,
  Was,
} from './FormEditor.styles';

const columnNames: Record<Place, string> = { main: __('Form', 'collections-dashboard'), aside: __('Side column', 'collections-dashboard'), seo: __('SEO tab', 'collections-dashboard') };

/** The name data managers see. */
const nameOf = (field: SetupField) => field.custom.trim() || field.label;

const isShown = (field: SetupField) => field.inForm || field.fixed;

const fullOrder = (fields: SetupField[]) => fields.map((field) => `${field.place}:${field.id}`).join(' ');
const shownOrder = (fields: SetupField[], isVisible: (field: SetupField) => boolean) => fullOrder(arrange(fields).filter(isVisible));

type SampleKind = 'line' | 'text' | 'rich' | 'picture' | 'switch';

/** What a field looks like in the form, from its type, such as "date picker". */
const sampleKind = (type: string): SampleKind => {
  if (/wysiwyg|editor|content/.test(type)) {
    return 'rich';
  }
  if (/textarea|structured|repeater|group|flexible/.test(type)) {
    return 'text';
  }
  if (/image|gallery|file|media|thumbnail/.test(type)) {
    return 'picture';
  }
  if (/true false|toggle|boolean/.test(type)) {
    return 'switch';
  }
  return 'line';
};

const FieldSample = ({ type, compact = false }: { type: string; compact?: boolean }) => {
  const kind = sampleKind(type);
  return (
    <Sample kind={kind} compact={compact} aria-hidden>
      {kind === 'rich' && <Toolbar>B I U</Toolbar>}
      {kind === 'switch' ? <SwitchShape /> : type}
    </Sample>
  );
};

const hasInside = (field: InnerField) => Boolean(field.subFields?.length || field.layouts?.length);

/** A field inside a group, repeater or layout: its label and a small drawing, or the fields inside it in turn. */
const InnerItem = ({ field }: { field: InnerField }) => (
  <Inner>
    <InnerLabel>{field.label}</InnerLabel>
    {hasInside(field) ? <Inside field={field} /> : <FieldSample type={field.type} compact />}
  </Inner>
);

/**
 * The fields inside a group, repeater or flexible content field, drawn as the form shows them: a group as a frame,
 * a repeater as one row with an Add row button, flexible content as each of its layouts.
 */
const Inside = ({ field }: { field: InnerField }) => {
  const label = sprintf(/* translators: %s: a field with fields inside it, such as Address */ __('Fields inside %s', 'collections-dashboard'), field.label);
  const isRepeater = /repeater/.test(field.type);
  return (
    <InnerFrame role="group" aria-label={label} repeats={isRepeater}>
      {field.layouts?.map((layout) => (
        <Layout key={layout.label}>
          <LayoutName>{layout.label}</LayoutName>
          {layout.subFields.map((sub) => (
            <InnerItem key={sub.label} field={sub} />
          ))}
        </Layout>
      ))}
      {!field.layouts?.length && field.subFields?.map((sub) => <InnerItem key={sub.label} field={sub} />)}
      {(isRepeater || Boolean(field.layouts?.length)) && <InnerAdd aria-hidden>{__('+ Add row', 'collections-dashboard')}</InnerAdd>}
    </InnerFrame>
  );
};

interface Entry {
  id: number;
  title: string;
}

interface FormEditorProps {
  fields: SetupField[];
  hasAside: boolean;
  /** Whether to show the fields of tabs, such as SEO. They are kept, so saving does not turn them off. */
  showsTabs?: boolean;
  onChange: (fields: SetupField[]) => void;
  /** Entries whose form can be shown: field groups can apply to some entries only, such as one page. */
  entries?: Entry[];
  entry?: Entry | null;
  onEntry?: (entry: Entry | null) => void;
  /** The ids of the fields the chosen entry gets; null shows every field. */
  only?: string[] | null;
}

/**
 * The fields of one collection as data managers see the form: the form, the side column and tabs such as SEO,
 * with the columns of the list above. Fields are dragged by their handle or moved with the arrows, renamed by
 * clicking their name, and hidden with the eye.
 */
export const FormEditor = ({ fields, hasAside, showsTabs = true, onChange, entries = [], entry = null, onEntry, only = null }: FormEditorProps) => {
  const [dragged, setDragged] = useState<string | null>(null);
  const [handleHeld, setHandleHeld] = useState<string | null>(null);
  const [renaming, setRenaming] = useState<string | null>(null);
  const [details, setDetails] = useState<{ id: string; anchor: HTMLElement } | null>(null);
  const [adding, setAdding] = useState<HTMLElement | null>(null);
  const [announcement, setAnnouncement] = useState('');
  const latest = useRef(fields);
  latest.current = fields;
  const hasTabs = showsTabs && fields.some((field) => field.place === 'seo');
  const onEntryForm = (field: SetupField) => only === null || only.includes(field.id);
  const isVisible = (field: SetupField) => isShown(field) && onEntryForm(field);

  const update = (id: string, changes: Partial<SetupField>) => onChange(fields.map((field) => (field.id === id ? { ...field, ...changes } : field)));
  const announce = (next: SetupField[], id: string) => setAnnouncement(positionOf(next, id, columnNames));
  /** One step past the fields you can see: a hidden field keeps its spot, and is skipped. */
  const move = (id: string, direction: 'up' | 'down') => {
    const seen = shownOrder(fields, isVisible);
    let last = arrange(fields);
    let next = moveField(last, id, direction, hasAside);
    while (shownOrder(next, isVisible) === seen && fullOrder(next) !== fullOrder(last)) {
      last = next;
      next = moveField(last, id, direction, hasAside);
    }
    onChange(next);
    announce(next, id);
  };
  const dragOver = (event: DragEvent, target: { id: string } | { place: Place }) => {
    if (!dragged) {
      return;
    }
    event.preventDefault();
    if ('id' in target) {
      const box = event.currentTarget.getBoundingClientRect();
      onChange(dropField(latest.current, dragged, { id: target.id, after: event.clientY > box.top + box.height / 2 }));
    } else {
      onChange(dropField(latest.current, dragged, target));
    }
  };
  const dragEnd = () => {
    if (dragged) {
      announce(latest.current, dragged);
    }
    setDragged(null);
    setHandleHeld(null);
  };
  const hide = (field: SetupField) => {
    update(field.id, { inForm: false });
    /* translators: %s: a field */
    setAnnouncement(sprintf(__('%s is hidden from the form', 'collections-dashboard'), nameOf(field)));
  };
  const show = (field: SetupField) => {
    update(field.id, { inForm: true });
    announce(fields, field.id);
  };

  const listed = fields.filter((field) => field.listable && field.inList);
  const addable = fields.filter((field) => field.listable && !field.inList);
  const hidden = fields.filter((field) => !isShown(field) && onEntryForm(field) && (field.place !== 'seo' || hasTabs));
  const detailed = details && fields.find((field) => field.id === details.id);
  /** Which field group a field is from only says something with more than one, or one for some entries only. */
  const showsGroups = new Set(fields.map((field) => field.group).filter(Boolean)).size > 1 || fields.some((field) => field.where);
  const groupOf = (field: SetupField) =>
    field.where
      ? sprintf(/* translators: 1: a field group, such as "Home page", 2: which entries it is for, such as "Page is Home" */ __('%1$s, only where %2$s', 'collections-dashboard'), field.group, field.where)
      : field.group;

  const card = (field: SetupField) => {
    const name = nameOf(field);
    return (
      <Card
        key={field.id}
        role="listitem"
        draggable={handleHeld === field.id}
        isDragged={dragged === field.id}
        onDragStart={(event) => {
          event.dataTransfer.effectAllowed = 'move';
          event.dataTransfer.setData('text/plain', name);
          setDragged(field.id);
        }}
        onDragOver={(event) => dragOver(event, { id: field.id })}
        onDragEnd={dragEnd}
      >
        <CardTop>
          <Handle onPointerDown={() => setHandleHeld(field.id)} onPointerUp={() => setHandleHeld(null)} aria-hidden>
            <DragIcon fontSize="small" />
          </Handle>
          {renaming === field.id ? (
            <TextField
              autoFocus
              value={field.custom}
              placeholder={field.label}
              onChange={(event) => update(field.id, { custom: event.target.value })}
              onBlur={() => setRenaming(null)}
              onKeyDown={(event) => {
                if (event.key === 'Enter' || event.key === 'Escape') {
                  event.preventDefault();
                  setRenaming(null);
                }
              }}
              slotProps={{ htmlInput: { maxLength: 100, 'aria-label': sprintf(/* translators: %s: a field */ __('Label of %s for data managers', 'collections-dashboard'), field.label) } }}
              sx={{ flex: '1 1 200px', maxWidth: 320 }}
            />
          ) : (
            <LabelButton type="button" onClick={() => setRenaming(field.id)} aria-label={sprintf(/* translators: %s: a field's name for data managers */ __('Rename %s', 'collections-dashboard'), name)}>
              <span>{name}</span>
              <EditIcon sx={{ fontSize: 15 }} />
            </LabelButton>
          )}
          {name !== field.label && renaming !== field.id && <Was>{sprintf(/* translators: %s: a field's own name */ __('was %s', 'collections-dashboard'), field.label)}</Was>}
          <CardActions>
            {hasAside && field.listable && (
              <ListToggle
                type="button"
                aria-pressed={field.inList}
                aria-label={sprintf(/* translators: %s: a field. A toggle: whether the field is a column of the list. */ __('In list: %s', 'collections-dashboard'), name)}
                onClick={() => update(field.id, { inList: !field.inList })}
              >
                {__('In list', 'collections-dashboard')}
              </ListToggle>
            )}
            <IconButton size="small" aria-label={sprintf(/* translators: %s: a field */ __('Details of %s', 'collections-dashboard'), name)} onClick={(event) => setDetails({ id: field.id, anchor: event.currentTarget })}>
              <InfoIcon fontSize="small" />
            </IconButton>
            <IconButton size="small" aria-label={sprintf(/* translators: %s: a field */ __('Move %s up', 'collections-dashboard'), name)} onClick={() => move(field.id, 'up')}>
              <UpIcon fontSize="small" />
            </IconButton>
            <IconButton size="small" aria-label={sprintf(/* translators: %s: a field */ __('Move %s down', 'collections-dashboard'), name)} onClick={() => move(field.id, 'down')}>
              <DownIcon fontSize="small" />
            </IconButton>
            {!field.fixed && (
              <IconButton size="small" aria-label={sprintf(/* translators: %s: a field */ __('Hide %s from the form', 'collections-dashboard'), name)} onClick={() => hide(field)}>
                <ShownIcon fontSize="small" />
              </IconButton>
            )}
          </CardActions>
        </CardTop>
        {showsGroups && field.group && <GroupLine>{groupOf(field)}</GroupLine>}
        {hasInside(field) ? <Inside field={field} /> : <FieldSample type={field.type} />}
        {field.readOnly && <Note>{__('Read-only here', 'collections-dashboard')}</Note>}
      </Card>
    );
  };

  const column = (place: Place, extra?: ReactNode) => {
    const shown = fields.filter((field) => field.place === place && isVisible(field));
    const nameId = `wpc-column-${place}`;
    return (
      <Column>
        <ColumnName id={nameId} onDragOver={(event) => dragOver(event, { place })}>
          {columnNames[place]}
        </ColumnName>
        <Column role="list" aria-labelledby={nameId}>
          {shown.map(card)}
        </Column>
        {shown.length === 0 && <EmptyColumn onDragOver={(event) => dragOver(event, { place })}>{__('Drag a field here', 'collections-dashboard')}</EmptyColumn>}
        {extra}
      </Column>
    );
  };

  const hiddenFields = hidden.length > 0 && (
    <Hidden>
      <ColumnName>{__('Hidden from the form', 'collections-dashboard')}</ColumnName>
      <HiddenList>
        {hidden.map((field) => (
          <Button
            key={field.id}
            variant="outlined"
            size="small"
            startIcon={<HiddenIcon />}
            onClick={() => show(field)}
            aria-label={sprintf(/* translators: %s: a field */ __('Show %s in the form', 'collections-dashboard'), nameOf(field))}
          >
            {nameOf(field)}
          </Button>
        ))}
      </HiddenList>
    </Hidden>
  );

  return (
    <Editor>
      {onEntry && entries.length > 0 && (
        <EntryBar>
          <Autocomplete
            options={entries}
            value={entry}
            onChange={(_event, next) => onEntry(next)}
            getOptionLabel={(option) => option.title}
            isOptionEqualToValue={(option, value) => option.id === value.id}
            renderInput={(params) => <TextField {...params} label={__('Form of', 'collections-dashboard')} placeholder={__('All entries', 'collections-dashboard')} />}
            sx={{ width: 320, maxWidth: '100%' }}
          />
          <StripHint>
            {entry
              ? sprintf(
                  /* translators: %s: an entry, such as a page */
                  __('The fields %s gets. Field groups can be for some entries only, such as one page or template. The order and labels are the same for all.', 'collections-dashboard'),
                  entry.title,
                )
              : __('Every field, of all entries. Pick one to see only the fields it gets.', 'collections-dashboard')}
          </StripHint>
        </EntryBar>
      )}
      {hasAside && (
        <ListStrip>
          <StripName id="wpc-list-columns">{__('List columns', 'collections-dashboard')}</StripName>
          <Chip label={__('Name', 'collections-dashboard')} />
          {listed.map((field) => (
            <Chip
              key={field.id}
              label={nameOf(field)}
              variant="outlined"
              onDelete={() => update(field.id, { inList: false })}
              deleteIcon={<RemoveIcon titleAccess={sprintf(/* translators: %s: a field */ __('Take %s out of the list', 'collections-dashboard'), nameOf(field))} />}
            />
          ))}
          <Chip label={__('Last edited', 'collections-dashboard')} />
          {addable.length > 0 && (
            <Button size="small" variant="text" startIcon={<AddIcon />} onClick={(event) => setAdding(event.currentTarget)} aria-haspopup="menu">
              {__('Add column', 'collections-dashboard')}
            </Button>
          )}
          <StripHint>{__('In the order of the form. Name and Last edited are always there.', 'collections-dashboard')}</StripHint>
          <Menu anchorEl={adding} open={adding !== null} onClose={() => setAdding(null)}>
            {addable.map((field) => (
              <MenuItem key={field.id} onClick={() => (update(field.id, { inList: true }), setAdding(null))}>
                {nameOf(field)}
              </MenuItem>
            ))}
          </Menu>
        </ListStrip>
      )}
      {/* A card moved to the other column is a new element, so its dragend may never come: the drop finishes the drag. */}
      <Columns hasAside={hasAside} onDrop={(event) => (event.preventDefault(), dragEnd())}>
        {column('main', !hasAside && hiddenFields)}
        {hasAside && column('aside', hiddenFields)}
      </Columns>
      {hasTabs && (
        <Columns hasAside={false} onDrop={(event) => (event.preventDefault(), dragEnd())}>
          {column('seo')}
        </Columns>
      )}
      <Popover open={Boolean(detailed)} anchorEl={details?.anchor} onClose={() => setDetails(null)} anchorOrigin={{ vertical: 'bottom', horizontal: 'right' }} transformOrigin={{ vertical: 'top', horizontal: 'right' }}>
        {detailed && (
          <Details>
            <dt>{__('Field', 'collections-dashboard')}</dt>
            <dd>{detailed.label}</dd>
            <dt>{__('Key', 'collections-dashboard')}</dt>
            <dd>
              <Key>{detailed.name}</Key>
            </dd>
            <dt>{__('Source', 'collections-dashboard')}</dt>
            <dd>{detailed.source}</dd>
            <dt>{__('Type', 'collections-dashboard')}</dt>
            <dd>{detailed.type}</dd>
            {detailed.group && (
              <>
                <dt>{__('Field group', 'collections-dashboard')}</dt>
                <dd>{detailed.where ? groupOf(detailed) : detailed.group}</dd>
              </>
            )}
          </Details>
        )}
      </Popover>
      <LiveRegion aria-live="polite">{announcement}</LiveRegion>
    </Editor>
  );
};
