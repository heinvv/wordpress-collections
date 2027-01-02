import FolderIcon from '@mui/icons-material/FolderOutlined';
import { Dashicon, MaskedIcon } from './CollectionIcon.styles';

const collectionIconClass = 'wpc-icon';

export const CollectionIcon = ({ icon }: { icon?: string | null }) => {
  if (icon?.startsWith('dashicons-')) {
    return <Dashicon className={`${collectionIconClass} dashicons-before ${icon}`} aria-hidden data-icon={icon} />;
  }
  if (icon) {
    return <MaskedIcon className={collectionIconClass} aria-hidden style={{ maskImage: `url("${icon}")` }} />;
  }
  return <FolderIcon />;
};
