import MoreIcon from '@mui/icons-material/MoreHoriz';
import Button from '@mui/material/Button';
import IconButton from '@mui/material/IconButton';
import Menu from '@mui/material/Menu';
import MenuItem from '@mui/material/MenuItem';
import Popover from '@mui/material/Popover';
import { __, _n, sprintf } from '@wordpress/i18n';
import { type ReactNode, useState } from 'react';
import { BarActions, BarStatus, Bar, FixButton, FixList, StatusDot } from './EntryBar.styles';

export interface FieldProblem {
  fieldId: string;
  label: string;
  message: string;
}

export interface BarMenuItem {
  label: string;
  onClick: () => void;
  isRisky?: boolean;
}

const ProblemList = ({ problems, onFix }: { problems: FieldProblem[]; onFix: (fieldId: string) => void }) => {
  const [anchor, setAnchor] = useState<HTMLElement | null>(null);
  const count = problems.length;
  const listId = 'wpc-problem-list';
  return (
    <>
      <Button variant="outlined" color="error" aria-haspopup="true" aria-controls={anchor ? listId : undefined} aria-expanded={Boolean(anchor)} onClick={(event) => setAnchor(event.currentTarget)}>
        {sprintf(/* translators: %d: number of fields with a problem */ _n('%d to fix', '%d to fix', count, 'collections-dashboard'), count)}
      </Button>
      <Popover id={listId} open={Boolean(anchor)} anchorEl={anchor} onClose={() => setAnchor(null)} anchorOrigin={{ vertical: 'top', horizontal: 'right' }} transformOrigin={{ vertical: 'bottom', horizontal: 'right' }}>
        <FixList aria-label={__('Fields to fix', 'collections-dashboard')}>
          {problems.map((problem) => (
            <li key={problem.fieldId}>
              <FixButton
                type="button"
                onClick={() => {
                  setAnchor(null);
                  onFix(problem.fieldId);
                }}
              >
                <strong>{problem.label}</strong> {problem.message}
              </FixButton>
            </li>
          ))}
        </FixList>
      </Popover>
    </>
  );
};

export const EntryBar = ({
  status,
  isWaiting,
  problems,
  onFix,
  children,
  menu,
}: {
  status: string;
  isWaiting: boolean;
  problems: FieldProblem[];
  onFix: (fieldId: string) => void;
  children?: ReactNode;
  menu: BarMenuItem[];
}) => {
  const [menuAnchor, setMenuAnchor] = useState<HTMLElement | null>(null);
  return (
    <Bar aria-label={__('Save and publish', 'collections-dashboard')}>
      <BarStatus role="status">
        <StatusDot isWaiting={isWaiting} aria-hidden />
        {status}
      </BarStatus>
      <BarActions>
        {problems.length > 0 && <ProblemList problems={problems} onFix={onFix} />}
        {children}
        {menu.length > 0 && (
          <>
            <IconButton aria-label={__('More actions', 'collections-dashboard')} aria-haspopup="menu" onClick={(event) => setMenuAnchor(event.currentTarget)}>
              <MoreIcon />
            </IconButton>
            <Menu anchorEl={menuAnchor} open={Boolean(menuAnchor)} onClose={() => setMenuAnchor(null)} anchorOrigin={{ vertical: 'top', horizontal: 'right' }} transformOrigin={{ vertical: 'bottom', horizontal: 'right' }}>
              {menu.map((item) => (
                <MenuItem
                  key={item.label}
                  sx={item.isRisky ? { color: 'error.main' } : undefined}
                  onClick={() => {
                    setMenuAnchor(null);
                    item.onClick();
                  }}
                >
                  {item.label}
                </MenuItem>
              ))}
            </Menu>
          </>
        )}
      </BarActions>
    </Bar>
  );
};
