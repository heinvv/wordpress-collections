import Tooltip from '@mui/material/Tooltip';
import { __, sprintf } from '@wordpress/i18n';
import { BetaTag, VersionRow } from './Version.styles';

/** Before 1.0 the plugin is in early access: say so, next to the version. */
export const isBeta = (version: string) => /^0\./.test(version);

export const Version = ({ version }: { version?: string }) => {
  if (!version) return null;
  return (
    <VersionRow>
      {sprintf(/* translators: %s: the plugin version */ __('Version %s', 'collections-dashboard'), version)}
      {isBeta(version) && (
        <Tooltip title={__('Early access: things may still change before version 1.0.', 'collections-dashboard')}>
          <BetaTag tabIndex={0}>{__('Beta', 'collections-dashboard')}</BetaTag>
        </Tooltip>
      )}
    </VersionRow>
  );
};
