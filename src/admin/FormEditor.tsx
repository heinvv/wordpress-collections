import AddIcon from '@mui/icons-material/Add';
import RemoveIcon from '@mui/icons-material/Cancel';
import DragIcon from '@mui/icons-material/DragIndicator';
import EditIcon from '@mui/icons-material/EditOutlined';
import InfoIcon from '@mui/icons-material/InfoOutlined';
import WidthIcon from '@mui/icons-material/ViewColumnOutlined';
import DownIcon from '@mui/icons-material/KeyboardArrowDown';
import UpIcon from '@mui/icons-material/KeyboardArrowUp';
import ShownIcon from '@mui/icons-material/VisibilityOutlined';
import HiddenIcon from '@mui/icons-material/VisibilityOffOutlined';
import Autocomplete from '@mui/material/Autocomplete';
import Button from '@mui/material/Button';
import IconButton from '@mui/material/IconButton';
import Menu from '@mui/material/Menu';
import MenuItem from '@mui/material/MenuItem';
import Popover from '@mui/material/Popover';
import TextField from '@mui/material/TextField';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useRef, useState, type DragEvent, type ReactNode } from 'react';
import type { InnerField, Place, SampleRow, SetupField } from './adminApi';
import { arrange, dropField, moveField, positionOf } from './fieldOrder';
import { alwaysTakesAWholeRow, type FormRow, type RowWidth, rowsOf, widthOf, widthOfColumns, withWidth } from './formRows';
import {
  Card,
  CardActions,
  CardTop,
  Column,
  ColumnName,
  Columns,
  ColumnHead,
  Crumb,
  Details,
  Editor,
  EmptyColumn,
  EmptyValue,
  EntryBar,
  EntryFrame,
  EntryFrameTop,
  EntryPills,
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
  ListPreview,
  ListPreviewTop,
  ListToggle,
  LiveRegion,
  Note,
  NotOnThisEntry,
  PreviewFrame,
  PreviewTable,
  Row,
  RowColumns,
  RowName,
  Slot,
  StripHint,
  StripName,
  Was,
} from './FormEditor.styles';
import { FieldSample } from './FieldSample';

const widthNames: Record<RowWidth, string> = {
  full: __('Whole row', 'collections-dashboard'),
  half: __('Half a row', 'collections-dashboard'),
  third: __('A third of a row', 'collections-dashboard'),
};

const NEW_ROW_COLUMN_CHOICES = [2, 3];

const columnNames: Record<Place, string> = { main: __('Form', 'collections-dashboard'), aside: __('Side column', 'collections-dashboard'), seo: __('SEO tab', 'collections-dashboard') };

const nameDataManagersSee = (field: SetupField) => field.custom.trim() || field.label;

const isShown = (field: SetupField) => field.inForm || field.fixed;

const fullOrder = (fields: SetupField[]) => fields.map((field) => `${field.place}:${field.id}`).join(' ');
const shownOrder = (fields: SetupField[], isVisible: (field: SetupField) => boolean) => fullOrder(arrange(fields).filter(isVisible));

const hasInside = (field: InnerField) => Boolean(field.subFields?.length || field.layouts?.length);

const InnerItem = ({ field }: { field: InnerField }) => (
  <Inner>
    <InnerLabel>{field.label}</InnerLabel>
    {hasInside(field) ? <Inside field={field} /> : <FieldSample type={field.type} compact />}
  </Inner>
);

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
  showsTabs?: boolean;
  onChange: (fields: SetupField[]) => void;
  entries?: Entry[];
  entry?: Entry | null;
  onEntry?: (entry: Entry | null) => void;
  only?: string[] | null;
  collectionLabel?: string;
  sample?: SampleRow[];
}

const ENTRIES_AS_PILLS = 5;

