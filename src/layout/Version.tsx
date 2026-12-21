import Tooltip from '@mui/material/Tooltip';
import { BetaTag, VersionRow } from './Version.styles';

/** Before 1.0 the plugin is in early access: say so, next to the version. */
export const isBeta = (version: string) => /^0\./.test(version);

export const Version = ({ version }: { version?: string }) => {
  if (!version) return null;
  return (
    <VersionRow>
      Version {version}
      {isBeta(version) && (
        <Tooltip title="Early access: things may still change before version 1.0.">
          <BetaTag tabIndex={0}>Beta</BetaTag>
        </Tooltip>
      )}
    </VersionRow>
  );
};
