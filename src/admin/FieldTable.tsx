import DragIcon from '@mui/icons-material/DragIndicator';
import DownIcon from '@mui/icons-material/KeyboardArrowDown';
import UpIcon from '@mui/icons-material/KeyboardArrowUp';
import Checkbox from '@mui/material/Checkbox';
import IconButton from '@mui/material/IconButton';
import Table from '@mui/material/Table';
import TableBody from '@mui/material/TableBody';
import TableCell from '@mui/material/TableCell';
import TableHead from '@mui/material/TableHead';
import TableRow from '@mui/material/TableRow';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import { useRef, useState, type DragEvent } from 'react';
import type { Place, SetupField } from './adminApi';
import { TableFrame } from './AdminLayout.styles';
import { dropField, moveField, positionOf } from './fieldOrder';
import { Handle, Key, LiveRegion, MoveCell, SectionRow, FieldRow } from './FieldTable.styles';

const columnNames: Record<Place, string> = { main: __('Form', 'collections-dashboard'), aside: __('Side column', 'collections-dashboard'), seo: __('SEO tab', 'collections-dashboard') };

interface FieldTableProps {
  fields: SetupField[];
  hasAside: boolean;
  /** Whether to show the fields of tabs, such as SEO. They are kept, so saving does not turn them off. */
  showsTabs?: boolean;
  onChange: (fields: SetupField[]) => void;
}

/** The fields of one collection, in the order of the form, in parts: the form, the side column, and tabs such as SEO. */
export const FieldTable = ({ fields, hasAside, showsTabs = true, onChange }: FieldTableProps) => {
  const [dragged, setDragged] = useState<string | null>(null);
  const [handleHeld, setHandleHeld] = useState<string | null>(null);
  const [announcement, setAnnouncement] = useState('');
  const latest = useRef(fields);
  latest.current = fields;
  const columns = hasAside ? 8 : 7;
  const tabPlaces: Place[] = showsTabs && fields.some((field) => field.place === 'seo') ? ['seo'] : [];
  const places: Place[] = [...(hasAside ? (['main', 'aside'] as Place[]) : (['main'] as Place[])), ...tabPlaces];
  const hasGroups = places.length > 1;

  const update = (id: string, changes: Partial<SetupField>) => onChange(fields.map((field) => (field.id === id ? { ...field, ...changes } : field)));
  const announce = (next: SetupField[], id: string) => setAnnouncement(positionOf(next, id, columnNames));
  const move = (id: string, direction: 'up' | 'down') => {
    const next = moveField(fields, id, direction, hasAside);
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

  return (
    <TableFrame>
      {/* A row moved to the other column is a new element, so its dragend may never come: the drop finishes the drag. */}
      <Table size="small" aria-label={__('Fields', 'collections-dashboard')} onDrop={(event) => (event.preventDefault(), dragEnd())}>
        <TableHead>
          <TableRow>
            <TableCell>
              <Typography component="span" sx={visuallyHidden}>
                {__('Order', 'collections-dashboard')}
              </Typography>
            </TableCell>
            <TableCell>{__('Field', 'collections-dashboard')}</TableCell>
            <TableCell>{__('Label for data managers', 'collections-dashboard')}</TableCell>
            <TableCell>{__('Key', 'collections-dashboard')}</TableCell>
            <TableCell>{__('Source', 'collections-dashboard')}</TableCell>
            <TableCell>{__('Type', 'collections-dashboard')}</TableCell>
            <TableCell align="center">{__('In form', 'collections-dashboard')}</TableCell>
            {hasAside && <TableCell align="center">{__('In list', 'collections-dashboard')}</TableCell>}
          </TableRow>
        </TableHead>
        {places.map((place) => (
          <TableBody key={place}>
            {hasGroups && (
              <SectionRow onDragOver={(event) => dragOver(event, { place })}>
                <TableCell colSpan={columns} component="th" scope="rowgroup">
                  {columnNames[place]}
                </TableCell>
              </SectionRow>
            )}
            {fields
              .filter((field) => field.place === place)
              .map((field) => (
                <FieldRow
                  key={field.id}
                  draggable={handleHeld === field.id}
                  isDragged={dragged === field.id}
                  onDragStart={(event) => {
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', field.label);
                    setDragged(field.id);
                  }}
                  onDragOver={(event) => dragOver(event, { id: field.id })}
                  onDragEnd={dragEnd}
                >
                  <MoveCell>
                    <Handle onPointerDown={() => setHandleHeld(field.id)} onPointerUp={() => setHandleHeld(null)} aria-hidden>
                      <DragIcon fontSize="small" />
                    </Handle>
                    <IconButton size="small" aria-label={sprintf(/* translators: %s: a field */ __('Move %s up', 'collections-dashboard'), field.label)} onClick={() => move(field.id, 'up')}>
                      <UpIcon fontSize="small" />
                    </IconButton>
                    <IconButton size="small" aria-label={sprintf(/* translators: %s: a field */ __('Move %s down', 'collections-dashboard'), field.label)} onClick={() => move(field.id, 'down')}>
                      <DownIcon fontSize="small" />
                    </IconButton>
                  </MoveCell>
                  <TableCell component="th" scope="row">
                    <Typography variant="subtitle2">{field.label}</Typography>
                    {field.readOnly && (
                      <Typography variant="caption" color="textSecondary">
                        {__('Read-only here', 'collections-dashboard')}
                      </Typography>
                    )}
                  </TableCell>
                  <TableCell>
                    <TextField
                      value={field.custom}
                      placeholder={field.label}
                      onChange={(event) => update(field.id, { custom: event.target.value })}
                      slotProps={{ htmlInput: { maxLength: 100, 'aria-label': sprintf(/* translators: %s: a field */ __('Label of %s for data managers', 'collections-dashboard'), field.label) } }}
                      fullWidth
                    />
                  </TableCell>
                  <TableCell>
                    <Key>{field.name}</Key>
                  </TableCell>
                  <TableCell>{field.source}</TableCell>
                  <TableCell>{field.type}</TableCell>
                  <TableCell align="center">
                    <Checkbox
                      checked={field.inForm || field.fixed}
                      disabled={field.fixed}
                      onChange={(event) => update(field.id, { inForm: event.target.checked })}
                      slotProps={{ input: { 'aria-label': sprintf(/* translators: %s: a field */ __('Show %s in the form', 'collections-dashboard'), field.label) } }}
                    />
                  </TableCell>
                  {hasAside && (
                    <TableCell align="center">
                      {field.listable && (
                        <Checkbox
                          checked={field.inList}
                          onChange={(event) => update(field.id, { inList: event.target.checked })}
                          slotProps={{ input: { 'aria-label': sprintf(/* translators: %s: a field */ __('Show %s in the list', 'collections-dashboard'), field.label) } }}
                        />
                      )}
                    </TableCell>
                  )}
                </FieldRow>
              ))}
          </TableBody>
        ))}
      </Table>
      <LiveRegion aria-live="polite">{announcement}</LiveRegion>
    </TableFrame>
  );
};

const visuallyHidden = { position: 'absolute', width: 1, height: 1, overflow: 'hidden', clip: 'rect(0 0 0 0)' } as const;