export const FormEditor = ({ fields, hasAside, showsTabs = true, onChange, entries = [], entry = null, onEntry, only = null, collectionLabel = __('Entries', 'collections-dashboard'), sample = [] }: FormEditorProps) => {
  const [dragged, setDragged] = useState<string | null>(null);
  const [handleHeld, setHandleHeld] = useState<string | null>(null);
  const [renaming, setRenaming] = useState<string | null>(null);
  const [details, setDetails] = useState<{ id: string; anchor: HTMLElement } | null>(null);
  const [adding, setAdding] = useState<HTMLElement | null>(null);
  const [choosingWidth, setChoosingWidth] = useState<{ id: string; anchor: HTMLElement } | null>(null);
  const [addingRow, setAddingRow] = useState<HTMLElement | null>(null);
  const [newRows, setNewRows] = useState<{ key: number; columns: number }[]>([]);
  const newRowCount = useRef(0);
  const [announcement, setAnnouncement] = useState('');
  const latest = useRef(fields);
  latest.current = fields;
  const hasTabs = showsTabs && fields.some((field) => field.place === 'seo');
  const onEntryForm = (field: SetupField) => only === null || only.includes(field.id);
  const isVisible = (field: SetupField) => isShown(field) && onEntryForm(field);

  const update = (id: string, changes: Partial<SetupField>) => onChange(fields.map((field) => (field.id === id ? { ...field, ...changes } : field)));
  const announce = (next: SetupField[], id: string) => setAnnouncement(positionOf(next, id, columnNames));
  const moveOneVisibleStep = (id: string, direction: 'up' | 'down') => {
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
  const dragOver = (event: DragEvent, target: { id: string; sideways?: boolean } | { place: Place }) => {
    if (!dragged) {
      return;
    }
    event.preventDefault();
    if ('id' in target) {
      const box = event.currentTarget.getBoundingClientRect();
      const after = target.sideways ? event.clientX > box.left + box.width / 2 : event.clientY > box.top + box.height / 2;
      const moved = dropField(latest.current, dragged, { id: target.id, after });
      const targetField = moved.find((field) => field.id === target.id);
      onChange(targetField?.place === 'main' ? withWidth(moved, dragged, widthOf(targetField)) : moved);
    } else {
      onChange(dropField(latest.current, dragged, target));
    }
  };
  const dragIntoRow = (event: DragEvent, lastOfRow: SetupField | undefined, columns: number) => {
    if (!dragged) {
      return;
    }
    event.preventDefault();
    const mainFields = arrange(latest.current).filter((field) => field.place === 'main' && field.id !== dragged);
    const after = lastOfRow ?? mainFields[mainFields.length - 1];
    const moved = after ? dropField(latest.current, dragged, { id: after.id, after: true }) : dropField(latest.current, dragged, { place: 'main' });
    onChange(withWidth(moved, dragged, widthOfColumns[columns]));
  };
  const chooseWidth = (id: string, width: RowWidth) => {
    const next = withWidth(fields, id, width);
    onChange(next);
    setChoosingWidth(null);
    const field = next.find((each) => each.id === id);
    if (field) {
      /* translators: 1: a field, 2: how wide it is, such as Half a row */
      setAnnouncement(sprintf(__('%1$s: %2$s', 'collections-dashboard'), nameDataManagersSee(field), widthNames[width]));
    }
  };
  const addRow = (columns: number) => {
    newRowCount.current += 1;
    setNewRows((rows) => [...rows, { key: newRowCount.current, columns }]);
    setAddingRow(null);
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
    setAnnouncement(sprintf(__('%s is hidden from the form', 'collections-dashboard'), nameDataManagersSee(field)));
  };
  const show = (field: SetupField) => {
    update(field.id, { inForm: true });
    announce(fields, field.id);
  };

  const listed = fields.filter((field) => field.listable && field.inList);
  const addable = fields.filter((field) => field.listable && !field.inList);
  const pillEntries = entries.slice(0, ENTRIES_AS_PILLS);
  const fieldsNotOnThisEntry = entry ? fields.filter((field) => isShown(field) && !onEntryForm(field)).map(nameDataManagersSee) : [];
  const hidden = fields.filter((field) => !isShown(field) && onEntryForm(field) && (field.place !== 'seo' || hasTabs));
  const detailed = details && fields.find((field) => field.id === details.id);
  const hasSeveralFieldGroups = new Set(fields.map((field) => field.group).filter(Boolean)).size > 1;
  const hasFieldGroupForSomeEntriesOnly = fields.some((field) => field.where);
  const showsGroups = hasSeveralFieldGroups || hasFieldGroupForSomeEntriesOnly;
  const groupOf = (field: SetupField) =>
    field.where
      ? sprintf(/* translators: 1: a field group, such as "Home page", 2: which entries it is for, such as "Page is Home" */ __('%1$s, only where %2$s', 'collections-dashboard'), field.group, field.where)
      : field.group;

  const finishDragOnDrop = (event: DragEvent) => (event.preventDefault(), dragEnd());

  const card = (field: SetupField, sideways = false) => {
    const name = nameDataManagersSee(field);
    const offersWidth = field.place === 'main' && !alwaysTakesAWholeRow(field);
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
        onDragOver={(event) => dragOver(event, { id: field.id, sideways })}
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
              slotProps={{ htmlInput: { maxLength: 100, 'aria-label': sprintf(/* translators: %s: a field */ __('Label of %s in Collections', 'collections-dashboard'), field.label) } }}
              sx={{ flex: '1 1 200px', maxWidth: 320 }}
            />
          ) : (
            <LabelButton type="button" onClick={() => setRenaming(field.id)} aria-label={sprintf(/* translators: %s: a field's name in Collections */ __('Rename %s', 'collections-dashboard'), name)}>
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
            {offersWidth && (
              <IconButton
                size="small"
                aria-haspopup="menu"
                aria-label={sprintf(/* translators: 1: a field, 2: how wide it is, such as Half a row */ __('Width of %1$s: %2$s', 'collections-dashboard'), name, widthNames[widthOf(field)])}
                onClick={(event) => setChoosingWidth({ id: field.id, anchor: event.currentTarget })}
              >
                <WidthIcon fontSize="small" />
              </IconButton>
            )}
            <IconButton size="small" aria-label={sprintf(/* translators: %s: a field */ __('Details of %s', 'collections-dashboard'), name)} onClick={(event) => setDetails({ id: field.id, anchor: event.currentTarget })}>
              <InfoIcon fontSize="small" />
            </IconButton>
            <IconButton size="small" aria-label={sprintf(/* translators: %s: a field */ __('Move %s up', 'collections-dashboard'), name)} onClick={() => moveOneVisibleStep(field.id, 'up')}>
              <UpIcon fontSize="small" />
            </IconButton>
            <IconButton size="small" aria-label={sprintf(/* translators: %s: a field */ __('Move %s down', 'collections-dashboard'), name)} onClick={() => moveOneVisibleStep(field.id, 'down')}>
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

  const rowName = (columns: number) => sprintf(/* translators: %d: how many fields fit next to each other in a row */ _n('Row of %d column', 'Row of %d columns', columns, 'collections-dashboard'), columns);

  const slots = (count: number, lastOfRow: SetupField | undefined, columns: number, whenDropped?: () => void) =>
    Array.from({ length: count }, (_unused, index) => (
      <Slot
        key={`slot-${index}`}
        onDragOver={(event) => {
          dragIntoRow(event, lastOfRow, columns);
          whenDropped?.();
        }}
      >
        {__('Drop a field', 'collections-dashboard')}
      </Slot>
    ));

  const row = ({ columns, fields: inRow }: FormRow) => {
    if (columns === 1) {
      return card(inRow[0]);
    }
    return (
      <Row key={`row-${inRow[0].id}`}>
        <RowName aria-hidden>{rowName(columns)}</RowName>
        <RowColumns columns={columns}>
          {inRow.map((field) => card(field, true))}
          {slots(columns - inRow.length, inRow[inRow.length - 1], columns)}
        </RowColumns>
      </Row>
    );
  };

  const column = (place: Place, extra?: ReactNode) => {
    const shown = fields.filter((field) => field.place === place && isVisible(field));
    const nameId = `wpc-column-${place}`;
    const isMain = place === 'main';
    return (
      <Column>
        <ColumnName id={nameId} onDragOver={(event) => dragOver(event, { place })}>
          {columnNames[place]}
        </ColumnName>
        <Column role="list" aria-labelledby={nameId}>
          {isMain ? rowsOf(shown).map(row) : shown.map((field) => card(field))}
        </Column>
        {isMain &&
          newRows.map((newRow) => (
            <Row key={`new-row-${newRow.key}`}>
              <RowName>{rowName(newRow.columns)}</RowName>
              <RowColumns columns={newRow.columns}>{slots(newRow.columns, undefined, newRow.columns, () => setNewRows((rows) => rows.filter((each) => each.key !== newRow.key)))}</RowColumns>
            </Row>
          ))}
        {isMain && (
          <div>
            <Button size="small" variant="outlined" startIcon={<AddIcon />} aria-haspopup="menu" onClick={(event) => setAddingRow(event.currentTarget)}>
              {__('Add row', 'collections-dashboard')}
            </Button>
          </div>
        )}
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
            aria-label={sprintf(/* translators: %s: a field */ __('Show %s in the form', 'collections-dashboard'), nameDataManagersSee(field))}
          >
            {nameDataManagersSee(field)}
          </Button>
        ))}
      </HiddenList>
    </Hidden>
  );

  const formColumns = (
    <>
      <Columns hasAside={hasAside} onDrop={finishDragOnDrop}>
        {column('main', !hasAside && hiddenFields)}
        {hasAside && column('aside', hiddenFields)}
      </Columns>
      {hasTabs && (
        <Columns hasAside={false} onDrop={finishDragOnDrop}>
          {column('seo')}
        </Columns>
      )}
    </>
  );

  return (
    <Editor>
      {onEntry && entries.length > 0 && (
        <EntryBar>
          <EntryPills role="group" aria-label={__('See the form of', 'collections-dashboard')}>
            <StripName>{__('See the form of', 'collections-dashboard')}</StripName>
            <Button size="small" variant={entry ? 'outlined' : 'contained'} aria-pressed={!entry} onClick={() => onEntry(null)}>
              {sprintf(/* translators: %s: a collection, such as Pages */ __('All %s', 'collections-dashboard'), collectionLabel.toLowerCase())}
            </Button>
            {pillEntries.map((option) => (
              <Button key={option.id} size="small" variant={entry?.id === option.id ? 'contained' : 'outlined'} aria-pressed={entry?.id === option.id} onClick={() => onEntry(option)}>
                {option.title}
              </Button>
            ))}
            {entries.length > ENTRIES_AS_PILLS && (
              <Autocomplete
                size="small"
                options={entries.slice(ENTRIES_AS_PILLS)}
                value={entry && !pillEntries.some((option) => option.id === entry.id) ? entry : null}
                onChange={(_event, next) => onEntry(next)}
                getOptionLabel={(option) => option.title}
                isOptionEqualToValue={(option, value) => option.id === value.id}
                renderInput={(params) => <TextField {...params} label={__('Form of another entry', 'collections-dashboard')} />}
                sx={{ width: 240, maxWidth: '100%' }}
              />
            )}
          </EntryPills>
        </EntryBar>
      )}
      {hasAside && (
        <ListPreview aria-labelledby="wpc-list-preview">
          <ListPreviewTop>
            <StripName id="wpc-list-preview">{sprintf(/* translators: %s: a collection, such as Pages */ __('The list of %s', 'collections-dashboard'), collectionLabel)}</StripName>
            <StripHint>{__('What people see first, before they open an entry', 'collections-dashboard')}</StripHint>
            {addable.length > 0 && (
              <Button size="small" variant="text" startIcon={<AddIcon />} onClick={(event) => setAdding(event.currentTarget)} aria-haspopup="menu">
                {__('Add column', 'collections-dashboard')}
              </Button>
            )}
          </ListPreviewTop>
          <PreviewFrame>
            <PreviewTable aria-labelledby="wpc-list-preview">
              <thead>
                <tr>
                  <th scope="col">{__('Name', 'collections-dashboard')}</th>
                  {listed.map((field) => (
                    <th scope="col" key={field.id}>
                      <ColumnHead>
                        {nameDataManagersSee(field)}
                        <IconButton size="small" onClick={() => update(field.id, { inList: false })} aria-label={sprintf(/* translators: %s: a field */ __('Take %s out of the list', 'collections-dashboard'), nameDataManagersSee(field))}>
                          <RemoveIcon sx={{ fontSize: 14 }} />
                        </IconButton>
                      </ColumnHead>
                    </th>
                  ))}
                  <th scope="col">{__('Last edited', 'collections-dashboard')}</th>
                </tr>
              </thead>
              <tbody>
                {sample.map((row) => (
                  <tr key={row.id}>
                    <th scope="row">{row.title}</th>
                    {listed.map((field) => (
                      <td key={field.id}>{row.values[field.id] || <EmptyValue>—</EmptyValue>}</td>
                    ))}
                    <td>
                      <EmptyValue>{row.edited}</EmptyValue>
                    </td>
                  </tr>
                ))}
              </tbody>
            </PreviewTable>
          </PreviewFrame>
          <StripHint>
            {sample.length === 0
              ? __('No entries yet. A column per field with In list on, in the order of the form. Name and Last edited are always there.', 'collections-dashboard')
              : __('A column per field with In list on, in the order of the form. Name and Last edited are always there.', 'collections-dashboard')}
          </StripHint>
          <Menu anchorEl={adding} open={adding !== null} onClose={() => setAdding(null)}>
            {addable.map((field) => (
              <MenuItem key={field.id} onClick={() => (update(field.id, { inList: true }), setAdding(null))}>
                {nameDataManagersSee(field)}
              </MenuItem>
            ))}
          </Menu>
        </ListPreview>
      )}
      {entry ? (
        <>
          <EntryFrame aria-label={sprintf(/* translators: %s: an entry, such as a page */ __('The form of %s', 'collections-dashboard'), entry.title)}>
            <EntryFrameTop>
              <Crumb>{collectionLabel}</Crumb>
              <Crumb aria-hidden>›</Crumb>
              <strong>{entry.title}</strong>
              <span>{sprintf(/* translators: %s: an entry, such as a page */ __('As it shows in Collections when editing %s', 'collections-dashboard'), entry.title)}</span>
            </EntryFrameTop>
            {formColumns}
          </EntryFrame>
          <NotOnThisEntry>
            {fieldsNotOnThisEntry.length > 0
              ? sprintf(
                  /* translators: 1: names of fields, 2: an entry, such as a page, 3: a collection, such as pages */
                  __('Not on %2$s: %1$s. Pick All %3$s to arrange every field. The order and labels are the same for all.', 'collections-dashboard'),
                  fieldsNotOnThisEntry.join(', '),
                  entry.title,
                  collectionLabel.toLowerCase(),
                )
              : sprintf(/* translators: %s: an entry, such as a page */ __('%s gets every field. The order and labels are the same for all.', 'collections-dashboard'), entry.title)}
          </NotOnThisEntry>
        </>
      ) : (
        formColumns
      )}
      <Menu anchorEl={choosingWidth?.anchor} open={choosingWidth !== null} onClose={() => setChoosingWidth(null)}>
        {(Object.keys(widthNames) as RowWidth[]).map((width) => {
          const chosen = fields.find((field) => field.id === choosingWidth?.id);
          return (
            <MenuItem key={width} selected={chosen ? widthOf(chosen) === width : false} onClick={() => choosingWidth && chooseWidth(choosingWidth.id, width)}>
              {widthNames[width]}
            </MenuItem>
          );
        })}
      </Menu>
      <Menu anchorEl={addingRow} open={addingRow !== null} onClose={() => setAddingRow(null)}>
        {NEW_ROW_COLUMN_CHOICES.map((columns) => (
          <MenuItem key={columns} onClick={() => addRow(columns)}>
            {rowName(columns)}
          </MenuItem>
        ))}
      </Menu>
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
