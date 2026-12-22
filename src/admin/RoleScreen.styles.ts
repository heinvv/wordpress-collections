import { styled } from '@mui/material/styles';
import { color, font } from '../design/tokens';

/** The WordPress name of a permission, beside its label. */
export const Capability = styled('code')({ fontFamily: font.code, fontSize: 11, color: color.textSecondary, marginLeft: 4 });

/** One group of permissions, without the browser's fieldset frame. */
export const Group = styled('fieldset')({ border: 0, margin: 0, padding: 0, minWidth: 0 });
