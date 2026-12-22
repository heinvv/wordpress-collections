import CheckIcon from '@mui/icons-material/Check';
import DarkIcon from '@mui/icons-material/DarkModeOutlined';
import LightIcon from '@mui/icons-material/LightModeOutlined';
import DeviceIcon from '@mui/icons-material/SettingsBrightnessOutlined';
import IconButton from '@mui/material/IconButton';
import ListItemIcon from '@mui/material/ListItemIcon';
import ListItemText from '@mui/material/ListItemText';
import Menu from '@mui/material/Menu';
import MenuItem from '@mui/material/MenuItem';
import { useColorScheme } from '@mui/material/styles';
import Tooltip from '@mui/material/Tooltip';
import { __, sprintf } from '@wordpress/i18n';
import { useId, useState } from 'react';

type Mode = 'system' | 'light' | 'dark';

const modes: { mode: Mode; label: string; icon: typeof LightIcon }[] = [
  { mode: 'system', label: __('Same as device', 'collections-dashboard'), icon: DeviceIcon },
  { mode: 'light', label: __('Light', 'collections-dashboard'), icon: LightIcon },
  { mode: 'dark', label: __('Dark', 'collections-dashboard'), icon: DarkIcon },
];

/** Lets a person choose light, dark, or the mode of their device. The choice is kept in this browser. */
export const ColorModeMenu = () => {
  const { mode, setMode } = useColorScheme();
  const [anchor, setAnchor] = useState<HTMLElement | null>(null);
  const menuId = useId();
  const current = modes.find((item) => item.mode === (mode ?? 'system')) ?? modes[0];
  const CurrentIcon = current.icon;

  return (
    <>
      <Tooltip title={sprintf(/* translators: %s: the colour mode, such as light or dark */ __('Appearance: %s', 'collections-dashboard'), current.label)}>
        <IconButton
          aria-label={__('Appearance', 'collections-dashboard')}
          aria-haspopup="menu"
          aria-controls={anchor ? menuId : undefined}
          aria-expanded={anchor ? 'true' : undefined}
          onClick={(event) => setAnchor(event.currentTarget)}
        >
          <CurrentIcon fontSize="small" />
        </IconButton>
      </Tooltip>
      <Menu
        id={menuId}
        anchorEl={anchor}
        open={Boolean(anchor)}
        onClose={() => setAnchor(null)}
        anchorOrigin={{ vertical: 'top', horizontal: 'right' }}
        transformOrigin={{ vertical: 'bottom', horizontal: 'right' }}
      >
        {modes.map(({ mode: option, label, icon: Icon }) => (
          <MenuItem
            key={option}
            role="menuitemradio"
            aria-checked={option === current.mode}
            selected={option === current.mode}
            onClick={() => {
              setMode(option);
              setAnchor(null);
            }}
          >
            <ListItemIcon>
              <Icon fontSize="small" />
            </ListItemIcon>
            <ListItemText>{label}</ListItemText>
            {option === current.mode && <CheckIcon fontSize="small" sx={{ ml: 2 }} />}
          </MenuItem>
        ))}
      </Menu>
    </>
  );
};
