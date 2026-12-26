import AudioIcon from '@mui/icons-material/AudiotrackOutlined';
import CheckIcon from '@mui/icons-material/Check';
import FileIcon from '@mui/icons-material/InsertDriveFileOutlined';
import PdfIcon from '@mui/icons-material/PictureAsPdfOutlined';
import VideoIcon from '@mui/icons-material/VideocamOutlined';
import type { MediaFile } from '../types';
import { mediaKind, type MediaKind } from './mediaKind';
import { Grid, PickedMark, Tile, TileImage, TileName, TileReason } from './MediaGrid.styles';

const kindIcons: Record<MediaKind, typeof FileIcon> = { image: FileIcon, video: VideoIcon, audio: AudioIcon, pdf: PdfIcon, other: FileIcon };

const KindIcon = ({ file }: { file: MediaFile }) => {
  const Icon = kindIcons[mediaKind(file)];
  return <Icon color="secondary" />;
};

interface MediaGridProps {
  files: MediaFile[];
  pickedIds?: number[];
  /** Mark picked files with a check instead of their number, when their order does not matter. */
  isUnordered?: boolean;
  onChoose: (file: MediaFile) => void;
  /** Why a file cannot be chosen here, such as a field's size limits. Such files are shown but cannot be picked. */
  reasonNotToChoose?: (file: MediaFile) => string | null;
}

export const MediaGrid = ({ files, pickedIds, isUnordered = false, onChoose, reasonNotToChoose }: MediaGridProps) => (
  <Grid>
    {files.map((file) => {
      const position = pickedIds?.indexOf(file.id) ?? -1;
      const reason = reasonNotToChoose?.(file) ?? null;
      return (
        <li key={file.id}>
          <Tile type="button" disabled={reason !== null} onClick={() => onChoose(file)} {...(pickedIds ? { 'aria-pressed': position >= 0 } : {})}>
            <TileImage isPicked={position >= 0}>
              {file.thumbnail ? <img src={file.thumbnail} alt={file.alt} loading="lazy" /> : <KindIcon file={file} />}
              {position >= 0 && <PickedMark>{isUnordered ? <CheckIcon sx={{ fontSize: 16 }} /> : position + 1}</PickedMark>}
            </TileImage>
            <TileName>{file.fileName}</TileName>
            {reason && <TileReason>{reason}</TileReason>}
          </Tile>
        </li>
      );
    })}
  </Grid>
);
