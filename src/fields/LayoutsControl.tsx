import AddIcon from '@mui/icons-material/AddOutlined';
import Button from '@mui/material/Button';
import Menu from '@mui/material/Menu';
import MenuItem from '@mui/material/MenuItem';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import type { Layout } from '../types';
import { BlockRowControl } from './BlockRowControl';
import type { ControlProps } from './controlTypes';
import { AddRow, Rows } from './fields.styles';
import { RowToolbar } from './RowToolbar';
import { emptyRow } from './SubFields';
import { useRows } from './useRows';

export const LayoutsControl = ({ field, value, onChange }: ControlProps) => {
  const layouts = field.layouts ?? [];
  const { rows, change, add, remove, move } = useRows(value, onChange);
  const [openKeys, setOpenKeys] = useState<number[]>([]);
  const [anchor, setAnchor] = useState<HTMLElement | null>(null);

  const addLayout = (layout: Layout) => {
    const key = add({ acf_fc_layout: layout.name, ...emptyRow(layout.subFields) });
    setOpenKeys((current) => [...current, key]);
    setAnchor(null);
  };

  return (
    <Rows>
      {rows.map(({ row, key }, index) => {
        const layout = layouts.find((candidate) => candidate.name === row.acf_fc_layout);
        const title = layout?.label ?? String(row.acf_fc_layout);
        return (
          <BlockRowControl
            key={key}
            title={title}
            subFields={layout?.subFields ?? []}
            values={row}
            isOpen={openKeys.includes(key)}
            onToggle={() => setOpenKeys((current) => (current.includes(key) ? current.filter((item) => item !== key) : [...current, key]))}
            onChange={(next) => change(index, next)}
            tools={
              <RowToolbar
                name={title}
                isFirst={index === 0}
                isLast={index === rows.length - 1}
                canRemove={rows.length > (Number(field.min) || 0)}
                onMove={(distance) => move(index, distance)}
                onRemove={() => remove(index)}
              />
            }
          />
        );
      })}
      <AddRow>
        <Button variant="text" fullWidth startIcon={<AddIcon />} disabled={rows.length >= (Number(field.max) || Infinity)} onClick={(event) => setAnchor(event.currentTarget)} aria-haspopup="menu">
          {field.buttonLabel || __('Add section', 'collections-dashboard')}
        </Button>
        <Menu open={anchor !== null} anchorEl={anchor} onClose={() => setAnchor(null)}>
          {layouts.map((layout) => (
            <MenuItem key={layout.name} onClick={() => addLayout(layout)}>
              {layout.label}
            </MenuItem>
          ))}
        </Menu>
      </AddRow>
    </Rows>
  );
};
